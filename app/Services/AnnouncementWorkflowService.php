<?php

namespace App\Services;

use App\Enums\PublicationStatus;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\AnnouncementRevisionMedia;
use App\Models\ContentAssignment;
use App\Models\ContentRevision;
use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Throwable;

class AnnouncementWorkflowService
{
    public function assertCanEditDraft(User $actor, Announcement $announcement): void
    {
        $this->assertCanEdit($actor, $announcement);

        if (! in_array($announcement->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired, PublicationStatus::Published], true)) {
            throw new AuthorizationException('Pengumuman ini tidak dapat diedit pada status sekarang.');
        }
    }

    public function editableRevision(User $actor, Announcement $announcement): ?ContentRevision
    {
        $this->assertCanEdit($actor, $announcement);

        return $this->workingRevision($announcement);
    }

    public function previewRevision(Announcement $announcement): ?ContentRevision
    {
        return ContentRevision::query()
            ->where('content_type', 'announcement')
            ->where('content_id', $announcement->getKey())
            ->whereIn('status', [PublicationStatus::Draft->value, PublicationStatus::PendingReview->value, PublicationStatus::RevisionRequired->value])
            ->orderByDesc('revision_number')
            ->first() ?? $announcement->publishedRevision;
    }

    public function applyRevisionSnapshot(Announcement $announcement, ContentRevision $revision): Announcement
    {
        foreach (['title', 'slug', 'summary', 'body', 'priority', 'valid_from', 'valid_until'] as $attribute) {
            if (array_key_exists($attribute, $revision->snapshot ?? [])) {
                $announcement->setAttribute($attribute, $revision->snapshot[$attribute]);
            }
        }

        $announcement->setAttribute('status', $revision->status->value);
        $announcement->unsetRelation('publishedRevision');

        return $announcement;
    }

    public function createDraft(User $actor, array $attributes): Announcement
    {
        $this->assertCanCreate($actor);
        $storedPaths = [];
        $pathsToDelete = [];

        try {
            $announcement = DB::transaction(function () use ($actor, $attributes, &$storedPaths, &$pathsToDelete): Announcement {
                $announcement = new Announcement;
                $this->fillContent($announcement, $attributes);
                $announcement->author_id = $actor->getKey();
                $announcement->status = PublicationStatus::Draft;
                $announcement->save();

                $revision = $this->createRevision($actor, $announcement, $this->snapshot($announcement));
                $this->applyUploads($actor, $announcement, $revision, $attributes, [], $storedPaths, $pathsToDelete);
                $this->log($actor, $announcement, 'announcement.created', ['revision_id' => $revision->getKey()]);

                return $announcement;
            });
        } catch (Throwable $exception) {
            $this->deleteStoredPaths($storedPaths);
            throw $exception;
        }

        $this->deleteStoredPaths($pathsToDelete);

        return $announcement->refresh();
    }

    public function updateDraft(
        User $actor,
        Announcement $announcement,
        array $attributes,
        array $removeAssets = [],
    ): Announcement {
        $this->assertCanEditDraft($actor, $announcement);
        $storedPaths = [];
        $pathsToDelete = [];

        try {
            $announcement = DB::transaction(function () use ($actor, $announcement, $attributes, $removeAssets, &$storedPaths, &$pathsToDelete): Announcement {
                $announcement = Announcement::query()->lockForUpdate()->findOrFail($announcement->getKey());
                $this->assertCanEditDraft($actor, $announcement);
                $revision = $this->workingRevision($announcement) ?? $this->createWorkingRevision($actor, $announcement);
                $oldStatus = $announcement->status;
                $this->fillRevisionSnapshot($revision, $attributes);

                if ($oldStatus !== PublicationStatus::Published) {
                    $this->fillContent($announcement, $attributes);
                    $announcement->save();
                }

                $this->applyUploads($actor, $announcement, $revision, $attributes, $removeAssets, $storedPaths, $pathsToDelete);
                $this->log($actor, $announcement, $oldStatus === PublicationStatus::Published ? 'announcement.revision_updated' : 'announcement.updated', [
                    'revision_id' => $revision->getKey(),
                    'revision_number' => $revision->revision_number,
                ]);

                return $announcement;
            });
        } catch (Throwable $exception) {
            $this->deleteStoredPaths($storedPaths);
            throw $exception;
        }

        $this->deleteStoredPaths($pathsToDelete);

        return $announcement->refresh();
    }

    public function submitForReview(User $actor, Announcement $announcement): ContentRevision
    {
        return DB::transaction(function () use ($actor, $announcement): ContentRevision {
            $announcement = Announcement::query()->lockForUpdate()->findOrFail($announcement->getKey());
            $this->assertCanEdit($actor, $announcement);

            if (! in_array($announcement->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired, PublicationStatus::Published], true)) {
                throw new LogicException('Pengumuman tidak dapat diajukan untuk review pada status sekarang.');
            }

            $revision = $this->workingRevision($announcement) ?? $this->createWorkingRevision($actor, $announcement);
            $this->assertPublishableSnapshot($revision->snapshot ?? [], $announcement);
            $revision->status = PublicationStatus::PendingReview;
            $revision->save();

            if ($announcement->status !== PublicationStatus::Published) {
                $announcement->status = PublicationStatus::PendingReview;
                $announcement->save();
            }

            $this->log($actor, $announcement, 'announcement.submitted_for_review', [
                'revision_id' => $revision->getKey(),
                'revision_number' => $revision->revision_number,
            ]);

            return $revision;
        });
    }

    public function requestRevision(User $actor, Announcement $announcement, string $note): void
    {
        $note = trim($note);
        if ($note === '') {
            throw new LogicException('Catatan revisi wajib diisi.');
        }

        DB::transaction(function () use ($actor, $announcement, $note): void {
            $this->assertCanReview($actor);
            $announcement = Announcement::query()->lockForUpdate()->findOrFail($announcement->getKey());
            $revision = $this->pendingRevision($announcement);

            if (! $revision || ! in_array($announcement->status, [PublicationStatus::PendingReview, PublicationStatus::Published], true)) {
                throw new LogicException('Hanya pengajuan yang menunggu review yang dapat dikembalikan.');
            }

            $revision->status = PublicationStatus::RevisionRequired;
            $revision->save();

            if ($announcement->status !== PublicationStatus::Published) {
                $announcement->status = PublicationStatus::RevisionRequired;
                $announcement->save();
            }

            $announcement->reviewer_id = $actor->getKey();
            $announcement->save();
            $this->log($actor, $announcement, 'announcement.revision_requested', [
                'revision_id' => $revision->getKey(),
                'note' => $note,
            ]);
        });
    }

    public function publish(User $actor, Announcement $announcement): void
    {
        DB::transaction(function () use ($actor, $announcement): void {
            $announcement = Announcement::query()->lockForUpdate()->findOrFail($announcement->getKey());
            $revision = $this->pendingRevision($announcement);
            $direct = $revision === null;

            if ($direct) {
                $this->assertCanPublishDirectly($actor, $announcement);
                $revision = $this->workingRevision($announcement) ?? $this->createWorkingRevision($actor, $announcement);
            } else {
                $this->assertCanReview($actor);
            }

            $snapshot = $revision->snapshot ?? [];
            $this->assertPublishableSnapshot($snapshot, $announcement);
            $assets = $revision->announcementMedia()->with('media')->lockForUpdate()->get();
            $this->assertPublishableAssets($assets);

            foreach ($assets as $asset) {
                $media = $asset->media;
                $media->status = 'approved';
                $media->visibility = 'public';
                $media->save();
            }

            $previousRevisionId = $announcement->published_revision_id;
            if ($previousRevisionId && (int) $previousRevisionId !== (int) $revision->getKey()) {
                ContentRevision::query()->whereKey($previousRevisionId)->update(['status' => PublicationStatus::Archived->value]);
            }

            $this->fillContent($announcement, $snapshot);
            $announcement->status = PublicationStatus::Published;
            $announcement->reviewer_id = $actor->getKey();
            $announcement->published_at = now();
            $announcement->published_revision_id = $revision->getKey();
            $announcement->save();

            $revision->status = PublicationStatus::Published;
            $revision->published_by = $actor->getKey();
            $revision->published_at = now();
            $revision->save();

            $this->log($actor, $announcement, $direct ? 'announcement.published_directly' : 'announcement.published', [
                'revision_id' => $revision->getKey(),
                'revision_number' => $revision->revision_number,
                'previous_revision_id' => $previousRevisionId,
            ]);
        });
    }

    public function archive(User $actor, Announcement $announcement): void
    {
        DB::transaction(function () use ($actor, $announcement): void {
            $this->assertCanReview($actor);
            $announcement = Announcement::query()->lockForUpdate()->findOrFail($announcement->getKey());

            if ($announcement->status !== PublicationStatus::Published) {
                throw new LogicException('Hanya pengumuman terbit yang dapat diarsipkan.');
            }

            $announcement->status = PublicationStatus::Archived;
            $announcement->save();
            if ($announcement->published_revision_id) {
                ContentRevision::query()->whereKey($announcement->published_revision_id)->update(['status' => PublicationStatus::Archived->value]);
            }
            $this->log($actor, $announcement, 'announcement.archived', ['revision_id' => $announcement->published_revision_id]);
        });
    }

    public function reopen(User $actor, Announcement $announcement): void
    {
        DB::transaction(function () use ($actor, $announcement): void {
            $this->assertCanReview($actor);
            $announcement = Announcement::query()->lockForUpdate()->findOrFail($announcement->getKey());

            if ($announcement->status !== PublicationStatus::Archived || ! $announcement->published_revision_id) {
                throw new LogicException('Arsip pengumuman tidak dapat dibuka kembali.');
            }

            $source = ContentRevision::query()->whereKey($announcement->published_revision_id)->firstOrFail();
            $revision = $this->createRevision($actor, $announcement, $source->snapshot ?? []);
            foreach ($source->announcementMedia as $asset) {
                $revision->announcementMedia()->create([
                    'media_id' => $asset->media_id,
                    'kind' => $asset->kind,
                    'label' => $asset->label,
                    'sort_order' => $asset->sort_order,
                ]);
            }

            $this->fillContent($announcement, $source->snapshot ?? []);
            $announcement->status = PublicationStatus::Draft;
            $announcement->reviewer_id = $actor->getKey();
            $announcement->save();
            $this->log($actor, $announcement, 'announcement.reopened_as_draft', ['revision_id' => $revision->getKey()]);
        });
    }

    private function applyUploads(
        User $actor,
        Announcement $announcement,
        ContentRevision $revision,
        array $attributes,
        array $removeAssets,
        array &$storedPaths,
        array &$pathsToDelete,
    ): void {
        foreach ($removeAssets as $assetId) {
            $asset = $revision->announcementMedia()->with('media')->lockForUpdate()->find($assetId);
            if (! $asset) {
                throw new AuthorizationException('Lampiran tidak termasuk revisi pengumuman ini.');
            }
            $this->removeAsset($actor, $announcement, $revision, $asset, $pathsToDelete);
        }

        if (($attributes['remove_cover'] ?? false) === true || ($attributes['remove_cover'] ?? false) === '1') {
            $cover = $revision->announcementMedia()->where('kind', 'cover')->with('media')->lockForUpdate()->first();
            if ($cover) {
                $this->removeAsset($actor, $announcement, $revision, $cover, $pathsToDelete);
            }
            $snapshot = $revision->snapshot ?? [];
            unset($snapshot['cover_media_id']);
            $revision->snapshot = $snapshot;
            $revision->save();
        }

        $coverFile = $attributes['cover_image'] ?? null;
        if ($coverFile instanceof UploadedFile) {
            $cover = $revision->announcementMedia()->where('kind', 'cover')->with('media')->lockForUpdate()->first();
            if ($cover) {
                $this->removeAsset($actor, $announcement, $revision, $cover, $pathsToDelete);
            }
            $this->storeAsset($actor, $announcement, $revision, $coverFile, 'cover', null, $attributes['cover_alt_text'] ?? null, $attributes['cover_caption'] ?? null, $storedPaths);
        }

        $currentAttachments = $revision->announcementMedia()->where('kind', 'attachment')->count();
        $newAttachments = $attributes['attachments'] ?? [];
        if ($currentAttachments + count($newAttachments) > 5) {
            throw ValidationException::withMessages(['attachments' => 'Maksimal lima lampiran untuk satu pengumuman. Hapus lampiran yang tidak digunakan lalu coba lagi.']);
        }

        foreach ($newAttachments as $attachment) {
            $this->storeAsset(
                $actor,
                $announcement,
                $revision,
                $attachment['file'],
                'attachment',
                trim($attachment['label']),
                null,
                null,
                $storedPaths,
            );
        }
    }

    private function storeAsset(
        User $actor,
        Announcement $announcement,
        ContentRevision $revision,
        UploadedFile $file,
        string $kind,
        ?string $label,
        ?string $altText,
        ?string $caption,
        array &$storedPaths,
    ): void {
        $path = $file->store('announcements', 'local');
        if (! $path) {
            throw new LogicException('File pengumuman gagal disimpan.');
        }
        $storedPaths[] = $path;
        $safeName = Str::limit(basename($file->getClientOriginalName()), 255, '');
        $media = new Media;
        $media->disk = 'local';
        $media->path = $path;
        $media->original_name_safe = $safeName;
        $media->mime_type = $file->getMimeType() ?: 'application/octet-stream';
        $media->size_bytes = $file->getSize();
        $media->uploader_id = $actor->getKey();
        $media->alt_text = $altText;
        $media->caption = $caption;
        $media->status = 'pending_review';
        $media->visibility = 'private';
        $media->save();

        $revision->announcementMedia()->create([
            'media_id' => $media->getKey(),
            'kind' => $kind,
            'label' => $label,
            'sort_order' => (int) $revision->announcementMedia()->where('kind', $kind)->max('sort_order') + 1,
        ]);

        $this->log($actor, $announcement, $kind === 'cover' ? 'announcement.cover_uploaded' : 'announcement.attachment_uploaded', [
            'media_id' => $media->getKey(),
            'revision_id' => $revision->getKey(),
        ]);

        if ($kind === 'cover') {
            $snapshot = $revision->snapshot ?? [];
            $snapshot['cover_media_id'] = $media->getKey();
            $revision->snapshot = $snapshot;
            $revision->save();
        }
    }

    private function removeAsset(User $actor, Announcement $announcement, ContentRevision $revision, AnnouncementRevisionMedia $asset, array &$pathsToDelete): void
    {
        $media = Media::query()->lockForUpdate()->findOrFail($asset->media_id);
        $kind = $asset->kind;
        $asset->delete();

        if ($kind === 'cover') {
            $snapshot = $revision->snapshot ?? [];
            unset($snapshot['cover_media_id']);
            $revision->snapshot = $snapshot;
            $revision->save();
        }

        $this->log($actor, $announcement, $kind === 'cover' ? 'announcement.cover_removed' : 'announcement.attachment_removed', [
            'media_id' => $media->getKey(),
            'revision_id' => $revision->getKey(),
        ]);

        if (! $this->mediaIsReferenced($media->fresh())) {
            $pathsToDelete[] = $media->path;
            $media->delete();
        }
    }

    private function mediaIsReferenced(Media $media): bool
    {
        return $media->newsCovers()->exists()
            || $media->agendas()->exists()
            || $media->villageProfiles()->exists()
            || $media->villageOfficials()->exists()
            || $media->galleryItems()->exists()
            || $media->serviceDocuments()->exists()
            || $media->potentials()->exists()
            || $media->umkms()->exists()
            || $media->settings()->exists()
            || $media->homepageRevisionMedia()->exists()
            || $media->announcementRevisionMedia()->exists();
    }

    private function createWorkingRevision(User $actor, Announcement $announcement): ContentRevision
    {
        $source = $announcement->publishedRevision;
        if (! $source) {
            $source = $announcement->revisions()->where('status', PublicationStatus::Archived->value)->latest('revision_number')->first();
        }
        $snapshot = $source?->snapshot ?? $this->snapshot($announcement);
        $revision = $this->createRevision($actor, $announcement, $snapshot);

        if ($source) {
            foreach ($source->announcementMedia as $asset) {
                $revision->announcementMedia()->create([
                    'media_id' => $asset->media_id,
                    'kind' => $asset->kind,
                    'label' => $asset->label,
                    'sort_order' => $asset->sort_order,
                ]);
            }
        }

        return $revision;
    }

    private function createRevision(User $actor, Announcement $announcement, array $snapshot): ContentRevision
    {
        $number = (int) $announcement->revisions()->max('revision_number') + 1;
        $revision = new ContentRevision([
            'content_type' => 'announcement',
            'content_id' => $announcement->getKey(),
            'revision_number' => $number,
            'snapshot' => $snapshot,
        ]);
        $revision->created_by = $actor->getKey();
        $revision->status = PublicationStatus::Draft;
        $revision->save();

        return $revision;
    }

    private function workingRevision(Announcement $announcement): ?ContentRevision
    {
        return $announcement->revisions()
            ->whereIn('status', [PublicationStatus::Draft->value, PublicationStatus::RevisionRequired->value])
            ->latest('revision_number')
            ->first();
    }

    private function pendingRevision(Announcement $announcement): ?ContentRevision
    {
        return $announcement->revisions()
            ->where('status', PublicationStatus::PendingReview->value)
            ->latest('revision_number')
            ->first();
    }

    private function fillContent(Announcement $announcement, array $attributes): void
    {
        foreach (['title', 'slug', 'summary', 'body', 'priority', 'valid_from', 'valid_until'] as $field) {
            if (array_key_exists($field, $attributes)) {
                $announcement->{$field} = $attributes[$field];
            }
        }
        if (! array_key_exists('priority', $attributes)) {
            $announcement->priority = 0;
        }
    }

    private function fillRevisionSnapshot(ContentRevision $revision, array $attributes): void
    {
        $revision->snapshot = array_merge($revision->snapshot ?? [], [
            'title' => $attributes['title'],
            'slug' => $attributes['slug'],
            'summary' => $attributes['summary'],
            'body' => $attributes['body'],
            'priority' => (int) ($attributes['priority'] ?? 0),
            'valid_from' => $attributes['valid_from'] ?? null,
            'valid_until' => $attributes['valid_until'] ?? null,
        ]);
        $revision->save();
    }

    private function snapshot(Announcement $announcement): array
    {
        return [
            'title' => $announcement->title,
            'slug' => $announcement->slug,
            'summary' => $announcement->summary,
            'body' => $announcement->body,
            'priority' => (int) $announcement->priority,
            'valid_from' => $announcement->valid_from?->toISOString(),
            'valid_until' => $announcement->valid_until?->toISOString(),
        ];
    }

    private function assertPublishableSnapshot(array $snapshot, Announcement $announcement): void
    {
        foreach (['title', 'slug', 'summary', 'body'] as $field) {
            if (! isset($snapshot[$field]) || trim((string) $snapshot[$field]) === '') {
                throw ValidationException::withMessages([$field => 'Lengkapi judul, alamat, ringkasan, dan isi sebelum mengajukan atau menerbitkan pengumuman.']);
            }
        }

        if (
            ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $snapshot['slug'])
            || Announcement::query()->where('slug', $snapshot['slug'])->whereKeyNot($announcement->getKey())->exists()
        ) {
            throw ValidationException::withMessages(['slug' => 'Alamat pengumuman tidak valid atau sudah digunakan.']);
        }

        if (mb_strlen((string) $snapshot['title']) > 220 || mb_strlen((string) $snapshot['summary']) > 500) {
            throw ValidationException::withMessages(['summary' => 'Judul atau ringkasan melebihi batas panjang.']);
        }

        if (
            ! empty($snapshot['valid_from']) && ! empty($snapshot['valid_until'])
            && strtotime((string) $snapshot['valid_until']) < strtotime((string) $snapshot['valid_from'])
        ) {
            throw ValidationException::withMessages(['valid_until' => 'Tanggal berakhir harus sama atau setelah tanggal mulai.']);
        }
    }

    private function assertPublishableAssets($assets): void
    {
        $attachments = 0;
        foreach ($assets as $asset) {
            $media = $asset->media;
            if (! $media || $media->disk !== 'local' || ! Storage::disk('local')->exists($media->path) || ! in_array($media->status, ['pending_review', 'approved'], true)) {
                throw new LogicException('Gambar atau lampiran pengumuman tidak tersedia untuk diterbitkan.');
            }
            if ($asset->kind === 'cover' && ! in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                throw new LogicException('Tipe gambar utama tidak dapat diterbitkan.');
            }
            if ($asset->kind === 'attachment') {
                $attachments++;
                if ($media->mime_type !== 'application/pdf') {
                    throw new LogicException('Lampiran harus berupa PDF.');
                }
            }
        }
        if ($attachments > 5) {
            throw ValidationException::withMessages(['attachments' => 'Maksimal lima lampiran untuk satu pengumuman.']);
        }
    }

    private function assertCanCreate(User $actor): void
    {
        if (! $actor->is_active || ! $actor->roles()->whereIn('slug', Role::SLUGS)->exists()) {
            throw new AuthorizationException('Akun aktif dengan role konten diperlukan.');
        }
    }

    private function assertCanEdit(User $actor, Announcement $announcement): void
    {
        if (! $actor->is_active) {
            throw new AuthorizationException('Akun tidak aktif.');
        }
        if ($actor->roles()->whereIn('slug', [Role::SUPER_ADMIN, Role::ADMINISTRATOR])->exists()) {
            return;
        }

        $ownsAnnouncement = (int) $announcement->author_id === (int) $actor->getKey();
        $hasAssignment = $actor->roles()->where('slug', Role::EDITOR)->exists()
            && ContentAssignment::query()
                ->where('content_type', 'announcement')
                ->where('content_id', $announcement->getKey())
                ->where('assigned_to', $actor->getKey())
                ->where('status', 'active')
                ->exists();

        if (! $ownsAnnouncement && ! $hasAssignment) {
            throw new AuthorizationException('Editor hanya dapat mengelola pengumuman milik sendiri atau yang ditugaskan.');
        }
    }

    private function assertCanReview(User $actor): void
    {
        if (! $actor->is_active || ! $actor->roles()->whereIn('slug', [Role::ADMINISTRATOR, Role::SUPER_ADMIN])->exists()) {
            throw new AuthorizationException('Hanya Administrator atau Super Admin aktif yang dapat meninjau pengumuman.');
        }
    }

    private function assertCanPublishDirectly(User $actor, Announcement $announcement): void
    {
        if (! $actor->is_active) {
            throw new AuthorizationException('Akun tidak aktif.');
        }

        $isSuperAdmin = $actor->roles()->where('slug', Role::SUPER_ADMIN)->exists();
        $isAdministrator = $actor->roles()->where('slug', Role::ADMINISTRATOR)->exists();
        $revision = $this->workingRevision($announcement);
        $ownDraft = (int) $announcement->author_id === (int) $actor->getKey()
            && in_array($announcement->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired], true);
        $ownPublishedRevision = $announcement->status === PublicationStatus::Published
            && $revision !== null
            && (int) $revision->created_by === (int) $actor->getKey();

        if (! $isSuperAdmin && ! ($isAdministrator && ($ownDraft || $ownPublishedRevision))) {
            throw new AuthorizationException('Akun ini tidak memiliki kewenangan untuk menerbitkan langsung.');
        }
    }

    private function log(User $actor, Announcement $announcement, string $action, array $metadata): void
    {
        $log = new ActivityLog([
            'action' => $action,
            'subject_type' => 'announcement',
            'subject_id' => $announcement->getKey(),
            'metadata' => $metadata,
        ]);
        $log->actor_id = $actor->getKey();
        $log->save();
    }

    private function deleteStoredPaths(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            Storage::disk('local')->delete($path);
        }
    }
}
