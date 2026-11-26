<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Resource;
use App\Models\ToolFeedback;
use App\Models\Visit;
use App\Support\AdminAnalytics;
use App\Support\HotFetchTelemetry;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * 后台仪表盘。
     */
    public function __invoke(): View
    {
        $stats = [
            'total' => Post::count(),
            'published' => Post::where('status', 'published')->count(),
            'draft' => Post::where('status', 'draft')->count(),
            'categories' => Category::count(),
            'pages' => Page::count(),
            'blocks' => Block::count(),
            'blocksEnabled' => Block::query()->enabled()->count(),
            'resources' => Resource::count(),
            'downloads' => (int) Resource::sum('downloads'),
            'views' => (int) Post::sum('views'),
            'visitsToday' => Visit::query()->where('visited_at', '>=', today())->count(),
            'visitsTotal' => Visit::query()->count(),
        ];

        $lastHotFetch = HotFetchTelemetry::last();
        $hotFetchAlert = is_array($lastHotFetch) && (int) ($lastHotFetch['failed'] ?? 0) > 0;

        return view('admin.dashboard', [
            'stats' => $stats,
            'latestPosts' => Post::with('category')->latest('updated_at')->take(5)->get(),
            'topPosts' => Post::with('category')->orderByDesc('views')->take(5)->get(),
            'visitTrend' => AdminAnalytics::visitDailyTrend(14),
            'toolTrend' => AdminAnalytics::toolDailyTrend(14),
            'topPaths' => AdminAnalytics::visitTopPaths(8, 7),
            'toolUsage' => AdminAnalytics::toolUsageRank(10),
            'feedbackPending' => ToolFeedback::query()->pending()->count(),
            'lastHotFetch' => $lastHotFetch,
            'hotFetchAlert' => $hotFetchAlert,
        ]);
    }
}
