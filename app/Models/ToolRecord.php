<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * 工具使用记录：IP 查询、B 站视频解析、短视频去水印的查询内容与返回结果。
 *
 * 记录同时服务两个场景：
 *  1. 前台「最近解析 / 最近查询」——按访客自己的 IP 取最近若干条，点击可回放当时的返回结果；
 *  2. 后台「工具记录」——站长查看整体使用情况与失败原因。
 */
class ToolRecord extends Model
{
    /**
     * 已接入记录的工具。
     */
    public const TOOLS = [
        'ip' => 'IP 地址查询',
        'id-card' => '身份证解析',
        'phone' => '手机号归属地',
        'weather' => '天气查询',
        'video' => 'B 站视频解析',
        'short-video' => '短视频去水印',
        'vip-video' => 'VIP 视频解析',
        'image' => '图片处理',
        'pdf' => 'PDF 工具',
        'video-process' => '视频处理',
        'web-fetch' => '网页抓取',
        'index-check' => '网站收录查询',
        'pinyin' => '拼音转换',
        'chinese-convert' => '简繁转换',
        'rmb' => '人民币大写',
        'm3u8' => 'm3u8 解析',
        'music' => '音乐搜索',
    ];

    /**
     * 每个 IP 在每个工具下保留的最大记录数，超出后自动删除最旧的。
     */
    public const KEEP_PER_IP = 20;

    protected $fillable = [
        'tool',
        'ip',
        'input',
        'title',
        'status',
        'message',
        'result',
        'user_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result' => 'array',
        ];
    }

    /**
     * 对应的登录用户（未登录为空）。
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeTool(Builder $query, ?string $tool): Builder
    {
        return $query->when($tool, fn (Builder $query) => $query->where('tool', $tool));
    }

    /**
     * 关键词搜索输入内容、标题、摘要与发起 IP。
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, function (Builder $query) use ($term) {
            $query->where(function (Builder $query) use ($term) {
                $query->where('input', 'like', "%{$term}%")
                    ->orWhere('title', 'like', "%{$term}%")
                    ->orWhere('message', 'like', "%{$term}%")
                    ->orWhere('ip', 'like', "%{$term}%");
            });
        });
    }

    /**
     * 写入一条使用记录（成功时带返回结果，失败时带错误信息）。
     *
     * @param  array<string, mixed>|null  $result
     */
    public static function log(
        string $tool,
        string $ip,
        string $input,
        ?array $result = null,
        ?string $title = null,
        ?string $message = null,
        ?int $userId = null,
    ): self {
        $record = static::create([
            'tool' => $tool,
            'ip' => mb_substr($ip, 0, 45),
            'input' => mb_substr(trim($input), 0, 500),
            'title' => $title === null ? null : mb_substr($title, 0, 255),
            'status' => $result === null ? 'failed' : 'success',
            'message' => $message === null ? null : mb_substr($message, 0, 500),
            'result' => $result,
            'user_id' => $userId,
        ]);

        static::prune($tool, $ip);

        // 控制器已经写过记录时打个标记：接口中间件据此跳过，避免同一次失败在后台出现两条
        if (app()->bound('request')) {
            request()->attributes->set('tool_recorded', true);
        }

        return $record;
    }

    /**
     * 同一 IP 在同一工具下只保留最近 KEEP_PER_IP 条，避免记录无限增长。
     */
    protected static function prune(string $tool, string $ip): void
    {
        $ids = static::query()
            ->where('tool', $tool)
            ->where('ip', $ip)
            ->orderByDesc('id')
            ->skip(self::KEEP_PER_IP)
            ->take(200)
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            static::query()->whereKey($ids->all())->delete();
        }
    }

    /**
     * 某个 IP 在某个工具下的记录（新的在前）。
     *
     * @return Collection<int, ToolRecord>
     */
    public static function forIp(string $tool, string $ip, int $limit = 8)
    {
        return static::query()
            ->where('tool', $tool)
            ->where('ip', $ip)
            ->orderByDesc('id')
            ->limit(max(1, min(20, $limit)))
            ->get();
    }

    public function toolLabel(): string
    {
        return self::TOOLS[$this->tool] ?? $this->tool;
    }

    public function isSuccess(): bool
    {
        return $this->status === 'success';
    }

    /**
     * 记录列表里的展示文本：优先用标题，其次退回输入内容。
     */
    public function label(): string
    {
        return (string) (filled($this->title) ? $this->title : $this->input);
    }

    /**
     * 结果摘要：挑出各工具最关键的字段组合成一行。
     */
    public function summary(): ?string
    {
        $result = $this->result;

        if (! is_array($result)) {
            return $this->message;
        }

        $parts = match ($this->tool) {
            'ip' => [
                $result['location']['text'] ?? $result['scope'] ?? null,
                $result['version'] ?? null,
            ],
            'id-card' => [
                $result['region_text'] ?? null,
                $result['gender'] ?? null,
                filled($result['birthday'] ?? null) ? '生日 '.$result['birthday'] : null,
            ],
            'phone' => [
                $result['region_text'] ?? null,
                $result['carrier'] ?? null,
                filled($result['prefix'] ?? null) ? '号段 '.$result['prefix'] : null,
            ],
            'weather' => [
                $result['now']['text'] ?? null,
                isset($result['now']['temp']) ? $result['now']['temp'].'℃' : null,
                $result['air']['category'] ?? null,
            ],
            'video' => [
                $result['title'] ?? null,
                $result['quality_label'] ?? null,
                isset($result['duration_text']) ? '时长 '.$result['duration_text'] : null,
            ],
            'short-video' => [
                $result['title'] ?? null,
                $result['platform_label'] ?? null,
                $result['type_label'] ?? null,
            ],
            'vip-video' => [
                $result['interface'] ?? null,
                $result['url'] ?? null,
            ],
            'image' => [
                $result['operations_label'] ?? null,
                $result['format_label'] ?? null,
                isset($result['saved_percent']) ? '体积 ↓'.round((float) $result['saved_percent']).'%' : null,
            ],
            'pdf' => [
                $result['action_label'] ?? null,
                isset($result['pages']) && (int) $result['pages'] > 0 ? (int) $result['pages'].' 页' : null,
                $result['size_text'] ?? null,
            ],
            'video-process' => [
                $result['action_label'] ?? null,
                $result['duration_text'] ?? null,
                $result['size_text'] ?? null,
            ],
            'web-fetch' => [
                isset($result['response']['status']) ? 'HTTP '.(int) $result['response']['status'] : null,
                $result['response']['kind_label'] ?? null,
                $result['response']['size_text'] ?? null,
                isset($result['response']['elapsed_ms']) ? (int) $result['response']['elapsed_ms'].' ms' : null,
            ],
            'index-check' => array_merge(
                [$result['domain'] ?? null],
                array_map(
                    fn (array $engine) => ($engine['count'] ?? null) === null
                        ? null
                        : ($engine['name'] ?? '').' '.number_format((int) $engine['count']),
                    array_slice((array) ($result['engines'] ?? []), 0, 4),
                ),
            ),
            default => [],
        };

        $text = implode(' · ', array_filter($parts, fn ($value) => filled($value)));

        return $text === '' ? $this->message : $text;
    }

    /**
     * 返回结果的格式化 JSON，后台详情里查看。
     */
    public function prettyResult(): ?string
    {
        if (! is_array($this->result)) {
            return null;
        }

        return (string) json_encode(
            $this->result,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }
}
