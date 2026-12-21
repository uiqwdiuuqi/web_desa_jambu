<?php

namespace App\Services;

use App\Enums\PublicationStatus;
use App\Models\ActivityLog;
use App\Models\ContentRevision;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\Media;
use App\Models\User;
use App\Support\GallerySnapshot;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GalleryWorkflowService
{
    private const TYPE = 'gallery';

    /** @param array<string, mixed> $snapshot */
    public function createDraft(User $author, array $snapshot): Gallery
    {
        $snapshot = $this->normalizeSnapshot($snapshot);

        return DB::transaction(function () use ($author, $snapshot): Gallery {
            $this->assertMediaExist($snapshot);

            $gallery = new Gallery([
                'title' => $snapshot['title'],
                'description' => $snapshot['description'],
                'sort_order' => $snapshot['sort_order'],
            ]);
            $gallery->manager_id = $author->getKey();
            $gallery->status = PublicationStatus::Draft;
            $gallery->save();

            $revision = $this->createRevision($author, $gallery, $snapshot);
            $this->log($author, $gallery, 'gallery.created', ['revision_id' => $revision->getKey()]);
            $this->logPhotoChanges($author, $gallery, [], $snapshot['items']);

            return $gallery;
        });
    }

    /** @param array<string, mixed> $snapshot */
    public function saveDraft(User $author, Gallery $gallery, array $snapshot): ContentRevision
    {
        $snapshot = $this->normalizeSnapshot($snapshot);

        return DB::transaction(function () use ($author, $gallery, $snapshot): ContentRevision {
            $gallery = Gallery::query()->lockForUpdate()->findOrFail($gallery->getKey());

            if ($gallery->status === PublicationStatus::Archived) {
                throw new DomainException('Galeri arsip perlu dibuka kembali sebelum diubah.');
            }

            $revisions = ContentRevision::query()
                ->where('content_type', self::TYPE)
                ->where('content_id', $gallery->getKey());

            if ((clone $revisions)->where('status', PublicationStatus::PendingReview->value)->exists()) {
                throw new DomainException('Revisi galeri masih menunggu review.');
            }

            $this->assertMediaExist($snapshot);

            $revision = (clone $revisions)
                ->whereIn('status', [PublicationStatus::Draft->value, PublicationStatus::RevisionRequired->value])
                ->orderByDesc('revision_number')
                ->first();

            $previousItems = ($revision ?? $this->revisionIn($gallery, [PublicationStatus::Published]))?->snapshot['items'] ?? [];
            if ($revision) {
                $revision->snapshot = $snapshot;
                $revision->save();
            } else {
                $revision = $this->createRevision($author, $gallery, $snapshot);
            }

            if ($gallery->status !== PublicationStatus::Published) {
                $gallery->title = $snapshot['title'];
                $gallery->description = $snapshot['description'];
                $gallery->sort_order = $snapshot['sort_order'];
                $gallery->save();
            }

            $this->log($author, $gallery, 'gallery.updated', ['revision_id' => $revision->getKey()]);
            $this->logPhotoChanges($author, $gallery, $previousItems, $snapshot['items']);

            return $revision;
        });
    }

    public function submitForReview(User $author, Gallery $gallery): ContentRevision
    {
        return DB::transaction(function () use ($author, $gallery): ContentRevision {
            $gallery = Gallery::query()->lockForUpdate()->findOrFail($gallery->getKey());
            if ($gallery->status === PublicationStatus::Archived || $this->revisionIn($gallery, [PublicationStatus::PendingReview])) {
                throw new DomainException('Galeri tidak dapat diajukan pada status sekarang.');
            }

            $revision = $this->revisionIn($gallery, [PublicationStatus::Draft, PublicationStatus::RevisionRequired]);
            if (! $revision) {
                throw new DomainException('Draf galeri belum tersedia.');
            }

            $this->assertPublishable($revision->snapshot ?? []);
            $revision->status = PublicationStatus::PendingReview;
            $revision->save();

            if ($gallery->status !== PublicationStatus::Published) {
                $gallery->status = PublicationStatus::PendingReview;
                $gallery->save();
            }

            $this->log($author, $gallery, 'gallery.submitted_for_review', ['revision_id' => $revision->getKey()]);

            return $revision;
        });
    }

    public function requestRevision(User $reviewer, Gallery $gallery): ContentRevision
    {
        return DB::transaction(function () use ($reviewer, $gallery): ContentRevision {
            $gallery = Gallery::query()->lockForUpdate()->findOrFail($gallery->getKey());
            $revision = $this->revisionIn($gallery, [PublicationStatus::PendingReview]);
            if (! $revision) {
                throw new DomainException('Tidak ada revisi galeri yang menunggu review.');
            }

            $revision->status = PublicationStatus::RevisionRequired;
            $revision->save();

            if ($gallery->status !== PublicationStatus::Published) {
                $gallery->status = PublicationStatus::RevisionRequired;
                $gallery->save();
            }

            $this->log($reviewer, $gallery, 'gallery.revision_requested', ['revision_id' => $revision->getKey()]);

            return $revision;
        });
    }

    public function publish(User $publisher, Gallery $gallery): ContentRevision
    {
        return DB::transaction(function () use ($publisher, $gallery): ContentRevision {
            $gallery = Gallery::query()->lockForUpdate()->findOrFail($gallery->getKey());
            if ($gallery->status === PublicationStatus::Archived) {
                throw new DomainException('Galeri arsip perlu dibuka kembali terlebih dahulu.');
            }

            $revision = $this->revisionIn($gallery, [PublicationStatus::PendingReview])
                ?? $this->revisionIn($gallery, [PublicationStatus::Draft]);
            if (! $revision) {
                throw new DomainException('Tidak ada revisi galeri yang siap diterbitkan.');
            }

            $snapshot = $revision->snapshot ?? [];
            $this->assertPublishable($snapshot);
            $this->assertMediaExist($snapshot);

            $previous = $this->revisionIn($gallery, [PublicationStatus::Published]);
            if ($previous) {
                $previous->status = PublicationStatus::Archived;
                $previous->save();
            }

            $gallery->title = $snapshot['title'];
            $gallery->description = $snapshot['description'] ?? null;
            $gallery->sort_order = $snapshot['sort_order'] ?? 0;
            $gallery->status = PublicationStatus::Published;
            $gallery->published_at = now();
            $gallery->save();

            $gallery->items()->delete();
            foreach ($snapshot['items'] as $item) {
                $galleryItem = new GalleryItem([
                    'caption' => $item['caption'] ?? null,
                    'alt_text' => $item['alt_text'] ?? null,
                    'sort_order' => $item['sort_order'],
                ]);
                $galleryItem->media_id = $item['media_id'];
                $gallery->items()->save($galleryItem);
            }

            $revision->status = PublicationStatus::Published;
            $revision->published_by = $publisher->getKey();
            $revision->published_at = now();
            $revision->save();
            $this->log($publisher, $gallery, 'gallery.published', ['revision_id' => $revision->getKey(), 'previous_revision_id' => $previous?->getKey()]);

            return $revision;
        });
    }

    public function archive(User $actor, Gallery $gallery): void
    {
        DB::transaction(function () use ($actor, $gallery): void {
            $gallery = Gallery::query()->lockForUpdate()->findOrFail($gallery->getKey());
            if ($gallery->status !== PublicationStatus::Published) {
                throw new DomainException('Hanya galeri terbit yang dapat diarsipkan.');
            }

            $gallery->revisions()
                ->whereIn('status', [
                    PublicationStatus::Draft->value,
                    PublicationStatus::PendingReview->value,
                    PublicationStatus::RevisionRequired->value,
                    PublicationStatus::Published->value,
                ])
                ->update(['status' => PublicationStatus::Archived->value]);
            $gallery->status = PublicationStatus::Archived;
            $gallery->save();
            $this->log($actor, $gallery, 'gallery.archived', []);
        });
    }

    public function reopen(User $author, Gallery $gallery): ContentRevision
    {
        return DB::transaction(function () use ($author, $gallery): ContentRevision {
            $gallery = Gallery::query()->lockForUpdate()->findOrFail($gallery->getKey());
            if ($gallery->status !== PublicationStatus::Archived) {
                throw new DomainException('Hanya galeri arsip yang dapat dibuka kembali.');
            }

            $previous = $gallery->revisions()
                ->whereNotNull('published_at')
                ->orderByDesc('revision_number')
                ->first();
            if (! $previous) {
                throw new DomainException('Versi terbit galeri tidak ditemukan.');
            }

            $revision = $this->createRevision($author, $gallery, $previous->snapshot ?? []);
            $gallery->status = PublicationStatus::Draft;
            $gallery->published_at = null;
            $gallery->save();
            $this->log($author, $gallery, 'gallery.reopened_as_draft', ['revision_id' => $revision->getKey()]);

            return $revision;
        });
    }

    /** @param list<array<string, mixed>> $before @param list<array<string, mixed>> $after */
    private function logPhotoChanges(User $actor, Gallery $gallery, array $before, array $after): void
    {
        $old = array_column($before, 'sort_order', 'media_id');
        $new = array_column($after, 'sort_order', 'media_id');
        $added = array_keys(array_diff_key($new, $old));
        $removed = array_keys(array_diff_key($old, $new));
        $reordered = [];
        foreach (array_intersect_key($new, $old) as $id => $position) {
            if ($old[$id] !== $position) {
                $reordered[] = $id;
            }
        }

        foreach (['gallery.photos_added' => $added, 'gallery.photos_removed' => $removed, 'gallery.photos_reordered' => $reordered] as $action => $ids) {
            if ($ids !== []) {
                $this->log($actor, $gallery, $action, ['media_ids' => $ids]);
            }
        }
    }

    /** @param array<string, mixed> $metadata */
    private function log(User $actor, Gallery $gallery, string $action, array $metadata): void
    {
        $log = new ActivityLog([
            'action' => $action,
            'subject_type' => self::TYPE,
            'subject_id' => $gallery->getKey(),
            'metadata' => $metadata,
        ]);
        $log->actor_id = $actor->getKey();
        $log->save();
    }

    /** @param list<PublicationStatus> $statuses */
    private function revisionIn(Gallery $gallery, array $statuses): ?ContentRevision
    {
        return $gallery->revisions()
            ->whereIn('status', array_map(fn (PublicationStatus $status): string => $status->value, $statuses))
            ->orderByDesc('revision_number')
            ->first();
    }

    /** @param array<string, mixed> $snapshot */
    private function assertPublishable(array $snapshot): void
    {
        if (blank($snapshot['title'] ?? null) || empty($snapshot['items'])) {
            throw new DomainException('Judul dan minimal satu foto diperlukan sebelum galeri diajukan.');
        }

        $this->assertMediaExist($snapshot);
    }

    /** @param array<string, mixed> $snapshot */
    private function normalizeSnapshot(array $snapshot): array
    {
        return GallerySnapshot::make(
            $snapshot['title'] ?? null,
            $snapshot['description'] ?? null,
            $snapshot['items'] ?? [],
            $snapshot['sort_order'] ?? 0,
        );
    }

    /** @param array<string, mixed> $snapshot */
    private function assertMediaExist(array $snapshot): void
    {
        $ids = array_column($snapshot['items'], 'media_id');

        if ($ids !== [] && Media::query()->whereKey($ids)->count() !== count($ids)) {
            throw new InvalidArgumentException('Ada foto galeri yang belum ditemukan pada data media.');
        }
    }

    /** @param array<string, mixed> $snapshot */
    private function createRevision(User $author, Gallery $gallery, array $snapshot): ContentRevision
    {
        $number = (int) ContentRevision::query()
            ->where('content_type', self::TYPE)
            ->where('content_id', $gallery->getKey())
            ->max('revision_number') + 1;

        $revision = new ContentRevision([
            'content_type' => self::TYPE,
            'content_id' => $gallery->getKey(),
            'revision_number' => $number,
            'snapshot' => $snapshot,
        ]);
        $revision->created_by = $author->getKey();
        $revision->status = PublicationStatus::Draft;
        $revision->save();

        return $revision;
    }
}
