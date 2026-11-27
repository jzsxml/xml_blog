<?php

namespace App\Services;

use App\Exceptions\QualityNotAvailableException;
use App\Support\Bilibili\Bilibili;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * B 站视频解析：识别地址 → 读取视频信息 → 取回真实播放地址。
 *
 * 解析内核使用开源项目 bilibili-parse（MIT，https://github.com/injahow/bilibili-parse），
 * 源码内置在 app/Support/Bilibili/Bilibili.php，这里负责地址识别、结果整理、缓存与错误提示。
 */
class BilibiliVideoService
{
    /**
     * 清晰度代号 → 说明。
     */
    public const QUALITIES = [
        127 => '8K 超清',
        126 => '杜比视界',
        125 => 'HDR 真彩',
        120 => '4K 超清',
        116 => '1080P 60 帧',
        112 => '1080P 高码率',
        80 => '1080P 高清',
        74 => '720P 60 帧',
        64 => '720P 高清',
        48 => '720P',
        32 => '480P 清晰',
        16 => '360P 流畅',
    ];

    /**
     * 输出格式。
     */
    public const FORMATS = [
        'mp4' => 'MP4 单文件',
        'flv' => 'FLV 单文件',
        'dash' => 'DASH 音视频分离',
    ];

    public const MAX_URL_LENGTH = 500;

    /**
     * 直链缓存时间（秒）。B 站直链有效期约 2 小时，缓存 10 分钟避免频繁请求。
     */
    private const CACHE_TTL = 600;

    /**
     * 视频信息缓存时间（秒）。
     */
    private const INFO_TTL = 1800;

    public const STREAM_CACHE_PREFIX = 'bilibili:stream:';

    /**
     * B 站返回码 / 提示 → 可读的中文说明。
     */
    private const ERROR_MESSAGES = [
        '-404' => '视频不存在或已被删除，请确认地址是否正确。',
        '-403' => '无权访问该视频，可能需要登录（可配置 BILIBILI_SESSDATA 后重试）。',
        '-10403' => '该内容仅限特定地区观看，当前网络环境无法解析。',
        '-352' => 'B 站接口风控拦截，已尝试从视频页读取信息；若仍失败请配置 BILIBILI_SESSDATA 或 BILIBILI_PROXY。',
        '62002' => '该视频已失效或仅作者本人可见。',
        '62004' => '该视频正在审核中，暂时无法播放。',
        '获取信息失败' => '未能取回播放地址，可能是付费、限区或需要登录的内容。',
        '视频清晰度受限，可能需要会员' => '该清晰度需要大会员权限，请降低清晰度，或配置带会员的 SESSDATA。',
        '无访问权限' => '该内容暂无访问权限，可能需要登录或购买。',
        'unknown cid' => '未能识别视频分 P 信息：地址不完整，或服务器 IP 被 B 站风控（可配置 BILIBILI_PROXY 换出口后重试）。',
    ];

