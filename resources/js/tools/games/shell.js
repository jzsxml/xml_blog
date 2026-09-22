/**
 * 游戏页公共外壳：最高分存取、状态条、遮罩层（结束 / 胜利提示）。
 *
 * 游戏逻辑移植自开源项目 he-is-talha/html-css-javascript-games（MIT 许可），
 * 已改写为 ES 模块、按本站样式重绘界面，并补上移动端触控与清理逻辑。
 */

const BEST_PREFIX = 'games:best:';

/** 读取最高分 / 最佳成绩（读取失败时返回 0） */
export function readBest(key) {
    try {
        return Number(window.localStorage.getItem(`${BEST_PREFIX}${key}`)) || 0;
    } catch {
        return 0;
    }
}

/** 写入最高分（只在更好时覆盖），返回当前最高分 */
export function saveBest(key, value) {
    const best = readBest(key);

    if (value <= best) {
        return best;
    }

    try {
        window.localStorage.setItem(`${BEST_PREFIX}${key}`, String(value));
    } catch {
        /* 隐私模式忽略 */
    }

    return value;
}

/** 顶部状态条：左侧若干「标签 + 数值」，右侧放按钮 */
export function createBar(items = []) {
    const bar = document.createElement('div');
    bar.className = 'flex flex-wrap items-center justify-between gap-3';

    const stats = document.createElement('div');
    stats.className = 'flex flex-wrap items-center gap-2';

    const values = new Map();

    items.forEach(([key, label, initial]) => {
        const box = document.createElement('div');
        box.className = 'rounded-xl bg-slate-100 px-3 py-1.5';

        const name = document.createElement('span');
        name.className = 'text-[11px] text-slate-400';
        name.textContent = `${label} `;

        const value = document.createElement('span');
        value.className = 'font-mono text-sm font-semibold text-slate-700';
        value.textContent = String(initial ?? 0);

        box.append(name, value);
        stats.append(box);
        values.set(key, value);
    });

    const actions = document.createElement('div');
    actions.className = 'flex flex-wrap items-center gap-2';

    bar.append(stats, actions);

    return {
        element: bar,
        actions,
        set(key, value) {
            const target = values.get(key);

            if (target) {
                target.textContent = String(value);
            }
        },
        button(label, onClick, { primary = false } = {}) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = primary ? 'tool-btn' : 'tool-chip';
            button.textContent = label;
            button.addEventListener('click', onClick);
            actions.append(button);

            return button;
        },
    };
}

/** 游戏结束 / 胜利遮罩：覆盖在游戏区之上 */
export function createOverlay(stage) {
    const overlay = document.createElement('div');
    overlay.className = 'absolute inset-0 z-10 hidden place-items-center rounded-2xl bg-slate-900/55 p-4 text-center backdrop-blur-sm';

    const card = document.createElement('div');
    card.className = 'w-full max-w-xs rounded-2xl bg-white p-6 shadow-xl';

    const title = document.createElement('p');
    title.className = 'text-lg font-semibold text-slate-900';

    const text = document.createElement('p');
    text.className = 'mt-2 text-sm leading-relaxed text-slate-500';

    const action = document.createElement('button');
    action.type = 'button';
    action.className = 'tool-btn mt-4 w-full justify-center';

    card.append(title, text, action);
    overlay.append(card);
    stage.append(overlay);

    return {
        // 暴露容器与卡片，方便个别游戏往遮罩里追加自定义内容（如升变选择）
        element: overlay,
        card,
        show({ heading, message = '', label = '再来一局', onAction }) {
            title.textContent = heading;
            text.textContent = message;
            action.textContent = label;
            overlay.classList.remove('hidden');
            overlay.classList.add('grid');

            action.onclick = () => {
                overlay.classList.add('hidden');
                overlay.classList.remove('grid');
                onAction?.();
            };
        },
        hide() {
            overlay.classList.add('hidden');
            overlay.classList.remove('grid');
        },
    };
}

/**
 * 舞台：圆角容器 + 居中排版，游戏内容挂在这里。
 * 返回 stage 元素，调用方可直接 appendChild。
 */
export function createStage(root) {
    const stage = document.createElement('div');
    stage.className = 'relative mx-auto flex w-full max-w-xl flex-col items-center gap-4 rounded-2xl bg-slate-50 p-4 sm:p-6';
    root.append(stage);

    return stage;
}

/**
 * 注入游戏专用样式：同一个游戏只注入一次。
 * 类名请加 `g-<id>-` 前缀避免互相影响，例如 `.g-tetris-board`。
 */
export function useGameStyles(id, css = '') {
    if (typeof document === 'undefined') {
        return;
    }

    // 标记当前挂载的游戏，便于调试与自动化校验
    document.querySelector('[data-game-stage]')?.setAttribute('data-active-game', id);

    if (css === '') {
        return;
    }

    const marker = `data-game-style-${id}`;

    if (document.head.querySelector(`[${marker}]`)) {
        return;
    }

    const style = document.createElement('style');
    style.setAttribute(marker, '');
    style.textContent = css;
    document.head.append(style);
}

/**
 * 画布：按固定内部分辨率创建 canvas，CSS 按容器宽度等比缩放。
 * 游戏内部统一用内部分辨率坐标绘制，避免各游戏自己处理 devicePixelRatio。
 */
export function createCanvas(stage, { width = 800, height = 600, className = '' } = {}) {
    const canvas = document.createElement('canvas');
    canvas.className = `w-full max-w-xl touch-none rounded-2xl bg-slate-900 ${className}`.trim();
    canvas.style.aspectRatio = `${width} / ${height}`;
    canvas.width = width;
    canvas.height = height;
    stage.append(canvas);

    return { canvas, ctx: canvas.getContext('2d'), width, height };
}

/** 触控滑动方向识别，返回值与键盘方向一致 */
export function bindSwipe(element, onSwipe) {
    let startX = 0;
    let startY = 0;

    const start = (event) => {
        const touch = event.touches?.[0];

        if (! touch) {
            return;
        }

        startX = touch.clientX;
        startY = touch.clientY;
    };

    const end = (event) => {
        const touch = event.changedTouches?.[0];

        if (! touch) {
            return;
        }

        const dx = touch.clientX - startX;
        const dy = touch.clientY - startY;
        const threshold = 24;

        if (Math.max(Math.abs(dx), Math.abs(dy)) < threshold) {
            return;
        }

        onSwipe(Math.abs(dx) > Math.abs(dy) ? (dx > 0 ? 'right' : 'left') : (dy > 0 ? 'down' : 'up'));
    };

    element.addEventListener('touchstart', start, { passive: true });
    element.addEventListener('touchend', end, { passive: true });

    return () => {
        element.removeEventListener('touchstart', start);
        element.removeEventListener('touchend', end);
    };
}
