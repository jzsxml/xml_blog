import { initTabs, initToolkit, showFeedback, toast } from './shared.js';

/**
 * 视频处理：转码 / 截图 / 合并 / 水印 / 提取音频。
 *
 * 五种能力共用一个接口（action 区分），响应直接是处理后的文件（批量截图为 ZIP），
 * 时长、分辨率等信息放在 X-Video-Stats 响应头。选择文件后会自动读取视频信息。
 */
const ACTIONS = {
    transcode: '转码',
    screenshot: '截图',
    merge: '合并',
    watermark: '水印',
    audio: '提取音频',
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
    const el = (id) => root.querySelector(`#${id}`);
    const files = (input) => Array.from(input?.files ?? []);
    const panelOf = (element) => element.closest('[data-panel]') ?? root;
    const feedbackOf = (element) => panelOf(element).querySelector('[data-video-feedback]');

    const resultBox = root.querySelector('[data-video-result]');
    const resultEmpty = root.querySelector('[data-video-empty]');
    const summary = root.querySelector('[data-video-summary]');
    const stateLabel = root.querySelector('[data-video-state]');
    const downloadButton = root.querySelector('[data-video-download]');

    const infoBox = root.querySelector('[data-video-info]');
    const infoEmpty = root.querySelector('[data-video-info-empty]');
    const infoState = root.querySelector('[data-video-info-state]');

    let resultUrl = '';
    let resultName = '';
    let downloaded = '';
    let infoToken = 0;

    /* ------------------------------- 参数收集 ------------------------------- */

    const payload = (action) => {
        const data = new FormData();

        data.append('action', action);

        if (action === 'transcode') {
            data.append('file', el('vt-file').files[0]);
            data.append('format', el('vt-format').value);
            data.append('resolution', el('vt-resolution').value);
            data.append('quality', el('vt-quality').value);
            data.append('start', el('vt-start').value || '0');
            data.append('duration', el('vt-duration').value || '0');
            data.append('filename', el('vt-name').value.trim());
        }

        if (action === 'screenshot') {
            data.append('file', el('vs-file').files[0]);
            data.append('mode', el('vs-mode').value);
            data.append('time', el('vs-time').value || '0');
            data.append('interval', el('vs-interval').value || '5');
            data.append('width', el('vs-width').value || '0');
            data.append('image_format', el('vs-image-format').value);
            data.append('filename', el('vs-name').value.trim());
        }

        if (action === 'merge') {
            files(el('vm-files')).forEach((file) => data.append('files[]', file));
            data.append('mode', el('vm-mode').value);
            data.append('filename', el('vm-name').value.trim());
        }

        if (action === 'watermark') {
            data.append('file', el('vw-file').files[0]);
            data.append('type', el('vw-type').value);
            data.append('position', el('vw-position').value);
            data.append('margin', el('vw-margin').value || '20');
            data.append('opacity', el('vw-opacity').value);
            data.append('quality', el('vw-quality').value);
            data.append('filename', el('vw-name').value.trim());

            if (el('vw-type').value === 'text') {
                data.append('text', el('vw-text').value.trim());
                data.append('size', el('vw-size').value || '0');
                data.append('color', el('vw-color').value);
            } else {
                const watermark = el('vw-image').files[0];

                if (watermark) {
                    data.append('image', watermark);
                }

                data.append('scale', el('vw-scale').value || '20');
            }
        }

        if (action === 'audio') {
            data.append('file', el('va-file').files[0]);
            data.append('format', el('va-format').value);
            data.append('bitrate', el('va-bitrate').value || '192');
            data.append('start', el('va-start').value || '0');
            data.append('duration', el('va-duration').value || '0');
            data.append('filename', el('va-name').value.trim());
        }

        return data;
    };

    const validate = (action) => {
        if (action === 'merge') {
            return files(el('vm-files')).length < 2 ? '请至少选择 2 个视频文件。' : '';
        }

        const input = {
            transcode: el('vt-file'),
            screenshot: el('vs-file'),
            watermark: el('vw-file'),
            audio: el('va-file'),
        }[action];

        if (! input?.files[0]) {
            return '请先选择需要处理的视频文件。';
        }

        if (action === 'watermark' && el('vw-type').value === 'text' && el('vw-text').value.trim() === '') {
            return '请填写水印文字。';
        }

        if (action === 'watermark' && el('vw-type').value === 'image' && ! el('vw-image').files[0]) {
            return '请上传水印图片。';
        }

        return '';
    };

    /* ------------------------------- 视频信息 ------------------------------- */

    const renderInfo = (meta, filename) => {
        infoBox?.classList.remove('hidden');
        infoEmpty?.classList.add('hidden');

        const set = (key, value) => {
            const node = root.querySelector(`[data-info="${key}"]`);

            if (node) {
                node.textContent = value || '—';
            }
        };

        set('name', filename);
        set('duration', meta.duration_text);
        set('resolution', meta.resolution);
        set('fps', meta.fps ? `${meta.fps} fps` : '');
        set('video', meta.video_codec);
        set('audio', meta.has_audio ? meta.audio_codec : '无音轨');
        set('size', humanSize(meta.bytes || 0));

        if (infoState) {
            infoState.textContent = '已读取';
        }
    };

    /**
     * 选择文件后自动向服务端读取视频信息（同一个文件只读一次）。
     */
    const loadInfo = async (file) => {
        if (! file) {
            return;
        }

        const token = ++infoToken;

        if (infoState) {
            infoState.textContent = '读取中…';
        }

        const data = new FormData();

        data.append('action', 'info');
        data.append('file', file);

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: data,
            });

            const body = await response.json();

            if (token !== infoToken) {
                return;
            }

            if (! response.ok) {
                const first = body?.errors ? Object.values(body.errors).flat()[0] : null;

                throw new Error(first || body?.message || '读取失败');
            }

            renderInfo(body.meta ?? {}, body.filename ?? file.name);
        } catch (error) {
            if (token !== infoToken) {
                return;
            }

            infoBox?.classList.add('hidden');
            infoEmpty?.classList.remove('hidden');

            if (infoState) {
                infoState.textContent = error.message;
            }
        }
    };

    /* ------------------------------- 结果处理 ------------------------------- */

    const readStats = (response) => {
        try {
            return JSON.parse(response.headers.get('X-Video-Stats') ?? 'null');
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
        resultName = stats?.filename ? decodeURIComponent(stats.filename) : 'output';

        const parts = [];

        if (stats?.duration_text) {
            parts.push(`时长 ${stats.duration_text}`);
        }

        if (stats?.resolution) {
            parts.push(stats.resolution);
        }

        if (stats?.shots) {
            parts.push(`${stats.shots} 张截图`);
        }

        if (stats?.sources) {
            parts.push(`合并 ${stats.sources} 个视频`);
        }

        if (stats?.video_codec) {
            parts.push(stats.video_codec);
        }

        if (stats?.format_label) {
            parts.push(stats.format_label);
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
        showFeedback(feedback, '正在调用 ffmpeg 处理，视频越长相隔越久，请勿关闭页面…', 'ok');

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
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

    root.querySelectorAll('[data-video-run]').forEach((button) => {
        button.addEventListener('click', () => run(button.dataset.videoRun, button));
    });

    downloadButton?.addEventListener('click', () => {
        if (! resultUrl) {
            toast('还没有可下载的结果', 'error');

            return;
        }

        const link = document.createElement('a');

        link.href = resultUrl;
        link.download = resultName || 'output';
        document.body.appendChild(link);
        link.click();
        link.remove();
    });

    root.querySelectorAll('[data-video-reset]').forEach((button) => {
        button.addEventListener('click', () => {
            const panel = panelOf(button);

            panel.querySelectorAll('input[type="file"]').forEach((input) => {
                input.value = '';
            });

            panel.querySelectorAll('[data-video-feedback]').forEach((element) => element.classList.add('hidden'));
            toast('已清空选择');
        });
    });

    // 选择文件后自动读取信息
    root.querySelectorAll('[data-video-file]').forEach((input) => {
        input.addEventListener('change', () => loadInfo(input.files?.[0]));
    });

    // 截图方式切换
    const shotMode = el('vs-mode');

    const syncShotFields = () => {
        root.querySelectorAll('[data-shot-field]').forEach((element) => {
            element.classList.toggle('hidden', element.dataset.shotField !== shotMode.value);
        });
    };

    shotMode?.addEventListener('change', syncShotFields);
    syncShotFields();

    // 水印类型切换
    const wmType = el('vw-type');

    const syncWmPanels = () => {
        root.querySelectorAll('[data-wm-panel]').forEach((element) => {
            element.classList.toggle('hidden', element.dataset.wmPanel !== wmType.value);
        });
    };

    wmType?.addEventListener('change', syncWmPanels);
    syncWmPanels();

    const opacity = el('vw-opacity');
    const opacityLabel = el('vw-opacity-label');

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
