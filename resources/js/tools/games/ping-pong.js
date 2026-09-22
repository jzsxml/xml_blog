/**
 * 乒乓球 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的参数与规则：球半径 10、速度 5、挡板 10×80、挡板速度 10、先到 10 分获胜；
 * 球撞板后会按原逻辑随机化纵向速度（reset 里 `Math.random() * 10 - 5`），得分后回中并反向。
 * 相对原实现：原文用 jQuery 弹窗 + 刷新页面重开，这里改成遮罩与页内重开，
 * 并补上暂停、触屏控制与「人机对战」（原版自动挡板是注释掉的，这里做成可选）。
 */

import { createBar, createCanvas, createOverlay, createStage, useGameStyles } from './shell.js';

const WIDTH = 800;
const HEIGHT = 500;
const BALL_RADIUS = 10;
const PADDLE_W = 10;
const PADDLE_H = 80;
const PADDLE_SPEED = 10;
const MAX_SCORE = 10;

const STYLES = `
.g-ping-pong-canvas {
    display: block;
    border-radius: 1rem;
    background: #0f172a;
}
`;

export default {
    id: 'ping-pong',
    name: '乒乓球',
    desc: '左右两块挡板对打，先拿到 10 分的一方获胜。',
    tags: ['街机', '键盘 / 触控'],
    how: [
        '左挡板用 W / S 控制，右挡板用 ↑ / ↓ 控制，先拿到 10 分者获胜',
        '也可以打开「人机对战」，让电脑控制右挡板（跟随球的位置移动）',
        '点「开始」发球，空格暂停；触屏可以用两侧的上下按钮控制挡板',
    ],

    mount(root) {
        useGameStyles('ping-pong', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['left', '左方', 0],
            ['right', '右方', 0],
            ['max', '获胜分', MAX_SCORE],
        ]);
        const startButton = bar.button('开始', () => startGame(), { primary: true });
        const pauseButton = bar.button('暂停', () => togglePause());
        const modeButton = bar.button('人机对战', () => toggleAi());
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, { width: WIDTH, height: HEIGHT, className: 'g-ping-pong-canvas' });

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点「开始」发球：左 W / S，右 ↑ / ↓';
        stage.append(status);

        const overlay = createOverlay(stage);

        let ballX = WIDTH / 2;
        let ballY = HEIGHT / 2;
        let ballSpeedX = 5;
        let ballSpeedY = 5;
        let leftY = HEIGHT / 2 - PADDLE_H / 2;
        let rightY = HEIGHT / 2 - PADDLE_H / 2;
        let leftScore = 0;
        let rightScore = 0;
        let running = false;
        let paused = false;
        let frame = null;
        let aiMode = false;
        const keys = { up: false, down: false, w: false, s: false };

        const draw = () => {
            ctx.clearRect(0, 0, WIDTH, HEIGHT);

            ctx.strokeStyle = 'rgb(148 163 184 / 0.35)';
            ctx.beginPath();
            ctx.moveTo(WIDTH / 2, 0);
            ctx.lineTo(WIDTH / 2, HEIGHT);
            ctx.stroke();

            ctx.fillStyle = '#e2e8f0';
            ctx.beginPath();
            ctx.arc(ballX, ballY, BALL_RADIUS, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#6366f1';
            ctx.fillRect(0, leftY, PADDLE_W, PADDLE_H);

            ctx.fillStyle = '#f97316';
            ctx.fillRect(WIDTH - PADDLE_W, rightY, PADDLE_W, PADDLE_H);

            ctx.font = '22px system-ui, sans-serif';
            ctx.fillStyle = '#94a3b8';
            ctx.fillText(String(leftScore), WIDTH / 2 - 40, 34);
            ctx.fillText(String(rightScore), WIDTH / 2 + 24, 34);
        };

        const resetBall = () => {
            ballX = WIDTH / 2;
            ballY = HEIGHT / 2;
            ballSpeedX = -ballSpeedX;
            ballSpeedY = Math.random() * 10 - 5;
        };

        const update = () => {
            if (! running || paused) {
                frame = window.requestAnimationFrame(update);

                return;
            }

            if (keys.up && rightY > 0) {
                rightY -= PADDLE_SPEED;
            }

            if (keys.down && rightY + PADDLE_H < HEIGHT) {
                rightY += PADDLE_SPEED;
            }

            if (keys.w && leftY > 0) {
                leftY -= PADDLE_SPEED;
            }

            if (keys.s && leftY + PADDLE_H < HEIGHT) {
                leftY += PADDLE_SPEED;
            }

            if (aiMode) {
                // 电脑跟随球的位置（原实现里注释掉的自动挡板逻辑）
                const target = ballY - PADDLE_H / 2;
                const diff = target - rightY;

                if (Math.abs(diff) > PADDLE_SPEED / 2) {
                    rightY += Math.sign(diff) * Math.min(PADDLE_SPEED, Math.abs(diff));
                }

                rightY = Math.min(Math.max(rightY, 0), HEIGHT - PADDLE_H);
            }

            ballX += ballSpeedX;
            ballY += ballSpeedY;

            if (ballY - BALL_RADIUS < 0 || ballY + BALL_RADIUS > HEIGHT) {
                ballSpeedY = -ballSpeedY;
            }

            if (ballX - BALL_RADIUS < PADDLE_W && ballY > leftY && ballY < leftY + PADDLE_H) {
                ballSpeedX = -ballSpeedX;
            }

            if (ballX + BALL_RADIUS > WIDTH - PADDLE_W && ballY > rightY && ballY < rightY + PADDLE_H) {
                ballSpeedX = -ballSpeedX;
            }

            if (ballX < 0) {
                rightScore += 1;
                bar.set('right', rightScore);
                resetBall();
            } else if (ballX > WIDTH) {
                leftScore += 1;
                bar.set('left', leftScore);
                resetBall();
            }

            if (leftScore === MAX_SCORE || rightScore === MAX_SCORE) {
                finish(leftScore === MAX_SCORE ? '左方（W / S）' : aiMode ? '电脑' : '右方（↑ / ↓）');
            }

            draw();
            frame = window.requestAnimationFrame(update);
        };

        const finish = (winner) => {
            running = false;
            status.textContent = `${winner}获胜`;

            overlay.show({
                heading: `${winner}获胜 🎉`,
                message: `本局比分 ${leftScore} : ${rightScore}，先到 ${MAX_SCORE} 分者胜。`,
                label: '再来一局',
                onAction: () => reset(false),
            });
        };

        const startGame = () => {
            overlay.hide();
            running = true;
            paused = false;
            pauseButton.textContent = '暂停';
            startButton.disabled = true;
            startButton.classList.add('opacity-50');
            status.textContent = aiMode ? '你控制左挡板（W / S），电脑控制右挡板' : '左 W / S，右 ↑ / ↓';
        };

        const togglePause = () => {
            if (! running) {
                return;
            }

            paused = ! paused;
            pauseButton.textContent = paused ? '继续' : '暂停';
            status.textContent = paused ? '已暂停' : '继续比赛';
        };

        const toggleAi = () => {
            aiMode = ! aiMode;
            modeButton.textContent = aiMode ? '双人对战' : '人机对战';
            reset(false);
        };

        const reset = (keepScore) => {
            if (! keepScore) {
                leftScore = 0;
                rightScore = 0;
            }

            running = false;
            paused = false;
            startButton.disabled = false;
            startButton.classList.remove('opacity-50');
            startButton.textContent = '开始';
            pauseButton.textContent = '暂停';
            leftY = HEIGHT / 2 - PADDLE_H / 2;
            rightY = HEIGHT / 2 - PADDLE_H / 2;
            ballX = WIDTH / 2;
            ballY = HEIGHT / 2;
            ballSpeedX = 5;
            ballSpeedY = 5;
            bar.set('left', leftScore);
            bar.set('right', rightScore);
            status.textContent = '点「开始」发球：左 W / S，右 ↑ / ↓';
            overlay.hide();
            draw();
        };

        const onKeydown = (event) => {
            if (event.key === ' ' || event.code === 'Space') {
                event.preventDefault();
                togglePause();

                return;
            }

            const map = {
                ArrowUp: 'up', ArrowDown: 'down', w: 'w', s: 's', W: 'w', S: 's',
            };
            const key = map[event.key];

            if (key) {
                event.preventDefault();
                keys[key] = true;
            }
        };

        const onKeyup = (event) => {
            const map = {
                ArrowUp: 'up', ArrowDown: 'down', w: 'w', s: 's', W: 'w', S: 's',
            };
            const key = map[event.key];

            if (key) {
                keys[key] = false;
            }
        };

        const bindHold = (selector, key) => {
            const button = stage.querySelector(selector);

            if (! button) {
                return;
            }

            ['pointerdown', 'touchstart'].forEach((type) => button.addEventListener(type, (event) => {
                event.preventDefault();
                keys[key] = true;
            }, { passive: false }));

            ['pointerup', 'pointerleave', 'touchend', 'touchcancel'].forEach((type) => button.addEventListener(type, () => {
                keys[key] = false;
            }));
        };

        const touchPad = document.createElement('div');
        touchPad.className = 'flex w-full max-w-md items-center justify-between gap-3';

        const makePad = (label, key) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'tool-chip h-11 flex-1 justify-center';
            button.dataset.pad = key;
            button.textContent = label;
            touchPad.append(button);
        };

        makePad('左 ↑', 'w');
        makePad('左 ↓', 's');
        makePad('右 ↑', 'up');
        makePad('右 ↓', 'down');
        stage.append(touchPad);

        bindHold('[data-pad="w"]', 'w');
        bindHold('[data-pad="s"]', 's');
        bindHold('[data-pad="up"]', 'up');
        bindHold('[data-pad="down"]', 'down');

        window.addEventListener('keydown', onKeydown);
        window.addEventListener('keyup', onKeyup);
        reset(false);
        update();

        return () => {
            running = false;
            window.removeEventListener('keydown', onKeydown);
            window.removeEventListener('keyup', onKeyup);
            window.cancelAnimationFrame(frame);
        };
    },
};
