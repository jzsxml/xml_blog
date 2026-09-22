/**
 * 接住表情 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的规则：10 个格子里每 500ms 随机亮起一个表情、点到正确格子加 1 分、60 秒倒计时。
 * 修正了原实现的越界取值（`squares[Math.floor(Math.random() * 9) + 1]` 实际只会取到第 2-10 格，
 * 第 1 格永远不会亮），并把结束时的 alert 换成页内遮罩与最高分记录。
 */

import { createBar, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const SIZE = 10;
const ROUND_MS = 60000;
const EMOJI = ['🐹', '🐰', '🐻', '🐼', '🦊', '🐨', '🐸', '🐵', '🦄', '🐷'];

const STYLES = `
.g-emoji-catcher-grid {
    display: grid;
    width: 100%;
    max-width: 26rem;
    grid-template-columns: repeat(5, 1fr);
    gap: 0.5rem;
}
.g-emoji-catcher-square {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    border: 1px solid var(--color-slate-200);
    border-radius: 0.85rem;
    background: var(--color-white);
    font-size: clamp(1.25rem, 6vw, 1.75rem);
    cursor: pointer;
    transition: background-color 0.1s ease, transform 0.1s ease;
}
.g-emoji-catcher-square:hover {
    background: var(--color-slate-50);
}
.g-emoji-catcher-square.is-target {
    background: var(--color-indigo-50);
    box-shadow: inset 0 0 0 2px #6366f1;
}
.g-emoji-catcher-square.is-miss {
    background: var(--color-rose-50);
}
`;

export default {
    id: 'emoji-catcher',
    name: '接住表情',
    desc: '60 秒内在 10 个格子里点中随机出现的表情。',
    tags: ['反应', '鼠标 / 触控'],
    how: [
        '开始后表情会每 0.5 秒在 10 个格子里随机亮起一个',
        '点中亮起的格子得 1 分，点空不扣分但会记录失误',
        '限时 60 秒，结束后显示命中率并记录最高分',
    ],

    mount(root) {
        useGameStyles('emoji-catcher', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['left', '剩余', `${ROUND_MS / 1000} 秒`],
            ['best', '最高分', readBest('emoji-catcher')],
        ]);
        const startButton = bar.button('开始', () => start(), { primary: true });
        stage.append(bar.element);

        const grid = document.createElement('div');
        grid.className = 'g-emoji-catcher-grid';
        stage.append(grid);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点「开始」，看到表情就点它所在的格子';
        stage.append(status);

        const overlay = createOverlay(stage);

        const squares = [];

        for (let index = 0; index < SIZE; index++) {
            const square = document.createElement('button');
            square.type = 'button';
            square.className = 'g-emoji-catcher-square';
            square.dataset.index = String(index);
            square.addEventListener('pointerdown', () => hit(square));
            grid.append(square);
            squares.push(square);
        }

        let playing = false;
        let score = 0;
        let hits = 0;
        let misses = 0;
        let target = null;
        let moveTimer = null;
        let countdownTimer = null;
        let endsAt = 0;

        const clearTarget = () => {
            squares.forEach((square) => {
                square.classList.remove('is-target', 'is-miss');
                square.textContent = '';
            });
            target = null;
        };

        /** 每 500ms 换一个格子亮起（与原实现同频） */
        const moveEmoji = () => {
            if (! playing) {
                return;
            }

            clearTarget();

            const index = Math.floor(Math.random() * SIZE);
            const square = squares[index];
            square.textContent = EMOJI[Math.floor(Math.random() * EMOJI.length)];
            square.classList.add('is-target');
            target = index;
        };

        const hit = (square) => {
            if (! playing) {
                return;
            }

            if (Number(square.dataset.index) === target) {
                score += 1;
                hits += 1;
                bar.set('score', score);
                bar.set('best', saveBest('emoji-catcher', score));
                clearTarget();
            } else {
                misses += 1;
                square.classList.add('is-miss');
                window.setTimeout(() => square.classList.remove('is-miss'), 160);
            }
        };

        const start = () => {
            window.clearInterval(moveTimer);
            window.clearInterval(countdownTimer);
            overlay.hide();
            clearTarget();

            playing = true;
            score = 0;
            hits = 0;
            misses = 0;
            endsAt = Date.now() + ROUND_MS;
            bar.set('score', 0);
            bar.set('left', `${ROUND_MS / 1000} 秒`);
            status.textContent = '开始了！点中亮起的表情';
            startButton.disabled = true;
            startButton.classList.add('opacity-50');
            startButton.textContent = '进行中…';

            moveTimer = window.setInterval(moveEmoji, 500);
            countdownTimer = window.setInterval(() => {
                const left = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));
                bar.set('left', `${left} 秒`);

                if (Date.now() >= endsAt) {
                    finish();
                }
            }, 250);
        };

        const finish = () => {
            playing = false;
            window.clearInterval(moveTimer);
            window.clearInterval(countdownTimer);
            clearTarget();

            const attempts = hits + misses;
            const accuracy = attempts === 0 ? 0 : Math.round((hits / attempts) * 100);
            const best = saveBest('emoji-catcher', score);

            bar.set('left', '0 秒');
            bar.set('best', best);
            startButton.disabled = false;
            startButton.classList.remove('opacity-50');
            startButton.textContent = '再来一局';
            status.textContent = `本局 ${score} 分，命中率 ${accuracy}%`;

            overlay.show({
                heading: score >= best && score > 0 ? '刷新最高分 🎉' : '时间到',
                message: `得分 ${score}，命中率 ${accuracy}%（失误 ${misses} 次），最高分 ${best}。`,
                label: '再来一局',
                onAction: () => start(),
            });
        };

        return () => {
            playing = false;
            window.clearInterval(moveTimer);
            window.clearInterval(countdownTimer);
        };
    },
};
