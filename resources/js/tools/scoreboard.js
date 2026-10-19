import { initToolkit, showFeedback, toast } from './shared.js';

/**
 * 在线记分板：两队比分、可选 -1、局数计数器、倒计时与全屏展示。
 * 比分、队名、主题与倒计时设置自动保存在浏览器本地，刷新不会丢。
 */

const STORAGE_KEY = 'tools:scoreboard';
const THEMES = ['classic', 'redblue', 'bright', 'led'];

const clampInt = (value, min, max, fallback = 0) => {
    const number = Number.parseInt(value, 10);

    if (! Number.isFinite(number)) {
        return fallback;
    }

    return Math.min(max, Math.max(min, number));
};

const pad = (value) => String(value).padStart(2, '0');

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();

    const stage = root.querySelector('#sb-stage');
    const themeSelect = root.querySelector('#sb-theme');
    const setSelect = root.querySelector('#sb-sets');
    const minusToggle = root.querySelector('#sb-minus');
    const soundToggle = root.querySelector('#sb-sound');
    const resetButton = root.querySelector('#sb-reset');
    const fullscreenButton = root.querySelector('#sb-fullscreen');
    const exitButton = root.querySelector('#sb-exit');
    const status = root.querySelector('#sb-status');

    const clockMinute = root.querySelector('#sb-min');
    const clockSecond = root.querySelector('#sb-sec');
    const startButton = root.querySelector('#sb-start');
    const timerResetButton = root.querySelector('#sb-timer-reset');

    const homeName = root.querySelector('#sb-home-name');
    const awayName = root.querySelector('#sb-away-name');
    const homeScore = root.querySelector('#sb-home-score');
    const awayScore = root.querySelector('#sb-away-score');
    const homeMinus = root.querySelector('#sb-home-minus');
    const awayMinus = root.querySelector('#sb-away-minus');

    const scoreButtons = { home: homeScore, away: awayScore };
    const setButtons = {
        home: [root.querySelector('#sb-home-set-1'), root.querySelector('#sb-home-set-2')],
        away: [root.querySelector('#sb-away-set-1'), root.querySelector('#sb-away-set-2')],
    };
    const setRows = {
        home: [root.querySelector('#sb-home-set-row-1'), root.querySelector('#sb-home-set-row-2')],
        away: [root.querySelector('#sb-away-set-row-1'), root.querySelector('#sb-away-set-row-2')],
    };

    const state = {
        home: 0,
        away: 0,
        homeSets: [0, 0],
        awaySets: [0, 0],
        setNameCount: 0,
        minus: false,
        theme: 'classic',
        sound: true,
    };

    let duration = 5 * 60;
    let remaining = duration;
    let timerId = 0;
    let endAt = 0;
    let running = false;
    let audioContext = null;

    const save = () => {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify({
                home: state.home,
                away: state.away,
                homeSets: state.homeSets,
                awaySets: state.awaySets,
                setNameCount: state.setNameCount,
                minus: state.minus,
                theme: state.theme,
                sound: state.sound,
                duration,
                homeName: homeName.value,
                awayName: awayName.value,
            }));
        } catch {
            // 隐私模式下 localStorage 可能不可用，忽略即可
        }
    };

    const load = () => {
        let data = null;

        try {
            data = JSON.parse(window.localStorage.getItem(STORAGE_KEY) ?? 'null');
        } catch {
            data = null;
        }

        if (! data || typeof data !== 'object') {
            return;
        }

        state.home = clampInt(data.home, 0, 999);
        state.away = clampInt(data.away, 0, 999);
        state.homeSets = [clampInt(data.homeSets?.[0], 0, 99), clampInt(data.homeSets?.[1], 0, 99)];
        state.awaySets = [clampInt(data.awaySets?.[0], 0, 99), clampInt(data.awaySets?.[1], 0, 99)];
        state.setNameCount = clampInt(data.setNameCount, 0, 2);
        state.minus = Boolean(data.minus);
        state.theme = THEMES.includes(data.theme) ? data.theme : 'classic';
        state.sound = data.sound !== false;
        duration = clampInt(data.duration, 0, 99 * 60 + 59, 5 * 60);
        remaining = duration;

        if (typeof data.homeName === 'string' && data.homeName.trim()) {
            homeName.value = data.homeName.slice(0, 12);
        }

        if (typeof data.awayName === 'string' && data.awayName.trim()) {
            awayName.value = data.awayName.slice(0, 12);
        }
    };

    const writeClock = (total) => {
        clockMinute.value = pad(Math.floor(total / 60));
        clockSecond.value = pad(total % 60);
    };

    const updateScores = () => {
        homeScore.textContent = String(state.home);
        awayScore.textContent = String(state.away);

        for (let index = 0; index < 2; index++) {
            setButtons.home[index].textContent = String(state.homeSets[index]);
            setButtons.away[index].textContent = String(state.awaySets[index]);
        }
    };

    const updateSetVisibility = () => {
        for (let index = 0; index < 2; index++) {
            const visible = index < state.setNameCount;

            setRows.home[index].classList.toggle('hidden', ! visible);
            setRows.away[index].classList.toggle('hidden', ! visible);
        }

        setSelect.value = String(state.setNameCount);
    };

    const updateMinus = () => {
        homeMinus.classList.toggle('hidden', ! state.minus);
        awayMinus.classList.toggle('hidden', ! state.minus);
        minusToggle.checked = state.minus;
    };

    const applyTheme = () => {
        stage.dataset.theme = state.theme;
        themeSelect.value = state.theme;
    };

    const updateSound = () => {
        soundToggle.checked = state.sound;
    };

    const updateTimerButton = () => {
        startButton.textContent = running ? '暂停' : '开始';
        startButton.classList.toggle('is-running', running);
        startButton.setAttribute('aria-pressed', running ? 'true' : 'false');
    };

    const stopTimer = () => {
        if (timerId) {
            window.clearInterval(timerId);
            timerId = 0;
        }

        running = false;
        updateTimerButton();
        clockMinute.disabled = false;
        clockSecond.disabled = false;
    };

    const readDuration = () => {
        const minutes = clampInt(clockMinute.value, 0, 99);
        const seconds = clampInt(clockSecond.value, 0, 59);

        return minutes * 60 + seconds;
    };

    const ensureAudio = () => {
        if (! state.sound) {
            return null;
        }

        try {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;

            if (! AudioContextClass) {
                return null;
            }

            audioContext ??= new AudioContextClass();

            if (audioContext.state === 'suspended') {
                audioContext.resume();
            }

            return audioContext;
        } catch {
            return null;
        }
    };

    const beep = () => {
        const context = ensureAudio();

        if (! context) {
            return;
        }

        const now = context.currentTime;

        [0, 0.22, 0.44].forEach((offset) => {
            const oscillator = context.createOscillator();
            const gain = context.createGain();
            const start = now + offset;

            oscillator.type = 'sine';
            oscillator.frequency.value = 880;
            gain.gain.setValueAtTime(0.0001, start);
            gain.gain.exponentialRampToValueAtTime(0.22, start + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.18);
            oscillator.connect(gain);
            gain.connect(context.destination);
            oscillator.start(start);
            oscillator.stop(start + 0.2);
        });
    };

    const timeUp = () => {
        stage.classList.add('is-timeup');
        showFeedback(status, '时间到！', 'ok');
        beep();
    };

    const tick = () => {
        const left = Math.max(0, Math.ceil((endAt - Date.now()) / 1000));

        if (left !== remaining) {
            remaining = left;
            writeClock(remaining);
        }

        if (remaining <= 0) {
            stopTimer();
            timeUp();
        }
    };

    const startTimer = () => {
        if (running) {
            remaining = Math.max(0, Math.ceil((endAt - Date.now()) / 1000));
            writeClock(remaining);
            stopTimer();
            return;
        }

        if (remaining <= 0) {
            remaining = duration > 0 ? duration : readDuration();
            duration = remaining;
            writeClock(remaining);
        }

        if (remaining <= 0) {
            toast('请先设置倒计时时长');
            return;
        }

        ensureAudio();

        stage.classList.remove('is-timeup');
        running = true;
        endAt = Date.now() + remaining * 1000;
        clockMinute.disabled = true;
        clockSecond.disabled = true;
        updateTimerButton();
        timerId = window.setInterval(tick, 200);
        save();
    };

    const resetTimer = () => {
        stopTimer();
        remaining = duration;
        writeClock(remaining);
        stage.classList.remove('is-timeup');
        save();
    };

    const changeScore = (side, delta) => {
        state[side] = Math.min(999, Math.max(0, state[side] + delta));
        updateScores();
        save();
    };

    const changeSets = (side, index) => {
        const key = side === 'home' ? 'homeSets' : 'awaySets';

        state[key][index] = Math.min(99, state[key][index] + 1);
        updateScores();
        save();
    };

    const resetScores = () => {
        if (! window.confirm('确定要重置比分和局数吗？')) {
            return;
        }

        state.home = 0;
        state.away = 0;
        state.homeSets = [0, 0];
        state.awaySets = [0, 0];
        updateScores();
        save();
        showFeedback(status, '比分与局数已重置。', 'ok');
    };

    const toggleFullscreen = async () => {
        if (document.fullscreenElement === stage) {
            await document.exitFullscreen?.();

            return;
        }

        if (! stage.requestFullscreen) {
            toast('当前浏览器不支持全屏，可尝试用系统投屏放大。', 'error');

            return;
        }

        try {
            await stage.requestFullscreen();
        } catch {
            toast('进入全屏失败，请检查浏览器的全屏权限。', 'error');
        }
    };

    /* ---------------- 事件 ---------------- */

    themeSelect.addEventListener('change', () => {
        state.theme = THEMES.includes(themeSelect.value) ? themeSelect.value : 'classic';
        applyTheme();
        save();
    });

    setSelect.addEventListener('change', () => {
        state.setNameCount = clampInt(setSelect.value, 0, 2);
        updateSetVisibility();
        save();
    });

    minusToggle.addEventListener('change', () => {
        state.minus = minusToggle.checked;
        updateMinus();
        save();
    });

    soundToggle.addEventListener('change', () => {
        state.sound = soundToggle.checked;
        save();
    });

    resetButton.addEventListener('click', resetScores);
    fullscreenButton.addEventListener('click', toggleFullscreen);
    exitButton.addEventListener('click', () => document.exitFullscreen?.());

    homeScore.addEventListener('click', () => changeScore('home', 1));
    awayScore.addEventListener('click', () => changeScore('away', 1));
    homeMinus.addEventListener('click', () => changeScore('home', -1));
    awayMinus.addEventListener('click', () => changeScore('away', -1));

    [homeScore, awayScore].forEach((button) => {
        button.addEventListener('contextmenu', (event) => {
            if (! state.minus) {
                return;
            }

            event.preventDefault();
            const side = button === homeScore ? 'home' : 'away';

            changeScore(side, -1);
        });
    });

    setButtons.home.forEach((button, index) => {
        button.addEventListener('click', () => changeSets('home', index));
    });

    setButtons.away.forEach((button, index) => {
        button.addEventListener('click', () => changeSets('away', index));
    });

    startButton.addEventListener('click', startTimer);
    timerResetButton.addEventListener('click', resetTimer);

    clockMinute.addEventListener('change', () => {
        if (running) {
            return;
        }

        duration = readDuration();
        remaining = duration;
        writeClock(remaining);
        save();
    });

    clockSecond.addEventListener('change', () => {
        if (running) {
            return;
        }

        duration = readDuration();
        remaining = duration;
        writeClock(remaining);
        stage.classList.remove('is-timeup');
        save();
    });

    homeName.addEventListener('blur', () => {
        if (! homeName.value.trim()) {
            homeName.value = '主队';
        } else {
            homeName.value = homeName.value.trim();
        }

        save();
    });

    awayName.addEventListener('blur', () => {
        if (! awayName.value.trim()) {
            awayName.value = '客队';
        } else {
            awayName.value = awayName.value.trim();
        }

        save();
    });

    homeName.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            homeName.blur();
        }
    });

    awayName.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            awayName.blur();
        }
    });

    homeName.addEventListener('input', save);
    awayName.addEventListener('input', save);

    document.addEventListener('fullscreenchange', () => {
        const active = document.fullscreenElement === stage;

        exitButton.classList.toggle('hidden', ! active);
        stage.classList.toggle('is-fullscreen', active);
        fullscreenButton.textContent = active ? '退出全屏' : '全屏展示';
    });

    /* ---------------- 初始化 ---------------- */

    load();
    applyTheme();
    updateSound();
    updateMinus();
    updateSetVisibility();
    updateScores();
    writeClock(remaining);
    updateTimerButton();
    clockMinute.disabled = false;
    clockSecond.disabled = false;
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
