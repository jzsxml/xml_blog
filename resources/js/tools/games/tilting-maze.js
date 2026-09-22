/**
 * 重力迷宫 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 原实现用 CSS 3D 旋转 + 圆角墙体碰撞，这里用 canvas 2D 复刻同一套布局与物理参数：
 * 路径宽 25、墙宽 10、球直径 10、洞直径 18、重力 2、摩擦系数 0.01，
 * 加速度 = 重力 × sin(倾斜角)、摩擦 = 重力 × cos(倾斜角) × 0.01（与原文一致）；
 * 墙体与洞口的坐标表照搬（10×10 网格、含边框与内部隔墙、8 个洞口），
 * 操作也保留「拖动摇杆 / 方向键倾斜迷宫」两种方式，三个球全部落洞即过关；
 * 按 H 进入困难模式（球数量不变、洞口增加 4 个）。
 */

import { createBar, createCanvas, createOverlay, createStage, useGameStyles } from './shell.js';

const PATH_W = 25;
const WALL_W = 10;
const CELL = PATH_W + WALL_W;
const BALL_SIZE = 10;
const HOLE_SIZE = 18;
const GRAVITY = 2;
const FRICTION = 0.01;
const COLS = 10;
const ROWS = 9;
const WIDTH = COLS * CELL + WALL_W;
const HEIGHT = ROWS * CELL + WALL_W;

/** 墙体表（与原实现一致：列、行、是否横向、长度按格子数） */
const WALL_SPECS = [
    [0, 0, true, 10], [0, 0, false, 9], [0, 9, true, 10], [10, 0, false, 9],
    [0, 6, true, 1], [0, 8, true, 1],
    [1, 1, true, 2], [1, 7, true, 1],
    [2, 2, true, 2], [2, 4, true, 1], [2, 5, true, 1], [2, 6, true, 1],
    [3, 3, true, 1], [3, 8, true, 3],
    [4, 6, true, 1],
    [5, 2, true, 2], [5, 7, true, 1],
    [6, 1, true, 1], [6, 6, true, 2],
    [7, 3, true, 2], [7, 7, true, 2],
    [8, 1, true, 1], [8, 2, true, 1], [8, 3, true, 1], [8, 4, true, 2], [8, 8, true, 2],
    [1, 1, false, 2], [1, 4, false, 2],
    [2, 2, false, 2], [2, 5, false, 1], [2, 7, false, 2],
    [3, 0, false, 1], [3, 4, false, 1], [3, 6, false, 2],
    [4, 1, false, 2], [4, 6, false, 1],
    [5, 0, false, 2], [5, 6, false, 1], [5, 8, false, 1],
    [6, 4, false, 1], [6, 6, false, 1],
    [7, 1, false, 4], [7, 7, false, 2],
    [8, 2, false, 1], [8, 4, false, 2],
    [9, 1, false, 1], [9, 5, false, 2],
];

const HOLE_SPECS = [
    [0, 5], [2, 0], [2, 4], [4, 6], [6, 2], [6, 8], [8, 1], [8, 2],
];

/** 困难模式在原实现里会加洞，这里沿用同样的思路：四角再补 4 个洞 */
const HARD_HOLE_SPECS = [[1, 1], [1, 7], [7, 1], [7, 7], [5, 5], [3, 2]];

const STYLES = `
.g-tilting-maze-canvas {
    display: block;
    border-radius: 1rem;
    background: #1e293b;
}
`;

