<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreServiceRequest;
use App\Http\Requests\Admin\UpdateServiceRequest;
use App\Models\ActivityLog;
use App\Models\ContentRevision;
use App\Models\Media;
use App\Models\Role;
use App\Models\Service;
use App\Services\ServiceWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use LogicException;

class ServiceController extends Controller
{
    public function __construct(private readonly ServiceWorkflowService $workflow) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Service::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(PublicationStatus::values())],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
        $actor = $request->user();
        $isAdministrator = $actor->roles()->whereIn('slug', [Role::ADMINISTRATOR, Role::SUPER_ADMIN])->exists();
        $query = Service::query()->with('author');
        if (! $isAdministrator) {
            $query->where(function ($builder) use ($actor): void {
                $builder->where('author_id', $actor->getKey())->orWhereExists(function ($assignment) use ($actor): void {
                    $assignment->selectRaw('1')->from('content_assignments')
                        ->whereColumn('content_assignments.content_id', 'services.id')
                        ->where('content_assignments.content_type', 'service')
                        ->where('content_assignments.assigned_to', $actor->getKey())
                        ->where('content_assignments.status', 'active');
                });
            });
        }
        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(fn ($builder) => $builder->where('title', 'like', '%'.$search.'%')->orWhere('slug', 'like', '%'.$search.'%'));
        }
        if (! empty($filters['status'])) {
            $status = $filters['status'];
            $query->where(fn ($builder) => $builder->where('status', $status)->orWhereIn('id', function ($subquery) use ($status): void {
                $subquery->select('content_id')->from('content_revisions')->where('content_type', 'service')->where('status', $status);
            }));
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('updated_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('updated_at', '<=', $filters['date_to']);
        }

        $services = $query->orderByDesc('updated_at')->orderByDesc('id')->paginate(15)->withQueryString();
        $latest = ContentRevision::query()->where('content_type', 'service')
            ->whereIn('content_id', $services->getCollection()->modelKeys())
            ->with('creator')->orderByDesc('revision_number')->get()->unique('content_id')->keyBy('content_id');
        foreach ($services as $service) {
            $revision = $latest->get($service->getKey());
            $service->setAttribute('display_status', $revision?->status->value ?? $service->status->value);
            $service->setRelation('displayRevision', $revision);
            $snapshot = $revision?->snapshot ?? [];
            foreach (['title', 'summary', 'location'] as $field) {
                if (array_key_exists($field, $snapshot)) {
                    $service->setAttribute($field, $snapshot[$field]);
                }
            }
            $service->setAttribute('display_documents_count', count($snapshot['documents'] ?? []));
        }

        return view('admin.services.index', [
            'services' => $services,
            'canCreate' => Gate::allows('create', Service::class),
            'canReview' => $isAdministrator,
            'statuses' => PublicationStatus::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Service::class);

        return view('admin.services.create');
    }

    public function store(StoreServiceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $intent = $data['intent'] ?? 'draft';
        unset($data['intent']);
        if (isset($data['document_file'])) {
            $data['documents'] = [['file' => $data['document_file'], 'label' => $data['document_label'], 'description' => $data['document_description'] ?? null]];
        }
        unset($data['document_file'], $data['document_label'], $data['document_description']);
        if ($intent === 'publish') {
            Gate::authorize('publishNew', Service::class);
        }

        $service = $this->workflow->createDraft($request->user(), $data);
        if ($intent === 'review') {
            $this->workflow->submitForReview($request->user(), $service);

            return redirect()->route('admin.services.index')->with('status', 'Informasi layanan diajukan untuk review.');
        }
        if ($intent === 'publish') {
            Gate::authorize('publish', $service);
            $this->workflow->publish($request->user(), $service);

            return redirect()->route('admin.services.index')->with('status', 'Informasi layanan diterbitkan.');
        }

        return redirect()->route('admin.services.edit', $service)->with('status', 'Draf layanan berhasil disimpan.');
    }

    public function show(Service $service): View
    {
        Gate::authorize('view', $service);
        $parentStatus = $service->status->value;
        $revision = $this->workflow->previewRevision($service);
        abort_unless($revision !== null, 404);
        $this->workflow->applyRevisionSnapshot($service, $revision);
        $revision->load(['creator', 'publisher']);
        $documents = $this->documentsForRevision($revision);
        $history = ActivityLog::query()->with('actor')->where('subject_type', 'service')->where('subject_id', $service->getKey())->latest('id')->limit(30)->get();
        $revisions = ContentRevision::query()->where('content_type', 'service')->where('content_id', $service->getKey())
            ->with(['creator', 'publisher'])->orderByDesc('revision_number')->get();
        $revisionNote = $this->revisionNote($service, $revision);

        return view('admin.services.show', [
            'service' => $service,
            'revision' => $revision,
            'documents' => $documents,
            'parentStatus' => $parentStatus,
            'history' => $history,
            'revisions' => $revisions,
            'revisionNote' => $revisionNote,
            'canUpdate' => Gate::allows('update', $service) && in_array($parentStatus, ['draft', 'revision_required', 'published'], true),
            'canReview' => Gate::allows('review', $service),
            'canPublish' => Gate::allows('publish', $service),
            'canArchive' => Gate::allows('archive', $service),
            'canReopen' => Gate::allows('reopen', $service),
        ]);
    }

    public function edit(Request $request, Service $service): View
    {
        Gate::authorize('update', $service);
        $this->workflow->assertCanEditDraft($request->user(), $service);
        $revision = $this->workflow->editableRevision($request->user(), $service);
        abort_unless($revision !== null, 404);
        $this->workflow->applyRevisionSnapshot($service, $revision);
        $documents = $this->documentsForRevision($revision);

        return view('admin.services.edit', compact('service', 'revision', 'documents'));
    }

    public function update(UpdateServiceRequest $request, Service $service): RedirectResponse
    {
        $data = $request->validated();
        $intent = $data['intent'] ?? 'draft';
        unset($data['intent']);
        if (isset($data['document_file'])) {
            $data['documents'] = [['file' => $data['document_file'], 'label' => $data['document_label'], 'description' => $data['document_description'] ?? null]];
        }
        unset($data['document_file'], $data['document_label'], $data['document_description']);
        if ($intent === 'publish') {
            Gate::authorize('publish', $service);
        }
        $service = $this->workflow->updateDraft($request->user(), $service, $data, array_map('intval', $data['remove_documents'] ?? []));
        if ($intent === 'review') {
            $this->workflow->submitForReview($request->user(), $service);

            return redirect()->route('admin.services.index')->with('status', 'Revisi layanan diajukan untuk review.');
        }
        if ($intent === 'publish') {
            $this->workflow->publish($request->user(), $service);

            return redirect()->route('admin.services.index')->with('status', 'Informasi layanan diterbitkan.');
        }

        return redirect()->route('admin.services.edit', $service)->with('status', 'Draf layanan berhasil diperbarui.');
    }

    public function submitForReview(Request $request, Service $service): RedirectResponse
    {
        Gate::authorize('submitForReview', $service);
        try {
            $this->workflow->submitForReview($request->user(), $service);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Informasi layanan belum dapat diajukan untuk review.']);
        }

        return redirect()->route('admin.services.index')->with('status', 'Informasi layanan diajukan untuk review.');
    }

    public function requestRevision(Request $request, Service $service): RedirectResponse
    {
        Gate::authorize('review', $service);
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);
        try {
            $this->workflow->requestRevision($request->user(), $service, $data['note']);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Permintaan revisi layanan tidak dapat diproses.']);
        }

        return redirect()->route('admin.services.index')->with('status', 'Layanan dikembalikan untuk diperbaiki.');
    }

    public function publish(Request $request, Service $service): RedirectResponse
    {
        Gate::authorize('publish', $service);
        try {
            $this->workflow->publish($request->user(), $service);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Informasi layanan belum dapat diterbitkan.']);
        }

        return redirect()->route('admin.services.index')->with('status', 'Informasi layanan diterbitkan.');
    }

    public function archive(Request $request, Service $service): RedirectResponse
    {
        Gate::authorize('archive', $service);
        $this->workflow->archive($request->user(), $service);

        return redirect()->route('admin.services.index')->with('status', 'Informasi layanan diarsipkan.');
    }

    public function reopen(Request $request, Service $service): RedirectResponse
    {
        Gate::authorize('reopen', $service);
        $this->workflow->reopen($request->user(), $service);

        return redirect()->route('admin.services.index')->with('status', 'Arsip layanan dibuka kembali sebagai draf.');
    }

    /** @return list<array{media:Media,label:string,description:string,sort_order:int}> */
    private function documentsForRevision(ContentRevision $revision): array
    {
        $data = $revision->snapshot['documents'] ?? [];
        $mediaById = Media::query()->whereIn('id', collect($data)->pluck('media_id')->filter())->get()->keyBy('id');

        return collect($data)->map(function (array $document) use ($mediaById): ?array {
            $media = $mediaById->get($document['media_id'] ?? null);
            if (! $media) {
                return null;
            }

            return [
                'media' => $media,
                'label' => (string) ($document['label'] ?? $media->original_name_safe),
                'description' => (string) ($document['description'] ?? $media->caption ?? ''),
                'sort_order' => (int) ($document['sort_order'] ?? 0),
            ];
        })->filter()->values()->all();
    }

    private function revisionNote(Service $service, ContentRevision $revision): ?string
    {
        $event = ActivityLog::query()->where('action', 'service.revision_requested')
            ->where('subject_type', 'service')->where('subject_id', $service->getKey())->latest('id')->get(['metadata'])
            ->first(fn (ActivityLog $log): bool => (int) ($log->metadata['revision_id'] ?? 0) === (int) $revision->getKey());

        return $event?->metadata['note'] ?? null;
    }
}
