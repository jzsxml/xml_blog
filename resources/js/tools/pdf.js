import { initTabs, initToolkit, showFeedback, toast } from './shared.js';

/**
 * PDF 工具：合并 / 拆分 / 水印 / 加密 / 转 PDF。
 *
 * 所有功能共用一个接口（action 区分），响应直接是处理后的文件（多文件时为 ZIP），
 * 页数、体积等统计放在 X-Pdf-Stats 响应头。拿到 blob 后自动下载一次，并保留「下载文件」按钮。
 */
const ACTIONS = {
    merge: '合并',
    split: '拆分',
    watermark: '水印',
    encrypt: '加密',
    convert: '转 PDF',
};

function humanSize(bytes) {
    if (bytes >= 1048576) {
        return `${(bytes / 1048576).toFixed(2)} MB`;
    }

    if (bytes >= 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${bytes} B`;
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root || ! root.dataset.endpoint) {
        return;
    }

    initToolkit();
    initTabs();

    const endpoint = root.dataset.endpoint;

    const resultBox = root.querySelector('[data-pdf-result]');
    const resultEmpty = root.querySelector('[data-pdf-empty]');
    const summary = root.querySelector('[data-pdf-summary]');
    const stateLabel = root.querySelector('[data-pdf-state]');
    const downloadButton = root.querySelector('[data-pdf-download]');

    const el = (id) => root.querySelector(`#${id}`);
    const panelOf = (element) => element.closest('[data-panel]') ?? root;
    const feedbackOf = (element) => panelOf(element).querySelector('[data-pdf-feedback]');
    const files = (input) => Array.from(input?.files ?? []);

    let resultUrl = '';
    let resultName = '';
    let downloaded = '';

    /* ------------------------------- 参数收集 ------------------------------- */

    const payload = (action) => {
        const data = new FormData();

        data.append('action', action);

        if (action === 'merge') {
            files(el('pdf-merge-files')).forEach((file) => data.append('files[]', file));
            data.append('filename', el('pdf-merge-name').value.trim());
        }

        if (action === 'split') {
            data.append('file', el('pdf-split-file').files[0]);
            data.append('mode', el('pdf-split-mode').value);
            data.append('chunk_size', el('pdf-split-size').value);
            data.append('pages', el('pdf-split-pages').value.trim());
        }

        if (action === 'watermark') {
            data.append('file', el('pdf-wm-file').files[0]);
            data.append('type', el('pdf-wm-type').value);
            data.append('position', el('pdf-wm-position').value);
            data.append('pages', el('pdf-wm-pages').value.trim());
            data.append('margin', el('pdf-wm-margin').value);
            data.append('opacity', el('pdf-wm-opacity').value);
            data.append('skip_first', el('pdf-wm-skip-first').checked ? '1' : '0');

            if (el('pdf-wm-type').value === 'image') {
                const watermark = el('pdf-wm-image').files[0];

                if (watermark) {
                    data.append('image', watermark);
                }

                data.append('scale', el('pdf-wm-scale').value);
            } else {
                data.append('text', el('pdf-wm-text').value.trim());
                data.append('size', el('pdf-wm-size').value);
                data.append('color', el('pdf-wm-color').value);
                data.append('angle', el('pdf-wm-angle').value);
                data.append('tile', el('pdf-wm-tile').checked ? '1' : '0');
            }
        }

        if (action === 'encrypt') {
            data.append('file', el('pdf-enc-file').files[0]);
            data.append('user_password', el('pdf-enc-user').value);
            data.append('owner_password', el('pdf-enc-owner').value);
            data.append('mode', el('pdf-enc-mode').value);
            data.append('allow_print', el('pdf-enc-print').checked ? '1' : '0');
            data.append('allow_copy', el('pdf-enc-copy').checked ? '1' : '0');
            data.append('allow_modify', el('pdf-enc-modify').checked ? '1' : '0');
            data.append('allow_forms', el('pdf-enc-forms').checked ? '1' : '0');
        }

        if (action === 'convert') {
            files(el('pdf-conv-files')).forEach((file) => data.append('files[]', file));
            data.append('page_size', el('pdf-conv-page-size').value);
            data.append('orientation', el('pdf-conv-orientation').value);
            data.append('margin', el('pdf-conv-margin').value);
            data.append('font_size', el('pdf-conv-font-size').value);
            data.append('filename', el('pdf-conv-name').value.trim());
        }

        return data;
    };

    /**
     * 提交前的本地校验，报错直接显示在对应面板里。
     */
    const validate = (action) => {
        if (action === 'merge' && files(el('pdf-merge-files')).length < 2) {
            return '请至少选择 2 个 PDF 文件。';
        }

        if (action === 'convert' && files(el('pdf-conv-files')).length === 0) {
            return '请至少选择 1 个图片或文本文件。';
        }

        if (action === 'split' && ! el('pdf-split-file').files[0]) {
            return '请先选择需要拆分的 PDF 文件。';
        }

        if (action === 'split' && el('pdf-split-mode').value === 'range' && el('pdf-split-pages').value.trim() === '') {
            return '请填写需要提取的页码范围，例如 1-3,5。';
        }

        if (action === 'watermark') {
            if (! el('pdf-wm-file').files[0]) {
                return '请先选择需要加水印的 PDF 文件。';
            }

            if (el('pdf-wm-type').value === 'text' && el('pdf-wm-text').value.trim() === '') {
                return '请填写水印文字。';
            }

            if (el('pdf-wm-type').value === 'image' && ! el('pdf-wm-image').files[0]) {
                return '请上传水印图片。';
            }
        }

        if (action === 'encrypt') {
            if (! el('pdf-enc-file').files[0]) {
                return '请先选择需要加密的 PDF 文件。';
            }

            if (el('pdf-enc-user').value.length < 4) {
                return '打开密码至少 4 位。';
            }
        }

        return '';
    };

    /* ------------------------------- 结果处理 ------------------------------- */

    const readStats = (response) => {
        try {
            return JSON.parse(response.headers.get('X-Pdf-Stats') ?? 'null');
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

        return first || data?.message || `处理失败（HTTP ${response.status}）`;
    };

    const saveBlob = (blob, name) => {
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);

        link.href = url;
        link.download = name;
        document.body.appendChild(link);
        link.click();
        link.remove();

        setTimeout(() => URL.revokeObjectURL(url), 3000);
    };

    const showResult = (blob, stats) => {
        if (resultUrl) {
            URL.revokeObjectURL(resultUrl);
        }

        resultUrl = URL.createObjectURL(blob);
        resultName = stats?.filename ? decodeURIComponent(stats.filename) : 'output.pdf';

        const parts = [];

        if (stats?.pages) {
            parts.push(`${stats.pages} 页`);
        }

        if (stats?.files) {
            parts.push(`${stats.files} 个文件`);
        }

        if (stats?.sources) {
            parts.push(`合并 ${stats.sources} 个来源`);
        }

        if (stats?.stamped) {
            parts.push(`已加水印 ${stats.stamped} 页`);
        }

        parts.push(humanSize(blob.size));

        resultBox?.classList.remove('hidden');
        resultBox?.classList.add('flex');
        resultEmpty?.classList.add('hidden');

        if (stateLabel) {
            stateLabel.textContent = `${ACTIONS[stats?.action] ?? '处理'}完成`;
        }

        if (summary) {
            summary.textContent = `${resultName} · ${parts.join(' · ')}`;
        }

        // 同一个文件只自动下载一次，避免重复触发浏览器下载
        if (downloaded !== resultName) {
            downloaded = resultName;
            saveBlob(blob, resultName);
        }
    };

    /* --------------------------------- 执行 --------------------------------- */

    const run = async (action, button) => {
        const feedback = feedbackOf(button);
        const error = validate(action);

        if (error !== '') {
            showFeedback(feedback, error);

            return;
        }

        const label = button.textContent;

        button.disabled = true;
        button.textContent = '处理中…';
        showFeedback(feedback, '正在处理，文件较大时可能需要几十秒…', 'ok');

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: payload(action),
            });

            if (! response.ok) {
                throw new Error(await readError(response));
            }

            const stats = readStats(response);
            const blob = await response.blob();

            showResult(blob, stats);
            showFeedback(feedback, `${ACTIONS[action]}完成，已开始下载「${resultName}」。`, 'ok');
            toast('处理完成');
        } catch (exception) {
            showFeedback(feedback, exception.message);
        } finally {
            button.disabled = false;
            button.textContent = label;
        }
    };

    root.querySelectorAll('[data-pdf-run]').forEach((button) => {
        button.addEventListener('click', () => run(button.dataset.pdfRun, button));
    });

    downloadButton?.addEventListener('click', () => {
        if (! resultUrl) {
            toast('还没有可下载的结果', 'error');

            return;
        }

        const link = document.createElement('a');

        link.href = resultUrl;
        link.download = resultName || 'output.pdf';
        document.body.appendChild(link);
        link.click();
        link.remove();
    });

    // 清空当前面板的文件与提示
    root.querySelectorAll('[data-pdf-reset]').forEach((button) => {
        button.addEventListener('click', () => {
            const panel = panelOf(button);

            panel.querySelectorAll('input[type="file"]').forEach((input) => {
                input.value = '';
            });

            panel.querySelectorAll('[data-pdf-feedback]').forEach((element) => element.classList.add('hidden'));
            toast('已清空选择');
        });
    });

    // 拆分方式切换：显示「每 N 页」或「页码范围」
    const splitMode = el('pdf-split-mode');

    const syncSplitFields = () => {
        root.querySelectorAll('[data-split-field]').forEach((element) => {
            element.classList.toggle('hidden', element.dataset.splitField !== splitMode.value);
        });
    };

    splitMode?.addEventListener('change', syncSplitFields);
    syncSplitFields();

    // 水印类型切换
    const wmType = el('pdf-wm-type');

    const syncWmPanels = () => {
        root.querySelectorAll('[data-wm-panel]').forEach((element) => {
            element.classList.toggle('hidden', element.dataset.wmPanel !== wmType.value);
        });
    };

    wmType?.addEventListener('change', syncWmPanels);
    syncWmPanels();

    const opacity = el('pdf-wm-opacity');
    const opacityLabel = el('pdf-wm-opacity-label');

    opacity?.addEventListener('input', () => {
        opacityLabel.textContent = opacity.value;
    });
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
