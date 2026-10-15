<?php

namespace App\Services;

use App\Services\Music\MetingClient;
use App\Services\Music\MetingException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Number;

/**
 * 音乐搜索：聚合各平台结果，并把「试听地址」换成站内签名代理地址。
 *
 * 为什么要代理而不是让浏览器直连平台 CDN：
 *  1. 平台直链多为 http，https 站点直接播放会被浏览器按混合内容拦掉；
 *  2. 平台 CDN 会校验 Referer，带本站域名请求时容易 403；
 *  3. 直链里带着账号 / 设备相关的令牌参数，不适合原样暴露给访客。
 * 代理同时解决这三点，代价是音频流量过一次服务器。
 */
class MusicService
{
    public function __construct(protected MetingClient $client) {}

    public function isEnabled(): bool
    {
        return (bool) config('tool_music.enabled', true);
    }

    /**
     * 边车是否在线：工具页据此决定是否给出「服务未启动」的提示。
     *
     * 页面渲染时也会问一次，这里加一层短缓存——边车没启动时虽然连接会被立刻拒绝，
     * 但没必要每次打开页面都去试探一次。
     */
    public function isOnline(): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        return Cache::remember('tool-music:online', 30, fn (): bool => $this->client->isOnline());
    }

    /**
     * 已接入的平台（顺序即前台展示顺序）。
     *
     * @return array<string, array{key: string, label: string, playable: bool}>
     */
    public function platforms(): array
    {
        $platforms = [];

        foreach ((array) config('tool_music.platforms', []) as $key => $meta) {
            $platforms[(string) $key] = [
                'key' => (string) $key,
                'label' => (string) ($meta['label'] ?? $key),
                'playable' => (bool) ($meta['playable'] ?? false),
                'page' => (string) ($meta['page'] ?? ''),
            ];
        }

        return $platforms;
    }

    /**
     * 搜索并汇总各平台结果。
     *
     * @param  array<int, string>  $sites
     * @return array{keyword: string, page: int, total: int, platforms: array<int, array<string, mixed>>, songs: array<int, array<string, mixed>>, errors: array<int, array<string, mixed>>}
     */
    public function search(string $keyword, array $sites, int $page = 1): array
    {
        $keyword = trim($keyword);

        if ($keyword === '') {
            throw new MetingException('请先输入歌曲名或歌手名。', 422);
        }

        $platforms = $this->platforms();
        $sites = $this->normalizeSites($sites, array_keys($platforms));

        if ($sites === []) {
            throw new MetingException('没有可用的音乐平台。', 503);
        }

        $page = max(1, $page);
        $limit = max(5, (int) config('tool_music.limit', 20));
        $ttl = max(0, (int) config('tool_music.cache_ttl', 300));
        $cacheKey = 'tool-music:search:'.md5($keyword.'|'.implode(',', $sites).'|'.$page);

        $raw = $ttl > 0 ? Cache::get($cacheKey) : null;

        if (! is_array($raw)) {
            // 单个平台的失败由客户端收敛进结果里，这里不会因为某一家挂掉而整体失败
            $raw = $this->client->searchMany($sites, $keyword, $page, $limit);

            if ($ttl > 0) {
                Cache::put($cacheKey, $raw, $ttl);
            }
        }

        $songs = [];
        $summary = [];
        $errors = [];

        foreach ($sites as $site) {
            $meta = $platforms[$site];
            $result = $raw[$site] ?? ['songs' => [], 'error' => null];
            $resultSongs = is_array($result['songs'] ?? null) ? $result['songs'] : [];

            $summary[] = [
                'key' => $site,
                'label' => $meta['label'],
                'playable' => $meta['playable'],
                'count' => count($resultSongs),
            ];

            if (filled($result['error'] ?? null)) {
                $errors[] = ['key' => $site, 'label' => $meta['label'], 'message' => (string) $result['error']];
            }

            foreach ($resultSongs as $song) {
                $songs[] = $this->formatSong($song, $site, $meta);
            }
        }

        return [
            'keyword' => $keyword,
            'page' => $page,
            'total' => count($songs),
            'platforms' => $summary,
            'songs' => $songs,
            'errors' => $errors,
        ];
    }

    /**
     * 把「平台 + 歌曲 id」换成站内签名的试听代理地址。
     *
     * 地址在这里一次性解析好、写进代理链接的签名参数里：播放器为拖动进度条会连续发起多次
     * Range 请求，如果每次都在代理里重新向平台解析，既慢又很容易触发平台的频率限制。
     *
     * @return array{url: string, bitrate: int, size: int, size_text: string}
     */
    public function resolveStream(string $site, string $id): array
    {
        $platforms = $this->platforms();

        if (! isset($platforms[$site])) {
            throw new MetingException('未知的音乐平台。', 422);
        }

        if (! $platforms[$site]['playable']) {
            throw new MetingException($platforms[$site]['label'].'当前只提供搜索，请到对应平台收听。', 422);
        }

        $id = trim($id);

        if ($id === '') {
            throw new MetingException('缺少歌曲 id。', 422);
        }

        $resolved = $this->client->url($site, $id, max(0, (int) config('tool_music.bitrate', 320)));
        $url = $resolved['url'];

        if (! $this->isStreamable($url)) {
            throw new MetingException('平台返回的试听地址不可用。', 502);
        }

        $expires = now()->addSeconds(max(300, (int) config('tool_music.stream_ttl', 21600)))->timestamp;

        return [
            'url' => route('api.tools.music.stream', [
                'url' => $url,
                'e' => $expires,
                'sig' => $this->streamSignature($url, $expires),
            ]),
            'bitrate' => $resolved['bitrate'],
            'size' => $resolved['size'],
            'size_text' => Number::fileSize(max(0, $resolved['size'])),
        ];
    }

    /**
     * 校验试听代理请求的签名与有效期。
     */
    public function verifyStreamRequest(string $url, int $expires, string $signature): bool
    {
        return $this->isStreamable($url)
            && $expires >= now()->timestamp
            && $signature !== ''
            && hash_equals($this->streamSignature($url, $expires), $signature);
    }

    /**
     * 试听直链的白名单校验。
     *
     * 地址虽然来自我们自己的边车，但会把用户可控的 id 拼进上游请求，
     * 因此仍然限制成 http / https，并拒绝解析到内网地址的域名，避免代理被当成内网探测工具。
     */
    public function isStreamable(string $url): bool
    {
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return false;
        }

        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return false;
        }

        $host = (string) $parts['host'];

        // 域名交给 DNS，这里只挡掉直接写成内网 IP 的情况
        if (filter_var($host, FILTER_VALIDATE_IP) === false) {
            return true;
        }

        return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    protected function streamSignature(string $url, int $expires): string
    {
        return substr(hash_hmac('sha256', $expires.'|'.$url, (string) config('app.key')), 0, 32);
    }

    /**
     * 统一成前台直接可用的结构。
     *
     * @param  array<string, mixed>  $song
     * @param  array{key: string, label: string, playable: bool, page: string}  $platform
     * @return array<string, mixed>
     */
    protected function formatSong(array $song, string $site, array $platform): array
    {
        $artists = array_values(array_filter(array_map(
            static fn ($item): string => trim((string) $item),
            (array) ($song['artist'] ?? []),
        ), static fn (string $item): bool => $item !== ''));

        $id = (string) ($song['url_id'] ?? $song['id'] ?? '');

        return [
            // 同一首歌在不同平台是不同 id，试听入参必须带上平台
            'key' => $site.':'.$id,
            'site' => $site,
            'site_label' => $platform['label'],
            'playable' => $platform['playable'],
            'id' => $id,
            'page_url' => $this->pageUrl($platform['page'], $id),
            'name' => (string) ($song['name'] ?? '未知歌曲'),
            'artist' => implode(' / ', $artists),
            'album' => (string) ($song['album'] ?? ''),
        ];
    }

    /**
     * 拼出歌曲在原平台的页面地址。
     *
     * 它除了给用户一条「去官方客户端听」的路，也是网易云这类只做搜索展示的平台唯一的收听入口，
     * 所以拿不到 id 时返回空串，由前台把链接整个省掉。
     */
    protected function pageUrl(string $template, string $id): string
    {
        if ($template === '' || $id === '') {
            return '';
        }

        return str_replace('{id}', rawurlencode($id), $template);
    }

    /**
     * 过滤出配置里存在的平台，不传则用全部。
     *
     * @param  array<int, string>  $sites
     * @param  array<int, string>  $allowed
     * @return array<int, string>
     */
    protected function normalizeSites(array $sites, array $allowed): array
    {
        $sites = array_values(array_unique(array_map('strval', $sites)));
        $sites = array_values(array_filter($sites, static fn (string $site): bool => in_array($site, $allowed, true)));

        return $sites === [] ? $allowed : $sites;
    }
}
