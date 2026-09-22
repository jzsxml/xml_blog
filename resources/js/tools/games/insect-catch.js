/**
 * 捉虫子 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的玩法与节奏：选一种虫子 → 随机位置出现 → 点中加 1 分并立刻补 2 只虫子（1 秒 / 1.5 秒后各一只）、
 * 计时器逐秒累加、分数超过 19 时提示通关。相对原实现：虫子素材由图片换成 emoji，
 * 生成范围限制在游戏区内部（原文用整页视口坐标，会跑到页面别处），并补上结束与清理逻辑。
 */

import { createBar, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const INSECTS = [
    { emoji: '🐝', name: '蜜蜂' },
    { emoji: '🐞', name: '瓢虫' },
    { emoji: '🦋', name: '蝴蝶' },
    { emoji: '🐜', name: '蚂蚁' },
    { emoji: '🦗', name: '蟋蟀' },
    { emoji: '🪰', name: '苍蝇' },
];

const TARGET_SCORE = 19;

const STYLES = `
.g-insect-catch-field {
    position: relative;
    width: 100%;
    height: 20rem;
    overflow: hidden;
    border-radius: 1rem;
    background: radial-gradient(circle at 30% 20%, #ecfccb, #dcfce7 45%, #e0f2fe);
}
.g-insect-catch-bug {
    position: absolute;
    display: grid;
    place-items: center;
    width: 2.5rem;
    height: 2.5rem;
    border: 0;
    background: none;
    font-size: 1.6rem;
    line-height: 1;
    cursor: pointer;
    transition: transform 0.15s ease;
}
.g-insect-catch-bug:hover {
    transform: scale(1.15);
}
.g-insect-catch-bug.is-caught {
    animation: g-insect-catch-pop 0.4s ease forwards;
}
@keyframes g-insect-catch-pop {
    to { transform: scale(1.9) rotate(30deg); opacity: 0; }
}
.g-insect-catch-pick {
    display: grid;
    place-items: center;
    gap: 0.15rem;
    border-radius: 0.9rem;
    background: var(--color-slate-100);
    padding: 0.5rem;
    font-size: 1.5rem;
    cursor: pointer;
}
.g-insect-catch-pick small {
    font-size: 0.65rem;
    color: var(--color-slate-500);
}
.g-insect-catch-pick.is-picked {
    background: var(--color-indigo-50);
    box-shadow: inset 0 0 0 2px #6366f1;
}
`;

export default {
    id: 'insect-catch',
    name: '捉虫子',
    desc: '选一种虫子，在草地上点中它们，分数越高越好。',
    tags: ['反应', '鼠标 / 触控'],
    how: [
        '先从六种虫子里选一种，然后开始游戏',
        '点中虫子得 1 分，同时会再补 2 只虫子（分别在 1 秒和 1.5 秒后出现）',
        '计时器会一直累加，累计超过 19 分就通关，可随时暂停或重开',
    ],

    mount(root) {
        useGameStyles('insect-catch', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['time', '用时', '0 秒'],
            ['best', '最高分', readBest('insect-catch')],
        ]);
        const pauseButton = bar.button('暂停', () => togglePause());
        bar.button('重新开始', () => stop('已重新开始，选一种虫子继续'), { primary: true });
        stage.append(bar.element);

        const picks = document.createElement('div');
        picks.className = 'grid w-full max-w-md grid-cols-3 gap-2 sm:grid-cols-6';
        stage.append(picks);

        const field = document.createElement('div');
        field.className = 'g-insect-catch-field';
        stage.append(field);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '选一种虫子开始';
        stage.append(status);

        const overlay = createOverlay(stage);

        let selected = INSECTS[0];
        let score = 0;
        let seconds = 0;
        let playing = false;
        let paused = false;
        let timer = null;
        let spawnTimers = [];
        const alive = new Set();

        const buttons = INSECTS.map((insect) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'g-insect-catch-pick';
            button.dataset.insect = insect.name;

            const emoji = document.createElement('span');
            emoji.textContent = insect.emoji;

            const label = document.createElement('small');
            label.textContent = insect.name;

            button.append(emoji, label);
            button.addEventListener('click', () => start(insect));
            picks.append(button);

            return button;
        });

        /** 在游戏区内部取随机位置（原文用整页坐标，这里限制在场地内） */
        const randomSpot = () => {
            const width = field.clientWidth || 320;
            const height = field.clientHeight || 320;
            const size = 40;

            return {
                x: Math.random() * Math.max(1, width - size * 2) + size / 2,
                y: Math.random() * Math.max(1, height - size * 2) + size / 2,
            };
        };

        const createInsect = () => {
            if (! playing || paused || alive.size > 24) {
                return;
            }

            const { x, y } = randomSpot();
            const bug = document.createElement('button');
            bug.type = 'button';
            bug.className = 'g-insect-catch-bug';
            bug.textContent = selected.emoji;
            bug.style.left = `${x}px`;
            bug.style.top = `${y}px`;
            bug.style.transform = `rotate(${Math.round(Math.random() * 60 - 30)}deg)`;
            bug.addEventListener('click', () => catchInsect(bug));
            field.append(bug);
            alive.add(bug);
        };

        /** 与原实现一致：补 1 只虫子的同时再补 2 只 */
        const addInsects = () => {
            spawnTimers.push(window.setTimeout(createInsect, 1000));
            spawnTimers.push(window.setTimeout(createInsect, 1500));
        };

        const catchInsect = (bug) => {
            if (! playing || paused || bug.classList.contains('is-caught')) {
                return;
            }

            score += 1;
            bar.set('score', score);
            bar.set('best', saveBest('insect-catch', score));
            bug.classList.add('is-caught');
            alive.delete(bug);
            window.setTimeout(() => bug.remove(), 400);

            if (score > TARGET_SCORE) {
                overlay.show({
                    heading: '抓得够多了 🎉',
                    message: `你抓到 ${score} 只虫子，用时 ${seconds} 秒。`,
                    label: '再玩一局',
                    onAction: () => start(selected),
                });

                return;
            }

            status.textContent = `已抓到 ${score} 只${selected.name}`;
            addInsects();
        };

        const stop = (message) => {
            playing = false;
            paused = false;
            pauseButton.textContent = '暂停';
            window.clearInterval(timer);
            timer = null;
            spawnTimers.forEach((id) => window.clearTimeout(id));
            spawnTimers = [];
            alive.forEach((bug) => bug.remove());
            alive.clear();
            status.textContent = message;
        };

        const start = (insect) => {
            selected = insect;
            buttons.forEach((button) => {
                button.classList.toggle('is-picked', button.dataset.insect === insect.name);
            });

            stop('');
            score = 0;
            seconds = 0;
            playing = true;
            paused = false;
            pauseButton.textContent = '暂停';
            bar.set('score', 0);
            bar.set('time', '0 秒');
            overlay.hide();
            status.textContent = `开始抓${insect.name}吧！`;

            // 与原实现一致：选好后 1 秒出现第一只
            spawnTimers.push(window.setTimeout(createInsect, 1000));

            timer = window.setInterval(() => {
                if (paused) {
                    return;
                }

                seconds += 1;
                bar.set('time', `${seconds} 秒`);
            }, 1000);
        };

        const togglePause = () => {
            if (! playing) {
                return;
            }

            paused = ! paused;
            pauseButton.textContent = paused ? '继续' : '暂停';
            status.textContent = paused ? '已暂停，点「继续」恢复' : `继续抓${selected.name}`;
        };

        return () => {
            playing = false;
            window.clearInterval(timer);
            spawnTimers.forEach((id) => window.clearTimeout(id));
        };
    },
};
