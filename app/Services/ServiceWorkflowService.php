<?php

namespace App\Services;

use App\Enums\PublicationStatus;
use App\Models\ActivityLog;
use App\Models\ContentAssignment;
use App\Models\ContentRevision;
use App\Models\Media;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceDocument;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Throwable;

class ServiceWorkflowService
{
    private const TYPE = 'service';

    private const WORKING_STATUSES = [
        PublicationStatus::Draft,
        PublicationStatus::PendingReview,
        PublicationStatus::RevisionRequired,
    ];

    public function assertCanEditDraft(User $actor, Service $service): void
    {
        $this->assertCanEdit($actor, $service);

        if (! in_array($service->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired, PublicationStatus::Published], true)) {
            throw new AuthorizationException('Informasi layanan ini tidak dapat diedit pada status sekarang.');
        }
        if ($this->pendingRevision($service)) {
            throw new AuthorizationException('Revisi layanan sedang menunggu review dan tidak dapat diubah.');
        }
    }

    public function editableRevision(User $actor, Service $service): ?ContentRevision
    {
        $this->assertCanEdit($actor, $service);

        return $this->workingRevision($service) ?? $this->publishedRevision($service);
    }

    public function previewRevision(Service $service): ?ContentRevision
    {
        return ContentRevision::query()->where('content_type', self::TYPE)->where('content_id', $service->getKey())
            ->whereIn('status', array_map(fn (PublicationStatus $status): string => $status->value, self::WORKING_STATUSES))
            ->orderByDesc('revision_number')->first() ?? $this->publishedRevision($service);
    }

    /** @param array<string, mixed> $snapshot */
    public function applyRevisionSnapshot(Service $service, ContentRevision $revision): Service
    {
        foreach (['title', 'slug', 'summary', 'description', 'requirements', 'procedure', 'official_time', 'official_fee', 'location', 'source', 'documents'] as $field) {
            if (array_key_exists($field, $revision->snapshot ?? [])) {
                $service->setAttribute($field, $revision->snapshot[$field]);
            }
        }
        $service->setAttribute('status', $revision->status->value);

        return $service;
    }

    /** @param array<string, mixed> $attributes */
    public function createDraft(User $actor, array $attributes): Service
    {
        $this->assertCanCreate($actor);
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($actor, $attributes, &$storedPaths): Service {
                $service = new Service;
                $snapshot = $this->contentSnapshot($attributes);
                $snapshot['documents'] = [];
                $service->title = $snapshot['title'];
                $service->slug = $this->uniqueSlug($snapshot['title']);
                $snapshot['slug'] = $service->slug;
                $service->requirements = $snapshot['requirements'];
                $service->procedure = $snapshot['procedure'];
                $service->official_time = $snapshot['official_time'];
                $service->official_fee = $snapshot['official_fee'];
                $service->source = $snapshot['source'];
                $service->author_id = $actor->getKey();
                $service->status = PublicationStatus::Draft;
                $service->save();

                $revision = $this->createRevision($actor, $service, $snapshot);
                $this->applyUploads($actor, $service, $revision, $attributes, [], $storedPaths);
                $this->log($actor, $service, 'service.created', ['revision_id' => $revision->getKey()]);

                return $service;
            })->refresh();
        } catch (Throwable $exception) {
            $this->deleteStoredPaths($storedPaths);

            throw $exception;
        }
    }

    /** @param array<string, mixed> $attributes @param list<int> $removeDocuments */
    public function updateDraft(User $actor, Service $service, array $attributes, array $removeDocuments = []): Service
    {
        $this->assertCanEditDraft($actor, $service);
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($actor, $service, $attributes, $removeDocuments, &$storedPaths): Service {
                $service = Service::query()->lockForUpdate()->findOrFail($service->getKey());
                $this->assertCanEditDraft($actor, $service);
                $revision = $this->workingRevision($service) ?? $this->createRevision($actor, $service, $this->publishedSnapshot($service));
                $oldStatus = $service->status;
                $snapshot = array_merge($revision->snapshot ?? [], $this->contentSnapshot($attributes));
                $snapshot['slug'] = $revision->snapshot['slug'] ?? $service->slug;
                $revision->snapshot = $snapshot;
                $revision->save();
                $this->applyUploads($actor, $service, $revision, $attributes, $removeDocuments, $storedPaths);

                if ($oldStatus !== PublicationStatus::Published) {
                    $this->fillParentFromSnapshot($service, $revision->fresh()->snapshot ?? []);
                    $service->save();
                }

                $this->log($actor, $service, $oldStatus === PublicationStatus::Published ? 'service.revision_updated' : 'service.updated', [
                    'revision_id' => $revision->getKey(),
                    'revision_number' => $revision->revision_number,
                ]);

                return $service;
            })->refresh();
        } catch (Throwable $exception) {
            $this->deleteStoredPaths($storedPaths);

            throw $exception;
        }
    }

    public function submitForReview(User $actor, Service $service): ContentRevision
    {
        return DB::transaction(function () use ($actor, $service): ContentRevision {
            $service = Service::query()->lockForUpdate()->findOrFail($service->getKey());
            $this->assertCanEdit($actor, $service);
            if ($this->pendingRevision($service)) {
                throw new LogicException('Revisi layanan ini sudah menunggu review.');
            }
            if (! in_array($service->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired, PublicationStatus::Published], true)) {
                throw new LogicException('Layanan tidak dapat diajukan untuk review pada status sekarang.');
            }

            $revision = $this->workingRevision($service) ?? $this->createRevision($actor, $service, $this->publishedSnapshot($service));
            $this->assertPublishableSnapshot($revision->snapshot ?? []);
            $revision->status = PublicationStatus::PendingReview;
            $revision->save();
            if ($service->status !== PublicationStatus::Published) {
                $service->status = PublicationStatus::PendingReview;
                $service->save();
            }
            $this->log($actor, $service, 'service.submitted_for_review', ['revision_id' => $revision->getKey()]);

            return $revision;
        });
    }

    public function requestRevision(User $actor, Service $service, string $note): void
    {
        $note = trim($note);
        if ($note === '') {
            throw new LogicException('Catatan revisi wajib diisi.');
        }

        DB::transaction(function () use ($actor, $service, $note): void {
            $this->assertCanReview($actor);
            $service = Service::query()->lockForUpdate()->findOrFail($service->getKey());
            $revision = $this->pendingRevision($service);
            if (! $revision) {
                throw new LogicException('Hanya revisi yang menunggu review yang dapat dikembalikan.');
            }

            $revision->status = PublicationStatus::RevisionRequired;
            $revision->save();
            if ($service->status !== PublicationStatus::Published) {
                $service->status = PublicationStatus::RevisionRequired;
            }
            $service->reviewer_id = $actor->getKey();
            $service->save();
            $this->log($actor, $service, 'service.revision_requested', ['revision_id' => $revision->getKey(), 'note' => $note]);
        });
    }

    public function publish(User $actor, Service $service): void
    {
        DB::transaction(function () use ($actor, $service): void {
            $service = Service::query()->lockForUpdate()->findOrFail($service->getKey());
            $revision = $this->pendingRevision($service);
            $direct = $revision === null;
            if ($direct) {
                $this->assertCanPublishDirectly($actor, $service);
                $revision = $this->workingRevision($service) ?? $this->createRevision($actor, $service, $this->publishedSnapshot($service));
            } else {
                $this->assertCanReview($actor);
            }

            $snapshot = $revision->snapshot ?? [];
            $this->assertPublishableSnapshot($snapshot);
            $documents = $this->validatedSnapshotDocuments($snapshot);
            foreach ($documents as $document) {
                $media = Media::query()->lockForUpdate()->findOrFail($document['media_id']);
                if ($media->disk !== 'local' || $media->mime_type !== 'application/pdf' || ! Storage::disk('local')->exists($media->path) || ! in_array($media->status, ['pending_review', 'approved'], true)) {
                    throw new LogicException('Salah satu dokumen layanan tidak tersedia untuk diterbitkan.');
                }
                $media->status = 'approved';
                $media->visibility = 'public';
                $media->save();
            }

            $previous = $this->publishedRevision($service);
            if ($previous && (int) $previous->getKey() !== (int) $revision->getKey()) {
                $previous->status = PublicationStatus::Archived;
                $previous->save();
            }

            $this->fillParentFromSnapshot($service, $snapshot);
            $service->status = PublicationStatus::Published;
            $service->reviewer_id = $actor->getKey();
            $service->published_at = now();
            $service->verified_at = filled($snapshot['source'] ?? null) ? now() : null;
            $service->verified_by = filled($snapshot['source'] ?? null) ? $actor->getKey() : null;
            $service->save();
            $this->replacePublishedDocuments($service, $documents);

            $revision->status = PublicationStatus::Published;
            $revision->published_by = $actor->getKey();
            $revision->published_at = now();
            $revision->save();
            $this->log($actor, $service, $direct ? 'service.published_directly' : 'service.published', [
                'revision_id' => $revision->getKey(),
                'previous_revision_id' => $previous?->getKey(),
            ]);
        });
    }

    public function archive(User $actor, Service $service): void
    {
        DB::transaction(function () use ($actor, $service): void {
            $this->assertCanReview($actor);
            $service = Service::query()->lockForUpdate()->findOrFail($service->getKey());
            if ($service->status !== PublicationStatus::Published) {
                throw new LogicException('Hanya layanan terbit yang dapat diarsipkan.');
            }
            $published = $this->publishedRevision($service);
            ContentRevision::query()->where('content_type', self::TYPE)->where('content_id', $service->getKey())
                ->whereIn('status', array_map(fn (PublicationStatus $status): string => $status->value, self::WORKING_STATUSES))
                ->update(['status' => PublicationStatus::Archived->value]);
            if ($published) {
                $published->status = PublicationStatus::Archived;
                $published->save();
            }
            $service->status = PublicationStatus::Archived;
            $service->save();
            $this->log($actor, $service, 'service.archived', ['revision_id' => $published?->getKey()]);
        });
    }

    public function reopen(User $actor, Service $service): void
    {
        DB::transaction(function () use ($actor, $service): void {
            $this->assertCanReview($actor);
            $service = Service::query()->lockForUpdate()->findOrFail($service->getKey());
            if ($service->status !== PublicationStatus::Archived) {
                throw new LogicException('Hanya arsip layanan yang dapat dibuka kembali.');
            }
            $snapshot = $this->publishedSnapshot($service);
            $revision = $this->createRevision($actor, $service, $snapshot);
            $this->fillParentFromSnapshot($service, $snapshot);
            $service->status = PublicationStatus::Draft;
            $service->reviewer_id = $actor->getKey();
            $service->save();
            $this->log($actor, $service, 'service.reopened_as_draft', ['revision_id' => $revision->getKey()]);
        });
    }

    /** @param array<string, mixed> $attributes @param list<int> $removeDocuments @param list<string> $storedPaths */
    private function applyUploads(User $actor, Service $service, ContentRevision $revision, array $attributes, array $removeDocuments, array &$storedPaths): void
    {
        $snapshot = $revision->snapshot ?? [];
        $documents = $snapshot['documents'] ?? [];
        foreach ($removeDocuments as $mediaId) {
            $index = collect($documents)->search(fn (array $document): bool => (int) ($document['media_id'] ?? 0) === (int) $mediaId);
            if ($index === false) {
                throw new AuthorizationException('Dokumen tidak termasuk revisi layanan ini.');
            }
            unset($documents[$index]);
            $this->log($actor, $service, 'service.document_removed', ['revision_id' => $revision->getKey(), 'media_id' => (int) $mediaId]);
        }
        $documents = array_values($documents);

        $files = $attributes['documents'] ?? [];
        if (count($documents) + count($files) > 5) {
            throw ValidationException::withMessages(['documents' => 'Maksimal lima dokumen pada satu layanan.']);
        }
        foreach ($files as $item) {
            $upload = $item['file'];
            $path = $upload->store('services', 'local');
            if (! $path) {
                throw new LogicException('Dokumen layanan gagal disimpan.');
            }
            $storedPaths[] = $path;
            $safeName = Str::limit(basename(str_replace(["\r", "\n", '"', '\\'], '', $upload->getClientOriginalName())), 255, '');
            $media = new Media;
            $media->disk = 'local';
            $media->path = $path;
            $media->original_name_safe = $safeName !== '' ? $safeName : 'dokumen.pdf';
            $media->mime_type = $upload->getMimeType() ?: 'application/octet-stream';
            $media->size_bytes = $upload->getSize();
            $media->uploader_id = $actor->getKey();
            $media->caption = trim((string) ($item['description'] ?? '')) ?: null;
            $media->status = 'pending_review';
            $media->visibility = 'private';
            $media->save();
            $documents[] = [
                'media_id' => $media->getKey(),
                'label' => trim((string) ($item['label'] ?? $safeName)),
                'description' => trim((string) ($item['description'] ?? '')),
                'sort_order' => count($documents),
            ];
            $this->log($actor, $service, 'service.document_uploaded', ['revision_id' => $revision->getKey(), 'media_id' => $media->getKey()]);
        }
        $snapshot['documents'] = $documents;
        $revision->snapshot = $snapshot;
        $revision->save();
    }

    /** @param array<string, mixed> $attributes @return array<string, mixed> */
    private function contentSnapshot(array $attributes): array
    {
        $fields = ['title', 'summary', 'description', 'requirements', 'procedure', 'official_time', 'official_fee', 'location', 'source'];
        $snapshot = [];
        foreach ($fields as $field) {
            $snapshot[$field] = isset($attributes[$field]) ? trim((string) $attributes[$field]) : null;
        }
        $snapshot['slug'] = Str::slug($snapshot['title'] ?? '');

        return $snapshot;
    }

    /** @param array<string, mixed> $snapshot */
    private function fillParentFromSnapshot(Service $service, array $snapshot): void
    {
        foreach (['title', 'requirements', 'procedure', 'official_time', 'official_fee', 'source'] as $field) {
            $service->setAttribute($field, $snapshot[$field] ?? null);
        }
        if (isset($snapshot['slug'])) {
            $service->slug = $snapshot['slug'];
        }
    }

    /** @param array<string, mixed> $snapshot */
    private function assertPublishableSnapshot(array $snapshot): void
    {
        foreach (['title', 'summary', 'description', 'requirements', 'procedure'] as $field) {
            if (trim((string) ($snapshot[$field] ?? '')) === '') {
                throw ValidationException::withMessages([$field => 'Bagian ini wajib dilengkapi sebelum layanan diajukan atau diterbitkan.']);
            }
        }
        if (filled($snapshot['official_fee'] ?? null) && blank($snapshot['source'] ?? null)) {
            throw ValidationException::withMessages(['source' => 'Cantumkan sumber resmi untuk memverifikasi informasi biaya.']);
        }
        $this->validatedSnapshotDocuments($snapshot);
    }

    /** @param array<string, mixed> $snapshot @return list<array{media_id:int,label:string,description:string,sort_order:int}> */
    private function validatedSnapshotDocuments(array $snapshot): array
    {
        $documents = $snapshot['documents'] ?? [];
        if (! is_array($documents) || count($documents) > 5) {
            throw ValidationException::withMessages(['documents' => 'Daftar dokumen layanan tidak valid.']);
        }
        $valid = [];
        foreach (array_values($documents) as $position => $document) {
            if (! is_array($document) || ! isset($document['media_id'], $document['label'])) {
                throw ValidationException::withMessages(['documents' => 'Informasi dokumen layanan tidak lengkap.']);
            }
            $media = Media::query()->find($document['media_id']);
            if (! $media || $media->mime_type !== 'application/pdf' || $media->disk !== 'local' || ! Storage::disk('local')->exists($media->path)) {
                throw ValidationException::withMessages(['documents' => 'Dokumen PDF layanan tidak valid atau tidak tersedia.']);
            }
            $valid[] = [
                'media_id' => (int) $media->getKey(),
                'label' => trim((string) $document['label']),
                'description' => trim((string) ($document['description'] ?? '')),
                'sort_order' => $position,
            ];
        }

        return $valid;
    }

    /** @param list<array{media_id:int,label:string,description:string,sort_order:int}> $documents */
    private function replacePublishedDocuments(Service $service, array $documents): void
    {
        ServiceDocument::query()->where('service_id', $service->getKey())->delete();
        foreach ($documents as $document) {
            $media = Media::query()->findOrFail($document['media_id']);
            $media->caption = $document['description'] !== '' ? $document['description'] : null;
            $media->save();
            $serviceDocument = new ServiceDocument([
                'label' => $document['label'],
                'sort_order' => $document['sort_order'],
            ]);
            $serviceDocument->media_id = $document['media_id'];
            $service->documents()->save($serviceDocument);
        }
    }

    private function createRevision(User $actor, Service $service, array $snapshot): ContentRevision
    {
        $revision = new ContentRevision([
            'content_type' => self::TYPE,
            'content_id' => $service->getKey(),
            'revision_number' => (int) ContentRevision::query()->where('content_type', self::TYPE)->where('content_id', $service->getKey())->max('revision_number') + 1,
            'snapshot' => $snapshot,
            'status' => PublicationStatus::Draft,
        ]);
        $revision->created_by = $actor->getKey();
        $revision->save();

        return $revision;
    }

    private function publishedRevision(Service $service): ?ContentRevision
    {
        return ContentRevision::query()->where('content_type', self::TYPE)->where('content_id', $service->getKey())
            ->whereNotNull('published_by')->whereNotNull('published_at')->orderByDesc('published_at')->orderByDesc('revision_number')->first();
    }

    /** @return array<string, mixed> */
    private function publishedSnapshot(Service $service): array
    {
        return $this->publishedRevision($service)?->snapshot ?? $this->snapshotFromParent($service);
    }

    /** @return array<string, mixed> */
    private function snapshotFromParent(Service $service): array
    {
        return [
            'title' => $service->title,
            'slug' => $service->slug,
            'summary' => '',
            'description' => '',
            'requirements' => $service->requirements,
            'procedure' => $service->procedure,
            'official_time' => $service->official_time,
            'official_fee' => $service->official_fee,
            'location' => null,
            'source' => $service->source,
            'documents' => $service->documents()->with('media')->get()->map(fn (ServiceDocument $document): array => [
                'media_id' => (int) $document->media_id,
                'label' => $document->label,
                'description' => $document->media?->caption ?? '',
                'sort_order' => $document->sort_order,
            ])->all(),
        ];
    }

    private function workingRevision(Service $service): ?ContentRevision
    {
        return ContentRevision::query()->where('content_type', self::TYPE)->where('content_id', $service->getKey())
            ->whereIn('status', [PublicationStatus::Draft->value, PublicationStatus::RevisionRequired->value])
            ->orderByDesc('revision_number')->first();
    }

    private function pendingRevision(Service $service): ?ContentRevision
    {
        return ContentRevision::query()->where('content_type', self::TYPE)->where('content_id', $service->getKey())
            ->where('status', PublicationStatus::PendingReview->value)->orderByDesc('revision_number')->first();
    }

    private function assertCanCreate(User $actor): void
    {
        if (! $actor->is_active || ! $actor->roles()->whereIn('slug', Role::SLUGS)->exists()) {
            throw new AuthorizationException('Akun tidak memiliki izin membuat informasi layanan.');
        }
    }

    private function assertCanEdit(User $actor, Service $service): void
    {
        if (! $actor->is_active) {
            throw new AuthorizationException('Akun tidak aktif.');
        }
        if ($actor->roles()->whereIn('slug', [Role::ADMINISTRATOR, Role::SUPER_ADMIN])->exists()) {
            return;
        }
        if (! $actor->roles()->where('slug', Role::EDITOR)->exists()) {
            throw new AuthorizationException('Akun tidak memiliki role untuk mengelola layanan.');
        }
        $assigned = ContentAssignment::query()->where('content_type', self::TYPE)->where('content_id', $service->getKey())
            ->where('assigned_to', $actor->getKey())->where('status', 'active')->exists();
        if (! $assigned && (int) $service->author_id !== (int) $actor->getKey()) {
            throw new AuthorizationException('Layanan ini bukan milik atau tugas Editor tersebut.');
        }
    }

    private function assertCanReview(User $actor): void
    {
        if (! $actor->is_active || ! $actor->roles()->whereIn('slug', [Role::ADMINISTRATOR, Role::SUPER_ADMIN])->exists()) {
            throw new AuthorizationException('Hanya Administrator atau Super Admin aktif yang dapat meninjau layanan.');
        }
    }

    private function assertCanPublishDirectly(User $actor, Service $service): void
    {
        $this->assertCanReview($actor);
        if ($actor->roles()->where('slug', Role::SUPER_ADMIN)->exists()) {
            return;
        }
        $revision = $this->workingRevision($service);
        if ((int) $service->author_id !== (int) $actor->getKey() && (! $revision || (int) $revision->created_by !== (int) $actor->getKey())) {
            throw new AuthorizationException('Administrator hanya dapat menerbitkan draf operasional yang dibuatnya secara langsung.');
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'layanan';
        $slug = $base;
        $suffix = 2;
        while (Service::query()->where('slug', $slug)->exists()) {
            $slug = Str::limit($base, 230, '').'-'.$suffix++;
        }

        return $slug;
    }

    private function log(User $actor, Service $service, string $action, array $metadata): void
    {
        $log = new ActivityLog(['action' => $action, 'subject_type' => self::TYPE, 'subject_id' => $service->getKey(), 'metadata' => $metadata]);
        $log->actor_id = $actor->getKey();
        $log->save();
    }

    /** @param list<string> $paths */
    private function deleteStoredPaths(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            Storage::disk('local')->delete($path);
        }
    }
}
