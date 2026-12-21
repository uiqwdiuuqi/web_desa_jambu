<?php

namespace App\Http\Controllers;

use App\Enums\PublicationStatus;
use App\Models\Announcement;
use Illuminate\Contracts\View\View;

class PublishedAnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::published()
            ->with(['publishedRevision.announcementMedia' => fn ($query) => $query->whereIn('kind', ['cover', 'attachment']), 'publishedRevision.announcementMedia.media' => fn ($query) => $query->approvedPublic()])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(9);

        return view('pages.announcements.index', compact('announcements'));
    }

    public function show(Announcement $announcement): View
    {
        abort_unless(
            Announcement::published()->whereKey($announcement->getKey())->exists()
                && $announcement->publishedRevision?->content_type === 'announcement'
                && (int) $announcement->publishedRevision->content_id === (int) $announcement->getKey()
                && $announcement->publishedRevision->status === PublicationStatus::Published,
            404,
        );

        $announcement->load(['publishedRevision.announcementMedia' => fn ($query) => $query->orderBy('sort_order'), 'publishedRevision.announcementMedia.media' => fn ($query) => $query->approvedPublic()]);

        $snapshot = $announcement->publishedRevision->snapshot ?? [];

        return view('pages.announcements.show', compact('announcement', 'snapshot'));
    }
}
