import { ICO_SIZES, MAX_SOURCE_BYTES, createIco, loadBitmap } from './lib/ico-utils.js';
import { download, formatSize, initToolkit, showFeedback } from './shared.js';

/**
 * 图片转 ICO：把 JPG / PNG / GIF / WebP 等转成 favicon.ico。
 *
 * 全程在浏览器本地完成（canvas 缩放 + 手工拼 ICO），图片不会上传到服务器。
 * 默认同时打包 16 / 32 / 48 三个尺寸，多选时会一并写进同一个 .ico。
 */

const DEFAULT_SIZES = [16, 32, 48];

function init() {
    // 已并入「图片处理」页面，同页还有多个 [data-tool] 区块，用属性值精确定位
    const root = document.querySelector('[data-tool="ico"]');

    if (! root) {
        return;
    }

    initToolkit();

    const fileInput = root.querySelector('#ico-file');
    const sizesBox = root.querySelector('#ico-sizes');
    const nameInput = root.querySelector('#ico-name');
    const runButton = root.querySelector('#ico-run');
    const status = root.querySelector('#ico-status');
    const sourceInfo = root.querySelector('#ico-source');
    const previewBox = root.querySelector('#ico-preview');
    const previewEmpty = root.querySelector('#ico-preview-empty');
    const resultBox = root.querySelector('#ico-result');
    const resultEmpty = root.querySelector('#ico-result-empty');
    const meta = root.querySelector('#ico-meta');
    const dropCard = root.querySelector('#ico-drop');

    let source = null;
    let previewUrls = [];
    let job = 0;
    let debounceTimer = 0;

    /* ---------------- 尺寸勾选 ---------------- */

    const checkboxes = ICO_SIZES.map((size) => {
        const label = document.createElement('label');
        const box = document.createElement('input');

        label.className =
            'flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-600 hover:border-indigo-300';

        box.type = 'checkbox';
        box.value = String(size);
        box.className = 'accent-indigo-600';
        box.checked = DEFAULT_SIZES.includes(size);
        box.addEventListener('change', () => {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(generate, 120);
        });

        label.append(box, document.createTextNode(`${size} × ${size}`));
        sizesBox.append(label);

        return box;
    });

    const selectedSizes = () =>
        checkboxes
            .filter((box) => box.checked)
            .map((box) => Number(box.value))
            .sort((a, b) => a - b);

    /* ---------------- 渲染 ---------------- */

    const releasePreviews = () => {
        previewUrls.forEach((url) => URL.revokeObjectURL(url));
        previewUrls = [];
    };

    const renderPreview = (items) => {
        releasePreviews();
        previewBox.replaceChildren();
        previewEmpty.classList.toggle('hidden', items.length > 0);

        items.forEach((item) => {
            const url = URL.createObjectURL(item.blob);

            previewUrls.push(url);

            const figure = document.createElement('figure');
            figure.className = 'flex flex-col items-center gap-1';

            const frame = document.createElement('div');
            frame.className = 'flex h-16 w-16 items-center justify-center rounded-lg border border-slate-200';
            // 棋盘格底：16/32 这种小图能一眼看出透明区
            frame.style.backgroundImage = 'repeating-conic-gradient(#e2e8f0 0% 25%, #ffffff 0% 50%)';
            frame.style.backgroundSize = '10px 10px';

            const image = document.createElement('img');
            image.src = url;
            image.alt = `${item.size} 像素图标预览`;
            image.width = item.size;
            image.height = item.size;
            image.className = 'max-h-16 max-w-16';

            const caption = document.createElement('figcaption');
            caption.className = 'text-[11px] text-slate-400';
            caption.textContent = `${item.size}px`;

            frame.append(image);
            figure.append(frame, caption);
            previewBox.append(figure);
        });
    };

    const fileName = () => `${(nameInput.value.trim() || 'favicon').replace(/\.ico$/i, '')}.ico`;

    const renderResult = (blob, items) => {
        resultBox.replaceChildren();
        resultEmpty.classList.add('hidden');

        const row = document.createElement('div');
        row.className = 'flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5';

        const info = document.createElement('div');
        info.className = 'min-w-0';

        const title = document.createElement('p');
        title.className = 'truncate text-sm font-medium text-slate-700';
        title.textContent = fileName();

        const detail = document.createElement('p');
        detail.className = 'text-xs text-slate-400';
        detail.textContent = items.map((item) => item.size).join(' / ') + ' px';

        info.append(title, detail);

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'tool-btn';
        button.textContent = '下载 .ico';
        button.addEventListener('click', () => {
            download(fileName(), blob, 'image/x-icon');
            showFeedback(status, `已开始下载 ${fileName()}`, 'ok');
        });

        row.append(info, button);
        resultBox.append(row);
        meta.textContent = `${items.length} 个尺寸 · ${formatSize(blob.size)}`;
    };

    /* ---------------- 生成 ---------------- */

    const generate = async () => {
        if (! source) {
            return;
        }

        const sizes = selectedSizes();

        if (sizes.length === 0) {
            showFeedback(status, '至少勾选一个输出尺寸。');

            return;
        }

        const current = ++job;

        showFeedback(status, '正在生成图标…', 'ok');

        try {
            const { blob, items } = await createIco(source, sizes);

            // 期间又换了图片或尺寸，丢弃这次的结果
            if (current !== job) {
                return;
            }

            renderPreview(items);
            renderResult(blob, items);
            showFeedback(status, `已生成 ${items.length} 个尺寸 · ${formatSize(blob.size)}`, 'ok');
        } catch (error) {
            if (current === job) {
                showFeedback(status, `生成失败：${error.message}`);
            }
        }
    };

    /* ---------------- 选图 ---------------- */

    const acceptFile = async (file) => {
        if (! file) {
            return;
        }

        if (! file.type.startsWith('image/')) {
            showFeedback(status, '请选择图片文件（JPG / PNG / GIF / WebP / BMP 等）。');

            return;
        }

        if (file.size > MAX_SOURCE_BYTES) {
            showFeedback(status, `图片太大（${formatSize(file.size)}），请先压到 ${formatSize(MAX_SOURCE_BYTES)} 以内。`);

            return;
        }

        try {
            const bitmap = await loadBitmap(file);

            source?.close?.();
            source = bitmap;

            sourceInfo.textContent = `${file.name} · ${bitmap.width} × ${bitmap.height} · ${formatSize(file.size)}`;
            runButton.disabled = false;

            await generate();
        } catch {
            showFeedback(status, '这张图片读不出来，换一张 JPG / PNG 试试。');
        }
    };

    fileInput.addEventListener('change', () => {
        acceptFile(fileInput.files?.[0]);
    });

    runButton.addEventListener('click', () => generate());

    nameInput.addEventListener('change', () => {
        if (resultBox.childElementCount > 0) {
            const title = resultBox.querySelector('p');

            if (title) {
                title.textContent = fileName();
            }
        }
    });

    /* ---------------- 拖拽 / 粘贴 ---------------- */

    const highlight = (on) => {
        dropCard.classList.toggle('border-indigo-400', on);
        dropCard.classList.toggle('bg-indigo-50/40', on);
    };

    ['dragenter', 'dragover'].forEach((type) => {
        dropCard.addEventListener(type, (event) => {
            event.preventDefault();
            highlight(true);
        });
    });

    ['dragleave', 'drop'].forEach((type) => {
        dropCard.addEventListener(type, (event) => {
            event.preventDefault();
            highlight(false);
        });
    });

    dropCard.addEventListener('drop', (event) => {
        acceptFile(event.dataTransfer?.files?.[0]);
    });

    // 粘贴监听绑在 document 上：离开页面时用 AbortController 一次性摘掉，避免重复绑定
    const controller = new AbortController();

    document.addEventListener(
        'paste',
        (event) => {
            // 同页并列多个图片工具：只有转到本分类时才接管粘贴
            if (root.offsetParent === null) {
                return;
            }

            const item = Array.from(event.clipboardData?.items ?? []).find((entry) =>
                entry.type.startsWith('image/'),
            );

            if (item) {
                acceptFile(item.getAsFile());
            }
        },
        { signal: controller.signal },
    );

    document.addEventListener(
        'pjax:navigate',
        () => {
            controller.abort();
            releasePreviews();
            source?.close?.();
            source = null;
        },
        { once: true, signal: controller.signal },
    );
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
