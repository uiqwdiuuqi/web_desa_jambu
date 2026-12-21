<?php

namespace App\Http\Controllers;

use App\Enums\PublicationStatus;
use App\Models\Announcement;
use App\Models\AnnouncementRevisionMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AnnouncementMediaController extends Controller
{
    public function privateFile(Request $request, Announcement $announcement, AnnouncementRevisionMedia $asset): Response
    {
        Gate::authorize('view', $announcement);
        $revision = $asset->revision;
        abort_unless($revision && $revision->content_type === 'announcement' && (int) $revision->content_id === (int) $announcement->getKey(), 404);

        return $this->fileResponse($asset, false);
    }

    public function publicFile(Announcement $announcement, AnnouncementRevisionMedia $asset): Response
    {
        abort_unless(
            Announcement::published()->whereKey($announcement->getKey())->exists()
                && (int) $asset->content_revision_id === (int) $announcement->published_revision_id
                && $asset->revision?->status === PublicationStatus::Published
                && $asset->revision?->content_type === 'announcement'
                && (int) $asset->revision?->content_id === (int) $announcement->getKey(),
            404,
        );

        abort_unless($asset->media()->approvedPublic()->exists(), 404);

        return $this->fileResponse($asset, true);
    }

    private function fileResponse(AnnouncementRevisionMedia $asset, bool $public): Response
    {
        $asset->loadMissing('media');
        $media = $asset->media;
        abort_unless($media && $media->disk === 'local' && Storage::disk('local')->exists($media->path), 404);

        if ($asset->kind === 'cover') {
            abort_unless(in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true), 404);
            $disposition = 'inline';
        } else {
            abort_unless($asset->kind === 'attachment' && $media->mime_type === 'application/pdf', 404);
            $disposition = $public ? 'attachment' : 'inline';
        }

        $name = Str::ascii(preg_replace('/[\r\n"\\\\]/', '', basename($media->original_name_safe)) ?: 'dokumen.pdf');
        $response = response(Storage::disk('local')->get($media->path), 200, [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => $disposition.'; filename="'.$name.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);

        return $response;
    }
}
