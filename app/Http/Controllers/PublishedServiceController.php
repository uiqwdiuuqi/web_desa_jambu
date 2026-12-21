<?php

namespace App\Http\Controllers;

use App\Enums\PublicationStatus;
use App\Models\ContentRevision;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PublishedServiceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:120']]);
        $query = Service::published();
        if (! empty($filters['search'])) {
            $term = trim($filters['search']);
            $query->where(fn ($builder) => $builder->where('title', 'like', '%'.$term.'%')->orWhere('slug', 'like', '%'.$term.'%'));
        }
        $services = $query->orderBy('title')->orderBy('id')->paginate(12)->withQueryString();
        $this->attachPublishedSnapshots($services->getCollection());

        return view('pages.services.index', compact('services'));
    }

    public function show(Service $service): View
    {
        abort_unless($service->status === PublicationStatus::Published && $service->published_at !== null, 404);
        $revision = $this->publishedRevision($service);
        $this->applySnapshot($service, $revision);
        $documents = $service->documents()->with(['media' => fn ($query) => $query->approvedPublic()])->get()
            ->filter(fn ($document): bool => $document->media !== null);

        return view('pages.services.show', compact('service', 'revision', 'documents'));
    }

    /** @param Collection<int, Service> $services */
    private function attachPublishedSnapshots($services): void
    {
        $revisions = ContentRevision::query()->where('content_type', 'service')
            ->whereIn('content_id', $services->modelKeys())
            ->where('status', PublicationStatus::Published->value)->whereNotNull('published_at')
            ->orderByDesc('published_at')->orderByDesc('revision_number')->get()->unique('content_id')->keyBy('content_id');

        foreach ($services as $service) {
            $revision = $revisions->get($service->getKey());
            if ($revision) {
                $this->applySnapshot($service, $revision);
            }
        }
    }

    private function publishedRevision(Service $service): ContentRevision
    {
        return ContentRevision::query()->where('content_type', 'service')->where('content_id', $service->getKey())
            ->where('status', PublicationStatus::Published->value)->whereNotNull('published_at')
            ->orderByDesc('published_at')->orderByDesc('revision_number')->firstOrFail();
    }

    private function applySnapshot(Service $service, ContentRevision $revision): void
    {
        foreach (['summary', 'description', 'location'] as $field) {
            $service->setAttribute($field, $revision->snapshot[$field] ?? null);
        }
        $service->setAttribute('published_revision_number', $revision->revision_number);
    }
}
