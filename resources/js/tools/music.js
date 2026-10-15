import { initTabs, initToolkit, postJson, toast } from './shared.js';

/**
 * 音乐搜索：跨平台搜歌、按平台分标签页展示、站内试听。
 *
 * 标签页沿用全站统一的约定（容器 [data-tabs]、按钮 data-tab、面板 data-panel），
 * 切换由 shared.js 的 initTabs() 以文档级事件委托完成，因此标签与面板都可以是搜索后动态生成的。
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
const COUNT_CLASS = 'ml-1.5 text-xs font-normal text-slate-400';

function init() {
    const root = document.getElementById('music-tool');

    if (! root) {
        return;
    }

    initToolkit();
    initTabs();

    if (root.dataset.enabled !== '1') {
        return;
    }

    const searchEndpoint = root.dataset.endpoint;
    const playEndpoint = root.dataset.playEndpoint;
    const keywordInput = root.querySelector('#music-keyword');
    const runButton = root.querySelector('#music-run');
    const empty = root.querySelector('#music-empty');
    const status = root.querySelector('#music-status');
    const summary = root.querySelector('#music-summary');
    const resultsBox = root.querySelector('#music-results');
    const tabsBar = root.querySelector('#music-tabs');
    const panelsBox = root.querySelector('#music-panels');
    const playerCard = root.querySelector('#music-player-card');
    const audio = root.querySelector('#music-audio');
    const playerName = root.querySelector('#music-player-name');
    const playerArtist = root.querySelector('#music-player-artist');
    const playerMeta = root.querySelector('#music-player-meta');
    const playerTip = root.querySelector('#music-player-tip');

    if (! searchEndpoint || ! playEndpoint || ! keywordInput || ! runButton || ! resultsBox || ! tabsBar || ! panelsBox || ! audio) {
        return;
    }

    let songs = [];
    let platforms = [];
    let errors = {};
    let activeSite = '';
    let playingKey = '';
    let searched = false;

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

    const renderPanel = (platform, rows, error, active) => {
        const body = el('ul', 'divide-y divide-slate-100');

        if (error) {
            body.append(el('li', 'py-2.5 text-sm text-rose-500', `解析失败：${error}`));
        } else if (rows.length === 0) {
            body.append(el('li', 'py-3 text-sm text-slate-400', '这个平台没有匹配的结果。'));
        } else {
            rows.forEach((song) => body.append(renderRow(song)));
        }

        const panel = el('div', active ? '' : 'hidden', body);
        panel.dataset.panel = platform.key;

        return panel;
    };

    const renderResults = () => {
        empty.classList.toggle('hidden', searched);
        tabsBar.replaceChildren();
        panelsBox.replaceChildren();

        if (! searched) {
            resultsBox.classList.add('hidden');

            return;
        }

        // 本次没有出结果的平台不单独占一个标签；都没结果时仍然全列出来，让用户看到失败原因
        let visible = platforms.filter((platform) => (
            songs.some((song) => song.site === platform.key) || errors[platform.key]
        ));

        if (visible.length === 0) {
            visible = platforms;
        }

        if (visible.length === 0) {
            resultsBox.classList.add('hidden');

            return;
        }

        resultsBox.classList.remove('hidden');

        if (! visible.some((platform) => platform.key === activeSite)) {
            activeSite = visible[0].key;
        }

        visible.forEach((platform) => {
            const rows = songs.filter((song) => song.site === platform.key);
            const active = platform.key === activeSite;

            const tab = el(
                'button',
                active ? 'tool-tab tool-tab-active' : 'tool-tab',
                platform.label,
                el('span', COUNT_CLASS, `${rows.length} 首`),
                platform.playable ? null : el('span', COUNT_CLASS, '仅搜索'),
            );
            tab.type = 'button';
            tab.dataset.tab = platform.key;
            tabsBar.append(tab);

            panelsBox.append(renderPanel(platform, rows, errors[platform.key], active));
        });
    };

    const renderOverview = (payload) => {
        summary.replaceChildren();

        const total = Number(payload.total ?? 0);

        if (total === 0) {
            return;
        }

        const hit = (Array.isArray(payload.platforms) ? payload.platforms : [])
            .filter((item) => Number(item.count ?? 0) > 0).length;

        summary.append(el('span', PILL_CLASS, `共 ${total} 首 · ${hit} 个平台`));
    };

    const resetResults = () => {
        songs = [];
        platforms = [];
        errors = {};
        activeSite = '';
        searched = false;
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
            // 每次搜索都从第一个有结果的平台开始看
            activeSite = '';
            searched = true;

            renderOverview(payload);
            renderResults();

            if (songs.length === 0) {
                setStatus(
                    Object.keys(errors).length > 0
                        ? '所有平台都没有返回结果，失败原因见下方各平台标签页。'
                        : '没有找到匹配的歌曲，换个关键词或勾选更多平台试试。',
                    Object.keys(errors).length > 0 ? 'error' : 'ok',
                );
            }
        } catch (error) {
            resetResults();
            renderOverview({ total: 0 });
            renderResults();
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

            // 重绘后原按钮已被替换，不要再改它；activeSite 有记录，所在标签页不会被切走
            renderResults();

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

    // 试听按钮是动态生成的，用事件委托绑定在面板容器上
    panelsBox.addEventListener('click', (event) => {
        const button = event.target.closest('[data-play-key]');

        if (button && ! button.disabled) {
            void play(button);
        }
    });

    // 自己记一份当前标签，重绘（例如点了试听）后才不会跳回第一个平台
    tabsBar.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-tab]');

        if (tab) {
            activeSite = tab.dataset.tab;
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

    renderResults();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
