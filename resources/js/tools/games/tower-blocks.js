/**
 * 堆方块 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 原实现用 three.js 做 3D 塔楼（依赖 CDN 的 three.js + GSAP TweenLite），这里用 canvas 2D
 * 复刻同一套玩法与数值：底座 10 单位宽（1 单位 = 12px）、每块高 2 单位、
 * 新方块在上一块上方左右往返移动、速度随层数线性加快（原为 0.1 + 层数 × 0.005，上限 4）、
 * 放置时悬空部分被切掉、重叠量小于 0.3 单位算「完美放置」（不缩窄并额外加分，原实现同逻辑）、
 * 完全错开即结束；配色沿用原文的正弦函数生成方式。
 */

import { createBar, createCanvas, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const WIDTH = 480;
const HEIGHT = 640;
const UNIT = 12;
const BASE_WIDTH = 10 * UNIT;
const BASE_HEIGHT = 2 * UNIT;
const PERFECT_THRESHOLD = 0.3 * UNIT;
const CAMERA_LEAD = 220;

const STYLES = `
.g-tower-blocks-canvas {
    display: block;
    border-radius: 1rem;
    background: linear-gradient(#d0cbc7, #e7e5e4);
}
`;

export default {
    id: 'tower-blocks',
    name: '堆方块',
    desc: '在方块来回移动时点一下把它叠上去，越叠越高。',
    tags: ['节奏', '鼠标 / 触控'],
    how: [
        '点画布、按空格或点「放置」把正在移动的方块叠到塔上',
        '只有重叠的部分会保留，露在外面的会被切掉；重叠得越准塔越宽，完全错开就结束',
        '放得几乎严丝合缝会算「完美放置」并额外加 1 分，方块速度会随层数越来越快',
    ],

    mount(root) {
        useGameStyles('tower-blocks', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['height', '层数', 1],
            ['best', '最高分', readBest('tower-blocks')],
        ]);
        const placeButton = bar.button('放置', () => place(), { primary: true });
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, { width: WIDTH, height: HEIGHT, className: 'g-tower-blocks-canvas max-w-[18rem]' });

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点画布或按空格放置方块';
        stage.append(status);

        const overlay = createOverlay(stage);

        let blocks = [];
        let active = null;
        let cameraY = 0;
        let score = 0;
        let frame = null;
        let lastTime = 0;
        let over = false;

        /** 与原实现一致：用正弦函数按层数生成柔和的颜色 */
        const blockColor = (index, colorOffset) => {
            const offset = index + colorOffset;
            const r = Math.sin(0.3 * offset) * 55 + 200;
            const g = Math.sin(0.3 * offset + 2) * 55 + 200;
            const b = Math.sin(0.3 * offset + 4) * 55 + 200;

            return `rgb(${Math.round(r)} ${Math.round(g)} ${Math.round(b)})`;
        };

        const createBlock = (previous) => {
            const index = previous ? previous.index + 1 : 1;
            const width = previous ? previous.width : BASE_WIDTH;
            const position = previous ? previous.x : (WIDTH - BASE_WIDTH) / 2;
            const speed = Math.min(0.1 + index * 0.005, 4) * 12;
            const direction = index % 2 === 1 ? 1 : -1;

            return {
                index,
                x: position,
                y: previous ? previous.y - BASE_HEIGHT : HEIGHT - 80 - BASE_HEIGHT,
                width,
                height: BASE_HEIGHT,
                color: blockColor(index, previous?.colorOffset ?? Math.round(Math.random() * 100)),
                colorOffset: previous?.colorOffset ?? Math.round(Math.random() * 100),
                moving: Boolean(previous),
                speed,
                direction,
                position: previous ? position + direction * 6 * UNIT : position,
            };
        };

        const reset = () => {
            window.cancelAnimationFrame(frame);
            blocks = [];
            over = false;
            score = 0;

            const base = createBlock(null);

            base.moving = false;
            base.x = (WIDTH - BASE_WIDTH) / 2;
            blocks.push(base);
            cameraY = base.y - (HEIGHT - BASE_HEIGHT - 40);

            active = createBlock(base);
            active.x = active.position;

            bar.set('score', 0);
            bar.set('height', 1);
            bar.set('best', readBest('tower-blocks'));
            status.textContent = '点画布或按空格放置方块';
            overlay.hide();
            lastTime = performance.now();
            frame = window.requestAnimationFrame(loop);
        };

        const drawBlock = (block) => {
            const y = block.y - cameraY;

            if (y < -block.height - 20 || y > HEIGHT + 40) {
                return;
            }

            ctx.fillStyle = block.color;
            ctx.fillRect(block.x, y, block.width, block.height);

            ctx.fillStyle = 'rgb(255 255 255 / 0.35)';
            ctx.fillRect(block.x, y, block.width, 3);

            ctx.fillStyle = 'rgb(15 23 42 / 0.12)';
            ctx.fillRect(block.x, y + block.height - 3, block.width, 3);
        };

        const draw = () => {
            ctx.clearRect(0, 0, WIDTH, HEIGHT);

            blocks.forEach(drawBlock);

            if (active && ! over) {
                active.y = blocks[blocks.length - 1].y - BASE_HEIGHT;
                drawBlock(active);

                // 落点参考线
                ctx.strokeStyle = 'rgb(79 70 229 / 0.35)';
                ctx.setLineDash([5, 5]);
                ctx.beginPath();
                ctx.moveTo(active.x, active.y - cameraY - 6);
                ctx.lineTo(active.x + active.width, active.y - cameraY - 6);
                ctx.stroke();
                ctx.setLineDash([]);
            }
        };

        const finish = () => {
            over = true;
            window.cancelAnimationFrame(frame);
            const best = saveBest('tower-blocks', score);
            bar.set('best', best);
            status.textContent = `完全错开了，本局 ${score} 分`;

            overlay.show({
                heading: '塔塌了',
                message: `叠了 ${blocks.length} 层，得分 ${score}，最高分 ${best}。`,
                label: '再来一次',
                onAction: () => reset(),
            });
        };

        const place = () => {
            if (! active || over) {
                return;
            }

            const previous = blocks[blocks.length - 1];
            const delta = Math.abs(active.x - previous.x);
            const overlap = previous.width - delta;

            if (overlap <= 0) {
                status.textContent = '完全错开了…';
                finish();

                return;
            }

            let placedWidth = overlap;
            let bonus = false;

            if (overlap < PERFECT_THRESHOLD || overlap >= previous.width) {
                // 与原实现一致：几乎完全重叠算完美放置，不缩窄
                placedWidth = previous.width;
                bonus = true;
            }

            const placed = {
                ...active,
                x: delta === 0 ? previous.x : Math.max(active.x, previous.x),
                width: placedWidth,
                moving: false,
            };

            placed.x = Math.min(Math.max(placed.x, 0), WIDTH - placed.width);

            blocks.push(placed);
            score += bonus ? 2 : 1;
            bar.set('score', score);
            bar.set('height', blocks.length);
            bar.set('best', Math.max(readBest('tower-blocks'), score));
            status.textContent = bonus ? '完美放置！+2 分' : `放置成功，当前 ${blocks.length} 层`;

            active = createBlock(placed);
            active.x = active.position;

            const targetCameraY = placed.y - CAMERA_LEAD;
            cameraY = Math.min(cameraY, targetCameraY);
        };

        const loop = (now) => {
            if (over) {
                return;
            }

            const delta = Math.min(32, now - lastTime);
            lastTime = now;

            if (active) {
                active.x += active.direction * active.speed * (delta / 16.67);
                active.position = active.x;

                if (active.x <= 0) {
                    active.x = 0;
                    active.direction = 1;
                } else if (active.x + active.width >= WIDTH) {
                    active.x = WIDTH - active.width;
                    active.direction = -1;
                }
            }

            draw();
            frame = window.requestAnimationFrame(loop);
        };

        const onKeydown = (event) => {
            if (event.code === 'Space' || event.key === ' ') {
                event.preventDefault();
                place();
            }
        };

        canvas.addEventListener('pointerdown', (event) => {
            event.preventDefault();
            place();
        });
        window.addEventListener('keydown', onKeydown);

        reset();

        return () => {
            window.cancelAnimationFrame(frame);
            window.removeEventListener('keydown', onKeydown);
        };
    },
};
