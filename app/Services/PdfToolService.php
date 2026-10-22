<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use setasign\Fpdi\Tcpdf\Fpdi;
use Throwable;
use ZipArchive;

/**
 * 前台「PDF 工具」的处理内核。
 *
 * 五项能力：
 *  - 合并：多个 PDF 按顺序拼成一个；
 *  - 拆分：每页一个文件（ZIP）/ 每 N 页一个文件（ZIP）/ 提取指定页为一个 PDF；
 *  - 水印：文字（支持中文、颜色、透明度、旋转、平铺）或图片（缩放、透明度、九宫格位置）；
 *  - 加密：设置打开密码与操作权限，AES-128 / AES-256；
 *  - 转 PDF：图片（JPG/PNG/WebP/GIF/BMP）与文本文件（TXT/MD/CSV/JSON/LOG）转成 PDF。
 *
 * 依赖 FPDI + TCPDF，全部纯 PHP，不需要 qpdf / Ghostscript 等外部命令。
 * 输出只写到临时目录，响应发送完毕后立即删除。
 */
class PdfToolService
{
    /**
     * 九宫格位置 → [水平对齐, 垂直对齐]。
     */
    public const POSITIONS = [
        'top-left' => ['left', 'top'],
        'top' => ['center', 'top'],
        'top-right' => ['right', 'top'],
        'left' => ['left', 'middle'],
        'center' => ['center', 'middle'],
        'right' => ['right', 'middle'],
        'bottom-left' => ['left', 'bottom'],
        'bottom' => ['center', 'bottom'],
        'bottom-right' => ['right', 'bottom'],
    ];

    protected const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'];

    protected const TEXT_EXTENSIONS = ['txt', 'md', 'csv', 'json', 'log', 'ini', 'yml', 'yaml'];

    /**
     * 本次请求解析出的字体系列（null 表示还没解析）。
     */
    protected ?string $fontFamily = null;

    /**
     * 处理过程中产生的中间文件（水印 PNG、格式转换 PNG），处理结束即删除。
     *
     * @var array<int, string>
     */
    protected array $scratchFiles = [];

    /*
    |--------------------------------------------------------------------------
    | 合并
    |--------------------------------------------------------------------------
    */

