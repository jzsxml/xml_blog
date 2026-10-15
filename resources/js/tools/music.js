import { initToolkit, postJson, toast } from './shared.js';

/**
 * 音乐搜索：跨平台搜歌 + 站内试听。
 *
 * 歌名、歌手、专辑都来自外部平台，一律用 textContent 写入 DOM；
 * 不要图省事用 innerHTML 拼接，否则平台返回的内容里带上标签就会被执行。
 */

/** 建节点的小工具：el('p', 'class', '文本' | 节点) */
const el = (tag, className, ...children) => {
    const node = document.createElement(tag);

    if (className) {
        node.className = className;
    }

    children.forEach((child) => {
        node.append(child instanceof Node ? child : document.createTextNode(String(child)));
    });

    return node;
};

const TAG_CLASS = 'shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500';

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
    let playingKey = '';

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

    const renderSummary = (platforms) => {
        summary.replaceChildren(...platforms.map((item) => el(
            'span',
            TAG_CLASS,
            `${item.label} ${item.count}`,
        )));
    };

    const renderSongs = () => {
        empty.classList.toggle('hidden', songs.length > 0);

        list.replaceChildren(...songs.map((song) => {
            // 平台只提供搜索（例如当前的网易云）时不给试听入口，避免点了必然失败
            let action;

            if (song.playable) {
                action = el('button', 'tool-chip shrink-0', song.key === playingKey ? '播放中' : '试听');
                action.type = 'button';
                action.dataset.playKey = song.key;
            } else {
                action = el('span', 'shrink-0 text-[11px] text-slate-300', '仅搜索');
            }

            const subtitle = [song.artist, song.album].filter(Boolean).join(' · ') || '未知歌手';

            return el(
                'li',
                'flex items-center gap-3 py-2.5',
                el('span', TAG_CLASS, song.site_label),
                el(
                    'div',
                    'min-w-0 flex-1',
                    el('p', 'truncate text-sm font-medium text-slate-700', song.name),
                    el('p', 'truncate text-xs text-slate-400', subtitle),
                ),
                action,
            );
        }));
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

            songs = Array.isArray(payload.songs) ? payload.songs : [];
            renderSummary(Array.isArray(payload.platforms) ? payload.platforms : []);
            renderSongs();

            const failures = (Array.isArray(payload.errors) ? payload.errors : [])
                .map((item) => `${item.label}：${item.message}`);

            if (failures.length > 0) {
                setStatus(`部分平台没有返回结果 —— ${failures.join('；')}`);
            } else if (songs.length === 0) {
                setStatus('没有找到匹配的歌曲，换个关键词或勾选更多平台试试。', 'ok');
            }
        } catch (error) {
            songs = [];
            renderSummary([]);
            renderSongs();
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
            renderSongs();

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

    renderSongs();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
