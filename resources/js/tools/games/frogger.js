/**
 * 青蛙过河 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的棋盘与参数：13×13 网格、格子 40 像素、每次跳跃 160 毫秒（带 cubic 缓动与 0.28 格高的弧线）、
 * 第 0 行为终点（5 个目标洞在第 1/3/6/9/11 列）、第 1-5 行为河道（原木与乌龟，第 2、4 行的乌龟会潜水）、
 * 第 6 行为安全岛（有蛇巡逻）、第 7-11 行为公路（小汽车与卡车双向行驶）、第 12 行为出发点；
 * 三档难度倒计时分别是 45 / 35 / 28 秒（与原实现一致），踩到车、掉水里、被蛇咬或超时都会掉一条命，
 * 跳到终点洞会按 `剩余秒数 × 10` 加分并重置计时；填满 5 个洞进入下一轮，车速提升 15%。
 * 相对原实现：用 canvas 绘制，补上轮数与通关判定（3 轮）。
 */

import { createBar, createCanvas, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const COLS = 13;
const CELL = 40;
const WIDTH = COLS * CELL;
const HEIGHT = 13 * CELL;
const HOP_MS = 160;
const RIVER_ROWS = [1, 2, 3, 4, 5];
const MEDIAN_ROW = 6;
const ROAD_ROWS = [7, 8, 9, 10, 11];
const START_ROW = 12;
const HOME_COLS = [1, 3, 6, 9, 11];
const DIVE_TURTLE_ROWS = [2, 4];
const ROUNDS_TO_WIN = 3;

const LEVELS = {
    easy: { label: '简单（45 秒 · 乌龟不潜水）', timer: 45, speed: 0.85, diving: false },
    medium: { label: '中等（35 秒 · 乌龟会潜水）', timer: 35, speed: 1, diving: true },
    hard: { label: '困难（28 秒 · 车更快）', timer: 28, speed: 1.25, diving: true },
};

const STYLES = `
.g-frogger-canvas {
    display: block;
    border-radius: 1rem;
    background: #1e293b;
}
`;

export default {
    id: 'frogger',
    name: '青蛙过河',
    desc: '穿过车流与河流，把青蛙送到 5 个终点洞里。',
    tags: ['街机', '键盘 / 触控'],
    how: [
        '↑ ↓ ← → 或 W A S D 让青蛙跳一格（每次 160 毫秒），点画布两侧的按钮或滑动也可以',
        '公路上别被车撞到；河里要踩在原木或乌龟上跟着漂，掉进水里会淹死（第 2、4 行的乌龟会潜水）',
        '安全岛上有蛇巡逻要绕开；填满 5 个终点洞进入下一轮并提速，三轮通关。三档难度倒计时不同',
    ],

    mount(root) {
        useGameStyles('frogger', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['lives', '生命', 3],
            ['homes', '已进洞', '0 / 5'],
            ['round', '轮数', 1],
            ['time', '剩余时间', 45],
            ['best', '最高分', readBest('frogger')],
        ]);

        const levelSelect = document.createElement('select');
        levelSelect.className = 'rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600';
        Object.entries(LEVELS).forEach(([key, config]) => {
            const option = document.createElement('option');
            option.value = key;
            option.textContent = config.label;
            levelSelect.append(option);
        });
        bar.actions.append(levelSelect);
        bar.button('重新开始', () => reset(true), { primary: true });
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, { width: WIDTH, height: HEIGHT, className: 'g-frogger-canvas max-w-[26rem]' });

        const pad = document.createElement('div');
        pad.className = 'grid w-40 grid-cols-3 gap-1.5';

        const makePad = (label, area, dx, dy) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'tool-chip h-10 justify-center';
            button.style.gridArea = area;
            button.textContent = label;
            button.addEventListener('click', () => hop(dx, dy));
            pad.append(button);
        };

        makePad('↑', '1 / 2', 0, -1);
        makePad('←', '2 / 1', -1, 0);
        makePad('↓', '2 / 2', 0, 1);
        makePad('→', '2 / 3', 1, 0);
        stage.append(pad);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '↑ ↓ ← → 跳跃，送青蛙进洞';
        stage.append(status);

        const overlay = createOverlay(stage);

        let level = 'easy';
        let score = 0;
        let lives = 3;
        let round = 1;
        let homes = [];
        let cars = [];
        let floaters = [];
        let snake = null;
        let frog = { col: 6, row: START_ROW, x: 6 * CELL, y: START_ROW * CELL, riding: null };
        let hopState = null;
        let timer = 0;
        let over = false;
        let paused = false;
        let frame = null;
        let lastTime = 0;
        let time = 0;

        const cfg = () => LEVELS[level];

        const speedScale = () => cfg().speed * (round > 1 ? 1 + (round - 1) * 0.15 : 1);

        const buildTraffic = () => {
            cars = [];
            floaters = [];

            const carColors = ['#e74c3c', '#f1c40f', '#3498db', '#9b59b6', '#e67e22', '#1abc9c'];
            const roadSpecs = [
                { row: 7, dir: 1, count: 3, gap: 220, base: 1.5, kind: 'car' },
                { row: 8, dir: -1, count: 3, gap: 260, base: 1.9, kind: 'truck' },
                { row: 9, dir: 1, count: 4, gap: 200, base: 1.7, kind: 'car' },
                { row: 10, dir: -1, count: 3, gap: 240, base: 2.1, kind: 'car' },
                { row: 11, dir: 1, count: 3, gap: 280, base: 1.4, kind: 'truck' },
            ];

            roadSpecs.forEach((spec) => {
                for (let index = 0; index < spec.count; index++) {
                    const width = spec.kind === 'car'
                        ? CELL * (1.45 + (index % 3) * 0.4)
                        : CELL * (2.1 + (index % 2) * 0.55);
                    cars.push({
                        row: spec.row,
                        x: (index * spec.gap + spec.row * 37) % (WIDTH + spec.gap) - CELL,
                        w: width,
                        dir: spec.dir,
                        speed: spec.base * speedScale(),
                        color: carColors[(spec.row + index) % carColors.length],
                        kind: spec.kind,
                    });
                }
            });

            const riverSpecs = [
                { row: 1, kind: 'log', count: 3, speed: 1.1, width: CELL * 3 },
                { row: 2, kind: 'turtle', count: 4, speed: -0.9, width: CELL * 1.6 },
                { row: 3, kind: 'log', count: 3, speed: 0.8, width: CELL * 2.4 },
                { row: 4, kind: 'turtle', count: 4, speed: 1.2, width: CELL * 1.6 },
                { row: 5, kind: 'log', count: 3, speed: -1.3, width: CELL * 3.2 },
            ];

            riverSpecs.forEach((spec) => {
                for (let index = 0; index < spec.count; index++) {
                    floaters.push({
                        row: spec.row,
                        kind: spec.kind,
                        x: (index * (WIDTH / spec.count) + spec.row * 29) % (WIDTH + CELL * 4) - CELL,
                        w: spec.width,
                        speed: spec.speed * speedScale(),
                        divePeriod: 4 + Math.random() * 2,
                        divePhase: Math.random() * 4,
                    });
                }
            });

            snake = { row: MEDIAN_ROW, x: 0, w: CELL * 1.4, speed: 1.6 * speedScale() };
        };

        const updateHud = () => {
            bar.set('lives', Math.max(0, lives));
            bar.set('homes', `${homes.filter(Boolean).length} / ${homes.length}`);
            bar.set('round', round);
            bar.set('time', Math.max(0, Math.ceil(timer)));
            bar.set('best', Math.max(readBest('frogger'), score));
        };

        const beginRound = (full) => {
            if (full) {
                score = 0;
                lives = 3;
                round = 1;
            }

            homes = HOME_COLS.map(() => false);
            buildTraffic();
            resetFrog();
            timer = cfg().timer;
            over = false;
            paused = false;
            overlay.hide();
            updateHud();
        };

        const resetFrog = () => {
            frog = { col: 6, row: START_ROW, x: 6 * CELL, y: START_ROW * CELL, riding: null };
            hopState = null;
            timer = cfg().timer;
            updateHud();
        };

        const finish = (won, message) => {
            over = true;
            window.cancelAnimationFrame(frame);
            const best = saveBest('frogger', score);
            updateHud();

            overlay.show({
                heading: won ? '通关 🎉' : '游戏结束',
                message: `${message}　得分 ${score}，最高分 ${best}。`,
                label: '再来一局',
                onAction: () => {
                    beginRound(true);
                    lastTime = performance.now();
                    frame = window.requestAnimationFrame(loop);
                },
            });
        };

        const loseLife = (reason) => {
            lives -= 1;
            status.textContent = reason;
            updateHud();

            if (lives <= 0) {
                finish(false, reason);

                return;
            }

            resetFrog();
        };

        const fillHome = (index) => {
            homes[index] = true;
            const bonus = Math.floor(timer) * 10;
            score += 50 + bonus;
            updateHud();
            status.textContent = `进洞得分 +${50 + bonus}`;

            if (homes.every(Boolean)) {
                if (round >= ROUNDS_TO_WIN) {
                    finish(true, `三轮全部完成，共 ${score} 分。`);

                    return;
                }

                round += 1;
                homes = HOME_COLS.map(() => false);
                buildTraffic();
                resetFrog();
                status.textContent = `第 ${round} 轮开始，车速更快了`;

                return;
            }

            resetFrog();
        };

        const frogDrawPos = () => {
            if (! hopState) {
                return { x: frog.x, y: frog.y };
            }

            const raw = Math.min(1, hopState.elapsed / hopState.duration);
            const eased = 1 - (1 - raw) ** 3;

            return {
                x: hopState.fromX + (hopState.toX - hopState.fromX) * eased,
                y: hopState.fromY + (hopState.toY - hopState.fromY) * eased - Math.sin(raw * Math.PI) * CELL * 0.28,
            };
        };

        const frogBox = () => {
            const position = frogDrawPos();

            return { x: position.x + 7, y: position.y + 7, w: CELL - 14, h: CELL - 14 };
        };

        const overlaps = (a, b) => a.x < b.x + b.w && a.x + a.w > b.x && a.y < b.y + b.h && a.y + a.h > b.y;

        const hop = (dx, dy) => {
            if (over || hopState) {
                return;
            }

            const nextCol = Math.max(0, Math.min(COLS - 1, frog.col + dx));
            const nextRow = Math.max(0, Math.min(START_ROW, frog.row + dy));

            if (nextRow === 0) {
                const index = HOME_COLS.indexOf(nextCol);

                if (index === -1 || homes[index]) {
                    status.textContent = '这里没有洞，换个列跳';

                    return;
                }

                hopState = {
                    fromX: frogDrawPos().x,
                    fromY: frogDrawPos().y,
                    toX: nextCol * CELL,
                    toY: 0,
                    elapsed: 0,
                    duration: HOP_MS,
                    targetCol: nextCol,
                    targetRow: 0,
                    homeIndex: index,
                };

                return;
            }

            hopState = {
                fromX: frogDrawPos().x,
                fromY: frogDrawPos().y,
                toX: nextCol * CELL,
                toY: nextRow * CELL,
                elapsed: 0,
                duration: HOP_MS,
                targetCol: nextCol,
                targetRow: nextRow,
                homeIndex: null,
            };
        };

        const finishHop = () => {
            const state = hopState;
            hopState = null;
            frog.col = state.targetCol;
            frog.row = state.targetRow;
            frog.x = state.toX;
            frog.y = state.toY;

            if (state.homeIndex !== null) {
                fillHome(state.homeIndex);

                return;
            }

            if (ROAD_ROWS.includes(frog.row) && cars.some((car) => car.row === frog.row && overlaps(frogBox(), {
                x: car.x, y: car.row * CELL + 8, w: car.w, h: CELL - 16,
            }))) {
                loseLife('被车撞到了');
            }
        };

        const update = (delta) => {
            time += delta;

            if (over || paused) {
                return;
            }

            if (hopState) {
                hopState.elapsed += delta * 1000;

                if (hopState.elapsed >= hopState.duration) {
                    finishHop();
                }
            }

            cars.forEach((car) => {
                car.x += car.speed * car.dir * delta * 60;

                if (car.x > WIDTH + 40) {
                    car.x = -car.w - 40;
                }

                if (car.x < -car.w - 40) {
                    car.x = WIDTH + 40;
                }
            });

            floaters.forEach((floater) => {
                floater.x += floater.speed * delta * 60;

                if (floater.x > WIDTH + CELL * 4) {
                    floater.x = -CELL * 4;
                }

                if (floater.x < -CELL * 5) {
                    floater.x = WIDTH + CELL;
                }
            });

            if (snake) {
                snake.x += snake.speed * delta * 60;

                if (snake.x > WIDTH) {
                    snake.x = -snake.w;
                }
            }

            timer -= delta;

            if (timer <= 0) {
                loseLife('时间到了');

                return;
            }

            updateHud();

            // 河流：跟着踏板漂，否则落水；乌龟潜水时失去支撑
            if (RIVER_ROWS.includes(frog.row) && ! hopState) {
                const box = frogBox();
                const ride = frog.riding && floaters.includes(frog.riding) ? frog.riding : null;
                const onRide = ride ?? floaters.find((floater) => {
                    const diving = cfg().diving && floater.kind === 'turtle'
                        && DIVE_TURTLE_ROWS.includes(floater.row)
                        && ((time + floater.divePhase) % floater.divePeriod) > floater.divePeriod - 1.2;

                    return floater.row === frog.row && ! diving && overlaps(box, {
                        x: floater.x, y: floater.row * CELL + 6, w: floater.w, h: CELL - 12,
                    });
                });

                if (! onRide) {
                    frog.riding = null;
                    loseLife('掉进水里了');

                    return;
                }

                const diving = cfg().diving && onRide.kind === 'turtle'
                    && DIVE_TURTLE_ROWS.includes(onRide.row)
                    && ((time + onRide.divePhase) % onRide.divePeriod) > onRide.divePeriod - 1.2;

                if (diving) {
                    frog.riding = null;
                    loseLife('乌龟潜水了');

                    return;
                }

                frog.riding = onRide;
                frog.x += onRide.speed * delta * 60;
                frog.col = Math.round(frog.x / CELL);

                if (frog.x < -CELL * 0.5 || frog.x > WIDTH - CELL * 0.5) {
                    loseLife('被水流冲出了画面');

                    return;
                }
            } else if (frog.row !== START_ROW) {
                frog.riding = null;
            }

            // 公路与安全岛的碰撞
            if (! hopState && ROAD_ROWS.includes(frog.row)) {
                const box = frogBox();

                if (cars.some((car) => car.row === frog.row && overlaps(box, {
                    x: car.x, y: car.row * CELL + 8, w: car.w, h: CELL - 16,
                }))) {
                    loseLife('被车撞到了');

                    return;
                }
            }

            if (! hopState && frog.row === MEDIAN_ROW && snake && overlaps(frogBox(), {
                x: snake.x, y: MEDIAN_ROW * CELL + 10, w: snake.w, h: CELL - 20,
            })) {
                loseLife('被蛇咬到了');
            }
        };

        const draw = () => {
            // 背景分区
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(0, 0, WIDTH, CELL);
            ctx.fillStyle = '#166534';
            HOME_COLS.forEach((col, index) => {
                ctx.fillStyle = homes[index] ? '#22c55e' : '#166534';

                if (index === 0 || index === HOME_COLS.length - 1) {
                    ctx.fillRect(col * CELL - 8, 0, CELL + 16, CELL);
                } else {
                    ctx.fillRect(col * CELL - 4, 0, CELL + 8, CELL);
                }
            });

            RIVER_ROWS.forEach((row) => {
                ctx.fillStyle = row % 2 === 0 ? '#0c4a6e' : '#075985';
                ctx.fillRect(0, row * CELL, WIDTH, CELL);
            });

            ctx.fillStyle = '#334155';
            ctx.fillRect(0, MEDIAN_ROW * CELL, WIDTH, CELL);

            ROAD_ROWS.forEach((row) => {
                ctx.fillStyle = row % 2 === 0 ? '#1f2937' : '#111827';
                ctx.fillRect(0, row * CELL, WIDTH, CELL);
                ctx.strokeStyle = 'rgb(250 250 250 / 0.25)';
                ctx.setLineDash([12, 12]);
                ctx.beginPath();
                ctx.moveTo(0, row * CELL + CELL - 2);
                ctx.lineTo(WIDTH, row * CELL + CELL - 2);
                ctx.stroke();
                ctx.setLineDash([]);
            });

            ctx.fillStyle = '#3f6212';
            ctx.fillRect(0, START_ROW * CELL, WIDTH, CELL);

            // 踏板
            floaters.forEach((floater) => {
                const diving = cfg().diving && floater.kind === 'turtle'
                    && DIVE_TURTLE_ROWS.includes(floater.row)
                    && ((time + floater.divePhase) % floater.divePeriod) > floater.divePeriod - 1.2;

                if (floater.kind === 'log') {
                    ctx.fillStyle = '#78350f';
                    ctx.fillRect(floater.x, floater.row * CELL + 10, floater.w, CELL - 20);
                    ctx.fillStyle = '#92400e';
                    ctx.fillRect(floater.x + 4, floater.row * CELL + 14, floater.w - 8, 4);
                } else {
                    ctx.fillStyle = diving ? 'rgb(20 184 166 / 0.35)' : '#14b8a6';
                    const count = Math.max(1, Math.round(floater.w / CELL));

                    for (let index = 0; index < count; index++) {
                        ctx.beginPath();
                        ctx.arc(floater.x + CELL * 0.6 + index * CELL * 0.8, floater.row * CELL + CELL / 2, CELL * 0.3, 0, Math.PI * 2);
                        ctx.fill();
                    }
                }
            });

            // 车辆
            cars.forEach((car) => {
                ctx.fillStyle = car.color;
                ctx.fillRect(car.x, car.row * CELL + 8, car.w, CELL - 16);
                ctx.fillStyle = '#e2e8f0';
                ctx.fillRect(car.x + 8, car.row * CELL + 12, car.w * 0.3, CELL - 24);
            });

            // 蛇
            if (snake) {
                ctx.fillStyle = '#84cc16';
                ctx.fillRect(snake.x, MEDIAN_ROW * CELL + 14, snake.w, CELL - 28);
                ctx.fillStyle = '#365314';
                ctx.fillRect(snake.x + snake.w - 8, MEDIAN_ROW * CELL + 18, 6, 6);
            }

            // 青蛙
            const position = frogDrawPos();
            ctx.fillStyle = '#22c55e';
            ctx.beginPath();
            ctx.ellipse(position.x + CELL / 2, position.y + CELL / 2, CELL * 0.32, CELL * 0.28, 0, 0, Math.PI * 2);
            ctx.fill();
            ctx.fillStyle = '#f8fafc';
            ctx.beginPath();
            ctx.arc(position.x + CELL * 0.38, position.y + CELL * 0.38, 3.2, 0, Math.PI * 2);
            ctx.arc(position.x + CELL * 0.62, position.y + CELL * 0.38, 3.2, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = 'rgb(248 250 252 / 0.85)';
            ctx.font = '12px system-ui, sans-serif';
            ctx.fillText(`第 ${round} 轮 · 剩余 ${Math.max(0, Math.ceil(timer))} 秒`, 10, HEIGHT - 8);
        };

        const loop = (now) => {
            const delta = Math.min(0.05, (now - lastTime) / 1000);
            lastTime = now;

            update(delta);
            draw();

            if (! over) {
                frame = window.requestAnimationFrame(loop);
            }
        };

        const onKeydown = (event) => {
            const map = {
                ArrowUp: [0, -1], w: [0, -1], W: [0, -1],
                ArrowDown: [0, 1], s: [0, 1], S: [0, 1],
                ArrowLeft: [-1, 0], a: [-1, 0], A: [-1, 0],
                ArrowRight: [1, 0], d: [1, 0], D: [1, 0],
            };
            const move = map[event.key];

            if (move) {
                event.preventDefault();
                hop(move[0], move[1]);
            }
        };

        const reset = (full) => {
            window.cancelAnimationFrame(frame);
            level = LEVELS[levelSelect.value] ? levelSelect.value : 'easy';
            beginRound(full ?? true);
            status.textContent = '↑ ↓ ← → 跳跃，送青蛙进洞';
            lastTime = performance.now();
            frame = window.requestAnimationFrame(loop);
        };

        levelSelect.addEventListener('change', () => reset(true));
        window.addEventListener('keydown', onKeydown);
        reset(true);

        return () => {
            over = true;
            window.cancelAnimationFrame(frame);
            window.removeEventListener('keydown', onKeydown);
        };
    },
};
