<?php

namespace App\Services;

use App\Support\PublicUrlGuard;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Html;
use RuntimeException;
use Throwable;

/**
 * 微信公众号文章转 Word。
 *
 * 只处理 mp.weixin.qq.com/s/ 形式的文章：抓页面 → 抽 #js_content → 清洗内联样式/懒加载图片 →
 * 图片下载到临时目录 → 用 PHPWord 生成 docx。生成的 docx 由控制器下发，发送完毕后删除。
 *
 * 之所以只允许这一个域名，是因为输入完全由用户控制，白名单比做 IP 段校验更稳，也不存在 SSRF 面。
 */
final class WechatArticleService
{
    public const MAX_URL_LENGTH = 600;

    /** 只接受公众号文章域名。 */
    private const ALLOWED_HOST = 'mp.weixin.qq.com';

    /** 正文图片所在的 CDN 域名（实测无防盗链，可直接下载）。 */
    private const IMAGE_HOSTS = ['mmbiz.qpic.cn', 'mmbiz.qlogo.cn'];

    private const MAX_HTML_BYTES = 12582912;      // 12 MB，页面正常在 3–5 MB

    private const MAX_IMAGES = 40;

    private const MAX_IMAGE_BYTES = 8388608;       // 单张 8 MB

    /** 正文图片在 Word 里的目标宽度（px），A4 正文宽约 600px。 */
    private const IMAGE_WIDTH = 560;

    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36';

    /**
     * 转换入口：返回生成的 docx 路径与文章元信息。
     *
     * @return array{path: string, name: string, size: int, title: string, author: string, published_at: string, images: int, chars: int, source_url: string}
     */
    public function convert(string $input): array
    {
        $url = $this->extractUrl($input);
        $page = $this->fetchPage($url);
        $article = $this->parsePage($page, $url);

        $workDir = $this->workDirectory();

        try {
            [$body, $images] = $this->cleanBody($article['body'], $workDir);
            $path = $this->buildDocx($article['title'], $article['author'], $article['published_at'], $body, $url, $workDir);
        } catch (Throwable $exception) {
            $this->removeDirectory($workDir);

            throw $exception;
        }

        // 图片已经嵌入 docx，临时图片可以立刻删掉；docx 由下载响应负责清理
        $this->removeDirectory($workDir.'/images');

        return [
            'path' => $path,
            'name' => $this->fileName($article['title']),
            'size' => (int) filesize($path),
            'title' => $article['title'],
            'author' => $article['author'],
            'published_at' => $article['published_at'],
            'images' => $images,
            'chars' => mb_strlen(trim(preg_replace('/\s+/u', ' ', strip_tags($body)) ?? '')),
            'source_url' => $url,
        ];
    }

