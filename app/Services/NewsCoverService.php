<?php

namespace App\Services;

use App\Enums\PublicationStatus;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\News;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class NewsCoverService
{
    public function __construct(
        private readonly NewsWorkflowService $newsWorkflowService,
    ) {}

    public function replace(
        User $actor,
        News $news,
        UploadedFile $file,
        ?string $altText = null,
        ?string $caption = null,
    ): News {
        $this->newsWorkflowService->assertCanEditDraft($actor, $news);

        $mimeType = $file->getMimeType() ?: 'application/octet-stream';
        $sizeBytes = $file->getSize();
        $safeBaseName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));

        if ($safeBaseName === '') {
            $safeBaseName = 'gambar-berita';
        }

        $safeOriginalName = Str::limit(
            $safeBaseName.'.'.$file->extension(),
            255,
            '',
        );

        $path = $file->store('news-covers', 'local');

        if (! $path) {
            throw new RuntimeException('Gambar sampul gagal disimpan.');
        }

        try {
            return DB::transaction(function () use (
                $actor,
                $news,
                $mimeType,
                $sizeBytes,
                $safeOriginalName,
                $path,
                $altText,
                $caption,
            ): News {
                $lockedNews = News::query()
                    ->lockForUpdate()
                    ->findOrFail($news->getKey());

                $this->newsWorkflowService->assertCanEditDraft($actor, $lockedNews);

                $media = new Media;
                $media->disk = 'local';
                $media->path = $path;
                $media->original_name_safe = $safeOriginalName;
                $media->mime_type = $mimeType;
                $media->size_bytes = $sizeBytes;
                $media->uploader_id = $actor->getKey();
                $media->alt_text = $altText;
                $media->caption = $caption;
                $media->status = 'pending_review';
                $media->visibility = 'private';
                $media->save();

                if ($lockedNews->status === PublicationStatus::Published) {
                    $revision = $this->newsWorkflowService->editableRevision($actor, $lockedNews);
                    if (! $revision) {
                        throw new RuntimeException('The news revision must be saved before replacing its cover.');
                    }

                    $snapshot = $revision->snapshot ?? [];
                    $snapshot['cover_media_id'] = $media->getKey();
                    $revision->snapshot = $snapshot;
                    $revision->save();
                } else {
                    $lockedNews->cover_media_id = $media->getKey();
                    $lockedNews->save();
                }

                $log = new ActivityLog([
                    'action' => 'news.cover_uploaded',
                    'subject_type' => 'news',
                    'subject_id' => $lockedNews->getKey(),
                    'metadata' => ['media_id' => $media->getKey()],
                ]);
                $log->actor_id = $actor->getKey();
                $log->save();

                return $lockedNews->refresh();
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }
    }
}