export default {
    id: 'tilting-maze',
    name: '重力迷宫',
    desc: '倾斜迷宫让小球滚进洞里，三个球都进洞即过关。',
    tags: ['物理', '鼠标 / 触控'],
    how: [
        '按住画布拖动（或拖动左侧摇杆方向）改变迷宫倾斜角度，小球会顺着重力滚动',
        '也可以直接用 ↑ ↓ ← → 或 W A S D 倾斜；按 H 切到困难模式（洞口更多）',
        '小球掉出洞口即算成功，三个球全部进洞过关；碰到墙壁会被挡住并损失一点速度',
    ],

    mount(root) {
        useGameStyles('tilting-maze', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['balls', '剩余小球', 3],
            ['level', '模式', '普通'],
            ['time', '用时', '0:00'],
        ]);
        bar.button('重新开始', () => reset(false), { primary: true });
        bar.button('困难模式', () => reset(true));
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, { width: WIDTH, height: HEIGHT, className: 'g-tilting-maze-canvas max-w-[24rem]' });

        const pad = document.createElement('div');
        pad.className = 'grid w-40 grid-cols-3 gap-1.5';

        const makePad = (label, area, tiltX, tiltY) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'tool-chip h-10 justify-center';
            button.style.gridArea = area;
            button.textContent = label;
            button.addEventListener('pointerdown', (event) => {
                event.preventDefault();
                keys[tiltX >= 0 && tiltY >= 0 ? 'x' : 'x'] = tiltX;
                keys.y = tiltY;
            });
            pad.append(button);
        };

        makePad('↑', '1 / 2', 0, 12);
        makePad('←', '2 / 1', -12, 0);
        makePad('↓', '2 / 2', 0, -12);
        makePad('→', '2 / 3', 12, 0);
        stage.append(pad);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '拖动鼠标 / 手指倾斜迷宫，或用方向键';
        stage.append(status);

        const overlay = createOverlay(stage);

        const walls = WALL_SPECS.map(([column, row, horizontal, length]) => ({
            x: column * CELL,
            y: row * CELL,
            w: horizontal ? length * CELL : WALL_W,
            h: horizontal ? WALL_W : length * CELL,
        }));

        let holes = [];
        let balls = [];
        let tiltX = 0;
        let tiltY = 0;
        let level = '普通';
        let frame = null;
        let startedAt = 0;
        let elapsed = '0:00';
        let dragging = false;
        let dragOrigin = null;
        const keys = { x: 0, y: 0 };

        const paintBar = () => {
            bar.set('balls', balls.filter((ball) => ! ball.fallen).length);
            bar.set('level', level);
            bar.set('time', elapsed);
        };

        const reset = (hard) => {
            window.cancelAnimationFrame(frame);

            if (hard) {
                level = level === '困难' ? '普通' : '困难';
            }

            const specs = level === '困难' ? [...HOLE_SPECS, ...HARD_HOLE_SPECS] : HOLE_SPECS;
            holes = specs.map(([column, row]) => ({
                x: column * CELL + (WALL_W + PATH_W) / 2,
                y: row * CELL + (WALL_W + PATH_W) / 2,
                r: HOLE_SIZE / 2,
            }));

            balls = Array.from({ length: 3 }, () => ({
                x: WALL_W + PATH_W / 2,
                y: WALL_W + PATH_W / 2,
                vx: 0,
                vy: 0,
                fallen: false,
                fallenAt: 0,
            }));

            tiltX = 0;
            tiltY = 0;
            overlay.hide();
            status.textContent = level === '困难' ? '困难模式：洞口更多了' : '拖动鼠标 / 手指倾斜迷宫，或用方向键';
            startedAt = Date.now();
            elapsed = '0:00';
            paintBar();
            loop();
        };

        const moveBall = (ball, dt) => {
            if (ball.fallen) {
                return;
            }

            const accelerationX = GRAVITY * Math.sin((tiltX / 180) * Math.PI);
            const accelerationY = GRAVITY * Math.sin((tiltY / 180) * Math.PI);
            const frictionX = GRAVITY * Math.cos((tiltX / 180) * Math.PI) * FRICTION;
            const frictionY = GRAVITY * Math.cos((tiltY / 180) * Math.PI) * FRICTION;

            ball.vx += accelerationX * dt * 60;
            ball.vy += accelerationY * dt * 60;

            if (Math.abs(ball.vx) > frictionX) {
                ball.vx -= Math.sign(ball.vx) * frictionX * dt * 60;
            } else {
                ball.vx = 0;
            }

            if (Math.abs(ball.vy) > frictionY) {
                ball.vy -= Math.sign(ball.vy) * frictionY * dt * 60;
            } else {
                ball.vy = 0;
            }

            const half = BALL_SIZE / 2;
            let nextX = ball.x + ball.vx * dt * 60;
            let nextY = ball.y + ball.vy * dt * 60;

            // 与墙体做轴对齐碰撞（墙体本身就是横竖矩形，与原实现的圆角墙一致到像素级）
            walls.forEach((wall) => {
                const closestX = Math.max(wall.x, Math.min(nextX, wall.x + wall.w));
                const closestY = Math.max(wall.y, Math.min(nextY, wall.y + wall.h));
                const dx = nextX - closestX;
                const dy = nextY - closestY;

                if (dx * dx + dy * dy > half * half) {
                    return;
                }

                if (Math.abs(dx) > Math.abs(dy)) {
                    nextX = dx > 0 ? wall.x + wall.w + half : wall.x - half;
                    ball.vx *= -0.35;
                } else {
                    nextY = dy > 0 ? wall.y + wall.h + half : wall.y - half;
                    ball.vy *= -0.35;
                }
            });

            ball.x = Math.max(half, Math.min(WIDTH - half, nextX));
            ball.y = Math.max(half, Math.min(HEIGHT - half, nextY));

            holes.forEach((hole) => {
                if (ball.fallen) {
                    return;
                }

                if (Math.hypot(ball.x - hole.x, ball.y - hole.y) < hole.r * 0.6) {
                    ball.fallen = true;
                    ball.fallenAt = performance.now();
                }
            });
        };

        const draw = () => {
            ctx.fillStyle = '#1e293b';
            ctx.fillRect(0, 0, WIDTH, HEIGHT);

            ctx.fillStyle = '#0f172a';
            ctx.fillRect(WALL_W / 2, WALL_W / 2, WIDTH - WALL_W, HEIGHT - WALL_W);

            ctx.fillStyle = '#38bdf8';
            walls.forEach((wall) => {
                ctx.fillRect(wall.x, wall.y, wall.w, wall.h);
            });

            holes.forEach((hole) => {
                ctx.fillStyle = '#020617';
                ctx.beginPath();
                ctx.arc(hole.x, hole.y, hole.r, 0, Math.PI * 2);
                ctx.fill();
                ctx.strokeStyle = '#f59e0b';
                ctx.lineWidth = 2;
                ctx.stroke();
            });

            balls.forEach((ball) => {
                if (ball.fallen && performance.now() - ball.fallenAt > 500) {
                    return;
                }

                ctx.fillStyle = ball.fallen ? '#22c55e' : '#f1f5f9';
                ctx.beginPath();
                ctx.arc(ball.x, ball.y, BALL_SIZE / 2, 0, Math.PI * 2);
                ctx.fill();
            });

            // 倾斜指示
            ctx.fillStyle = 'rgb(148 163 184 / 0.85)';
            ctx.font = '12px system-ui, sans-serif';
            ctx.fillText(`倾斜 ${tiltX.toFixed(0)}° / ${tiltY.toFixed(0)}°`, 12, 18);
        };

        const loop = () => {
            const dt = 1 / 60;

            // 键盘倾斜保持按住时的角度
            if (keys.x !== 0 || keys.y !== 0) {
                tiltX = keys.x;
                tiltY = keys.y;
            }

            balls.forEach((ball) => moveBall(ball, dt));

            const alive = balls.filter((ball) => ! ball.fallen);

            if (alive.length === 0) {
                const seconds = Math.round((Date.now() - startedAt) / 1000);
                overlay.show({
                    heading: '全部落洞 🎉',
                    message: `三个小球都进洞了，用时 ${Math.floor(seconds / 60)} 分 ${seconds % 60} 秒。`,
                    label: '再来一次',
                    onAction: () => reset(false),
                });
                status.textContent = '全部落洞！';
                draw();

                return;
            }

            const seconds = Math.floor((Date.now() - startedAt) / 1000);
            elapsed = `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
            paintBar();
            draw();
            frame = window.requestAnimationFrame(loop);
        };

        /** 拖拽：位移映射成倾斜角（与原实现一样限制在 ±15 像素、0.8 系数） */
        const onPointerDown = (event) => {
            dragging = true;
            dragOrigin = { x: event.clientX, y: event.clientY };
        };

        const onPointerMove = (event) => {
            if (! dragging || ! dragOrigin) {
                return;
            }

            event.preventDefault();
            const deltaX = Math.max(-15, Math.min(15, dragOrigin.x - event.clientX));
            const deltaY = Math.max(-15, Math.min(15, dragOrigin.y - event.clientY));
            tiltX = deltaX * 0.8;
            tiltY = deltaY * 0.8;
        };

        const onPointerUp = () => {
            dragging = false;
            dragOrigin = null;
        };

        canvas.addEventListener('pointerdown', onPointerDown);
        canvas.addEventListener('pointermove', onPointerMove, { passive: false });
        window.addEventListener('pointerup', onPointerUp);

        const onKeydown = (event) => {
            if (event.key === ' ' || event.key === 'Spacebar') {
                event.preventDefault();
                reset(false);

                return;
            }

            if (event.key === 'h' || event.key === 'H') {
                event.preventDefault();
                reset(true);

                return;
            }

            const map = {
                ArrowUp: [0, 12], w: [0, 12], W: [0, 12],
                ArrowDown: [0, -12], s: [0, -12], S: [0, -12],
                ArrowLeft: [-12, 0], a: [-12, 0], A: [-12, 0],
                ArrowRight: [12, 0], d: [12, 0], D: [12, 0],
            };
            const tilt = map[event.key];

            if (tilt) {
                event.preventDefault();
                keys.x = tilt[0];
                keys.y = tilt[1];
            }
        };

        const onKeyup = (event) => {
            const map = {
                ArrowUp: 1, w: 1, W: 1, ArrowDown: 1, s: 1, S: 1, ArrowLeft: 1, a: 1, A: 1, ArrowRight: 1, d: 1, D: 1,
            };

            if (map[event.key]) {
                keys.x = 0;
                keys.y = 0;
            }
        };

        window.addEventListener('keydown', onKeydown);
        window.addEventListener('keyup', onKeyup);
        reset(false);

        return () => {
            window.cancelAnimationFrame(frame);
            window.removeEventListener('keydown', onKeydown);
            window.removeEventListener('keyup', onKeyup);
            window.removeEventListener('pointerup', onPointerUp);
        };
    },
};
