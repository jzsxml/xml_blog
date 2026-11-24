<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\MusicTrack;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 前台音乐盒：曲目列表 + 常驻播放器（切换页面时播放不中断）。
 */
class MusicController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $tag = trim((string) $request->query('tag', ''));

        $tracks = MusicTrack::query()
            ->published()
            ->ordered()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('artist', 'like', "%{$search}%");
            }))
            ->when($tag !== '', fn ($query) => $query->whereJsonContains('tags', $tag))
            ->get();

        return view('blog.music', [
            'tracks' => $tracks,
            'totalDuration' => $tracks->sum('duration'),
            'totalPlays' => (int) $tracks->sum('play_count'),
            'search' => $search,
            'tag' => $tag,
            'tags' => MusicTrack::tagCounts(),
        ]);
    }

    /**
     * 播放器片段：按需加载用。
     *
     * 首屏既不渲染播放器、也不输出歌单；用户点右下角入口或在音乐盒页点播放时，
     * 才由前端来取这一段 HTML，插入 DOM 后再执行播放器脚本（resources/js/music-player.js）。
     */
    public function player(): View
    {
        return view('partials.music-player', [
            'musicTracks' => \App\Providers\AppServiceProvider::musicPlaylist(),
        ]);
    }

    /**
     * 播放量 +1：播放器开始播放某一首时调用，返回最新播放量。
     */
    public function play(MusicTrack $music): JsonResponse
    {
        $music->increment('play_count');
        $music->refresh();

        return response()->json([
            'play_count' => $music->play_count,
            'text' => $music->playCountText(),
        ]);
    }
}
