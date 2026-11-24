<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\HotPlatform;
use App\Models\Page;
use App\Models\Post;
use App\Models\Resource;
use App\Models\Tag;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/**
 * sitemap.xml：把前台可访问的内容一次性列给搜索引擎。
 *
 * 只收录「确认能打开」的地址（已发布文章 / 有内容的分类与标签 / 已发布单页与资源），
 * 后台、下载跳转、音频代理这类不进搜索结果。缓存 30 分钟，内容更新后最多延迟半小时。
 */
class SitemapController extends Controller
{
    /**
     * 缓存键：内容变动时由模型事件清理（见 ClearsNavCache）。
     */
    public const CACHE_KEY = 'seo.sitemap';

    public function __invoke(): Response
    {
        $xml = Cache::remember(self::CACHE_KEY, now()->addMinutes(30), fn (): string => $this->build());

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    protected function build(): string
    {
        $urls = [];

        // 固定入口
        $urls[] = $this->url(route('home'), now(), 'daily', '1.0');

        foreach (['posts.index', 'resources.index', 'hot.index', 'bookmarks.index', 'music.index', 'tools.index'] as $name) {
            if (Route::has($name)) {
                $urls[] = $this->url(route($name), null, 'weekly', '0.7');
            }
        }

        // 文章：按更新时间排序，lastmod 让爬虫知道哪些页面真的变了
        foreach (Post::published()->orderByDesc('updated_at')->get(['slug', 'updated_at']) as $post) {
            $urls[] = $this->url(route('posts.show', $post), $post->updated_at, 'monthly', '0.9');
        }

        // 分类与标签：属于聚合页，权重低于文章
        foreach (Category::query()->get(['slug', 'updated_at']) as $category) {
            $urls[] = $this->url(route('categories.show', $category), $category->updated_at, 'weekly', '0.6');
        }

        foreach (Tag::query()->get(['slug', 'updated_at']) as $tag) {
            $urls[] = $this->url(route('tags.show', $tag), $tag->updated_at, 'weekly', '0.5');
        }

        // 单页（关于、隐私政策等）与资源
        foreach (Page::published()->get(['slug', 'updated_at']) as $page) {
            $urls[] = $this->url(route('pages.show', $page), $page->updated_at, 'monthly', '0.6');
        }

        if (Route::has('about')) {
            $urls[] = $this->url(route('about'), null, 'monthly', '0.5');
        }

        foreach (Resource::published()->get(['slug', 'updated_at']) as $resource) {
            $urls[] = $this->url(route('resources.show', $resource), $resource->updated_at, 'monthly', '0.7');
        }

        // 热榜平台页
        foreach (HotPlatform::enabled()->get(['slug', 'updated_at']) as $platform) {
            $urls[] = $this->url(route('hot.show', $platform), $platform->updated_at, 'daily', '0.6');
        }

        // 在线工具：配置里的键就是路由名，Route::has 兜住改名的情况
        foreach (array_keys((array) config('tools.catalog', [])) as $routeName) {
            if (is_string($routeName) && Route::has($routeName)) {
                $urls[] = $this->url(route($routeName), null, 'monthly', '0.6');
            }
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
            .implode('', $urls)
            .'</urlset>'."\n";
    }

    /**
     * 单条 <url>：loc 必须转义（& 在 XML 里非法），lastmod 用 W3C 日期。
     */
    protected function url(string $loc, mixed $lastmod = null, string $changefreq = 'weekly', string $priority = '0.5'): string
    {
        $entry = '  <url><loc>'.e($loc).'</loc>';

        if ($lastmod !== null) {
            $entry .= '<lastmod>'.e(Carbon::parse($lastmod)->toAtomString()).'</lastmod>';
        }

        return $entry.'<changefreq>'.$changefreq.'</changefreq><priority>'.$priority.'</priority></url>'."\n";
    }
}
