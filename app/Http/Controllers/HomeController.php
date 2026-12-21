<?php

namespace App\Http\Controllers;

use App\Enums\PublicationStatus;
use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\ContentRevision;
use App\Models\GalleryItem;
use App\Models\HomepageSection;
use App\Models\News;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $news = News::published()->with(['category', 'coverMedia' => fn ($query) => $query->approvedPublic()])->latest('published_at')->limit(3)->get();
        $announcements = Announcement::published()
            ->with(['publishedRevision.announcementMedia' => fn ($query) => $query->whereIn('kind', ['cover', 'attachment']), 'publishedRevision.announcementMedia.media' => fn ($query) => $query->approvedPublic()])
            ->orderByDesc('priority')->orderByDesc('published_at')->limit(3)->get();
        $agendas = Agenda::publishedActive()->with(['media' => fn ($query) => $query->approvedPublic()])->orderBy('starts_at')->orderBy('id')->limit(3)->get();
        $services = Service::published()->orderBy('title')->orderBy('id')->limit(3)->get();
        $serviceRevisions = ContentRevision::query()->where('content_type', 'service')->whereIn('content_id', $services->modelKeys())
            ->where('status', PublicationStatus::Published->value)->whereNotNull('published_at')
            ->orderByDesc('published_at')->orderByDesc('revision_number')->get()->unique('content_id')->keyBy('content_id');
        foreach ($services as $service) {
            $revision = $serviceRevisions->get($service->getKey());
            $service->setAttribute('summary', $revision?->snapshot['summary'] ?? null);
        }

        $gallerySection = $this->gallerySection();
        $galleryHighlights = $gallerySection['active']
            ? $this->galleryHighlights($gallerySection['limit'])
            : collect();

        return view('pages.home', compact('news', 'announcements', 'agendas', 'services', 'gallerySection', 'galleryHighlights'));
    }

    /** @return array{active: bool, title: string, description: ?string, limit: int} */
    private function gallerySection(): array
    {
        $section = HomepageSection::query()->where('section_key', 'gallery')->with('publishedRevision')->first();
        $revision = $section?->publishedRevision;
        $snapshot = $revision && $revision->status === PublicationStatus::Published && $revision->isForHomepageSection($section)
            ? ($revision->snapshot ?? [])
            : [];

        return [
            'active' => $section === null || (bool) ($snapshot['active'] ?? false),
            'title' => $snapshot['title'] ?? 'Galeri Desa',
            'description' => $snapshot['description'] ?? null,
            'limit' => max(1, min(6, (int) ($snapshot['limit'] ?? 3))),
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    private function galleryHighlights(int $limit): Collection
    {
        return GalleryItem::query()
            ->join('galleries', 'galleries.id', '=', 'gallery_items.gallery_id')
            ->select('gallery_items.*')
            ->where('galleries.status', PublicationStatus::Published->value)
            ->whereNotNull('galleries.published_at')
            ->whereHas('media', fn ($query) => $query->approvedPublic()->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/webp']))
            ->with(['gallery', 'media'])
            ->orderByDesc('galleries.published_at')
            ->orderByDesc('galleries.id')
            ->orderBy('gallery_items.sort_order')
            ->orderBy('gallery_items.id')
            ->limit($limit)
            ->get()
            ->map(fn (GalleryItem $item): array => [
                'gallery_id' => $item->gallery_id,
                'title' => $item->gallery->title,
                'src' => route('media.public-image', $item->media),
                'alt' => $item->alt_text ?? $item->media->alt_text,
            ]);
    }
}
