import { formatSize, initToolkit, showFeedback, toast } from './shared.js';

/**
 * 图片转 WebP：批量把图片转成 WebP，逐张给出体积对比并下载。
 *
 * 转换复用「图片处理」的服务端接口（POST /api/tools/image，format 固定 webp）：
 * 响应直接是 WebP 二进制，体积 / 尺寸 / 节省比例放在 X-Image-Stats 响应头里，
 * 前端拿到 blob 后用于预览与下载，不会向服务器索取第二次。
 *
 * 多张图片按顺序逐个请求：能实时看到每张的结果与进度，也避免一次性把几十兆
 * 塞进同一个请求（撞上 post_max_size 会直接失败）。
 */

const MAX_FILES = 20;

function init() {
    // 已并入「图片处理」页面，同页还有多个 [data-tool] 区块，用属性值精确定位
    const root = document.querySelector('[data-tool="webp"]');

    if (! root || ! root.dataset.endpoint) {
        return;
    }

    initToolkit();

    const endpoint = root.dataset.endpoint;
    const fileInput = root.querySelector('#wp-file');
    const quality = root.querySelector('#wp-quality');
    const qualityLabel = root.querySelector('#wp-quality-label');
    const maxWidth = root.querySelector('#wp-max-width');
    const maxHeight = root.querySelector('#wp-max-height');
    const runButton = root.querySelector('#wp-run');
    const downloadAllButton = root.querySelector('#wp-download-all');
    const resetButton = root.querySelector('#wp-reset');
    const status = root.querySelector('#wp-status');
    const dropZone = root.querySelector('#wp-drop');
    const queueList = root.querySelector('#wp-queue');
    const queueEmpty = root.querySelector('#wp-queue-empty');
    const queueMeta = root.querySelector('#wp-queue-meta');
    const resultList = root.querySelector('#wp-results');
    const resultEmpty = root.querySelector('#wp-results-empty');
    const summary = root.querySelector('#wp-summary');

    let queueFiles = [];
    let results = [];
    let running = false;

    /**
     * 建元素：可以传文本，也可以传子元素。
     * 文本一律作为 textNode 插入（不会被当成 HTML 解析），子元素直接 append。
     */
    const el = (tag, className, ...children) => {
        const node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        children.forEach((child) => {
            if (child === undefined || child === null) {
                return;
            }

            node.append(child instanceof Node ? child : document.createTextNode(String(child)));
        });

        return node;
    };

    const clearResults = () => {
        results.forEach((item) => {
            if (item.url) {
                URL.revokeObjectURL(item.url);
            }
        });

        results = [];
        resultList.replaceChildren();
        resultEmpty?.classList.remove('hidden');
        downloadAllButton.disabled = true;

        if (summary) {
            summary.textContent = '';
        }
    };

    const renderQueue = () => {
        queueList.replaceChildren();
        queueEmpty?.classList.toggle('hidden', queueFiles.length > 0);

        if (queueMeta) {
            const total = queueFiles.reduce((sum, file) => sum + file.size, 0);

            queueMeta.textContent = queueFiles.length > 0 ? queueFiles.length + ' 张 · ' + formatSize(total) : '';
        }

        queueFiles.forEach((file, index) => {
            const row = el('li', 'flex items-center gap-2 rounded-lg bg-white px-2.5 py-1.5 text-xs');
            const remove = el('button', 'shrink-0 rounded px-1.5 text-[11px] text-slate-400 hover:text-rose-600', '移除');

            remove.type = 'button';
            remove.addEventListener('click', () => {
                queueFiles.splice(index, 1);
                renderQueue();
            });

            row.append(
                el('span', 'min-w-0 flex-1 truncate text-slate-600', file.name),
                el('span', 'shrink-0 tabular-nums text-slate-400', formatSize(file.size)),
                remove,
            );
            queueList.append(row);
        });

        runButton.disabled = running || queueFiles.length === 0;
    };

    const addFiles = (list) => {
        const all = Array.from(list || []);
        const incoming = all.filter((file) => file.type.startsWith('image/'));

        if (incoming.length === 0) {
            showFeedback(status, '请选择图片文件（JPG / PNG / WebP / GIF / BMP / AVIF）。');

            return;
        }

        const rejected = all.length - incoming.length;
        let added = 0;

        incoming.forEach((file) => {
            const duplicated = queueFiles.some((item) =>
                item.name === file.name && item.size === file.size && item.lastModified === file.lastModified);

            if (duplicated || queueFiles.length >= MAX_FILES) {
                return;
            }

            queueFiles.push(file);
            added += 1;
        });

        clearResults();
        renderQueue();

        const notes = [];

        if (rejected > 0) {
            notes.push('已忽略 ' + rejected + ' 个非图片文件');
        }

        if (added < incoming.length) {
            notes.push('单次最多 ' + MAX_FILES + ' 张，多余的已忽略');
        }

        if (added === 0) {
            notes.push('这些图片已经在列表里了');
        }

        showFeedback(
            status,
            notes.length > 0 ? notes.join('；') : '已加入 ' + added + ' 张图片，点击「开始转换」。',
            notes.length > 0 && added === 0 ? 'error' : 'ok',
        );
    };

    const buildPayload = (file) => {
        const data = new FormData();

        data.append('image', file);
        data.append('format', 'webp');
        data.append('quality', quality.value);

        if (maxWidth.value.trim() !== '') {
            data.append('max_width', maxWidth.value.trim());
        }

        if (maxHeight.value.trim() !== '') {
            data.append('max_height', maxHeight.value.trim());
        }

        return data;
    };

    const readStats = (response) => {
        try {
            return JSON.parse(response.headers.get('X-Image-Stats') || 'null');
        } catch {
            return null;
        }
    };

    const readError = async (response) => {
        let data = null;

        try {
            data = await response.json();
        } catch {
            data = null;
        }

        const first = data?.errors ? Object.values(data.errors).flat()[0] : null;

        return first || data?.message || '转换失败（HTTP ' + response.status + '）';
    };

    const convertOne = async (file) => {
        const response = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: buildPayload(file),
        });

        if (! response.ok) {
            throw new Error(await readError(response));
        }

        const stats = readStats(response);
        const blob = await response.blob();

        return {
            name: file.name,
            filename: stats?.filename ? decodeURIComponent(stats.filename) : 'image.webp',
            url: URL.createObjectURL(blob),
            bytes: blob.size,
            originalBytes: Number(stats?.original?.bytes || file.size),
            width: Number(stats?.output?.width || 0),
            height: Number(stats?.output?.height || 0),
            saved: Number(stats?.saved_percent || 0),
            error: '',
        };
    };

    const saveBlob = (url, filename) => {
        const link = document.createElement('a');

        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
    };

    const renderResults = () => {
        resultList.replaceChildren();
        resultEmpty?.classList.toggle('hidden', results.length > 0);

        results.forEach((item) => {
            const row = el('div', 'flex items-center gap-2.5 rounded-lg border border-slate-200 bg-white p-2');

            if (item.error) {
                row.append(
                    el('span', 'grid h-11 w-11 shrink-0 place-items-center rounded-lg bg-rose-50 text-xs text-rose-500', '失败'),
                    el('div', 'min-w-0 flex-1',
                        el('p', 'truncate text-xs font-medium text-slate-700', item.name),
                        el('p', 'mt-0.5 text-[11px] leading-relaxed text-rose-600', item.error),
                    ),
                );
                resultList.append(row);

                return;
            }

            const thumb = el('img', 'h-11 w-11 shrink-0 rounded-lg bg-slate-100 object-cover');

            thumb.src = item.url;
            thumb.alt = item.name;
            thumb.loading = 'lazy';

            const badge = item.saved > 0
                ? el('span', 'shrink-0 rounded-full bg-emerald-50 px-1.5 py-0.5 text-[11px] font-medium text-emerald-600', '-' + item.saved + '%')
                : el('span', 'shrink-0 rounded-full bg-amber-50 px-1.5 py-0.5 text-[11px] font-medium text-amber-600', '反而变大');

            const download = el('button', 'shrink-0 rounded-lg border border-slate-200 px-2 py-1 text-[11px] text-slate-500 hover:border-indigo-300 hover:text-indigo-600', '下载');

            download.type = 'button';
            download.addEventListener('click', () => {
                saveBlob(item.url, item.filename);
                toast('已开始下载 ' + item.filename);
            });

            row.append(
                thumb,
                el('div', 'min-w-0 flex-1',
                    el('p', 'truncate text-xs font-medium text-slate-700', item.name),
                    el('p', 'mt-0.5 text-[11px] tabular-nums text-slate-400',
                        formatSize(item.originalBytes) + ' → ' + formatSize(item.bytes)
                        + (item.width > 0 ? ' · ' + item.width + '×' + item.height : '')),
                ),
                badge,
                download,
            );
            resultList.append(row);
        });

        const done = results.filter((item) => ! item.error);

        if (done.length > 0 && summary) {
            const before = done.reduce((sum, item) => sum + item.originalBytes, 0);
            const after = done.reduce((sum, item) => sum + item.bytes, 0);
            const saved = before > 0 ? Math.round((1 - after / before) * 1000) / 10 : 0;

            summary.textContent = done.length + ' 张 · ' + formatSize(before) + ' → ' + formatSize(after)
                + (saved > 0 ? ' · 共省 ' + saved + '%' : '');
        }

        downloadAllButton.disabled = done.length === 0;
    };

    const run = async () => {
        if (running || queueFiles.length === 0) {
            return;
        }

        running = true;
        clearResults();
        renderQueue();
        runButton.textContent = '转换中…';

        const total = queueFiles.length;
        let failed = 0;

        try {
            for (let index = 0; index < total; index += 1) {
                const file = queueFiles[index];

                showFeedback(status, '正在转换第 ' + (index + 1) + ' / ' + total + ' 张：' + file.name, 'ok');

                try {
                    results.push(await convertOne(file));
                } catch (error) {
                    failed += 1;
                    results.push({ name: file.name, error: error.message, url: '', bytes: 0 });
                }

                renderResults();
            }

            const okCount = total - failed;

            if (okCount === 0) {
                showFeedback(status, '全部转换失败，请检查图片后重试。');
            } else if (failed > 0) {
                showFeedback(status, '完成 ' + okCount + ' 张，' + failed + ' 张失败，原因见右侧列表。');
            } else {
                showFeedback(status, '全部 ' + okCount + ' 张转换完成，可逐张下载或点「全部下载」。', 'ok');
            }
        } finally {
            running = false;
            runButton.textContent = '开始转换';
            renderQueue();
        }
    };

    const reset = () => {
        queueFiles = [];
        fileInput.value = '';
        clearResults();
        renderQueue();
        status?.classList.add('hidden');
    };

    runButton.addEventListener('click', run);

    resetButton?.addEventListener('click', () => {
        reset();
        toast('已重置');
    });

    downloadAllButton?.addEventListener('click', () => {
        const done = results.filter((item) => ! item.error);

        if (done.length === 0) {
            toast('还没有可下载的结果', 'error');

            return;
        }

        done.forEach((item, index) => {
            setTimeout(() => saveBlob(item.url, item.filename), index * 150);
        });
        toast('已开始下载 ' + done.length + ' 张图片');
    });

    fileInput.addEventListener('change', (event) => addFiles(event.target.files));

    quality.addEventListener('input', () => {
        qualityLabel.textContent = quality.value;
    });

    ['dragover', 'drop'].forEach((type) => {
        dropZone?.addEventListener(type, (event) => {
            event.preventDefault();

            if (type === 'drop') {
                addFiles(event.dataTransfer?.files);
            }
        });
    });

    document.addEventListener('paste', (event) => {
        // 同页并列多个图片工具：只有转到本分类时才接管粘贴
        if (root.offsetParent === null) {
            return;
        }

        const files = Array.from(event.clipboardData?.files || []);

        if (files.some((file) => file.type.startsWith('image/'))) {
            addFiles(files);
        }
    });

    renderQueue();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}