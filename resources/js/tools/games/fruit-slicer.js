/**
 * 切水果 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的规则与数值：水果从顶部随机横向位置落下、每次随机 1-6 像素的步进（每 10 毫秒一步）、
 * 漏掉一个扣一条命、共 3 条命、切中一个加 1 分、漏光即结束。
 * 相对原实现：原版依赖 jQuery + 远程图片（fruits/1.png…10.png）和 mouseover 触发，
 * 这里改成 canvas 绘制 emoji 水果、用指针划过或点击切开，并接入本站的最高分存储。
 */

import { createBar, createCanvas, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const WIDTH = 600;
const HEIGHT = 480;
const LIVES = 3;
const STEP_MS = 10;
const FRUITS = ['🍎', '🍊', '🍋', '🍉', '🍇', '🍓', '🍑', '🥝', '🍍', '🍒'];
const FRUIT_SIZE = 54;

const STYLES = `
.g-fruit-slicer-canvas {
    display: block;
    border-radius: 1rem;
    background: linear-gradient(#1e293b, #0f172a);
}
`;

export default {
    id: 'fruit-slicer',
    name: '切水果',
    desc: '在水果掉出屏幕前把它切开，漏掉三次就结束。',
    tags: ['反应', '鼠标 / 触控'],
    how: [
        '按住鼠标在水果上划过（触屏按住拖动）即可切开，也可以直接点水果',
        '每切中一个得 1 分，水果掉落的速度是随机的，越到后面越考验反应',
        '漏掉一个水果扣一条命，共 3 条命，漏光即结束；最高分记录在浏览器里',
    ],

    mount(root) {
        useGameStyles('fruit-slicer', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['lives', '剩余生命', LIVES],
            ['best', '最高分', readBest('fruit-slicer')],
        ]);
        const startButton = bar.button('开始', () => start(), { primary: true });
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, { width: WIDTH, height: HEIGHT, className: 'g-fruit-slicer-canvas' });

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点「开始」后按住鼠标划过水果即可切开';
        stage.append(status);

        const overlay = createOverlay(stage);

        let fruit = null;
        let playing = false;
        let score = 0;
        let lives = LIVES;
        let lastStep = 0;
        let frame = null;
        let pointerDown = false;
        const trail = [];

        const spawn = () => {
            fruit = {
                emoji: FRUITS[Math.floor(Math.random() * FRUITS.length)],
                x: Math.round((WIDTH - FRUIT_SIZE) * Math.random()),
                y: -FRUIT_SIZE,
                step: 1 + Math.round(5 * Math.random()),
            };
        };

        const paintBar = () => {
            bar.set('score', score);
            bar.set('lives', Math.max(0, lives));
            bar.set('best', Math.max(readBest('fruit-slicer'), score));
        };

        const draw = () => {
            ctx.clearRect(0, 0, WIDTH, HEIGHT);

            ctx.fillStyle = 'rgb(255 255 255 / 0.08)';

            for (let index = 0; index < 30; index++) {
                ctx.beginPath();
                ctx.arc((index * 137) % WIDTH, (index * 79) % HEIGHT, 2, 0, Math.PI * 2);
                ctx.fill();
            }

            if (fruit) {
                ctx.font = `${FRUIT_SIZE}px system-ui, "Apple Color Emoji", "Segoe UI Emoji", sans-serif`;
                ctx.textAlign = 'center';
                ctx.fillText(fruit.emoji, fruit.x + FRUIT_SIZE / 2, fruit.y + FRUIT_SIZE);
                ctx.textAlign = 'left';
            }

            if (trail.length > 1) {
                ctx.strokeStyle = 'rgb(248 250 252 / 0.55)';
                ctx.lineWidth = 3;
                ctx.beginPath();
                ctx.moveTo(trail[0].x, trail[0].y);
                trail.slice(1).forEach((point) => ctx.lineTo(point.x, point.y));
                ctx.stroke();
            }
        };

        const slice = () => {
            if (! playing || ! fruit) {
                return;
            }

            score += 1;
            paintBar();
            status.textContent = '切中啦！';
            spawn();
        };

        const loseLife = () => {
            lives -= 1;
            paintBar();

            if (lives <= 0) {
                finish();

                return;
            }

            status.textContent = `漏掉一个，还剩 ${lives} 条命`;
            spawn();
        };

        const finish = () => {
            playing = false;
            fruit = null;
            window.cancelAnimationFrame(frame);
            const best = saveBest('fruit-slicer', score);
            bar.set('best', best);
            startButton.disabled = false;
            startButton.classList.remove('opacity-50');
            status.textContent = `三次机会用完了，本局 ${score} 分`;

            overlay.show({
                heading: '游戏结束',
                message: `切中 ${score} 个水果，最高分 ${best}。`,
                label: '再来一局',
                onAction: () => start(),
            });
        };

        const loop = (now) => {
            if (! playing) {
                return;
            }

            // 与原实现一致：每 10 毫秒下落一次，每次 step 为 1-6 像素
            if (now - lastStep >= STEP_MS) {
                lastStep = now;

                if (fruit) {
                    fruit.y += fruit.step;

                    if (fruit.y > HEIGHT - 50) {
                        loseLife();
                    }
                }
            }

            draw();
            frame = window.requestAnimationFrame(loop);
        };

        const toPoint = (event) => {
            const rect = canvas.getBoundingClientRect();
            const clientX = event.touches?.[0]?.clientX ?? event.clientX;
            const clientY = event.touches?.[0]?.clientY ?? event.clientY;

            return {
                x: ((clientX - rect.left) / rect.width) * WIDTH,
                y: ((clientY - rect.top) / rect.height) * HEIGHT,
            };
        };

        /** 指针位置落在水果范围内即切开 */
        const trySlice = (event) => {
            if (! playing || ! fruit) {
                return;
            }

            const point = toPoint(event);
            trail.push(point);

            if (trail.length > 12) {
                trail.shift();
            }

            const hit = point.x >= fruit.x - 8
                && point.x <= fruit.x + FRUIT_SIZE + 8
                && point.y >= fruit.y - 8
                && point.y <= fruit.y + FRUIT_SIZE + 8;

            if (hit) {
                slice();
            }
        };

        const onDown = (event) => {
            pointerDown = true;
            trail.length = 0;
            trySlice(event);
        };

        const onMove = (event) => {
            if (! pointerDown) {
                return;
            }

            event.preventDefault();
            trySlice(event);
        };

        const onUp = () => {
            pointerDown = false;
            trail.length = 0;
        };

        canvas.addEventListener('mousedown', onDown);
        canvas.addEventListener('mousemove', onMove);
        window.addEventListener('mouseup', onUp);
        canvas.addEventListener('touchstart', (event) => {
            event.preventDefault();
            onDown(event);
        }, { passive: false });
        canvas.addEventListener('touchmove', onMove, { passive: false });
        window.addEventListener('touchend', onUp);

        const start = () => {
            window.cancelAnimationFrame(frame);
            overlay.hide();
            score = 0;
            lives = LIVES;
            playing = true;
            lastStep = performance.now();
            trail.length = 0;
            startButton.disabled = true;
            startButton.classList.add('opacity-50');
            paintBar();
            status.textContent = '按住鼠标划过水果即可切开';
            spawn();
            frame = window.requestAnimationFrame(loop);
        };

        return () => {
            playing = false;
            window.cancelAnimationFrame(frame);
            window.removeEventListener('mouseup', onUp);
            window.removeEventListener('touchend', onUp);
        };
    },
};
