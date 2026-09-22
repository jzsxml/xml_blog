/**
 * 打砖块 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的所有参数：砖块 9 行 × 5 列（砖块 70×20、间隔 10、偏移 45 / 60）、
 * 小球半径 10、速度 4、挡板 80×10 速度 8、球落底后砖块全部复原并清零得分。
 * 相对原实现：画布改为固定内部分辨率（避免原文那种 canvas.width 反复被覆盖的问题），
 * 补上暂停、最高分，并同时支持键盘、鼠标拖动与触屏拖动。
 */

import { createBar, createCanvas, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const WIDTH = 800;
const HEIGHT = 600;
const BRICK_ROWS = 9;
const BRICK_COLS = 5;

const STYLES = `
.g-breakout-canvas {
    display: block;
    border-radius: 1rem;
    background: #0f172a;
}
`;

export default {
    id: 'breakout',
    name: '打砖块',
    desc: '控制挡板反弹小球，把 45 块砖全部打掉。',
    tags: ['街机', '键盘 / 触控'],
    how: [
        '← → 或 A D 移动挡板，也可以用鼠标 / 手指在画布上拖动挡板',
        '球打到砖块即消掉该砖并加 1 分，45 块砖全部打完会重新铺满继续挑战',
        '球掉出底部会清空得分并复原全部砖块；空格键可以暂停',
    ],

    mount(root) {
        useGameStyles('breakout', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['best', '最高分', readBest('breakout')],
        ]);
        const pauseButton = bar.button('暂停', () => togglePause());
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, { width: WIDTH, height: HEIGHT, className: 'g-breakout-canvas' });

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '← → 移动挡板，空格暂停';
        stage.append(status);

        const ball = { x: WIDTH / 2, y: HEIGHT / 2, size: 10, speed: 4, dx: 4, dy: -4 };
        const paddle = { x: WIDTH / 2 - 40, y: HEIGHT - 20, w: 80, h: 10, speed: 8, dx: 0 };
        const brickInfo = { w: 70, h: 20, padding: 10, offsetX: 45, offsetY: 60 };
        const bricks = [];

        for (let i = 0; i < BRICK_ROWS; i++) {
            bricks[i] = [];

            for (let j = 0; j < BRICK_COLS; j++) {
                bricks[i][j] = {
                    x: i * (brickInfo.w + brickInfo.padding) + brickInfo.offsetX,
                    y: j * (brickInfo.h + brickInfo.padding) + brickInfo.offsetY,
                    ...brickInfo,
                    visible: true,
                };
            }
        }

        let score = 0;
        let paused = false;
        let frame = null;

        const showAllBricks = () => bricks.forEach((column) => column.forEach((brick) => {
            brick.visible = true;
        }));

        const drawBall = () => {
            ctx.beginPath();
            ctx.arc(ball.x, ball.y, ball.size, 0, Math.PI * 2);
            ctx.fillStyle = '#e2e8f0';
            ctx.fill();
            ctx.closePath();
        };

        const drawPaddle = () => {
            ctx.beginPath();
            ctx.rect(paddle.x, paddle.y, paddle.w, paddle.h);
            ctx.fillStyle = '#6366f1';
            ctx.fill();
            ctx.closePath();
        };

        const drawBricks = () => {
            bricks.forEach((column) => column.forEach((brick) => {
                if (! brick.visible) {
                    return;
                }

                ctx.beginPath();
                ctx.rect(brick.x, brick.y, brick.w, brick.h);
                ctx.fillStyle = '#22d3ee';
                ctx.fill();
                ctx.closePath();
            }));
        };

        const drawScore = () => {
            ctx.font = '20px system-ui, sans-serif';
            ctx.fillStyle = '#94a3b8';
            ctx.textAlign = 'right';
            ctx.fillText(`得分 ${score}`, WIDTH - 20, 32);
            ctx.textAlign = 'left';
        };

        const draw = () => {
            ctx.clearRect(0, 0, WIDTH, HEIGHT);
            drawBricks();
            drawBall();
            drawPaddle();
            drawScore();
        };

        const movePaddle = () => {
            paddle.x += paddle.dx;

            if (paddle.x + paddle.w > WIDTH) {
                paddle.x = WIDTH - paddle.w;
            }

            if (paddle.x < 0) {
                paddle.x = 0;
            }
        };

        const moveBall = () => {
            ball.x += ball.dx;
            ball.y += ball.dy;

            if (ball.x + ball.size > WIDTH || ball.x - ball.size < 0) {
                ball.dx *= -1;
            }

            if (ball.y - ball.size < 0) {
                ball.dy *= -1;
            }

            if (
                ball.y + ball.size > paddle.y
                && ball.x - ball.size > paddle.x
                && ball.x + ball.size < paddle.x + paddle.w
            ) {
                ball.dy = -ball.speed;
            }

            bricks.forEach((column) => column.forEach((brick) => {
                if (! brick.visible) {
                    return;
                }

                if (
                    ball.x - ball.size > brick.x
                    && ball.x + ball.size < brick.x + brick.w
                    && ball.y + ball.size > brick.y
                    && ball.y - ball.size < brick.y + brick.h
                ) {
                    ball.dy *= -1;
                    brick.visible = false;
                    score += 1;
                    bar.set('score', score);
                    bar.set('best', saveBest('breakout', score));

                    if (score % (BRICK_ROWS * BRICK_COLS) === 0) {
                        showAllBricks();
                        status.textContent = `打完一轮啦（${score} 分），砖块已重新铺满`;
                    }
                }
            }));

            // 与原实现一致：球落底就复原砖块并清零得分
            if (ball.y + ball.size > HEIGHT) {
                showAllBricks();
                score = 0;
                bar.set('score', 0);
                ball.x = WIDTH / 2;
                ball.y = HEIGHT / 2;
                ball.dy = -Math.abs(ball.speed);
                status.textContent = '球掉出去了，砖块已复原，再来一次';
            }
        };

        const update = () => {
            if (! paused) {
                movePaddle();
                moveBall();
                draw();
            }

            frame = window.requestAnimationFrame(update);
        };

        const KEY_MAP = { ArrowRight: 1, ArrowLeft: -1, d: 1, a: -1, D: 1, A: -1 };

        const onKeydown = (event) => {
            if (event.key === ' ' || event.code === 'Space') {
                event.preventDefault();
                togglePause();

                return;
            }

            const direction = KEY_MAP[event.key];

            if (direction) {
                event.preventDefault();
                paddle.dx = direction * paddle.speed;
            }
        };

        const onKeyup = (event) => {
            if (KEY_MAP[event.key]) {
                paddle.dx = 0;
            }
        };

        /** 鼠标 / 触屏拖动挡板 */
        const pointToPaddle = (event) => {
            const rect = canvas.getBoundingClientRect();
            const clientX = event.touches?.[0]?.clientX ?? event.clientX;

            if (clientX === undefined) {
                return;
            }

            const ratio = WIDTH / rect.width;
            const x = (clientX - rect.left) * ratio;
            paddle.x = Math.min(Math.max(x - paddle.w / 2, 0), WIDTH - paddle.w);
        };

        canvas.addEventListener('mousemove', pointToPaddle);
        canvas.addEventListener('touchstart', (event) => {
            event.preventDefault();
            pointToPaddle(event);
        }, { passive: false });
        canvas.addEventListener('touchmove', (event) => {
            event.preventDefault();
            pointToPaddle(event);
        }, { passive: false });

        const togglePause = () => {
            paused = ! paused;
            pauseButton.textContent = paused ? '继续' : '暂停';
            status.textContent = paused ? '已暂停，点「继续」或按空格恢复' : '← → 移动挡板，空格暂停';
        };

        const reset = () => {
            showAllBricks();
            score = 0;
            paused = false;
            pauseButton.textContent = '暂停';
            ball.x = WIDTH / 2;
            ball.y = HEIGHT / 2;
            ball.dx = ball.speed;
            ball.dy = -ball.speed;
            paddle.x = WIDTH / 2 - paddle.w / 2;
            paddle.dx = 0;
            bar.set('score', 0);
            bar.set('best', readBest('breakout'));
            status.textContent = '← → 移动挡板，空格暂停';
            draw();
        };

        window.addEventListener('keydown', onKeydown);
        window.addEventListener('keyup', onKeyup);
        reset();
        update();

        return () => {
            window.removeEventListener('keydown', onKeydown);
            window.removeEventListener('keyup', onKeyup);
            window.cancelAnimationFrame(frame);
        };
    },
};
