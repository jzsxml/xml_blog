/**
 * 数织 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留了原实现的三档棋盘（简单 5×5、中等 10×10、困难 15×15）与全部手工题面，
 * 以及「从解反推行列提示数字」「左键涂黑、右键 / 长按标 ✕」「提示按钮只能补一格正确答案」
 * 「涂黑数达标且与答案一致才算通关」「同一难度内不重复出题」等规则；
 * 界面按本站样式重绘（提示数字用同一套网格排版），并补上进度与计时。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

const EMPTY = 0;
const FILL = 1;
const MARK = 2;

const LEVELS = {
    easy: { size: 5, hint: true, label: '简单 5×5' },
    medium: { size: 10, hint: false, label: '中等 10×10' },
    hard: { size: 15, hint: false, label: '困难 15×15' },
};

/** 题面：1 表示要涂黑，按行写成字符串（与原实现的手工图案一致） */
const PUZZLES = {
    easy: [
        ['01010', '11111', '11111', '01110', '00100'],
        ['00100', '00100', '11111', '00100', '00100'],
        ['11111', '10001', '10101', '10001', '11111'],
        ['00100', '01110', '11111', '00100', '00100'],
    ],
    medium: [
        ['0000110000', '0001111000', '0011111100', '0111111110', '1111111111', '1100110011', '1100110011', '1111111111', '1111001111', '1111001111'],
        ['0000110000', '0001111000', '0011111100', '0001111000', '0011111100', '0111111110', '0011111100', '0000110000', '0000110000', '0001111000'],
        ['1000000001', '1100000011', '0111111110', '0101111010', '0111111110', '0110110110', '0111001110', '0011111100', '0001001000', '0011001100'],
        ['0000110000', '0001001000', '0000110000', '0000110000', '0000110000', '1000110001', '1100110011', '0110110110', '0011111100', '0001111000'],
    ],
    hard: [
        ['000000010000000', '000000110000000', '000001110000000', '000011110000000', '000111110000000', '001111110000000', '011111110000000', '111111110000000', '000000010000000', '000000010000000', '011111111111110', '111111111111111', '011111111111110', '001111111111100', '000000000000000'],
        ['000000111000000', '000001111100000', '000011111110000', '000111011111000', '001111111111100', '011111111111110', '111111111111101', '111111111111001', '011111111111110', '001111111111100', '000111111111000', '000011111110000', '000001111100000', '000000111000000', '000000010000000'],
        ['101000000000101', '111000000000111', '111111111111111', '111111111111111', '100110010011001', '100110010011001', '111111111111111', '111111111111111', '110011111110011', '110011111110011', '111111111111111', '111110000011111', '111110000011111', '111110000011111', '111111111111111'],
        ['000011111110000', '000111111111000', '001111111111100', '011100111001110', '111100111001111', '111111111111111', '111111111111111', '111111111111111', '111000000000111', '111100000001111', '111110000011111', '011111111111110', '001111111111100', '000111111111000', '000011111110000'],
    ],
};

const STYLES = `
.g-nonogram-layout {
    display: grid;
    gap: 2px;
    width: 100%;
    max-width: 30rem;
    align-items: end;
}
.g-nonogram-clue {
    display: flex;
    gap: 0.3rem;
    align-items: center;
    justify-content: flex-end;
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--color-slate-500);
}
.g-nonogram-clue.is-col {
    flex-direction: column;
    justify-content: flex-end;
    min-height: 3.5rem;
}
.g-nonogram-clue.is-done {
    color: var(--color-slate-300);
}
.g-nonogram-clue span.is-hit {
    color: #4f46e5;
}
.g-nonogram-cell {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    border: 0;
    border-radius: 2px;
    background: var(--color-slate-100);
    font-size: 0.75rem;
    color: var(--color-slate-400);
    cursor: pointer;
    user-select: none;
}
.g-nonogram-cell.is-fill {
    background: #4338ca;
}
.g-nonogram-cell.is-mark {
    background: var(--color-slate-200);
}
.g-nonogram-cell.is-hint {
    animation: g-nonogram-hint 0.6s ease;
}
@keyframes g-nonogram-hint {
    0% { box-shadow: 0 0 0 0 rgb(99 102 241 / 0.9); }
    100% { box-shadow: 0 0 0 12px rgb(99 102 241 / 0); }
}
`;

