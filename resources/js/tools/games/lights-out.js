/**
 * 关灯游戏 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的全部规则：三档难度 3×3 / 5×5 / 7×7；点一格会同时翻转自己与上下左右；
 * 题目生成方式也照搬原文（随机按 n²~n²+2n 次、全灭时补按一次保证有解），并把步数记录为最佳成绩。
 */

import { createBar, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const LEVELS = {
    3: { label: '简单 3×3' },
    5: { label: '中等 5×5' },
    7: { label: '困难 7×7' },
};

/** 与原实现一致：翻转自己与上下左右四格 */
const DIRECTIONS = [[0, 0], [-1, 0], [1, 0], [0, -1], [0, 1]];

const STYLES = `
.g-lights-out-board {
    display: grid;
    gap: 0.4rem;
    width: 100%;
    max-width: 22rem;
}
.g-lights-out-cell {
    aspect-ratio: 1 / 1;
    border: 1px solid var(--color-slate-300);
    border-radius: 0.7rem;
    background: var(--color-slate-200);
    cursor: pointer;
    transition: background-color 0.15s ease, box-shadow 0.15s ease, transform 0.1s ease;
}
.g-lights-out-cell.is-on {
    background: #fbbf24;
    box-shadow: 0 0 12px rgb(251 191 36 / 0.6);
    border-color: #f59e0b;
}
.g-lights-out-cell:active {
    transform: scale(0.95);
}
`;

export default {
    id: 'lights-out',
    name: '关灯游戏',
    desc: '点一格会翻转它和上下左右的灯，把所有灯关掉即获胜。',
    tags: ['解谜', '鼠标 / 触控'],
    how: [
        '棋盘上亮起的方块代表「开着的灯」，点一下会翻转它自己和上下左右相邻的灯',
        '目标是把所有灯都熄灭，步数越少成绩越好',
        '可选 3×3、5×5、7×7 三档难度，题目一定是可解的（由随机按亮反推得到）',
    ],

    mount(root) {
        useGameStyles('lights-out', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['moves', '步数', 0],
            ['best', '最少步数', readBest('lights-out:5') || '—'],
        ]);

        const levelSelect = document.createElement('select');
        levelSelect.className = 'rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600';
        Object.entries(LEVELS).forEach(([size, config]) => {
            const option = document.createElement('option');
            option.value = size;
            option.textContent = config.label;
            levelSelect.append(option);
        });
        levelSelect.value = '5';
        bar.actions.append(levelSelect);
        bar.button('重新开局', () => reset(), { primary: true });
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'g-lights-out-board';
        stage.append(board);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点亮着的方块，把它们全部关掉';
        stage.append(status);

        const overlay = createOverlay(stage);

        let size = 5;
        let grid = [];
        let moves = 0;
        let won = false;

        const emptyGrid = (n) => Array.from({ length: n }, () => new Array(n).fill(0));

        const toggleAt = (target, row, column) => {
            DIRECTIONS.forEach(([dr, dc]) => {
                const r = row + dr;
                const c = column + dc;

                if (r >= 0 && r < target.length && c >= 0 && c < target.length) {
                    target[r][c] ^= 1;
                }
            });
        };

        /** 与原实现一致：先随意点若干次生成灯面，所以必定可解 */
        const generate = (n) => {
            const next = emptyGrid(n);
            const presses = n * n + Math.floor(Math.random() * n * 2);

            for (let index = 0; index < presses; index++) {
                toggleAt(next, Math.floor(Math.random() * n), Math.floor(Math.random() * n));
            }

            if (next.every((row) => row.every((value) => value === 0))) {
                toggleAt(next, 0, 0);
            }

            return next;
        };

        const paint = () => {
            bar.set('moves', moves);
            board.replaceChildren();

            for (let row = 0; row < size; row++) {
                for (let column = 0; column < size; column++) {
                    const cell = document.createElement('button');
                    cell.type = 'button';
                    cell.className = `g-lights-out-cell${grid[row][column] ? ' is-on' : ''}`;
                    cell.setAttribute('aria-label', `第 ${row + 1} 行第 ${column + 1} 列`);
                    cell.addEventListener('click', () => press(row, column));
                    board.append(cell);
                }
            }
        };

        const press = (row, column) => {
            if (won) {
                return;
            }

            toggleAt(grid, row, column);
            moves += 1;
            paint();

            if (grid.every((line) => line.every((value) => value === 0))) {
                won = true;
                const best = saveBest(`lights-out:${size}`, moves);
                bar.set('best', best);
                status.textContent = '全部关灯完成！';

                overlay.show({
                    heading: '全部关灯 🎉',
                    message: `用了 ${moves} 步，${LEVELS[size].label} 的最少步数记录是 ${best} 步。`,
                    label: '再来一局',
                    onAction: () => reset(),
                });
            }
        };

        const reset = () => {
            size = Number(levelSelect.value) || 5;
            grid = generate(size);
            moves = 0;
            won = false;
            board.style.gridTemplateColumns = `repeat(${size}, minmax(0, 1fr))`;
            bar.set('best', readBest(`lights-out:${size}`) || '—');
            status.textContent = `${LEVELS[size].label}：点亮着的方块，把它们全部关掉`;
            overlay.hide();
            paint();
        };

        levelSelect.addEventListener('change', () => reset());
        reset();

        return () => {};
    },
};
