<?php

namespace App\Models\Concerns;

use App\Services\HtmlSanitizer;
use Illuminate\Support\Str;

/**
 * 正文渲染：富文本按 HTML 输出，纯文本保留换行。
 */
trait RendersContent
{
    public function renderedContent(): string
    {
        $content = (string) $this->content;

        if (preg_match('/<(p|br|div|h[1-6]|ul|ol|li|blockquote|pre|strong|em|a|img|figure|hr)\b/i', $content)) {
            // 走白名单清洗后再输出，防止正文中的脚本/事件属性被浏览器执行
            return app(HtmlSanitizer::class)->clean($content);
        }

        return nl2br(e($content));
    }

    /**
     * 去掉标签的纯文本，用于摘要与 meta description。
     */
    public function plainContent(int $limit = 120): string
    {
        $text = preg_replace('/\s+/u', ' ', strip_tags((string) $this->content)) ?? '';

        return (string) Str::limit(trim($text), $limit);
    }
}