export default {
    id: 'nonogram',
    name: '数织',
    desc: '根据行列数字涂黑格子，最终拼出隐藏的图案。',
    tags: ['解谜', '鼠标 / 触控'],
    how: [
        '每行、每列左侧与上方的数字表示该行 / 列中连续涂黑块的长度，按顺序对应',
        '左键（触屏点按）涂黑格子，右键（触屏长按）标记为 ✕ 表示确定不涂',
        '涂黑数量与答案完全一致即通关；简单难度可以用「提示」自动补一格正确答案',
    ],

    mount(root) {
        useGameStyles('nonogram', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['level', '难度', LEVELS.easy.label],
            ['progress', '涂黑进度', '0 / 0'],
            ['time', '用时', '0:00'],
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

        const hintButton = bar.button('提示', () => hint());
        bar.button('换一题', () => reset(), { primary: true });
        stage.append(bar.element);

        const layout = document.createElement('div');
        layout.className = 'g-nonogram-layout';
        stage.append(layout);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '左键涂黑，右键 / 长按标 ✕';
        stage.append(status);

        const overlay = createOverlay(stage);

        let level = 'easy';
        let config = LEVELS.easy;
        let size = 5;
        let solution = [];
        let grid = [];
        let rowClues = [];
        let colClues = [];
        let solved = false;
        let startedAt = 0;
        let timer = null;
        let longPressTimer = null;
        let elapsedText = '0:00';
        const used = { easy: [], medium: [], hard: [] };
        const cellElements = [];

        /** 把一行 0/1 转成连续块的长度（与原实现的 runsFromLine 一致） */
        const runsFromLine = (line) => {
            const runs = [];
            let count = 0;

            line.forEach((value) => {
                if (value === 1) {
                    count += 1;
                } else if (count > 0) {
                    runs.push(count);
                    count = 0;
                }
            });

            if (count > 0) {
                runs.push(count);
            }

            return runs.length === 0 ? [0] : runs;
        };

        const cluesFromSolution = () => {
            rowClues = solution.map((line) => runsFromLine(line));
            colClues = [];

            for (let column = 0; column < size; column++) {
                colClues.push(runsFromLine(solution.map((line) => line[column])));
            }
        };

        const totalFill = () => solution.flat().filter((value) => value === 1).length;

        const filledCount = () => grid.flat().filter((value) => value === FILL).length;

        const clueDone = (clues, line) => {
            const runs = runsFromLine(line.map((value) => (value === FILL ? 1 : 0)));

            return runs.join(',') === clues.join(',');
        };

        const paintClues = () => {
            layout.querySelectorAll('[data-clue]').forEach((element) => {
                const type = element.dataset.clue;
                const index = Number(element.dataset.index);

                if (type === 'row') {
                    element.classList.toggle('is-done', clueDone(rowClues[index], grid[index]));
                } else {
                    const line = grid.map((row) => row[index]);
                    element.classList.toggle('is-done', clueDone(colClues[index], line));
                }
            });
        };

        const paintCell = (row, column) => {
            const value = grid[row][column];
            const cell = cellElements[row * size + column];

            cell.textContent = value === MARK ? '✕' : '';
            cell.classList.toggle('is-fill', value === FILL);
            cell.classList.toggle('is-mark', value === MARK);
            cell.setAttribute('aria-label', `${row + 1} 行 ${column + 1} 列`);
        };

        const paintProgress = () => {
            const target = totalFill();
            const filled = filledCount();
            bar.set('progress', `${filled} / ${target}`);

            return { filled, target };
        };

        const checkWin = () => {
            const { filled, target } = paintProgress();

            if (filled !== target) {
                return;
            }

            const match = solution.every((line, row) => line.every((value, column) => (
                (value === 1) === (grid[row][column] === FILL)
            )));

            if (! match) {
                status.textContent = '涂黑数量和答案一样，但位置不对，再检查一下提示数字';
                status.className = 'text-sm text-amber-600';

                return;
            }

            solved = true;
            window.clearInterval(timer);
            timer = null;
            status.className = 'text-sm text-emerald-600';
            status.textContent = '图案完成！';

            overlay.show({
                heading: '图案浮现 🎉',
                message: `${config.label} 完成，用时 ${elapsedText}。`,
                label: '换一题',
                onAction: () => reset(),
            });
        };

        const setCell = (row, column, value) => {
            if (solved) {
                return;
            }

            grid[row][column] = value;
            paintCell(row, column);
            paintClues();
            paintProgress();
        };

        const toggleFill = (row, column) => {
            const current = grid[row][column];
            setCell(row, column, current === FILL ? EMPTY : FILL);
            checkWin();
        };

        const toggleMark = (row, column) => {
            const current = grid[row][column];
            setCell(row, column, current === MARK ? EMPTY : MARK);
        };

        /** 提示：随机补一格应该是涂黑的位置（仅简单难度开放） */
        const hint = () => {
            if (solved || ! config.hint) {
                return;
            }

            const candidates = [];

            solution.forEach((line, row) => line.forEach((value, column) => {
                if (value === 1 && grid[row][column] !== FILL) {
                    candidates.push([row, column]);
                }
            }));

            if (candidates.length === 0) {
                status.textContent = '已经没有需要补的格子了';

                return;
            }

            const [row, column] = candidates[Math.floor(Math.random() * candidates.length)];
            const cell = cellElements[row * size + column];

            cell.classList.add('is-hint');
            window.setTimeout(() => cell.classList.remove('is-hint'), 700);
            setCell(row, column, FILL);
            checkWin();
        };

        const build = () => {
            const maxRowClues = Math.max(...rowClues.map((clues) => clues.length));
            const maxColClues = Math.max(...colClues.map((clues) => clues.length));

            layout.style.gridTemplateColumns = `minmax(3rem, auto) repeat(${size}, minmax(0, 1fr))`;
            layout.replaceChildren();

            const corner = document.createElement('div');
            layout.append(corner);

            colClues.forEach((clues, index) => {
                const box = document.createElement('div');
                box.className = 'g-nonogram-clue is-col';
                box.dataset.clue = 'col';
                box.dataset.index = String(index);

                // 顶部提示数字按「从上到下」排列，用空行补足高度对齐
                for (let pad = 0; pad < maxColClues - clues.length; pad++) {
                    const spacer = document.createElement('span');
                    spacer.textContent = '';
                    box.append(spacer);
                }

                clues.forEach((value) => {
                    const span = document.createElement('span');
                    span.textContent = String(value);
                    box.append(span);
                });

                layout.append(box);
            });

            for (let row = 0; row < size; row++) {
                const clueBox = document.createElement('div');
                clueBox.className = 'g-nonogram-clue';
                clueBox.dataset.clue = 'row';
                clueBox.dataset.index = String(row);
                clueBox.textContent = rowClues[row].join('  ');
                layout.append(clueBox);

                for (let column = 0; column < size; column++) {
                    const cell = document.createElement('button');
                    cell.type = 'button';
                    cell.className = 'g-nonogram-cell';

                    cell.addEventListener('click', () => toggleFill(row, column));
                    cell.addEventListener('contextmenu', (event) => {
                        event.preventDefault();
                        toggleMark(row, column);
                    });
                    cell.addEventListener('touchstart', () => {
                        longPressTimer = window.setTimeout(() => toggleMark(row, column), 400);
                    }, { passive: true });
                    ['touchend', 'touchmove', 'touchcancel'].forEach((type) => {
                        cell.addEventListener(type, () => window.clearTimeout(longPressTimer), { passive: true });
                    });

                    layout.append(cell);
                    cellElements[row * size + column] = cell;
                }
            }
        };

        const pickPuzzle = () => {
            const bank = PUZZLES[level];

            if (used[level].length >= bank.length) {
                used[level] = [];
            }

            const remaining = bank.map((_, index) => index).filter((index) => ! used[level].includes(index));
            const index = remaining[Math.floor(Math.random() * remaining.length)];
            used[level].push(index);

            return bank[index];
        };

        const reset = () => {
            window.clearInterval(timer);
            level = levelSelect.value;
            config = LEVELS[level];
            size = config.size;

            const puzzle = pickPuzzle();
            solution = puzzle.map((line) => line.split('').map(Number));
            grid = Array.from({ length: size }, () => new Array(size).fill(EMPTY));
            solved = false;
            cellElements.length = 0;

            cluesFromSolution();
            build();
            paintClues();
            paintProgress();
            overlay.hide();

            hintButton.disabled = ! config.hint;
            hintButton.classList.toggle('opacity-50', ! config.hint);
            bar.set('level', config.label);
            bar.set('time', '0:00');
            status.className = 'text-sm text-slate-500';
            status.textContent = config.hint ? '左键涂黑，右键 / 长按标 ✕，卡住了可以用「提示」' : '左键涂黑，右键 / 长按标 ✕';

            startedAt = Date.now();
            elapsedText = '0:00';
            timer = window.setInterval(() => {
                const seconds = Math.floor((Date.now() - startedAt) / 1000);
                elapsedText = `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
                bar.set('time', elapsedText);
            }, 1000);
        };

        levelSelect.addEventListener('change', () => reset());
        reset();

        return () => {
            window.clearInterval(timer);
            window.clearTimeout(longPressTimer);
        };
    },
};
