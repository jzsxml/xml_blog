import { createParseGuard } from './parse-guard.js';
import { copyText, initSamples, initToolkit, pollAsyncTask, postJson, showFeedback, toast } from './shared.js';
import {
    bindWechatContactModal,
    bindWechatQrQuickEntry,
    buildErrorContact,
    buildSuccessContact,
    modalAutoCloseMs,
    parseDefaultContact,
    shouldOfferWechatOnParseError,
} from './wechat-contact-modal.js';

const SAMPLES = {
    链接: 'https://www.bilibili.com/video/BV1GJ411x7h7',
    bv: 'BV1GJ411x7h7',
    av: 'av80433022',
    分享文案: '【【文明与地图】12个大模型扮演君主谁能带领人类走向星际文明？-哔哩哔哩】 https://b23.tv/oGMGR4e',
};

const HISTORY_LIMIT = 6;
const RECORD_TOOL = 'video';
const URL_DISPLAY_LIMIT = 120;

function shortUrl(url) {
    return url.length > URL_DISPLAY_LIMIT ? `${url.slice(0, URL_DISPLAY_LIMIT)}…` : url;
}

/**
 * 从 App 分享文案里取出 B 站链接：
 * 「【标题 - 哔哩哔哩】 https://b23.tv/xxxx」→「https://b23.tv/xxxx」。
 * 输入本身就是链接或 BV / av 号时原样返回。
 */
function extractLink(text) {
    if (! /https?:\/\//i.test(text)) {
        return text;
    }

    const short = text.match(/https?:\/\/[\w.-]*b23\.tv\/[0-9A-Za-z]+/i);

    if (short) {
        return short[0];
    }

    const full = text.match(/https?:\/\/[\w.-]*bilibili\.com\/[^\s，。；：、！？（）()【】《》「」"']+/iu);

    return full ? full[0] : text;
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
    const recordsEndpoint = root.dataset.recordsEndpoint;

    let historyItems = [];

    const input = find('video-url');
    const quality = find('video-quality');
    const format = find('video-format');
    const status = find('video-status');
    const empty = find('video-empty');
    const result = find('video-result');
    const player = find('video-player');
    const runButton = find('video-run');
    const wechatPanel = find('video-wechat-channels');
    const defaultWechatContact = parseDefaultContact(root);
    const { show: showWechatChannels, hide: hideWechatChannels } = bindWechatContactModal(wechatPanel, {
        defaultContact: defaultWechatContact,
        autoCloseMs: modalAutoCloseMs(root),
    });
    bindWechatQrQuickEntry(root, showWechatChannels);

    const offerWechatOnParseFailure = (error) => {
        if (! shouldOfferWechatOnParseError(error)) {
            hideWechatChannels();

            return;
        }

        showWechatChannels(buildErrorContact(defaultWechatContact, error?.payload?.contact ?? {}));
    };

    const offerWechatOnParseSuccess = () => {
        showWechatChannels(buildSuccessContact(defaultWechatContact));
    };

    const guard = createParseGuard(root, {
        captchaEndpoint: root.dataset.captchaEndpoint,
        runLabel: '解析地址',
    });

    let payload = null;
    let sequence = 0;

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

        find('video-meta').textContent = [
            data.author ? `UP 主：${data.author}` : null,
            data.bvid ?? (data.aid ? `av${data.aid}` : null),
            `解析时间：${data.parsed_at}`,
        ].filter(Boolean).join(' · ');

        find('video-web').href = data.web_url;

        // 单文件格式直接预览；DASH 只有分离轨道，用视频轨静音预览
        const playable = data.stream_url || data.video_stream_url || data.play_url || data.video_url;

        if (playable) {
            find('video-player-card').classList.remove('hidden');
            find('video-player-label').textContent = data.stream_url || data.play_url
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
        const card = find('video-history-card');
        const container = find('video-history');

        container.replaceChildren();

        if (historyItems.length === 0) {
            card.classList.add('hidden');

            return;
        }

        historyItems.forEach((item) => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = `tool-chip${item.status === 'failed' ? ' border-rose-200 text-rose-600' : ''}`;
            chip.textContent = item.title || item.input;
            chip.title = [item.input, item.status === 'failed' ? `失败：${item.message ?? ''}` : item.summary, item.created_at_text]
                .filter(Boolean)
                .join('\n');
            chip.addEventListener('click', () => {
                // 记录里存了完整返回结果，直接回放，不必再请求 B 站
                if (item.result) {
                    render(item.result);
                    showFeedback(status, `已载入 ${item.created_at_text ?? ''} 的解析结果 · ${item.title || item.input}`, 'ok');

                    return;
                }

                input.value = item.input;
                run();
            });

            container.append(chip);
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

    // 粘贴整段分享文案时自动只留链接，省掉手动删标题
    input.addEventListener('paste', () => {
        setTimeout(() => {
            const raw = input.value.trim();
            const extracted = extractLink(raw);

            if (extracted !== raw) {
                input.value = extracted;
            }
        }, 0);
    });

    const run = async () => {
        const raw = input.value.trim();
        const url = extractLink(raw);

        if (url !== raw) {
            input.value = url;
        }

        if (! url) {
            showFeedback(status, '请先粘贴 B 站视频地址或输入 BV / av 号。');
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

        hideWechatChannels();
        runButton.disabled = true;
        runButton.textContent = '解析中…';
        showFeedback(status, '正在向 B 站请求播放地址…', 'ok');

        try {
            let data = await postJson(endpoint, {
                url,
                quality: Number(quality.value),
                format: format.value,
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
                `解析成功 · ${data.title} · ${data.quality_label}（${data.format_label}）`,
                'ok',
            );
            offerWechatOnParseSuccess();

            await guard.load();
        } catch (error) {
            if (current !== sequence) {
                return;
            }

            payload = null;
            result.classList.add('hidden');
            empty.classList.remove('hidden');
            offerWechatOnParseFailure(error);
            showFeedback(status, error.message);

            await guard.handleError(error);
        } finally {
            if (current === sequence && ! guard.isCooling()) {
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
        hideWechatChannels();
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

    find('video-history-clear').addEventListener('click', clearHistory);

    guard.onEnter(run);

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
