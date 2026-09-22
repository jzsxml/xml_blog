/**
 * 西蒙记忆 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的节奏与规则：四色按钮、每关在序列末尾追加一个随机颜色、
 * 播放间隔 600ms、单次高亮 300ms、玩家须按顺序复现，错了即结束并显示正确颜色；
 * 相对原实现：只在播放时绑定输入（原文会重复 addEventListener）、
 * 结束时用遮罩代替页内提示，并记录最高关卡。
 */

import { createBar, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const COLORS = [
    { id: 'green', label: '绿', color: '#22c55e' },
    { id: 'red', label: '红', color: '#ef4444' },
    { id: 'yellow', label: '黄', color: '#eab308' },
    { id: 'blue', label: '蓝', color: '#3b82f6' },
];

/** 与原实现一致：序列播放间隔 600ms，高亮持续 300ms */
const PLAY_INTERVAL = 600;
const FLASH_MS = 300;

const STYLES = `
.g-simon-says-board {
    display: grid;
    width: 100%;
    max-width: 20rem;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.6rem;
}
.g-simon-says-pad {
    aspect-ratio: 1 / 1;
    border: 0;
    border-radius: 1rem;
    opacity: 0.72;
    cursor: pointer;
    transition: opacity 0.12s ease, transform 0.12s ease, box-shadow 0.12s ease;
}
.g-simon-says-pad.is-active {
    opacity: 1;
    transform: scale(1.03);
    box-shadow: 0 0 0 5px rgb(99 102 241 / 0.35);
}
.g-simon-says-pad:disabled {
    cursor: default;
}
.g-simon-says-sequence {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.35rem;
    min-height: 1.75rem;
    font-size: 0.8rem;
    font-weight: 600;
}
`;

export default {
    id: 'simon-says',
    name: '西蒙记忆',
    desc: '记住并复现四色按钮的点亮顺序，每关多一个颜色。',
    tags: ['记忆', '鼠标 / 触控'],
    how: [
        '点「开始」后，四个颜色按钮会按随机顺序逐个亮起（间隔 0.6 秒）',
        '按亮起的顺序依次点击对应按钮，全部正确就进入下一关（序列再加一个颜色）',
        '点错即结束，会提示你错在哪一步，最高关卡会被记录下来',
    ],

    mount(root) {
        useGameStyles('simon-says', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['level', '当前关卡', 0],
            ['best', '最高关卡', readBest('simon-says')],
            ['clicks', '本轮点击', 0],
        ]);
        const startButton = bar.button('开始', () => start(), { primary: true });
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'g-simon-says-board';
        stage.append(board);

        const sequence = document.createElement('div');
        sequence.className = 'g-simon-says-sequence';
        stage.append(sequence);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点「开始」后注意观察颜色顺序';
        stage.append(status);

        const overlay = createOverlay(stage);

        const pads = COLORS.map((item) => {
            const pad = document.createElement('button');
            pad.type = 'button';
            pad.className = 'g-simon-says-pad';
            pad.style.backgroundColor = item.color;
            pad.title = item.label;
            pad.disabled = true;
            pad.addEventListener('click', () => userClick(item.id));
            board.append(pad);

            return pad;
        });

        let pattern = [];
        let input = [];
        let level = 0;
        let clicks = 0;
        let started = false;
        let locked = true;
        let timers = [];

        const clearTimers = () => {
            timers.forEach((id) => window.clearTimeout(id));
            timers = [];
        };

        const flash = (id) => {
            const index = COLORS.findIndex((item) => item.id === id);
            const pad = pads[index];

            if (! pad) {
                return;
            }

            pad.classList.add('is-active');
            timers.push(window.setTimeout(() => pad.classList.remove('is-active'), FLASH_MS));
        };

        const paintSequence = () => {
            sequence.replaceChildren(...input.map((id) => {
                const item = COLORS.find((entry) => entry.id === id);
                const span = document.createElement('span');
                span.style.color = item.color;
                span.textContent = item.label;

                return span;
            }));
        };

        const paint = () => {
            bar.set('level', level);
            bar.set('clicks', clicks);
            bar.set('best', readBest('simon-says'));
        };

        const lockInput = (locked_) => {
            locked = locked_;
            pads.forEach((pad) => {
                pad.disabled = locked_;
            });
        };

        /** 播放当前完整序列，播完后开放输入（间隔与原文一致） */
        const playSequence = () => {
            lockInput(true);
            status.textContent = '注意看颜色顺序…';
            let index = 0;

            const tick = () => {
                flash(pattern[index]);
                index += 1;

                if (index < pattern.length) {
                    timers.push(window.setTimeout(tick, PLAY_INTERVAL));

                    return;
                }

                timers.push(window.setTimeout(() => {
                    lockInput(false);
                    status.textContent = `轮到你了：按顺序点出 ${pattern.length} 个颜色`;
                }, PLAY_INTERVAL));
            };

            timers.push(window.setTimeout(tick, PLAY_INTERVAL));
        };

        const nextLevel = () => {
            input = [];
            clicks = 0;
            level += 1;
            pattern.push(COLORS[Math.floor(Math.random() * COLORS.length)].id);
            paintSequence();
            paint();
            playSequence();
        };

        const userClick = (id) => {
            if (locked || ! started) {
                return;
            }

            input.push(id);
            clicks += 1;
            flash(id);
            paintSequence();
            paint();

            const index = input.length - 1;

            if (input[index] !== pattern[index]) {
                finish(pattern[index]);

                return;
            }

            if (input.length === pattern.length) {
                lockInput(true);
                status.textContent = `第 ${level} 关通过！准备下一关…`;
                timers.push(window.setTimeout(nextLevel, 900));
            }
        };

        const finish = (correctColor) => {
            started = false;
            lockInput(true);
            clearTimers();

            const label = COLORS.find((item) => item.id === correctColor)?.label ?? '';
            const passed = Math.max(0, level - 1);
            const best = saveBest('simon-says', passed);

            status.textContent = `点错了，正确的是「${label}」`;
            paint();

            overlay.show({
                heading: '记错啦',
                message: `你通过了 ${passed} 关（最高 ${best} 关），错在第 ${input.length} 步，正确颜色是「${label}」。`,
                label: '再来一次',
                onAction: () => start(),
            });
        };

        const start = () => {
            clearTimers();
            overlay.hide();
            pattern = [];
            input = [];
            level = 0;
            clicks = 0;
            started = true;
            sequence.replaceChildren();
            startButton.textContent = '进行中…';
            startButton.disabled = true;
            startButton.classList.add('opacity-50');
            nextLevel();
        };

        return () => {
            started = false;
            clearTimers();
        };
    },
};
