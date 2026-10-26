<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ToolFeedback extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_HANDLED = 'handled';

    /**
     * feedback 是不可数名词，Laravel 会推导成 tool_feedback，这里明确指定表名。
     */
    protected $table = 'tool_feedbacks';

    protected $fillable = [
        'tool',
        'tool_label',
        'category',
        'content',
        'contact',
        'page_url',
        'ip',
        'user_agent',
        'status',
        'handled_at',
    ];

    protected $casts = [
        'handled_at' => 'datetime',
    ];

    /**
     * 问题类型：键 => 中文。
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return (array) config('tool_feedback.categories', []);
    }

    /**
     * 工具路由名 => 工具名，取自站点工具目录（config/tools.php）。
     *
     * @return array<string, string>
     */
    public static function tools(): array
    {
        $tools = [];

        foreach ((array) config('tools.catalog', []) as $key => $tool) {
            $tools[(string) $key] = (string) ($tool['name'] ?? $key);
        }

        return $tools;
    }

    /**
     * 把路由名转成工具名，目录里没有时退回路由名本身。
     */
    public static function labelFor(string $tool): string
    {
        return self::tools()[$tool] ?? $tool;
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeForTool(Builder $query, ?string $tool): Builder
    {
        return $query->when(filled($tool), fn (Builder $inner): Builder => $inner->where('tool', $tool));
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        return $query->when(filled($keyword), function (Builder $inner) use ($keyword): void {
            $like = '%'.$keyword.'%';

            $inner->where(function (Builder $nested) use ($like): void {
                $nested->where('content', 'like', $like)
                    ->orWhere('contact', 'like', $like)
                    ->orWhere('ip', 'like', $like)
                    ->orWhere('tool_label', 'like', $like);
            });
        });
    }

    public function isHandled(): bool
    {
        return $this->status === self::STATUS_HANDLED;
    }

    public function categoryLabel(): string
    {
        return self::categories()[$this->category] ?? $this->category;
    }

    public function statusLabel(): string
    {
        return $this->isHandled() ? '已处理' : '待处理';
    }
}
