/**
 * 泡泡龙 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 原实现本身就是纯 canvas，这里保留全部参数与规则：六边形排布（8 列、半径 18、行高 R×1.75、错行偏移）、
 * 三档难度（颜色数 / 初始行数 / 飞行速度 4-6、5-8、6-10）、同色相连 ≥3 即消除并按 10 分/颗计分、
 * 悬空泡泡掉落额外 15 分/颗、越过危险线（底部 80 像素内）即失败、清空全部泡泡即通关、
 * 瞄准角限制在 -π+0.2 到 -0.2 之间、碰到侧壁反弹、碰到顶部或已有泡泡则吸附到最近空位。
 */

import { createBar, createCanvas, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const COLS = 8;
const R = 18;
const ROW_H = R * 1.75;
const WIDTH = COLS * (R * 2) + 16;
const HEIGHT = 460;
const DANGER_Y = HEIGHT - 80;

const COLORS = ['#ef4444', '#3b82f6', '#22c55e', '#eab308', '#a855f7', '#f97316'];

const LEVELS = {
    easy: { label: '简单（4 色 4 行）', colors: 4, rows: 4, speed: 6 },
    medium: { label: '中等（5 色 5 行）', colors: 5, rows: 5, speed: 8 },
    hard: { label: '困难（6 色 6 行）', colors: 6, rows: 6, speed: 10 },
};

const STYLES = `
.g-bubble-shooter-canvas {
    display: block;
    border-radius: 1rem;
    background: #1e293b;
}
`;

export default {
    id: 'bubble-shooter',
    name: '泡泡龙',
    desc: '瞄准并发射泡泡，三个同色相连即可消除。',
    tags: ['消除', '鼠标 / 触控'],
    how: [
        '移动鼠标（或按住拖动）瞄准，点画布（或点「发射」）把当前泡泡射出去',
        '三个以上同色泡泡相连会一起消除，每颗 10 分；因此掉落的悬空泡泡每颗再加 15 分',
        '泡泡越过底部红色虚线即失败，全部清空则通关；左下角预览下一个泡泡的颜色',
    ],

    mount(root) {
        useGameStyles('bubble-shooter', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['rows', '剩余行数', 0],
            ['best', '最高分', readBest('bubble-shooter')],
        ]);

        const levelSelect = document.createElement('select');
        levelSelect.className = 'rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600';
        Object.entries(LEVELS).forEach(([key, config]) => {
            const option = document.createElement('option');
            option.value = key;
            option.textContent = config.label;
            levelSelect.append(option);
        });
        levelSelect.value = 'medium';
        bar.actions.append(levelSelect);

        const fireButton = bar.button('发射', () => shoot(), { primary: true });
        bar.button('重新开始', () => start(), { primary: true });
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, { width: WIDTH, height: HEIGHT, className: 'g-bubble-shooter-canvas max-w-[20rem]' });

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '移动鼠标瞄准，点画布发射';
        stage.append(status);

        const overlay = createOverlay(stage);

        let level = 'medium';
        let grid = [];
        let score = 0;
        let aimAngle = -Math.PI / 2;
        let current = 0;
        let next = 0;
        let flying = null;
        let running = false;
        let frame = null;

        const cfg = () => LEVELS[level];

        const colsInRow = (row) => (row % 2 === 0 ? COLS : COLS - 1);

        const cellCenter = (row, column) => ({
            x: R + column * (R * 2) + (row % 2 === 1 ? R : 0) + 8,
            y: R + row * ROW_H + 8,
        });

        const randomColor = () => Math.floor(Math.random() * cfg().colors);

        const initGrid = () => {
            grid = [];

            for (let row = 0; row < cfg().rows; row++) {
                const line = [];

                for (let column = 0; column < colsInRow(row); column++) {
                    line.push(randomColor());
                }

                grid.push(line);
            }
        };

        const neighbors = (row, column) => {
            const odd = row % 2 === 1;
            const deltas = odd
                ? [[0, -1], [0, 1], [-1, 0], [-1, 1], [1, 0], [1, 1]]
                : [[0, -1], [0, 1], [-1, -1], [-1, 0], [1, -1], [1, 0]];

            return deltas
                .map(([dr, dc]) => [row + dr, column + dc])
                .filter(([r, c]) => r >= 0 && r < grid.length && grid[r] && c >= 0 && c < grid[r].length && grid[r][c] !== null);
        };

        /** 同色连通块（与原实现一致的深度优先搜索） */
        const findCluster = (row, column) => {
            const color = grid[row][column];

            if (color === null) {
                return [];
            }

            const visited = new Set();
            const stack = [[row, column]];
            const cluster = [];

            while (stack.length > 0) {
                const [r, c] = stack.pop();
                const key = `${r},${c}`;

                if (visited.has(key)) {
                    continue;
                }

                visited.add(key);

                if (grid[r][c] !== color) {
                    continue;
                }

                cluster.push([r, c]);
                neighbors(r, c).forEach((entry) => stack.push(entry));
            }

            return cluster;
        };

        const connectedToCeiling = () => {
            const visited = new Set();

            if (grid.length === 0) {
                return visited;
            }

            const stack = [];

            for (let column = 0; column < grid[0].length; column++) {
                if (grid[0][column] !== null) {
                    stack.push([0, column]);
                }
            }

            while (stack.length > 0) {
                const [r, c] = stack.pop();
                const key = `${r},${c}`;

                if (visited.has(key)) {
                    continue;
                }

                visited.add(key);
                neighbors(r, c).forEach((entry) => stack.push(entry));
            }

            return visited;
        };

        const dropOrphans = () => {
            const connected = connectedToCeiling();
            let dropped = 0;

            grid.forEach((line, row) => line.forEach((value, column) => {
                if (value !== null && ! connected.has(`${row},${column}`)) {
                    grid[row][column] = null;
                    dropped += 1;
                }
            }));

            while (grid.length > 0 && grid[grid.length - 1].every((value) => value === null)) {
                grid.pop();
            }

            return dropped;
        };

        const paintBar = () => {
            bar.set('score', score);
            bar.set('rows', grid.length);
            bar.set('best', Math.max(readBest('bubble-shooter'), score));
        };

        const snapBubble = (x, y, color) => {
            let best = null;
            let bestDistance = Infinity;
            const maxRows = Math.max(grid.length + 1, cfg().rows + 2);

            for (let row = 0; row < maxRows; row++) {
                const total = colsInRow(row);

                if (! grid[row]) {
                    grid[row] = new Array(total).fill(null);
                }

                while (grid[row].length < total) {
                    grid[row].push(null);
                }

                for (let column = 0; column < total; column++) {
                    if (grid[row][column] !== null) {
                        continue;
                    }

                    const point = cellCenter(row, column);
                    const distance = Math.hypot(point.x - x, point.y - y);

                    if (distance < bestDistance) {
                        bestDistance = distance;
                        best = { row, column };
                    }
                }
            }

            if (! best) {
                return;
            }

            grid[best.row][best.column] = color;
            const cluster = findCluster(best.row, best.column);

            if (cluster.length >= 3) {
                cluster.forEach(([r, c]) => {
                    grid[r][c] = null;
                });
                score += cluster.length * 10;
                const dropped = dropOrphans();
                score += dropped * 15;
                status.textContent = dropped > 0
                    ? `消除 ${cluster.length} 个，掉落 ${dropped} 个悬空泡泡`
                    : `消除 ${cluster.length} 个泡泡`;
            }

            paintBar();
            checkEnd();
        };

        const checkEnd = () => {
            let any = false;
            let tooLow = false;

            grid.forEach((line, row) => line.forEach((value, column) => {
                if (value !== null) {
                    any = true;

                    if (cellCenter(row, column).y + R > DANGER_Y) {
                        tooLow = true;
                    }
                }
            }));

            if (! any) {
                finish(true);
            } else if (tooLow) {
                finish(false);
            }
        };

        const finish = (won) => {
            running = false;
            flying = null;
            window.cancelAnimationFrame(frame);
            const best = saveBest('bubble-shooter', score);
            paintBar();
            fireButton.disabled = false;
            fireButton.classList.remove('opacity-50');
            status.textContent = won ? '全部清空，通关！' : '泡泡越过红线，游戏结束';

            overlay.show({
                heading: won ? '全部清空 🎉' : '游戏结束',
                message: won ? `得分 ${score}，最高分 ${best}。` : `得分 ${score}，最高分 ${best}。`,
                label: '再来一局',
                onAction: () => start(),
            });
        };

        const shoot = () => {
            if (! running || flying) {
                return;
            }

            const speed = cfg().speed;
            flying = {
                x: WIDTH / 2,
                y: HEIGHT - 40,
                vx: Math.cos(aimAngle) * speed,
                vy: Math.sin(aimAngle) * speed,
                color: current,
            };
            current = next;
            next = randomColor();
        };

        const update = () => {
            if (! flying) {
                return;
            }

            flying.x += flying.vx;
            flying.y += flying.vy;

            if (flying.x - R < 0) {
                flying.x = R;
                flying.vx *= -1;
            }

            if (flying.x + R > WIDTH) {
                flying.x = WIDTH - R;
                flying.vx *= -1;
            }

            if (flying.y - R <= 0) {
                snapBubble(flying.x, R, flying.color);
                flying = null;

                return;
            }

            for (let row = 0; row < grid.length; row++) {
                for (let column = 0; column < grid[row].length; column++) {
                    if (grid[row][column] === null) {
                        continue;
                    }

                    const point = cellCenter(row, column);

                    if (Math.hypot(point.x - flying.x, point.y - flying.y) < R * 1.85) {
                        snapBubble(flying.x, flying.y, flying.color);
                        flying = null;

                        return;
                    }
                }
            }
        };

        const drawBubble = (x, y, colorIndex) => {
            ctx.beginPath();
            ctx.arc(x, y, R - 1, 0, Math.PI * 2);
            ctx.fillStyle = COLORS[colorIndex];
            ctx.fill();
            ctx.strokeStyle = 'rgb(255 255 255 / 0.35)';
            ctx.lineWidth = 2;
            ctx.stroke();
        };

        const draw = () => {
            ctx.clearRect(0, 0, WIDTH, HEIGHT);
            ctx.fillStyle = '#1e293b';
            ctx.fillRect(0, 0, WIDTH, HEIGHT);

            ctx.strokeStyle = 'rgb(239 68 68 / 0.5)';
            ctx.setLineDash([6, 6]);
            ctx.beginPath();
            ctx.moveTo(0, DANGER_Y);
            ctx.lineTo(WIDTH, DANGER_Y);
            ctx.stroke();
            ctx.setLineDash([]);

            grid.forEach((line, row) => line.forEach((value, column) => {
                if (value !== null) {
                    const point = cellCenter(row, column);
                    drawBubble(point.x, point.y, value);
                }
            }));

            if (! flying && running) {
                const startX = WIDTH / 2;
                const startY = HEIGHT - 40;
                ctx.strokeStyle = 'rgb(255 255 255 / 0.35)';
                ctx.beginPath();
                ctx.moveTo(startX, startY);
                let x = startX;
                let y = startY;
                let vx = Math.cos(aimAngle);
                let vy = Math.sin(aimAngle);

                for (let index = 0; index < 80; index++) {
                    x += vx * 8;
                    y += vy * 8;

                    if (x < R || x > WIDTH - R) {
                        vx *= -1;
                    }

                    if (y < 0) {
                        break;
                    }

                    ctx.lineTo(x, y);
                }

                ctx.stroke();
            }

            if (flying) {
                drawBubble(flying.x, flying.y, flying.color);
            } else if (running) {
                drawBubble(WIDTH / 2, HEIGHT - 40, current);
            }

            ctx.fillStyle = '#94a3b8';
            ctx.font = '12px system-ui, sans-serif';
            ctx.fillText('下一个', 12, HEIGHT - 12);
            drawBubble(66, HEIGHT - 28, next);
        };

        const loop = () => {
            update();
            draw();
            frame = window.requestAnimationFrame(loop);
        };

        /** 瞄准角限制在 -π+0.2 ~ -0.2（与原实现一致） */
        const aimFromEvent = (event) => {
            const rect = canvas.getBoundingClientRect();
            const clientX = event.touches?.[0]?.clientX ?? event.clientX;
            const clientY = event.touches?.[0]?.clientY ?? event.clientY;
            const x = ((clientX - rect.left) / rect.width) * WIDTH;
            const y = ((clientY - rect.top) / rect.height) * HEIGHT;
            const startX = WIDTH / 2;
            const startY = HEIGHT - 40;
            let angle = Math.atan2(y - startY, x - startX);

            if (angle > 0) {
                angle = -0.2;
            }

            aimAngle = Math.max(-Math.PI + 0.2, Math.min(-0.2, angle));
        };

        const start = () => {
            window.cancelAnimationFrame(frame);
            level = LEVELS[levelSelect.value] ? levelSelect.value : 'medium';
            initGrid();
            score = 0;
            current = randomColor();
            next = randomColor();
            flying = null;
            aimAngle = -Math.PI / 2;
            running = true;
            overlay.hide();
            fireButton.disabled = false;
            fireButton.classList.remove('opacity-50');
            paintBar();
            status.textContent = '移动鼠标瞄准，点画布发射';
            draw();
            frame = window.requestAnimationFrame(loop);
        };

        canvas.addEventListener('mousemove', aimFromEvent);
        canvas.addEventListener('touchmove', (event) => {
            event.preventDefault();
            aimFromEvent(event);
        }, { passive: false });
        canvas.addEventListener('click', () => shoot());
        canvas.addEventListener('touchend', (event) => {
            event.preventDefault();
            aimFromEvent(event);
            shoot();
        }, { passive: false });
        levelSelect.addEventListener('change', () => start());

        start();

        return () => {
            running = false;
            window.cancelAnimationFrame(frame);
        };
    },
};
