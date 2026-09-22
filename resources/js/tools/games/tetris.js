/**
 * 俄罗斯方块 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 完全照搬原实现的参数与规则：7 种方块坐标、出生点 (4,1)、棋盘 10×22、
 * 下落间隔 700ms 且每升一级减 75ms、升级分数门槛 1000 × 2^(n-1)、
 * 消行得分 40 × 等级、落地得分 5 × 等级、下一个方块预览、Esc 暂停、出生点被占即结束。
 * 相对原实现：原版用绝对定位的 div 堆棋盘且旋转失败会抛异常，这里改成 canvas 绘制，
 * 旋转失败时跳过（不报错），并补上「暂存区不需要、悬停落点、最佳成绩」等交互。
 */

import { createBar, createCanvas, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const CELL = 24;
const COLS = 10;
const ROWS = 22;

/** 与原实现完全相同的 7 种方块（相对坐标） */
const SHAPES = [
    [[-1, 1], [0, 1], [1, 1], [0, 0]], // T
    [[-1, 0], [0, 0], [1, 0], [2, 0]], // 长条
    [[-1, -1], [-1, 0], [0, 0], [1, 0]], // L
    [[1, -1], [-1, 0], [0, 0], [1, 0]], // 反 L
    [[0, -1], [1, -1], [-1, 0], [0, 0]], // S
    [[-1, -1], [0, -1], [0, 0], [1, 0]], // Z
    [[0, -1], [1, -1], [0, 0], [1, 0]], // 方块
];

const COLORS = ['#38bdf8', '#22d3ee', '#f59e0b', '#f97316', '#22c55e', '#ef4444', '#a855f7'];
const SPAWN_X = 4;
const SPAWN_Y = 1;
const BASE_SPEED = 700;
const SPEED_STEP = 75;
const MIN_SPEED = 60;
const MAX_LEVEL = 10;

const STYLES = `
.g-tetris-canvas {
    display: block;
    border-radius: 1rem;
    background: #0f172a;
}
.g-tetris-next {
    display: grid;
    width: 5.5rem;
    height: 5.5rem;
    grid-template-columns: repeat(4, 1fr);
    grid-template-rows: repeat(4, 1fr);
    border-radius: 0.75rem;
    background: var(--color-slate-100);
    padding: 0.25rem;
}
.g-tetris-next span {
    border-radius: 3px;
}
`;

export default {
    id: 'tetris',
    name: '俄罗斯方块',
    desc: '经典俄罗斯方块：旋转方块消行，速度会越来越快。',
    tags: ['方块', '键盘 / 触控'],
    how: [
        '← → 左右移动，↑ 旋转，↓ 加速下落，Esc 或点「暂停」可以暂停',
        '每消除一行得 40 × 当前等级的分，方块落地还有 5 × 等级的分',
        '得分达到 1000 × 2 的（等级-1）次方就升级，每级下落间隔减少 75 毫秒，出生点被占即结束',
    ],

    mount(root) {
        useGameStyles('tetris', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['lines', '消行', 0],
            ['level', '等级', 1],
            ['best', '最高分', readBest('tetris')],
        ]);
        const pauseButton = bar.button('暂停', () => togglePause());
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const nextBox = document.createElement('div');
        nextBox.className = 'g-tetris-next';
        stage.append(nextBox);

        const { canvas, ctx } = createCanvas(stage, {
            width: COLS * CELL,
            height: ROWS * CELL,
            className: 'g-tetris-canvas max-w-[15rem]',
        });

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '← → 移动，↑ 旋转，↓ 加速，Esc 暂停';
        stage.append(status);

        const overlay = createOverlay(stage);

        let board = new Array(COLS * ROWS).fill(0);
        let current = null;
        let currentIndex = 0;
        let currentX = SPAWN_X;
        let currentY = SPAWN_Y;
        let nextIndex = 0;
        let queue = [];
        let score = 0;
        let lines = 0;
        let level = 1;
        let speed = BASE_SPEED;
        let paused = false;
        let over = false;
        let tickTimer = null;

        const levelTarget = (targetLevel) => 1000 * (2 ** (targetLevel - 1));

        const shuffledQueue = () => {
            const bag = [0, 1, 2, 3, 4, 5, 6];

            for (let k = bag.length - 1; k > 0; k--) {
                const j = Math.floor(Math.random() * (k + 1));
                [bag[k], bag[j]] = [bag[j], bag[k]];
            }

            return bag;
        };

        const nextFromQueue = () => {
            if (queue.length <= 1) {
                queue = queue.concat(shuffledQueue());
            }

            return queue.shift();
        };

        const boardAt = (x, y) => board[x + y * COLS];

        const setBoardAt = (x, y, value) => {
            board[x + y * COLS] = value;
        };

        const collides = (x, y, shape) => shape.some(([dx, dy]) => {
            const nx = dx + x;
            const ny = dy + y;

            if (nx < 0 || nx > COLS - 1 || ny < 0 || ny > ROWS - 1) {
                return true;
            }

            return boardAt(nx, ny) === 1;
        });

        const drawCell = (x, y, color) => {
            ctx.fillStyle = color;
            ctx.fillRect(x * CELL + 1, y * CELL + 1, CELL - 2, CELL - 2);

            ctx.fillStyle = 'rgb(255 255 255 / 0.18)';
            ctx.fillRect(x * CELL + 3, y * CELL + 3, CELL - 6, 4);
        };

        const paintNext = () => {
            const shape = SHAPES[nextIndex];
            nextBox.replaceChildren();

            for (let row = 0; row < 4; row++) {
                for (let column = 0; column < 4; column++) {
                    const cell = document.createElement('span');
                    const hit = shape.some(([dx, dy]) => dx + 2 === column && dy + 2 === row);
                    cell.style.backgroundColor = hit ? COLORS[nextIndex] : 'transparent';
                    nextBox.append(cell);
                }
            }
        };

        /** 绘制棋盘 + 当前方块 + 落点提示 */
        const draw = () => {
            ctx.clearRect(0, 0, COLS * CELL, ROWS * CELL);

            ctx.strokeStyle = 'rgb(148 163 184 / 0.08)';

            for (let x = 1; x < COLS; x++) {
                ctx.beginPath();
                ctx.moveTo(x * CELL, 0);
                ctx.lineTo(x * CELL, ROWS * CELL);
                ctx.stroke();
            }

            for (let y = 1; y < ROWS; y++) {
                ctx.beginPath();
                ctx.moveTo(0, y * CELL);
                ctx.lineTo(COLS * CELL, y * CELL);
                ctx.stroke();
            }

            board.forEach((value, index) => {
                if (value === 1) {
                    drawCell(index % COLS, Math.floor(index / COLS), '#64748b');
                }
            });

            if (! current || over) {
                return;
            }

            // 落点预览
            let ghostY = currentY;

            while (! collides(currentX, ghostY + 1, current)) {
                ghostY += 1;
            }

            current.forEach(([dx, dy]) => {
                const x = dx + currentX;
                const y = dy + ghostY;

                if (y >= 0) {
                    ctx.fillStyle = 'rgb(148 163 184 / 0.18)';
                    ctx.fillRect(x * CELL + 1, y * CELL + 1, CELL - 2, CELL - 2);
                }
            });

            current.forEach(([dx, dy]) => {
                const x = dx + currentX;
                const y = dy + currentY;

                if (y >= 0) {
                    drawCell(x, y, COLORS[currentIndex]);
                }
            });
        };

        const paintBar = () => {
            bar.set('score', score);
            bar.set('lines', lines);
            bar.set('level', level);
            bar.set('best', Math.max(readBest('tetris'), score));
        };

        const spawn = () => {
            currentIndex = nextFromQueue();
            nextIndex = queue[0] ?? nextFromQueue();
            current = SHAPES[currentIndex];
            currentX = SPAWN_X;
            currentY = SPAWN_Y;
            paintNext();
            draw();

            // 与原实现一致：出生点就被占住即结束
            if (collides(currentX, currentY, current)) {
                finish();
            }
        };

        const lockIntoBoard = () => {
            current.forEach(([dx, dy]) => {
                const x = dx + currentX;
                const y = dy + currentY;

                if (y >= 0 && y < ROWS && x >= 0 && x < COLS) {
                    setBoardAt(x, y, 1);
                }
            });

            score += 5 * level;
            clearRows();
            paintBar();
            checkLevel();
            spawn();
        };

        const clearRows = () => {
            let cleared = 0;

            for (let y = ROWS - 1; y >= 0; y--) {
                const full = Array.from({ length: COLS }, (_, x) => boardAt(x, y)).every((value) => value === 1);

                if (! full) {
                    if (cleared > 0) {
                        for (let x = 0; x < COLS; x++) {
                            setBoardAt(x, y + cleared, boardAt(x, y));
                        }
                    }

                    continue;
                }

                cleared += 1;
            }

            for (let y = 0; y < cleared; y++) {
                for (let x = 0; x < COLS; x++) {
                    setBoardAt(x, y, 0);
                }
            }

            if (cleared > 0) {
                lines += cleared;
                score += cleared * 40 * level;
            }
        };

        const checkLevel = () => {
            while (level < MAX_LEVEL && score >= levelTarget(level)) {
                level += 1;
                speed = Math.max(MIN_SPEED, BASE_SPEED - SPEED_STEP * (level - 1));
            }
        };

        const tick = () => {
            if (paused || over) {
                return;
            }

            if (! collides(currentX, currentY + 1, current)) {
                currentY += 1;
                draw();
            } else {
                lockIntoBoard();
            }
        };

        const schedule = () => {
            window.clearInterval(tickTimer);
            tickTimer = window.setInterval(tick, speed);
        };

        const move = (dir) => {
            if (paused || over || ! current) {
                return;
            }

            if (dir === 'left' && ! collides(currentX - 1, currentY, current)) {
                currentX -= 1;
            } else if (dir === 'right' && ! collides(currentX + 1, currentY, current)) {
                currentX += 1;
            } else if (dir === 'down') {
                if (! collides(currentX, currentY + 1, current)) {
                    currentY += 1;
                } else {
                    lockIntoBoard();

                    return;
                }
            }

            draw();
        };

        /** 旋转：与原实现同一套坐标变换 [x, y] → [-y, x]；失败就跳过（原版会抛异常） */
        const rotate = () => {
            if (paused || over || ! current || currentIndex === 6) {
                return;
            }

            const rotated = current.map(([x, y]) => [y * -1, x]);

            if (collides(currentX, currentY, rotated)) {
                return;
            }

            current = rotated;
            draw();
        };

        const finish = () => {
            over = true;
            window.clearInterval(tickTimer);
            const best = saveBest('tetris', score);
            paintBar();
            status.textContent = `游戏结束，本局 ${score} 分`;
            draw();

            overlay.show({
                heading: '游戏结束',
                message: `得分 ${score}，消除 ${lines} 行，到达 ${level} 级${score >= best ? '，刷新了最高分！' : `，最高分 ${best}`}。`,
                label: '再来一局',
                onAction: () => reset(),
            });
        };

        const togglePause = () => {
            if (over) {
                return;
            }

            paused = ! paused;
            pauseButton.textContent = paused ? '继续' : '暂停';
            status.textContent = paused ? '已暂停，点「继续」或按 Esc 恢复' : '← → 移动，↑ 旋转，↓ 加速，Esc 暂停';
        };

        const reset = () => {
            window.clearInterval(tickTimer);
            board = new Array(COLS * ROWS).fill(0);
            queue = shuffledQueue();
            score = 0;
            lines = 0;
            level = 1;
            speed = BASE_SPEED;
            paused = false;
            over = false;
            pauseButton.textContent = '暂停';
            overlay.hide();
            status.textContent = '← → 移动，↑ 旋转，↓ 加速，Esc 暂停';
            currentIndex = nextFromQueue();
            nextIndex = queue.shift() ?? nextFromQueue();
            current = SHAPES[currentIndex];
            currentX = SPAWN_X;
            currentY = SPAWN_Y;
            paintNext();
            paintBar();
            draw();
            schedule();
        };

        const onKeydown = (event) => {
            const actions = {
                ArrowLeft: () => move('left'),
                ArrowRight: () => move('right'),
                ArrowDown: () => move('down'),
                ArrowUp: () => rotate(),
                a: () => move('left'),
                d: () => move('right'),
                s: () => move('down'),
                w: () => rotate(),
                A: () => move('left'),
                D: () => move('right'),
                S: () => move('down'),
                W: () => rotate(),
            };

            if (event.key === 'Escape') {
                event.preventDefault();
                togglePause();

                return;
            }

            const action = actions[event.key];

            if (action) {
                event.preventDefault();
                action();
            }
        };

        const touchPad = document.createElement('div');
        touchPad.className = 'flex w-full max-w-xs items-center justify-between gap-2';

        [['←', () => move('left')], ['↻', () => rotate()], ['↓', () => move('down')], ['→', () => move('right')]].forEach(([label, action]) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'tool-chip h-11 flex-1 justify-center text-base';
            button.textContent = label;
            button.addEventListener('click', action);
            touchPad.append(button);
        });

        stage.append(touchPad);

        window.addEventListener('keydown', onKeydown);
        reset();

        return () => {
            window.removeEventListener('keydown', onKeydown);
            window.clearInterval(tickTimer);
        };
    },
};
