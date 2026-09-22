/**
 * 图形点击 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的生成规则：出现延迟 0-3000ms 随机、图形尺寸 20-70px 随机、圆角 0-50% 随机、
 * 颜色随机，点中后统计反应耗时（秒）。相对原实现：把耗时精确到毫秒并记录本次最佳，
 * 生成范围限制在游戏区内部（原文用 getBoundingClientRect 后直接定坐标，容器缩放时会溢出），
 * 并补上「回合数 / 最快用时 / 最近用时」统计与计时器清理。
 */

import { createBar, createStage, useGameStyles } from './shell.js';

const MIN_DELAY = 0;
const MAX_DELAY = 3000;
const MIN_SIZE = 20;
const MAX_SIZE = 70;

const STYLES = `
.g-shape-clicker-field {
    position: relative;
    width: 100%;
    height: 18rem;
    overflow: hidden;
    border-radius: 1rem;
    background: var(--color-slate-100);
}
.g-shape-clicker-shape {
    position: absolute;
    display: none;
    border: 0;
    padding: 0;
    cursor: pointer;
    box-shadow: 0 4px 10px rgb(15 23 42 / 0.18);
}
.g-shape-clicker-shape.is-visible {
    display: block;
}
`;

const randomBelow = (max) => Math.floor(Math.random() * max);

export default {
    id: 'shape-clicker',
    name: '图形点击',
    desc: '图形会随机出现、大小与颜色都不固定，尽快点中它。',
    tags: ['反应', '鼠标 / 触控'],
    how: [
        '点「开始」后，图形会在 0-3 秒内的随机时刻出现在随机位置',
        '图形的大小（20-70px）与圆角、颜色都是随机的，点中它即完成一轮',
        '状态条会显示回合数、本轮用时与最快用时，追求越来越快的手速吧',
    ],

    mount(root) {
        useGameStyles('shape-clicker', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['round', '回合数', 0],
            ['last', '最近用时', '—'],
            ['best', '最快用时', '—'],
            ['avg', '平均用时', '—'],
        ]);
        const startButton = bar.button('开始', () => start(), { primary: true });
        bar.button('重置统计', () => resetStats());
        stage.append(bar.element);

        const field = document.createElement('div');
        field.className = 'g-shape-clicker-field w-full max-w-md';
        stage.append(field);

        const shape = document.createElement('button');
        shape.type = 'button';
        shape.className = 'g-shape-clicker-shape';
        field.append(shape);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点「开始」，图形出现后尽快点中它';
        stage.append(status);

        let running = false;
        let startedAt = 0;
        let appearTimer = null;
        let round = 0;
        let best = 0;
        let total = 0;

        /** 随机放置一个图形（尺寸 / 颜色 / 圆角都随机，与原实现一致） */
        const place = () => {
            const width = field.clientWidth || 320;
            const height = field.clientHeight || 288;
            const size = [
                randomBelow(MAX_SIZE - MIN_SIZE) + MIN_SIZE,
                randomBelow(MAX_SIZE - MIN_SIZE) + MIN_SIZE,
            ];

            shape.style.width = `${size[0]}px`;
            shape.style.height = `${size[1]}px`;
            shape.style.left = `${randomBelow(Math.max(1, width - size[0]))}px`;
            shape.style.top = `${randomBelow(Math.max(1, height - size[1]))}px`;
            shape.style.borderRadius = `${randomBelow(50)}%`;
            shape.style.backgroundColor = `#${Math.random().toString(16).slice(-6).padStart(6, '0')}`;
            shape.classList.add('is-visible');

            startedAt = performance.now();
        };

        const schedule = () => {
            appearTimer = window.setTimeout(() => {
                appearTimer = null;

                if (running) {
                    place();
                }
            }, randomBelow(MAX_DELAY - MIN_DELAY) + MIN_DELAY);
        };

        shape.addEventListener('click', () => {
            if (! running) {
                return;
            }

            const duration = (performance.now() - startedAt) / 1000;

            shape.classList.remove('is-visible');
            round += 1;
            total += duration;
            best = best === 0 || duration < best ? duration : best;

            bar.set('round', round);
            bar.set('last', `${duration.toFixed(3)} 秒`);
            bar.set('best', `${best.toFixed(3)} 秒`);
            bar.set('avg', `${(total / round).toFixed(3)} 秒`);
            status.textContent = `第 ${round} 轮：${duration.toFixed(3)} 秒${best === duration && round > 1 ? '，新纪录！' : ''}`;

            schedule();
        });

        const start = () => {
            running = true;
            startButton.textContent = '进行中…';
            startButton.disabled = true;
            startButton.classList.add('opacity-50');
            status.textContent = '图形随时可能出现，注意屏幕';
            schedule();
        };

        const resetStats = () => {
            round = 0;
            best = 0;
            total = 0;
            bar.set('round', 0);
            bar.set('last', '—');
            bar.set('best', '—');
            bar.set('avg', '—');
            status.textContent = running ? '统计已重置，继续点图形' : '点「开始」，图形出现后尽快点中它';
        };

        return () => {
            running = false;
            window.clearTimeout(appearTimer);
        };
    },
};
