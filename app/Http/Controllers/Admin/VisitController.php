<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Visit;
use App\Support\AdminAnalytics;
use App\Support\AdminCsvExporter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VisitController extends Controller
{
    /**
     * 可选的时间范围。
     */
    protected const RANGES = [
        'today' => '今天',
        '7d' => '最近 7 天',
        '30d' => '最近 30 天',
        'all' => '全部时间',
    ];

    /**
     * 可选的访问来源。
     */
    protected const AREAS = [
        'all' => '全部来源',
        Visit::AREA_FRONT => '前台访客',
        Visit::AREA_ADMIN => '后台操作',
    ];

    /**
     * 访客记录：概览统计 + 关键词 / 国家 / 来源 / 时间范围筛选 + 分页。
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $country = trim((string) $request->query('country', ''));
        $range = (string) $request->query('range', 'all');
        $range = array_key_exists($range, self::RANGES) ? $range : 'all';
        $area = (string) $request->query('area', 'all');
        $area = array_key_exists($area, self::AREAS) ? $area : 'all';
        $humansOnly = $request->boolean('humans');

        $visits = $this->filteredQuery($request)
            ->latest('visited_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.visits.index', [
            'visits' => $visits,
            'search' => $search,
            'country' => $country,
            'range' => $range,
            'area' => $area,
            'humansOnly' => $humansOnly,
            'ranges' => self::RANGES,
            'areas' => self::AREAS,
            'summary' => Visit::summary(),
            'countries' => Visit::countryOptions(),
            'topCountries' => Visit::topCountries(),
            'visitTrend' => AdminAnalytics::visitDailyTrend(14),
            'topPaths' => AdminAnalytics::visitTopPaths(10, 7),
        ]);
    }

    /**
     * 导出当前筛选条件下的访客记录（最多 5000 条）。
     */
    public function export(Request $request): StreamedResponse
    {
        $filename = 'visits-'.now()->format('Y-m-d-His').'.csv';

        $rows = $this->filteredQuery($request)
            ->latest('visited_at')
            ->limit(5000)
            ->lazy()
            ->map(fn (Visit $visit): array => [
                $visit->visited_at?->format('Y-m-d H:i:s') ?? '',
                $visit->ip,
                $visit->areaLabel(),
                $visit->path,
                $visit->methodLabel(),
                $visit->locationText(),
                $visit->refererHost() ?? '',
                $visit->deviceLabel(),
                $visit->browserLabel(),
                $visit->is_bot ? '是' : '否',
            ]);

        return AdminCsvExporter::download($filename, [
            '访问时间',
            'IP',
            '来源',
            '路径',
            '操作',
            '归属地',
            'Referer',
            '设备',
            '浏览器',
            '爬虫',
        ], $rows);
    }

    protected function filteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->query('q', ''));
        $country = trim((string) $request->query('country', ''));
        $range = (string) $request->query('range', 'all');
        $range = array_key_exists($range, self::RANGES) ? $range : 'all';
        $area = (string) $request->query('area', 'all');
        $area = array_key_exists($area, self::AREAS) ? $area : 'all';
        $humansOnly = $request->boolean('humans');

        return Visit::query()
            ->search($search)
            ->when($country !== '', fn ($query) => $query->where('country', $country))
            ->when($area !== 'all', fn ($query) => $query->where('area', $area))
            ->when($humansOnly, fn ($query) => $query->where('is_bot', false))
            ->when($range === 'today', fn ($query) => $query->where('visited_at', '>=', today()))
            ->when($range === '7d', fn ($query) => $query->where('visited_at', '>=', now()->subDays(7)))
            ->when($range === '30d', fn ($query) => $query->where('visited_at', '>=', now()->subDays(30)));
    }

    /**
     * 清空全部访客记录。
     */
    public function destroy(): RedirectResponse
    {
        $deleted = Visit::query()->delete();

        return redirect()
            ->route('admin.visits.index')
            ->with('success', "已清空 {$deleted} 条访客记录。");
    }
}
