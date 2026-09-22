/**
 * 数独 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的三档配置与算法：简单 4×4（只看行与列）、中等 6×6、困难 9×9（都要检查 2×2 / 2×3 / 3×3 宫）；
 * 题目由回溯法随机生成完整解后再挖空到指定提示数（8-10 / 18-22 / 25-28）。
 * 交互同样保留：点格选中、数字键或屏幕数字键盘填数、方向键移动选区、冲突高亮、计时与通关遮罩。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

const LEVELS = {
    easy: { size: 4, boxRows: 2, boxCols: 2, cluesMin: 8, cluesMax: 10, checkBox: false, label: '简单 4×4' },
    medium: { size: 6, boxRows: 2, boxCols: 3, cluesMin: 18, cluesMax: 22, checkBox: true, label: '中等 6×6' },
    hard: { size: 9, boxRows: 3, boxCols: 3, cluesMin: 25, cluesMax: 28, checkBox: true, label: '困难 9×9' },
};

const STYLES = `
.g-sudoku-board {
    display: grid;
    gap: 2px;
    width: 100%;
    max-width: 26rem;
    border-radius: 0.75rem;
    background: var(--color-slate-300);
    padding: 3px;
}
.g-sudoku-cell {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    background: var(--color-white);
    font-size: clamp(0.85rem, 4vw, 1.2rem);
    font-weight: 600;
    color: #4338ca;
    cursor: pointer;
    user-select: none;
}
.g-sudoku-cell.is-given {
    color: var(--color-slate-800);
    background: var(--color-slate-50);
    font-weight: 700;
}
.g-sudoku-cell.is-edge-r {
    margin-right: 2px;
}
.g-sudoku-cell.is-edge-b {
    margin-bottom: 2px;
}
.g-sudoku-cell.is-selected {
    background: #e0e7ff;
    box-shadow: inset 0 0 0 2px #6366f1;
}
.g-sudoku-cell.is-conflict {
    color: #e11d48;
    background: #ffe4e6;
}
.g-sudoku-pad {
    display: grid;
    gap: 0.4rem;
    width: 100%;
    max-width: 20rem;
    grid-template-columns: repeat(5, minmax(0, 1fr));
}
.g-sudoku-pad button {
    padding: 0.55rem 0;
    border-radius: 0.6rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    font-weight: 600;
    color: var(--color-slate-600);
    cursor: pointer;
}
.g-sudoku-pad button:hover {
    background: var(--color-indigo-50);
}
`;

export default {
    id: 'sudoku',
    name: '数独',
    desc: '按行、列与宫格的规则填满数字，三档难度可选。',
    tags: ['解谜', '键盘 / 触控'],
    how: [
        '点任意空格选中，再用键盘数字键或下方数字键盘填入 1-N（N 由棋盘尺寸决定）',
        '行、列（中等与困难还要看宫格）里出现相同数字会标红提醒；方向键可以移动选中的格子',
        '把全部格子填满且无冲突即通关，用时与难度会显示在状态条上',
    ],

    mount(root) {
        useGameStyles('sudoku', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['level', '难度', LEVELS.easy.label],
            ['time', '用时', '0:00'],
            ['empty', '剩余空格', 0],
        ]);

        const levelSelect = document.createElement('select');
        levelSelect.className = 'rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600';
        Object.entries(LEVELS).forEach(([key, config]) => {
            const option = document.createElement('option');
            option.value = key;
            option.textContent = config.label;
            levelSelect.append(option);
        });
        bar.actions.append(levelSelect);
        bar.button('换一题', () => reset(), { primary: true });
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'g-sudoku-board';
        stage.append(board);

        const pad = document.createElement('div');
        pad.className = 'g-sudoku-pad';
        stage.append(pad);

        const overlay = createOverlay(stage);

        let config = LEVELS.easy;
        let size = 4;
        let solution = [];
        let puzzle = [];
        let given = [];
        let values = [];
        let selected = null;
        let startedAt = 0;
        let timer = null;
        let elapsedText = '0:00';
        const cells = [];

        const emptyGrid = (n) => Array.from({ length: n }, () => new Array(n).fill(0));

        const isValid = (grid, row, column, number) => {
            for (let c = 0; c < size; c++) {
                if (grid[row][c] === number) {
                    return false;
                }
            }

            for (let r = 0; r < size; r++) {
                if (grid[r][column] === number) {
                    return false;
                }
            }

            if (config.checkBox) {
                const startRow = Math.floor(row / config.boxRows) * config.boxRows;
                const startCol = Math.floor(column / config.boxCols) * config.boxCols;

                for (let r = startRow; r < startRow + config.boxRows; r++) {
                    for (let c = startCol; c < startCol + config.boxCols; c++) {
                        if (grid[r][c] === number) {
                            return false;
                        }
                    }
                }
            }

            return true;
        };

        /** 与原实现一致的回溯填数（候选顺序随机，因此每次生成的解都不同） */
        const solve = (grid) => {
            for (let row = 0; row < size; row++) {
                for (let column = 0; column < size; column++) {
                    if (grid[row][column] !== 0) {
                        continue;
                    }

                    const candidates = Array.from({ length: size }, (_, index) => index + 1)
                        .sort(() => Math.random() - 0.5);

                    for (const number of candidates) {
                        if (! isValid(grid, row, column, number)) {
                            continue;
                        }

                        grid[row][column] = number;

                        if (solve(grid)) {
                            return true;
                        }

                        grid[row][column] = 0;
                    }

                    return false;
                }
            }

            return true;
        };

        const conflictsAt = (row, column) => {
            const number = values[row][column];

            if (! number) {
                return [];
            }

            const hits = [];

            for (let c = 0; c < size; c++) {
                if (c !== column && values[row][c] === number) {
                    hits.push([row, c]);
                }
            }

            for (let r = 0; r < size; r++) {
                if (r !== row && values[r][column] === number) {
                    hits.push([r, column]);
                }
            }

            if (config.checkBox) {
                const startRow = Math.floor(row / config.boxRows) * config.boxRows;
                const startCol = Math.floor(column / config.boxCols) * config.boxCols;

                for (let r = startRow; r < startRow + config.boxRows; r++) {
                    for (let c = startCol; c < startCol + config.boxCols; c++) {
                        if ((r !== row || c !== column) && values[r][c] === number) {
                            hits.push([r, c]);
                        }
                    }
                }
            }

            return hits;
        };

        const paint = () => {
            let emptyCount = 0;

            for (let row = 0; row < size; row++) {
                for (let column = 0; column < size; column++) {
                    const cell = cells[row * size + column];
                    const value = values[row][column];
                    const isGiven = given[row][column];
                    const conflict = ! isGiven && conflictsAt(row, column).length > 0;

                    cell.textContent = value === 0 ? '' : String(value);
                    cell.classList.toggle('is-given', isGiven);
                    cell.classList.toggle('is-conflict', conflict);
                    cell.classList.toggle('is-selected', Boolean(selected) && selected[0] === row && selected[1] === column);

                    if (value === 0) {
                        emptyCount += 1;
                    }
                }
            }

            bar.set('empty', emptyCount);

            return emptyCount;
        };

        const complete = () => {
            for (let row = 0; row < size; row++) {
                for (let column = 0; column < size; column++) {
                    if (values[row][column] === 0 || conflictsAt(row, column).length > 0) {
                        return false;
                    }
                }
            }

            return true;
        };

        const checkWin = () => {
            if (! complete()) {
                return;
            }

            window.clearInterval(timer);
            timer = null;

            overlay.show({
                heading: '数独完成 🎉',
                message: `${config.label} 用时 ${elapsedText}，换一题继续挑战吧。`,
                label: '换一题',
                onAction: () => reset(),
            });
        };

        const setValue = (row, column, number) => {
            if (finishedCell(row, column)) {
                return;
            }

            values[row][column] = number;
            paint();
            checkWin();
        };

        function finishedCell(row, column) {
            return given[row][column];
        }

        const select = (row, column) => {
            if (given[row][column]) {
                return;
            }

            selected = [row, column];
            paint();
        };

        const buildPad = () => {
            pad.replaceChildren();

            for (let number = 1; number <= size; number++) {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = String(number);
                button.addEventListener('click', () => {
                    if (selected) {
                        setValue(selected[0], selected[1], number);
                    }
                });
                pad.append(button);
            }

            const clear = document.createElement('button');
            clear.type = 'button';
            clear.textContent = '清空';
            clear.addEventListener('click', () => {
                if (selected) {
                    setValue(selected[0], selected[1], 0);
                }
            });
            pad.append(clear);
        };

        const onKeydown = (event) => {
            if (! selected) {
                return;
            }

            const [row, column] = selected;

            if (event.key >= '1' && event.key <= '9') {
                const number = Number(event.key);

                if (number <= size) {
                    event.preventDefault();
                    setValue(row, column, number);
                }

                return;
            }

            if (event.key === 'Backspace' || event.key === 'Delete') {
                event.preventDefault();
                setValue(row, column, 0);

                return;
            }

            const moves = { ArrowUp: [-1, 0], ArrowDown: [1, 0], ArrowLeft: [0, -1], ArrowRight: [0, 1] };
            const move = moves[event.key];

            if (! move) {
                return;
            }

            event.preventDefault();
            let [r, c] = [row + move[0], column + move[1]];

            while (r >= 0 && r < size && c >= 0 && c < size) {
                if (! given[r][c]) {
                    select(r, c);

                    return;
                }

                r += move[0];
                c += move[1];
            }
        };

        const reset = () => {
            window.clearInterval(timer);
            config = LEVELS[levelSelect.value] ?? LEVELS.easy;
            size = config.size;

            solution = emptyGrid(size);
            solve(solution);
            puzzle = solution.map((line) => line.slice());
            given = puzzle.map((line) => line.map(() => false));

            const clues = config.cluesMin + Math.floor(Math.random() * (config.cluesMax - config.cluesMin + 1));
            const positions = [];

            for (let row = 0; row < size; row++) {
                for (let column = 0; column < size; column++) {
                    positions.push([row, column]);
                }
            }

            positions.sort(() => Math.random() - 0.5);
            positions.slice(0, size * size - clues).forEach(([row, column]) => {
                puzzle[row][column] = null;
            });

            values = puzzle.map((line, row) => line.map((value, column) => {
                given[row][column] = value !== null;

                return value ?? 0;
            }));

            selected = null;
            cells.length = 0;
            board.replaceChildren();
            board.style.gridTemplateColumns = `repeat(${size}, minmax(0, 1fr))`;

            for (let row = 0; row < size; row++) {
                for (let column = 0; column < size; column++) {
                    const cell = document.createElement('div');
                    cell.className = 'g-sudoku-cell';

                    if ((column + 1) % config.boxCols === 0 && column + 1 !== size) {
                        cell.classList.add('is-edge-r');
                    }

                    if ((row + 1) % config.boxRows === 0 && row + 1 !== size) {
                        cell.classList.add('is-edge-b');
                    }

                    cell.addEventListener('click', () => select(row, column));
                    board.append(cell);
                    cells.push(cell);
                }
            }

            bar.set('level', config.label);
            bar.set('time', '0:00');
            overlay.hide();
            buildPad();
            paint();

            startedAt = Date.now();
            elapsedText = '0:00';
            timer = window.setInterval(() => {
                const seconds = Math.floor((Date.now() - startedAt) / 1000);
                elapsedText = `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
                bar.set('time', elapsedText);
            }, 1000);
        };

        levelSelect.addEventListener('change', () => reset());
        window.addEventListener('keydown', onKeydown);
        reset();

        return () => {
            window.removeEventListener('keydown', onKeydown);
            window.clearInterval(timer);
        };
    },
};
