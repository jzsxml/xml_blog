/**
 * 跳跳跳 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的全部物理与关卡参数：重力 0.45、起跳力度 -12、水平速度 5、
 * 平台宽度 60-120、平台间距 50-120、玩家 36×40、镜头提前量 0.4、
 * 以及三类平台概率（普通 / 易碎 15% / 移动 35%）与「只往上走才加分、掉出屏幕即结束」的规则。
 * 相对原实现：画布保持原分辨率 480×600（原文处理 devicePixelRatio 时反复覆盖 canvas 尺寸），
 * 操作除键盘外补上屏幕左右按钮与触屏，并接入本站的最高分存储。
 */

import { createBar, createCanvas, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const WIDTH = 480;
const HEIGHT = 600;
const GRAVITY = 0.45;
const JUMP_FORCE = -12;
const MOVE_SPEED = 5;
const PLATFORM_MIN_WIDTH = 60;
const PLATFORM_MAX_WIDTH = 120;
const PLATFORM_HEIGHT = 14;
const PLATFORM_GAP_MIN = 50;
const PLATFORM_GAP_MAX = 120;
const PLAYER_WIDTH = 36;
const PLAYER_HEIGHT = 40;
const CAMERA_LEAD = 0.4;

const STYLES = `
.g-doodle-jump-canvas {
    display: block;
    border-radius: 1rem;
    background: linear-gradient(#e0f2fe, #f8fafc);
}
`;

export default {
    id: 'doodle-jump',
    name: '跳跳跳',
    desc: '踩着平台不断往上跳，注意易碎和会移动的平台。',
    tags: ['跳跃', '键盘 / 触控'],
    how: [
        '← → 或 A D 左右移动，也可以按住屏幕下方的左右按钮',
        '跳上普通平台会继续弹起，棕色易碎平台踩过就碎，蓝色平台会左右移动',
        '只算最高处的成绩，掉出屏幕底部即结束；最高分会记在浏览器里',
    ],

    mount(root) {
        useGameStyles('doodle-jump', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['best', '最高分', readBest('doodle-jump')],
        ]);
        const startButton = bar.button('开始', () => start(), { primary: true });
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, { width: WIDTH, height: HEIGHT, className: 'g-doodle-jump-canvas' });

        const pad = document.createElement('div');
        pad.className = 'flex w-full max-w-xs items-center justify-between gap-3';

        const leftButton = document.createElement('button');
        leftButton.type = 'button';
        leftButton.className = 'tool-chip h-12 flex-1 justify-center text-lg';
        leftButton.textContent = '←';

        const rightButton = document.createElement('button');
        rightButton.type = 'button';
        rightButton.className = 'tool-chip h-12 flex-1 justify-center text-lg';
        rightButton.textContent = '→';

        pad.append(leftButton, rightButton);
        stage.append(pad);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点「开始」出发，← → 左右移动';
        stage.append(status);

        const overlay = createOverlay(stage);

        let player = { x: 0, y: 0, vx: 0, vy: 0 };
        let platforms = [];
        let cameraY = 0;
        let startCameraY = 0;
        let score = 0;
        let time = 0;
        let running = false;
        let frame = null;
        const keys = { left: false, right: false };

        const roundRect = (x, y, w, h, r) => {
            const radius = Math.min(r, w / 2, h / 2);
            ctx.beginPath();
            ctx.moveTo(x + radius, y);
            ctx.lineTo(x + w - radius, y);
            ctx.quadraticCurveTo(x + w, y, x + w, y + radius);
            ctx.lineTo(x + w, y + h - radius);
            ctx.quadraticCurveTo(x + w, y + h, x + w - radius, y + h);
            ctx.lineTo(x + radius, y + h);
            ctx.quadraticCurveTo(x, y + h, x, y + h - radius);
            ctx.lineTo(x, y + radius);
            ctx.quadraticCurveTo(x, y, x + radius, y);
            ctx.closePath();
        };

        const createPlatform = (x, y, width, type = 'normal') => ({
            x,
            y,
            width,
            height: PLATFORM_HEIGHT,
            type,
            moveDir: type === 'moving' ? (Math.random() > 0.5 ? 1 : -1) : 0,
            moveRange: type === 'moving' ? 40 + Math.random() * 40 : 0,
            startX: x,
        });

        const initPlatforms = () => {
            platforms = [];
            let y = HEIGHT - 80;

            for (let index = 0; index < 10; index++) {
                const width = PLATFORM_MIN_WIDTH + Math.random() * (PLATFORM_MAX_WIDTH - PLATFORM_MIN_WIDTH);
                let x = Math.random() * (WIDTH - width);
                let type = 'normal';

                if (index === 0) {
                    x = (WIDTH - width) / 2;
                } else {
                    const roll = Math.random();

                    if (roll < 0.15) {
                        type = 'break';
                    } else if (roll < 0.35) {
                        type = 'moving';
                    }
                }

                platforms.push(createPlatform(x, y, width, type));
                y -= PLATFORM_GAP_MIN + Math.random() * (PLATFORM_GAP_MAX - PLATFORM_GAP_MIN);
            }
        };

        const addPlatformsAbove = (topY) => {
            let lastY = platforms.length > 0 ? Math.min(...platforms.map((platform) => platform.y)) : topY;

            while (lastY > topY - HEIGHT - 200) {
                lastY -= PLATFORM_GAP_MIN + Math.random() * (PLATFORM_GAP_MAX - PLATFORM_GAP_MIN);
                const width = PLATFORM_MIN_WIDTH + Math.random() * (PLATFORM_MAX_WIDTH - PLATFORM_MIN_WIDTH);
                const x = Math.random() * (WIDTH - width);
                const roll = Math.random();
                let type = 'normal';

                if (roll < 0.12) {
                    type = 'break';
                } else if (roll < 0.32) {
                    type = 'moving';
                }

                platforms.push(createPlatform(x, lastY, width, type));
            }
        };

        const drawPlayer = () => {
            const x = player.x;
            const y = player.y - cameraY;

            if (y < -PLAYER_HEIGHT - 20 || y > HEIGHT + 20) {
                return;
            }

            ctx.save();

            if (keys.left) {
                ctx.translate(x + PLAYER_WIDTH / 2, y + PLAYER_HEIGHT / 2);
                ctx.scale(-1, 1);
                ctx.translate(-(x + PLAYER_WIDTH / 2), -(y + PLAYER_HEIGHT / 2));
            }

            ctx.fillStyle = '#2d3436';
            ctx.beginPath();
            roundRect(x, y, PLAYER_WIDTH, PLAYER_HEIGHT, 8);
            ctx.fill();

            ctx.fillStyle = '#fff';
            ctx.beginPath();
            ctx.arc(x + 12, y + 14, 6, 0, Math.PI * 2);
            ctx.arc(x + PLAYER_WIDTH - 12, y + 14, 6, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#2d3436';
            ctx.beginPath();
            ctx.arc(x + 12, y + 14, 3, 0, Math.PI * 2);
            ctx.arc(x + PLAYER_WIDTH - 12, y + 14, 3, 0, Math.PI * 2);
            ctx.fill();

            ctx.restore();
        };

        const drawPlatform = (platform) => {
            const y = platform.y - cameraY;

            if (y < -PLATFORM_HEIGHT - 20 || y > HEIGHT + 50) {
                return;
            }

            if (platform.type === 'normal') {
                ctx.fillStyle = '#6bcb77';
                ctx.strokeStyle = '#4ade80';
            } else if (platform.type === 'break') {
                ctx.fillStyle = '#c9a959';
                ctx.strokeStyle = '#b8860b';
            } else {
                ctx.fillStyle = '#4d96ff';
                ctx.strokeStyle = '#6eb5ff';
            }

            ctx.lineWidth = 2;
            ctx.beginPath();
            roundRect(platform.x, y, platform.width, platform.height, 6);
            ctx.fill();
            ctx.stroke();
        };

        const finish = () => {
            running = false;
            window.cancelAnimationFrame(frame);
            const best = saveBest('doodle-jump', score);
            bar.set('best', best);
            status.textContent = `掉下去了，本局 ${score} 分`;
            startButton.disabled = false;
            startButton.classList.remove('opacity-50');

            overlay.show({
                heading: '掉下去了',
                message: `本局得分 ${score}，最高分 ${best}。`,
                label: '再来一局',
                onAction: () => start(),
            });
        };

        const loop = () => {
            if (! running) {
                return;
            }

            time += 1;

            if (keys.left) {
                player.vx = -MOVE_SPEED;
            } else if (keys.right) {
                player.vx = MOVE_SPEED;
            } else {
                player.vx *= 0.85;
            }

            player.x = Math.max(0, Math.min(WIDTH - PLAYER_WIDTH, player.x + player.vx));
            player.vy += GRAVITY;
            player.y += player.vy;

            for (let index = platforms.length - 1; index >= 0; index--) {
                const platform = platforms[index];

                if (platform.type === 'moving') {
                    platform.x = platform.startX + Math.sin((time + platform.startX) * 0.03) * platform.moveRange * platform.moveDir;
                    platform.x = Math.max(0, Math.min(WIDTH - platform.width, platform.x));
                }

                if (platform.y - cameraY > HEIGHT + 100) {
                    platforms.splice(index, 1);

                    continue;
                }

                const playerBottom = player.y + PLAYER_HEIGHT;
                const overlapX = player.x + PLAYER_WIDTH > platform.x && player.x < platform.x + platform.width;

                if (
                    overlapX
                    && playerBottom >= platform.y - 2
                    && playerBottom <= platform.y + 12
                    && player.vy >= 0
                ) {
                    player.vy = JUMP_FORCE;
                    player.y = platform.y - PLAYER_HEIGHT - 1;

                    if (platform.type === 'break') {
                        platforms.splice(index, 1);
                    }
                }
            }

            const targetCameraY = player.y - HEIGHT * CAMERA_LEAD;

            if (targetCameraY < cameraY) {
                cameraY = targetCameraY;
                const nextScore = Math.max(0, Math.floor((startCameraY - cameraY) / 8));

                if (nextScore > score) {
                    score = nextScore;
                    bar.set('score', score);
                    bar.set('best', saveBest('doodle-jump', score));
                }

                addPlatformsAbove(cameraY);
            }

            if (player.y - cameraY > HEIGHT + 50) {
                finish();

                return;
            }

            ctx.clearRect(0, 0, WIDTH, HEIGHT);
            platforms.forEach(drawPlatform);
            drawPlayer();
            frame = window.requestAnimationFrame(loop);
        };

        const start = () => {
            overlay.hide();
            window.cancelAnimationFrame(frame);

            cameraY = 0;
            score = 0;
            time = 0;
            keys.left = false;
            keys.right = false;
            initPlatforms();

            const first = platforms[0];
            player = {
                x: (WIDTH - PLAYER_WIDTH) / 2,
                y: first.y - PLAYER_HEIGHT - 2,
                vx: 0,
                vy: 0,
            };
            startCameraY = player.y - HEIGHT * CAMERA_LEAD;

            running = true;
            startButton.disabled = true;
            startButton.classList.add('opacity-50');
            bar.set('score', 0);
            bar.set('best', readBest('doodle-jump'));
            status.textContent = '← → 左右移动，别掉下去';
            frame = window.requestAnimationFrame(loop);
        };

        const onKeydown = (event) => {
            if (['ArrowLeft', 'a', 'A'].includes(event.key)) {
                event.preventDefault();
                keys.left = true;
            }

            if (['ArrowRight', 'd', 'D'].includes(event.key)) {
                event.preventDefault();
                keys.right = true;
            }
        };

        const onKeyup = (event) => {
            if (['ArrowLeft', 'a', 'A'].includes(event.key)) {
                keys.left = false;
            }

            if (['ArrowRight', 'd', 'D'].includes(event.key)) {
                keys.right = false;
            }
        };

        const bindHold = (button, key) => {
            button.addEventListener('pointerdown', (event) => {
                event.preventDefault();
                keys[key] = true;
            });

            ['pointerup', 'pointerleave', 'pointercancel'].forEach((type) => button.addEventListener(type, () => {
                keys[key] = false;
            }));
        };

        bindHold(leftButton, 'left');
        bindHold(rightButton, 'right');
        window.addEventListener('keydown', onKeydown);
        window.addEventListener('keyup', onKeyup);

        return () => {
            running = false;
            window.cancelAnimationFrame(frame);
            window.removeEventListener('keydown', onKeydown);
            window.removeEventListener('keyup', onKeyup);
        };
    },
};
