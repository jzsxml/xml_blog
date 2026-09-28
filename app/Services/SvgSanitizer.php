<?php

namespace App\Services;

use DOMCharacterData;
use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * SVG 安全处理。
 *
 * SVG 本质是 XML，可以内嵌 <script>、on* 事件属性或 javascript: 链接；
 * 后台允许上传的 SVG 会与站点同源输出，直接保存等同于把「往页面注入脚本」
 * 的能力交给上传者。因此这里在落盘前剥离可执行内容：
 *  - 删除 script / foreignObject / iframe 等可承载脚本的元素（连同子节点）；
 *  - 删除所有 on* 事件属性；
 *  - 删除 javascript:、vbscript:、data:text/html、内嵌 SVG data URI 等危险地址；
 *  - 清理 <style> 中的 expression()、javascript:、@import；
 *  - 保留 SMIL 装饰性动画（animate / animateMotion / animateTransform），配合
 *    输出端的 CSP sandbox，LOGO 的旋转等动效可正常播放；
 *  - 丢弃 DOCTYPE，避免实体定义带来的 XXE 与实体炸弹。
 *
 * 解析失败（不是合法 XML / 根节点不是 svg）时返回 null，由调用方提示用户重新上传。
 */
class SvgSanitizer
{
    /**
     * 一律删除的元素（连同其子节点）。
     *
     * SMIL 装饰性动画（animate / animateMotion / animateTransform）予以放行：
     * 它们只是让属性值随时间变化（如 LOGO 的花瓣旋转），不执行脚本、不加载
     * 外部资源，且输出端（SiteMediaController）已附加 CSP sandbox 隔离，安全可控。
     * set 可瞬时改写任意属性（含 href），仍一并删除。
     */
    protected const FORBIDDEN_ELEMENTS = [
        'script',
        'foreignobject',
        'iframe',
        'object',
        'embed',
        'audio',
        'video',
        'handler',
        'listener',
        'set',
    ];

    /**
     * 危险地址特征（比较前会去掉空白与控制字符并解码实体）。
     */
    protected const DANGEROUS_URLS = [
        'javascript:',
        'vbscript:',
        'data:text/html',
        'data:image/svg+xml',
        'expression(',
    ];

    /**
     * 清洗 SVG 源码，返回可安全保存的内容；无法解析时返回 null。
     */
    public function sanitize(string $contents): ?string
    {
        // 去掉 UTF-8 BOM，否则 DOMDocument 解析会报错
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;

        if (trim($contents) === '') {
            return null;
        }

        // DOCTYPE 可能携带实体定义，直接整段去掉（去掉后实体引用会解析失败，等于拒绝）
        $contents = preg_replace('/<!DOCTYPE[^>\[]*(\[[^\]]*\])?[^>]*>/is', '', $contents) ?? $contents;

        $previous = libxml_use_internal_errors(true);

        $document = new DOMDocument();
        $document->preserveWhiteSpace = false;

        $loaded = $document->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded || ! $document->documentElement instanceof DOMElement) {
            return null;
        }

        if (strtolower($document->documentElement->localName ?? '') !== 'svg') {
            return null;
        }

        $this->cleanElement($document->documentElement);

        $svg = $document->saveXML($document->documentElement);

        return is_string($svg) && trim($svg) !== '' ? $svg : null;
    }

    /**
     * 递归清洗节点。
     */
    protected function cleanElement(DOMElement $element): void
    {
        $this->cleanAttributes($element);

        // 先收集子节点再处理：removeChild 会把被删节点的兄弟指针清空，边遍历边删不可靠
        $children = [];

        foreach ($element->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $name = strtolower($child->localName ?? '');

                if (in_array($name, self::FORBIDDEN_ELEMENTS, true)) {
                    $element->removeChild($child);

                    continue;
                }

                if ($name === 'style') {
                    $child->textContent = $this->scrubCss($child->textContent);

                    continue;
                }

                $this->cleanElement($child);

                continue;
            }

            if ($child instanceof DOMCharacterData && $this->isDangerousUrl($child->data)) {
                $element->removeChild($child);
            }
        }
    }

    /**
     * 清洗属性：移除事件属性与危险地址。
     */
    protected function cleanAttributes(DOMElement $element): void
    {
        $names = [];

        foreach ($element->attributes as $attribute) {
            $names[] = $attribute->nodeName;
        }

        foreach ($names as $name) {
            $lower = strtolower($name);

            // onload / onclick 等事件属性
            if (str_starts_with($lower, 'on')) {
                $element->removeAttribute($name);

                continue;
            }

            if ($this->isDangerousUrl((string) $element->getAttribute($name))) {
                $element->removeAttribute($name);
            }
        }
    }

    /**
     * 判断取值中是否含有可执行地址。
     */
    protected function isDangerousUrl(string $value): bool
    {
        if (trim($value) === '') {
            return false;
        }

        $normalized = $this->normalize($value);

        foreach (self::DANGEROUS_URLS as $needle) {
            if (str_contains($normalized, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 归一化：解码 HTML 实体（含双重编码）并去掉空白与控制字符，防止绕过。
     */
    protected function normalize(string $value): string
    {
        $text = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return strtolower(preg_replace('/[\s\x00-\x20]+/', '', $text) ?? $text);
    }

    /**
     * 清理 <style> 中的危险写法。
     */
    protected function scrubCss(string $css): string
    {
        $css = preg_replace('/expression\s*\(/i', '', $css) ?? $css;
        $css = preg_replace('/javascript\s*:/i', '', $css) ?? $css;
        $css = preg_replace('/vbscript\s*:/i', '', $css) ?? $css;
        $css = preg_replace('/behavior\s*:/i', '', $css) ?? $css;

        return preg_replace('/@import[^;]*;?/i', '', $css) ?? $css;
    }
}
