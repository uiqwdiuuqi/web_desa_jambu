<?php

namespace App\Services;

use App\Enums\PublicationStatus;
use App\Models\ActivityLog;
use App\Models\Agenda;
use App\Models\ContentAssignment;
use App\Models\ContentRevision;
use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Throwable;

class AgendaWorkflowService
{
    public function assertCanEditDraft(User $actor, Agenda $agenda): void
    {
        $this->assertCanEdit($actor, $agenda);

        if (! in_array($agenda->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired, PublicationStatus::Published], true)) {
            throw new AuthorizationException('Agenda ini tidak dapat diedit pada status sekarang.');
        }

        if ($this->pendingRevision($agenda)) {
            throw new AuthorizationException('Agenda menunggu review dan tidak dapat diubah.');
        }
    }

    public function editableRevision(User $actor, Agenda $agenda): ?ContentRevision
    {
        $this->assertCanEdit($actor, $agenda);

        return $this->workingRevision($agenda) ?? $this->publishedRevision($agenda);
    }

    public function previewRevision(Agenda $agenda): ?ContentRevision
    {
        return ContentRevision::query()
            ->where('content_type', 'agenda')
            ->where('content_id', $agenda->getKey())
            ->whereIn('status', [PublicationStatus::Draft->value, PublicationStatus::PendingReview->value, PublicationStatus::RevisionRequired->value])
            ->orderByDesc('revision_number')
            ->first() ?? $this->publishedRevision($agenda);
    }

    public function applyRevisionSnapshot(Agenda $agenda, ContentRevision $revision): Agenda
    {
        foreach (['title', 'body', 'starts_at', 'ends_at', 'location', 'media_id'] as $attribute) {
            if (array_key_exists($attribute, $revision->snapshot ?? [])) {
                $agenda->setAttribute($attribute, $revision->snapshot[$attribute]);
            }
        }

        $agenda->setAttribute('status', $revision->status->value);
        $agenda->unsetRelation('media');

        return $agenda;
    }

    public function createDraft(User $actor, array $attributes): Agenda
    {
        $this->assertCanCreate($actor);
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($actor, $attributes, &$storedPaths): Agenda {
                $agenda = new Agenda;
                $this->fillContent($agenda, $attributes);
                $agenda->author_id = $actor->getKey();
                $agenda->status = PublicationStatus::Draft;
                $agenda->save();

                $revision = $this->createRevision($actor, $agenda, $this->snapshot($agenda));
                $this->applyImage($actor, $agenda, $revision, $attributes, $storedPaths);
                $this->log($actor, $agenda, 'agenda.created', ['revision_id' => $revision->getKey()]);

                return $agenda;
            })->refresh();
        } catch (Throwable $exception) {
            $this->deleteStoredPaths($storedPaths);

            throw $exception;
        }
    }

    public function updateDraft(User $actor, Agenda $agenda, array $attributes): Agenda
    {
        $this->assertCanEditDraft($actor, $agenda);
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($actor, $agenda, $attributes, &$storedPaths): Agenda {
                $agenda = Agenda::query()->lockForUpdate()->findOrFail($agenda->getKey());
                $this->assertCanEditDraft($actor, $agenda);
                $revision = $this->workingRevision($agenda) ?? $this->createRevision($actor, $agenda, $this->snapshot($agenda));
                $wasPublished = $agenda->status === PublicationStatus::Published;
                $snapshot = array_merge($revision->snapshot ?? [], $this->contentSnapshot($attributes));
                $revision->snapshot = $snapshot;
                $revision->save();

                $this->applyImage($actor, $agenda, $revision, $attributes, $storedPaths);
                $snapshot = $revision->fresh()->snapshot ?? [];

                if (! $wasPublished) {
                    $this->fillContent($agenda, $snapshot);
                    $agenda->media_id = $snapshot['media_id'] ?? null;
                    $agenda->save();
                }

                $this->log($actor, $agenda, $wasPublished ? 'agenda.revision_updated' : 'agenda.updated', [
                    'revision_id' => $revision->getKey(),
                    'revision_number' => $revision->revision_number,
                ]);

                return $agenda;
            })->refresh();
        } catch (Throwable $exception) {
            $this->deleteStoredPaths($storedPaths);

            throw $exception;
        }
    }

    public function submitForReview(User $actor, Agenda $agenda): ContentRevision
    {
        return DB::transaction(function () use ($actor, $agenda): ContentRevision {
            $agenda = Agenda::query()->lockForUpdate()->findOrFail($agenda->getKey());
            $this->assertCanEdit($actor, $agenda);

            if ($this->pendingRevision($agenda)) {
                throw new LogicException('Agenda ini sudah menunggu review.');
            }

            if (! in_array($agenda->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired, PublicationStatus::Published], true)) {
                throw new LogicException('Agenda tidak dapat diajukan untuk review pada status sekarang.');
            }

            $revision = $this->workingRevision($agenda) ?? $this->createRevision($actor, $agenda, $this->snapshot($agenda));
            $this->assertPublishableSnapshot($revision->snapshot ?? []);
            $revision->status = PublicationStatus::PendingReview;
            $revision->save();

            if ($agenda->status !== PublicationStatus::Published) {
                $agenda->status = PublicationStatus::PendingReview;
                $agenda->save();
            }

            $this->log($actor, $agenda, 'agenda.submitted_for_review', ['revision_id' => $revision->getKey(), 'revision_number' => $revision->revision_number]);

            return $revision;
        });
    }

    public function requestRevision(User $actor, Agenda $agenda, string $note): void
    {
        $note = trim($note);
        if ($note === '') {
            throw new LogicException('Catatan revisi wajib diisi.');
        }

        DB::transaction(function () use ($actor, $agenda, $note): void {
            $this->assertCanReview($actor);
            $agenda = Agenda::query()->lockForUpdate()->findOrFail($agenda->getKey());
            $revision = $this->pendingRevision($agenda);

            if (! $revision || ! in_array($agenda->status, [PublicationStatus::PendingReview, PublicationStatus::Published], true)) {
                throw new LogicException('Hanya agenda yang menunggu review yang dapat dikembalikan.');
            }

            $revision->status = PublicationStatus::RevisionRequired;
            $revision->save();
            if ($agenda->status !== PublicationStatus::Published) {
                $agenda->status = PublicationStatus::RevisionRequired;
            }
            $agenda->reviewer_id = $actor->getKey();
            $agenda->save();
            $this->log($actor, $agenda, 'agenda.revision_requested', ['revision_id' => $revision->getKey(), 'note' => $note]);
        });
    }

    public function publish(User $actor, Agenda $agenda): void
    {
        DB::transaction(function () use ($actor, $agenda): void {
            $agenda = Agenda::query()->lockForUpdate()->findOrFail($agenda->getKey());
            $revision = $this->pendingRevision($agenda);
            $direct = $revision === null;

            if ($direct) {
                $this->assertCanPublishDirectly($actor, $agenda);
                $revision = $this->workingRevision($agenda) ?? $this->createRevision($actor, $agenda, $this->snapshot($agenda));
            } else {
                $this->assertCanReview($actor);
            }

            $snapshot = $revision->snapshot ?? [];
            $this->assertPublishableSnapshot($snapshot);
            $media = null;
            if (! empty($snapshot['media_id'])) {
                $media = Media::query()->lockForUpdate()->findOrFail($snapshot['media_id']);
                if ($media->disk !== 'local' || ! Storage::disk('local')->exists($media->path) || ! in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true) || ! in_array($media->status, ['pending_review', 'approved'], true)) {
                    throw new LogicException('Gambar agenda tidak tersedia untuk diterbitkan.');
                }
                $media->status = 'approved';
                $media->visibility = 'public';
                $media->save();
            }

            $previous = $this->publishedRevision($agenda);
            if ($previous && (int) $previous->getKey() !== (int) $revision->getKey()) {
                $previous->status = PublicationStatus::Archived;
                $previous->save();
            }

            $this->fillContent($agenda, $snapshot);
            $agenda->media_id = $media?->getKey();
            $agenda->status = PublicationStatus::Published;
            $agenda->reviewer_id = $actor->getKey();
            $agenda->published_at = now();
            $agenda->save();

            $revision->status = PublicationStatus::Published;
            $revision->published_by = $actor->getKey();
            $revision->published_at = now();
            $revision->save();

            if ($media) {
                $this->log($actor, $media, 'agenda.media_approved', ['agenda_id' => $agenda->getKey()]);
            }
            $this->log($actor, $agenda, $direct ? 'agenda.published_directly' : 'agenda.published', [
                'revision_id' => $revision->getKey(),
                'revision_number' => $revision->revision_number,
                'previous_revision_id' => $previous?->getKey(),
            ]);
        });
    }

    public function archive(User $actor, Agenda $agenda): void
    {
        DB::transaction(function () use ($actor, $agenda): void {
            $this->assertCanReview($actor);
            $agenda = Agenda::query()->lockForUpdate()->findOrFail($agenda->getKey());
            if ($agenda->status !== PublicationStatus::Published) {
                throw new LogicException('Hanya agenda terbit yang dapat diarsipkan.');
            }

            $published = $this->publishedRevision($agenda);
            $workingIds = ContentRevision::query()
                ->where('content_type', 'agenda')
                ->where('content_id', $agenda->getKey())
                ->whereIn('status', [PublicationStatus::Draft->value, PublicationStatus::PendingReview->value, PublicationStatus::RevisionRequired->value])
                ->pluck('id')->all();
            if ($workingIds !== []) {
                ContentRevision::query()->whereIn('id', $workingIds)->update(['status' => PublicationStatus::Archived->value]);
            }
            if ($published) {
                $published->status = PublicationStatus::Archived;
                $published->save();
            }

            $agenda->status = PublicationStatus::Archived;
            $agenda->save();
            $this->log($actor, $agenda, 'agenda.archived', [
                'revision_id' => $published?->getKey(),
                'archived_working_revision_ids' => $workingIds,
            ]);
        });
    }

    public function reopen(User $actor, Agenda $agenda): void
    {
        DB::transaction(function () use ($actor, $agenda): void {
            $this->assertCanReview($actor);
            $agenda = Agenda::query()->lockForUpdate()->findOrFail($agenda->getKey());
            if ($agenda->status !== PublicationStatus::Archived) {
                throw new LogicException('Hanya agenda yang diarsipkan yang dapat dibuka kembali.');
            }

            $revision = $this->createRevision($actor, $agenda, $this->snapshot($agenda));
            $agenda->status = PublicationStatus::Draft;
            $agenda->save();
            $this->log($actor, $agenda, 'agenda.reopened_as_draft', ['revision_id' => $revision->getKey()]);
        });
    }

    public function currentPublishedRevision(Agenda $agenda): ?ContentRevision
    {
        return $this->publishedRevision($agenda);
    }

    private function applyImage(User $actor, Agenda $agenda, ContentRevision $revision, array $attributes, array &$storedPaths): void
    {
        $snapshot = $revision->snapshot ?? [];
        $uploadedFile = $attributes['image'] ?? null;
        if ($uploadedFile instanceof UploadedFile) {
            $path = $uploadedFile->store('agenda-images', 'local');
            if (! $path) {
                throw new LogicException('Gambar agenda gagal disimpan.');
            }
            $storedPaths[] = $path;
            $baseName = Str::slug(pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'gambar-agenda';
            $media = new Media([
                'disk' => 'local',
                'path' => $path,
                'original_name_safe' => Str::limit($baseName.'.'.$uploadedFile->extension(), 255, ''),
                'mime_type' => $uploadedFile->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => $uploadedFile->getSize(),
                'alt_text' => $attributes['image_alt_text'] ?? null,
                'caption' => $attributes['image_caption'] ?? null,
            ]);
            $media->uploader_id = $actor->getKey();
            $media->status = 'pending_review';
            $media->visibility = 'private';
            $media->save();

            $previousMediaId = $snapshot['media_id'] ?? null;
            $snapshot['media_id'] = $media->getKey();
            $revision->snapshot = $snapshot;
            $revision->save();
            $action = $previousMediaId === null ? 'agenda.image_uploaded' : 'agenda.image_replaced';
            $metadata = ['agenda_id' => $agenda->getKey()];
            if ($previousMediaId !== null) {
                $metadata['previous_media_id'] = $previousMediaId;
            }
            $this->log($actor, $media, $action, $metadata);
        } elseif (($attributes['remove_image'] ?? false) && ! empty($snapshot['media_id'])) {
            $oldMediaId = (int) $snapshot['media_id'];
            $snapshot['media_id'] = null;
            $revision->snapshot = $snapshot;
            $revision->save();
            $this->log($actor, $agenda, 'agenda.image_removed', ['media_id' => $oldMediaId]);
        }
    }

    private function contentSnapshot(array $attributes): array
    {
        return [
            'title' => $attributes['title'],
            'body' => $attributes['body'],
            'starts_at' => $attributes['starts_at'],
            'ends_at' => $attributes['ends_at'],
            'location' => $attributes['location'],
        ];
    }

    private function fillContent(Agenda $agenda, array $attributes): void
    {
        foreach (['title', 'body', 'starts_at', 'ends_at', 'location'] as $field) {
            $agenda->setAttribute($field, $attributes[$field] ?? null);
        }
    }

    private function snapshot(Agenda $agenda): array
    {
        return [
            'title' => $agenda->title,
            'body' => $agenda->body,
            'starts_at' => $agenda->starts_at?->toISOString(),
            'ends_at' => $agenda->ends_at?->toISOString(),
            'location' => $agenda->location,
            'media_id' => $agenda->media_id,
        ];
    }

    private function createRevision(User $actor, Agenda $agenda, array $snapshot): ContentRevision
    {
        $revision = new ContentRevision([
            'content_type' => 'agenda',
            'content_id' => $agenda->getKey(),
            'revision_number' => (int) ContentRevision::query()->where('content_type', 'agenda')->where('content_id', $agenda->getKey())->max('revision_number') + 1,
            'snapshot' => $snapshot,
            'status' => PublicationStatus::Draft,
        ]);
        $revision->created_by = $actor->getKey();
        $revision->save();

        return $revision;
    }

    private function createWorkingRevision(User $actor, Agenda $agenda): ContentRevision
    {
        return $this->workingRevision($agenda) ?? $this->createRevision($actor, $agenda, $this->snapshot($agenda));
    }

    private function workingRevision(Agenda $agenda): ?ContentRevision
    {
        return ContentRevision::query()->where('content_type', 'agenda')->where('content_id', $agenda->getKey())
            ->whereIn('status', [PublicationStatus::Draft->value, PublicationStatus::RevisionRequired->value])
            ->orderByDesc('revision_number')->first();
    }

    private function pendingRevision(Agenda $agenda): ?ContentRevision
    {
        return ContentRevision::query()->where('content_type', 'agenda')->where('content_id', $agenda->getKey())
            ->where('status', PublicationStatus::PendingReview->value)->orderByDesc('revision_number')->first();
    }

    private function publishedRevision(Agenda $agenda): ?ContentRevision
    {
        return ContentRevision::query()
            ->where('content_type', 'agenda')
            ->where('content_id', $agenda->getKey())
            ->whereNotNull('published_by')
            ->whereNotNull('published_at')
            ->orderByDesc('published_at')
            ->orderByDesc('revision_number')
            ->first();
    }

    private function assertPublishableSnapshot(array $snapshot): void
    {
        foreach (['title', 'body', 'starts_at', 'ends_at', 'location'] as $field) {
            if (! isset($snapshot[$field]) || trim((string) $snapshot[$field]) === '') {
                throw ValidationException::withMessages([$field => 'Lengkapi judul, deskripsi, waktu mulai, waktu selesai, dan lokasi sebelum mengajukan atau menerbitkan agenda.']);
            }
        }

        try {
            $startsAt = Carbon::parse($snapshot['starts_at']);
            $endsAt = Carbon::parse($snapshot['ends_at']);
        } catch (Throwable) {
            throw ValidationException::withMessages(['starts_at' => 'Tanggal dan waktu agenda tidak valid.']);
        }

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages(['ends_at' => 'Waktu selesai harus setelah waktu mulai.']);
        }
        if ($endsAt->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages(['ends_at' => 'Agenda yang sudah berakhir tidak dapat diterbitkan sebagai agenda aktif.']);
        }
    }

    private function assertCanCreate(User $actor): void
    {
        if (! $actor->is_active || ! $actor->roles()->whereIn('slug', Role::SLUGS)->exists()) {
            throw new AuthorizationException('Akun aktif dengan role konten diperlukan.');
        }
    }

    private function assertCanEdit(User $actor, Agenda $agenda): void
    {
        if (! $actor->is_active) {
            throw new AuthorizationException('Akun tidak aktif.');
        }
        if ($actor->roles()->whereIn('slug', [Role::SUPER_ADMIN, Role::ADMINISTRATOR])->exists()) {
            return;
        }

        $ownsAgenda = (int) $agenda->author_id === (int) $actor->getKey();
        $hasAssignment = $actor->roles()->where('slug', Role::EDITOR)->exists()
            && ContentAssignment::query()->where('content_type', 'agenda')->where('content_id', $agenda->getKey())
                ->where('assigned_to', $actor->getKey())->where('status', 'active')->exists();
        if (! $ownsAgenda && ! $hasAssignment) {
            throw new AuthorizationException('Editor hanya dapat mengelola agenda milik sendiri atau yang ditugaskan.');
        }
    }

    private function assertCanReview(User $actor): void
    {
        if (! $actor->is_active || ! $actor->roles()->whereIn('slug', [Role::ADMINISTRATOR, Role::SUPER_ADMIN])->exists()) {
            throw new AuthorizationException('Hanya Administrator atau Super Admin aktif yang dapat meninjau agenda.');
        }
    }

    private function assertCanPublishDirectly(User $actor, Agenda $agenda): void
    {
        if (! $actor->is_active) {
            throw new AuthorizationException('Akun tidak aktif.');
        }

        $superAdmin = $actor->roles()->where('slug', Role::SUPER_ADMIN)->exists();
        $administrator = $actor->roles()->where('slug', Role::ADMINISTRATOR)->exists();
        $workingRevision = $this->workingRevision($agenda);
        $ownsDraftRecord = (int) $agenda->author_id === (int) $actor->getKey()
            && in_array($agenda->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired], true);
        $ownsWorkingRevision = $workingRevision !== null
            && (int) $workingRevision->created_by === (int) $actor->getKey()
            && in_array($agenda->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired, PublicationStatus::Published], true);

        if (! $superAdmin && ! ($administrator && ($ownsDraftRecord || $ownsWorkingRevision))) {
            throw new AuthorizationException('Akun ini tidak memiliki kewenangan untuk menerbitkan agenda langsung.');
        }
    }

    private function log(User $actor, Agenda|Media $subject, string $action, array $metadata): void
    {
        $type = $subject instanceof Agenda ? 'agenda' : 'media';
        $log = new ActivityLog(['action' => $action, 'subject_type' => $type, 'subject_id' => $subject->getKey(), 'metadata' => $metadata]);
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
