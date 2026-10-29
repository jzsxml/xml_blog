/**
 * 游戏合集页入口：渲染游戏标签、按需动态加载（每个游戏单独分包）并挂载 / 卸载。
 *
 * 全部游戏玩法移植自开源项目 he-is-talha/html-css-javascript-games（MIT 许可），
 * 已改写为 ES 模块：隔离 DOM、按本站样式重绘，并在切换游戏或离开页面时清理监听与计时器。
 */

/** 按原仓库编号顺序排列：id → 中文名（id 必须与 resources/js/tools/games/<id>.js 对应） */
const CATALOG = [
    ['candy-crush', '消消乐'],
    ['pac-man', '吃豆人'],
    ['chess', '国际象棋'],
    ['doodle-jump', '跳跳跳'],
    ['solitaire', '纸牌接龙'],
    ['sudoku', '数独'],
    ['crossy-road', '过马路'],
    ['rock-paper-scissors', '石头剪刀布'],
    ['flappy-bird', '像素鸟'],
    ['g2048', '2048'],
    ['wordle', '猜单词'],
    ['hangman', '猜词吊人'],
    ['tower-blocks', '堆方块'],
    ['archery', '射箭'],
    ['tictactoe', '井字棋'],
    ['minesweeper', '扫雷'],
    ['speed-typing', '打字测速'],
    ['breakout', '打砖块'],
    ['ping-pong', '乒乓球'],
    ['tetris', '俄罗斯方块'],
    ['tilting-maze', '重力迷宫'],
    ['memory', '记忆翻牌'],
    ['number-guessing', '猜数字'],
    ['snake', '贪吃蛇'],
    ['connect-four', '四子棋'],
    ['insect-catch', '捉虫子'],
    ['typing-game', '打字消词'],
    ['dice-roll', '掷骰子'],
    ['shape-clicker', '图形点击'],
    ['typing-test', '一句话打字'],
    ['speak-number', '语音猜数字'],
    ['fruit-slicer', '切水果'],
    ['quiz', '知识问答'],
    ['emoji-catcher', '接住表情'],
    ['whack', '打地鼠'],
    ['simon-says', '西蒙记忆'],
    ['sliding-puzzle', '数字华容道'],
    ['mastermind', '猜颜色'],
    ['blackjack', '21 点'],
    ['bubble-shooter', '泡泡龙'],
    ['checkers', '国际跳棋'],
    ['space-invaders', '太空侵略者'],
    ['asteroids', '小行星'],
    ['reversi', '黑白棋'],
    ['mahjong-solitaire', '麻将连连看'],
    ['frogger', '青蛙过河'],
    ['poker', '视频扑克'],
    ['battleship', '海战棋'],
    ['nonogram', '数织'],
    ['lights-out', '关灯游戏'],
    ['plants-vs-zombies', '植物大战僵尸'],
];

/**
 * 用 glob 静态引入全部游戏模块：源码仍是每个游戏一个文件，但打包时合并进本入口。
 *
 * 这里刻意不用「点击时动态 import()」：Vite 的动态加载会先插 <link rel="modulepreload">，
 * 只要其中任意一个 link 触发 error 就把整个 import 判死；夸克 / UC 一类内核会误报
 * error（云端加速还会改写 chunk 请求），表现就是「点哪个游戏都提示加载失败」。
 * 合并后本页入口约 290 KB（gzip ~75 KB），只影响游戏页首屏，换取不再有动态请求。
 * 尚未移植完成的模块不会让构建失败，页面会提示「即将上线」。
 */
const LOADERS = import.meta.glob('./games/*.js', { eager: true });

const GAMES = CATALOG.map(([id, name]) => ({
    id,
    name,
    load: LOADERS[`./games/${id}.js`] ?? null,
}));

