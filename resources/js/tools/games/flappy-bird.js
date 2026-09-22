/**
 * 像素鸟 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的全部手感参数：40 FPS、跳跃速度 -10、最大下落 +10、加速度 1、水管速度 -2、
 * 鸟的倾角（上升 -15°，下落每帧 +4 直到 70°）、以及原文每一对水管的横坐标与缺口宽度；
 * 计分也照搬原文（越过一根管子计 0.5 分，即一对水管 1 分）。
 * 相对原实现：原文的鸟 / 水管 / 地面都是 s2js.com 的外链图片（离线不可用），
 * 这里改成 canvas 直接绘制，并补上最佳成绩与暂停。
 */

import { createBar, createCanvas, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const WIDTH = 800;
const HEIGHT = 500;
const FPS = 40;
const JUMP = -10;
const MAX_FALL = 10;
const ACCELERATION = 1;
const PIPE_SPEED = -2;
const PIPE_W = 70;
const BIRD_W = 34;
const BIRD_H = 26;

/** 原文的水管布局：x 坐标、缺口上沿、缺口高度 */
const PIPE_LAYOUT = [
    [500, 100, 140], [800, 50, 140], [1000, 250, 140], [1200, 150, 120],
    [1600, 100, 120], [1800, 150, 120], [2000, 200, 120], [2200, 250, 120],
    [2400, 30, 100], [2700, 300, 100], [3000, 100, 80], [3300, 250, 80],
    [3600, 50, 60],
];

const GROUND_H = 60;

const STYLES = `
.g-flappy-bird-canvas {
    display: block;
    border-radius: 1rem;
    background: linear-gradient(#38bdf8, #bae6fd);
}
`;

export default {
    id: 'flappy-bird',
    name: '像素鸟',
    desc: '点击 / 空格让小鸟上升，穿过水管缝隙别撞上去。',
    tags: ['街机', '键盘 / 触控'],
    how: [
        '点画布、按空格或点「起跳」按钮让小鸟向上飞，松手后会持续下落',
        '穿过一对水管得 1 分（原文按每根管子 0.5 分累计），撞到水管或落地即结束',
        '结束 1 秒后可以再点一下立刻重开，也可以按「重新开始」按钮',
    ],

    mount(root) {
        useGameStyles('flappy-bird', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['best', '最高分', readBest('flappy-bird')],
        ]);
        const pauseButton = bar.button('暂停', () => togglePause());
        bar.button('重新开始', () => resetGame(), { primary: true });
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, { width: WIDTH, height: HEIGHT, className: 'g-flappy-bird-canvas' });

        const jumpButton = document.createElement('button');
        jumpButton.type = 'button';
        jumpButton.className = 'tool-btn w-full max-w-xs justify-center';
        jumpButton.textContent = '起跳';
        stage.append(jumpButton);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点画布、按空格或点「起跳」开始';
        stage.append(status);

        const overlay = createOverlay(stage);

        const bird = { x: WIDTH / 3, y: HEIGHT / 2, velocityY: 0, angle: 0 };
        let pipes = [];
        let mode = 'prestart';
        let paused = false;
        let overAt = 0;
        let groundOffset = 0;
        let timer = null;

        const buildPipes = () => {
            pipes = [];

            PIPE_LAYOUT.forEach(([x, gapTop, gapHeight]) => {
                pipes.push({ x, y: gapTop - 400, w: PIPE_W, h: 400, passed: false, pair: false });
                pipes.push({ x, y: gapTop + gapHeight, w: PIPE_W, h: 400, passed: false, pair: true });
            });
        };

        const drawBird = () => {
            ctx.save();
            ctx.translate(bird.x + BIRD_W / 2, bird.y + BIRD_H / 2);
            ctx.rotate((bird.angle * Math.PI) / 180);

            ctx.fillStyle = '#facc15';
            ctx.beginPath();
            ctx.ellipse(0, 0, BIRD_W / 2, BIRD_H / 2, 0, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#fff';
            ctx.beginPath();
            ctx.arc(6, -5, 4.5, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#1e293b';
            ctx.beginPath();
            ctx.arc(7, -5, 2, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#f97316';
            ctx.beginPath();
            ctx.moveTo(BIRD_W / 2 - 2, 0);
            ctx.lineTo(BIRD_W / 2 + 9, 4);
            ctx.lineTo(BIRD_W / 2 - 2, 7);
            ctx.closePath();
            ctx.fill();

            ctx.restore();
        };

        const drawPipes = () => {
            pipes.forEach((pipe) => {
                const gradient = ctx.createLinearGradient(pipe.x, 0, pipe.x + pipe.w, 0);
                gradient.addColorStop(0, '#16a34a');
                gradient.addColorStop(0.5, '#4ade80');
                gradient.addColorStop(1, '#15803d');
                ctx.fillStyle = gradient;
                ctx.fillRect(pipe.x, pipe.y, pipe.w, pipe.h);
            });
        };

        const drawGround = () => {
            ctx.fillStyle = '#65a30d';
            ctx.fillRect(0, HEIGHT - GROUND_H, WIDTH, GROUND_H);
            ctx.fillStyle = '#a3e635';

            for (let x = groundOffset % 40 - 40; x < WIDTH; x += 40) {
                ctx.fillRect(x, HEIGHT - GROUND_H, 20, 8);
            }
        };

        /** 计分与原实现一致：越过一根管子 0.5 分，即穿过一对得 1 分 */
        const currentScore = () => Math.round(pipes.filter((pipe) => pipe.pair && pipe.x < bird.x).length);

        const paintScore = () => {
            bar.set('score', currentScore());
            bar.set('best', Math.max(readBest('flappy-bird'), currentScore()));
        };

        const touching = (pipe) => (
            bird.x < pipe.x + pipe.w
            && bird.x + BIRD_W > pipe.x
            && bird.y < pipe.y + pipe.h
            && bird.y + BIRD_H > pipe.y
        );

        const finish = () => {
            mode = 'over';
            overAt = Date.now();
            const best = saveBest('flappy-bird', currentScore());
            bar.set('best', best);
            status.textContent = `撞到啦，本局 ${currentScore()} 分，最高 ${best} 分`;

            overlay.show({
                heading: '游戏结束',
                message: `穿过 ${currentScore()} 对水管，最高分 ${best} 分。`,
                label: '再飞一次',
                onAction: () => resetGame(),
            });
        };

        const frame = () => {
            ctx.clearRect(0, 0, WIDTH, HEIGHT);

            if (! paused && mode === 'running') {
                groundOffset += PIPE_SPEED;

                if (groundOffset < -40) {
                    groundOffset = 0;
                }

                pipes.forEach((pipe) => {
                    pipe.x += PIPE_SPEED;
                });

                bird.velocityY = Math.min(bird.velocityY + ACCELERATION, MAX_FALL);
                bird.y += bird.velocityY;

                if (bird.velocityY < 0) {
                    bird.angle = -15;
                } else if (bird.angle < 70) {
                    bird.angle += 4;
                }

                if (bird.y > HEIGHT - GROUND_H - BIRD_H || bird.y < -BIRD_H) {
                    bird.velocityY = 0;
                    finish();
                }

                if (pipes.some(touching)) {
                    finish();
                }

                paintScore();
            } else if (mode === 'over') {
                bird.velocityY = Math.min(bird.velocityY + ACCELERATION, MAX_FALL);
                bird.y = Math.min(bird.y + bird.velocityY, HEIGHT - GROUND_H - BIRD_H);
            }

            drawPipes();
            drawGround();
            drawBird();

            if (mode === 'prestart') {
                ctx.font = '700 26px system-ui, sans-serif';
                ctx.fillStyle = '#0f172a';
                ctx.textAlign = 'center';
                ctx.fillText('点一下 / 按空格开始', WIDTH / 2, HEIGHT / 4);
                ctx.textAlign = 'left';
            }

            if (paused) {
                ctx.font = '700 22px system-ui, sans-serif';
                ctx.fillStyle = 'rgb(15 23 42 / 0.6)';
                ctx.textAlign = 'center';
                ctx.fillText('已暂停', WIDTH / 2, HEIGHT / 2);
                ctx.textAlign = 'left';
            }
        };

        const flap = () => {
            if (mode === 'prestart') {
                mode = 'running';
                status.textContent = '保持节奏，别撞到水管';
                bird.velocityY = JUMP;

                return;
            }

            if (mode === 'running') {
                bird.velocityY = JUMP;
            }
        };

        const resetGame = () => {
            mode = 'prestart';
            paused = false;
            pauseButton.textContent = '暂停';
            bird.y = HEIGHT / 2;
            bird.velocityY = 0;
            bird.angle = 0;
            groundOffset = 0;
            buildPipes();
            bar.set('score', 0);
            bar.set('best', readBest('flappy-bird'));
            status.textContent = '点画布、按空格或点「起跳」开始';
            overlay.hide();
        };

        const onKeydown = (event) => {
            if (event.code === 'Space' || event.key === ' ') {
                event.preventDefault();

                if (mode === 'over' && Date.now() - overAt > 1000) {
                    resetGame();
                    mode = 'running';

                    return;
                }

                flap();
            }
        };

        const onCanvasPress = () => {
            if (mode === 'over') {
                if (Date.now() - overAt > 1000) {
                    resetGame();
                    mode = 'running';
                }

                return;
            }

            flap();
        };

        canvas.addEventListener('pointerdown', onCanvasPress);
        jumpButton.addEventListener('click', onCanvasPress);
        window.addEventListener('keydown', onKeydown);

        const togglePause = () => {
            if (mode !== 'running') {
                return;
            }

            paused = ! paused;
            pauseButton.textContent = paused ? '继续' : '暂停';
        };

        resetGame();
        timer = window.setInterval(frame, 1000 / FPS);

        return () => {
            window.clearInterval(timer);
            window.removeEventListener('keydown', onKeydown);
        };
    },
};