    /**
     * 解析视频地址。
     *
     * @return array<string, mixed>
     */
    public function parse(string $input, int $quality = 64, string $format = 'mp4'): array
    {
        $target = $this->resolveTarget($input);
        $quality = $this->normalizeQuality($quality);
        $format = array_key_exists($format, self::FORMATS) ? $format : 'mp4';

        $info = $this->fetchInfo($target);

        if ($target['page'] > $info['pages']) {
            throw new RuntimeException(
                $info['pages'] > 1
                    ? "该视频只有 {$info['pages']} 个分 P，请检查地址中的 p 参数。"
                    : '该视频只有一个分 P，请去掉地址中的 p 参数。',
            );
        }

        $play = $this->playUrls($target, $quality, $format, (int) ($info['cid'] ?? 0));

        $actualQuality = (int) ($play['quality'] ?? $quality);

        // B 站的 MP4 / FLV 单文件通道最高只到 720P，期望更高清晰度时改用 DASH（音视频分离）
        $note = null;

        if ($actualQuality < $quality && $format !== 'dash') {
            try {
                $dash = $this->playUrls($target, $quality, 'dash', (int) ($info['cid'] ?? 0));

                if ((int) ($dash['quality'] ?? 0) > $actualQuality) {
                    $play = $dash;
                    $format = 'dash';
                    $actualQuality = (int) $dash['quality'];
                    $note = 'MP4 / FLV 单文件通道最高只有 720P，已自动改用 DASH 取回 '
                        .$this->qualityLabel($actualQuality).'，音视频为分离的两条轨道。';
                }
            } catch (RuntimeException) {
                // DASH 通道也不可用时保持原结果
            }
        }

        $acceptQuality = array_map('intval', $play['accept_quality'] ?? []);

        sort($acceptQuality);

        return [
            'type' => $target['type'],
            'type_label' => $this->typeLabel($target['type']),
            'bvid' => $target['bvid'],
            'aid' => $target['aid'],
            'epid' => $target['epid'],
            'page' => $target['page'],
            'pages' => $info['pages'],
            'title' => $info['title'],
            'part' => $info['part'],
            'cover' => $info['cover'],
            'author' => $info['author'],
            'views' => $info['views'],
            'views_text' => $this->viewText($info['views']),
            'duration' => $info['duration'],
            'duration_text' => $this->durationText($info['duration']),
            'web_url' => $target['web_url'],
            'format' => $format,
            'format_label' => self::FORMATS[$format],
            'quality' => $actualQuality,
            'quality_label' => $this->qualityLabel($actualQuality),
            'accept_quality' => $acceptQuality,
            'accept_quality_labels' => array_map(
                fn (int $value): string => $this->qualityLabel($value),
                $acceptQuality,
            ),
            'url' => $play['url'] ?? null,
            'backup_url' => $play['backup_url'] ?? null,
            'video_url' => $play['video'] ?? null,
            'audio_url' => $play['audio'] ?? null,
            'play_url' => $play['url'] ?? null,
            'stream_url' => $this->streamUrl($play['url'] ?? null),
            'video_stream_url' => $this->streamUrl($play['video'] ?? null),
            'note' => $note,
            'cookie' => $this->hasCookie(),
            'account' => $this->account(),
            'parsed_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * 当前解析身份：只对外暴露「是否登录 / 是否大会员」。
     *
     * 不返回账号昵称：前台页面与接口响应都不该出现站长自己的 B 站账号名。
     *
     * @return array{logged_in: bool, vip: bool, label: string}
     */
    public function account(): array
    {
        if (! $this->hasCookie()) {
            return [
                'logged_in' => false,
                'vip' => false,
                'label' => '未登录（游客身份，最高 720P）',
            ];
        }

        $data = Cache::remember('bilibili:account', self::INFO_TTL, function (): array {
            try {
                $response = $this->request('https://api.bilibili.com/x/web-interface/nav');

                return (int) ($response['code'] ?? -1) === 0 ? ($response['data'] ?? []) : [];
            } catch (Throwable) {
                return [];
            }
        });

        if (($data['isLogin'] ?? false) !== true) {
            return [
                'logged_in' => false,
                'vip' => false,
                'label' => '登录凭证无效或已过期，按游客身份解析',
            ];
        }

        $vip = (int) ($data['vipStatus'] ?? 0) === 1 && (int) ($data['vipType'] ?? 0) > 0;

        return [
            'logged_in' => true,
            'vip' => $vip,
            'label' => $vip ? '已登录（大会员）' : '已登录（普通用户）',
        ];
    }

    /**
     * 可选的清晰度列表（供页面下拉框使用）。
     *
     * @return list<array{value: int, label: string}>
     */
    public static function qualityOptions(): array
    {
        $options = [];

        foreach (self::QUALITIES as $value => $label) {
            if (in_array($value, [127, 126, 125, 74, 48], true)) {
                continue;
            }

            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }

    /**
     * 识别地址：支持视频链接、BV / av 号、番剧链接与 ep / ss 号、b23.tv 短链，
     * 也支持直接粘贴 App 的分享文案（「【标题】 https://b23.tv/xxxx」）。
     *
     * @return array{type: string, bvid: ?string, aid: ?int, epid: ?int, page: int, web_url: string}
     */
    public function resolveTarget(string $input): array
    {
        $value = trim($input);

        if ($value === '') {
            throw new InvalidArgumentException('请输入 B 站视频地址、BV 号或 av 号。');
        }

        // 先处理分享文案：整段文字里只留 B 站链接，标题等噪音不参与后面的识别
        $value = $this->extractLink($value);

        if (mb_strlen($value) > self::MAX_URL_LENGTH) {
            throw new InvalidArgumentException('地址过长，请粘贴完整的 B 站视频链接。');
        }

        if (preg_match('#^https?://b23\.tv/[0-9A-Za-z]+#i', $value)) {
            $value = $this->expandShortLink($value);
        }

        $page = preg_match('/[?&]p=(\d+)/i', $value, $matched) ? max(1, (int) $matched[1]) : 1;

        // 投稿视频：优先 BV 号，其次 av 号
        if (preg_match('#(?:^|[/=&\s])(?:[Bb][Vv])([0-9A-Za-z]{10})#', $value, $matched)) {
            $bvid = 'BV'.$matched[1];

            return [
                'type' => 'video',
                'bvid' => $bvid,
                'aid' => null,
                'epid' => null,
                'page' => $page,
                'web_url' => "https://www.bilibili.com/video/{$bvid}/".($page > 1 ? "?p={$page}" : ''),
            ];
        }

        if (preg_match('#(?:^|[/=&\s])av(\d{1,12})#i', $value, $matched)) {
            $aid = (int) $matched[1];

            return [
                'type' => 'video',
                'bvid' => null,
                'aid' => $aid,
                'epid' => null,
                'page' => $page,
                'web_url' => "https://www.bilibili.com/video/av{$aid}/".($page > 1 ? "?p={$page}" : ''),
            ];
        }

        // 番剧 / 影视：ep 号；ss 号则取第一集
        $epid = null;

        if (preg_match('#(?:^|[/=&\s])ep(\d{1,10})#i', $value, $matched)) {
            $epid = (int) $matched[1];
        } elseif (preg_match('#(?:^|[/=&\s])ss(\d{1,10})#i', $value, $matched)) {
            $epid = $this->seasonFirstEpisode((int) $matched[1]);
        }

        if ($epid !== null) {
            $type = str_contains($value, '/cheese/') ? 'cheese' : 'bangumi';

            return [
                'type' => $type,
                'bvid' => null,
                'aid' => null,
                'epid' => $epid,
                'page' => 1,
                'web_url' => $type === 'cheese'
                    ? "https://www.bilibili.com/cheese/play/ep{$epid}"
                    : "https://www.bilibili.com/bangumi/play/ep{$epid}",
            ];
        }

        throw new InvalidArgumentException('无法识别该地址，请粘贴 B 站视频页面的链接、BV 号或 av 号。');
    }

    /**
     * 从整段分享文案里取出 B 站链接。
     *
     * App 分享出来的是「【标题 - 哔哩哔哩】 https://b23.tv/xxxx」这种文字，
     * 直接丢给后面的正则匹配不到，所以先把链接挑出来；没有链接时原样返回，
     * 交给后面的 BV / av / ep / ss 识别处理。
     */
    protected function extractLink(string $text): string
    {
        if (! preg_match('#https?://#i', $text)) {
            return $text;
        }

        // 短链：https://b23.tv/oGMGR4e（后面的 ?share_medium=... 用不上，直接截断）
        if (preg_match('#https?://(?:[\w-]+\.)*b23\.tv/[0-9A-Za-z]+#i', $text, $matched)) {
            return $matched[0];
        }

        // 正式链接：保留 ?p=2 这类参数，遇到中文标点或引号就停
        if (preg_match('#https?://(?:[\w-]+\.)*bilibili\.com/[^\s，。；：、！？（）()【】《》「」"\']+#iu', $text, $matched)) {
            return $matched[0];
        }

        return $text;
    }

    /**
     * b23.tv 短链 → 真实地址。
     */
    protected function expandShortLink(string $url): string
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->withOptions(['allow_redirects' => false])
                ->timeout((int) config('bilibili.timeout', 15))
                ->get($url);
        } catch (Throwable) {
            return $url;
        }

        $location = (string) $response->header('Location');

        return $location !== '' ? $location : $url;
    }

    /**
     * ss 号 → 第一集 ep 号。
     */
    protected function seasonFirstEpisode(int $seasonId): int
    {
        $response = $this->request('https://api.bilibili.com/pgc/view/web/season', ['season_id' => $seasonId]);
        $episode = $response['result']['episodes'][0]['id'] ?? null;

        if (empty($episode)) {
            throw new RuntimeException('未找到该番剧的可播放剧集，请改用具体剧集地址。');
        }

        return (int) $episode;
    }

    /**
     * 读取视频基础信息（标题、封面、UP 主、时长等）。
     *
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    protected function fetchInfo(array $target): array
    {
        return Cache::remember(
            // v2：基础上信息里多了 cid，旧缓存没有这个字段，换 key 让它自然过期
            'bilibili:info:v2:'.$this->targetKey($target),
            self::INFO_TTL,
            function () use ($target): array {
                if ($target['type'] === 'video') {
                    return $this->fetchVideoInfoWithFallback($target);
                }

                return $this->fetchBangumiInfo($target);
            },
        );
    }

    /**
     * 投稿视频信息：优先 JSON 接口，失败则从 www 视频页 __INITIAL_STATE__ 兜底。
     *
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    protected function fetchVideoInfoWithFallback(array $target): array
    {
        $apiError = null;

        try {
            return $this->fetchVideoInfo($target);
        } catch (RuntimeException $error) {
            $apiError = $error;
        }

        try {
            return $this->fetchVideoInfoFromPage($target);
        } catch (RuntimeException $pageError) {
            throw $apiError ?? $pageError;
        }
    }

    /**
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    protected function fetchVideoInfo(array $target): array
    {
        $response = $this->request('https://api.bilibili.com/x/web-interface/view', [
            'bvid' => $target['bvid'],
            'aid' => $target['aid'],
        ]);

        $data = $response['data'] ?? null;

        if (empty($data)) {
            throw new RuntimeException($this->errorMessage($response));
        }

        $pages = $data['pages'] ?? [];
        $index = max(0, min($target['page'] - 1, count($pages) - 1));
        $part = $pages[$index] ?? [];

        return [
            'title' => (string) ($data['title'] ?? ''),
            'part' => (string) ($part['part'] ?? ''),
            'cover' => $this->httpsify((string) ($data['pic'] ?? '')),
            'author' => (string) ($data['owner']['name'] ?? ''),
            'views' => (int) ($data['stat']['view'] ?? 0),
            'duration' => (int) ($part['duration'] ?? $data['duration'] ?? 0),
            'pages' => max(1, count($pages)),
            // 透传给解析库，避免它再请求一次 view 接口
            'cid' => (int) ($part['cid'] ?? 0),
        ];
    }

    /**
     * 兜底：从视频页 HTML 的 __INITIAL_STATE__ 取基础信息。
     *
     * 接口被风控（412）时走这条路：页面由 www 域名返回，风控阈值通常比 api 宽松。
     *
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    protected function fetchVideoInfoFromPage(array $target): array
    {
        $id = filled($target['bvid']) ? (string) $target['bvid'] : 'av'.$target['aid'];
        $response = $this->send('https://www.bilibili.com/video/'.$id, []);

        if (! $response->ok()) {
            throw new RuntimeException($this->httpErrorMessage($response->status()));
        }

        $html = $response->body();
        $state = $this->extractStateObject($html);
        $data = $state['videoData'] ?? null;

        if (! is_array($data) || empty($data['title'])) {
            $data = $this->extractVideoDataFromHtml($html);
        }

        if (! is_array($data) || empty($data['title'])) {
            throw new RuntimeException('B 站视频页结构已变更，未能解析出视频信息，请稍后重试或配置 BILIBILI_SESSDATA。');
        }

        $pages = $data['pages'] ?? [];
        $index = max(0, min($target['page'] - 1, count($pages) - 1));
        $part = $pages[$index] ?? [];

        return [
            'title' => (string) ($data['title'] ?? ''),
            'part' => (string) ($part['part'] ?? ''),
            'cover' => $this->httpsify((string) ($data['pic'] ?? '')),
            'author' => (string) ($data['owner']['name'] ?? ''),
            'views' => (int) ($data['stat']['view'] ?? 0),
            'duration' => (int) ($part['duration'] ?? $data['duration'] ?? 0),
            'pages' => max(1, count($pages)),
            // 透传给解析库，避免它再请求一次 view 接口
            'cid' => (int) ($part['cid'] ?? 0),
        ];
    }

    /**
     * 从 HTML 里截取 window.__INITIAL_STATE__ = {...} 并解码成数组。
     *
     * 用正则容易被字符串里的括号带偏，这里按大括号配对截取，并跳过字符串内部。
     *
     * @return array<string, mixed>
     */
    protected function extractStateObject(string $html): array
    {
        $start = strpos($html, '__INITIAL_STATE__');

        if ($start === false) {
            return [];
        }

        $start = strpos($html, '{', $start);

        if ($start === false) {
            return [];
        }

        $depth = 0;
        $inString = false;
        $escaped = false;
        $length = strlen($html);

        for ($i = $start; $i < $length; $i++) {
            $char = $html[$i];

            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($char === '\\') {
                    $escaped = true;
                } elseif ($char === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($char === '"') {
                $inString = true;

                continue;
            }

            if ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                $depth--;

                if ($depth === 0) {
                    $blob = $this->sanitizeJsJson(substr($html, $start, $i - $start + 1));
                    $decoded = json_decode($blob, true);

                    return is_array($decoded) ? $decoded : [];
                }
            }
        }

        return [];
    }

    /**
     * 仅从 HTML 截取 videoData 对象（整段 __INITIAL_STATE__ 过大或含非法 JSON 时）。
     *
     * @return array<string, mixed>|null
     */
    protected function extractVideoDataFromHtml(string $html): ?array
    {
        $needle = '"videoData":';
        $pos = strpos($html, $needle);

        if ($pos === false) {
            return null;
        }

        $brace = strpos($html, '{', $pos + strlen($needle));

        if ($brace === false) {
            return null;
        }

        $slice = $this->sliceJsonBracketed($html, $brace, '{', '}');

        if ($slice === null) {
            return null;
        }

        $decoded = json_decode($this->sanitizeJsJson($slice), true);

        return is_array($decoded) ? $decoded : null;
    }

    protected function sanitizeJsJson(string $json): string
    {
        return str_replace(
            ['undefined', 'NaN', 'Infinity', '-Infinity'],
            ['null', 'null', 'null', 'null'],
            $json,
        );
    }

    /**
     * 从 $start 处的开括号做字符串感知的括号配对，返回完整 JSON 片段（含首尾括号）。
     */
    protected function sliceJsonBracketed(string $text, int $start, string $open, string $close): ?string
    {
        if (($text[$start] ?? '') !== $open) {
            return null;
        }

        $depth = 0;
        $inString = false;
        $escape = false;
        $length = strlen($text);

        for ($i = $start; $i < $length; $i++) {
            $char = $text[$i];

            if ($inString) {
                if ($escape) {
                    $escape = false;

                    continue;
                }

                if ($char === '\\') {
                    $escape = true;

                    continue;
                }

                if ($char === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($char === '"') {
                $inString = true;

                continue;
            }

            if ($char === $open) {
                $depth++;
            } elseif ($char === $close) {
                $depth--;

                if ($depth === 0) {
                    return substr($text, $start, $i - $start + 1);
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    protected function fetchBangumiInfo(array $target): array
    {
        $response = $this->request('https://api.bilibili.com/pgc/view/web/season', [
            'ep_id' => $target['epid'],
        ]);

        $result = $response['result'] ?? null;

        if (empty($result)) {
            throw new RuntimeException($this->errorMessage($response));
        }

        $episodes = $result['episodes'] ?? [];
        $episode = null;

        foreach ($episodes as $item) {
            if ((int) ($item['id'] ?? 0) === (int) $target['epid']) {
                $episode = $item;

                break;
            }
        }

        $episode ??= $episodes[0] ?? [];

        return [
            'title' => (string) ($result['title'] ?? ''),
            'part' => (string) ($episode['title'] ?? ''),
            'cover' => $this->httpsify((string) ($episode['cover'] ?? $result['cover'] ?? '')),
            'author' => (string) ($result['up_info']['uname'] ?? ''),
            'views' => (int) ($result['stat']['views'] ?? 0),
            // 番剧接口的时长单位为毫秒
            'duration' => (int) round(((int) ($episode['duration'] ?? 0)) / 1000),
            'pages' => max(1, count($episodes)),
            'cid' => (int) ($episode['cid'] ?? 0),
        ];
    }

    /**
     * 调用 bilibili-parse 取回真实播放地址。
     *
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    protected function playUrls(array $target, int $quality, string $format, int $cid = 0): array
    {
        $key = implode(':', [
            'bilibili:play',
            $this->targetKey($target),
            $quality,
            $format,
            $this->hasCookie() ? 'cookie' : 'guest',
        ]);

        return Cache::remember($key, self::CACHE_TTL, function () use ($target, $quality, $format, $cid): array {
            // 请求清晰度不可用时（例如未登录却要 1080P）自动降级重试
            $attempts = array_values(array_unique(array_filter(
                [$quality, 80, 64, 32, 16],
                fn (int $value): bool => $value <= $quality,
            )));

            $lastError = null;

            foreach ($attempts as $candidate) {
                try {
                    return $this->requestPlay($target, $candidate, $format, $cid);
                } catch (QualityNotAvailableException $exception) {
                    $lastError = $exception;
                }
            }

            throw $lastError ?? new RuntimeException('未能取回播放地址，请稍后重试或更换清晰度。');
        });
    }

    /**
     * 单次调用 bilibili-parse。
     *
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    protected function requestPlay(array $target, int $quality, string $format, int $cid = 0): array
    {
        $parser = new Bilibili($target['type']);

        // 已经拿到的 cid 直接透传，省掉解析库内部再请求一次 view 接口（那一步同样会被 412 挡住）
        if ($cid > 0) {
            $parser->cid($cid);
        }

        if (filled($target['bvid'])) {
            $parser->bvid($target['bvid']);
        }

        if (filled($target['aid'])) {
            $parser->aid($target['aid']);
        }

        if (filled($target['epid'])) {
            $parser->epid($target['epid']);
        }

        $parser->page($target['page'])->quality($quality)->format($format);

        // 设备指纹一并带上：缺 buvid3 时机房 IP 极容易直接拿到 412
        $parser->cookie($this->cookieHeader());

        if ($proxy = config('bilibili.proxy')) {
            $parser->proxy($proxy);
        }

        $result = json_decode((string) $parser->result(), true);

        if (! is_array($result) || (int) ($result['code'] ?? 1) !== 0) {
            $message = $this->playErrorMessage($result, $parser);

            if ($this->isQualityLimited($result)) {
                throw new QualityNotAvailableException($message);
            }

            throw new RuntimeException($message);
        }

        $result['backup_url'] = $this->backupUrl($parser);

        return $result;
    }

    /**
     * 判断是否属于「清晰度受限」错误。
     *
     * @param  array<string, mixed>|null  $result
     */
    protected function isQualityLimited(?array $result): bool
    {
        $message = is_array($result) ? (string) ($result['message'] ?? '') : '';

        return str_contains($message, '清晰度受限') || str_contains($message, '大会员');
    }

    /**
     * 从原始响应中取出备用播放地址（durl[0].backup_url）。
     */
    protected function backupUrl(Bilibili $parser): ?string
    {
        $raw = json_decode((string) $parser->raw, true);
        $backup = $raw['data']['durl'][0]['backup_url'][0] ?? null;

        return is_string($backup) && $backup !== '' ? $backup : null;
    }

    /**
     * 请求 B 站接口并返回数组。
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function request(string $url, array $query = []): array
    {
        $query = array_filter($query, fn ($value) => $value !== null && $value !== '');

        $response = $this->send($url, $query);

        // 412 = request was banned，绝大多数是风控：换一个设备指纹再试一次
        if ($response->status() === 412) {
            $this->refreshDeviceCookie();
            $response = $this->send($url, $query);
        }

        if (! $response->ok()) {
            throw new RuntimeException($this->httpErrorMessage($response->status()));
        }

        return $response->json() ?? [];
    }

    /**
     * 发一次请求（统一的请求头、超时、代理与重试策略）。
     *
     * @param  array<string, mixed>  $query
     */
    protected function send(string $url, array $query): Response
    {
        try {
            return Http::withHeaders($this->headers())
                ->withOptions($this->httpOptions())
                ->timeout((int) config('bilibili.timeout', 15))
                ->retry(2, 300, fn (Throwable $exception): bool => $exception instanceof ConnectionException, throw: false)
                ->get($url, $query);
        } catch (Throwable) {
            throw new RuntimeException('无法连接 B 站接口，请稍后重试。');
        }
    }

    /**
     * Guzzle 选项：主要给机房 IP 留一个换出口的开关。
     *
     * @return array<string, mixed>
     */
    protected function httpOptions(): array
    {
        return array_filter([
            'proxy' => config('bilibili.proxy') ?: null,
        ]);
    }

    /**
     * HTTP 状态码 → 可读提示。
     */
    protected function httpErrorMessage(int $status): string
    {
        return match ($status) {
            412 => 'B 站接口返回 412（request was banned）：服务器出口 IP 被风控拦截。'
                .'机房 / 云服务器 IP 常见，改请求头无效，请在 .env 配置 BILIBILI_SESSDATA 或 BILIBILI_PROXY（换出口 IP）后重试。',
            403 => 'B 站拒绝了这次请求（HTTP 403），通常与地区或登录态有关，可配置 BILIBILI_SESSDATA 后重试。',
            429 => 'B 站接口触发频率限制（HTTP 429），请稍后再试。',
            default => 'B 站接口返回异常（HTTP '.$status.'），请稍后重试。',
        };
    }

    /**
     * 请求头。
     *
     * 注意：B 站的 JSON 接口（view / playurl / season）对携带
     * `Referer: https://www.bilibili.com/` 的请求会返回 412（request was banned），
     * 因此这里刻意不发送 Referer，只保留 UA 与 Accept 系列头；
     * 播放地址由 bilibili-parse 用自己的 cURL 请求（其内部带 Referer 与伪造 Cookie）。
     *
     * @return array<string, string>
     */
    protected function headers(): array
    {
        return [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            'Accept' => 'application/json, text/plain, */*',
            'Accept-Language' => 'zh-CN,zh;q=0.9,en;q=0.8',
            // 游客也必须带 buvid3：没有设备指纹的请求在机房 IP 上几乎必被判 412
            'Cookie' => $this->cookieHeader(),
        ];
    }

    /**
     * 请求携带的 Cookie：登录态（可选）+ 设备指纹（必备）。
     */
    protected function cookieHeader(): string
    {
        $parts = [];

        if ($cookie = config('bilibili.cookie')) {
            $parts[] = (string) $cookie;
        }

        $parts[] = $this->deviceCookie();

        return implode('; ', $parts);
    }

    /**
     * 设备指纹（buvid3 + b_nut）。
     *
     * B 站风控会校验这个 Cookie，缺失时同样的请求更容易被直接 412。
     * 值本地生成即可，不需要额外请求接口；同一台服务器尽量复用同一个指纹，
     * 每轮都换新反而更像异常流量。
     */
    protected function deviceCookie(): string
    {
        return (string) Cache::remember('bilibili:device-cookie', 21600, function (): string {
            $bytes = random_bytes(16);
            $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
            $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

            $uuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));

            return 'buvid3='.$uuid.'infoc; b_nut='.now()->timestamp;
        });
    }

    /**
     * 412 之后换一个指纹再试。
     */
    protected function refreshDeviceCookie(): void
    {
        Cache::forget('bilibili:device-cookie');
    }

    protected function hasCookie(): bool
    {
        return filled(config('bilibili.sessdata'));
    }

    protected function normalizeQuality(int $quality): int
    {
        return array_key_exists($quality, self::QUALITIES) ? $quality : 64;
    }

    protected function qualityLabel(int $quality): string
    {
        return self::QUALITIES[$quality] ?? "清晰度 {$quality}";
    }

    protected function typeLabel(string $type): string
    {
        return [
            'video' => '投稿视频',
            'bangumi' => '番剧 / 影视',
            'cheese' => '付费课程',
        ][$type] ?? '视频';
    }

    /**
     * 秒 → 时:分:秒。
     */
    protected function durationText(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $rest = $seconds % 60;

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $rest)
            : sprintf('%02d:%02d', $minutes, $rest);
    }

    /**
     * 播放量 → 1.2 万 / 3.4 亿。
     */
    protected function viewText(int $views): string
    {
        if ($views >= 100000000) {
            return round($views / 100000000, 1).' 亿';
        }

        if ($views >= 10000) {
            return round($views / 10000, 1).' 万';
        }

        return (string) $views;
    }

    protected function httpsify(string $url): string
    {
        return str_starts_with($url, 'http://') ? 'https://'.substr($url, 7) : $url;
    }

    /**
     * @param  array<string, mixed>  $target
     */
    protected function targetKey(array $target): string
    {
        $id = $target['bvid'] ?: ($target['aid'] ?: $target['epid']);

        return $target['type'].':'.$id.':'.$target['page'];
    }

    /**
     * @param  array<string, mixed>  $response
     */
    protected function errorMessage(array $response): string
    {
        $code = (string) ($response['code'] ?? '');

        if ($code !== '' && isset(self::ERROR_MESSAGES[$code])) {
            return self::ERROR_MESSAGES[$code];
        }

        $message = (string) ($response['message'] ?? '');

        if ($message !== '' && $message !== '0') {
            return "解析失败：{$message}";
        }

        return '解析失败，请确认视频地址是否正确。';
    }

    /**
     * @param  array<string, mixed>|null  $result
     */
    protected function playErrorMessage(?array $result, Bilibili $parser): string
    {
        if (is_array($result)) {
            $code = (string) ($result['code'] ?? '');

            if ($code !== '' && isset(self::ERROR_MESSAGES[$code])) {
                return self::ERROR_MESSAGES[$code];
            }

            $message = (string) ($result['message'] ?? '');

            if ($message !== '' && isset(self::ERROR_MESSAGES[$message])) {
                return self::ERROR_MESSAGES[$message];
            }

            if ($message !== '') {
                return "解析失败：{$message}";
            }
        }

        if (filled($parser->status)) {
            return '请求 B 站播放接口失败：'.$parser->status;
        }

        return '未能取回播放地址，请稍后重试或更换清晰度。';
    }

    /**
     * 预览代理：B 站 CDN 直链是否允许经本站转发。
     */
    public function isStreamableUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if ($host === '') {
            return false;
        }

        foreach ((array) config('bilibili.stream_hosts', []) as $suffix) {
            $suffix = strtolower((string) $suffix);

            if ($suffix !== '' && ($host === $suffix || str_ends_with($host, '.'.$suffix))) {
                return true;
            }
        }

        return false;
    }

    /**
     * 生成带签名的站内预览地址（短 token，避免直链过长）。
     */
    public function streamUrl(?string $url, ?int $ttl = null): ?string
    {
        if ($url === null || $url === '' || ! $this->isStreamableUrl($url)) {
            return null;
        }

        $ttlSeconds = max(60, $ttl ?? (int) config('bilibili.stream_ttl', 7200));
        $expires = now()->addSeconds($ttlSeconds)->timestamp;
        $token = Str::random(40);

        Cache::put(self::STREAM_CACHE_PREFIX.$token, $url, $ttlSeconds);

        return route('api.tools.video.stream', [
            't' => $token,
            'e' => $expires,
            'sig' => $this->streamSignatureForToken($token, $expires),
        ]);
    }

    public function resolveStreamTarget(Request $request): ?string
    {
        $token = (string) $request->query('t', '');

        if ($token === '') {
            return null;
        }

        $cached = Cache::get(self::STREAM_CACHE_PREFIX.$token);

        return is_string($cached) && $cached !== '' ? $cached : null;
    }

    public function verifyStreamAccess(Request $request): bool
    {
        $expires = (int) $request->query('e', 0);
        $signature = (string) $request->query('sig', '');
        $token = (string) $request->query('t', '');

        if ($token === '' || $expires < now()->timestamp || $signature === '') {
            return false;
        }

        $url = Cache::get(self::STREAM_CACHE_PREFIX.$token);

        if (! is_string($url) || ! $this->isStreamableUrl($url)) {
            return false;
        }

        return hash_equals($this->streamSignatureForToken($token, $expires), $signature);
    }

    protected function streamSignatureForToken(string $token, int $expires): string
    {
        return substr(hash_hmac('sha256', $expires.'|bv|'.$token, (string) config('app.key')), 0, 32);
    }
}