    /**
     * 按顺序合并多个 PDF。
     *
     * @param  array<int, UploadedFile>  $files
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function merge(array $files, array $options = []): array
    {
        $this->prepareRuntime();
        $this->guardFileCount($files);

        $pdf = $this->importer();
        $pages = 0;

        foreach ($files as $file) {
            $pages += $this->importAll($pdf, $this->sourcePath($file));
        }

        $path = $this->writePdf($pdf);

        return $this->result($path, $this->outputName($options['filename'] ?? null, 'merged'), [
            'pages' => $pages,
            'sources' => count($files),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 拆分
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function split(UploadedFile $file, array $options = []): array
    {
        $this->prepareRuntime();

        $source = $this->sourcePath($file);
        $total = $this->pageCount($source);
        $mode = (string) ($options['mode'] ?? 'each');
        $base = $this->slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'document');

        if ($mode === 'range') {
            $pages = $this->pageRange((string) ($options['pages'] ?? ''), $total);

            if ($pages === []) {
                throw new RuntimeException('请填写需要提取的页码，例如 1-3,5。');
            }

            $pdf = $this->importer();
            $pdf->setSourceFile($source);

            foreach ($pages as $page) {
                $this->appendPage($pdf, $page);
            }

            $path = $this->writePdf($pdf);

            return $this->result($path, $base.'-pages-'.implode('_', $this->compact($pages)).'.pdf', [
                'pages' => count($pages),
                'total' => $total,
            ]);
        }

        // 每 N 页一个文件（N = 1 即逐页拆分）
        $size = $mode === 'chunk' ? max(1, min(100, (int) ($options['chunk_size'] ?? 2))) : 1;
        $zipPath = $this->tempFile('zip');
        $zip = $this->openZip($zipPath);
        $files = 0;

        for ($start = 1; $start <= $total; $start += $size) {
            $end = min($total, $start + $size - 1);

            $pdf = $this->importer();
            $pdf->setSourceFile($source);

            for ($page = $start; $page <= $end; $page++) {
                $this->appendPage($pdf, $page);
            }

            $name = $size === 1
                ? sprintf('%s-page-%02d.pdf', $base, $start)
                : sprintf('%s-pages-%02d-%02d.pdf', $base, $start, $end);

            $zip->addFromString($name, $this->writeString($pdf));
            $files++;
        }

        $zip->close();

        return $this->result($zipPath, $base.'-split.zip', [
            'pages' => $total,
            'files' => $files,
            'mime' => 'application/zip',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 水印
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function watermark(UploadedFile $file, array $options = []): array
    {
        $this->prepareRuntime();

        $source = $this->sourcePath($file);
        $total = $this->pageCount($source);
        $pages = $this->pageRange((string) ($options['pages'] ?? ''), $total);
        $skipFirst = (bool) ($options['skip_first'] ?? false);
        $type = (string) ($options['type'] ?? 'text');

        $payload = $type === 'image'
            ? $this->watermarkImagePath($options['image'] ?? null)
            : $this->watermarkText($options);

        $pdf = $this->importer();
        $pdf->setSourceFile($source);
        $stamped = 0;

        for ($page = 1; $page <= $total; $page++) {
            $tpl = $pdf->importPage($page);
            $size = $pdf->getTemplateSize($tpl);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($tpl);

            if (($skipFirst && $page === 1) || ! in_array($page, $pages, true)) {
                continue;
            }

            if ($type === 'image') {
                $this->stampImage($pdf, $size, $payload, $options);
            } else {
                $this->stampText($pdf, $size, $payload, $options);
            }

            $stamped++;
        }

        $path = $this->writePdf($pdf);

        return $this->result($path, $this->outputName($options['filename'] ?? null, $this->slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'document').'-watermark'), [
            'pages' => $total,
            'stamped' => $stamped,
            'watermark_type' => $type,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 加密
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function encrypt(UploadedFile $file, array $options = []): array
    {
        $this->prepareRuntime();

        $source = $this->sourcePath($file);
        $userPassword = (string) ($options['user_password'] ?? '');
        $ownerPassword = trim((string) ($options['owner_password'] ?? ''));

        if (mb_strlen($userPassword) < 4) {
            throw new RuntimeException('打开密码至少 4 位，建议使用字母与数字组合。');
        }

        $modes = array_keys((array) config('pdf_tools.encryption_modes'));
        $mode = (int) ($options['mode'] ?? 3);

        if (! in_array($mode, $modes, true)) {
            $mode = 3;
        }

        $pdf = $this->importer();
        // setProtection 必须在添加页面之前调用
        $pdf->setProtection(
            $this->permissions($options),
            $userPassword,
            $ownerPassword === '' ? null : $ownerPassword,
            $mode,
        );

        $pages = $this->importAll($pdf, $source);
        $path = $this->writePdf($pdf);

        return $this->result($path, $this->outputName($options['filename'] ?? null, $this->slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'document').'-protected'), [
            'pages' => $pages,
            'encryption' => $mode === 2 ? 'AES-128' : 'AES-256',
            'permissions' => $this->permissionLabels($options),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 图片 / 文本转 PDF
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<int, UploadedFile>  $files
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function convert(array $files, array $options = []): array
    {
        $this->prepareRuntime();
        $this->guardFileCount($files);

        $pageSize = (string) ($options['page_size'] ?? 'auto');
        $margin = max(0.0, min(50.0, (float) ($options['margin'] ?? 10)));
        $fontSize = max(6, min(36, (int) ($options['font_size'] ?? 11)));

        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetCreator((string) config('app.name'));
        $pdf->setCellHeightRatio(1.5);

        $images = 0;
        $texts = 0;

        foreach ($files as $file) {
            $extension = strtolower($file->getClientOriginalExtension() ?: (string) $file->extension());

            if (in_array($extension, self::IMAGE_EXTENSIONS, true)) {
                $this->addImagePages($pdf, $this->readablePath($file), $pageSize, $margin, $options);
                $images++;
                $this->guardPageCount($pdf->getNumPages());

                continue;
            }

            if (! in_array($extension, self::TEXT_EXTENSIONS, true)) {
                throw new RuntimeException('「'.$file->getClientOriginalName().'」不支持转换，请上传图片或 TXT / MD / CSV / JSON 文本文件。');
            }

            $text = $this->readText($file);
            $format = $pageSize === 'auto' ? 'A4' : $pageSize;
            $orientation = $this->orientationFor($options['orientation'] ?? 'portrait');

            $pdf->SetMargins($margin, $margin, $margin);
            $pdf->SetAutoPageBreak(true, $margin);
            $pdf->AddPage($orientation, $format);
            $pdf->SetFont($this->fontFamily($text), '', $fontSize);
            $pdf->SetTextColor(20, 20, 20);
            $pdf->MultiCell(0, 0, $text, 0, 'L', false, 1);

            $texts++;
            $this->guardPageCount($pdf->getNumPages());
        }

        $pages = $pdf->getNumPages();
        $path = $this->tempFile('pdf');

        try {
            $pdf->Output($path, 'F');
        } finally {
            $pdf->Close();
            $this->cleanupScratch();
        }

        return $this->result($path, $this->outputName($options['filename'] ?? null, 'converted'), [
            'pages' => $pages,
            'images' => $images,
            'texts' => $texts,
            'mime' => 'application/pdf',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 页面导入
    |--------------------------------------------------------------------------
    */

