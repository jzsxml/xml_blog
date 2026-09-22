/**
 * 吃豆人 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 原实现本身就是纯 canvas，这里保留其全部参数：28×31 的迷宫布局、走廊格 20px / 墙体 16px、
 * 吃豆人 8 格/秒、幽灵 6 格/秒（撞墙时随机换向且不回头）、转弯判定需要对齐到 0.35 格以内、
 * 隧道左右穿行、碰撞距离小于 0.7 就掉命、豆子 10 分与能量豆 50 分、共 3 条命、嘴角开合动画。
 * 相对原实现：`alert` 结算改成遮罩、背景警报音改为可选（默认关闭，避免自动播放被浏览器拦截），
 * 并补上暂停、屏幕方向键与最高分记录。
 */

import { createBar, createCanvas, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const TILE = 16;
const CORRIDOR = 20;
const COLS = 28;
const ROWS = 31;

/** 0 空地 / 1 墙 / 2 豆子 / 3 能量豆（与原实现同一张布局） */
const LAYOUT = [
    '1111111111111111111111111111',
    '1222222222112222222222222221',
    '1211112112112112112111112121',
    '1311112112112112112111112131',
    '1222222222222222222222222221',
    '1211112111112111112111112121',
    '1222222112222222211222222221',
    '1111112112111112112111111111',
    '0000012112110002112110000000',
    '1111112112111112112111111111',
    '1222222222222112222222222221',
    '1211112111112111112111112121',
    '1222212222222222222222122221',
    '1111212111110001111122111111',
    '0000212110000000000122110000',
    '1111212110111111101122111111',
    '1222222220222222202222222221',
    '1211112112111112112111112121',
    '1222222112222222211222222221',
    '1111112112111112112111111111',
    '0000012112110002112110000000',
    '1111112112111112112111111111',
    '1222222222222222222222222221',
    '1211112111112111112111112121',
    '1311112222222112222222112131',
    '1222222111112111111122222221',
    '1111112112222222212111111111',
    '1222222222112222112222222221',
    '1211111112112112111111112121',
    '1222222222222222222222222221',
    '1111111111111111111111111111',
];

const STYLES = `
.g-pac-man-canvas {
    display: block;
    border-radius: 1rem;
    background: #000016;
}
`;

export default {
    id: 'pac-man',
    name: '吃豆人',
    desc: '吃光迷宫里的豆子，别被两只幽灵抓到。',
    tags: ['街机', '键盘 / 触控'],
    how: [
        '↑ ↓ ← → 或 W A S D 控制方向，也可以在下方十字方向键上点按',
        '吃掉一颗豆子 10 分、能量豆 50 分，清空整个迷宫即通关；左右两侧可以穿墙绕行',
        '被幽灵碰到就掉一条命并回到起点，共 3 条命；空格可以暂停',
    ],

    mount(root) {
        useGameStyles('pac-man', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['lives', '生命', 3],
            ['left', '剩余豆子', 0],
            ['best', '最高分', readBest('pac-man')],
        ]);
        const pauseButton = bar.button('暂停', () => togglePause());
        bar.button('重新开始', () => restart(), { primary: true });
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, {
            width: COLS * CORRIDOR,
            height: ROWS * CORRIDOR,
            className: 'g-pac-man-canvas max-w-[24rem]',
        });

        const pad = document.createElement('div');
        pad.className = 'grid w-40 grid-cols-3 gap-1.5';

        const makePad = (label, area, dx, dy) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'tool-chip h-10 justify-center';
            button.style.gridArea = area;
            button.textContent = label;
            button.addEventListener('click', () => setDirection(dx, dy));
            pad.append(button);
        };

        makePad('↑', '1 / 2', 0, -1);
        makePad('←', '2 / 1', -1, 0);
        makePad('↓', '2 / 2', 0, 1);
        makePad('→', '2 / 3', 1, 0);
        stage.append(pad);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '↑ ↓ ← → 或 W A S D 控制方向，空格暂停';
        stage.append(status);

        const overlay = createOverlay(stage);

        const pacman = { x: 1, y: 29, dirX: 0, dirY: 0, nextDirX: 0, nextDirY: 0, speed: 8 };
        const ghosts = [
            { x: 13, y: 14, dirX: 1, dirY: 0, color: '#ff4b4b' },
            { x: 14, y: 14, dirX: -1, dirY: 0, color: '#4bc6ff' },
        ];

        let map = [];
        let pellets = 0;
        let score = 0;
        let lives = 3;
        let over = false;
        let paused = false;
        let lastTime = 0;
        let gameTime = 0;
        let frame = null;

        const initMap = () => {
            map = [];
            pellets = 0;

            for (let row = 0; row < ROWS; row++) {
                const line = [];

                for (let column = 0; column < COLS; column++) {
                    const value = Number(LAYOUT[row][column]);

                    if (value === 2 || value === 3) {
                        pellets += 1;
                    }

                    line.push(value);
                }

                map.push(line);
            }
        };

        const resetEntities = () => {
            pacman.x = 1;
            pacman.y = 29;
            pacman.dirX = 0;
            pacman.dirY = 0;
            pacman.nextDirX = 0;
            pacman.nextDirY = 0;

            ghosts[0].x = 13;
            ghosts[0].y = 14;
            ghosts[0].dirX = 1;
            ghosts[0].dirY = 0;

            ghosts[1].x = 14;
            ghosts[1].y = 14;
            ghosts[1].dirX = -1;
            ghosts[1].dirY = 0;
        };

        const paintBar = () => {
            bar.set('score', score);
            bar.set('lives', Math.max(0, lives));
            bar.set('left', pellets);
            bar.set('best', Math.max(readBest('pac-man'), score));
        };

        const isWall = (column, row) => {
            if (row < 0 || row >= ROWS || column < 0 || column >= COLS) {
                return true;
            }

            return map[row][column] === 1;
        };

        const setDirection = (dx, dy) => {
            pacman.nextDirX = dx;
            pacman.nextDirY = dy;
        };

        const handleInput = () => {
            const centerColumn = Math.round(pacman.x);
            const centerRow = Math.round(pacman.y);
            const offsetX = Math.abs(pacman.x - centerColumn);
            const offsetY = Math.abs(pacman.y - centerRow);
            const aligned = offsetX < 0.35 && offsetY < 0.35;
            const stopped = pacman.dirX === 0 && pacman.dirY === 0;

            if (! aligned && ! stopped) {
                return;
            }

            const targetColumn = centerColumn + pacman.nextDirX;
            const targetRow = centerRow + pacman.nextDirY;

            if (! isWall(targetColumn, targetRow)) {
                pacman.dirX = pacman.nextDirX;
                pacman.dirY = pacman.nextDirY;
            }
        };

        const movePacman = (delta) => {
            handleInput();

            const distance = pacman.speed * delta;
            let nextX = pacman.x + pacman.dirX * distance;
            let nextY = pacman.y + pacman.dirY * distance;

            if (nextX < 0) {
                nextX = COLS - 1;
            }

            if (nextX > COLS - 1) {
                nextX = 0;
            }

            const column = Math.round(nextX);
            const row = Math.round(nextY);

            if (isWall(column, row)) {
                pacman.x = column - pacman.dirX;
                pacman.y = row - pacman.dirY;
                pacman.dirX = 0;
                pacman.dirY = 0;

                return;
            }

            pacman.x = nextX;
            pacman.y = nextY;

            const eatColumn = Math.round(pacman.x);
            const eatRow = Math.round(pacman.y);
            const cell = map[eatRow]?.[eatColumn];

            if (cell === 2 || cell === 3) {
                score += cell === 2 ? 10 : 50;
                map[eatRow][eatColumn] = 0;
                pellets -= 1;
                paintBar();

                if (pellets <= 0) {
                    finish(true);
                }
            }
        };

        const moveGhost = (ghost, delta) => {
            const speed = 6 * delta;
            const nextX = ghost.x + ghost.dirX * speed;
            const nextY = ghost.y + ghost.dirY * speed;
            const column = Math.round(nextX);
            const row = Math.round(nextY);

            if (isWall(column, row)) {
                const options = [
                    { x: 1, y: 0 }, { x: -1, y: 0 }, { x: 0, y: 1 }, { x: 0, y: -1 },
                ].filter((option) => ! (option.x === -ghost.dirX && option.y === -ghost.dirY));

                const choice = options[Math.floor(Math.random() * options.length)];
                ghost.dirX = choice.x;
                ghost.dirY = choice.y;

                return;
            }

            ghost.x = nextX;
            ghost.y = nextY;

            if (ghost.x < 0) {
                ghost.x = COLS - 1;
            }

            if (ghost.x > COLS - 1) {
                ghost.x = 0;
            }
        };

        const checkCollisions = () => {
            ghosts.forEach((ghost) => {
                const dx = ghost.x - pacman.x;
                const dy = ghost.y - pacman.y;

                if (Math.sqrt(dx * dx + dy * dy) >= 0.7) {
                    return;
                }

                lives -= 1;
                paintBar();
                status.textContent = `被抓住了，还剩 ${Math.max(0, lives)} 条命`;

                if (lives <= 0) {
                    finish(false);

                    return;
                }

                resetEntities();
            });
        };

        const drawMap = () => {
            for (let row = 0; row < ROWS; row++) {
                for (let column = 0; column < COLS; column++) {
                    const value = map[row][column];
                    const x = column * CORRIDOR;
                    const y = row * CORRIDOR;

                    if (value === 1) {
                        const wallX = x + (CORRIDOR - TILE) / 2;
                        const wallY = y + (CORRIDOR - TILE) / 2;
                        ctx.fillStyle = '#001b4d';
                        ctx.fillRect(wallX, wallY, TILE, TILE);
                        ctx.strokeStyle = '#0ff';
                        ctx.lineWidth = 2;
                        ctx.strokeRect(wallX + 2, wallY + 2, TILE - 4, TILE - 4);

                        continue;
                    }

                    ctx.fillStyle = '#000016';
                    ctx.fillRect(x, y, CORRIDOR, CORRIDOR);

                    if (value === 2 || value === 3) {
                        ctx.fillStyle = '#ffd966';
                        ctx.beginPath();
                        ctx.arc(x + CORRIDOR / 2, y + CORRIDOR / 2, value === 2 ? 2 : 4, 0, Math.PI * 2);
                        ctx.fill();
                    }
                }
            }
        };

        const drawPacman = () => {
            const x = pacman.x * CORRIDOR + CORRIDOR / 2;
            const y = pacman.y * CORRIDOR + CORRIDOR / 2;
            const angle = pacman.dirX === 1 ? 0
                : pacman.dirX === -1 ? Math.PI
                    : pacman.dirY === -1 ? -Math.PI / 2
                        : pacman.dirY === 1 ? Math.PI / 2 : 0;
            const mouth = 0.08 + 0.28 * (0.5 + 0.5 * Math.sin(gameTime * 18));

            ctx.fillStyle = '#ffd966';
            ctx.beginPath();
            ctx.moveTo(x, y);
            ctx.arc(x, y, CORRIDOR * 0.6, angle + mouth, angle + Math.PI * 2 - mouth);
            ctx.closePath();
            ctx.fill();
        };

        const drawGhost = (ghost) => {
            const x = Math.round(ghost.x) * CORRIDOR + CORRIDOR / 2;
            const y = Math.round(ghost.y) * CORRIDOR + CORRIDOR / 2;
            const radius = CORRIDOR * 0.6;

            ctx.fillStyle = ghost.color;
            ctx.beginPath();
            ctx.arc(x, y, radius, Math.PI, 0);
            ctx.lineTo(x + radius, y + radius);
            ctx.lineTo(x - radius, y + radius);
            ctx.closePath();
            ctx.fill();

            ctx.fillStyle = '#fff';
            ctx.beginPath();
            ctx.arc(x - radius / 3, y - radius / 4, radius / 4, 0, Math.PI * 2);
            ctx.arc(x + radius / 3, y - radius / 4, radius / 4, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#000';
            ctx.beginPath();
            ctx.arc(x - radius / 3, y - radius / 4, radius / 8, 0, Math.PI * 2);
            ctx.arc(x + radius / 3, y - radius / 4, radius / 8, 0, Math.PI * 2);
            ctx.fill();
        };

        const draw = () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            drawMap();
            drawPacman();
            ghosts.forEach(drawGhost);

            if (paused) {
                ctx.font = '700 24px system-ui, sans-serif';
                ctx.fillStyle = 'rgb(248 250 252 / 0.75)';
                ctx.textAlign = 'center';
                ctx.fillText('已暂停', canvas.width / 2, canvas.height / 2);
                ctx.textAlign = 'left';
            }
        };

        const loop = (timestamp) => {
            if (! lastTime) {
                lastTime = timestamp;
            }

            const delta = Math.min(0.05, (timestamp - lastTime) / 1000);
            lastTime = timestamp;
            gameTime = timestamp / 1000;

            if (! over && ! paused) {
                movePacman(delta);
                ghosts.forEach((ghost) => moveGhost(ghost, delta));
                checkCollisions();
            }

            draw();
            frame = window.requestAnimationFrame(loop);
        };

        const finish = (won) => {
            over = true;
            const best = saveBest('pac-man', score);
            paintBar();
            status.textContent = won ? '迷宫清空，通关！' : '游戏结束';

            overlay.show({
                heading: won ? '全部吃光 🎉' : '游戏结束',
                message: `得分 ${score}，最高分 ${best}。`,
                label: '再来一局',
                onAction: () => restart(),
            });
        };

        const togglePause = () => {
            if (over) {
                return;
            }

            paused = ! paused;
            pauseButton.textContent = paused ? '继续' : '暂停';
        };

        const restart = () => {
            score = 0;
            lives = 3;
            over = false;
            paused = false;
            pauseButton.textContent = '暂停';
            initMap();
            resetEntities();
            paintBar();
            overlay.hide();
            status.textContent = '↑ ↓ ← → 或 W A S D 控制方向，空格暂停';
        };

        const onKeydown = (event) => {
            if (event.key === ' ' || event.code === 'Space') {
                event.preventDefault();
                togglePause();

                return;
            }

            const map = {
                ArrowUp: [0, -1], w: [0, -1], W: [0, -1],
                ArrowDown: [0, 1], s: [0, 1], S: [0, 1],
                ArrowLeft: [-1, 0], a: [-1, 0], A: [-1, 0],
                ArrowRight: [1, 0], d: [1, 0], D: [1, 0],
            };
            const direction = map[event.key];

            if (direction) {
                event.preventDefault();
                setDirection(direction[0], direction[1]);
            }
        };

        window.addEventListener('keydown', onKeydown);
        restart();
        frame = window.requestAnimationFrame(loop);

        return () => {
            over = true;
            window.cancelAnimationFrame(frame);
            window.removeEventListener('keydown', onKeydown);
        };
    },
};