function init() {
    const root = document.querySelector('[data-games]');

    if (! root) {
        return;
    }

    const tabs = root.querySelector('[data-game-tabs]');
    const filter = root.querySelector('[data-game-filter]');
    const stage = root.querySelector('[data-game-stage]');
    const nameEl = root.querySelector('[data-game-name]');
    const descEl = root.querySelector('[data-game-desc]');
    const tagsEl = root.querySelector('[data-game-tags]');
    const howEl = root.querySelector('[data-game-how]');
    const metaEl = root.querySelector('[data-game-meta]');
    const clearButton = root.querySelector('[data-game-clear]');
    const panel = root.querySelector('[data-game-panel]');
    const fullscreenButton = root.querySelector('[data-game-fullscreen]');
    const fullscreenLabel = root.querySelector('[data-game-fullscreen-label]');
    const switcher = root.querySelector('[data-game-switch]');

    // 手机 / 平板：长按会呼出系统「工具菜单 / 复制粘贴」，影响操作；
    // 游戏区禁用右键菜单，但保留输入框（打字、猜数字等需要长按粘贴）。
    stage.addEventListener('contextmenu', (event) => {
        const target = event.target;

        if (target instanceof Element && target.closest('input, textarea, [contenteditable]')) {
            return;
        }

        event.preventDefault();
    });

    const cache = new Map();
    let cleanup = null;
    let activeId = null;
    let token = 0;

    const setStatus = (text) => {
        if (metaEl) {
            metaEl.textContent = text;
        }
    };

    const renderList = (list, target) => target.replaceChildren(...list.map((text) => {
        const item = document.createElement('li');
        item.textContent = text;

        return item;
    }));

    const unmountCurrent = () => {
        if (typeof cleanup === 'function') {
            cleanup();
        }

        cleanup = null;
    };

    const open = (entry) => {
        if (activeId === entry.id) {
            return;
        }

        unmountCurrent();
        token += 1;
        const current = token;
        activeId = entry.id;

        tabs.querySelectorAll('[data-game]').forEach((button) => {
            button.classList.toggle('tool-tab-active', button.dataset.game === entry.id);
        });

        if (switcher) {
            switcher.value = entry.id;
        }

        stage.replaceChildren();
        nameEl.textContent = entry.name;
        tagsEl.replaceChildren();
        renderList([], howEl);
        setStatus('');
        window.history.replaceState(window.history.state, '', `#${entry.id}`);

        if (! entry.load) {
            stage.dataset.activeGame = '';
            descEl.textContent = '这个游戏还在移植中，先玩别的吧。';
            const placeholder = document.createElement('p');
            placeholder.className = 'py-10 text-center text-sm text-slate-400';
            placeholder.textContent = '即将上线';
            stage.append(placeholder);

            return;
        }

        // 模块已在打包时静态引入，这里只取一次引用；缓存避免重复执行模块内的准备工作
        const module = cache.get(entry.id) ?? entry.load;

        if (current !== token) {
            return;
        }

        const game = module?.default;

        if (! game || typeof game.mount !== 'function') {
            descEl.textContent = '这个游戏暂时不可用。';

            return;
        }

        cache.set(entry.id, module);

        nameEl.textContent = game.name ?? entry.name;
        descEl.textContent = game.desc ?? '';
        tagsEl.replaceChildren(...(game.tags ?? []).map((tag) => {
            const chip = document.createElement('span');
            chip.className = 'rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-500';
            chip.textContent = tag;

            return chip;
        }));
        renderList(game.how ?? [], howEl);

        try {
            cleanup = game.mount(stage) ?? null;
        } catch (error) {
            // 挂载异常以前会变成未捕获的 Promise 异常：页面空白且没有任何提示
            console.error('游戏挂载失败', entry.id, error);
            stage.replaceChildren();
            descEl.textContent = '这个游戏启动失败了，换一个试试。';

            return;
        }

        stage.dataset.activeGame = game.id ?? entry.id;
    };

    GAMES.forEach((entry) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'tool-tab shrink-0';
        button.dataset.game = entry.id;
        button.dataset.name = entry.name;
        button.textContent = entry.name;
        button.addEventListener('click', () => {
            open(entry);
        });
        tabs.append(button);
    });

    const applyFilter = () => {
        const keyword = filter.value.trim().toLowerCase();
        let matched = 0;

        tabs.querySelectorAll('[data-game]').forEach((button) => {
            const hit = keyword === ''
                || button.dataset.name.toLowerCase().includes(keyword)
                || button.dataset.game.includes(keyword);

            button.classList.toggle('hidden', ! hit);
            matched += hit ? 1 : 0;
        });

        if (metaEl) {
            metaEl.textContent = keyword === ''
                ? '点游戏名切换，也可以用搜索框筛选'
                : `匹配到 ${matched} 个游戏`;
        }

        clearButton?.classList.toggle('hidden', keyword === '');
    };

    filter?.addEventListener('input', applyFilter);

    clearButton?.addEventListener('click', () => {
        filter.value = '';
        applyFilter();
        filter.focus();
    });

    // 全屏里的游戏切换下拉：不用退出全屏就能换下一个游戏
    if (switcher) {
        GAMES.forEach((entry) => {
            const option = document.createElement('option');
            option.value = entry.id;
            option.textContent = `${entry.name}（${entry.id}）`;
            switcher.append(option);
        });

        switcher.addEventListener('change', () => {
            const entry = GAMES.find((item) => item.id === switcher.value);

            if (entry) {
                open(entry);
            }
        });
    }

    /**
     * 全屏：优先用 Fullscreen API，不支持时（如 iPhone Safari）降级为「伪全屏」浮层，
     * 保证任何环境都能把游戏放大到整屏。
     */
    const pseudoClass = 'is-game-pseudo-fullscreen';
    const isNativeFullscreen = () => document.fullscreenElement === panel;
    const isPseudoFullscreen = () => Boolean(panel?.classList.contains(pseudoClass));

    const syncFullscreen = () => {
        const active = isNativeFullscreen() || isPseudoFullscreen();

        panel?.classList.toggle('is-game-fullscreen', isNativeFullscreen());
        document.body.classList.toggle('has-game-fullscreen', active);

        if (fullscreenLabel) {
            fullscreenLabel.textContent = active ? '退出全屏' : '全屏';
        }

        fullscreenButton?.setAttribute('aria-pressed', active ? 'true' : 'false');
        // 全屏里画布 / 棋盘尺寸变化后，部分游戏需要重新量一次容器
        window.dispatchEvent(new Event('resize'));
    };

    const toggleFullscreen = async () => {
        if (! panel) {
            return;
        }

        if (isNativeFullscreen()) {
            await document.exitFullscreen?.();
            syncFullscreen();

            return;
        }

        if (isPseudoFullscreen()) {
            panel.classList.remove(pseudoClass);
            syncFullscreen();

            return;
        }

        try {
            if (typeof panel.requestFullscreen !== 'function') {
                throw new Error('fullscreen-unsupported');
            }

            await panel.requestFullscreen({ navigationUI: 'hide' });
            syncFullscreen();
        } catch {
            // 嵌入式 WebView、iPhone Safari 等不支持全屏 API 时用浮层兜底
            panel.classList.add(pseudoClass);
            syncFullscreen();
        }
    };

    fullscreenButton?.addEventListener('click', () => {
        toggleFullscreen();
    });

    document.addEventListener('fullscreenchange', syncFullscreen);

    // 伪全屏时用 Esc 退出（原生全屏由浏览器处理）
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isPseudoFullscreen()) {
            panel.classList.remove(pseudoClass);
            syncFullscreen();
        }
    });

    // 离开页面（pjax 无刷新换页）时也要停掉计时器与监听，并退出全屏
    if (! window.__gamesPageBound) {
        window.__gamesPageBound = true;
        document.addEventListener('pjax:navigate', () => {
            window.__gamesPage?.cleanup();
            window.__gamesPage = null;

            if (document.fullscreenElement) {
                document.exitFullscreen?.();
            }
        });
    }

    const initial = GAMES.find((entry) => `#${entry.id}` === window.location.hash) ?? GAMES[0];

    open(initial);

    window.__gamesPage = { cleanup: unmountCurrent };
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