    /**
     * 导入源文件的全部页面。
     */
    protected function importAll(Fpdi $pdf, string $source): int
    {
        $total = $this->pageCount($source);
        $pdf->setSourceFile($source);

        for ($page = 1; $page <= $total; $page++) {
            $this->appendPage($pdf, $page);
            $this->guardPageCount($page);
        }

        return $total;
    }

    /**
     * 把源文件中指定的一页追加到目标文档（需先 setSourceFile）。
     */
    protected function appendPage(Fpdi $pdf, int $page): void
    {
        try {
            $tpl = $pdf->importPage($page);
        } catch (Throwable $exception) {
            throw new RuntimeException($this->sourceError($exception));
        }

        $size = $pdf->getTemplateSize($tpl);
        $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
        $pdf->useTemplate($tpl);
    }

    protected function importer(): Fpdi
    {
        $pdf = new Fpdi('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->setCellPadding(0);

        return $pdf;
    }

    /**
     * 写出 PDF 到临时文件并释放资源。
     */
    protected function writePdf(Fpdi $pdf): string
    {
        $path = $this->tempFile('pdf');

        try {
            $pdf->Output($path, 'F');
        } finally {
            $this->release($pdf);
            $this->cleanupScratch();
        }

        return $path;
    }

    /**
     * 取得 PDF 的二进制内容（打包 ZIP 时用）。
     */
    protected function writeString(Fpdi $pdf): string
    {
        try {
            return (string) $pdf->Output('', 'S');
        } finally {
            $this->release($pdf);
            $this->cleanupScratch();
        }
    }

    protected function release(Fpdi $pdf): void
    {
        try {
            $pdf->close();
        } catch (Throwable $exception) {
            // 释放失败不影响结果
        }
    }

    /**
     * 源 PDF 的页数。
     */
    protected function pageCount(string $source): int
    {
        $pdf = new Fpdi;

        try {
            $total = (int) $pdf->setSourceFile($source);
        } catch (Throwable $exception) {
            throw new RuntimeException($this->sourceError($exception));
        } finally {
            $this->release($pdf);
        }

        if ($total < 1) {
            throw new RuntimeException('这个 PDF 没有任何可处理的页面。');
        }

        return $total;
    }

    /*
    |--------------------------------------------------------------------------
    | 水印绘制
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<string, mixed>  $options
     * @return array{text: string, size: float, color: array{0: int, 1: int, 2: int}, opacity: float, angle: float, tile: bool}
     */
    protected function watermarkText(array $options): array
    {
        $text = trim((string) ($options['text'] ?? ''));

        if ($text === '') {
            throw new RuntimeException('请填写水印文字。');
        }

        return [
            'text' => $text,
            'size' => max(6, min(200, (float) ($options['size'] ?? 32))),
            'color' => $this->rgb((string) ($options['color'] ?? '#d81b1b')),
            'opacity' => $this->opacity($options['opacity'] ?? 25),
            'angle' => max(-90, min(90, (float) ($options['angle'] ?? 45))),
            'tile' => (bool) ($options['tile'] ?? false),
        ];
    }

    /**
     * 水印图片统一转成 PNG（TCPDF 对 WebP/BMP 支持有限），返回缓存路径。
     */
    protected function watermarkImagePath(mixed $upload): array
    {
        if (! $upload instanceof UploadedFile || ! $upload->isValid()) {
            throw new RuntimeException('请上传水印图片（建议使用透明 PNG）。');
        }

        $raw = @file_get_contents($upload->getRealPath());
        $image = $raw === false ? false : @imagecreatefromstring($raw);

        if ($image === false) {
            throw new RuntimeException('水印图片无法解析，请换一张图片重试。');
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $path = $this->scratchFile('png');
        imagepng($image, $path);
        imagedestroy($image);

        return ['path' => $path, 'width' => $width, 'height' => $height];
    }

    /**
     * @param  array<string, mixed>  $size
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $options
     */
    protected function stampText(Fpdi $pdf, array $size, array $payload, array $options): void
    {
        $margin = max(0.0, min(80.0, (float) ($options['margin'] ?? 12)));
        $fontSize = $payload['size'];
        $lineHeight = $fontSize * 0.3528 * 1.4;
        $angle = $payload['angle'];
        [$horizontal, $vertical] = self::POSITIONS[(string) ($options['position'] ?? 'center')] ?? self::POSITIONS['center'];

        $pdf->setAlpha($payload['opacity']);
        $pdf->SetFont($this->fontFamily($payload['text']), '', $fontSize);
        $pdf->SetTextColor($payload['color'][0], $payload['color'][1], $payload['color'][2]);

        if ($payload['tile']) {
            $stepX = max(30.0, $pdf->GetStringWidth($payload['text']) + 18);
            $stepY = max(18.0, $lineHeight * 2.4);

            for ($y = $margin; $y < $size['height'] - $margin; $y += $stepY) {
                for ($x = $margin; $x < $size['width'] - $margin; $x += $stepX) {
                    $pdf->StartTransform();
                    $pdf->Rotate($angle, $x, $y);
                    $pdf->Text($x, $y, $payload['text']);
                    $pdf->StopTransform();
                }
            }

            $pdf->setAlpha(1);

            return;
        }

        $boxWidth = max(10.0, $size['width'] - $margin * 2);
        $align = match ($horizontal) {
            'left' => 'L',
            'right' => 'R',
            default => 'C',
        };

        $y = match ($vertical) {
            'top' => $margin,
            'bottom' => $size['height'] - $margin - $lineHeight,
            default => ($size['height'] - $lineHeight) / 2,
        };

        $anchorX = match ($align) {
            'L' => $margin,
            'R' => $margin + $boxWidth,
            default => $margin + $boxWidth / 2,
        };

        $pdf->StartTransform();
        $pdf->Rotate($angle, $anchorX, $y + $lineHeight / 2);
        $pdf->Cell($boxWidth, $lineHeight, $payload['text'], 0, 0, $align, false, '', 0, false, 'T', 'M');
        $pdf->StopTransform();
        $pdf->setAlpha(1);
    }

    /**
     * @param  array<string, mixed>  $size
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $options
     */
    protected function stampImage(Fpdi $pdf, array $size, array $payload, array $options): void
    {
        $margin = max(0.0, min(80.0, (float) ($options['margin'] ?? 12)));
        $scale = max(1, min(100, (int) ($options['scale'] ?? 25)));
        $width = max(5.0, $size['width'] * $scale / 100);
        $height = $payload['width'] > 0
            ? $width * $payload['height'] / $payload['width']
            : $width;

        [$horizontal, $vertical] = self::POSITIONS[(string) ($options['position'] ?? 'bottom-right')] ?? self::POSITIONS['bottom-right'];

        $x = match ($horizontal) {
            'left' => $margin,
            'right' => $size['width'] - $width - $margin,
            default => ($size['width'] - $width) / 2,
        };

        $y = match ($vertical) {
            'top' => $margin,
            'bottom' => $size['height'] - $height - $margin,
            default => ($size['height'] - $height) / 2,
        };

        $pdf->setAlpha($this->opacity($options['opacity'] ?? 100));
        $pdf->Image($payload['path'], max(0, $x), max(0, $y), $width, $height, 'PNG', '', '', true);
        $pdf->setAlpha(1);
    }

    /*
    |--------------------------------------------------------------------------
    | 转 PDF 辅助
    |--------------------------------------------------------------------------
    */

    /**
     * 图片按所选纸张生成 PDF 页面。
     *
     * @param  array<string, mixed>  $options
     */
    protected function addImagePages(\TCPDF $pdf, string $path, string $pageSize, float $margin, array $options): void
    {
        $info = @getimagesize($path);

        if ($info === false) {
            throw new RuntimeException('图片无法读取，请确认文件没有损坏。');
        }

        [$pixelWidth, $pixelHeight, $type] = [(int) $info[0], (int) $info[1], (int) ($info[2] ?? 0)];
        $mime = strtolower((string) ($info['mime'] ?? ''));
        $format = match (true) {
            str_contains($mime, 'png') => 'PNG',
            str_contains($mime, 'jpeg'), str_contains($mime, 'jpg') => 'JPEG',
            default => '',
        };

        if ($format === '') {
            // GIF / WebP / BMP 等先转 PNG，保证 TCPDF 能嵌入
            $raw = @file_get_contents($path);
            $image = $raw === false ? false : @imagecreatefromstring($raw);

            if ($image === false) {
                throw new RuntimeException('图片格式不受支持，请先转成 JPG 或 PNG。');
            }

            $path = $this->scratchFile('png');
            imagepng($image, $path);
            imagedestroy($image);
            $format = 'PNG';
        }

        if ($pageSize === 'auto') {
            // 按 96dpi 换算成毫米，长边不超过 500mm，避免生成超大字号的纸张
            $width = $pixelWidth / 96 * 25.4;
            $height = $pixelHeight / 96 * 25.4;
            $longest = max($width, $height);

            if ($longest > 500) {
                $ratio = 500 / $longest;
                $width *= $ratio;
                $height *= $ratio;
            }

            $orientation = $width >= $height ? 'L' : 'P';
            $pdf->AddPage($orientation, [$width + $margin * 2, $height + $margin * 2]);
            $pdf->Image($path, $margin, $margin, $width, $height, $format, '', '', true);

            return;
        }

        $orientation = $this->orientationFor($options['orientation'] ?? 'auto', $pixelWidth >= $pixelHeight);
        $pdf->SetMargins($margin, $margin, $margin);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage($orientation, $pageSize);

        $pageWidth = $pdf->getPageWidth() - $margin * 2;
        $pageHeight = $pdf->getPageHeight() - $margin * 2;
        $ratio = min($pageWidth / $pixelWidth, $pageHeight / $pixelHeight);
        $width = $pixelWidth * $ratio;
        $height = $pixelHeight * $ratio;

        $pdf->Image(
            $path,
            $margin + ($pageWidth - $width) / 2,
            $margin + ($pageHeight - $height) / 2,
            $width,
            $height,
            $format,
            '',
            '',
            true,
        );
    }

    /**
     * 读取文本文件内容并统一成 UTF-8。
     */
    protected function readText(UploadedFile $file): string
    {
        $content = (string) $file->get();

        if ($content === '') {
            throw new RuntimeException('「'.$file->getClientOriginalName().'」是空文件。');
        }

        if (! mb_check_encoding($content, 'UTF-8')) {
            $encoding = mb_detect_encoding($content, ['GB18030', 'BIG5', 'UTF-16LE', 'UTF-16BE'], true);

            if ($encoding !== false) {
                $content = (string) mb_convert_encoding($content, 'UTF-8', $encoding);
            }
        }

        // 去掉不可见字符，避免 TCPDF 报错
        return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $content);
    }

    protected function orientationFor(mixed $option, bool $landscape = false): string
    {
        return match ((string) $option) {
            'landscape' => 'L',
            'portrait' => 'P',
            default => $landscape ? 'L' : 'P',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | 字体
    |--------------------------------------------------------------------------
    */

    /**
     * 解析可用的字体系列：优先嵌入系统 TTF（中文渲染最好），否则回退 TCPDF 内置的 CID 中文字体。
     */
    protected function fontFamily(string $sample = ''): string
    {
        if ($this->fontFamily !== null) {
            return $this->fontFamily;
        }

        foreach ($this->fontCandidates() as $candidate) {
            if (! is_file($candidate) || ! is_readable($candidate)) {
                continue;
            }

            $embedded = $this->embedFont($candidate);

            if ($embedded !== null) {
                return $this->fontFamily = $embedded;
            }
        }

        return $this->fontFamily = 'cid0cs';
    }

    /**
     * 把 TTF 注册到 TCPDF 字体目录（生成过就直接复用），失败返回 null。
     */
    protected function embedFont(string $path): ?string
    {
        $family = strtolower((string) preg_replace('/[^a-z0-9_]/i', '', pathinfo($path, PATHINFO_FILENAME)));

        if ($family === '') {
            return null;
        }

        if (! is_file(\TCPDF_FONTS::_getfontpath().$family.'.php')) {
            try {
                \TCPDF_FONTS::addTTFfont($path, 'TrueTypeUnicode', '', 32);
            } catch (Throwable $exception) {
                return null;
            }
        }

        return is_file(\TCPDF_FONTS::_getfontpath().$family.'.php') ? $family : null;
    }

    /**
     * @return array<int, string>
     */
    protected function fontCandidates(): array
    {
        $configured = trim((string) config('pdf_tools.font'));
        $candidates = array_merge([$configured], (array) config('pdf_tools.font_candidates'));

        // 先试 .ttf / .otf，再试 .ttc（TCPDF 不支持字体集合，一般会失败）
        $usable = [];
        $fallback = [];

        foreach ($candidates as $candidate) {
            $candidate = is_string($candidate) ? trim($candidate) : '';

            if ($candidate === '') {
                continue;
            }

            if (str_ends_with(strtolower($candidate), '.ttc')) {
                $fallback[] = $candidate;
            } else {
                $usable[] = $candidate;
            }
        }

        return array_merge($usable, $fallback);
    }

    /*
    |--------------------------------------------------------------------------
    | 权限
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<string, mixed>  $options
     * @return array<int, string>
     */
    protected function permissions(array $options): array
    {
        $permissions = [];

        if ($options['allow_print'] ?? true) {
            $permissions[] = 'print';
            $permissions[] = 'print-high';
        }

        if ($options['allow_copy'] ?? false) {
            $permissions[] = 'copy';
            $permissions[] = 'extract';
        }

        if ($options['allow_modify'] ?? false) {
            $permissions[] = 'modify';
            $permissions[] = 'assemble';
        }

        if ($options['allow_forms'] ?? true) {
            $permissions[] = 'fill-forms';
            $permissions[] = 'annot-forms';
        }

        return $permissions;
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<int, string>
     */
    protected function permissionLabels(array $options): array
    {
        $labels = [];

        if ($options['allow_print'] ?? true) {
            $labels[] = '允许打印';
        }

        if ($options['allow_copy'] ?? false) {
            $labels[] = '允许复制';
        }

        if ($options['allow_modify'] ?? false) {
            $labels[] = '允许修改';
        }

        if ($options['allow_forms'] ?? true) {
            $labels[] = '允许填写表单';
        }

        return $labels === [] ? ['仅可查看'] : $labels;
    }

    /*
    |--------------------------------------------------------------------------
    | 校验与工具方法
    |--------------------------------------------------------------------------
    */

    /**
     * 校验并返回 PDF 文件的真实路径。
     */
    protected function sourcePath(UploadedFile $file): string
    {
        $path = $this->readablePath($file);

        if (filesize($path) > 0) {
            $head = (string) @file_get_contents($path, false, null, 0, 8);

            if (! str_contains($head, '%PDF-')) {
                throw new RuntimeException('「'.$file->getClientOriginalName().'」不是有效的 PDF 文件。');
            }
        }

        return $path;
    }

    /**
     * 校验并返回上传文件的真实路径（不做格式判断，图片 / 文本转 PDF 用）。
     */
    protected function readablePath(UploadedFile $file): string
    {
        if (! $file->isValid()) {
            throw new RuntimeException('文件「'.$file->getClientOriginalName().'」上传失败，请重新选择。');
        }

        $path = $file->getRealPath();

        if ($path === false || ! is_readable($path)) {
            throw new RuntimeException('无法读取「'.$file->getClientOriginalName().'」，请重新上传。');
        }

        return $path;
    }

    /**
     * 把 FPDI / TCPDF 抛出的异常翻译成可读提示。
     */
    protected function sourceError(Throwable $exception): string
    {
        $message = $exception->getMessage();

        if (str_contains($message, 'encrypted')) {
            return '这个 PDF 已加密，请先去掉打开密码后再上传。';
        }

        if (preg_match('/header|not a pdf|xref|cross reference|Unable to find/i', $message) === 1) {
            return '这个文件不是有效的 PDF（或已损坏），无法处理。';
        }

        return 'PDF 解析失败：'.$message;
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    protected function guardFileCount(array $files): void
    {
        $max = max(2, (int) config('pdf_tools.max_files'));

        if (count($files) > $max) {
            throw new RuntimeException('一次最多处理 '.$max.' 个文件，请分批处理。');
        }

        $maxKb = max(256, (int) config('pdf_tools.max_kb'));

        foreach ($files as $file) {
            if ($file instanceof UploadedFile && $file->getSize() > $maxKb * 1024) {
                throw new RuntimeException('「'.$file->getClientOriginalName().'」超过单文件上限 '.round($maxKb / 1024).' MB。');
            }
        }
    }

    protected function guardPageCount(int $pages): void
    {
        $max = max(1, (int) config('pdf_tools.max_pages'));

        if ($pages > $max) {
            throw new RuntimeException('页数超过上限（'.$max.' 页），请拆分后再处理。');
        }
    }

    /**
     * 解析「1-3,5,7-9」这样的页码范围。
     *
     * @return array<int, int>
     */
    protected function pageRange(string $spec, int $total): array
    {
        $spec = trim($spec);

        if ($spec === '') {
            return range(1, $total);
        }

        $pages = [];

        foreach (preg_split('/[,，;；\s]+/', $spec) ?: [] as $part) {
            $part = trim($part);

            if ($part === '') {
                continue;
            }

            if (preg_match('/^(\d+)\s*[-~]\s*(\d+)$/', $part, $matches) === 1) {
                $start = (int) $matches[1];
                $end = (int) $matches[2];

                if ($start > $end) {
                    [$start, $end] = [$end, $start];
                }
            } elseif (preg_match('/^\d+$/', $part) === 1) {
                $start = $end = (int) $part;
            } else {
                throw new RuntimeException('页码范围格式不正确，示例：1-3,5,7-9。');
            }

            for ($page = $start; $page <= $end; $page++) {
                if ($page >= 1 && $page <= $total) {
                    $pages[$page] = $page;
                }
            }
        }

        ksort($pages);

        return array_values($pages);
    }

    /**
     * 把连续的页码压缩成 1-3、5 这样的文本。
     *
     * @param  array<int, int>  $pages
     * @return array<int, string>
     */
    protected function compact(array $pages): array
    {
        $parts = [];
        $start = null;
        $previous = null;

        foreach ($pages as $page) {
            if ($start === null) {
                $start = $previous = $page;

                continue;
            }

            if ($page === $previous + 1) {
                $previous = $page;

                continue;
            }

            $parts[] = $start === $previous ? (string) $start : $start.'-'.$previous;
            $start = $previous = $page;
        }

        if ($start !== null) {
            $parts[] = $start === $previous ? (string) $start : $start.'-'.$previous;
        }

        return $parts;
    }

    protected function opacity(mixed $value): float
    {
        return max(0.02, min(1.0, ((float) ($value ?? 100)) / 100));
    }

    /**
     * #rrggbb → [r, g, b]。
     *
     * @return array{0: int, 1: int, 2: int}
     */
    protected function rgb(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');

        if (preg_match('/^[0-9a-fA-F]{6}$/', $hex) !== 1) {
            $hex = 'd81b1b';
        }

        return array_map('hexdec', str_split($hex, 2));
    }

    /**
     * 处理结果结构。
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function result(string $path, string $filename, array $extra = []): array
    {
        return array_merge([
            'path' => $path,
            'filename' => $filename,
            'mime' => 'application/pdf',
            'bytes' => max(0, (int) @filesize($path)),
        ], $extra);
    }

    /**
     * 输出文件名：优先用用户填写的名称，其次用默认名。
     */
    protected function outputName(mixed $requested, string $fallback): string
    {
        $name = is_string($requested) ? trim($requested) : '';
        $name = pathinfo($name, PATHINFO_FILENAME);
        $name = preg_replace('/[\\\\\/:*?"<>|]+/', '-', $name) ?? '';

        if ($name === '') {
            return $fallback.'.pdf';
        }

        return Str::limit(trim($name), 80, '').'.pdf';
    }

    protected function slug(string $value): string
    {
        $slug = Str::slug($value, '-');

        return $slug === '' ? 'document' : Str::limit($slug, 60, '');
    }

    /**
     * 临时文件路径：一个请求一个随机文件名，下载后由响应删除。
     */
    protected function tempFile(string $extension): string
    {
        $root = $this->tempRoot();

        if (! is_dir($root) && ! mkdir($root, 0775, true) && ! is_dir($root)) {
            throw new RuntimeException('无法创建临时目录，请检查 storage/app/private 的写入权限。');
        }

        $this->cleanStaleFiles();

        return $root.DIRECTORY_SEPARATOR.Str::uuid()->toString().'.'.$extension;
    }

    protected function tempRoot(): string
    {
        return storage_path('app/private/pdf-tools');
    }

    /**
     * 中间文件：处理结束后统一删除（不对外下载）。
     */
    protected function scratchFile(string $extension): string
    {
        $path = $this->tempFile($extension);
        $this->scratchFiles[] = $path;

        return $path;
    }

    protected function cleanupScratch(): void
    {
        foreach ($this->scratchFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        $this->scratchFiles = [];
    }

    /**
     * 清理历史残留（正常情况下下载后已删除，这里只作兜底）。
     */
    public function cleanStaleFiles(): int
    {
        $root = $this->tempRoot();

        if (! is_dir($root)) {
            return 0;
        }

        $ttl = max(60, (int) config('pdf_tools.temp_ttl'));
        $removed = 0;

        foreach (glob($root.DIRECTORY_SEPARATOR.'*') ?: [] as $path) {
            if (is_file($path) && filemtime($path) < time() - $ttl) {
                @unlink($path);
                $removed++;

                continue;
            }

            if (is_dir($path) && count(glob($path.DIRECTORY_SEPARATOR.'*') ?: []) === 0) {
                @rmdir($path);
            }
        }

        return $removed;
    }

    protected function openZip(string $path): ZipArchive
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('服务器未安装 zip 扩展，无法打包多个文件。');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('无法创建打包文件，请稍后重试。');
        }

        return $zip;
    }

    /**
     * 处理开始前放宽内存与超时（内存只放宽、不降低）。
     */
    protected function prepareRuntime(): void
    {
        $timeLimit = (int) config('pdf_tools.time_limit');

        if ($timeLimit > 0 && function_exists('set_time_limit')) {
            @set_time_limit($timeLimit);
        }

        $target = trim((string) config('pdf_tools.memory_limit'));
        $desired = $this->shorthandBytes($target);
        $current = $this->shorthandBytes((string) ini_get('memory_limit'));

        if ($desired !== null && ($current === null || $desired > $current)) {
            @ini_set('memory_limit', $target);
        }
    }

    /**
     * 把「512M / 1G / -1」解析成字节数。
     */
    protected function shorthandBytes(string $value): ?int
    {
        $value = trim($value);

        if ($value === '' || $value === '-1') {
            return null;
        }

        $number = (int) $value;

        if ($number <= 0) {
            return null;
        }

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
