<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\Service;
use App\Models\ServiceDocument;
use App\Services\ServiceWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ServiceDocumentController extends Controller
{
    public function privateFile(Request $request, Service $service, Media $media, ServiceWorkflowService $workflow): Response
    {
        Gate::authorize('view', $service);
        $revision = $workflow->previewRevision($service);
        $snapshotDocuments = $revision?->snapshot['documents'] ?? [];
        $isInRevision = collect($snapshotDocuments)->contains(fn (array $document): bool => (int) ($document['media_id'] ?? 0) === (int) $media->getKey());
        $isPublishedDocument = $service->documents()->where('media_id', $media->getKey())->exists();
        abort_unless($isInRevision || $isPublishedDocument, 404);

        return $this->fileResponse($media, false);
    }

    public function publicFile(Service $service, ServiceDocument $document): Response
    {
        abort_unless(
            Service::published()->whereKey($service->getKey())->exists()
                && (int) $document->service_id === (int) $service->getKey()
                && $document->media()->approvedPublic()->exists(),
            404,
        );

        return $this->fileResponse($document->media, true);
    }

    private function fileResponse(Media $media, bool $public): Response
    {
        abort_unless(
            $media->disk === 'local'
                && $media->mime_type === 'application/pdf'
                && Storage::disk('local')->exists($media->path)
                && (! $public || ($media->status === 'approved' && $media->visibility === 'public')),
            404,
        );
        $name = Str::ascii(preg_replace('/[\r\n"\\\\]/', '', basename($media->original_name_safe)) ?: 'dokumen.pdf');

        return response(Storage::disk('local')->get($media->path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($public ? 'attachment' : 'inline').'; filename="'.$name.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
