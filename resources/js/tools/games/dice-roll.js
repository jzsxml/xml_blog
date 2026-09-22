/**
 * 掷骰子 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的「点按钮 → 骰子摇晃 1 秒 → 落点」节奏和 1-6 均匀随机算法；
 * 骰面沿用原版的 Unicode 骰子字形（⚀…⚅），历史记录改成本站样式，
 * 并补充累计统计（各点数次数、总和、平均点）与切换游戏时的计时器清理。
 */

import { createBar, createStage, useGameStyles } from './shell.js';

const FACES = ['⚀', '⚁', '⚂', '⚃', '⚄', '⚅'];
const ROLL_MS = 1000;
const HISTORY_LIMIT = 24;

const STYLES = `
.g-dice-roll-face {
    line-height: 1;
    font-size: clamp(4.5rem, 26vw, 8rem);
    color: #4f46e5;
    transition: transform 0.15s ease, color 0.15s ease;
}
.g-dice-roll-face.is-rolling {
    animation: g-dice-roll-shake 0.35s linear infinite;
    color: #94a3b8;
}
@keyframes g-dice-roll-shake {
    0% { transform: translateY(0) rotate(-8deg); }
    50% { transform: translateY(-10px) rotate(8deg); }
    100% { transform: translateY(0) rotate(-8deg); }
}
.g-dice-roll-count {
    display: flex;
    flex: 1 1 auto;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.75rem;
    color: var(--color-slate-500);
}
.g-dice-roll-track {
    position: relative;
    flex: 1 1 auto;
    height: 0.45rem;
    overflow: hidden;
    border-radius: 9999px;
    background: var(--color-slate-200);
}
.g-dice-roll-fill {
    position: absolute;
    inset: 0 auto 0 0;
    border-radius: 9999px;
    background: #6366f1;
    transition: width 0.2s ease;
}
.g-dice-roll-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    border-radius: 0.75rem;
    background: var(--color-slate-50);
    padding: 0.35rem 0.7rem;
    font-size: 0.8rem;
    color: var(--color-slate-500);
}
`;

export default {
    id: 'dice-roll',
    name: '掷骰子',
    desc: '点一下掷出 1-6 点，自动统计各点数出现次数与平均点。',
    tags: ['概率', '鼠标 / 触控'],
    how: [
        '点「掷骰子」，骰子会摇晃约 1 秒后落点，结果取 1-6 均匀随机',
        '下方实时统计每个点数出现的次数、累计总和与平均点',
        '历史记录保留最近 24 次，可点「清空记录」重新开始统计',
    ],

    mount(root) {
        useGameStyles('dice-roll', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['rolls', '掷出次数', 0],
            ['total', '点数总和', 0],
            ['avg', '平均点', '—'],
        ]);
        const rollButton = bar.button('掷骰子', () => roll(), { primary: true });
        bar.button('清空记录', () => clear());
        stage.append(bar.element);

        const face = document.createElement('div');
        face.className = 'g-dice-roll-face grid w-full place-items-center rounded-2xl bg-slate-100 py-8';
        face.textContent = FACES[0];
        stage.append(face);

        const panel = document.createElement('div');
        panel.className = 'grid w-full gap-3 sm:grid-cols-2';
        stage.append(panel);

        const stats = document.createElement('div');
        stats.className = 'space-y-1.5 rounded-2xl bg-slate-50 p-3';
        panel.append(stats);

        const counts = [0, 0, 0, 0, 0, 0, 0];
        const rows = [];

        for (let point = 1; point <= 6; point++) {
            const row = document.createElement('div');
            row.className = 'g-dice-roll-count';

            const label = document.createElement('span');
            label.className = 'w-10 shrink-0 font-mono';
            label.textContent = `${point} 点`;

            const track = document.createElement('span');
            track.className = 'g-dice-roll-track';

            const fill = document.createElement('span');
            fill.className = 'g-dice-roll-fill';
            fill.style.width = '0%';
            track.append(fill);

            const value = document.createElement('span');
            value.className = 'w-8 shrink-0 text-right font-mono';
            value.textContent = '0';

            row.append(label, track, value);
            stats.append(row);
            rows.push({ fill, value });
        }

        const history = document.createElement('div');
        history.className = 'space-y-1.5 rounded-2xl bg-slate-50 p-3';

        const empty = document.createElement('p');
        empty.className = 'text-xs text-slate-400';
        empty.textContent = '还没有掷过，试试手气。';

        const list = document.createElement('div');
        list.className = 'space-y-1.5';
        history.append(empty, list);
        panel.append(history);

        let rolls = 0;
        let total = 0;
        let rolling = false;
        let timer = null;
        const items = [];

        const paintStats = () => {
            const max = Math.max(1, ...counts);

            rows.forEach((row, index) => {
                row.fill.style.width = `${Math.round((counts[index + 1] / max) * 100)}%`;
                row.value.textContent = String(counts[index + 1]);
            });

            bar.set('rolls', rolls);
            bar.set('total', total);
            bar.set('avg', rolls === 0 ? '—' : (total / rolls).toFixed(2));
        };

        const pushHistory = (point) => {
            const item = document.createElement('div');
            item.className = 'g-dice-roll-item';

            const left = document.createElement('span');
            left.textContent = `第 ${rolls} 次`;

            const right = document.createElement('span');
            right.className = 'font-mono text-base text-indigo-600';
            right.textContent = FACES[point - 1];

            item.append(left, right);
            list.prepend(item);
            items.unshift(item);
            empty.classList.toggle('hidden', items.length > 0);

            while (items.length > HISTORY_LIMIT) {
                items.pop()?.remove();
            }
        };

        const roll = () => {
            if (rolling) {
                return;
            }

            rolling = true;
            rollButton.disabled = true;
            rollButton.classList.add('opacity-50');
            face.classList.add('is-rolling');

            // 与原实现一致：先摇晃 1 秒，再出结果
            timer = window.setTimeout(() => {
                rolling = false;
                timer = null;
                rollButton.disabled = false;
                rollButton.classList.remove('opacity-50');
                face.classList.remove('is-rolling');

                const point = Math.floor(Math.random() * 6) + 1;

                face.textContent = FACES[point - 1];
                rolls += 1;
                total += point;
                counts[point] += 1;
                paintStats();
                pushHistory(point);
            }, ROLL_MS);
        };

        const clear = () => {
            window.clearTimeout(timer);
            timer = null;
            rolling = false;
            rollButton.disabled = false;
            rollButton.classList.remove('opacity-50');
            face.classList.remove('is-rolling');
            face.textContent = FACES[0];
            rolls = 0;
            total = 0;

            for (let point = 1; point <= 6; point++) {
                counts[point] = 0;
            }

            items.splice(0).forEach((item) => item.remove());
            empty.classList.remove('hidden');
            paintStats();
        };

        paintStats();

        return () => {
            window.clearTimeout(timer);
        };
    },
};
