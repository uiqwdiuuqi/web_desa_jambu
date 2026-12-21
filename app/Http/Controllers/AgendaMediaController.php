<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\Media;
use App\Services\AgendaWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class AgendaMediaController extends Controller
{
    public function privateImage(Request $request, Agenda $agenda, AgendaWorkflowService $workflow): Response
    {
        Gate::authorize('view', $agenda);
        $revision = $workflow->previewRevision($agenda);
        $mediaId = $revision?->snapshot['media_id'] ?? $agenda->media_id;
        $media = $mediaId ? Media::query()->find($mediaId) : null;

        abort_unless($this->isAvailableImage($media, ['pending_review', 'approved']), 404);

        return $this->imageResponse($media, 'private, no-store');
    }

    public function publicImage(Agenda $agenda): Response
    {
        $agenda = Agenda::publishedActive()->whereKey($agenda->getKey())->firstOrFail();
        $media = Media::query()->approvedPublic()->whereKey($agenda->media_id)->first();

        abort_unless($this->isAvailableImage($media, ['approved']), 404);

        return $this->imageResponse($media, 'public, max-age=3600');
    }

    private function isAvailableImage(?Media $media, array $statuses): bool
    {
        return $media !== null
            && $media->disk === 'local'
            && in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)
            && in_array($media->status, $statuses, true)
            && Storage::disk('local')->exists($media->path);
    }

    private function imageResponse(Media $media, string $cacheControl): Response
    {
        return response(Storage::disk('local')->get($media->path), 200, [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $cacheControl,
        ]);
    }
}
