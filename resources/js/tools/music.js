import { initToolkit, postJson, toast } from './shared.js';

/**
 * 音乐搜索：跨平台搜歌、按平台分组展示、站内试听。
 *
 * 歌名、歌手、专辑、原站地址都来自外部平台，一律用 textContent / setAttribute 写入 DOM；
 * 不要图省事用 innerHTML 拼接，否则平台返回的内容里带上标签就会被执行。
 */

/** 建节点的小工具：el('p', 'class', '文本' | 节点)，null / false 会被跳过 */
const el = (tag, className, ...children) => {
    const node = document.createElement(tag);

    if (className) {
        node.className = className;
    }

    children.forEach((child) => {
        if (child === null || child === undefined || child === false) {
            return;
        }

        node.append(child instanceof Node ? child : document.createTextNode(String(child)));
    });

    return node;
};

const PILL_CLASS = 'shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500';

function init() {
    const root = document.getElementById('music-tool');

    if (! root) {
        return;
    }

    initToolkit();

    if (root.dataset.enabled !== '1') {
        return;
    }

    const searchEndpoint = root.dataset.endpoint;
    const playEndpoint = root.dataset.playEndpoint;
    const keywordInput = root.querySelector('#music-keyword');
    const runButton = root.querySelector('#music-run');
    const list = root.querySelector('#music-list');
    const empty = root.querySelector('#music-empty');
    const status = root.querySelector('#music-status');
    const summary = root.querySelector('#music-summary');
    const playerCard = root.querySelector('#music-player-card');
    const audio = root.querySelector('#music-audio');
    const playerName = root.querySelector('#music-player-name');
    const playerArtist = root.querySelector('#music-player-artist');
    const playerMeta = root.querySelector('#music-player-meta');
    const playerTip = root.querySelector('#music-player-tip');

    if (! searchEndpoint || ! playEndpoint || ! keywordInput || ! runButton || ! list || ! audio) {
        return;
    }

    let songs = [];
    let platforms = [];
    let errors = {};
    let playingKey = '';
    let searched = false;

    // 播放会重绘整个列表，折叠状态存在这里才不会丢
    const collapsed = new Set();

    const selectedSites = () => Array.from(root.querySelectorAll('[data-music-site]:checked'))
        .map((input) => input.value);

    const setBusy = (busy) => {
        runButton.disabled = busy;
        runButton.textContent = busy ? '搜索中…' : '搜索';
    };

    const setStatus = (message, tone = 'error') => {
        status.replaceChildren();

        if (! message) {
            return;
        }

        status.append(el('p', tone === 'error' ? 'tool-error' : 'tool-ok', message));
    };

    /** 每首歌一行：歌名 / 歌手·专辑 + 试听按钮 + 原站链接 */
    const renderRow = (song) => {
        const actions = el('div', 'flex shrink-0 items-center gap-1.5');

        if (song.playable) {
            const playButton = el('button', 'tool-chip', song.key === playingKey ? '播放中' : '试听');
            playButton.type = 'button';
            playButton.dataset.playKey = song.key;
            actions.append(playButton);
        }

        if (song.page_url) {
            // 原站链接：只做搜索展示的平台（当前的网易云）靠它兜底到官方客户端收听
            const link = el('a', 'tool-chip', song.playable ? '原站' : '去原站收听');
            link.href = song.page_url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer nofollow';
            actions.append(link);
        }

        return el(
            'li',
            'flex items-center gap-3 py-2.5',
            el(
                'div',
                'min-w-0 flex-1',
                el('p', 'truncate text-sm font-medium text-slate-700', song.name),
                el(
                    'p',
                    'truncate text-xs text-slate-400',
                    [song.artist, song.album].filter(Boolean).join(' · ') || '未知歌手',
                ),
            ),
            actions,
        );
    };

    /** 一个平台的区块：标题行（可折叠）+ 该平台的歌曲列表 */
    const renderSection = (platform, rows, error) => {
        const body = el('ul', 'divide-y divide-slate-100');

        if (error) {
            body.append(el('li', 'py-2.5 text-sm text-rose-500', `解析失败：${error}`));
        } else if (rows.length === 0) {
            body.append(el('li', 'py-2.5 text-sm text-slate-400', '没有匹配的结果'));
        } else {
            rows.forEach((song) => body.append(renderRow(song)));
        }

        const heading = el(
            'div',
            'flex items-center justify-between gap-2 border-b border-slate-100 pb-2',
            el(
                'h3',
                'flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-700',
                platform.label,
                el('span', 'text-xs font-normal text-slate-400', `${rows.length} 首`),
                platform.playable
                    ? null
                    : el('span', 'rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-normal text-slate-400', '仅搜索'),
            ),
        );

        // 没有结果就没什么可折叠的，省掉按钮
        if (rows.length > 0) {
            const toggle = el('button', 'shrink-0 text-xs text-slate-400 transition hover:text-indigo-600', '');
            toggle.type = 'button';
            toggle.dataset.sectionToggle = '1';

            const apply = () => {
                const isCollapsed = collapsed.has(platform.key);

                body.classList.toggle('hidden', isCollapsed);
                toggle.textContent = isCollapsed ? '展开' : '收起';
            };

            toggle.addEventListener('click', () => {
                if (collapsed.has(platform.key)) {
                    collapsed.delete(platform.key);
                } else {
                    collapsed.add(platform.key);
                }

                apply();
            });

            apply();
            heading.append(toggle);
        }

        return el('section', 'mt-5 first:mt-4', heading, body);
    };

    const renderList = () => {
        empty.classList.toggle('hidden', searched);
        list.replaceChildren();

        if (! searched) {
            return;
        }

        platforms.forEach((platform) => {
            list.append(renderSection(
                platform,
                songs.filter((song) => song.site === platform.key),
                errors[platform.key],
            ));
        });
    };

    const renderOverview = (payload) => {
        summary.replaceChildren();

        const total = Number(payload.total ?? 0);
        const hit = (Array.isArray(payload.platforms) ? payload.platforms : [])
            .filter((item) => Number(item.count ?? 0) > 0).length;

        if (total > 0) {
            summary.append(el('span', PILL_CLASS, `共 ${total} 首 · ${hit} 个平台`));
        }
    };

    const resetResults = () => {
        songs = [];
        platforms = [];
        errors = {};
        searched = false;
        collapsed.clear();
    };

    const runSearch = async () => {
        const keyword = keywordInput.value.trim();

        if (keyword === '') {
            setStatus('请输入要搜索的歌名或歌手。');
            keywordInput.focus();

            return;
        }

        setBusy(true);
        setStatus('');

        try {
            const payload = await postJson(searchEndpoint, { keyword, sites: selectedSites() });

            songs = (Array.isArray(payload.songs) ? payload.songs : []).filter((song) => song && song.site);
            platforms = Array.isArray(payload.platforms) ? payload.platforms : [];
            errors = {};
            (Array.isArray(payload.errors) ? payload.errors : []).forEach((item) => {
                errors[item.key] = item.message;
            });
            searched = true;

            // 本次搜索没有出现的平台不必占位
            platforms = platforms.filter((platform) => songs.some((song) => song.site === platform.key) || errors[platform.key]);

            renderOverview(payload);
            renderList();

            if (songs.length === 0) {
                setStatus(
                    Object.keys(errors).length > 0
                        ? '所有平台都没有返回结果，失败原因见下方各平台说明。'
                        : '没有找到匹配的歌曲，换个关键词或勾选更多平台试试。',
                    Object.keys(errors).length > 0 ? 'error' : 'ok',
                );
            }
        } catch (error) {
            resetResults();
            renderOverview({ total: 0, platforms: [] });
            renderList();
            setStatus(error instanceof Error ? error.message : '搜索失败，请稍后重试。');
        } finally {
            setBusy(false);
        }
    };

    const play = async (button) => {
        const song = songs.find((item) => item.key === button.dataset.playKey);

        if (! song) {
            return;
        }

        button.disabled = true;
        button.textContent = '解析中…';

        try {
            const payload = await postJson(playEndpoint, { site: song.site, id: song.id });

            playingKey = song.key;

            playerName.textContent = song.name;
            playerArtist.textContent = [song.artist, song.album].filter(Boolean).join(' · ');
            playerMeta.textContent = [
                song.site_label,
                payload.bitrate > 0 ? `${payload.bitrate} kbps` : '',
                payload.size_text || '',
            ].filter(Boolean).join(' · ');
            playerTip.textContent = '';
            playerCard.classList.remove('hidden');

            // 音频地址是签名的站内代理，直接交给原生控件；确实要试听，因此这里尝试自动播放
            audio.src = payload.url;

            // 重绘后原按钮已被替换，不要再改它
            renderList();

            try {
                await audio.play();
            } catch {
                playerTip.textContent = '浏览器拦截了自动播放，点一下上面的播放按钮即可。';
            }
        } catch (error) {
            toast(error instanceof Error ? error.message : '解析试听地址失败', 'error');
            button.textContent = '试听';
            button.disabled = false;
        }
    };

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-play-key]');

        if (button && ! button.disabled) {
            void play(button);
        }
    });

    // 签名过期或平台拒绝时原生控件只会静默失败，这里补一句可操作的提示
    audio.addEventListener('error', () => {
        if (audio.getAttribute('src')) {
            playerTip.textContent = '试听地址已失效或平台拒绝访问，重新点一次「试听」获取新地址。';
        }
    });

    runButton.addEventListener('click', () => void runSearch());

    keywordInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            void runSearch();
        }
    });

    renderList();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
