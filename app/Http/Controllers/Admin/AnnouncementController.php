<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAnnouncementRequest;
use App\Http\Requests\Admin\UpdateAnnouncementRequest;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\ContentRevision;
use App\Models\Role;
use App\Models\User;
use App\Services\AnnouncementWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use LogicException;

class AnnouncementController extends Controller
{
    public function __construct(private readonly AnnouncementWorkflowService $workflow) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Announcement::class);
        $actor = $request->user();
        $isAdministrator = $actor->roles()->whereIn('slug', [Role::ADMINISTRATOR, Role::SUPER_ADMIN])->exists();
        $query = Announcement::query()->with(['author', 'publishedRevision']);

        if (! $isAdministrator) {
            $query->where(function ($query) use ($actor): void {
                $query->where('author_id', $actor->getKey())
                    ->orWhereExists(function ($assignmentQuery) use ($actor): void {
                        $assignmentQuery->selectRaw('1')
                            ->from('content_assignments')
                            ->whereColumn('content_assignments.content_id', 'announcements.id')
                            ->where('content_assignments.content_type', 'announcement')
                            ->where('content_assignments.assigned_to', $actor->getKey())
                            ->where('content_assignments.status', 'active');
                    });
            });
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($query) use ($search): void {
                $query->where('title', 'like', '%'.$search.'%')
                    ->orWhere('summary', 'like', '%'.$search.'%');
            });
        }

        if ($request->filled('status') && in_array($request->query('status'), PublicationStatus::values(), true)) {
            $status = $request->query('status');
            $query->where(function ($query) use ($status): void {
                $query->where('status', $status)
                    ->orWhereIn('id', function ($subquery) use ($status): void {
                        $subquery->select('content_id')->from('content_revisions')
                            ->where('content_type', 'announcement')
                            ->where('status', $status);
                    });
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date('date_to'));
        }
        if ($isAdministrator && $request->filled('author_id') && ctype_digit((string) $request->query('author_id'))) {
            $query->where('author_id', $request->integer('author_id'));
        }

        $announcements = $query->orderByDesc('updated_at')->orderByDesc('id')->paginate(15)->withQueryString();
        $latestRevisions = ContentRevision::query()
            ->where('content_type', 'announcement')
            ->whereIn('content_id', $announcements->getCollection()->modelKeys())
            ->with(['announcementMedia' => fn ($query) => $query->where('kind', 'cover'), 'announcementMedia.media'])
            ->orderByDesc('revision_number')
            ->get()
            ->unique('content_id')
            ->keyBy('content_id');
        foreach ($announcements as $announcement) {
            $latestRevision = $latestRevisions->get($announcement->getKey());
            $announcement->setAttribute('display_status', $announcement->status === PublicationStatus::Published && $latestRevision !== null ? $latestRevision->status->value : $announcement->status->value);
            $announcement->setRelation('displayRevision', $latestRevision);
        }

        $authors = $isAdministrator ? User::query()->whereHas('authoredAnnouncements')->orderBy('name')->get(['id', 'name']) : collect();

        return view('admin.announcements.index', [
            'announcements' => $announcements,
            'authors' => $authors,
            'canCreate' => Gate::allows('create', Announcement::class),
            'canReview' => $isAdministrator,
            'statuses' => PublicationStatus::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Announcement::class);

        return view('admin.announcements.create');
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $intent = $data['intent'] ?? 'draft';
        unset($data['intent']);
        if ($intent === 'publish') {
            Gate::authorize('publishNew', Announcement::class);
        }
        $announcement = $this->workflow->createDraft($request->user(), $data);
        if ($intent === 'review') {
            Gate::authorize('submitForReview', $announcement);
            $this->workflow->submitForReview($request->user(), $announcement);

            return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman diajukan untuk review.');
        }
        if ($intent === 'publish') {
            Gate::authorize('publish', $announcement);
            $this->workflow->publish($request->user(), $announcement);

            return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman diterbitkan.');
        }

        return redirect()->route('admin.announcements.edit', $announcement)->with('status', 'Pengumuman disimpan sebagai draf.');
    }

    public function show(Request $request, Announcement $announcement): View
    {
        Gate::authorize('view', $announcement);
        $parentStatus = $announcement->status->value;
        $canReview = Gate::allows('review', $announcement);
        $canPublish = Gate::allows('publish', $announcement);
        $canUpdate = Gate::allows('update', $announcement);
        $canArchive = Gate::allows('archive', $announcement);
        $canReopen = Gate::allows('reopen', $announcement);
        $revision = $this->workflow->previewRevision($announcement);
        abort_unless($revision !== null, 404);
        $this->workflow->applyRevisionSnapshot($announcement, $revision);
        $revision->load(['creator', 'publisher', 'announcementMedia.media']);
        $history = ActivityLog::query()->with('actor')->where('subject_type', 'announcement')->where('subject_id', $announcement->getKey())->latest('id')->limit(12)->get();
        $revisionNote = ActivityLog::query()->where('action', 'announcement.revision_requested')
            ->where('subject_type', 'announcement')->where('subject_id', $announcement->getKey())
            ->latest('id')->get(['metadata'])
            ->first(fn (ActivityLog $log): bool => (int) ($log->metadata['revision_id'] ?? 0) === (int) $revision->getKey())
            ?->metadata['note'] ?? null;

        return view('admin.announcements.show', compact('announcement', 'revision', 'parentStatus', 'revisionNote', 'history', 'canReview', 'canPublish', 'canUpdate', 'canArchive', 'canReopen'));
    }

    public function edit(Request $request, Announcement $announcement): View
    {
        Gate::authorize('update', $announcement);
        $this->workflow->assertCanEditDraft($request->user(), $announcement);
        $revision = $this->workflow->editableRevision($request->user(), $announcement) ?? $announcement->publishedRevision;
        abort_unless($revision !== null, 404);
        $this->workflow->applyRevisionSnapshot($announcement, $revision);
        $revision->load('announcementMedia.media');

        return view('admin.announcements.edit', compact('announcement', 'revision'));
    }

    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $data = $request->validated();
        $intent = $data['intent'] ?? 'draft';
        unset($data['intent']);
        if ($intent === 'publish') {
            Gate::authorize('publish', $announcement);
        }
        $announcement = $this->workflow->updateDraft($request->user(), $announcement, $data, $data['remove_assets'] ?? []);
        if ($intent === 'review') {
            Gate::authorize('submitForReview', $announcement);
            $this->workflow->submitForReview($request->user(), $announcement);

            return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman diajukan untuk review.');
        }
        if ($intent === 'publish') {
            Gate::authorize('publish', $announcement);
            $this->workflow->publish($request->user(), $announcement);

            return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman diterbitkan.');
        }

        return redirect()->route('admin.announcements.edit', $announcement)->with('status', 'Pengumuman berhasil diperbarui.');
    }

    public function submitForReview(Request $request, Announcement $announcement): RedirectResponse
    {
        Gate::authorize('submitForReview', $announcement);
        try {
            $this->workflow->submitForReview($request->user(), $announcement);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Pengumuman belum dapat diajukan untuk review.']);
        }

        return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman diajukan untuk review.');
    }

    public function requestRevision(Request $request, Announcement $announcement): RedirectResponse
    {
        Gate::authorize('review', $announcement);
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);
        try {
            $this->workflow->requestRevision($request->user(), $announcement, $data['note']);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Permintaan revisi tidak dapat diproses.']);
        }

        return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman dikembalikan untuk revisi.');
    }

    public function publish(Request $request, Announcement $announcement): RedirectResponse
    {
        Gate::authorize('publish', $announcement);
        try {
            $this->workflow->publish($request->user(), $announcement);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Pengumuman tidak dapat diterbitkan.']);
        }

        return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman diterbitkan.');
    }

    public function archive(Request $request, Announcement $announcement): RedirectResponse
    {
        Gate::authorize('archive', $announcement);
        try {
            $this->workflow->archive($request->user(), $announcement);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Pengumuman tidak dapat diarsipkan.']);
        }

        return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman diarsipkan.');
    }

    public function reopen(Request $request, Announcement $announcement): RedirectResponse
    {
        Gate::authorize('reopen', $announcement);
        try {
            $this->workflow->reopen($request->user(), $announcement);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Pengumuman tidak dapat dibuka kembali.']);
        }

        return redirect()->route('admin.announcements.index')->with('status', 'Arsip dibuka kembali sebagai draf.');
    }
}
