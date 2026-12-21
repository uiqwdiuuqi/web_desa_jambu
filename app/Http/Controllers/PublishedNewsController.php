<?php

namespace App\Http\Controllers;

use App\Enums\PublicationStatus;
use App\Models\News;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PublishedNewsController extends Controller
{
    public function show(News $news): View
    {
        if ($news->status !== PublicationStatus::Published || $news->published_at === null) {
            throw new NotFoundHttpException;
        }

        $news->load(['author', 'category', 'coverMedia' => fn ($query) => $query->approvedPublic()]);

        return view('pages.news.show', compact('news'));
    }
}
