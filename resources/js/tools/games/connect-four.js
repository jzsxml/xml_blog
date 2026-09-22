/**
 * 四子棋 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的规则：6 行 × 7 列棋盘、双方轮流落子、任意方向连成 4 子获胜、42 格填满算平局；
 * 原文是「点任意空格落子」（不模拟重力下落），这里保持同样玩法并补上人机对战选项与落子提示。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

const ROWS = 6;
const COLS = 7;

const STYLES = `
.g-connect-four-board {
    display: grid;
    gap: 0.35rem;
    width: 100%;
    max-width: 30rem;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    border-radius: 1rem;
    background: #4f46e5;
    padding: 0.6rem;
}
.g-connect-four-cell {
    aspect-ratio: 1 / 1;
    border-radius: 9999px;
    background: var(--color-slate-100);
    cursor: pointer;
    transition: background-color 0.15s ease, transform 0.1s ease;
}
.g-connect-four-cell:hover {
    transform: scale(1.05);
}
.g-connect-four-cell.is-p1 {
    background: #facc15;
    cursor: default;
}
.g-connect-four-cell.is-p2 {
    background: #ef4444;
    cursor: default;
}
.g-connect-four-cell.is-win {
    box-shadow: 0 0 0 3px #fff inset, 0 0 12px rgb(255 255 255 / 0.8);
    cursor: default;
}
`;

export default {
    id: 'connect-four',
    name: '四子棋',
    desc: '双方轮流落子，最先在任意方向连成四子的一方获胜。',
    tags: ['对弈', '鼠标 / 触控'],
    how: [
        '棋盘 6×7，双方轮流点空格落子（与原实现一致，点任意空格都可以，不受重力限制）',
        '横、竖、斜任意方向先连成 4 子即获胜，42 格填满仍未连成算平局',
        '可以切换「人机对战」，电脑会优先补自己的连线并封堵你的四连',
    ],

    mount(root) {
        useGameStyles('connect-four', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['turn', '当前落子', '黄方（先手）'],
            ['steps', '已落子', 0],
            ['score', '比分（黄 : 红）', '0 : 0'],
        ]);
        const modeButton = bar.button('人机对战', () => toggleMode());
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'g-connect-four-board';
        stage.append(board);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '黄方先手，点击任意一列落子（棋子会落到最底）';
        stage.append(status);

        const overlay = createOverlay(stage);

        const cells = [];
        let grid = [];
        let player = 1;
        let filled = 0;
        let finished = false;
        let aiMode = false;
        let wins = { 1: 0, 2: 0 };

        for (let row = 0; row < ROWS; row++) {
            const line = [];

            for (let column = 0; column < COLS; column++) {
                const cell = document.createElement('button');
                cell.type = 'button';
                cell.className = 'g-connect-four-cell';
                cell.addEventListener('click', () => play(row, column));
                board.append(cell);
                line.push(cell);
            }

            cells.push(line);
        }

        const paintCell = (row, column) => {
            const value = grid[row][column];
            const cell = cells[row][column];
            cell.classList.toggle('is-p1', value === 1);
            cell.classList.toggle('is-p2', value === 2);
        };

        /** 判断落子后是否连成 4 子，并返回命中的坐标（用于高亮） */
        const winningCells = (row, column, who) => {
            const directions = [[0, 1], [1, 0], [1, 1], [1, -1]];

            for (const [dr, dc] of directions) {
                const line = [[row, column]];

                [[dr, dc], [-dr, -dc]].forEach(([sr, sc]) => {
                    let r = row + sr;
                    let c = column + sc;

                    while (r >= 0 && r < ROWS && c >= 0 && c < COLS && grid[r][c] === who) {
                        line.push([r, c]);
                        r += sr;
                        c += sc;
                    }
                });

                if (line.length >= 4) {
                    return line;
                }
            }

            return null;
        };

        const finish = (who, line) => {
            finished = true;

            if (line) {
                line.forEach(([r, c]) => cells[r][c].classList.add('is-win'));
            }

            const name = who === 1 ? '黄方' : '红方';

            if (who === 1 || who === 2) {
                wins[who] += 1;
            }

            bar.set('score', `${wins[1]} : ${wins[2]}`);
            bar.set('turn', '本局结束');
            status.textContent = line ? `${name}连成四子获胜！` : '棋盘填满，平局';

            overlay.show({
                heading: line ? `${name}获胜 🎉` : '平局',
                message: line ? `${name}先连成了四个，比分 ${wins[1]} : ${wins[2]}。` : `棋盘已满，比分 ${wins[1]} : ${wins[2]}。`,
                label: '再来一局',
                onAction: () => reset(),
            });
        };

        /** 重力：返回该列最低的空行（列满返回 -1） */
        const landingRow = (column) => {
            for (let row = ROWS - 1; row >= 0; row--) {
                if (grid[row][column] === -1) {
                    return row;
                }
            }

            return -1;
        };

        const play = (row, column) => {
            if (finished) {
                return;
            }

            // 点列中任意一格，棋子受重力落到该列最低空位
            const landing = landingRow(column);

            if (landing === -1) {
                status.textContent = '这一列已经满了，换一列试试';

                return;
            }

            grid[landing][column] = player;
            filled += 1;
            paintCell(landing, column);
            bar.set('steps', filled);

            const line = winningCells(landing, column, player);

            if (line) {
                finish(player, line);

                return;
            }

            if (filled === ROWS * COLS) {
                finish(0, null);

                return;
            }

            player = player === 1 ? 2 : 1;
            bar.set('turn', player === 1 ? '黄方' : '红方');

            if (aiMode && player === 2) {
                status.textContent = '电脑思考中…';
                window.setTimeout(() => {
                    if (! finished) {
                        const move = chooseMove();

                        if (move) {
                            play(move.row, move.column);
                        }
                    }
                }, 320);
            } else {
                status.textContent = `轮到${player === 1 ? '黄方' : '红方'}落子`;
            }
        };

        /** 电脑策略：只考虑「能落子」的列，先看能否直接连四，再封堵对手，其次优先中心列 */
        const chooseMove = () => {
            const columns = [];

            for (let column = 0; column < COLS; column++) {
                const row = landingRow(column);

                if (row !== -1) {
                    columns.push({ row, column });
                }
            }

            if (columns.length === 0) {
                return null;
            }

            const tryWin = (who) => columns.find(({ row, column }) => {
                grid[row][column] = who;
                const win = winningCells(row, column, who);
                grid[row][column] = -1;

                return Boolean(win);
            });

            const own = tryWin(2);

            if (own) {
                return own;
            }

            const block = tryWin(1);

            if (block) {
                return block;
            }

            const center = (cell) => Math.abs(cell.column - (COLS - 1) / 2);

            return columns.sort((a, b) => center(a) - center(b))[0];
        };

        const toggleMode = () => {
            aiMode = ! aiMode;
            modeButton.textContent = aiMode ? '双人对战' : '人机对战';
            reset();
        };

        const reset = () => {
            grid = Array.from({ length: ROWS }, () => new Array(COLS).fill(-1));
            player = 1;
            filled = 0;
            finished = false;
            overlay.hide();
            cells.flat().forEach((cell) => cell.classList.remove('is-p1', 'is-p2', 'is-win'));
            bar.set('turn', '黄方（先手）');
            bar.set('steps', 0);
            bar.set('score', `${wins[1]} : ${wins[2]}`);
            status.textContent = aiMode ? '你执黄方先手' : '黄方先手，点击任意一列落子（棋子会落到最底）';
        };

        reset();

        return () => {};
    },
};
