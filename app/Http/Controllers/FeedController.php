<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\SiteSettings;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * 站点订阅：已发布文章的 Atom Feed（/feed）。
 */
class FeedController extends Controller
{
    public const CACHE_KEY = 'seo.feed.atom';

    public function __invoke(): Response
    {
        $xml = Cache::remember(self::CACHE_KEY, now()->addMinutes(15), fn (): string => $this->build());

        return response($xml, 200, [
            'Content-Type' => 'application/atom+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=900',
        ]);
    }

    protected function build(): string
    {
        $siteName = SiteSettings::siteName();
        $siteUrl = rtrim((string) config('app.url'), '/');
        $feedUrl = url('/feed');
        $updated = Post::query()->published()->max('published_at');
        $updatedAt = $updated ? Carbon::parse($updated) : now();

        $posts = Post::query()
            ->published()
            ->with('category')
            ->latest('published_at')
            ->take(30)
            ->get();

        $entries = '';

        foreach ($posts as $post) {
            $link = route('posts.show', $post);
            $summary = $post->excerpt !== ''
                ? (string) $post->excerpt
                : Str::limit(strip_tags((string) $post->content), 280);
            $published = $post->published_at ?? now();

            $entries .= '<entry>'
                .'<title>'.e($post->title).'</title>'
                .'<link rel="alternate" href="'.e($link).'"/>'
                .'<id>'.e($link).'</id>'
                .'<published>'.e($published->toAtomString()).'</published>'
                .'<updated>'.e($published->toAtomString()).'</updated>'
                .'<summary type="html">'.e($summary).'</summary>'
                .'</entry>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<feed xmlns="http://www.w3.org/2005/Atom">'
            .'<title>'.e($siteName).'</title>'
            .'<subtitle>'.e(SiteSettings::description()).'</subtitle>'
            .'<link href="'.e($feedUrl).'" rel="self"/>'
            .'<link href="'.e($siteUrl).'" rel="alternate"/>'
            .'<id>'.e($siteUrl.'/').'</id>'
            .'<updated>'.e($updatedAt->toAtomString()).'</updated>'
            .$entries
            .'</feed>';
    }
}