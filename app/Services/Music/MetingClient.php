<?php

namespace App\Services\Music;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * 音乐边车服务（music-service/）的 HTTP 客户端。
 *
 * 平台的签名、Cookie 与网关差异全部由边车负责，这里只做三件事：
 * 1. 统一请求头（令牌、超时）与地址；
 * 2. 把响应收敛成「成功就是数组、失败就抛 MetingException」；
 * 3. 支持多平台并行搜索，避免逐个平台串行等待。
 */
class MetingClient
{
    public function endpoint(): string
    {
        return (string) config('tool_music.endpoint', 'http://127.0.0.1:18765');
    }

    /**
     * 是否具备调用条件：已启用且两端令牌都配好了。
     *
     * 令牌没配就不发请求——边车会回 401，绕一圈再报错的排查成本比直接说清楚高得多。
     */
    public function isReady(): bool
    {
        return (bool) config('tool_music.enabled', true)
            && trim((string) config('tool_music.token', '')) !== '';
    }

    /**
     * 边车是否在线，供工具页显示服务状态。
     */
    public function isOnline(): bool
    {
        if (! $this->isReady()) {
            return false;
        }

        try {
            return $this->request()->get($this->endpoint().'/health')->successful();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * 并行搜索多个平台。
     *
     * 单个平台失败不影响其它平台，失败原因回填在各自的结果里，交由上层决定怎么提示。
     *
     * @param  list<string>  $sites
     * @return array<string, array{songs: array<int, array<string, mixed>>, error: string|null}>
     */
    public function searchMany(array $sites, string $keyword, int $page, int $limit): array
    {
        $this->guard();

        if ($sites === []) {
            return [];
        }

        $responses = Http::pool(function (Pool $pool) use ($sites, $keyword, $page, $limit): void {
            foreach ($sites as $site) {
                $this->configure($pool->as($site))->get($this->endpoint().'/search', [
                    'site' => $site,
                    'keyword' => $keyword,
                    'page' => $page,
                    'limit' => $limit,
                ]);
            }
        });

        $results = [];

        foreach ($sites as $site) {
            try {
                $payload = $this->decode($responses[$site] ?? null);
                $songs = $payload['songs'] ?? [];

                $results[$site] = [
                    'songs' => is_array($songs) ? array_values(array_filter($songs, 'is_array')) : [],
                    'error' => null,
                ];
            } catch (MetingException $exception) {
                $results[$site] = ['songs' => [], 'error' => $exception->getMessage()];
            }
        }

        return $results;
    }

    /**
     * 取某首歌的播放地址。
     *
     * @return array{url: string, size: int, bitrate: int}
     */
    public function url(string $site, string $id, int $bitrate): array
    {
        $this->guard();

        $payload = $this->decode($this->request()->get($this->endpoint().'/url', [
            'site' => $site,
            'id' => $id,
            'bitrate' => $bitrate,
        ]));

        $url = (string) ($payload['url'] ?? '');

        if ($url === '') {
            throw new MetingException('平台没有返回可播放的地址。', 404);
        }

        return [
            'url' => $url,
            'size' => max(0, (int) ($payload['size'] ?? 0)),
            'bitrate' => max(0, (int) ($payload['bitrate'] ?? 0)),
        ];
    }

    /**
     * 把响应解成数组。
     *
     * 网络异常、地址不通、非 JSON、边车返回的 error 全部收敛成 MetingException，
     * 这样上层只需要处理一种错误类型。
     *
     * @return array<string, mixed>
     */
    protected function decode(mixed $response): array
    {
        if ($response instanceof Throwable) {
            throw new MetingException('音乐服务无法连接，请稍后重试。', 503);
        }

        if (! $response instanceof Response) {
            throw new MetingException('音乐服务返回了无法识别的响应。', 502);
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new MetingException('音乐服务返回的内容不是 JSON。', 502);
        }

        if (($payload['ok'] ?? false) !== true) {
            $status = $response->status();

            throw new MetingException(
                (string) ($payload['error'] ?? '音乐服务返回了未知错误。'),
                $status >= 400 && $status < 500 ? $status : 502,
            );
        }

        return $payload;
    }

    /**
     * 未启用或没配令牌时直接抛错。
     *
     * 令牌是两端唯一的约定，缺了它边车会回 401；在这里就说清楚原因，比拿 401 去猜要省事。
     */
    protected function guard(): void
    {
        if (! (bool) config('tool_music.enabled', true)) {
            throw new MetingException('音乐搜索功能已关闭。', 503);
        }

        if (trim((string) config('tool_music.token', '')) === '') {
            throw new MetingException('音乐服务尚未配置访问令牌（TOOL_MUSIC_TOKEN）。', 503);
        }
    }

    protected function request(): PendingRequest
    {
        return $this->configure(Http::acceptJson());
    }

    protected function configure(PendingRequest $request): PendingRequest
    {
        return $request
            ->withHeaders(['X-Meting-Token' => (string) config('tool_music.token', '')])
            ->timeout(max(3, (int) config('tool_music.timeout', 15)))
            ->connectTimeout(max(1, (int) config('tool_music.connect_timeout', 3)));
    }
}
