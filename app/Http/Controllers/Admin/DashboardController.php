<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContentRevision;
use App\Models\News;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $statistics = [
            'users' => User::query()->count(),
            'active_users' => User::query()->where('is_active', true)->count(),
            'news' => News::query()->count(),
            'published_news' => News::published()->count(),
            'pending_reviews' => ContentRevision::query()
                ->where('content_type', 'news')
                ->where('status', PublicationStatus::PendingReview->value)
                ->count(),
        ];
        $recentActivity = ActivityLog::query()
            ->with('actor:id,name')
            ->latest('created_at')
            ->limit(6)
            ->get();

        return view('admin.dashboard.index', compact('statistics', 'recentActivity'));
    }
}
