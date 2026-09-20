import { copyText, initSamples, initToolkit, postJson, showFeedback, toast } from './shared.js';

const SAMPLES = {
    链接: 'https://www.bilibili.com/video/BV1GJ411x7h7',
    bv: 'BV1GJ411x7h7',
    av: 'av80433022',
};

const HISTORY_KEY = 'tool-bilibili-history';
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

/**
 * GET 请求：用于读取配额状态与刷新验证码。
 */
async function getJson(url) {
    const response = await fetch(url, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });

    const data = await response.json().catch(() => null);

    if (! response.ok) {
        throw new Error(data?.message || `请求失败（HTTP ${response.status}）`);
    }

    return data;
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

    const input = find('video-url');
    const quality = find('video-quality');
    const format = find('video-format');
    const status = find('video-status');
    const empty = find('video-empty');
    const result = find('video-result');
    const player = find('video-player');
    const runButton = find('video-run');

    const captchaCard = find('video-captcha-card');
    const captchaImage = find('video-captcha-image');
    const captchaInput = find('video-captcha-input');
    const captchaNote = find('video-captcha-note');
    const captchaHint = find('video-captcha-hint');
    const quotaLine = find('video-quota');
    const captchaEndpoint = root.dataset.captchaEndpoint;

    let payload = null;
    let sequence = 0;
    let challenge = '';
    let captchaRequired = false;
    let cooling = false;
    let cooldownTimer = null;

    const mainUrl = () => payload?.play_url ?? payload?.video_url ?? '';

    const badge = (text, tone = 'slate') => {
        const tones = {
            slate: 'bg-slate-100 text-slate-600',
            indigo: 'bg-indigo-50 text-indigo-600',
            emerald: 'bg-emerald-50 text-emerald-600',
            amber: 'bg-amber-50 text-amber-600',
        };

        const element = document.createElement('span');
        element.className = `rounded-full px-2.5 py-1 text-[11px] font-medium ${tones[tone] ?? tones.slate}`;
        element.textContent = text;

        return element;
    };

    /**
     * 生成一条直链行：标签 + 地址 + 复制 / 打开。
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
        copy.addEventListener('click', () => copyText(url, '已复制直链'));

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
        const container = find('video-links');
        container.replaceChildren();

        if (data.url) {
            container.append(linkRow(`视频直链 · ${data.quality_label}`, data.url));
        }

        if (data.backup_url) {
            container.append(linkRow('备用地址', data.backup_url));
        }

        if (data.video_url) {
            container.append(linkRow('视频轨（无声音）', data.video_url));
        }

        if (data.audio_url) {
            container.append(linkRow('音频轨', data.audio_url));
        }

        const notes = ['直链有效期约 2 小时，过期后请重新解析。'];

        if (data.note) {
            notes.push(data.note);
        }

        if (! data.cookie) {
            notes.push(`本次为未登录解析，实际清晰度 ${data.quality_label}；在 .env 配置 SESSDATA 后可提升到 1080P（DASH 通道）。`);
        } else if (! data.account?.logged_in) {
            notes.push('登录凭证无效或已过期，已按游客身份解析。');
        }

        if (data.format === 'dash') {
            notes.push(
                'DASH 为音视频分离流：先分别保存视频轨与音频轨，再用 ffmpeg 合并，'
                + '例如 ffmpeg -i video.m4s -i audio.m4s -c copy output.mp4。',
            );
        }

        if (data.accept_quality_labels?.length) {
            notes.push(`该视频可选清晰度：${data.accept_quality_labels.join(' / ')}。`);
        }

        find('video-note').textContent = notes.join(' ');
    };

    const render = (data) => {
        payload = data;

        const cover = find('video-cover');

        if (data.cover) {
            cover.src = data.cover;
            cover.alt = data.title;
            cover.classList.remove('hidden');
        } else {
            cover.classList.add('hidden');
        }
        find('video-title').textContent = data.title;
        find('video-part').textContent = data.pages > 1
            ? `P${data.page} · ${data.part}（共 ${data.pages} P）`
            : data.part;

        const badges = find('video-badges');
        badges.replaceChildren(
            badge(data.type_label, 'indigo'),
            badge(data.quality_label, 'emerald'),
            badge(data.format_label, 'slate'),
            badge(`时长 ${data.duration_text}`, 'slate'),
        );

        if (data.views_text) {
            badges.append(badge(`播放 ${data.views_text}`, 'amber'));
        }

        if (data.account) {
            badges.append(badge(`身份：${data.account.label}`, data.account.vip ? 'indigo' : (data.account.logged_in ? 'emerald' : 'amber')));
        }

        find('video-meta').textContent = [
            data.author ? `UP 主：${data.author}` : null,
            data.bvid ?? (data.aid ? `av${data.aid}` : null),
            `解析时间：${data.parsed_at}`,
        ].filter(Boolean).join(' · ');

        find('video-web').href = data.web_url;

        // 单文件格式直接预览；DASH 只有分离轨道，用视频轨静音预览
        const playable = data.play_url || data.video_url;

        if (playable) {
            find('video-player-card').classList.remove('hidden');
            find('video-player-label').textContent = data.play_url
                ? `${data.format_label} · ${data.quality_label}`
                : `DASH 视频轨（无声音）· ${data.quality_label}`;
            player.src = playable;
        } else {
            find('video-player-card').classList.add('hidden');
            player.removeAttribute('src');
        }

        find('video-open').href = mainUrl();
        renderLinks(data);

        empty.classList.add('hidden');
        result.classList.remove('hidden');
    };

    const renderHistory = () => {
        const items = readHistory();
        const card = find('video-history-card');
        const container = find('video-history');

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

        items.unshift({ url, title: data.title, at: Date.now() });
        writeHistory(items);
        renderHistory();
    };

    /**
     * 展示剩余配额与验证状态。
     */
    const syncGuard = (state) => {
        if (! state) {
            return;
        }

        const quota = state.quota;

        if (quota) {
            const parts = [
                `今日剩余解析 ${quota.day_left}/${quota.day_limit} 次`,
                `每分钟上限 ${quota.minute_limit} 次`,
            ];

            if (quota.verified) {
                parts.push('身份已验证，免验证码');
            } else if (quota.free_left > 0) {
                parts.push(`免验证额度剩余 ${quota.free_left} 次`);
            } else {
                parts.push('免验证额度已用完，需要验证码');
            }

            quotaLine.textContent = parts.join(' · ');
        }

        renderCaptcha(state);
    };

    /**
     * 渲染验证码内容：优先图片，其次算术题。
     */
    const renderCaptchaMedia = (captcha) => {
        captchaImage.replaceChildren();

        if (captcha.image) {
            const image = document.createElement('img');
            image.src = captcha.image;
            image.alt = '图形验证码';
            image.className = 'h-full w-full object-contain';
            captchaImage.append(image);
            captchaImage.classList.remove('font-mono', 'text-base');
        } else {
            captchaImage.textContent = captcha.question ?? '请输入计算结果';
            captchaImage.classList.add('font-mono', 'text-base');
        }

        captchaHint.textContent = captcha.hint ?? '';
    };

    /**
     * 需要验证码时展示验证码面板。
     */
    const renderCaptcha = (state) => {
        if (! state) {
            return;
        }

        captchaRequired = Boolean(state.captcha_required) && ! state.verified;

        if (state.captcha) {
            challenge = state.captcha.challenge;
            renderCaptchaMedia(state.captcha);
        }

        captchaNote.textContent = state.verified
            ? '已通过验证，当前免验证码'
            : (captchaRequired ? '需要输入验证码' : '免验证额度内，暂不需要验证码');

        captchaCard.classList.toggle('hidden', ! captchaRequired);

        if (! captchaRequired) {
            captchaInput.value = '';
            challenge = '';
        }
    };

    /**
     * 拉取配额状态；需要验证码时会同时带回一张新图片。
     */
    const loadStatus = async (focusCaptcha = false) => {
        try {
            syncGuard(await getJson(captchaEndpoint));
        } catch {
            // 状态接口失败不影响解析主流程
        }

        if (focusCaptcha && ! captchaCard.classList.contains('hidden')) {
            captchaInput.focus();
        }
    };

    /**
     * 被限流时按钮倒计时，避免用户连续点击。
     */
    const startCooldown = (seconds) => {
        const wait = Math.max(0, Math.min(Number(seconds) || 0, 180));

        if (wait === 0) {
            return;
        }

        let left = wait;

        clearInterval(cooldownTimer);
        cooling = true;
        runButton.disabled = true;
        runButton.textContent = `请等待 ${left}s`;

        cooldownTimer = setInterval(() => {
            left -= 1;

            if (left <= 0) {
                clearInterval(cooldownTimer);
                cooldownTimer = null;
                cooling = false;
                runButton.disabled = false;
                runButton.textContent = '解析地址';

                return;
            }

            runButton.textContent = `请等待 ${left}s`;
        }, 1000);
    };

    const run = async () => {
        const url = input.value.trim();

        if (! url) {
            showFeedback(status, '请先粘贴 B 站视频地址或输入 BV / av 号。');
            input.focus();

            return;
        }

        if (captchaRequired && captchaInput.value.trim() === '') {
            captchaCard.classList.remove('hidden');
            captchaInput.focus();
            showFeedback(status, '请先输入图中的验证码。');

            return;
        }

        const current = ++sequence;

        runButton.disabled = true;
        runButton.textContent = '解析中…';
        showFeedback(status, '正在向 B 站请求播放地址，通常 1-3 秒完成…', 'ok');

        try {
            const data = await postJson(endpoint, {
                url,
                quality: Number(quality.value),
                format: format.value,
                captcha_challenge: challenge,
                captcha_code: captchaInput.value.trim(),
            });

            if (current !== sequence) {
                return;
            }

            captchaInput.value = '';
            render(data);
            remember(data);
            showFeedback(
                status,
                `解析成功 · ${data.title} · ${data.quality_label}（${data.format_label}）· 身份 ${data.account?.label ?? '未知'}`,
                'ok',
            );

            await loadStatus();
        } catch (error) {
            if (current !== sequence) {
                return;
            }

            payload = null;
            result.classList.add('hidden');
            empty.classList.remove('hidden');
            showFeedback(status, error.message);

            const guard = error.payload;

            if (guard) {
                if (guard.captcha_required) {
                    captchaCard.classList.remove('hidden');
                }

                if (guard.captcha_consumed || ! challenge) {
                    // 验证码已作废或过期，换一张新的
                    await loadStatus(true);
                } else {
                    syncGuard(guard);
                    captchaInput.select();
                }
            }

            if (error.status === 429) {
                startCooldown(guard?.retry_after ?? 0);
            }
        } finally {
            if (current === sequence && ! cooling) {
                runButton.disabled = false;
                runButton.textContent = '解析地址';
            }
        }
    };

    runButton.addEventListener('click', run);

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            run();
        }
    });

    // 已有结果时，调整清晰度或格式会自动重新解析
    [quality, format].forEach((element) => {
        element.addEventListener('change', () => {
            if (result.classList.contains('hidden')) {
                return;
            }

            run();
        });
    });

    find('video-reset').addEventListener('click', () => {
        sequence += 1;
        payload = null;
        input.value = '';
        result.classList.add('hidden');
        empty.classList.remove('hidden');
        status.classList.add('hidden');
        player.removeAttribute('src');
        input.focus();
    });

    find('video-copy').addEventListener('click', () => {
        const url = mainUrl();

        if (! url) {
            toast('当前没有可复制的地址', 'error');

            return;
        }

        copyText(url, '已复制主地址');
    });

    find('video-copy-all').addEventListener('click', () => {
        if (! payload) {
            toast('请先解析视频', 'error');

            return;
        }

        const urls = [payload.url, payload.backup_url, payload.video_url, payload.audio_url].filter(Boolean);

        copyText(urls.join('\n'), `已复制 ${urls.length} 条地址`);
    });

    find('video-history-clear').addEventListener('click', () => {
        writeHistory([]);
        renderHistory();
        toast('已清空解析记录');
    });

    captchaImage.addEventListener('click', () => loadStatus(true));

    captchaInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            run();
        }
    });

    renderHistory();
    loadStatus();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
