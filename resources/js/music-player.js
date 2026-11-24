/**
 * 音乐盒播放器。
 *
 * 播放器挂在 <body> 上、位于页面容器之外：切换页面时只替换页面容器，
 * 这里的 <audio> 元素不会被销毁，因此播放不会中断（配合 pjax.js）。
 * 页面切换时若面板处于展开状态，会自动收成左下角的迷你条继续播放。
 */
const STORAGE_KEY = 'music-box:state';
const POSITION_KEY = 'music-box:position';
const EDGE_MARGIN = 12;
const RATES = [1, 1.25, 1.5, 2, 0.75];
const LOOP_MODES = [
    { key: 'list', label: '列表循环' },
    { key: 'single', label: '单曲循环' },
    { key: 'shuffle', label: '随机播放' },
];

function formatTime(seconds) {
    if (!Number.isFinite(seconds) || seconds < 0) {
        return '00:00';
    }

    const total = Math.floor(seconds);
    const minutes = Math.floor(total / 60);
    const rest = total % 60;

    return `${String(minutes).padStart(2, '0')}:${String(rest).padStart(2, '0')}`;
}

function readState() {
    try {
        return JSON.parse(window.localStorage.getItem(STORAGE_KEY) || '{}') || {};
    } catch {
        return {};
    }
}

/** 播放器的自定义位置（拖到哪儿就停在哪儿） */
function readPosition() {
    try {
        const raw = JSON.parse(window.localStorage.getItem(POSITION_KEY) || 'null');

        if (raw && Number.isFinite(raw.left) && Number.isFinite(raw.top)) {
            return { left: raw.left, top: raw.top };
        }
    } catch {
        // 忽略损坏的数据
    }

    return null;
}