    /**
     * 从输入里取出文章链接：支持整段分享文案，也支持省略 https:// 的写法。
     */
    public function extractUrl(string $input): string
    {
        $text = trim($input);

        if ($text === '') {
            throw new RuntimeException('请粘贴公众号文章链接。');
        }

        if (mb_strlen($text) > 2000) {
            throw new RuntimeException('内容过长，只粘贴文章链接或分享文案即可。');
        }

        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $pattern = '#https?://mp\.weixin\.qq\.com/s[^\s，。；：、！？（）()【】《》「」"\']*#iu';

        if (! preg_match($pattern, $text, $matched)) {
            // 允许用户只粘贴 mp.weixin.qq.com/s/xxxx 这种没带协议的
            if (preg_match('#mp\.weixin\.qq\.com/s[^\s，。；：、！？（）()【】《》「」"\']*#iu', $text, $bare)) {
                $matched = ['https://'.$bare[0]];
            } else {
                throw new RuntimeException('没找到公众号文章链接，请确认是 mp.weixin.qq.com/s/ 开头的地址。');
            }
        }

        $url = $matched[0];

        if (mb_strlen($url) > self::MAX_URL_LENGTH) {
            throw new RuntimeException('链接过长，请粘贴文章本身的地址。');
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if ($host !== self::ALLOWED_HOST) {
            throw new RuntimeException('只支持微信公众号文章链接（mp.weixin.qq.com）。');
        }

        return $url;
    }

    /**
     * 抓取文章页面。
     */
    private function fetchPage(string $url): string
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => self::USER_AGENT,
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'zh-CN,zh;q=0.9',
            ])->timeout(20)->connectTimeout(10)->get($url);
        } catch (Throwable) {
            throw new RuntimeException('访问公众号失败，请检查网络后重试。');
        }

        if ($response->status() === 404) {
            throw new RuntimeException('文章不存在或已被删除。');
        }

        if (! $response->successful()) {
            throw new RuntimeException('抓取失败（HTTP '.$response->status().'），请稍后重试。');
        }

        $body = $response->body();

        if (strlen($body) > self::MAX_HTML_BYTES) {
            throw new RuntimeException('页面体积超出限制，无法转换。');
        }

        if (! str_contains($body, 'id="js_content"')) {
            throw new RuntimeException('没抓到正文：文章可能已失效，或触发了微信的访问验证，请稍后再试。');
        }

        return $body;
    }

    /**
     * 解析标题、作者、发布时间与正文 HTML 片段。
     *
     * @return array{title: string, author: string, published_at: string, body: string}
     */
    private function parsePage(string $html, string $url): array
    {
        $title = $this->metaContent($html, 'og:title')
            ?: $this->nodeText($html, 'activity-name')
            ?: $this->titleTag($html);

        $author = $this->metaContent($html, 'og:article:author')
            ?: $this->nodeText($html, 'js_name')
            ?: $this->varValue($html, 'nickname');

        $publishedAt = $this->varValue($html, 'ct');
        $publishedAt = $publishedAt !== '' && ctype_digit($publishedAt)
            ? date('Y-m-d H:i', (int) $publishedAt)
            : '';

        $body = $this->sliceBody($html);

        return [
            'title' => $title !== '' ? $title : '公众号文章',
            'author' => $author,
            'published_at' => $publishedAt,
            'body' => $body,
        ];
    }

    /**
     * 取出 #js_content 内部的 HTML：只截这一段，避免整页 3 MB 的脚本进 DOM。
     */
    private function sliceBody(string $html): string
    {
        $start = strpos($html, 'id="js_content"');

        if ($start === false) {
            throw new RuntimeException('没找到正文区域，页面结构可能已变化。');
        }

        $start = strpos($html, '>', $start);

        if ($start === false) {
            throw new RuntimeException('没找到正文区域，页面结构可能已变化。');
        }

        $start++;

        // 正文后面依次是「阅读原文 / 点赞在看」工具条与脚本
        $end = PHP_INT_MAX;

        foreach (['<div class="rich_media_tool', '<script', 'id="js_pc_qr_code"'] as $marker) {
            $position = strpos($html, $marker, $start);

            if ($position !== false) {
                $end = min($end, $position);
            }
        }

        if ($end === PHP_INT_MAX) {
            $end = strlen($html);
        }

        $body = trim(substr($html, $start, $end - $start));

        if ($body === '') {
            throw new RuntimeException('正文是空的，可能文章被删除或需要登录查看。');
        }

        return $body;
    }

    /**
     * 清洗正文：展开 section、去掉脚本/视频/隐藏节点、懒加载改 src、下载图片。
     *
     * @return array{0: string, 1: int}
     */
    private function cleanBody(string $body, string $workDir): array
    {
        $body = preg_replace('#<section[^>]*>|</section>#i', '', $body) ?? $body;
        $body = preg_replace('#<script[^>]*>.*?</script>#is', '', $body) ?? $body;
        $body = preg_replace('#<style[^>]*>.*?</style>#is', '', $body) ?? $body;

        $dom = new DOMDocument();

        $previous = libxml_use_internal_errors(true);

        // 必须带 charset：loadHTML 在没有编码声明时按 Latin-1 解析，中文会变成一串乱码
        $dom->loadHTML(
            '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>'
            .'<body><div id="wechat-root">'.$body.'</div></body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        $root = $xpath->query('//*[@id="wechat-root"]')->item(0);

        if (! $root instanceof DOMElement) {
            throw new RuntimeException('正文解析失败，页面结构可能已变化。');
        }

        $this->stripUnsupported($root);
        $this->unwrapBlocks($root);
        $this->normalizeAttributes($root);
        $this->flattenEscapedTags($root);

        $imageCount = $this->localizeImages($root, $xpath, $workDir);

        // PHPWord 内部用 loadXML 解析，必须给合法 XML：saveHTML 的 <img> 未自闭合会直接报错
        $html = '';

        foreach ($root->childNodes as $child) {
            $html .= $dom->saveXML($child);
        }

        $html = trim($html);

        if ($html === '') {
            throw new RuntimeException('正文内容为空，无法生成文档。');
        }

        return [$html, $imageCount];
    }

    /**
     * 删除脚本、视频、小程序卡片、隐藏节点等 Word 无法表达的内容。
     */
    private function stripUnsupported(DOMElement $root): void
    {
        $dropTags = [
            'script', 'style', 'iframe', 'video', 'audio', 'svg', 'canvas',
            'form', 'input', 'button', 'mpvideo', 'mpvoice', 'qqmusic',
            'mpprofile', 'mp-style-type', 'mp-common-videosnap', 'mp-common-mpaudio',
            'mp-common-profile', 'mp-common-qrcode', 'mpcpc',
        ];

        $xpath = new DOMXPath($root->ownerDocument);

        foreach ($dropTags as $tag) {
            $nodes = $xpath->query('.//'.$tag, $root);

            if ($nodes === false) {
                continue;
            }

            foreach (iterator_to_array($nodes) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        // display:none / visibility:hidden 的节点（微信会塞一些占位标记）
        $all = $xpath->query('.//*', $root) ?: [];

        foreach (iterator_to_array($all) as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $style = strtolower($node->getAttribute('style'));

            if (str_contains($style, 'display:none') || str_contains($style, 'display: none')) {
                $node->parentNode?->removeChild($node);

                continue;
            }

            if (str_contains($style, 'visibility') || str_contains($style, 'opacity')) {
                $node->setAttribute(
                    'style',
                    trim((string) preg_replace('/\b(?:visibility|opacity)\s*:[^;]+;?/i', '', $node->getAttribute('style')))
                );

                if ($node->getAttribute('style') === '') {
                    $node->removeAttribute('style');
                }
            }
        }
    }

    /**
     * section / div / article 只是排版容器，Word 里没有对应概念，直接展开保留内容。
     */
    private function unwrapBlocks(DOMElement $root): void
    {
        $xpath = new DOMXPath($root->ownerDocument);

        foreach (['section', 'article'] as $tag) {
            $nodes = $xpath->query('.//'.$tag, $root);

            if ($nodes === false) {
                continue;
            }

            foreach (iterator_to_array($nodes) as $node) {
                $this->unwrap($node);
            }
        }

        // 段落里嵌了块级元素时，段落本身也展开，避免 PHPWord 里出现空段落
        $paragraphs = $xpath->query('.//p', $root) ?: [];

        foreach (iterator_to_array($paragraphs) as $paragraph) {
            if (! $paragraph instanceof DOMElement) {
                continue;
            }

            foreach (['p', 'table', 'ul', 'ol', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'] as $block) {
                if ($paragraph->getElementsByTagName($block)->length > 0) {
                    $this->unwrap($paragraph);

                    break;
                }
            }
        }
    }

    /**
     * 把节点替换成它的子节点。
     */
    private function unwrap(DOMNode $node): void
    {
        $parent = $node->parentNode;

        if ($parent === null) {
            return;
        }

        while ($node->firstChild !== null) {
            $parent->insertBefore($node->firstChild, $node);
        }

        $parent->removeChild($node);
    }

    /**
     * 只保留 Word 能用的属性：图片 src、链接 href、部分内联样式；标题降一级，表头改成普通单元格。
     */
    private function normalizeAttributes(DOMElement $root): void
    {
        $xpath = new DOMXPath($root->ownerDocument);

        foreach (iterator_to_array($xpath->query('.//*', $root) ?: []) as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->nodeName);

            if ($tag === 'img') {
                $src = trim($node->getAttribute('data-src') ?: $node->getAttribute('src'));

                if ($src === '' || str_starts_with($src, 'data:')) {
                    $node->parentNode?->removeChild($node);

                    continue;
                }

                // 微信的图片是懒加载：真实地址在 data-src，src 为空或占位图，统一写回 src
                foreach (iterator_to_array($node->attributes) as $attribute) {
                    $node->removeAttribute($attribute->nodeName);
                }

                $node->setAttribute('src', $src);

                continue;
            }

            foreach (iterator_to_array($node->attributes) as $attribute) {
                if ($tag === 'a' && strtolower($attribute->nodeName) === 'href') {
                    continue;
                }

                if (strtolower($attribute->nodeName) === 'style') {
                    continue;
                }

                $node->removeAttribute($attribute->nodeName);
            }

            if ($tag === 'a' && $node->getAttribute('href') === '') {
                $node->removeAttribute('href');
            }

            // PHPWord 对 h1 会渲染成大标题，微信里的 h1 只是小节标题
            if ($tag === 'h1' && $root->ownerDocument !== null) {
                $heading = $root->ownerDocument->createElement('h2');

                if ($node->hasAttribute('style')) {
                    $heading->setAttribute('style', $node->getAttribute('style'));
                }

                while ($node->firstChild !== null) {
                    $heading->appendChild($node->firstChild);
                }

                $node->parentNode?->replaceChild($heading, $node);
            }

            // 表头单元格 PHPWord 不认识，转成普通单元格，避免整行内容丢失
            if ($tag === 'th' && $root->ownerDocument !== null) {
                $cell = $root->ownerDocument->createElement('td');

                while ($node->firstChild !== null) {
                    $cell->appendChild($node->firstChild);
                }

                $node->parentNode?->replaceChild($cell, $node);
            }
        }
    }

    /**
     * 正文里有作者从 Word 粘进来的转义标签（如 &lt;font face="等线"&gt;），
     * 这些字符进了文本节点后会被 PHPWord 当成真标签写进 document.xml，直接把文件写成坏的 XML。
     * 这里统一把它们还原成纯文本。
     */
    private function flattenEscapedTags(DOMElement $root): void
    {
        $xpath = new DOMXPath($root->ownerDocument);

        foreach (iterator_to_array($xpath->query('.//text()', $root) ?: []) as $node) {
            $value = (string) $node->nodeValue;

            if (! str_contains($value, '<') || ! preg_match('#</?[a-z][^<>]{0,200}>#i', $value)) {
                continue;
            }

            $plain = preg_replace('#</?[a-z][a-zA-Z0-9]{0,20}[^<>]{0,200}>#i', '', $value) ?? $value;
            $plain = str_replace(['&lt;', '&gt;', '&amp;nbsp;'], ['<', '>', ' '], $plain);

            $node->nodeValue = $plain;
        }
    }

    /**
     * 下载正文图片到临时目录，并把 src 指向本地文件。
     */
    private function localizeImages(DOMElement $root, DOMXPath $xpath, string $workDir): int
    {
        $images = $xpath->query('.//img', $root) ?: [];

        if ($images->length === 0) {
            return 0;
        }

        $directory = $workDir.'/images';

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $saved = [];
        $count = 0;

        foreach (iterator_to_array($images) as $image) {
            if (! $image instanceof DOMElement) {
                continue;
            }

            if ($count >= self::MAX_IMAGES) {
                $image->parentNode?->removeChild($image);

                continue;
            }

            $src = trim($image->getAttribute('src'));

            if ($src === '' || ! $this->isImageUrl($src)) {
                $image->parentNode?->removeChild($image);

                continue;
            }

            if (! array_key_exists($src, $saved)) {
                $saved[$src] = $this->downloadImage($src, $directory, count($saved));

                if ($saved[$src] !== null) {
                    $count++;
                }
            }

            if ($saved[$src] === null) {
                $image->parentNode?->removeChild($image);

                continue;
            }

            [$width, $height] = $this->fitSize($saved[$src]['width'], $saved[$src]['height']);

            foreach (iterator_to_array($image->attributes) as $attribute) {
                $image->removeAttribute($attribute->nodeName);
            }

            // 宽高都给：PHPWord 只给 width 时会按正方形处理，竖图会被拉变形
            $image->setAttribute('src', $saved[$src]['path']);
            $image->setAttribute('width', (string) $width);
            $image->setAttribute('height', (string) $height);
        }

        return $count;
    }

    /**
     * 下载单张图片，返回本地路径与原始像素尺寸；失败返回 null。
     *
     * @return array{path: string, width: int, height: int}|null
     */
    private function downloadImage(string $url, string $directory, int $index): ?array
    {
        if (! $this->isImageUrl($url) || ! (new PublicUrlGuard([]))->allows($url)) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => self::USER_AGENT,
                'Referer' => 'https://mp.weixin.qq.com/',
            ])->timeout(15)->get($url);
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $content = $response->body();

        if ($content === '' || strlen($content) > self::MAX_IMAGE_BYTES) {
            return null;
        }

        $image = @imagecreatefromstring($content);

        if ($image === false) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);

        $path = $directory.'/'.$index.'.jpg';

        // 统一转 jpg：Word 对 webp 支持差，png 透明背景在 Word 里也容易变黑
        if (function_exists('imagejpeg') && @imagejpeg($image, $path, 88)) {
            return ['path' => $path, 'width' => $width, 'height' => $height];
        }

        $path = $directory.'/'.$index.'.png';

        return @imagepng($image, $path) ? ['path' => $path, 'width' => $width, 'height' => $height] : null;
    }

    /**
     * 按原始比例缩放到正文宽度以内。
     *
     * @return array{0: int, 1: int}
     */
    private function fitSize(int $width, int $height): array
    {
        $width = max(1, $width);
        $height = max(1, $height);

        if ($width <= self::IMAGE_WIDTH) {
            return [$width, $height];
        }

        $ratio = self::IMAGE_WIDTH / $width;

        return [self::IMAGE_WIDTH, max(1, (int) round($height * $ratio))];
    }

    /**
     * 用 PHPWord 生成 docx。
     */
    private function buildDocx(
        string $title,
        string $author,
        string $publishedAt,
        string $body,
        string $url,
        string $workDir,
    ): string {
        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('微软雅黑');
        $phpWord->setDefaultFontSize(11);

        $section = $phpWord->addSection([
            'marginTop' => 1000,
            'marginBottom' => 1000,
            'marginLeft' => 1000,
            'marginRight' => 1000,
        ]);

        $section->addText(
            $title,
            ['name' => '微软雅黑', 'size' => 17, 'bold' => true, 'color' => '1F2937'],
            ['spacing' => ['after' => 160]],
        );

        $meta = implode(' · ', array_filter([$author, $publishedAt, '来源：'.$url]));
        $section->addText(
            $meta,
            ['name' => '微软雅黑', 'size' => 9, 'color' => '94A3B8'],
            ['spacing' => ['after' => 240]],
        );

        Html::addHtml($section, $body, false, false);

        $section->addText(
            '本文由「'.$this->hostLabel().'」在线工具从微信公众号文章转换，仅供个人阅读保存，请勿用于再分发。',
            ['name' => '微软雅黑', 'size' => 9, 'color' => '94A3B8'],
            ['spacing' => ['before' => 400]],
        );

        $path = $workDir.'/article.docx';

        try {
            IOFactory::createWriter($phpWord, 'Word2007')->save($path);
        } catch (Throwable $exception) {
            throw new RuntimeException('生成 Word 失败：'.$exception->getMessage());
        }

        return $path;
    }

    /**
     * 文件名：标题 + .docx，去掉 Windows/URL 不允许的字符。
     */
    private function fileName(string $title): string
    {
        $name = preg_replace('#[\\\\/:*?"<>|\r\n\t]+#u', ' ', $title) ?? $title;
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));
        $name = mb_substr($name, 0, 80) ?: '公众号文章';

        return $name.'.docx';
    }

    private function workDirectory(): string
    {
        $directory = storage_path('app/private/wechat/'.Str::random(20));

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        return $directory;
    }

    /**
     * 递归删除临时目录（只允许在 wechat 临时根目录下操作）。
     */
    private function removeDirectory(string $directory): void
    {
        $root = storage_path('app/private/wechat');

        if (! str_starts_with($directory, $root) || ! is_dir($directory)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }

        @rmdir($directory);
    }

    /**
     * 清理历史残留（请求中断等异常情况下的兜底）。
     */
    public function cleanStaleFiles(int $ttl = 3600): int
    {
        $root = storage_path('app/private/wechat');

        if (! is_dir($root)) {
            return 0;
        }

        $removed = 0;

        foreach ((array) glob($root.'/*') as $directory) {
            if (! is_dir($directory)) {
                continue;
            }

            $modified = @filemtime($directory) ?: 0;

            if ($modified > 0 && (time() - $modified) < $ttl) {
                continue;
            }

            $this->removeDirectory($directory);
            $removed++;
        }

        return $removed;
    }

    private function isImageUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return in_array($host, self::IMAGE_HOSTS, true) && str_starts_with($url, 'http');
    }

    private function metaContent(string $html, string $property): string
    {
        $quoted = preg_quote($property, '#');

        if (preg_match('#<meta[^>]+property=["\']'.$quoted.'["\'][^>]*>#i', $html, $tag)
            && preg_match('#content=["\']([^"\']*)["\']#i', $tag[0], $content)) {
            return trim(html_entity_decode($content[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        return '';
    }

    private function nodeText(string $html, string $id): string
    {
        $quoted = preg_quote($id, '#');

        if (preg_match('#id=["\']'.$quoted.'["\'][^>]*>(.*?)</#is', $html, $matched)) {
            return trim(html_entity_decode(strip_tags($matched[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        return '';
    }

    private function varValue(string $html, string $name): string
    {
        $quoted = preg_quote($name, '#');

        if (preg_match('#var\s+'.$quoted.'\s*=\s*["\']([^"\']*)["\']#i', $html, $matched)) {
            return trim(html_entity_decode($matched[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        return '';
    }

    private function titleTag(string $html): string
    {
        if (preg_match('#<title[^>]*>(.*?)</title>#is', $html, $matched)) {
            return trim(html_entity_decode(strip_tags($matched[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        return '';
    }

    private function hostLabel(): string
    {
        return (string) config('app.name', '本站');
    }
}
