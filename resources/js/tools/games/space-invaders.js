/**
 * 太空侵略者 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 原实现本身就是纯 canvas，这里几乎原样保留：三档难度（外星人行列数 / 移动速度 / 生命 / 开火概率）、
 * 外星人整体左右移动并逐波下压、地堡 3 点耐久、玩家子弹 12 帧冷却、消灭一个得 10 分、
 * 清空一波后波数 +1 且速度提升 15%。
 * 相对原实现：接入本站的 canvas 助手与状态条 / 遮罩，补上触屏按钮与暂停。
 */

import { createBar, createCanvas, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const WIDTH = 440;
const HEIGHT = 560;

const LEVELS = {
    easy: { label: '简单', rows: 3, cols: 8, speed: 0.6, lives: 3, fireChance: 0.004 },
    medium: { label: '中等', rows: 4, cols: 10, speed: 0.9, lives: 3, fireChance: 0.008 },
    hard: { label: '困难', rows: 5, cols: 11, speed: 1.3, lives: 2, fireChance: 0.012 },
};

const STYLES = `
.g-space-invaders-canvas {
    display: block;
    border-radius: 1rem;
    background: #0f172a;
}
`;

export default {
    id: 'space-invaders',
    name: '太空侵略者',
    desc: '左右移动飞船射击外星人，清空一波后难度提升。',
    tags: ['街机', '键盘 / 触控'],
    how: [
        '← → 或 A D 移动飞船，空格（或点「开火」）发射子弹',
        '每消灭一个外星人得 10 分，绿色地堡可以挡子弹但只有 3 点耐久',
        '清空一波外星人后进入下一波，整体速度和开火频率都会提高；被击中会掉一条命',
    ],

    mount(root) {
        useGameStyles('space-invaders', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['lives', '生命', LEVELS.easy.lives],
            ['wave', '波数', 1],
            ['best', '最高分', readBest('space-invaders')],
        ]);

        const levelSelect = document.createElement('select');
        levelSelect.className = 'rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600';
        Object.entries(LEVELS).forEach(([key, config]) => {
            const option = document.createElement('option');
            option.value = key;
            option.textContent = `${config.label}（${config.rows}×${config.cols}）`;
            levelSelect.append(option);
        });
        levelSelect.value = 'medium';
        bar.actions.append(levelSelect);

        const pauseButton = bar.button('暂停', () => togglePause());
        bar.button('重新开始', () => start(true), { primary: true });
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, { width: WIDTH, height: HEIGHT, className: 'g-space-invaders-canvas max-w-[22rem]' });

        const touchPad = document.createElement('div');
        touchPad.className = 'flex w-full max-w-sm items-center gap-2';

        const leftButton = document.createElement('button');
        leftButton.type = 'button';
        leftButton.className = 'tool-chip h-11 flex-1 justify-center';
        leftButton.textContent = '←';

        const fireButton = document.createElement('button');
        fireButton.type = 'button';
        fireButton.className = 'tool-btn h-11 flex-1 justify-center';
        fireButton.textContent = '开火';

        const rightButton = document.createElement('button');
        rightButton.type = 'button';
        rightButton.className = 'tool-chip h-11 flex-1 justify-center';
        rightButton.textContent = '→';

        touchPad.append(leftButton, fireButton, rightButton);
        stage.append(touchPad);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '← → 移动，空格开火';
        stage.append(status);

        const overlay = createOverlay(stage);

        const state = {
            level: 'medium',
            score: 0,
            lives: 3,
            wave: 1,
            running: false,
            paused: false,
            ship: { x: WIDTH / 2 - 20, y: 520, w: 40, h: 16 },
            bullets: [],
            enemyBullets: [],
            aliens: [],
            bunkers: [],
            dir: 1,
            stepTimer: 0,
            keys: { left: false, right: false },
            shootCooldown: 0,
        };

        let frame = null;

        const cfg = () => LEVELS[state.level];

        const createAliens = () => {
            const { rows, cols } = cfg();
            const aliens = [];
            const gapX = Math.min(42, (WIDTH - 40) / cols);
            const startX = (WIDTH - cols * gapX) / 2 + 10;

            for (let row = 0; row < rows; row++) {
                for (let column = 0; column < cols; column++) {
                    aliens.push({
                        x: startX + column * gapX,
                        y: 40 + row * 36 + (state.wave - 1) * 8,
                        w: 28,
                        h: 20,
                        alive: true,
                    });
                }
            }

            return aliens;
        };

        const createBunkers = () => {
            const bunkers = [];

            [70, 200, 330].forEach((baseX) => {
                for (let row = 0; row < 3; row++) {
                    for (let column = 0; column < 5; column++) {
                        if (row === 2 && column > 0 && column < 4) {
                            continue;
                        }

                        bunkers.push({ x: baseX + column * 12, y: 440 + row * 10, w: 11, h: 9, hp: 3 });
                    }
                }
            });

            return bunkers;
        };

        const paintBar = () => {
            bar.set('score', state.score);
            bar.set('lives', Math.max(0, state.lives));
            bar.set('wave', state.wave);
            bar.set('best', Math.max(readBest('space-invaders'), state.score));
        };

        const aliveAliens = () => state.aliens.filter((alien) => alien.alive);

        const fire = () => {
            if (state.shootCooldown > 0 || ! state.running || state.paused) {
                return;
            }

            state.bullets.push({
                x: state.ship.x + state.ship.w / 2 - 2,
                y: state.ship.y,
                w: 4,
                h: 10,
                vy: -8,
            });
            state.shootCooldown = 12;
        };

        const hit = (a, b) => a.x < b.x + b.w && a.x + a.w > b.x && a.y < b.y + b.h && a.y + a.h > b.y;

        const finish = (won) => {
            state.running = false;

            if (won) {
                state.wave += 1;
            }

            const best = saveBest('space-invaders', state.score);
            paintBar();

            overlay.show({
                heading: won ? `第 ${state.wave - 1} 波清空 🎉` : '游戏结束',
                message: won
                    ? `当前 ${state.score} 分，下一波速度会更快。`
                    : `得分 ${state.score}，到达第 ${state.wave} 波，最高分 ${best}。`,
                label: won ? '下一波' : '重新开始',
                onAction: () => start(! won),
            });
        };

        const resetRound = (full) => {
            if (full) {
                state.score = 0;
                state.lives = cfg().lives;
                state.wave = 1;
            }

            state.ship.x = WIDTH / 2 - 20;
            state.bullets = [];
            state.enemyBullets = [];
            state.aliens = createAliens();
            state.bunkers = createBunkers();
            state.dir = 1;
            state.stepTimer = 0;
            state.shootCooldown = 0;
            state.running = true;
            state.paused = false;
            pauseButton.textContent = '暂停';
            overlay.hide();
            paintBar();
        };

        const update = () => {
            if (! state.running || state.paused) {
                return;
            }

            const config = cfg();
            const speed = config.speed * (1 + (state.wave - 1) * 0.15);

            if (state.keys.left) {
                state.ship.x -= 5;
            }

            if (state.keys.right) {
                state.ship.x += 5;
            }

            state.ship.x = Math.max(8, Math.min(WIDTH - state.ship.w - 8, state.ship.x));

            if (state.shootCooldown > 0) {
                state.shootCooldown -= 1;
            }

            state.stepTimer += 1;

            if (state.stepTimer > Math.max(18, 40 - speed * 10)) {
                state.stepTimer = 0;
                let hitEdge = false;
                const living = aliveAliens();

                living.forEach((alien) => {
                    alien.x += state.dir * 12 * Math.min(speed, 2);

                    if (alien.x < 8 || alien.x + alien.w > WIDTH - 8) {
                        hitEdge = true;
                    }
                });

                if (hitEdge) {
                    state.dir *= -1;
                    living.forEach((alien) => {
                        alien.y += 16;
                    });
                }
            }

            aliveAliens().forEach((alien) => {
                if (Math.random() < config.fireChance * (1 + state.wave * 0.1)) {
                    state.enemyBullets.push({
                        x: alien.x + alien.w / 2 - 2,
                        y: alien.y + alien.h,
                        w: 4,
                        h: 10,
                        vy: 4 + speed,
                    });
                }

                if (alien.y + alien.h >= state.ship.y) {
                    finish(false);
                }
            });

            state.bullets.forEach((bullet) => {
                bullet.y += bullet.vy;
            });
            state.enemyBullets.forEach((bullet) => {
                bullet.y += bullet.vy;
            });

            state.bullets = state.bullets.filter((bullet) => {
                if (bullet.y + bullet.h < 0) {
                    return false;
                }

                for (const alien of state.aliens) {
                    if (alien.alive && hit(bullet, alien)) {
                        alien.alive = false;
                        state.score += 10;
                        paintBar();

                        return false;
                    }
                }

                for (const bunker of state.bunkers) {
                    if (bunker.hp > 0 && hit(bullet, bunker)) {
                        bunker.hp -= 1;

                        return false;
                    }
                }

                return true;
            });

            state.enemyBullets = state.enemyBullets.filter((bullet) => {
                if (bullet.y > HEIGHT) {
                    return false;
                }

                if (hit(bullet, state.ship)) {
                    state.lives -= 1;
                    paintBar();

                    if (state.lives <= 0) {
                        finish(false);
                    }

                    return false;
                }

                for (const bunker of state.bunkers) {
                    if (bunker.hp > 0 && hit(bullet, bunker)) {
                        bunker.hp -= 1;

                        return false;
                    }
                }

                return true;
            });

            if (state.running && aliveAliens().length === 0) {
                finish(true);
            }
        };

        const draw = () => {
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(0, 0, WIDTH, HEIGHT);

            ctx.fillStyle = 'rgb(255 255 255 / 0.35)';

            for (let index = 0; index < 40; index++) {
                ctx.fillRect((index * 97) % WIDTH, (index * 53) % HEIGHT, 2, 2);
            }

            state.bunkers.forEach((bunker) => {
                if (bunker.hp <= 0) {
                    return;
                }

                ctx.fillStyle = bunker.hp === 3 ? '#22c55e' : bunker.hp === 2 ? '#84cc16' : '#a3e635';
                ctx.fillRect(bunker.x, bunker.y, bunker.w, bunker.h);
            });

            state.aliens.forEach((alien) => {
                if (! alien.alive) {
                    return;
                }

                ctx.fillStyle = '#a855f7';
                ctx.fillRect(alien.x, alien.y, alien.w, alien.h);
                ctx.fillStyle = '#e9d5ff';
                ctx.fillRect(alien.x + 6, alien.y + 6, 6, 6);
                ctx.fillRect(alien.x + 16, alien.y + 6, 6, 6);
            });

            ctx.fillStyle = '#22c55e';
            ctx.fillRect(state.ship.x, state.ship.y, state.ship.w, state.ship.h);
            ctx.fillRect(state.ship.x + 14, state.ship.y - 8, 12, 8);

            ctx.fillStyle = '#f8fafc';
            state.bullets.forEach((bullet) => ctx.fillRect(bullet.x, bullet.y, bullet.w, bullet.h));

            ctx.fillStyle = '#ef4444';
            state.enemyBullets.forEach((bullet) => ctx.fillRect(bullet.x, bullet.y, bullet.w, bullet.h));

            if (state.paused) {
                ctx.font = '700 22px system-ui, sans-serif';
                ctx.fillStyle = 'rgb(226 232 240 / 0.7)';
                ctx.textAlign = 'center';
                ctx.fillText('已暂停', WIDTH / 2, HEIGHT / 2);
                ctx.textAlign = 'left';
            }
        };

        const loop = () => {
            update();
            draw();
            frame = window.requestAnimationFrame(loop);
        };

        const start = (full) => {
            state.level = LEVELS[levelSelect.value] ? levelSelect.value : 'medium';
            resetRound(full ?? true);
            status.textContent = '← → 移动，空格开火';
        };

        const togglePause = () => {
            if (! state.running) {
                return;
            }

            state.paused = ! state.paused;
            pauseButton.textContent = state.paused ? '继续' : '暂停';
        };

        const onKeydown = (event) => {
            if (['ArrowLeft', 'a', 'A'].includes(event.key)) {
                event.preventDefault();
                state.keys.left = true;
            }

            if (['ArrowRight', 'd', 'D'].includes(event.key)) {
                event.preventDefault();
                state.keys.right = true;
            }

            if (event.key === ' ' || event.code === 'Space') {
                event.preventDefault();
                fire();
            }
        };

        const onKeyup = (event) => {
            if (['ArrowLeft', 'a', 'A'].includes(event.key)) {
                state.keys.left = false;
            }

            if (['ArrowRight', 'd', 'D'].includes(event.key)) {
                state.keys.right = false;
            }
        };

        const bindHold = (button, key) => {
            ['pointerdown', 'touchstart'].forEach((type) => button.addEventListener(type, (event) => {
                event.preventDefault();
                state.keys[key] = true;
            }, { passive: false }));

            ['pointerup', 'pointerleave', 'touchend', 'touchcancel'].forEach((type) => button.addEventListener(type, () => {
                state.keys[key] = false;
            }));
        };

        bindHold(leftButton, 'left');
        bindHold(rightButton, 'right');
        fireButton.addEventListener('click', fire);
        levelSelect.addEventListener('change', () => start(true));
        window.addEventListener('keydown', onKeydown);
        window.addEventListener('keyup', onKeyup);

        start(true);
        loop();

        return () => {
            state.running = false;
            window.cancelAnimationFrame(frame);
            window.removeEventListener('keydown', onKeydown);
            window.removeEventListener('keyup', onKeyup);
        };
    },
};
