/**
 * 过马路 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 原实现用 three.js 做 3D 视角（依赖 CDN），这里用 canvas 2D 俯视视角复刻同一套玩法与数值：
 * 17 条横向通道、通道宽 42 像素、小鸡尺寸 15、每次跳跃耗时 200 毫秒（与原实现的 stepTime 一致）、
 * 通道类型 car / truck / forest 三种、移动速度 2 / 2.5 / 3、车身配色三选一；
 * 每往前跳一条通道加 1 分，被车撞到或被树挡住即结束，记录最高分。
 */

import { createBar, createCanvas, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const WIDTH = 600;
const HEIGHT = 520;
const COLUMNS = 17;
const STEP = 34;
const CHICKEN = 22;
const STEP_MS = 200;
const LANE_TYPES = ['car', 'truck', 'forest'];
const LANE_SPEEDS = [2, 2.5, 3];
const VEHICLE_COLORS = ['#a52523', '#bdb638', '#78b14b'];

const STYLES = `
.g-crossy-road-canvas {
    display: block;
    border-radius: 1rem;
    background: #365314;
    touch-action: none;
}
`;

export default {
    id: 'crossy-road',
    name: '过马路',
    desc: '跳着往前穿车流，别被车撞到，也别撞上树。',
    tags: ['街机', '键盘 / 触控'],
    how: [
        '↑ ↓ ← → 或 W A S D 让鸡向前、向后、向左、向右跳一格，每次跳跃固定 200 毫秒',
        '往前每跳一条通道加 1 分；被车撞到或被树挡住即结束（卡车更长更快，森林通道要绕开树）',
        '车辆会在通道里横向移动并穿屏，通道速度分 2 / 2.5 / 3 三档随机；最高分记录在浏览器里',
    ],

    mount(root) {
        useGameStyles('crossy-road', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '当前行', 0],
            ['best', '最高分', readBest('crossy-road')],
        ]);
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, { width: WIDTH, height: HEIGHT, className: 'g-crossy-road-canvas' });

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '↑ ↓ ← → 跳跃，注意车流';
        stage.append(status);

        const overlay = createOverlay(stage);

        let lanes = [];
        let column = Math.floor(COLUMNS / 2);
        let lane = 0;
        let camLane = 0;
        let score = 0;
        let over = false;
        let frame = null;
        let lastTime = 0;
        let stepFrom = 0;
        let stepTo = 0;
        let stepStart = 0;
        let moving = false;
        let targetColumn = column;
        let targetLane = 0;

        const laneType = (index) => LANE_TYPES[index % LANE_TYPES.length];

        const makeLane = (index) => {
            const type = laneType(index);
            const speed = LANE_SPEEDS[index % LANE_SPEEDS.length];
            const objects = [];

            if (type === 'forest') {
                objects.push({ x: (index * 137) % WIDTH, w: 34, color: '#166534', tree: true });
                objects.push({ x: (index * 311 + 160) % WIDTH, w: 34, color: '#166534', tree: true });
            } else {
                const count = type === 'truck' ? 2 : 3;

                for (let i = 0; i < count; i++) {
                    objects.push({
                        x: (i * (WIDTH / count) + (index * 53)) % WIDTH,
                        w: type === 'truck' ? 96 : 62,
                        color: VEHICLE_COLORS[(index + i) % VEHICLE_COLORS.length],
                        tree: false,
                    });
                }
            }

            return {
                index,
                type,
                speed: index % 2 === 0 ? speed : -speed,
                objects,
            };
        };

        const ensureLanes = () => {
            while (lanes.length < lane + 8) {
                lanes.push(makeLane(lanes.length));
            }
        };

        const paintBar = () => {
            bar.set('score', score);
            bar.set('best', Math.max(readBest('crossy-road'), score));
        };

        /** 用跳跃进度插值出小鸡的屏幕位置 */
        const chickenPosition = () => {
            let progress = 1;

            if (moving) {
                progress = Math.min(1, (performance.now() - stepStart) / STEP_MS);
            }

            const lanePosition = stepFrom + (stepTo - stepFrom) * progress;
            const columnPosition = column + (targetColumn - column) * 0;

            return { row: lanePosition, column: columnPosition };
        };

        const laneScreenY = (index) => HEIGHT - 90 - (index - camLane) * STEP;

        const drawLane = (item) => {
            const y = laneScreenY(item.index) - STEP / 2;

            if (y < -STEP * 2 || y > HEIGHT + STEP) {
                return;
            }

            if (item.type === 'forest') {
                ctx.fillStyle = '#3f6212';
            } else {
                ctx.fillStyle = '#334155';
            }

            ctx.fillRect(0, y, WIDTH, STEP - 2);

            item.objects.forEach((object) => {
                const top = y + 4;

                if (object.tree) {
                    ctx.fillStyle = '#78350f';
                    ctx.fillRect(object.x + 12, top + 12, 8, 12);
                    ctx.fillStyle = '#15803d';
                    ctx.beginPath();
                    ctx.arc(object.x + 16, top + 10, 11, 0, Math.PI * 2);
                    ctx.fill();

                    return;
                }

                ctx.fillStyle = object.color;
                ctx.fillRect(object.x, top + 3, object.w, STEP - 10);

                ctx.fillStyle = '#e2e8f0';
                ctx.fillRect(object.x + 10, top + 6, object.w * 0.28, STEP - 16);
            });
        };

        const drawChicken = () => {
            const { row, column: columnPosition } = chickenPosition();
            const x = WIDTH / 2 + (columnPosition - (COLUMNS - 1) / 2) * STEP;
            const y = laneScreenY(row) - CHICKEN / 2;

            ctx.fillStyle = '#f8fafc';
            ctx.beginPath();
            ctx.ellipse(x, y, CHICKEN / 2, CHICKEN / 2.4, 0, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#f59e0b';
            ctx.beginPath();
            ctx.arc(x + CHICKEN / 2 - 2, y - 2, 2.5, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#0f172a';
            ctx.beginPath();
            ctx.arc(x + 3, y - 3, 1.6, 0, Math.PI * 2);
            ctx.fill();
        };

        const draw = () => {
            ctx.fillStyle = '#365314';
            ctx.fillRect(0, 0, WIDTH, HEIGHT);

            lanes.forEach(drawLane);
            drawChicken();

            if (moving) {
                paintBar();
            }
        };

        const hits = (item) => {
            if (item.index !== Math.round(stepTo)) {
                return false;
            }

            const chickenX = WIDTH / 2 + (targetColumn - (COLUMNS - 1) / 2) * STEP;
            const chickenLeft = chickenX - CHICKEN / 2;
            const chickenRight = chickenX + CHICKEN / 2;

            return item.objects.some((object) => chickenRight > object.x + 2 && chickenLeft < object.x + object.w - 2);
        };

        const finish = () => {
            over = true;
            const best = saveBest('crossy-road', score);
            paintBar();
            status.textContent = `撞上了，本次前进 ${score} 行`;

            overlay.show({
                heading: score >= best && score > 0 ? '刷新最高分 🎉' : '游戏结束',
                message: `前进 ${score} 行，最高分 ${best}。`,
                label: '再来一局',
                onAction: () => reset(),
            });
        };

        const loop = (now) => {
            const delta = Math.min(32, now - lastTime);
            lastTime = now;

            if (! over) {
                lanes.forEach((item) => {
                    if (item.type === 'forest') {
                        return;
                    }

                    item.objects.forEach((object) => {
                        object.x += item.speed * (delta / 16.67);

                        if (object.x > WIDTH + 40) {
                            object.x = -object.w - 20;
                        }

                        if (object.x < -object.w - 40) {
                            object.x = WIDTH + 20;
                        }
                    });
                });

                if (moving) {
                    const progress = (now - stepStart) / STEP_MS;

                    if (progress >= 1) {
                        moving = false;
                        lane = stepTo;
                        column = targetColumn;
                        score = Math.max(score, lane);
                        paintBar();

                        if (lanes.some(hits)) {
                            finish();
                        }
                    }
                } else if (lanes.some((item) => item.index === lane && item.type !== 'forest' && item.objects.some((object) => {
                    const chickenX = WIDTH / 2 + (column - (COLUMNS - 1) / 2) * STEP;

                    return chickenX + CHICKEN / 2 > object.x + 2 && chickenX - CHICKEN / 2 < object.x + object.w - 2;
                }))) {
                    finish();
                }

                if (lane > camLane + 2) {
                    camLane = lane - 2;
                }

                if (lane < camLane - 2) {
                    camLane = lane + 2;
                }
            }

            draw();
            frame = window.requestAnimationFrame(loop);
        };

        const hop = (dx, dy) => {
            if (over || moving) {
                return;
            }

            const nextColumn = Math.min(COLUMNS - 1, Math.max(0, column + dx));
            const nextLane = Math.max(0, lane + dy);

            if (nextColumn === column && nextLane === lane) {
                return;
            }

            stepFrom = lane;
            stepTo = nextLane;
            targetColumn = nextColumn;
            stepStart = performance.now();
            moving = true;
            ensureLanes();
        };

        const onKeydown = (event) => {
            const map = {
                ArrowUp: [0, 1], w: [0, 1], W: [0, 1],
                ArrowDown: [0, -1], s: [0, -1], S: [0, -1],
                ArrowLeft: [-1, 0], a: [-1, 0], A: [-1, 0],
                ArrowRight: [1, 0], d: [1, 0], D: [1, 0],
            };
            const move = map[event.key];

            if (move) {
                event.preventDefault();
                hop(move[0], move[1]);
            }
        };

        const bindSwipe = () => {
            let start = null;

            canvas.addEventListener('pointerdown', (event) => {
                start = { x: event.clientX, y: event.clientY };
            });

            canvas.addEventListener('pointerup', (event) => {
                if (! start) {
                    return;
                }

                const dx = event.clientX - start.x;
                const dy = event.clientY - start.y;
                start = null;

                if (Math.max(Math.abs(dx), Math.abs(dy)) < 24) {
                    return;
                }

                if (Math.abs(dx) > Math.abs(dy)) {
                    hop(dx > 0 ? 1 : -1, 0);
                } else {
                    hop(0, dy > 0 ? -1 : 1);
                }
            });
        };

        const reset = () => {
            window.cancelAnimationFrame(frame);
            lanes = [];
            column = Math.floor(COLUMNS / 2);
            targetColumn = column;
            lane = 0;
            camLane = 0;
            score = 0;
            over = false;
            moving = false;
            stepFrom = 0;
            stepTo = 0;
            for (let index = 0; index < 12; index++) {
                lanes.push(makeLane(index));
            }
            overlay.hide();
            paintBar();
            status.textContent = '↑ ↓ ← → 跳跃，注意车流';
            lastTime = performance.now();
            frame = window.requestAnimationFrame(loop);
        };

        window.addEventListener('keydown', onKeydown);
        bindSwipe();
        reset();

        return () => {
            over = true;
            window.cancelAnimationFrame(frame);
            window.removeEventListener('keydown', onKeydown);
        };
    },
};
