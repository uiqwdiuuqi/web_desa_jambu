<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAgendaRequest;
use App\Http\Requests\Admin\UpdateAgendaRequest;
use App\Models\ActivityLog;
use App\Models\Agenda;
use App\Models\ContentRevision;
use App\Models\Role;
use App\Services\AgendaWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use LogicException;

class AgendaController extends Controller
{
    public function __construct(private readonly AgendaWorkflowService $workflow) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Agenda::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(PublicationStatus::values())],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
        $actor = $request->user();
        $isAdministrator = $actor->roles()->whereIn('slug', [Role::ADMINISTRATOR, Role::SUPER_ADMIN])->exists();
        $query = Agenda::query()->with(['author', 'media']);

        if (! $isAdministrator) {
            $query->where(function ($query) use ($actor): void {
                $query->where('author_id', $actor->getKey())
                    ->orWhereExists(function ($assignmentQuery) use ($actor): void {
                        $assignmentQuery->selectRaw('1')->from('content_assignments')
                            ->whereColumn('content_assignments.content_id', 'agendas.id')
                            ->where('content_assignments.content_type', 'agenda')
                            ->where('content_assignments.assigned_to', $actor->getKey())
                            ->where('content_assignments.status', 'active');
                    });
            });
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(fn ($builder) => $builder->where('title', 'like', '%'.$search.'%')->orWhere('location', 'like', '%'.$search.'%'));
        }
        if (! empty($filters['status'])) {
            $status = $filters['status'];
            $query->where(fn ($builder) => $builder->where('status', $status)->orWhereIn('id', function ($subquery) use ($status): void {
                $subquery->select('content_id')->from('content_revisions')->where('content_type', 'agenda')->where('status', $status);
            }));
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('starts_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('starts_at', '<=', $filters['date_to']);
        }

        $agendas = $query->orderByDesc('starts_at')->orderByDesc('id')->paginate(15)->withQueryString();
        $latestRevisions = ContentRevision::query()->where('content_type', 'agenda')
            ->whereIn('content_id', $agendas->getCollection()->modelKeys())
            ->with('creator')->orderByDesc('revision_number')->get()->unique('content_id')->keyBy('content_id');
        foreach ($agendas as $agenda) {
            $revision = $latestRevisions->get($agenda->getKey());
            $agenda->setAttribute('display_status', $revision?->status->value ?? $agenda->status->value);
            $agenda->setRelation('displayRevision', $revision);
            if ($revision && $agenda->status === PublicationStatus::Published && $revision->status !== PublicationStatus::Published) {
                foreach (['title', 'starts_at', 'ends_at', 'location'] as $field) {
                    if (array_key_exists($field, $revision->snapshot ?? [])) {
                        $agenda->setAttribute($field, $revision->snapshot[$field]);
                    }
                }
            }
        }

        return view('admin.agendas.index', [
            'agendas' => $agendas,
            'canCreate' => Gate::allows('create', Agenda::class),
            'canReview' => $isAdministrator,
            'statuses' => PublicationStatus::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Agenda::class);

        return view('admin.agendas.create');
    }

    public function store(StoreAgendaRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $intent = $data['intent'] ?? 'draft';
        unset($data['intent']);
        if ($intent === 'publish') {
            Gate::authorize('publishNew', Agenda::class);
        }

        $agenda = $this->workflow->createDraft($request->user(), $data);
        if ($intent === 'review') {
            Gate::authorize('submitForReview', $agenda);
            $this->workflow->submitForReview($request->user(), $agenda);

            return redirect()->route('admin.agendas.index')->with('status', 'Agenda diajukan untuk review.');
        }
        if ($intent === 'publish') {
            Gate::authorize('publish', $agenda);
            $this->workflow->publish($request->user(), $agenda);

            return redirect()->route('admin.agendas.index')->with('status', 'Agenda diterbitkan.');
        }

        return redirect()->route('admin.agendas.edit', $agenda)->with('status', 'Agenda disimpan sebagai draf.');
    }

    public function show(Request $request, Agenda $agenda): View
    {
        Gate::authorize('view', $agenda);
        $parentStatus = $agenda->status->value;
        $canReview = Gate::allows('review', $agenda);
        $canPublish = Gate::allows('publish', $agenda);
        $canUpdate = Gate::allows('update', $agenda);
        $canArchive = Gate::allows('archive', $agenda);
        $canReopen = Gate::allows('reopen', $agenda);
        $revision = $this->workflow->previewRevision($agenda);
        abort_unless($revision !== null, 404);
        $this->workflow->applyRevisionSnapshot($agenda, $revision);
        $revision->load(['creator', 'publisher']);
        $history = ActivityLog::query()->with('actor')->where('subject_type', 'agenda')->where('subject_id', $agenda->getKey())->latest('id')->limit(15)->get();
        $revisionNote = ActivityLog::query()->where('action', 'agenda.revision_requested')
            ->where('subject_type', 'agenda')->where('subject_id', $agenda->getKey())
            ->latest('id')->get(['metadata'])
            ->first(fn (ActivityLog $log): bool => (int) ($log->metadata['revision_id'] ?? 0) === (int) $revision->getKey())
            ?->metadata['note'] ?? null;

        return view('admin.agendas.show', compact('agenda', 'revision', 'parentStatus', 'revisionNote', 'history', 'canReview', 'canPublish', 'canUpdate', 'canArchive', 'canReopen'));
    }

    public function edit(Request $request, Agenda $agenda): View
    {
        Gate::authorize('update', $agenda);
        $this->workflow->assertCanEditDraft($request->user(), $agenda);
        $revision = $this->workflow->editableRevision($request->user(), $agenda);
        abort_unless($revision !== null, 404);
        $this->workflow->applyRevisionSnapshot($agenda, $revision);

        return view('admin.agendas.edit', compact('agenda', 'revision'));
    }

    public function update(UpdateAgendaRequest $request, Agenda $agenda): RedirectResponse
    {
        $data = $request->validated();
        $intent = $data['intent'] ?? 'draft';
        unset($data['intent']);
        if ($intent === 'publish') {
            Gate::authorize('publish', $agenda);
        }
        $agenda = $this->workflow->updateDraft($request->user(), $agenda, $data);
        if ($intent === 'review') {
            Gate::authorize('submitForReview', $agenda);
            $this->workflow->submitForReview($request->user(), $agenda);

            return redirect()->route('admin.agendas.index')->with('status', 'Agenda diajukan untuk review.');
        }
        if ($intent === 'publish') {
            Gate::authorize('publish', $agenda);
            $this->workflow->publish($request->user(), $agenda);

            return redirect()->route('admin.agendas.index')->with('status', 'Agenda diterbitkan.');
        }

        return redirect()->route('admin.agendas.edit', $agenda)->with('status', 'Agenda berhasil diperbarui.');
    }

    public function submitForReview(Request $request, Agenda $agenda): RedirectResponse
    {
        Gate::authorize('submitForReview', $agenda);
        try {
            $this->workflow->submitForReview($request->user(), $agenda);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Agenda belum dapat diajukan untuk review.']);
        }

        return redirect()->route('admin.agendas.index')->with('status', 'Agenda diajukan untuk review.');
    }

    public function requestRevision(Request $request, Agenda $agenda): RedirectResponse
    {
        Gate::authorize('review', $agenda);
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);
        try {
            $this->workflow->requestRevision($request->user(), $agenda, $data['note']);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Permintaan revisi tidak dapat diproses.']);
        }

        return redirect()->route('admin.agendas.index')->with('status', 'Agenda dikembalikan untuk revisi.');
    }

    public function publish(Request $request, Agenda $agenda): RedirectResponse
    {
        Gate::authorize('publish', $agenda);
        try {
            $this->workflow->publish($request->user(), $agenda);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Agenda tidak dapat diterbitkan.']);
        }

        return redirect()->route('admin.agendas.index')->with('status', 'Agenda diterbitkan.');
    }

    public function archive(Request $request, Agenda $agenda): RedirectResponse
    {
        Gate::authorize('archive', $agenda);
        try {
            $this->workflow->archive($request->user(), $agenda);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Agenda tidak dapat diarsipkan.']);
        }

        return redirect()->route('admin.agendas.index')->with('status', 'Agenda diarsipkan.');
    }

    public function reopen(Request $request, Agenda $agenda): RedirectResponse
    {
        Gate::authorize('reopen', $agenda);
        try {
            $this->workflow->reopen($request->user(), $agenda);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Agenda tidak dapat dibuka kembali.']);
        }

        return redirect()->route('admin.agendas.index')->with('status', 'Agenda dibuka kembali sebagai draf.');
    }
}
