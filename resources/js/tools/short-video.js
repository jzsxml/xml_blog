import { createParseGuard } from './parse-guard.js';
import { copyText, initSamples, initToolkit, postJson, showFeedback, toast } from './shared.js';

const SAMPLES = {
    抖音: 'https://v.douyin.com/xxxxxxx/',
    小红书: 'https://www.xiaohongshu.com/discovery/item/xxxxxxxxxxxxxxxx?xsec_token=xxxxxxxx',
};

const HISTORY_KEY = 'tool-short-video-history';
const HISTORY_MAX = 6;
const URL_DISPLAY_LIMIT = 120;

function readHistory() {
    try {
        const items = JSON.parse(localStorage.getItem(HISTORY_KEY) ?? '[]');

        return Array.isArray(items) ? items : [];
    } catch {
        return [];
    }
}

function writeHistory(items) {
    try {
        localStorage.setItem(HISTORY_KEY, JSON.stringify(items.slice(0, HISTORY_MAX)));
    } catch {
        // 隐私模式下无法写入，忽略
    }
}

function shortUrl(url) {
    return url.length > URL_DISPLAY_LIMIT ? `${url.slice(0, URL_DISPLAY_LIMIT)}…` : url;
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

    const input = find('sv-url');
    const platform = find('sv-platform');
    const status = find('sv-status');
    const empty = find('sv-empty');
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
        const images = [...(data.images ?? [])];
        const lives = (data.live_photos ?? []).filter((item) => item?.image);

        container.replaceChildren();

        if (images.length === 0 && lives.length === 0) {
            card.classList.add('hidden');

            return;
        }

        const cell = (image, video) => {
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
            label.textContent = video ? '实况图（可下载视频）' : '图片';

            const copy = document.createElement('button');
            copy.type = 'button';
            copy.className = 'tool-chip';
            copy.textContent = '复制';
            copy.addEventListener('click', () => copyText(video || image, '已复制地址'));

            bar.append(label, copy);
            wrapper.append(link, bar);

            return wrapper;
        };

        images.forEach((url) => container.append(cell(url, null)));
        lives.forEach((item) => container.append(cell(item.image, item.video ?? null)));

        find('sv-images-count').textContent = `共 ${container.childElementCount} 项`;
        card.classList.remove('hidden');
    };

    const render = (data) => {
        payload = data;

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

        if (data.type === 'video' && data.video_url) {
            find('sv-player-card').classList.remove('hidden');
            find('sv-player-label').textContent = data.stream_url
                ? '无水印直链（经本站代理，规避平台 CDN 的 Referer 限制）'
                : '无水印直链';
            playerFallbackTried = false;
            find('sv-player-error').classList.add('hidden');
            // 平台 CDN 会拒绝带第三方 Referer 的请求，优先走同源代理地址
            player.dataset.direct = data.video_url;
            player.src = data.stream_url || data.video_url;
        } else {
            find('sv-player-card').classList.add('hidden');
            find('sv-player-error').classList.add('hidden');
            player.removeAttribute('src');
        }

        renderLinks(data);
        renderImages(data);

        empty.classList.add('hidden');
        result.classList.remove('hidden');
    };

    const renderHistory = () => {
        const items = readHistory();
        const card = find('sv-history-card');
        const container = find('sv-history');

        container.replaceChildren();

        if (items.length === 0) {
            card.classList.add('hidden');

            return;
        }

        items.forEach((item) => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'tool-chip';
            chip.textContent = item.title || item.url;
            chip.title = item.url;
            chip.addEventListener('click', () => {
                input.value = item.url;
                run();
            });

            container.append(chip);
        });

        card.classList.remove('hidden');
    };

    const remember = (data) => {
        const url = input.value.trim();
        const items = readHistory().filter((item) => item.url !== url);

        items.unshift({ url, title: data.title || data.platform_label, at: Date.now() });
        writeHistory(items);
        renderHistory();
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
        showFeedback(status, '正在请求平台接口，通常 1-3 秒完成…', 'ok');

        try {
            const data = await postJson(endpoint, {
                url,
                platform: platform.value,
                ...guard.fields(),
            });

            if (current !== sequence) {
                return;
            }

            guard.afterSuccess();
            render(data);
            remember(data);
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
            empty.classList.remove('hidden');
            showFeedback(status, error.message);

            await guard.handleError(error);
        } finally {
            if (current === sequence && ! guard.isCooling()) {
                runButton.disabled = false;
                runButton.textContent = '解析去水印';
            }
        }
    };

    runButton.addEventListener('click', run);

    player.addEventListener('error', () => {
        const direct = player.dataset.direct || '';

        // 代理播放失败时退回平台直链再试一次；仍失败则提示走「打开 / 另存」
        if (! playerFallbackTried && direct !== '' && player.src !== direct) {
            playerFallbackTried = true;
            player.src = direct;

            return;
        }

        if (payload?.video_url) {
            playerFallbackTried = true;
            find('sv-player-error').classList.remove('hidden');
        }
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

    find('sv-history-clear').addEventListener('click', () => {
        writeHistory([]);
        renderHistory();
        toast('已清空解析记录');
    });

    renderHistory();
    guard.load();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
