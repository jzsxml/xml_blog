import Hls from 'hls.js';
import { initToolkit, postJson, showFeedback, toast } from './shared.js';

const RETRY_TIMES = 2;
const SEGMENT_BATCH_WARN = 1500;

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();

    const find = (id) => root.querySelector(`#${id}`);
    const endpoint = root.dataset.endpoint;

    const input = find('m3u8-url');
    const parseButton = find('m3u8-parse');
    const status = find('m3u8-status');
    const empty = find('m3u8-empty');
    const result = find('m3u8-result');
    const sourceBox = find('m3u8-source');
    const badges = find('m3u8-badges');
    const variantBox = find('m3u8-variant-box');
    const variantSelect = find('m3u8-variant');
    const previewCard = find('m3u8-preview-card');
    const previewLabel = find('m3u8-preview-label');
    const previewError = find('m3u8-preview-error');
    const player = find('m3u8-player');
    const nameInput = find('m3u8-name');
    const concurrencySelect = find('m3u8-concurrency');
    const downloadButton = find('m3u8-download');
    const cancelButton = find('m3u8-cancel');
    const progressBar = find('m3u8-progress');
    const progressText = find('m3u8-progress-text');
    const sizeBox = find('m3u8-size');
    const extBox = find('m3u8-ext');

    let parsed = null;
    let master = null;
    let sequence = 0;
    let hls = null;
    let running = false;
    let abortController = null;

    const badge = (text, tone = 'slate') => {
        const tones = {
            slate: 'bg-slate-100 text-slate-600',
            indigo: 'bg-indigo-50 text-indigo-600',
            emerald: 'bg-emerald-50 text-emerald-600',
            amber: 'bg-amber-50 text-amber-700',
            rose: 'bg-rose-50 text-rose-600',
        };
        const element = document.createElement('span');
        element.className = `rounded-full px-2.5 py-1 text-[11px] font-medium ${tones[tone] ?? tones.slate}`;
        element.textContent = text;

        return element;
    };

    const formatBytes = (bytes) => {
        if (!Number.isFinite(bytes) || bytes <= 0) {
            return '0 B';
        }

        const units = ['B', 'KB', 'MB', 'GB'];
        const index = Math.min(units.length - 1, Math.floor(Math.log(bytes) / Math.log(1024)));

        return `${(bytes / 1024 ** index).toFixed(index === 0 ? 0 : 1)} ${units[index]}`;
    };

    const formatDuration = (seconds) => {
        const total = Math.max(0, Math.round(Number(seconds) || 0));
        const hours = Math.floor(total / 3600);
        const minutes = Math.floor((total % 3600) / 60);
        const rest = total % 60;

        return hours > 0
            ? `${hours}:${String(minutes).padStart(2, '0')}:${String(rest).padStart(2, '0')}`
            : `${minutes}:${String(rest).padStart(2, '0')}`;
    };

    const suggestedName = (url) => {
        try {
            const path = new URL(url).pathname.split('/').filter(Boolean).pop() || 'video';

            return decodeURIComponent(path.replace(/\.(m3u8|mpd)$/i, '')) || 'video';
        } catch {
            return 'video';
        }
    };

    const destroyPlayer = () => {
        if (hls) {
            hls.destroy();
            hls = null;
        }

        player.removeAttribute('src');
        player.load?.();
        previewError.classList.add('hidden');
    };

    const resetView = () => {
        destroyPlayer();
        parsed = null;
        master = null;
        variantBox.classList.add('hidden');
        variantSelect.replaceChildren();
        previewCard.classList.add('hidden');
        result.classList.add('hidden');
        empty.classList.remove('hidden');
        progressBar.style.width = '0%';
        progressText.textContent = '';
        sizeBox.textContent = '';
    };

    const renderMaster = (data) => {
        master = data;
        variantSelect.replaceChildren();

        data.variants.forEach((variant, index) => {
            const option = document.createElement('option');
            option.value = variant.url;
            option.textContent = variant.label || `清晰度 ${index + 1}`;
            variantSelect.append(option);
        });

        variantBox.classList.remove('hidden');
        result.classList.remove('hidden');
        empty.classList.add('hidden');
        sourceBox.textContent = data.source;
    };

    const setupPreview = (data) => {
        destroyPlayer();
        previewCard.classList.remove('hidden');
        previewLabel.textContent = data.encrypted ? 'AES-128 加密流（自动取密钥）' : 'HLS 代理流';

        if (Hls.isSupported()) {
            hls = new Hls({ maxBufferLength: 30 });
            hls.on(Hls.Events.ERROR, (event, payload) => {
                if (payload?.fatal) {
                    previewError.classList.remove('hidden');
                }
            });
            hls.loadSource(data.playlist_proxy);
            hls.attachMedia(player);
        } else if (player.canPlayType('application/vnd.apple.mpegurl') !== '') {
            player.src = data.playlist_proxy;
        } else {
            previewLabel.textContent = '当前浏览器不支持 HLS 预览';
            previewError.classList.remove('hidden');
        }
    };

    const renderMedia = (data) => {
        parsed = data;
        result.classList.remove('hidden');
        empty.classList.add('hidden');
        sourceBox.textContent = data.source;

        badges.replaceChildren(
            badge('媒体播放列表', 'indigo'),
            badge(`${data.count} 个分片`, 'slate'),
            badge(`时长 ${formatDuration(data.duration)}`, 'slate'),
            badge(data.extension === 'mp4' ? 'fMP4' : 'MPEG-TS', 'slate'),
        );

        if (data.encrypted) {
            badges.append(badge(`加密 ${data.encryption?.method ?? 'AES-128'}`, 'amber'));
        } else {
            badges.append(badge('未加密', 'emerald'));
        }

        if (data.live) {
            badges.append(badge('直播 / 滚动窗口，只能下载当前片段', 'rose'));
        }

        if (data.count > SEGMENT_BATCH_WARN) {
            badges.append(badge('分片较多，建议降低并发', 'rose'));
        }

        nameInput.value = suggestedName(data.source);
        extBox.textContent = `.${data.extension}`;
        sizeBox.textContent = `${data.count} 片 · ${formatDuration(data.duration)}`;
        progressBar.style.width = '0%';
        progressText.textContent = '';

        setupPreview(data);
        variantBox.classList.toggle('hidden', master === null);
    };

    const fetchParse = async (url) => postJson(endpoint, { url });

    const parse = async (rawUrl) => {
        const url = String(rawUrl ?? '').trim();

        if (url === '') {
            showFeedback(status, '请先粘贴 m3u8 链接。');
            input.focus();

            return;
        }

        const current = ++sequence;

        parseButton.disabled = true;
        parseButton.textContent = '解析中…';
        showFeedback(status, '正在获取播放列表…', 'ok');
        resetView();

        try {
            let data = await fetchParse(url);

            if (current !== sequence) {
                return;
            }

            if (data.type === 'master') {
                renderMaster(data);
                const first = data.variants?.[0]?.url ?? '';

                if (first === '') {
                    throw new Error('master 播放列表里没有可用的清晰度。');
                }

                showFeedback(status, `发现 ${data.variants.length} 个清晰度，正在加载默认清晰度…`, 'ok');
                data = await fetchParse(first);

                if (current !== sequence) {
                    return;
                }
            }

            if (data.type !== 'media') {
                throw new Error('解析结果不是媒体播放列表。');
            }

            renderMedia(data);
            showFeedback(
                status,
                `解析成功 · ${data.count} 个分片 · ${formatDuration(data.duration)}`
                    + `${data.encrypted ? ' · ' + (data.encryption?.method ?? 'AES-128') + ' 加密' : ''}`,
                'ok',
            );
        } catch (error) {
            if (current !== sequence) {
                return;
            }

            resetView();
            showFeedback(status, error.message || '解析失败，请稍后重试。');
        } finally {
            if (current === sequence) {
                parseButton.disabled = false;
                parseButton.textContent = '解析';
            }
        }
    };

    const loadVariant = async (url) => {
        if (!url) {
            return;
        }

        const current = ++sequence;

        destroyPlayer();
        previewCard.classList.add('hidden');
        showFeedback(status, '正在加载所选清晰度…', 'ok');

        try {
            const data = await fetchParse(url);

            if (current !== sequence) {
                return;
            }

            if (data.type !== 'media') {
                throw new Error('该清晰度不是媒体播放列表。');
            }

            // 保留 master 与清晰度下拉，只替换媒体数据
            renderMedia(data);
            showFeedback(status, `已切换 · ${data.count} 个分片 · ${formatDuration(data.duration)}`, 'ok');
        } catch (error) {
            if (current === sequence) {
                showFeedback(status, error.message || '清晰度加载失败。');
            }
        }
    };

    const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    const fetchBuffer = async (url, signal, attempt = 0) => {
        try {
            const response = await fetch(url, { signal, headers: { Accept: '*/*' } });

            if (! response.ok) {
                throw new Error(`分片请求失败（HTTP ${response.status}）`);
            }

            return await response.arrayBuffer();
        } catch (error) {
            if (error.name === 'AbortError' || attempt >= RETRY_TIMES) {
                throw error;
            }

            await sleep(400 * (attempt + 1));

            return fetchBuffer(url, signal, attempt + 1);
        }
    };

    const hexToBytes = (hex) => {
        const clean = hex.replace(/^0x/i, '');
        const bytes = new Uint8Array(clean.length / 2);

        for (let i = 0; i < bytes.length; i++) {
            bytes[i] = parseInt(clean.slice(i * 2, i * 2 + 2), 16);
        }

        return bytes;
    };

    const ivFor = (encryption, segment) => {
        const explicit = String(encryption?.iv ?? '').replace(/^0x/i, '');

        if (explicit.length === 32) {
            return hexToBytes(explicit);
        }

        // 未显式给出 IV 时按规范使用媒体序列号（16 字节大端）
        const iv = new Uint8Array(16);
        let value = Number(segment.sequence) || 0;

        for (let i = 15; i >= 12; i--) {
            iv[i] = value & 0xff;
            value = Math.floor(value / 256);
        }

        return iv;
    };

    const loadKey = async (url, signal) => {
        if (! window.crypto?.subtle) {
            throw new Error('当前页面不是 HTTPS 环境，浏览器禁止解密 AES-128 流。');
        }

        const response = await fetch(url, { signal, headers: { Accept: '*/*' } });

        if (! response.ok) {
            throw new Error(`获取解密密钥失败（HTTP ${response.status}）`);
        }

        const raw = await response.arrayBuffer();

        return window.crypto.subtle.importKey('raw', raw, { name: 'AES-CBC' }, false, ['decrypt']);
    };

    const decryptSegment = async (buffer, key, iv) => {
        try {
            return await window.crypto.subtle.decrypt({ name: 'AES-CBC', iv }, key, buffer);
        } catch {
            throw new Error('AES-128 解密失败（密钥或 IV 不匹配），该流可能使用了非标准加密。');
        }
    };

    const updateProgress = (done, total, bytes) => {
        const percent = total > 0 ? Math.round((done / total) * 100) : 0;
        progressBar.style.width = `${percent}%`;
        progressText.textContent = `${done}/${total} 片 · ${formatBytes(bytes)} · ${percent}%`;
    };

    const saveBlob = (blob, filename) => {
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');

        link.href = url;
        link.download = filename;
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 60000);
    };

    const download = async () => {
        if (running || ! parsed) {
            return;
        }

        // 先固定住本次任务的数据：中途点「重置」也不会把正在跑的任务打断
        const job = parsed;
        const encryption = job.encryption;

        if (job.encrypted && encryption && encryption.method !== 'AES-128') {
            toast(`暂不支持 ${encryption.method} 加密的流`, 'error');

            return;
        }

        const segments = job.segments ?? [];

        if (segments.length === 0) {
            toast('没有可下载的分片', 'error');

            return;
        }

        running = true;
        abortController = new AbortController();
        downloadButton.disabled = true;
        cancelButton.classList.remove('hidden');
        progressBar.style.width = '0%';
        progressText.textContent = '准备中…';

        try {
            const signal = abortController.signal;
            const key = job.encrypted && encryption?.key_proxy
                ? await loadKey(encryption.key_proxy, signal)
                : null;
            const chunks = new Array(segments.length);
            const queue = segments.map((segment, index) => index);
            let done = 0;
            let bytes = 0;

            const worker = async () => {
                while (queue.length > 0) {
                    if (signal.aborted) {
                        throw new DOMException('aborted', 'AbortError');
                    }

                    const index = queue.shift();
                    const segment = segments[index];
                    let buffer = await fetchBuffer(segment.proxy, signal);

                    if (key) {
                        buffer = await decryptSegment(buffer, key, ivFor(encryption, segment));
                    }

                    chunks[index] = buffer;
                    done += 1;
                    bytes += buffer.byteLength;
                    updateProgress(done, segments.length, bytes);
                }
            };

            const concurrency = Math.max(1, Math.min(8, Number(concurrencySelect.value) || 4));
            await Promise.all(Array.from({ length: concurrency }, worker));

            if (signal.aborted) {
                throw new DOMException('aborted', 'AbortError');
            }

            const parts = [];

            if (job.map?.proxy) {
                parts.push(await fetchBuffer(job.map.proxy, signal));
            }

            chunks.forEach((chunk) => parts.push(chunk));

            const type = job.extension === 'mp4' ? 'video/mp4' : 'video/mp2t';
            const blob = new Blob(parts, { type });
            const filename = `${(nameInput.value || 'video').replace(/[\\/:*?"<>|]+/g, '-')}.${job.extension}`;

            saveBlob(blob, filename);
            showFeedback(status, `已合并 ${segments.length} 个分片（${formatBytes(blob.size)}），文件已开始下载。`, 'ok');
        } catch (error) {
            if (error.name === 'AbortError') {
                toast('已取消下载');
                progressText.textContent = '已取消';
            } else {
                toast(error.message || '下载失败，请稍后重试', 'error');
                progressText.textContent = '下载失败';
            }
        } finally {
            running = false;
            abortController = null;
            downloadButton.disabled = false;
            cancelButton.classList.add('hidden');
        }
    };

    parseButton.addEventListener('click', () => parse(input.value));

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            parse(input.value);
        }
    });

    variantSelect.addEventListener('change', () => loadVariant(variantSelect.value));

    downloadButton.addEventListener('click', download);

    cancelButton.addEventListener('click', () => {
        abortController?.abort();
    });

    find('m3u8-reset').addEventListener('click', () => {
        sequence += 1;
        input.value = '';
        status.classList.add('hidden');
        resetView();
        input.focus();
    });

    resetView();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