function initMusicPlayer() {
    const root = document.querySelector('[data-mb]');
    const dataNode = document.getElementById('music-box-tracks');

    if (!root || !dataNode) {
        return;
    }

    let tracks = [];

    try {
        tracks = JSON.parse(dataNode.textContent || '[]');
    } catch {
        tracks = [];
    }

    if (!Array.isArray(tracks) || tracks.length === 0) {
        return;
    }

    const audio = root.querySelector('#mb-audio');
    const launcher = root.querySelector('[data-mb-open]');
    const mini = root.querySelector('[data-mb-mini]');
    const panel = root.querySelector('[data-mb-panel]');
    const minimal = root.querySelector('[data-mb-minimal]');

    if (!audio || !mini || !panel) {
        return;
    }

    const pick = (selector, scope = root) => Array.from(scope.querySelectorAll(selector));
    const miniCover = mini.querySelector('[data-mb-mini-cover]');
    const miniPlaceholder = mini.querySelector('[data-mb-mini-placeholder]');
    const miniTitle = mini.querySelector('[data-mb-mini-title]');
    const miniArtist = mini.querySelector('[data-mb-mini-artist]');
    const miniProgress = mini.querySelector('[data-mb-mini-progress]');
    const miniKnob = mini.querySelector('[data-mb-mini-knob]');
    const miniCurrent = mini.querySelector('[data-mb-mini-current]');
    const miniDuration = mini.querySelector('[data-mb-mini-duration]');
    const miniTimeline = mini.querySelector('[data-mb-mini-seek]');
    const dragHandle = mini.querySelector('[data-mb-drag]');
    const spinner = mini.querySelector('[data-mb-spin]');
    const minimalTitle = minimal?.querySelector('[data-mb-minimal-title]') ?? null;
    const minimalDragHandle = minimal?.querySelector('[data-mb-drag]') ?? null;
    const cover = panel.querySelector('[data-mb-cover]');
    const coverPlaceholder = panel.querySelector('[data-mb-cover-placeholder]');
    const titleNode = panel.querySelector('[data-mb-title]');
    const artistNode = panel.querySelector('[data-mb-artist]');
    const seek = panel.querySelector('[data-mb-seek]');
    const currentNode = panel.querySelector('[data-mb-current]');
    const durationNode = panel.querySelector('[data-mb-duration]');
    const rateNode = panel.querySelector('[data-mb-rate]');
    const shuffleButton = panel.querySelector('[data-mb-shuffle]');

    const saved = readState();

    let index = -1;
    let mode = 'hidden';
    let loopMode = 'list';
    let seeking = false;
    let moved = false; // 播放器是否被拖动过（自定义位置）

    if (Number.isInteger(saved.index) && saved.index >= 0 && saved.index < tracks.length) {
        index = saved.index;
    }

    if (LOOP_MODES.some((item) => item.key === saved.loopMode)) {
        loopMode = saved.loopMode;
    }

    /* ------------------------------------------------------------------ 状态 */

    function setMode(next) {
        // closed：彻底关闭整个播放器（含启动按钮）；hidden：仅显示启动按钮
        const valid = ['panel', 'mini', 'minimal', 'hidden', 'closed'];
        mode = valid.includes(next) ? next : 'hidden';

        root.dataset.mbMode = mode;

        launcher.classList.toggle('hidden', mode !== 'hidden');
        mini.classList.toggle('hidden', mode !== 'mini');
        panel.classList.toggle('hidden', mode !== 'panel');
        minimal?.classList.toggle('hidden', mode !== 'minimal');

        // 面板与迷你条高度不同，切换后把自定义位置重新约束进视口
        if (moved) {
            const rect = root.getBoundingClientRect();

            applyPosition(rect.left, rect.top);
        }

        persist();
    }

    function persist(playing = !audio.paused) {
        try {
            window.localStorage.setItem(
                STORAGE_KEY,
                JSON.stringify({
                    index,
                    mode,
                    loopMode,
                    playing,
                    position: Number.isFinite(audio.currentTime) ? audio.currentTime : 0,
                    volume: audio.volume,
                    muted: audio.muted,
                    rate: audio.playbackRate,
                }),
            );
        } catch {
            // 隐私模式下 localStorage 可能不可用，忽略即可
        }
    }

    /* ------------------------------------------------------------------ 渲染 */

    function renderTrack() {
        const track = tracks[index];

        if (!track) {
            return;
        }

        // 迷你条
        if (track.cover) {
            miniCover.src = track.cover;
            miniCover.classList.remove('hidden');
            miniPlaceholder.classList.add('hidden');
        } else {
            miniCover.classList.add('hidden');
            miniPlaceholder.classList.remove('hidden');
        }

        miniTitle.textContent = track.title;
        miniArtist.textContent = track.artist || '未知歌手';

        if (minimalTitle) {
            minimalTitle.textContent = track.title;
        }

        // 面板
        if (track.cover) {
            cover.src = track.cover;
            cover.classList.remove('hidden');
            coverPlaceholder.classList.add('hidden');
        } else {
            cover.classList.add('hidden');
            coverPlaceholder.classList.remove('hidden');
        }

        titleNode.textContent = track.title;
        artistNode.textContent = track.artist || '未知歌手';
        durationNode.textContent = track.duration_text || formatTime(track.duration || 0);

        // 列表高亮
        pick('[data-mb-track]').forEach((item) => {
            const active = Number(item.dataset.mbTrack) === track.id;

            item.classList.toggle('bg-indigo-50', active);
            item.classList.toggle('text-indigo-600', active);
        });

        updateMediaSession(track);
        syncPageState();
    }

    function renderPlaying() {
        const playing = !audio.paused && !audio.ended;

        pick('[data-mb-icon-play]').forEach((icon) => icon.classList.toggle('hidden', playing));
        pick('[data-mb-icon-pause]').forEach((icon) => icon.classList.toggle('hidden', !playing));

        if (spinner) {
            spinner.classList.toggle('hidden', !playing);
        }

        pick('[data-mb-minimal-play]').forEach((icon) => icon.classList.toggle('hidden', playing));
        pick('[data-mb-minimal-pause]').forEach((icon) => icon.classList.toggle('hidden', !playing));

        syncPageState();
    }

    /**
     * 同步前台列表页（/music）上的播放入口：高亮当前曲目、按钮在「播放 / 暂停」之间切换。
     */
    function syncPageState() {
        const track = tracks[index] ?? null;
        const playing = !audio.paused && !audio.ended;

        document.querySelectorAll('[data-music-row]').forEach((row) => {
            const active = track !== null && String(row.dataset.musicRow) === String(track.id);

            row.classList.toggle('border-indigo-300', active);
            row.classList.toggle('bg-indigo-50/60', active);
            row.classList.toggle('shadow-md', active && playing);

            const badge = row.querySelector('[data-music-badge]');

            if (badge) {
                badge.classList.toggle('hidden', !(active && playing));
                badge.classList.toggle('inline-flex', active && playing);
            }
        });

        document.querySelectorAll('[data-music-cover]').forEach((button) => {
            const active = track !== null && String(button.dataset.musicPlay) === String(track.id);

            button.classList.toggle('ring-2', active);
            button.classList.toggle('ring-indigo-500', active);

            const nowPlaying = button.querySelector('[data-music-now-playing]');
            const overlay = button.querySelector('[data-music-cover-overlay]');
            const iconPlay = button.querySelector('[data-music-icon-play]');
            const iconPause = button.querySelector('[data-music-icon-pause]');

            if (nowPlaying) {
                nowPlaying.classList.toggle('hidden', !(active && playing));
                nowPlaying.classList.toggle('flex', active && playing);
            }

            if (overlay && iconPlay && iconPause) {
                const showPause = active && playing;

                overlay.classList.toggle('opacity-100', showPause);
                overlay.classList.toggle('opacity-0', !showPause);
                iconPlay.classList.toggle('hidden', showPause);
                iconPause.classList.toggle('hidden', !showPause);
            }
        });

        document.querySelectorAll('[data-music-play]').forEach((button) => {
            const label = button.querySelector('[data-music-label]');

            if (!label) {
                return;
            }

            const active = track !== null && String(button.dataset.musicPlay) === String(track.id);

            label.textContent = active && playing ? '暂停' : '播放';
            button.classList.toggle('border-indigo-300', active);
            button.classList.toggle('text-indigo-600', active);
            button.classList.toggle('bg-indigo-50', active);
        });
    }

    /** 迷你条时间轴的进度与滑块位置（0 - 100） */
    function setMiniPercent(percent) {
        const clamped = Math.min(100, Math.max(0, Number.isFinite(percent) ? percent : 0));

        if (miniProgress) {
            miniProgress.style.width = `${clamped}%`;
        }

        if (miniKnob) {
            miniKnob.style.left = `${clamped}%`;
        }
    }

    function renderProgress() {
        const duration = Number.isFinite(audio.duration) && audio.duration > 0
            ? audio.duration
            : (tracks[index]?.duration || 0);

        const percent = duration > 0 ? (audio.currentTime / duration) * 100 : 0;
        const durationText = duration > 0
            ? formatTime(duration)
            : (tracks[index]?.duration_text || '00:00');

        currentNode.textContent = formatTime(audio.currentTime);
        durationNode.textContent = durationText;

        if (miniCurrent) {
            miniCurrent.textContent = formatTime(audio.currentTime);
        }

        if (miniDuration) {
            miniDuration.textContent = durationText;
        }

        if (!seeking) {
            seek.value = String(Math.round(percent * 10));
            setMiniPercent(percent);
        }

        if ('mediaSession' in navigator && duration > 0) {
            try {
                navigator.mediaSession.setPositionState({
                    duration,
                    position: Math.min(audio.currentTime, duration),
                    playbackRate: audio.playbackRate,
                });
            } catch {
                // 部分浏览器不支持 setPositionState
            }
        }
    }

    function renderLoop() {
        const mode = LOOP_MODES.find((item) => item.key === loopMode) ?? LOOP_MODES[0];

        pick('[data-mb-loop-label]').forEach((label) => {
            label.textContent = mode.label;
        });

        pick('[data-mb-loop]').forEach((button) => {
            button.classList.toggle('text-indigo-600', loopMode !== 'list');
        });

        shuffleButton?.classList.toggle('text-indigo-600', loopMode === 'shuffle');
    }

    function renderVolume() {
        const muted = audio.muted || audio.volume === 0;

        pick('[data-mb-icon-volume]').forEach((icon) => icon.classList.toggle('hidden', muted));
        pick('[data-mb-icon-muted]').forEach((icon) => icon.classList.toggle('hidden', !muted));

        pick('[data-mb-volume]').forEach((slider) => {
            if (document.activeElement !== slider) {
                slider.value = String(Math.round(audio.volume * 100));
            }
        });
    }

    /* ------------------------------------------------------------------ 播放控制 */

    function load(target, { autoplay = true, position = 0 } = {}) {
        if (target < 0 || target >= tracks.length) {
            return;
        }

        const previousIndex = index;

        index = target;

        const track = tracks[index];

        audio.src = track.src;
        audio.currentTime = 0;
        audio.load();

        renderTrack();
        renderProgress();

        const startAt = () => {
            if (position > 0 && Number.isFinite(audio.duration) && position < audio.duration) {
                try {
                    audio.currentTime = position;
                } catch {
                    // 部分浏览器在元数据就绪前设置会抛错，忽略
                }
            }
        };

        audio.addEventListener('loadedmetadata', startAt, { once: true });

        if (autoplay) {
            play();

            // 开始播放一首新曲目时，通知后端累加播放量并刷新页面上的计数
            if (previousIndex !== target) {
                recordPlay(track);
            }
        } else {
            renderPlaying();
            persist(false);
        }
    }

    /**
     * 上报一次播放：累加播放量并把最新计数写回前台列表（/music）。
     */
    function recordPlay(track) {
        if (!track || !track.play_url) {
            return;
        }

        fetch(track.play_url, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then((response) => (response.ok ? response.json() : null))
            .then((data) => {
                if (!data || data.text == null) {
                    return;
                }

                document.querySelectorAll(`[data-music-plays="${track.id}"]`).forEach((el) => {
                    el.textContent = data.text;
                });
            })
            .catch(() => {
                // 计数失败不影响播放
            });
    }

    function play() {
        if (index < 0) {
            load(0, { autoplay: true });

            return;
        }

        const attempt = audio.play();

        if (attempt && typeof attempt.catch === 'function') {
            attempt.catch(() => {
                // 浏览器自动播放策略可能拒绝，此时保持暂停状态即可
                renderPlaying();
            });
        }
    }

    function pause() {
        audio.pause();
    }

    function toggle() {
        if (audio.paused) {
            play();
        } else {
            pause();
        }
    }

    function step(offset) {
        if (tracks.length === 0) {
            return;
        }

        if (loopMode === 'shuffle' && tracks.length > 1) {
            let next = index;

            while (next === index) {
                next = Math.floor(Math.random() * tracks.length);
            }

            load(next);

            return;
        }

        load((index + offset + tracks.length) % tracks.length);
    }

    function playId(id) {
        const target = tracks.findIndex((track) => String(track.id) === String(id));

        if (target < 0) {
            return;
        }

        if (target === index && !audio.paused) {
            pause();

            return;
        }

        load(target);

        // 页面上点播时收成迷你条，避免遮挡内容（关闭 / 隐藏态都可唤起）
        if (mode === 'hidden' || mode === 'closed') {
            setMode('mini');
        }
    }

    /* ------------------------------------------------------------------ 事件绑定 */

    pick('[data-mb-play]').forEach((button) => button.addEventListener('click', toggle));
    pick('[data-mb-prev]').forEach((button) => button.addEventListener('click', () => step(-1)));
    pick('[data-mb-next]').forEach((button) => button.addEventListener('click', () => step(1)));

    launcher?.addEventListener('click', () => setMode('panel'));
    mini.querySelector('[data-mb-expand]')?.addEventListener('click', () => setMode('panel'));
    panel.querySelector('[data-mb-minimize]')?.addEventListener('click', () => setMode('mini'));
    panel.querySelector('[data-mb-close]')?.addEventListener('click', () => {
        pause();
        setMode('closed');
    });

    // 迷你条 → 极简态；极简态点击展开回迷你条
    mini.querySelector('[data-mb-minimize-mini]')?.addEventListener('click', () => setMode('minimal'));
    minimal?.querySelector('[data-mb-expand-mini]')?.addEventListener('click', () => setMode('mini'));

    // 关闭：暂停并彻底关闭整个播放器（迷你条与极简态都可关闭）
    pick('[data-mb-close-mini]').forEach((button) => button.addEventListener('click', () => {
        pause();
        setMode('closed');
    }));

    pick('[data-mb-loop]').forEach((button) => button.addEventListener('click', () => {
        const position = LOOP_MODES.findIndex((item) => item.key === loopMode);

        loopMode = LOOP_MODES[(position + 1) % LOOP_MODES.length].key;
        renderLoop();
        persist();
    }));

    shuffleButton?.addEventListener('click', () => {
        loopMode = loopMode === 'shuffle' ? 'list' : 'shuffle';
        renderLoop();
        persist();
    });

    if (rateNode) {
        rateNode.addEventListener('click', () => {
            const position = RATES.indexOf(audio.playbackRate);

            audio.playbackRate = RATES[(position + 1) % RATES.length];
            rateNode.textContent = `${audio.playbackRate.toFixed(2).replace(/0$/, '')}×`;
            persist();
        });
    }

    pick('[data-mb-volume]').forEach((slider) => {
        slider.addEventListener('input', () => {
            audio.volume = Math.min(1, Math.max(0, Number(slider.value) / 100));
            audio.muted = audio.volume === 0;
            renderVolume();
            persist();
        });
    });

    pick('[data-mb-mute]').forEach((button) => button.addEventListener('click', () => {
        audio.muted = !audio.muted;

        if (!audio.muted && audio.volume === 0) {
            audio.volume = 0.8;
        }

        renderVolume();
        persist();
    }));

    if (seek) {
        seek.addEventListener('input', () => {
            seeking = true;

            const duration = Number.isFinite(audio.duration) ? audio.duration : 0;

            if (duration > 0) {
                currentNode.textContent = formatTime((Number(seek.value) / 1000) * duration);
            }

            if (miniCurrent && duration > 0) {
                miniCurrent.textContent = formatTime((Number(seek.value) / 1000) * duration);
            }

            setMiniPercent(Number(seek.value) / 10);
        });

        const applySeek = () => {
            const duration = Number.isFinite(audio.duration) ? audio.duration : 0;

            if (duration > 0) {
                audio.currentTime = (Number(seek.value) / 1000) * duration;
            }

            seeking = false;
            persist();
        };

        seek.addEventListener('change', applySeek);
        seek.addEventListener('pointerup', applySeek);
    }

    /* ------------------------------------------------------------------ 拖动位置 */

    function savePosition(position) {
        try {
            window.localStorage.setItem(POSITION_KEY, JSON.stringify(position));
        } catch {
            // 隐私模式下无法写入，忽略即可
        }
    }

    /** 把播放器放到指定位置，并限制在视口内（save=false 时只挪动，拖动过程中避免频繁写入） */
    function applyPosition(left, top, save = true) {
        root.classList.remove('bottom-5', 'left-5');

        const rect = root.getBoundingClientRect();
        const maxLeft = Math.max(EDGE_MARGIN, window.innerWidth - rect.width - EDGE_MARGIN);
        const maxTop = Math.max(EDGE_MARGIN, window.innerHeight - rect.height - EDGE_MARGIN);
        const next = {
            left: Math.round(Math.min(Math.max(EDGE_MARGIN, left), maxLeft)),
            top: Math.round(Math.min(Math.max(EDGE_MARGIN, top), maxTop)),
        };

        root.style.left = `${next.left}px`;
        root.style.top = `${next.top}px`;
        moved = true;

        if (save) {
            savePosition(next);
        }
    }

    /** 回到默认位置（左下角） */
    function resetPosition() {
        try {
            window.localStorage.removeItem(POSITION_KEY);
        } catch {
            // 忽略
        }

        root.style.left = '';
        root.style.top = '';
        root.classList.add('bottom-5', 'left-5');
        moved = false;
    }

    function startDrag(event) {
        if (event.button !== undefined && event.button !== 0) {
            return;
        }

        // 按钮、输入框、时间轴上按下时不拖动
        if (event.target.closest('button, input, a, [data-mb-nodrag]')) {
            return;
        }

        event.preventDefault();

        const rect = root.getBoundingClientRect();
        const originLeft = rect.left;
        const originTop = rect.top;
        const startX = event.clientX;
        const startY = event.clientY;

        root.classList.remove('bottom-5', 'left-5');
        root.style.left = `${originLeft}px`;
        root.style.top = `${originTop}px`;
        root.dataset.mbDragging = '1';

        const move = (moveEvent) => {
            // 拖动过程中只更新位置，松手时再写入 localStorage
            applyPosition(originLeft + moveEvent.clientX - startX, originTop + moveEvent.clientY - startY, false);
        };

        const end = () => {
            document.removeEventListener('pointermove', move);
            document.removeEventListener('pointerup', end);
            document.removeEventListener('pointercancel', end);
            delete root.dataset.mbDragging;

            savePosition({
                left: Number.parseFloat(root.style.left) || 0,
                top: Number.parseFloat(root.style.top) || 0,
            });

            persist();
        };

        document.addEventListener('pointermove', move);
        document.addEventListener('pointerup', end);
        document.addEventListener('pointercancel', end);
    }

    // 迷你条 / 极简条任意空白处（含拖动手柄）按住即可移动
    mini.addEventListener('pointerdown', startDrag);
    minimal?.addEventListener('pointerdown', startDrag);

    if (dragHandle) {
        dragHandle.addEventListener('dblclick', (event) => {
            event.preventDefault();
            resetPosition();
        });

        // 键盘也能挪动：方向键 10px，按住 Shift 为 40px
        dragHandle.addEventListener('keydown', (event) => {
            const offset = event.shiftKey ? 40 : 10;
            const delta = {
                ArrowLeft: [-offset, 0],
                ArrowRight: [offset, 0],
                ArrowUp: [0, -offset],
                ArrowDown: [0, offset],
            }[event.key];

            if (!delta) {
                return;
            }

            event.preventDefault();

            const rect = root.getBoundingClientRect();

            applyPosition(rect.left + delta[0], rect.top + delta[1]);
        });
    }

    if (minimalDragHandle) {
        minimalDragHandle.addEventListener('dblclick', (event) => {
            event.preventDefault();
            resetPosition();
        });

        minimalDragHandle.addEventListener('keydown', (event) => {
            const offset = event.shiftKey ? 40 : 10;
            const delta = {
                ArrowLeft: [-offset, 0],
                ArrowRight: [offset, 0],
                ArrowUp: [0, -offset],
                ArrowDown: [0, offset],
            }[event.key];

            if (!delta) {
                return;
            }

            event.preventDefault();

            const rect = root.getBoundingClientRect();

            applyPosition(rect.left + delta[0], rect.top + delta[1]);
        });
    }

    /* ------------------------------------------------------------------ 迷你时间轴 */

    if (miniTimeline) {
        const applyTimeline = (event) => {
            const rect = miniTimeline.getBoundingClientRect();

            if (rect.width <= 0) {
                return;
            }

            const percent = Math.min(100, Math.max(0, ((event.clientX - rect.left) / rect.width) * 100));
            const duration = Number.isFinite(audio.duration) && audio.duration > 0
                ? audio.duration
                : (tracks[index]?.duration || 0);

            setMiniPercent(percent);

            if (duration > 0) {
                const time = (percent / 100) * duration;

                currentNode.textContent = formatTime(time);

                if (miniCurrent) {
                    miniCurrent.textContent = formatTime(time);
                }

                audio.currentTime = time;
            }

            if (!seeking) {
                seek.value = String(Math.round(percent * 10));
            }
        };

        miniTimeline.addEventListener('pointerdown', (event) => {
            if (event.button !== undefined && event.button !== 0) {
                return;
            }

            event.preventDefault();

            seeking = true;

            if (miniTimeline.setPointerCapture) {
                miniTimeline.setPointerCapture(event.pointerId);
            }

            applyTimeline(event);

            const move = (moveEvent) => applyTimeline(moveEvent);

            const end = () => {
                seeking = false;
                miniTimeline.removeEventListener('pointermove', move);
                miniTimeline.removeEventListener('pointerup', end);
                miniTimeline.removeEventListener('pointercancel', end);
                persist();
            };

            miniTimeline.addEventListener('pointermove', move);
            miniTimeline.addEventListener('pointerup', end);
            miniTimeline.addEventListener('pointercancel', end);
        });

        // 时间轴聚焦后：左右方向键快退 / 快进 5 秒
        miniTimeline.addEventListener('keydown', (event) => {
            if (index < 0 || (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight')) {
                return;
            }

            event.preventDefault();

            const duration = Number.isFinite(audio.duration) && audio.duration > 0 ? audio.duration : 0;
            const target = audio.currentTime + (event.key === 'ArrowRight' ? 5 : -5);

            audio.currentTime = Math.min(duration || Number.MAX_SAFE_INTEGER, Math.max(0, target));
            persist();
        });
    }

    // 窗口尺寸变化后保证播放器仍在视口内
    window.addEventListener('resize', () => {
        if (!moved) {
            return;
        }

        const rect = root.getBoundingClientRect();

        applyPosition(rect.left, rect.top);
    });

    pick('[data-mb-track]').forEach((item) => item.addEventListener('click', () => {
        playId(item.dataset.mbTrack);
    }));

    pick('[data-mb-play-all]').forEach((button) => button.addEventListener('click', () => {
        load(0);
    }));

    // 前台列表页的播放按钮（页面切换后依然有效，事件挂在 document 上）
    document.addEventListener('click', (event) => {
        const playAll = event.target.closest('[data-music-play-all]');

        if (playAll) {
            load(0);
            setMode('mini');

            return;
        }

        const trigger = event.target.closest('[data-music-play]');

        if (trigger) {
            playId(trigger.dataset.musicPlay);
        }
    });

    // 快捷键：空格播放 / 暂停，左右方向键快退快进
    document.addEventListener('keydown', (event) => {
        const tag = (event.target?.tagName || '').toLowerCase();

        if (tag === 'input' || tag === 'textarea' || tag === 'select' || event.target?.isContentEditable) {
            return;
        }

        if (event.code === 'Space') {
            event.preventDefault();
            toggle();
        } else if (event.code === 'ArrowRight' && event.altKey) {
            step(1);
        } else if (event.code === 'ArrowLeft' && event.altKey) {
            step(-1);
        }
    });

    /* ------------------------------------------------------------------ 音频事件 */

    audio.addEventListener('play', () => {
        renderPlaying();
        persist(true);
    });

    audio.addEventListener('pause', () => {
        renderPlaying();
        persist(false);
    });

    audio.addEventListener('waiting', () => spinner?.classList.remove('hidden'));
    audio.addEventListener('playing', () => renderPlaying());

    audio.addEventListener('timeupdate', () => {
        renderProgress();
        throttledPersist();
    });

    audio.addEventListener('loadedmetadata', () => {
        renderProgress();

        if (tracks[index] && Number.isFinite(audio.duration) && audio.duration > 0) {
            tracks[index].duration = audio.duration;
        }
    });

    audio.addEventListener('ended', () => {
        if (loopMode === 'single') {
            audio.currentTime = 0;
            play();

            return;
        }

        step(1);
    });

    audio.addEventListener('error', () => {
        if (index >= 0) {
            miniArtist.textContent = '播放失败，试试下一首';
        }
    });

    let persistTimer = null;

    function throttledPersist() {
        if (persistTimer !== null) {
            return;
        }

        persistTimer = window.setTimeout(() => {
            persistTimer = null;
            persist();
        }, 2000);
    }

    /* ------------------------------------------------------------------ 系统媒体控制 */

    function updateMediaSession(track) {
        if (!('mediaSession' in navigator)) {
            return;
        }

        try {
            navigator.mediaSession.metadata = new window.MediaMetadata({
                title: track.title,
                artist: track.artist || '未知歌手',
                album: '音乐盒',
                artwork: track.cover ? [{ src: track.cover, sizes: '512x512', type: 'image/png' }] : [],
            });
        } catch {
            // 不支持时忽略
        }
    }

    if ('mediaSession' in navigator) {
        const actions = {
            play: () => play(),
            pause: () => pause(),
            previoustrack: () => step(-1),
            nexttrack: () => step(1),
            stop: () => pause(),
        };

        Object.entries(actions).forEach(([action, handler]) => {
            try {
                navigator.mediaSession.setActionHandler(action, handler);
            } catch {
                // 部分动作不被支持，忽略
            }
        });
    }

    /* ------------------------------------------------------------------ 初始化 / 恢复 */

    audio.volume = Number.isFinite(saved.volume) ? Math.min(1, Math.max(0, saved.volume)) : 0.8;
    audio.muted = Boolean(saved.muted);
    audio.playbackRate = RATES.includes(saved.rate) ? saved.rate : 1;

    if (rateNode) {
        rateNode.textContent = `${audio.playbackRate.toFixed(2).replace(/0$/, '')}×`;
    }

    renderVolume();
    renderLoop();

    if (index >= 0) {
        load(index, { autoplay: false, position: Number(saved.position) || 0 });

        // 刷新页面后若此前正在播放，尝试续播（受浏览器自动播放策略限制，可能被拒绝）
        if (saved.playing) {
            play();
        }

        setMode(['panel', 'mini', 'minimal', 'closed'].includes(saved.mode) ? saved.mode : 'mini');
    } else {
        setMode('hidden');
    }

    // 恢复上一次拖动到的位置
    const savedPosition = readPosition();

    if (savedPosition) {
        applyPosition(savedPosition.left, savedPosition.top);
    }

    /* ------------------------------------------------------------------ 与页面切换配合 */

    // 切换页面时收起面板，音频元素不受影响，播放继续
    document.addEventListener('pjax:navigate', () => {
        if (mode === 'panel') {
            setMode('mini');
        }
    });

    // 新页面里的列表（如 /music）需要重新对齐当前曲目
    document.addEventListener('pjax:loaded', () => syncPageState());

    window.MusicBox = {
        play: () => play(),
        pause,
        toggle,
        next: () => step(1),
        prev: () => step(-1),
        playId,
        open: () => setMode('panel'),
        minimize: () => setMode('mini'),
        collapse: () => setMode('minimal'),
        moveTo: (left, top) => applyPosition(left, top),
        resetPosition: () => resetPosition(),
        close: () => {
            pause();
            setMode('closed');
        },
        current: () => tracks[index] ?? null,
    };
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMusicPlayer);
    } else {
        initMusicPlayer();
    }
}
