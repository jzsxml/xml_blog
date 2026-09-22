/**
 * 小行星 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 原实现本身就是纯 canvas 的矢量飞船游戏，这里保留其全部数值与规则：
 * 三档难度（生命 / 初始陨石 / 通关波数 / 速度倍率 / 开火冷却 / UFO 出现波数 与 开火间隔 / 超空间次数）、
 * 陨石半径 40/24/12 与得分 20/50/100、大小陨石裂成两个更小的、子弹寿命 1.15 秒、速度 420、
 * 飞船旋转 3.6 rad/s、推力 260、最大速度 320、阻力 0.985、出生无敌 2 秒、
 * 陨石与飞船都穿屏环绕、UFO 每帧 0.8% 概率出现并瞄准船开火、击落 UFO 得 200 分。
 * 相对原实现：接入本站画布助手与状态条，补上触屏按钮与暂停。
 */

import { createBar, createCanvas, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const WIDTH = 700;
const HEIGHT = 520;

const LEVELS = {
    easy: { label: '简单', lives: 5, startRocks: 3, wavesToWin: 3, speed: 0.8, fireCd: 220, ufoFromWave: 0, hyperspace: 3, ufoFireMs: 1400 },
    medium: { label: '中等', lives: 3, startRocks: 4, wavesToWin: 5, speed: 1.0, fireCd: 180, ufoFromWave: 3, hyperspace: 1, ufoFireMs: 1100 },
    hard: { label: '困难', lives: 2, startRocks: 5, wavesToWin: 7, speed: 1.35, fireCd: 140, ufoFromWave: 2, hyperspace: 0, ufoFireMs: 700 },
};

const ROCK_RADII = { large: 40, medium: 24, small: 12 };
const ROCK_SCORES = { large: 20, medium: 50, small: 100 };
const BULLET_LIFE = 1.15;
const BULLET_SPEED = 420;
const SHIP_RADIUS = 12;
const INVULN_MS = 2000;
const ROT_SPEED = 3.6;
const THRUST = 260;
const DRAG = 0.985;
const MAX_SPEED = 320;

const STYLES = `
.g-asteroids-canvas {
    display: block;
    border-radius: 1rem;
    background: #0b1224;
}
`;

export default {
    id: 'asteroids',
    name: '小行星',
    desc: '驾驶飞船击碎陨石，躲开飞碟，通关指定波数。',
    tags: ['街机', '键盘 / 触控'],
    how: [
        '← → 旋转飞船，↑ 或 W 推进（有惯性，松手会慢慢滑行），空格开火',
        '陨石被击中会裂成两块更小的，大 / 中 / 小分别得 20 / 50 / 100 分；飞碟得 200 分',
        '飞船撞击陨石、飞碟或被飞碟子弹击中都会掉一条命（出生有 2 秒无敌）；H 键可用「超空间」随机传送',
    ],

    mount(root) {
        useGameStyles('asteroids', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['lives', '生命', LEVELS.easy.lives],
            ['wave', '波数', 1],
            ['hyper', '超空间', LEVELS.easy.hyperspace],
            ['best', '最高分', readBest('asteroids')],
        ]);

        const levelSelect = document.createElement('select');
        levelSelect.className = 'rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600';
        Object.entries(LEVELS).forEach(([key, config]) => {
            const option = document.createElement('option');
            option.value = key;
            option.textContent = `${config.label}（${config.wavesToWin} 波）`;
            levelSelect.append(option);
        });
        levelSelect.value = 'medium';
        bar.actions.append(levelSelect);

        const pauseButton = bar.button('暂停', () => togglePause());
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, { width: WIDTH, height: HEIGHT, className: 'g-asteroids-canvas' });

        const pad = document.createElement('div');
        pad.className = 'grid w-full max-w-md grid-cols-4 gap-2';

        const makePad = (label, key, area) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'tool-chip h-11 justify-center';
            button.style.gridArea = area;
            button.textContent = label;
            pad.append(button);

            return button;
        };

        const leftPad = makePad('↺', 'left');
        const thrustPad = makePad('↑', 'thrust');
        const firePad = makePad('开火', 'fire');
        const rightPad = makePad('↻', 'right');
        stage.append(pad);

        const hyperButton = document.createElement('button');
        hyperButton.type = 'button';
        hyperButton.className = 'tool-chip';
        hyperButton.textContent = '超空间传送';
        stage.append(hyperButton);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '← → 旋转，↑ 推进，空格开火';
        stage.append(status);

        const overlay = createOverlay(stage);

        const state = {
            level: 'medium',
            score: 0,
            lives: 3,
            wave: 1,
            hyperspaceLeft: 1,
            running: false,
            paused: false,
            ship: null,
            rocks: [],
            bullets: [],
            ufo: null,
            ufoBullets: [],
            fireCooldown: 0,
            keys: { left: false, right: false, thrust: false, fire: false },
        };

        let frame = null;
        let lastTime = 0;

        const cfg = () => LEVELS[state.level];

        const wrap = (value, max) => {
            if (value < 0) {
                return value + max;
            }

            return value >= max ? value - max : value;
        };

        const distance = (ax, ay, bx, by) => Math.hypot(ax - bx, ay - by);

        const circleHit = (ax, ay, ar, bx, by, br) => distance(ax, ay, bx, by) < ar + br;

        const makeShip = () => ({
            x: WIDTH / 2,
            y: HEIGHT / 2,
            vx: 0,
            vy: 0,
            angle: -Math.PI / 2,
            invulnUntil: performance.now() + INVULN_MS,
            alive: true,
        });

        const rockVerts = (radius) => {
            const verts = [];
            const count = 8 + Math.floor(Math.random() * 4);

            for (let index = 0; index < count; index++) {
                const angle = (index / count) * Math.PI * 2;
                const jagged = radius * (0.75 + Math.random() * 0.35);
                verts.push({ x: Math.cos(angle) * jagged, y: Math.sin(angle) * jagged });
            }

            return verts;
        };

        const makeRock = (size, x, y, speedMultiplier) => {
            const radius = ROCK_RADII[size];
            const angle = Math.random() * Math.PI * 2;
            const speed = (20 + Math.random() * 50) * speedMultiplier;

            return {
                size,
                x,
                y,
                vx: Math.cos(angle) * speed,
                vy: Math.sin(angle) * speed,
                radius,
                rot: Math.random() * Math.PI * 2,
                rotSpeed: (Math.random() - 0.5) * 1.5,
                verts: rockVerts(radius),
            };
        };

        const spawnRocks = (count) => {
            const rocks = [];
            const speedMultiplier = cfg().speed * (1 + (state.wave - 1) * 0.08);
            const ship = state.ship;
            let attempts = 0;

            while (rocks.length < count && attempts < count * 40) {
                attempts += 1;
                const x = Math.random() * WIDTH;
                const y = Math.random() * HEIGHT;

                if (ship && distance(x, y, ship.x, ship.y) < 120) {
                    continue;
                }

                rocks.push(makeRock('large', x, y, speedMultiplier));
            }

            while (rocks.length < count) {
                const edge = Math.floor(Math.random() * 4);
                let x = 20;
                let y = 20;

                if (edge === 0) {
                    x = Math.random() * WIDTH;
                    y = 20;
                } else if (edge === 1) {
                    x = WIDTH - 20;
                    y = Math.random() * HEIGHT;
                } else if (edge === 2) {
                    x = Math.random() * WIDTH;
                    y = HEIGHT - 20;
                } else {
                    x = 20;
                    y = Math.random() * HEIGHT;
                }

                rocks.push(makeRock('large', x, y, speedMultiplier));
            }

            return rocks;
        };

        const splitRock = (rock) => {
            const next = rock.size === 'large' ? 'medium' : rock.size === 'medium' ? 'small' : null;

            if (! next) {
                return [];
            }

            const speedMultiplier = cfg().speed * (1 + (state.wave - 1) * 0.08) * 1.15;

            return [
                makeRock(next, rock.x, rock.y, speedMultiplier),
                makeRock(next, rock.x, rock.y, speedMultiplier),
            ];
        };

        const paintBar = () => {
            bar.set('score', state.score);
            bar.set('lives', Math.max(0, state.lives));
            bar.set('wave', state.wave);
            bar.set('hyper', state.hyperspaceLeft);
            bar.set('best', Math.max(readBest('asteroids'), state.score));
            hyperButton.classList.toggle('hidden', cfg().hyperspace <= 0);
            hyperButton.disabled = state.hyperspaceLeft <= 0;
            hyperButton.classList.toggle('opacity-50', hyperButton.disabled);
        };

        const fireBullet = () => {
            if (! state.running || ! state.ship?.alive || state.fireCooldown > 0) {
                return;
            }

            const ship = state.ship;
            state.bullets.push({
                x: ship.x + Math.cos(ship.angle) * 16,
                y: ship.y + Math.sin(ship.angle) * 16,
                vx: Math.cos(ship.angle) * BULLET_SPEED + ship.vx * 0.2,
                vy: Math.sin(ship.angle) * BULLET_SPEED + ship.vy * 0.2,
                life: BULLET_LIFE,
            });
            state.fireCooldown = cfg().fireCd / 1000;
        };

        const tryHyperspace = () => {
            if (! state.running || ! state.ship?.alive || state.hyperspaceLeft <= 0) {
                return;
            }

            const ship = state.ship;

            for (let attempt = 0; attempt < 12; attempt++) {
                const x = 30 + Math.random() * (WIDTH - 60);
                const y = 30 + Math.random() * (HEIGHT - 60);
                const blocked = state.rocks.some((rock) => circleHit(x, y, SHIP_RADIUS + 8, rock.x, rock.y, rock.radius));

                if (blocked) {
                    continue;
                }

                ship.x = x;
                ship.y = y;
                ship.vx = 0;
                ship.vy = 0;
                ship.invulnUntil = performance.now() + INVULN_MS * 0.5;

                break;
            }

            state.hyperspaceLeft -= 1;
            paintBar();
        };

        const spawnUfoIfNeeded = () => {
            const config = cfg();

            if (! config.ufoFromWave || state.wave < config.ufoFromWave || state.ufo) {
                return;
            }

            if (Math.random() > 0.008) {
                return;
            }

            const fromLeft = Math.random() < 0.5;
            state.ufo = {
                x: fromLeft ? -20 : WIDTH + 20,
                y: 60 + Math.random() * (HEIGHT * 0.5),
                vx: (fromLeft ? 1 : -1) * (70 + Math.random() * 40) * config.speed,
                vy: (Math.random() - 0.5) * 30,
                r: 14,
                fireTimer: 0.6,
            };
        };

        const killShip = () => {
            if (performance.now() < state.ship.invulnUntil) {
                return;
            }

            state.lives -= 1;
            paintBar();
            state.bullets = [];
            state.ufoBullets = [];

            if (state.lives <= 0) {
                finish(false);

                return;
            }

            state.ship = makeShip();
            status.textContent = `被击毁，还剩 ${state.lives} 条命`;
        };

        const update = (delta) => {
            if (! state.running || state.paused) {
                return;
            }

            const ship = state.ship;
            const speedScale = cfg().speed;

            if (state.fireCooldown > 0) {
                state.fireCooldown -= delta;
            }

            if (state.keys.fire) {
                fireBullet();
            }

            if (ship?.alive) {
                if (state.keys.left) {
                    ship.angle -= ROT_SPEED * delta;
                }

                if (state.keys.right) {
                    ship.angle += ROT_SPEED * delta;
                }

                if (state.keys.thrust) {
                    ship.vx += Math.cos(ship.angle) * THRUST * speedScale * delta;
                    ship.vy += Math.sin(ship.angle) * THRUST * speedScale * delta;
                }

                const speed = Math.hypot(ship.vx, ship.vy);
                const maxSpeed = MAX_SPEED * speedScale;

                if (speed > maxSpeed) {
                    ship.vx = (ship.vx / speed) * maxSpeed;
                    ship.vy = (ship.vy / speed) * maxSpeed;
                }

                const drag = DRAG ** (delta * 60);
                ship.vx *= drag;
                ship.vy *= drag;
                ship.x = wrap(ship.x + ship.vx * delta, WIDTH);
                ship.y = wrap(ship.y + ship.vy * delta, HEIGHT);
            }

            state.bullets = state.bullets.filter((bullet) => {
                bullet.life -= delta;
                bullet.x = wrap(bullet.x + bullet.vx * delta, WIDTH);
                bullet.y = wrap(bullet.y + bullet.vy * delta, HEIGHT);

                return bullet.life > 0;
            });

            state.rocks.forEach((rock) => {
                rock.x = wrap(rock.x + rock.vx * delta, WIDTH);
                rock.y = wrap(rock.y + rock.vy * delta, HEIGHT);
                rock.rot += rock.rotSpeed * delta;
            });

            spawnUfoIfNeeded();

            if (state.ufo) {
                const ufo = state.ufo;
                ufo.x += ufo.vx * delta;
                ufo.y += ufo.vy * delta;

                if (ufo.y < 40 || ufo.y > HEIGHT * 0.7) {
                    ufo.vy *= -1;
                }

                ufo.fireTimer -= delta;

                if (ufo.fireTimer <= 0 && ship) {
                    const angle = Math.atan2(ship.y - ufo.y, ship.x - ufo.x);
                    const speed = 180 * speedScale;
                    state.ufoBullets.push({
                        x: ufo.x,
                        y: ufo.y,
                        vx: Math.cos(angle) * speed,
                        vy: Math.sin(angle) * speed,
                        life: 2.2,
                    });
                    ufo.fireTimer = cfg().ufoFireMs / 1000;
                }

                if (ufo.x < -40 || ufo.x > WIDTH + 40) {
                    state.ufo = null;
                }
            }

            state.ufoBullets = state.ufoBullets.filter((bullet) => {
                bullet.life -= delta;
                bullet.x += bullet.vx * delta;
                bullet.y += bullet.vy * delta;

                return bullet.life > 0
                    && bullet.x > -20 && bullet.x < WIDTH + 20
                    && bullet.y > -20 && bullet.y < HEIGHT + 20;
            });

            for (let index = state.bullets.length - 1; index >= 0; index--) {
                const bullet = state.bullets[index];
                let consumed = false;

                for (let rockIndex = state.rocks.length - 1; rockIndex >= 0; rockIndex--) {
                    const rock = state.rocks[rockIndex];

                    if (! circleHit(bullet.x, bullet.y, 2, rock.x, rock.y, rock.radius)) {
                        continue;
                    }

                    state.score += ROCK_SCORES[rock.size];
                    const pieces = splitRock(rock);
                    state.rocks.splice(rockIndex, 1);
                    pieces.forEach((piece) => state.rocks.push(piece));
                    state.bullets.splice(index, 1);
                    consumed = true;
                    paintBar();

                    break;
                }

                if (consumed) {
                    continue;
                }

                if (state.ufo && circleHit(bullet.x, bullet.y, 2, state.ufo.x, state.ufo.y, state.ufo.r)) {
                    state.score += 200;
                    state.ufo = null;
                    state.bullets.splice(index, 1);
                    paintBar();
                }
            }

            if (ship?.alive) {
                for (const rock of state.rocks) {
                    if (circleHit(ship.x, ship.y, SHIP_RADIUS, rock.x, rock.y, rock.radius)) {
                        killShip();

                        break;
                    }
                }

                if (state.running && state.ufo && circleHit(ship.x, ship.y, SHIP_RADIUS, state.ufo.x, state.ufo.y, state.ufo.r)) {
                    killShip();
                }

                if (state.running) {
                    for (const bullet of state.ufoBullets) {
                        if (circleHit(ship.x, ship.y, SHIP_RADIUS, bullet.x, bullet.y, 3)) {
                            killShip();

                            break;
                        }
                    }
                }
            }

            if (state.running && state.rocks.length === 0) {
                if (state.wave >= cfg().wavesToWin) {
                    finish(true);
                } else {
                    state.wave += 1;
                    state.rocks = spawnRocks(cfg().startRocks + (state.wave - 1));
                    state.bullets = [];
                    state.ufoBullets = [];
                    state.ufo = null;
                    state.ship.invulnUntil = performance.now() + INVULN_MS;
                    paintBar();
                    status.textContent = `第 ${state.wave} 波开始`;
                }
            }
        };

        const drawShip = (ship, now) => {
            if (now < ship.invulnUntil && Math.floor(now / 100) % 2 === 0) {
                return;
            }

            ctx.save();
            ctx.translate(ship.x, ship.y);
            ctx.rotate(ship.angle);
            ctx.strokeStyle = '#f8fafc';
            ctx.fillStyle = 'rgb(56 189 248 / 0.25)';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.moveTo(16, 0);
            ctx.lineTo(-12, 10);
            ctx.lineTo(-8, 0);
            ctx.lineTo(-12, -10);
            ctx.closePath();
            ctx.fill();
            ctx.stroke();

            if (state.keys.thrust) {
                ctx.strokeStyle = '#fbbf24';
                ctx.beginPath();
                ctx.moveTo(-8, 0);
                ctx.lineTo(-18 - Math.random() * 6, 0);
                ctx.stroke();
            }

            ctx.restore();
        };

        const drawRock = (rock) => {
            ctx.save();
            ctx.translate(rock.x, rock.y);
            ctx.rotate(rock.rot);
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 2;
            ctx.beginPath();
            rock.verts.forEach((vertex, index) => {
                if (index === 0) {
                    ctx.moveTo(vertex.x, vertex.y);
                } else {
                    ctx.lineTo(vertex.x, vertex.y);
                }
            });
            ctx.closePath();
            ctx.stroke();
            ctx.restore();
        };

        const drawUfo = (ufo) => {
            ctx.save();
            ctx.translate(ufo.x, ufo.y);
            ctx.strokeStyle = '#f472b6';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.ellipse(0, 0, ufo.r, ufo.r * 0.45, 0, 0, Math.PI * 2);
            ctx.stroke();
            ctx.beginPath();
            ctx.arc(0, -ufo.r * 0.4, ufo.r * 0.55, Math.PI, 0);
            ctx.stroke();
            ctx.restore();
        };

        const draw = () => {
            ctx.clearRect(0, 0, WIDTH, HEIGHT);
            ctx.fillStyle = '#0b1224';
            ctx.fillRect(0, 0, WIDTH, HEIGHT);

            ctx.fillStyle = 'rgb(255 255 255 / 0.35)';
            for (let index = 0; index < 40; index++) {
                ctx.fillRect((index * 97) % WIDTH, (index * 53) % HEIGHT, 1.5, 1.5);
            }

            const now = performance.now();

            state.rocks.forEach(drawRock);

            if (state.ufo) {
                drawUfo(state.ufo);
            }

            ctx.fillStyle = '#f8fafc';
            state.bullets.forEach((bullet) => {
                ctx.beginPath();
                ctx.arc(bullet.x, bullet.y, 2, 0, Math.PI * 2);
                ctx.fill();
            });

            ctx.fillStyle = '#fb7185';
            state.ufoBullets.forEach((bullet) => {
                ctx.beginPath();
                ctx.arc(bullet.x, bullet.y, 3, 0, Math.PI * 2);
                ctx.fill();
            });

            if (state.ship?.alive) {
                drawShip(state.ship, now);
            }

            if (state.paused) {
                ctx.font = '700 24px system-ui, sans-serif';
                ctx.fillStyle = 'rgb(248 250 252 / 0.75)';
                ctx.textAlign = 'center';
                ctx.fillText('已暂停', WIDTH / 2, HEIGHT / 2);
                ctx.textAlign = 'left';
            }
        };

        const loop = (timestamp) => {
            if (! lastTime) {
                lastTime = timestamp;
            }

            const delta = Math.min(0.05, (timestamp - lastTime) / 1000);
            lastTime = timestamp;

            update(delta);
            draw();
            frame = window.requestAnimationFrame(loop);
        };

        const finish = (won) => {
            state.running = false;
            const best = saveBest('asteroids', state.score);
            paintBar();
            status.textContent = won ? '通关！' : '游戏结束';

            overlay.show({
                heading: won ? `通关 ${cfg().wavesToWin} 波 🎉` : '游戏结束',
                message: `得分 ${state.score}，最高分 ${best}。`,
                label: '再来一局',
                onAction: () => reset(),
            });
            draw();
        };

        const togglePause = () => {
            if (! state.running) {
                return;
            }

            state.paused = ! state.paused;
            pauseButton.textContent = state.paused ? '继续' : '暂停';
        };

        const reset = () => {
            state.level = LEVELS[levelSelect.value] ? levelSelect.value : 'medium';
            state.score = 0;
            state.lives = cfg().lives;
            state.wave = 1;
            state.hyperspaceLeft = cfg().hyperspace;
            state.running = true;
            state.paused = false;
            state.ship = makeShip();
            state.rocks = spawnRocks(cfg().startRocks);
            state.bullets = [];
            state.ufo = null;
            state.ufoBullets = [];
            state.fireCooldown = 0;
            pausedReset();
            lastTime = performance.now();
        };

        function pausedReset() {
            pauseButton.textContent = '暂停';
            overlay.hide();
            paintBar();
            status.textContent = '← → 旋转，↑ 推进，空格开火';
        }

        const onKeydown = (event) => {
            const map = {
                ArrowLeft: 'left', ArrowRight: 'right', a: 'left', d: 'right', A: 'left', D: 'right',
                ArrowUp: 'thrust', w: 'thrust', W: 'thrust',
            };

            if (event.key === ' ' || event.code === 'Space') {
                event.preventDefault();
                state.keys.fire = true;

                return;
            }

            if (event.key === 'h' || event.key === 'H') {
                event.preventDefault();
                tryHyperspace();

                return;
            }

            if (event.key === 'p' || event.key === 'P') {
                event.preventDefault();
                togglePause();

                return;
            }

            const key = map[event.key];

            if (key) {
                event.preventDefault();
                state.keys[key] = true;
            }
        };

        const onKeyup = (event) => {
            const map = {
                ArrowLeft: 'left', ArrowRight: 'right', a: 'left', d: 'right', A: 'left', D: 'right',
                ArrowUp: 'thrust', w: 'thrust', W: 'thrust',
            };

            if (event.key === ' ' || event.code === 'Space') {
                state.keys.fire = false;

                return;
            }

            const key = map[event.key];

            if (key) {
                state.keys[key] = false;
            }
        };

        const bindHold = (button, key) => {
            ['pointerdown', 'touchstart'].forEach((type) => button.addEventListener(type, (event) => {
                event.preventDefault();

                if (key === 'fire') {
                    state.keys.fire = true;
                } else {
                    state.keys[key] = true;
                }
            }, { passive: false }));

            ['pointerup', 'pointerleave', 'touchend', 'touchcancel'].forEach((type) => button.addEventListener(type, () => {
                state.keys[key] = false;
            }));
        };

        bindHold(leftPad, 'left');
        bindHold(rightPad, 'right');
        bindHold(thrustPad, 'thrust');
        bindHold(firePad, 'fire');
        hyperButton.addEventListener('click', () => tryHyperspace());
        levelSelect.addEventListener('change', () => reset());
        window.addEventListener('keydown', onKeydown);
        window.addEventListener('keyup', onKeyup);

        reset();
        frame = window.requestAnimationFrame(loop);

        return () => {
            state.running = false;
            window.cancelAnimationFrame(frame);
            window.removeEventListener('keydown', onKeydown);
            window.removeEventListener('keyup', onKeyup);
        };
    },
};
