import { initTabs, initToolkit, showFeedback, toast } from './shared.js';

/**
 * 视频处理：转码 / 截图 / 合并 / 水印 / 提取音频。
 *
 * 五种能力共用一个接口（action 区分），响应直接是处理后的文件（批量截图为 ZIP），
 * 时长、分辨率等信息放在 X-Video-Stats 响应头。
 *
 * 文件不直接随处理请求上传：选择文件后先走分片上传（2 MB 一片），上传完成后
 * 拿到 upload_token，处理请求只带这个 token。这样单次请求体很小，不会撞上
 * php.ini 的 upload_max_filesize / post_max_size，也就能支持 100 MB 的视频。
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
    // 与合并进来的 NCM 区块同页，用属性值区分，避免各自取错根节点
    const root = document.querySelector('[data-tool="video"]');

    if (! root || ! root.dataset.endpoint) {
        return;
    }

    initToolkit();
    initTabs();

    // 顶部分类切到 NCM 转 MP3 时，视频区（含说明）整体收起
    document.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-tab]');

        if (! tab) {
            return;
        }

        const isNcm = tab.dataset.tab === 'ncm';

        root.querySelectorAll('[data-video-area]').forEach((area) => {
            area.classList.toggle('hidden', isNcm);
        });
    });

    const endpoint = root.dataset.endpoint;
    const uploadEndpoint = `${endpoint}/upload`;
    // 与 config/video_tools.php 的 max_kb 保持一致
    const MAX_BYTES = 100 * 1024 * 1024;
    const CHUNK_BYTES = 2 * 1024 * 1024;

    /**
     * 每个文件输入框的上传状态：{ tokens: string[], uploading: boolean }
     * 用 WeakMap 存，换文件、清空时不会残留。
     */
    const uploadState = new WeakMap();
    const tokensOf = (input) => uploadState.get(input)?.tokens ?? [];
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

        // 主视频文件已经分片上传过，这里只提交上传号
        if (action === 'transcode') {
            data.append('upload_token', tokensOf(el('vt-file'))[0] ?? '');
            data.append('format', el('vt-format').value);
            data.append('resolution', el('vt-resolution').value);
            data.append('quality', el('vt-quality').value);
            data.append('start', el('vt-start').value || '0');
            data.append('duration', el('vt-duration').value || '0');
            data.append('filename', el('vt-name').value.trim());
        }

        if (action === 'screenshot') {
            data.append('upload_token', tokensOf(el('vs-file'))[0] ?? '');
            data.append('mode', el('vs-mode').value);
            data.append('time', el('vs-time').value || '0');
            data.append('interval', el('vs-interval').value || '5');
            data.append('width', el('vs-width').value || '0');
            data.append('image_format', el('vs-image-format').value);
            data.append('filename', el('vs-name').value.trim());
        }

        if (action === 'merge') {
            tokensOf(el('vm-files')).forEach((token) => data.append('upload_tokens[]', token));
            data.append('mode', el('vm-mode').value);
            data.append('filename', el('vm-name').value.trim());
        }

        if (action === 'watermark') {
            data.append('upload_token', tokensOf(el('vw-file'))[0] ?? '');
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
                // 水印图片体积很小，仍然随请求直传
                const watermark = el('vw-image').files[0];

                if (watermark) {
                    data.append('image', watermark);
                }

                data.append('scale', el('vw-scale').value || '20');
            }
        }

        if (action === 'audio') {
            data.append('upload_token', tokensOf(el('va-file'))[0] ?? '');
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
            const input = el('vm-files');
            const count = Array.from(input?.files ?? []).length;

            if (count < 2) {
                return '请至少选择 2 个视频文件。';
            }

            if (tokensOf(input).length < count) {
                return '文件还在上传，请等上传全部完成后再试。';
            }

            return '';
        }

        const input = {
            transcode: el('vt-file'),
            screenshot: el('vs-file'),
            watermark: el('vw-file'),
            audio: el('va-file'),
        }[action];

        if (! input?.files?.[0]) {
            return '请先选择需要处理的视频文件。';
        }

        if (uploadState.get(input)?.uploading === true) {
            return '文件正在上传，请等上传完成后再试。';
        }

        if (! tokensOf(input)[0]) {
            return '文件还没有上传成功，请重新选择。';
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
    const loadInfo = async (uploadToken) => {
        if (! uploadToken) {
            return;
        }

        const token = ++infoToken;

        if (infoState) {
            infoState.textContent = '读取中…';
        }

        const data = new FormData();

        data.append('action', 'info');
        data.append('upload_token', uploadToken);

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

            renderInfo(body.meta ?? {}, body.filename ?? '');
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

    /* ------------------------------ 分片上传 ------------------------------ */

    /** 向分片上传接口发一个 JSON 请求（start / finish / abort） */
    const uploadRequest = async (payload) => {
        const response = await fetch(uploadEndpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        });

        if (! response.ok) {
            throw new Error(await readError(response));
        }

        return response.json();
    };

    /** 把一个文件按片传完，返回上传号 */
    const uploadFile = async (file, onProgress) => {
        const total = Math.max(1, Math.ceil(file.size / CHUNK_BYTES));
        const started = await uploadRequest({ action: 'start', filename: file.name, size: file.size });
        const id = started.id;

        for (let index = 0; index < total; index += 1) {
            const data = new FormData();

            data.append('action', 'chunk');
            data.append('upload_id', id);
            data.append('index', String(index));
            data.append('chunk', file.slice(index * CHUNK_BYTES, (index + 1) * CHUNK_BYTES));

            const response = await fetch(uploadEndpoint, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: data,
            });

            if (! response.ok) {
                throw new Error(await readError(response));
            }

            onProgress?.((index + 1) / total);
        }

        const finished = await uploadRequest({ action: 'finish', upload_id: id, chunks: total });

        return { id, token: finished.token };
    };

    /** 放弃某个输入框已上传的内容 */
    const releaseUpload = async (input) => {
        const state = uploadState.get(input);

        uploadState.delete(input);

        if (! state || state.ids.length === 0) {
            return;
        }

        await Promise.all(state.ids.map((id) => uploadRequest({ action: 'abort', upload_id: id }).catch(() => null)));
    };

    /**
     * 选好文件后立刻开始分片上传；上传完成后单个文件顺带读一次视频信息。
     * 处理按钮提交时只需要带上传号，不再携带文件本体。
     */
    const prepareUpload = async (input) => {
        const picked = Array.from(input?.files ?? []);
        const feedback = feedbackOf(input);

        await releaseUpload(input);

        if (picked.length === 0) {
            return;
        }

        const state = { ids: [], tokens: [], uploading: true };
        uploadState.set(input, state);

        for (let index = 0; index < picked.length; index += 1) {
            const file = picked[index];
            const prefix = picked.length > 1 ? `第 ${index + 1}/${picked.length} 个：` : '';

            if (file.size > MAX_BYTES) {
                state.uploading = false;
                showFeedback(feedback, `${prefix}文件 ${humanSize(file.size)} 超过 ${Math.round(MAX_BYTES / 1024 / 1024)} MB 上限。`);

                return;
            }

            try {
                const uploaded = await uploadFile(file, (ratio) => {
                    showFeedback(feedback, `${prefix}正在上传 ${Math.round(ratio * 100)}%…`, 'ok');
                });

                state.ids.push(uploaded.id);
                state.tokens.push(uploaded.token);
            } catch (error) {
                state.uploading = false;
                showFeedback(feedback, `${prefix}${error.message}`);

                return;
            }
        }

        state.uploading = false;

        if (picked.length === 1) {
            await loadInfo(state.tokens[0]);
        }

        showFeedback(feedback, `上传完成（${picked.length} 个文件 · ${humanSize(picked.reduce((sum, file) => sum + file.size, 0))}），可以开始处理了。`, 'ok');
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
                // 清空的同时放弃服务端已上传的分片
                releaseUpload(input);
            });

            panel.querySelectorAll('[data-video-feedback]').forEach((element) => element.classList.add('hidden'));
            toast('已清空选择');
        });
    });

    // 选择文件后自动分片上传（上传完成会顺带读取视频信息）
    root.querySelectorAll('[data-video-file]').forEach((input) => {
        input.addEventListener('change', () => prepareUpload(input));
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
