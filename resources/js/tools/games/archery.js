/**
 * 射箭 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的几何与判定：弓的支点 (100,250)、靶心 (900,249.5)、命中判定线段 (875,280)-(925,220)、
 * 拉弓角度 atan2(dy,dx) + 随机抖动（原文 ±0.015 弧度）、拉距上限 50、弓身缩放 1-2 倍、
 * 箭在 (100,250) 起点的三次贝塞尔弧线上飞行 0.5 秒，命中判定用线段相交 + 与靶心距离 < 7 判「正中」。
 * 相对原实现：原版依赖 CDN 的 GSAP + MorphSVG 做补间（离线不可用），这里用 requestAnimationFrame 自己补间；
 * 并把原文「抖动只影响初始角度、不影响弹道」改成抖动会带来横向偏移，让瞄准真的有意义；另加计分统计。
 */

import { createBar, createCanvas, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const WIDTH = 1000;
const HEIGHT = 400;
const PIVOT = { x: 100, y: 250 };
const TARGET = { x: 900, y: 249.5 };
const HIT_LINE = { x1: 875, y1: 280, x2: 925, y2: 220 };
const MAX_PULL = 50;
const ARROW_LENGTH = 60;
const FLIGHT_MS = 500;

const STYLES = `
.g-archery-canvas {
    display: block;
    border-radius: 1rem;
    background: linear-gradient(#0f172a, #1e293b);
}
`;

/** 三次贝塞尔（对应原 SVG 的 "M100,250 c250-400,550-400,800,0"） */
const bezier = (t) => {
    const p1 = { x: PIVOT.x + 250, y: PIVOT.y - 400 };
    const p2 = { x: PIVOT.x + 550, y: PIVOT.y - 400 };
    const p3 = { x: PIVOT.x + 800, y: PIVOT.y };
    const u = 1 - t;

    return {
        x: (u ** 3) * PIVOT.x + 3 * (u ** 2) * t * p1.x + 3 * u * (t ** 2) * p2.x + (t ** 3) * p3.x,
        y: (u ** 3) * PIVOT.y + 3 * (u ** 2) * t * p1.y + 3 * u * (t ** 2) * p2.y + (t ** 3) * p3.y,
    };
};

/** 两线段求交，返回是否相交（与原实现的 getIntersection 等价） */
const segmentsIntersect = (a, b) => {
    const dx1 = a.x2 - a.x1;
    const dy1 = a.y2 - a.y1;
    const dx2 = b.x2 - b.x1;
    const dy2 = b.y2 - b.y1;
    const denominator = dy2 * dx1 - dx2 * dy1;

    if (denominator === 0) {
        return null;
    }

    const cx = a.x1 - b.x1;
    const cy = a.y1 - b.y1;
    const ua = (dx2 * cy - dy2 * cx) / denominator;
    const ub = (dx1 * cy - dy1 * cx) / denominator;

    if (ua >= 0 && ua <= 1 && ub >= 0 && ub <= 1) {
        return { x: a.x1 + ua * dx1, y: a.y1 + ua * dy1 };
    }

    return null;
};

export default {
    id: 'archery',
    name: '射箭',
    desc: '按住向后拉弓瞄准，松手放箭射向靶子。',
    tags: ['手感', '鼠标 / 触控'],
    how: [
        '按住（触屏按住拖动）后移动，弓会跟着你的方向和拉距变化，拉得越远弓张得越大',
        '松手放箭，箭沿同一道弧线飞向靶子，命中白环算「命中」、命中靶心算「正中」',
        '每次拉弓都会带一点随机抖动，所以瞄准要尽量稳；状态条会记录命中次数与最佳连续命中',
    ],

    mount(root) {
        useGameStyles('archery', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['hits', '命中', 0],
            ['bullseye', '正中靶心', 0],
            ['streak', '当前连中', 0],
            ['best', '最佳连中', readBest('archery')],
        ]);
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const { canvas, ctx } = createCanvas(stage, { width: WIDTH, height: HEIGHT, className: 'g-archery-canvas' });

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '按住拉弓，移动瞄准，松手放箭';
        stage.append(status);

        const overlay = createOverlay(stage);

        let pulling = false;
        let pointer = { x: 320, y: 300 };
        let jitter = 0;
        let distance = 0;
        let bowAngle = 0;
        let flight = null;
        let hits = 0;
        let bullseyes = 0;
        let streak = 0;
        let frame = null;

        const toCanvasPoint = (event) => {
            const rect = canvas.getBoundingClientRect();
            const clientX = event.touches?.[0]?.clientX ?? event.clientX;
            const clientY = event.touches?.[0]?.clientY ?? event.clientY;

            return {
                x: ((clientX - rect.left) / rect.width) * WIDTH,
                y: ((clientY - rect.top) / rect.height) * HEIGHT,
            };
        };

        const aim = (point) => {
            pointer = point;

            const x = Math.min(point.x, PIVOT.x - 7);
            const y = Math.max(point.y, PIVOT.y + 7);
            const dx = x - PIVOT.x;
            const dy = y - PIVOT.y;

            bowAngle = Math.atan2(dy, dx) + jitter;
            distance = Math.min(Math.sqrt(dx * dx + dy * dy), MAX_PULL);
        };

        const drawTarget = () => {
            const rings = [
                { r: 34, color: '#f8fafc' },
                { r: 26, color: '#f4531c' },
                { r: 18, color: '#f8fafc' },
                { r: 10, color: '#f4531c' },
                { r: 4, color: '#fde68a' },
            ];

            rings.forEach((ring) => {
                ctx.beginPath();
                ctx.arc(TARGET.x, TARGET.y, ring.r, 0, Math.PI * 2);
                ctx.fillStyle = ring.color;
                ctx.fill();
            });
        };

        const drawBow = () => {
            const scale = Math.min(Math.max(distance / 30, 1), 2);
            const stringX = Math.min(PIVOT.x - (1 / scale) * distance, 88);

            ctx.save();
            ctx.translate(PIVOT.x, PIVOT.y);
            ctx.rotate(bowAngle + Math.PI);

            ctx.strokeStyle = '#88ce02';
            ctx.lineWidth = 3;
            ctx.beginPath();
            ctx.moveTo(-12, -50);
            ctx.quadraticCurveTo(0, 0, -12, 50);
            ctx.stroke();

            ctx.strokeStyle = '#e2e8f0';
            ctx.lineWidth = 1.5;
            ctx.beginPath();
            ctx.moveTo(-12, -50);
            ctx.lineTo(12 - (PIVOT.x - stringX), 0);
            ctx.lineTo(-12, 50);
            ctx.stroke();
            ctx.restore();

            // 待发的箭
            if (pulling) {
                ctx.save();
                ctx.translate(PIVOT.x - distance, PIVOT.y);
                ctx.rotate(bowAngle);
                drawArrowShape();
                ctx.restore();
            }
        };

        const drawArrowShape = () => {
            ctx.strokeStyle = '#94a3b8';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.moveTo(0, 0);
            ctx.lineTo(ARROW_LENGTH, 0);
            ctx.stroke();

            ctx.fillStyle = '#94a3b8';
            ctx.beginPath();
            ctx.moveTo(ARROW_LENGTH + 4, 0);
            ctx.lineTo(ARROW_LENGTH - 2, 2.5);
            ctx.lineTo(ARROW_LENGTH - 2, -2.5);
            ctx.closePath();
            ctx.fill();

            ctx.fillStyle = '#88ce02';
            ctx.beginPath();
            ctx.moveTo(-6, -3);
            ctx.lineTo(4, -3);
            ctx.lineTo(0, 0);
            ctx.lineTo(4, 3);
            ctx.lineTo(-6, 3);
            ctx.closePath();
            ctx.fill();
        };

        const draw = () => {
            ctx.clearRect(0, 0, WIDTH, HEIGHT);

            // 飞行弧线（与原实现的 #arc 路径一致）
            ctx.strokeStyle = 'rgb(226 232 240 / 0.18)';
            ctx.lineWidth = 3;
            ctx.beginPath();
            ctx.moveTo(PIVOT.x, PIVOT.y);
            ctx.bezierCurveTo(PIVOT.x + 250, PIVOT.y - 400, PIVOT.x + 550, PIVOT.y - 400, PIVOT.x + 800, PIVOT.y);
            ctx.stroke();

            drawTarget();
            drawBow();

            if (flight) {
                ctx.save();
                ctx.translate(flight.position.x, flight.position.y);
                ctx.rotate(flight.angle);
                drawArrowShape();
                ctx.restore();
            }
        };

        const showResult = (kind) => {
            if (kind === 'bullseye') {
                bullseyes += 1;
                hits += 1;
                streak += 1;
                status.textContent = '正中靶心！';
            } else if (kind === 'hit') {
                hits += 1;
                streak += 1;
                status.textContent = '命中目标！';
            } else {
                streak = 0;
                status.textContent = '脱靶了，再试一次';
            }

            if (kind !== 'miss') {
                bar.set('hits', hits);
                bar.set('bullseye', bullseyes);
            }

            bar.set('streak', streak);
            bar.set('best', saveBest('archery', streak));
        };

        const shoot = () => {
            const start = performance.now();
            const angleOffset = jitter * 260; // 抖动带来的横向偏移（原文只影响初始角度）

            flight = { t: 0, position: bezier(0), angle: bowAngle };

            const step = (now) => {
                const raw = Math.min(1, (now - start) / FLIGHT_MS);
                const t = raw;
                const point = bezier(t);
                const next = bezier(Math.min(1, t + 0.01));
                const angle = Math.atan2(next.y - point.y, next.x - point.x);
                // 抖动造成的横向位移，越接近靶子越明显
                const offset = angleOffset * t;
                const position = { x: point.x, y: point.y + offset };

                flight = { t, position, angle };

                const segment = {
                    x1: position.x,
                    y1: position.y,
                    x2: position.x + Math.cos(angle) * ARROW_LENGTH,
                    y2: position.y + Math.sin(angle) * ARROW_LENGTH,
                };

                const intersection = segmentsIntersect(segment, HIT_LINE);

                if (intersection) {
                    flight = { t, position, angle };
                    draw();
                    const dx = intersection.x - TARGET.x;
                    const dy = intersection.y - TARGET.y;
                    const dist = Math.sqrt(dx * dx + dy * dy);

                    showResult(dist < 7 ? 'bullseye' : 'hit');
                    flight = null;

                    return;
                }

                if (raw >= 1) {
                    flight = null;
                    draw();
                    showResult('miss');

                    return;
                }

                draw();
                frame = window.requestAnimationFrame(step);
            };

            frame = window.requestAnimationFrame(step);
        };

        const startPull = (event) => {
            if (flight) {
                return;
            }

            pulling = true;
            jitter = Math.random() * Math.PI * 0.03 - 0.015;
            aim(toCanvasPoint(event));
            status.textContent = '移动鼠标调整方向与拉距，松手放箭';
            draw();
        };

        const movePull = (event) => {
            if (! pulling) {
                return;
            }

            event.preventDefault();
            aim(toCanvasPoint(event));
            draw();
        };

        const releasePull = () => {
            if (! pulling) {
                return;
            }

            pulling = false;
            shoot();
        };

        canvas.addEventListener('mousedown', startPull);
        window.addEventListener('mousemove', movePull);
        window.addEventListener('mouseup', releasePull);
        canvas.addEventListener('touchstart', startPull, { passive: true });
        window.addEventListener('touchmove', movePull, { passive: false });
        window.addEventListener('touchend', releasePull);

        const reset = () => {
            window.cancelAnimationFrame(frame);
            flight = null;
            pulling = false;
            hits = 0;
            bullseyes = 0;
            streak = 0;
            jitter = 0;
            distance = 0;
            bar.set('hits', 0);
            bar.set('bullseye', 0);
            bar.set('streak', 0);
            bar.set('best', readBest('archery'));
            status.textContent = '按住拉弓，移动瞄准，松手放箭';
            overlay.hide();
            draw();
        };

        aim({ x: 320, y: 300 });
        reset();

        return () => {
            window.cancelAnimationFrame(frame);
            window.removeEventListener('mousemove', movePull);
            window.removeEventListener('mouseup', releasePull);
            window.removeEventListener('touchmove', movePull);
            window.removeEventListener('touchend', releasePull);
        };
    },
};
