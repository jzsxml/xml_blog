<?php

namespace App\Services;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * 轻量 HTML 白名单清洗器。
 *
 * 用于文章、单页、资源详情等富文本正文：在输出到页面前移除
 * 脚本、事件属性、javascript: 链接、危险样式等，降低存储型 XSS 风险。
 */
class HtmlSanitizer
{
    /**
     * 允许保留的标签。
     *
     * @var array<int, string>
     */
    protected const ALLOWED_TAGS = [
        'p', 'br', 'div', 'span', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code',
        'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins', 'mark', 'small', 'sub', 'sup',
        'a', 'img', 'figure', 'figcaption', 'hr',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
        'dl', 'dt', 'dd', 'abbr', 'cite', 'q',
        'video', 'audio', 'source',
    ];

    /**
     * 连同内容一起删除的危险标签。
     *
     * @var array<int, string>
     */
    protected const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet',
        'form', 'input', 'button', 'textarea', 'select', 'option', 'optgroup',
        'meta', 'link', 'base', 'template', 'noscript', 'svg', 'math', 'param', 'track',
    ];

    /**
     * 标签 -> 允许的属性；`*` 表示所有允许标签共用。
     *
     * @var array<string, array<int, string>>
     */
    protected const ALLOWED_ATTRIBUTES = [
        '*' => ['class', 'title', 'style'],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'video' => ['src', 'poster', 'controls', 'width', 'height', 'preload'],
        'audio' => ['src', 'controls', 'preload'],
        'source' => ['src', 'type'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan'],
    ];

    /**
     * 允许的链接协议。
     *
     * @var array<int, string>
     */
    protected const ALLOWED_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    public function clean(?string $html): string
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="__sanitizer_root__">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET,
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            return nl2br(e($html));
        }

        $root = $document->getElementById('__sanitizer_root__');

        if (! $root instanceof DOMElement) {
            return nl2br(e($html));
        }

        $this->cleanNode($root);

        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= (string) $document->saveHTML($child);
        }

        return $output;
    }

    protected function cleanNode(DOMNode $node): void
    {
        $child = $node->firstChild;

        while ($child !== null) {
            $next = $child->nextSibling;

            if ($child instanceof DOMComment) {
                $node->removeChild($child);
            } elseif ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    // 危险标签连内容一起删除；未知标签也整体删除，避免残留结构
                    $node->removeChild($child);
                } else {
                    $this->cleanAttributes($child, $tag);
                    $this->cleanNode($child);
                }
            }

            $child = $next;
        }
    }

    protected function cleanAttributes(DOMElement $element, string $tag): void
    {
        $allowed = array_merge(
            self::ALLOWED_ATTRIBUTES['*'] ?? [],
            self::ALLOWED_ATTRIBUTES[$tag] ?? [],
        );

        for ($index = $element->attributes->length - 1; $index >= 0; $index--) {
            $attribute = $element->attributes->item($index);

            if ($attribute === null) {
                continue;
            }

            $name = strtolower($attribute->name);

            // 事件处理器（on*）与带命名空间的属性（xlink:href 等）一律移除
            if (str_starts_with($name, 'on') || str_contains($name, ':')) {
                $element->removeAttribute($attribute->name);

                continue;
            }

            if (! in_array($name, $allowed, true)) {
                $element->removeAttribute($attribute->name);

                continue;
            }

            if (in_array($name, ['href', 'src', 'poster'], true) && ! $this->isSafeUrl($attribute->value)) {
                $element->removeAttribute($attribute->name);

                continue;
            }

            if ($name === 'style') {
                $style = $this->cleanStyle($attribute->value);

                if ($style === '') {
                    $element->removeAttribute('style');
                } else {
                    $element->setAttribute('style', $style);
                }
            }
        }

        if ($tag === 'a' && strtolower($element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', trim($element->getAttribute('rel').' noopener noreferrer'));
        }
    }

    protected function isSafeUrl(string $url): bool
    {
        $url = trim($url);

        if ($url === '') {
            return false;
        }

        // 相对路径、锚点、协议相对地址
        if (str_starts_with($url, '/') || str_starts_with($url, '#') || str_starts_with($url, '?')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if ($scheme === '') {
            return true;
        }

        if ($scheme === 'data') {
            return str_starts_with(strtolower($url), 'data:image/');
        }

        return in_array($scheme, self::ALLOWED_SCHEMES, true);
    }

    protected function cleanStyle(string $style): string
    {
        $lower = strtolower($style);

        foreach (['expression', 'javascript:', 'vbscript:', 'behavior', '-moz-binding', '@import', 'url('] as $needle) {
            if (str_contains($lower, $needle)) {
                return '';
            }
        }

        return $style;
    }
}
