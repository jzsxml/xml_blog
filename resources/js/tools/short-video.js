import { createParseGuard } from './parse-guard.js';
import { copyText, initSamples, initToolkit, pollAsyncTask, postJson, showFeedback, toast } from './shared.js';

const SAMPLES = {
    抖音: 'https://v.douyin.com/xxxxxxx/',
    小红书: 'https://www.xiaohongshu.com/discovery/item/xxxxxxxxxxxxxxxx?xsec_token=xxxxxxxx',
};

const HISTORY_LIMIT = 6;
const RECORD_TOOL = 'short-video';
const URL_DISPLAY_LIMIT = 120;
const HISTORY_LABEL_LIMIT = 56;

function shortUrl(url) {
    return url.length > URL_DISPLAY_LIMIT ? `${url.slice(0, URL_DISPLAY_LIMIT)}…` : url;
}

function historyLabel(item) {
    const raw = (item.summary || item.title || item.input || '').trim();

    if (raw === '') {
        return '未命名记录';
    }

    return raw.length > HISTORY_LABEL_LIMIT ? `${raw.slice(0, HISTORY_LABEL_LIMIT)}…` : raw;
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initSamples(SAMPLES);

    const find = (id) => root.querySelector(`#${id}`);
    const endpoint = root.dataset.endpoint;
    const imagesEndpoint = root.dataset.imagesEndpoint;
    const recordsEndpoint = root.dataset.recordsEndpoint;

    let historyItems = [];

    const input = find('sv-url');
    const platform = find('sv-platform');
    const status = find('sv-status');
    const empty = find('sv-empty');
    const wechatPanel = find('sv-wechat-channels');
    const result = find('sv-result');
    const player = find('sv-player');
    const runButton = find('sv-run');

    const guard = createParseGuard(root, {
        captchaEndpoint: root.dataset.captchaEndpoint,
        runLabel: '解析去水印',
    });

    let payload = null;
    let sequence = 0;
    let playerFallbackTried = false;

    const hideWechatChannels = () => {
        if (! wechatPanel) {
            return;
        }

        wechatPanel.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    const showWechatChannels = (contact = {}) => {
        if (! wechatPanel) {
            return;
        }

        const title = wechatPanel.querySelector('[data-wechat-title]');
        const message = wechatPanel.querySelector('[data-wechat-message]');
        const idRow = wechatPanel.querySelector('[data-wechat-id]');
        const qr = wechatPanel.querySelector('[data-wechat-qr]');

        if (title) {
            title.textContent = contact.title || '扫码添加博主微信';
        }

        if (message) {
            const detail = contact.message || '';

            message.textContent = detail;
            message.classList.toggle('hidden', detail === '');
        }

        if (idRow) {
            const wechatId = (contact.wechat_id || '').trim();

            idRow.textContent = wechatId !== '' ? `微信号：${wechatId}` : '';
            idRow.classList.toggle('hidden', wechatId === '');
        }

        if (qr) {
            const src = (contact.wechat_qr || '').trim();

            if (src !== '') {
                qr.src = src;
                qr.alt = contact.title || '博主微信二维码';
                qr.classList.remove('hidden');
            } else {
                qr.removeAttribute('src');
                qr.classList.add('hidden');
            }
        }

        wechatPanel.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    wechatPanel?.querySelectorAll('[data-wechat-close]').forEach((button) => {
        button.addEventListener('click', hideWechatChannels);
    });

    wechatPanel?.querySelector('[data-wechat-backdrop]')?.addEventListener('click', hideWechatChannels);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && wechatPanel && ! wechatPanel.classList.contains('hidden')) {
            hideWechatChannels();
        }
    });

    const badge = (text, tone = 'slate') => {
        const tones = {
            slate: 'bg-slate-100 text-slate-600',
            indigo: 'bg-indigo-50 text-indigo-600',
            emerald: 'bg-emerald-50 text-emerald-600',
            amber: 'bg-amber-50 text-amber-700',
        };

        const element = document.createElement('span');
        element.className = `rounded-full px-2.5 py-1 text-[11px] font-medium ${tones[tone] ?? tones.slate}`;
        element.textContent = text;

        return element;
    };

    /**
     * 一条素材地址行：标签 + 地址 + 复制 / 打开。
     */
    const linkRow = (label, url) => {
        const row = document.createElement('div');
        row.className = 'flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 px-3 py-2';

        const name = document.createElement('span');
        name.className = 'shrink-0 text-xs font-medium text-slate-500';
        name.textContent = label;

        const code = document.createElement('code');
        code.className = 'min-w-0 flex-1 truncate font-mono text-[11px] text-slate-600';
        code.textContent = shortUrl(url);
        code.title = url;

        const copy = document.createElement('button');
        copy.type = 'button';
        copy.className = 'tool-chip shrink-0';
        copy.textContent = '复制';
        copy.addEventListener('click', () => copyText(url, '已复制地址'));

        const open = document.createElement('a');
        open.className = 'tool-chip shrink-0';
        open.href = url;
        open.target = '_blank';
        open.rel = 'noreferrer noopener';
        open.textContent = '打开';

        row.append(name, code, copy, open);

        return row;
    };

    const renderLinks = (data) => {
        const container = find('sv-links');
        container.replaceChildren();

        if (data.video_url) {
            container.append(linkRow('无水印视频', data.video_url));
        }

        if (data.stream_url) {
            // 平台 CDN 校验 Referer 时会拒绝直链，代理地址可稳定播放 / 另存（有有效期）
            container.append(linkRow('代理地址（本站转发，可另存）', data.stream_url));
        }

        (data.backup_urls ?? []).forEach((url, index) => {
            container.append(linkRow(`备用地址 ${index + 1}`, url));
        });

        if (data.cover) {
            container.append(linkRow('封面图', data.cover));
        }

        if (data.music?.url) {
            container.append(linkRow(`背景音乐${data.music.title ? ` · ${data.music.title}` : ''}`, data.music.url));
        }

        if (container.childElementCount === 0) {
            const tip = document.createElement('p');
            tip.className = 'text-xs text-slate-400';
            tip.textContent = data.type === 'image'
                ? '图集作品没有视频直链，请使用下方图片素材。'
                : '未解析到可用的素材地址。';
            container.append(tip);
        }

        const notes = [];

        if (data.note) {
            notes.push(data.note);
        }

        if (data.music?.title) {
            notes.push(`背景音乐：${data.music.title}${data.music.author ? ` - ${data.music.author}` : ''}。`);
        }

        if (data.cookie === false) {
            notes.push('本次未使用 Cookie，若解析不稳定可在 .env 中配置对应平台的 Cookie。');
        }

        notes.push('直链为平台临时地址，存在时间限制，失效后重新解析即可。');

        find('sv-note').textContent = notes.join(' ');
    };

    const renderImages = (data) => {
        const card = find('sv-images-card');
        const container = find('sv-images');
        const zipButton = find('sv-images-zip');
        // 新版解析结果带 image_items：序号 / 宽高 / 逐张下载地址都齐全
        const items = (data.image_items ?? []).filter((item) => item?.url);
        const images = items.length > 0 ? [] : [...(data.images ?? [])];
        const lives = (data.live_photos ?? []).filter((item) => item?.image);

        container.replaceChildren();

        if (items.length === 0 && images.length === 0 && lives.length === 0) {
            card.classList.add('hidden');
            zipButton.classList.add('hidden');

            return;
        }

        const cell = (image, { index = 0, video = null, download = '', size = '' } = {}) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'overflow-hidden rounded-xl border border-slate-200 bg-white';

            const link = document.createElement('a');
            link.href = video || image;
            link.target = '_blank';
            link.rel = 'noreferrer noopener';
            link.className = 'block';

            const img = document.createElement('img');
            img.src = image;
            img.alt = '素材图';
            img.loading = 'lazy';
            img.referrerPolicy = 'no-referrer';
            img.className = 'aspect-square w-full bg-slate-100 object-cover';
            link.append(img);

            const bar = document.createElement('div');
            bar.className = 'flex items-center justify-between gap-2 px-2 py-1.5';

            const label = document.createElement('span');
            label.className = 'text-[11px] text-slate-400';
            const parts = [video ? '实况图' : (index > 0 ? `第 ${index} 张` : '图片')];
            if (size !== '') {
                parts.push(size);
            }
            label.textContent = parts.join(' · ');

            const actions = document.createElement('span');
            actions.className = 'flex shrink-0 items-center gap-1.5';

            const copy = document.createElement('button');
            copy.type = 'button';
            copy.className = 'tool-chip';
            copy.textContent = '复制';
            copy.addEventListener('click', () => copyText(video || image, '已复制地址'));
            actions.append(copy);

            if (download) {
                const save = document.createElement('a');
                save.className = 'tool-chip';
                save.href = download;
                save.textContent = '下载';
                actions.append(save);
            }

            bar.append(label, actions);
            wrapper.append(link, bar);

            return wrapper;
        };

        items.forEach((item) => {
            const size = item.width > 0 && item.height > 0 ? `${item.width}×${item.height}` : '';
            container.append(cell(item.url, {
                index: item.index ?? 0,
                video: item.live ?? null,
                download: item.download_url ?? '',
                size,
            }));
        });

        images.forEach((url, index) => container.append(cell(url, { index: index + 1 })));
        lives.forEach((item) => container.append(cell(item.image, { video: item.video ?? null })));

        find('sv-images-count').textContent = `共 ${container.childElementCount} 项`;
        // 单张没必要打包，两张以上才给「打包下载」
        zipButton.classList.toggle('hidden', container.childElementCount < 2);
        card.classList.remove('hidden');
    };

    /** 笔记信息：发布时间 / IP 属地 / 互动数据 / 话题标签。 */
    const renderMeta = (data) => {
        const parts = [];
        const stats = data.stats ?? {};

        if (data.published_at) {
            parts.push(`发布于 ${data.published_at}`);
        }

        if (data.ip_location) {
            parts.push(`IP 属地 ${data.ip_location}`);
        }

        [['liked', '赞'], ['collected', '收藏'], ['comments', '评论'], ['shared', '分享']]
            .forEach(([key, label]) => {
                if (stats[key]) {
                    parts.push(`${label} ${stats[key]}`);
                }
            });

        const statsBox = find('sv-stats');
        statsBox.textContent = parts.join(' · ');
        statsBox.classList.toggle('hidden', parts.length === 0);

        const tags = (data.tags ?? []).filter((tag) => typeof tag === 'string' && tag !== '').slice(0, 20);
        const tagBox = find('sv-tags');

        tagBox.replaceChildren();
        tags.forEach((tag) => {
            const chip = document.createElement('span');
            chip.className = 'rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-500';
            chip.textContent = `#${tag}`;
            tagBox.append(chip);
        });
        tagBox.classList.toggle('hidden', tags.length === 0);
    };

    const render = (data) => {
        payload = data;
        hideWechatChannels();

        const cover = find('sv-cover');

        if (data.cover) {
            cover.src = data.cover;
            cover.alt = data.title || '封面';
            cover.classList.remove('hidden');
        } else {
            cover.classList.add('hidden');
        }

        find('sv-title').textContent = data.title || data.desc || '（无标题）';
        find('sv-desc').textContent = data.desc && data.desc !== data.title ? data.desc : '';

        const badges = find('sv-badges');
        badges.replaceChildren(badge(data.platform_label, 'indigo'), badge(data.type_label, 'emerald'));

        if (data.duration_text) {
            badges.append(badge(`时长 ${data.duration_text}`, 'slate'));
        }

        if (data.video_id) {
            badges.append(badge(`作品 ID ${data.video_id}`, 'slate'));
        }

        if (data.cookie === false) {
            badges.append(badge('未使用 Cookie', 'amber'));
        }

        const authorBox = find('sv-author');
        authorBox.replaceChildren();

        if (data.author?.avatar) {
            const avatar = document.createElement('img');
            avatar.src = data.author.avatar;
            avatar.alt = data.author.name || '作者头像';
            avatar.referrerPolicy = 'no-referrer';
            avatar.className = 'h-9 w-9 rounded-full bg-slate-100 object-cover';
            authorBox.append(avatar);
        }

        const authorText = [data.author?.name, data.author?.id ? `ID：${data.author.id}` : null]
            .filter(Boolean)
            .join(' · ');

        if (authorText !== '') {
            const info = document.createElement('span');
            info.className = 'min-w-0 text-sm text-slate-600';
            info.textContent = authorText;
            authorBox.append(info);
        }

        find('sv-source').href = data.source_url;

        const hasPlayable = data.type === 'video' && (data.video_url || data.stream_url);

        if (hasPlayable) {
            find('sv-player-card').classList.remove('hidden');
            find('sv-player-label').textContent = data.stream_url
                ? '无水印直链（经本站代理，规避平台 CDN 的 Referer 限制）'
                : '无水印直链';
            playerFallbackTried = false;
            find('sv-player-error').classList.add('hidden');
            find('sv-player-fallback')?.replaceChildren();
            player.dataset.direct = data.video_url || '';
            player.dataset.stream = data.stream_url || '';
            player.src = data.stream_url || data.video_url;
        } else {
            find('sv-player-card').classList.add('hidden');
            find('sv-player-error').classList.add('hidden');
            player.removeAttribute('src');
            player.removeAttribute('data-stream');
            player.removeAttribute('data-direct');
        }

        renderLinks(data);
        renderMeta(data);
        renderImages(data);

        empty.classList.add('hidden');
        result.classList.remove('hidden');
    };

    const renderHistory = () => {
        const card = find('sv-history-card');
        const container = find('sv-history');

        container.replaceChildren();

        if (historyItems.length === 0) {
            card.classList.add('hidden');

            return;
        }

        historyItems.forEach((item) => {
            const row = document.createElement('button');
            row.type = 'button';
            row.className = `flex w-full items-center gap-3 rounded-xl border px-3 py-2 text-left transition hover:border-indigo-300 hover:bg-slate-50${
                item.status === 'failed' ? ' border-rose-200 bg-rose-50/40' : ' border-slate-200 bg-white'
            }`;

            const label = document.createElement('span');
            label.className = 'min-w-0 flex-1 truncate text-sm text-slate-700';
            label.textContent = historyLabel(item);

            const meta = document.createElement('span');
            meta.className = 'shrink-0 text-[11px] text-slate-400';
            meta.textContent = item.created_at_text || (item.status === 'failed' ? '失败' : '');

            row.append(label, meta);
            row.title = [item.input, item.status === 'failed' ? `失败：${item.message ?? ''}` : item.summary, item.created_at_text]
                .filter(Boolean)
                .join('\n');
            row.addEventListener('click', () => {
                // 记录里存了完整返回结果，直接回放，不必再请求平台
                if (item.result) {
                    render(item.result);
                    showFeedback(status, `已载入 ${item.created_at_text ?? ''} 的解析结果 · ${item.title || item.input}`, 'ok');

                    return;
                }

                input.value = item.input;
                run();
            });

            container.append(row);
        });

        card.classList.remove('hidden');
    };

    /** 读取服务端记录（只返回当前访问者 IP 自己的记录）。 */
    const loadHistory = async () => {
        if (! recordsEndpoint) {
            return;
        }

        try {
            const response = await fetch(`${recordsEndpoint}?tool=${RECORD_TOOL}&limit=${HISTORY_LIMIT}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });

            historyItems = response.ok ? (await response.json()).records ?? [] : [];
        } catch {
            historyItems = [];
        }

        renderHistory();
    };

    /** 清空自己在该工具下的记录。 */
    const clearHistory = async () => {
        if (! recordsEndpoint) {
            return;
        }

        try {
            const response = await fetch(`${recordsEndpoint}?tool=${RECORD_TOOL}`, {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });

            historyItems = [];
            renderHistory();
            toast(response.ok ? '已清空我的解析记录' : '清空失败，请稍后重试');
        } catch {
            toast('清空失败，请检查网络后重试', 'error');
        }
    };

    const run = async () => {
        const url = input.value.trim();

        if (! url) {
            showFeedback(status, '请先粘贴短视频分享链接。');
            input.focus();

            return;
        }

        const captchaIssue = guard.validate();

        if (captchaIssue) {
            guard.revealCaptcha();
            guard.focusCaptcha();
            showFeedback(status, captchaIssue);

            return;
        }

        const current = ++sequence;

        runButton.disabled = true;
        runButton.textContent = '解析中…';
        hideWechatChannels();
        showFeedback(status, '正在请求平台接口…', 'ok');

        try {
            let data = await postJson(endpoint, {
                url,
                platform: platform.value,
                ...guard.fields(),
            });

            if (current !== sequence) {
                return;
            }

            if (data.async && typeof data.poll_url === 'string') {
                showFeedback(status, data.message || '已在队列中解析，请稍候…', 'ok');
                data = await pollAsyncTask(data.poll_url, {
                    onTick: () => {
                        if (current === sequence) {
                            showFeedback(status, '后台解析中，请稍候…', 'ok');
                        }
                    },
                });
            }

            if (current !== sequence) {
                return;
            }

            guard.afterSuccess();
            render(data);
            await loadHistory();
            showFeedback(
                status,
                `解析成功 · ${data.platform_label} · ${data.type_label}${data.type === 'video' && data.video_url ? ' · 已获取无水印直链' : ''}`,
                'ok',
            );

            await guard.load();
        } catch (error) {
            if (current !== sequence) {
                return;
            }

            payload = null;
            result.classList.add('hidden');

            if (error.payload?.code === 'wechat_channels') {
                empty.classList.remove('hidden');
                showWechatChannels(error.payload.contact);
                showFeedback(status, error.message);
            } else {
                hideWechatChannels();
                empty.classList.remove('hidden');
                showFeedback(status, error.message);
            }

            await guard.handleError(error);
        } finally {
            if (current === sequence && ! guard.isCooling()) {
                runButton.disabled = false;
                runButton.textContent = '解析去水印';
            }
        }
    };

    runButton.addEventListener('click', run);

    const showPlayerPlaybackHelp = () => {
        const errorBox = find('sv-player-error');
        const fallback = find('sv-player-fallback');

        if (! errorBox || ! fallback) {
            return;
        }

        errorBox.classList.remove('hidden');
        fallback.replaceChildren();

        const entries = [
            ['代理地址', payload?.stream_url || player.dataset.stream],
            ['平台直链', payload?.video_url || player.dataset.direct],
        ].filter(([, url]) => typeof url === 'string' && url !== '');

        if (entries.length === 0) {
            const tip = document.createElement('p');
            tip.className = 'text-amber-800';
            tip.textContent = '未找到可打开的视频地址，请重新解析或查看下方「素材地址」。';
            fallback.append(tip);

            return;
        }

        entries.forEach(([name, url]) => {
            fallback.append(linkRow(name, url));
        });
    };

    player.addEventListener('error', () => {
        const direct = player.dataset.direct || '';
        const stream = player.dataset.stream || '';

        // 代理播放失败时退回平台直链再试一次；仍失败则展示备用入口
        if (! playerFallbackTried && direct !== '' && player.src !== direct) {
            playerFallbackTried = true;
            player.src = direct;

            return;
        }

        if (! playerFallbackTried && stream !== '' && player.src !== stream && direct === '') {
            playerFallbackTried = true;
            player.src = stream;

            return;
        }

        playerFallbackTried = true;
        showPlayerPlaybackHelp();
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            run();
        }
    });

    platform.addEventListener('change', () => {
        if (! result.classList.contains('hidden')) {
            run();
        }
    });

    guard.onEnter(run);

    find('sv-reset').addEventListener('click', () => {
        sequence += 1;
        payload = null;
        input.value = '';
        result.classList.add('hidden');
        empty.classList.remove('hidden');
        hideWechatChannels();
        status.classList.add('hidden');
        player.removeAttribute('src');
        input.focus();
    });

    find('sv-copy').addEventListener('click', () => {
        const url = payload?.video_url || payload?.images?.[0] || '';

        if (! url) {
            toast('当前没有可复制的地址', 'error');

            return;
        }

        copyText(url, '已复制主地址');
    });

    find('sv-copy-all').addEventListener('click', () => {
        if (! payload) {
            toast('请先解析链接', 'error');

            return;
        }

        const urls = [
            payload.video_url,
            ...(payload.backup_urls ?? []),
            payload.cover,
            payload.music?.url,
            ...(payload.images ?? []),
            ...(payload.live_photos ?? []).flatMap((item) => [item?.image, item?.video]),
        ].filter(Boolean);

        if (urls.length === 0) {
            toast('没有可复制的地址', 'error');

            return;
        }

        copyText(urls.join('\n'), `已复制 ${urls.length} 条地址`);
    });

    /** 打包下载：服务端抓图打 zip，浏览器收到 blob 后另存。 */
    const downloadArchive = async () => {
        if (! payload || ! imagesEndpoint) {
            return;
        }

        // 老记录里可能只有 images（没有 image_items），这里两种都兜住
        const items = (payload.image_items ?? []).map((item) => item?.url).filter(Boolean);
        const urls = items.length > 0
            ? items
            : (payload.images ?? []).filter((url) => typeof url === 'string' && url !== '');

        if (urls.length === 0) {
            toast('当前没有可打包的图片', 'error');

            return;
        }

        const button = find('sv-images-zip');
        const original = button.textContent;

        button.disabled = true;
        button.textContent = '打包中…';

        try {
            const response = await fetch(imagesEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/zip, application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    urls,
                    name: payload.note_id || payload.title || 'xiaohongshu-images',
                }),
            });

            if (! response.ok) {
                const detail = await response.json().catch(() => ({}));
                throw new Error(detail.message || `打包失败（HTTP ${response.status}）`);
            }

            const blob = await response.blob();
            const href = URL.createObjectURL(blob);
            const link = document.createElement('a');

            link.href = href;
            link.download = `${payload.note_id || 'xiaohongshu-images'}.zip`;
            document.body.append(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(href), 10000);

            toast(`已打包 ${urls.length} 张图片`);
        } catch (error) {
            toast(error.message || '打包失败，请稍后重试', 'error');
        } finally {
            button.disabled = false;
            button.textContent = original;
        }
    };

    find('sv-images-zip').addEventListener('click', downloadArchive);
    find('sv-history-clear').addEventListener('click', clearHistory);

    loadHistory();
    guard.load();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
