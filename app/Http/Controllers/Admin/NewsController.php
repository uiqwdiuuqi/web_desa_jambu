<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreNewsRequest;
use App\Http\Requests\Admin\UpdateNewsRequest;
use App\Models\Category;
use App\Models\ContentAssignment;
use App\Models\ContentRevision;
use App\Models\News;
use App\Models\Role;
use App\Services\NewsCoverService;
use App\Services\NewsWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use LogicException;

class NewsController extends Controller
{
    public function __construct(
        private readonly NewsWorkflowService $newsWorkflowService,
        private readonly NewsCoverService $newsCoverService,

    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', News::class);
        $actor = $request->user();

        $newsQuery = News::query()
            ->with(['author', 'category'])
            ->orderByDesc('updated_at');

        $canReviewAllNews = $actor->roles()
            ->whereIn('slug', [Role::ADMINISTRATOR, Role::SUPER_ADMIN])
            ->exists();

        if (! $canReviewAllNews) {
            $newsQuery->where(function ($query) use ($actor): void {
                $query->where('author_id', $actor->getKey())
                    ->orWhereExists(function ($assignmentQuery) use ($actor): void {
                        $assignmentQuery
                            ->selectRaw('1')
                            ->from('content_assignments')
                            ->whereColumn('content_assignments.content_id', 'news.id')
                            ->where('content_assignments.content_type', 'news')
                            ->where('content_assignments.assigned_to', $actor->getKey())
                            ->where('content_assignments.status', 'active');
                    });
            });
        }

        $news = $newsQuery->paginate(15);
        $revisionIds = ContentRevision::query()
            ->selectRaw('MAX(id) as id')
            ->where('content_type', 'news')
            ->whereIn('content_id', $news->getCollection()->modelKeys())
            ->groupBy('content_id')
            ->pluck('id');
        $latestRevisions = ContentRevision::query()
            ->whereIn('id', $revisionIds)
            ->get()
            ->keyBy('content_id');

        foreach ($news as $item) {
            $revision = $latestRevisions->get($item->getKey());
            if ($item->status === PublicationStatus::Published && $revision) {
                $item->setAttribute('status', $revision->status->value);
            }
        }

        return view('admin.news.index', compact('news'));
    }

    public function create(): View
    {
        Gate::authorize('create', News::class);
        $categories = Category::query()
            ->orderBy('name')
            ->get();

        return view('admin.news.create', compact('categories'));
    }

    public function store(StoreNewsRequest $request): RedirectResponse
    {
        Gate::authorize('create', News::class);
        $data = $request->validated();
        $coverImage = $data['cover_image'] ?? null;
        $altText = $data['cover_alt_text'] ?? null;
        $caption = $data['cover_caption'] ?? null;

        unset($data['cover_image'], $data['cover_alt_text'], $data['cover_caption']);

        $actor = $request->user();
        $news = $this->newsWorkflowService->createDraft($actor, $data);

        if ($coverImage) {
            $news = $this->newsCoverService->replace(
                $actor,
                $news,
                $coverImage,
                $altText,
                $caption,
            );
        }

        return redirect()
            ->route('admin.news.edit', $news)
            ->with('status', 'Berita tersimpan sebagai draft.');
    }

    public function edit(Request $request, News $news): View
    {
        Gate::authorize('update', $news);
        $this->newsWorkflowService->assertCanEditDraft(
            $request->user(),
            $news,
        );
        $revision = $this->newsWorkflowService->editableRevision($request->user(), $news);
        if ($revision) {
            $this->newsWorkflowService->applyRevisionSnapshot($news, $revision);
        }
        $news->load(['category', 'coverMedia']);

        $categories = Category::query()
            ->orderBy('name')
            ->get();

        return view('admin.news.edit', compact('news', 'categories'));
    }

