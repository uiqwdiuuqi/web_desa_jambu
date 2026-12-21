<?php

namespace App\Http\Controllers;

use App\Models\ContentAssignment;
use App\Models\Media;
use App\Models\News;
use App\Models\Role;
use App\Services\NewsWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class NewsCoverImageController extends Controller
{
    public function forReview(Request $request, News $news, NewsWorkflowService $newsWorkflowService): Response
    {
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

        $revision = $newsWorkflowService->previewRevision($news);
        $mediaId = $revision?->snapshot['cover_media_id'] ?? $news->cover_media_id;
        $media = $mediaId ? Media::query()->find($mediaId) : null;

        abort_unless(
            $media
            && in_array($media->status, ['pending_review', 'approved'], true)
            && $media->disk === 'local'
            && in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)
            && Storage::disk('local')->exists($media->path),
            404
        );

        return response(Storage::disk('local')->get($media->path), 200, [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function publicImage(Media $media): Response
    {
        $media = Media::query()
            ->approvedPublic()
            ->whereKey($media->getKey())
            ->firstOrFail();

        abort_unless(
            $media->disk === 'local'
            && in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)
            && Storage::disk('local')->exists($media->path),
            404
        );

        return response(Storage::disk('local')->get($media->path), 200, [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
