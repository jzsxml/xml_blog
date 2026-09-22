/**
 * 数字华容道 —— 移植自 he-is-talta/html-css-javascript-games（MIT）。
 *
 * 保留原实现的打乱与判定：3×3 / 4×4 / 5×5 三档，分别做 300 / 800 / 1500 次合法移动打乱
 * （保证一定可解），点击与空格相邻的方块即滑动，复原顺序即获胜。
 * 相对原实现：原版用 picsum.photos 的在线图片切片做拼图（离线不可用），这里换成数字与渐变色块。
 */

import { createBar, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const LEVELS = {
    3: { label: '简单 3×3', shuffle: 300 },
    4: { label: '中等 4×4', shuffle: 800 },
    5: { label: '困难 5×5', shuffle: 1500 },
};

const STYLES = `
.g-sliding-puzzle-board {
    display: grid;
    gap: 0.35rem;
    width: 100%;
    max-width: 24rem;
}
.g-sliding-puzzle-tile {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    border: 0;
    border-radius: 0.7rem;
    background: linear-gradient(145deg, #6366f1, #8b5cf6);
    font-size: clamp(0.95rem, 4vw, 1.4rem);
    font-weight: 700;
    color: #fff;
    cursor: pointer;
    box-shadow: 0 3px 8px rgb(79 70 229 / 0.25);
    transition: transform 0.1s ease;
}
.g-sliding-puzzle-tile:active {
    transform: scale(0.95);
}
.g-sliding-puzzle-tile.is-empty {
    background: var(--color-slate-100);
    box-shadow: none;
    cursor: default;
}
.g-sliding-puzzle-tile.is-right {
    background: linear-gradient(145deg, #10b981, #059669);
}
`;

export default {
    id: 'sliding-puzzle',
    name: '数字华容道',
    desc: '滑动方块把数字按顺序排好，右下角留空。',
    tags: ['解谜', '鼠标 / 触控'],
    how: [
        '点与空格相邻的方块即可把它滑进空格，只有相邻的方块能移动',
        '把数字按 1、2、3…的顺序排好（右下角为空格）即获胜',
        '三档难度 3×3 / 4×4 / 5×5，打乱方式是对已复原的局面做随机合法移动，所以一定可解',
    ],

    mount(root) {
        useGameStyles('sliding-puzzle', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['moves', '步数', 0],
            ['best', '最少步数', readBest('sliding-puzzle:4') || '—'],
        ]);

        const levelSelect = document.createElement('select');
        levelSelect.className = 'rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600';
        Object.entries(LEVELS).forEach(([size, config]) => {
            const option = document.createElement('option');
            option.value = size;
            option.textContent = config.label;
            levelSelect.append(option);
        });
        levelSelect.value = '4';
        bar.actions.append(levelSelect);
        bar.button('重新打乱', () => reset(), { primary: true });
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'g-sliding-puzzle-board';
        stage.append(board);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点空格旁边的方块开始滑动';
        stage.append(status);

        const overlay = createOverlay(stage);

        let size = 4;
        let grid = [];
        let empty = 0;
        let moves = 0;
        let finished = false;

        const neighbors = (index) => {
            const row = Math.floor(index / size);
            const column = index % size;
            const list = [];

            if (row > 0) {
                list.push(index - size);
            }

            if (row < size - 1) {
                list.push(index + size);
            }

            if (column > 0) {
                list.push(index - 1);
            }

            if (column < size - 1) {
                list.push(index + 1);
            }

            return list;
        };

        /** 对复原状态做随机合法移动来打乱（与原实现一致，保证可解） */
        const shuffle = () => {
            const total = size * size;
            const next = [];

            for (let value = 1; value < total; value++) {
                next.push(value);
            }

            next.push(0);
            let emptyIndex = total - 1;
            const steps = LEVELS[size].shuffle;

            for (let index = 0; index < steps; index++) {
                const options = neighborsFor(size, emptyIndex);
                const target = options[Math.floor(Math.random() * options.length)];
                [next[emptyIndex], next[target]] = [next[target], next[emptyIndex]];
                emptyIndex = target;
            }

            return { grid: next, emptyIndex };
        };

        const neighborsFor = (n, index) => {
            const row = Math.floor(index / n);
            const column = index % n;
            const list = [];

            if (row > 0) {
                list.push(index - n);
            }

            if (row < n - 1) {
                list.push(index + n);
            }

            if (column > 0) {
                list.push(index - 1);
            }

            if (column < n - 1) {
                list.push(index + 1);
            }

            return list;
        };

        const isSolved = () => {
            for (let index = 0; index < grid.length - 1; index++) {
                if (grid[index] !== index + 1) {
                    return false;
                }
            }

            return grid[grid.length - 1] === 0;
        };

        const paint = () => {
            bar.set('moves', moves);
            board.replaceChildren();

            grid.forEach((value, index) => {
                const tile = document.createElement('button');
                tile.type = 'button';
                tile.className = `g-sliding-puzzle-tile${value === 0 ? ' is-empty' : ''}${value === index + 1 ? ' is-right' : ''}`;
                tile.textContent = value === 0 ? '' : String(value);
                tile.disabled = value === 0;

                if (value !== 0) {
                    tile.addEventListener('click', () => move(index));
                }

                board.append(tile);
            });
        };

        const move = (index) => {
            if (finished || ! neighbors(empty).includes(index)) {
                return;
            }

            [grid[empty], grid[index]] = [grid[index], grid[empty]];
            empty = index;
            moves += 1;

            if (moves % 8 === 0 || isSolved()) {
                paint();
            } else {
                bar.set('moves', moves);
                const tiles = [...board.children];

                tiles.forEach((tile, position) => {
                    const value = grid[position];
                    tile.className = `g-sliding-puzzle-tile${value === 0 ? ' is-empty' : ''}${value === position + 1 ? ' is-right' : ''}`;
                    tile.textContent = value === 0 ? '' : String(value);
                });
            }

            if (isSolved()) {
                finished = true;
                const key = `sliding-puzzle:${size}`;
                const best = readBest(key);
                const isBest = best === 0 || moves < best;
                saveBest(key, moves);
                bar.set('best', isBest ? moves : best);
                status.textContent = `复原完成，用了 ${moves} 步`;

                overlay.show({
                    heading: '复原完成 🎉',
                    message: isBest ? `用了 ${moves} 步，刷新了最少步数记录！` : `用了 ${moves} 步，最少步数记录是 ${best} 步。`,
                    label: '再来一局',
                    onAction: () => reset(),
                });
            }
        };

        const reset = () => {
            size = Number(levelSelect.value) || 4;
            const shuffled = shuffle();
            grid = shuffled.grid;
            empty = shuffled.emptyIndex;
            moves = 0;
            finished = false;
            board.style.gridTemplateColumns = `repeat(${size}, minmax(0, 1fr))`;
            bar.set('best', readBest(`sliding-puzzle:${size}`) || '—');
            status.textContent = `${LEVELS[size].label}：把数字按顺序排好，右下角留空`;
            overlay.hide();
            paint();
        };

        levelSelect.addEventListener('change', () => reset());
        reset();

        return () => {};
    },
};