    public function preview(Request $request, News $news): View
    {
        Gate::authorize('view', $news);
        $actor = $request->user();

        abort_unless($actor && $actor->is_active, 403);

        $canReviewAll = $actor->roles()
            ->whereIn('slug', [Role::ADMINISTRATOR, Role::SUPER_ADMIN])
            ->exists();

        $isEditor = $actor->roles()
            ->where('slug', Role::EDITOR)
            ->exists();

        $ownsNews = (int) $news->author_id === (int) $actor->getKey();

        $hasAssignment = $isEditor && ContentAssignment::query()
            ->where('content_type', 'news')
            ->where('content_id', $news->getKey())
            ->where('assigned_to', $actor->getKey())
            ->where('status', 'active')
            ->exists();

        abort_unless(
            $canReviewAll || ($isEditor && ($ownsNews || $hasAssignment)),
            403
        );

        $revision = $this->newsWorkflowService->previewRevision($news);
        if ($revision) {
            $this->newsWorkflowService->applyRevisionSnapshot($news, $revision);
        }
        $news->load(['author', 'category', 'coverMedia']);

        return view('admin.news.preview', compact('news'));
    }

    public function update(UpdateNewsRequest $request, News $news): RedirectResponse
    {
        Gate::authorize('update', $news);
        $this->newsWorkflowService->assertCanEditDraft($request->user(), $news);

        $data = $request->validated();
        $coverImage = $data['cover_image'] ?? null;
        $altText = $data['cover_alt_text'] ?? null;
        $caption = $data['cover_caption'] ?? null;

        unset($data['cover_image'], $data['cover_alt_text'], $data['cover_caption']);

        $actor = $request->user();

        $news = $this->newsWorkflowService->updateDraft(
            $actor,
            $news,
            $data,
        );

        if ($coverImage) {
            $news = $this->newsCoverService->replace(
                $actor,
                $news,
                $coverImage,
                $altText,
                $caption,
            );
        }

        return redirect()
            ->route('admin.news.edit', $news)
            ->with('status', 'Draft berita berhasil diperbarui.');
    }

    public function submitForReview(Request $request, News $news): RedirectResponse
    {
        Gate::authorize('submitForReview', $news);
        try {
            $this->newsWorkflowService->submitForReview($request->user(), $news);
        } catch (LogicException) {
            return back()->withErrors([
                'workflow' => 'Berita tidak dapat diajukan untuk review.',
            ]);
        }

        return redirect()
            ->route('admin.news.index')
            ->with('status', 'Berita berhasil diajukan untuk review.');
    }

    public function requestRevision(Request $request, News $news): RedirectResponse
    {
        Gate::authorize('review', $news);
        $data = $request->validate([
            'note' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $this->newsWorkflowService->requestRevision(
                $request->user(),
                $news,
                $data['note'],
            );
        } catch (LogicException) {
            return back()->withErrors([
                'workflow' => 'Permintaan revisi tidak dapat diproses.',
            ]);
        }

        return redirect()
            ->route('admin.news.index')
            ->with('status', 'Berita dikembalikan untuk revisi.');
    }

    public function publish(Request $request, News $news): RedirectResponse
    {
        Gate::authorize('publish', $news);
        try {
            $this->newsWorkflowService->publish($request->user(), $news);
        } catch (LogicException) {
            return back()->withErrors([
                'workflow' => 'Berita tidak dapat diterbitkan.',
            ]);
        }

        return redirect()
            ->route('admin.news.index')
            ->with('status', 'Berita berhasil diterbitkan.');
    }

    public function reopen(Request $request, News $news): RedirectResponse
    {
        Gate::authorize('review', $news);
        try {
            $this->newsWorkflowService->reopen($request->user(), $news);
        } catch (LogicException) {
            return back()->withErrors(['workflow' => 'Berita tidak dapat dibuka kembali.']);
        }

        return redirect()->route('admin.news.index')->with('status', 'Berita dibuka kembali sebagai draft.');
    }

    public function archive(Request $request, News $news): RedirectResponse
    {
        Gate::authorize('archive', $news);
        try {
            $this->newsWorkflowService->archive($request->user(), $news);
        } catch (LogicException) {
            return back()->withErrors([
                'workflow' => 'Berita tidak dapat diarsipkan.',
            ]);
        }

        return redirect()
            ->route('admin.news.index')
            ->with('status', 'Berita berhasil diarsipkan.');
    }
}
