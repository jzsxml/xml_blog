/**
 * 数独的纯计算：生成完整解、挖空出题、校验唯一解。
 *
 * 全部用位掩码（bitmask）表示「某行 / 列 / 宫里已经用掉的数字」，
 * 求解时优先填候选数最少的格子（MRV），因此即使挖到专家难度也很快。
 * 不依赖 DOM，方便单独在 Node 里验证。
 */

export const SUDOKU_SIZE = 9;
export const SUDOKU_BOX = 3;

/**
 * 四档难度。
 *
 * clues 是挖空的目标提示数；受「唯一解」约束，实际提示数可能略多，
 * 生成结果里会带回真实的 clues，界面按真实值展示。
 */
export const SUDOKU_LEVELS = [
    { id: 'easy', label: '简单', clues: 45, hint: '约 45 个提示数，适合熟悉规则或给小朋友练习。' },
    { id: 'medium', label: '中等', clues: 36, hint: '约 36 个提示数，需要一点排除与区块技巧。' },
    { id: 'hard', label: '困难', clues: 30, hint: '约 30 个提示数，要做候选数分析才能推下去。' },
    { id: 'expert', label: '专家', clues: 26, hint: '约 26 个提示数，尽量接近最少提示，耐心推理。' },
];

const FULL_MASK = 0x1ff; // 低 9 位全为 1，对应数字 1–9

const popcount = (mask) => {
    let count = 0;

    while (mask) {
        mask &= mask - 1;
        count += 1;
    }

    return count;
};

const shuffle = (items, random) => {
    for (let i = items.length - 1; i > 0; i--) {
        const j = Math.floor(random() * (i + 1));
        [items[i], items[j]] = [items[j], items[i]];
    }

    return items;
};

const boxOf = (row, column) => Math.floor(row / SUDOKU_BOX) * SUDOKU_BOX + Math.floor(column / SUDOKU_BOX);

/** 按当前盘面建立位掩码；grid 中 0 表示空格。 */
const buildMasks = (grid) => {
    const rows = new Int16Array(SUDOKU_SIZE);
    const columns = new Int16Array(SUDOKU_SIZE);
    const boxes = new Int16Array(SUDOKU_SIZE);

    for (let index = 0; index < SUDOKU_SIZE * SUDOKU_SIZE; index++) {
        const value = grid[index];

        if (! value) {
            continue;
        }

        const row = Math.floor(index / SUDOKU_SIZE);
        const column = index % SUDOKU_SIZE;
        const bit = 1 << (value - 1);

        rows[row] |= bit;
        columns[column] |= bit;
        boxes[boxOf(row, column)] |= bit;
    }

    return { rows, columns, boxes };
};

/**
 * 生成一个填满的合法终盘。
 *
 * @param {() => number} random 取 [0,1) 的随机函数
 * @returns {number[]} 长度 81 的数组
 */
export function generateSolvedGrid(random = Math.random) {
    const grid = new Int8Array(SUDOKU_SIZE * SUDOKU_SIZE);
    const { rows, columns, boxes } = buildMasks(grid);

    const fill = () => {
        let best = -1;
        let bestMask = 0;
        let bestCount = SUDOKU_SIZE + 1;

        for (let index = 0; index < grid.length; index++) {
            if (grid[index]) {
                continue;
            }

            const row = Math.floor(index / SUDOKU_SIZE);
            const column = index % SUDOKU_SIZE;
            const mask = FULL_MASK & ~(rows[row] | columns[column] | boxes[boxOf(row, column)]);

            if (mask === 0) {
                return false;
            }

            const count = popcount(mask);

            if (count < bestCount) {
                best = index;
                bestMask = mask;
                bestCount = count;

                if (count === 1) {
                    break;
                }
            }
        }

        if (best === -1) {
            return true;
        }

        const candidates = [];

        for (let number = 1; number <= SUDOKU_SIZE; number++) {
            if (bestMask & (1 << (number - 1))) {
                candidates.push(number);
            }
        }

        shuffle(candidates, random);

        const row = Math.floor(best / SUDOKU_SIZE);
        const column = best % SUDOKU_SIZE;
        const box = boxOf(row, column);

        for (const number of candidates) {
            const bit = 1 << (number - 1);

            grid[best] = number;
            rows[row] |= bit;
            columns[column] |= bit;
            boxes[box] |= bit;

            if (fill()) {
                return true;
            }

            grid[best] = 0;
            rows[row] &= ~bit;
            columns[column] &= ~bit;
            boxes[box] &= ~bit;
        }

        return false;
    };

    fill();

    return Array.from(grid);
}

/**
 * 统计盘面的解的数量，最多数到 limit 个（默认 2，用来判断是否唯一解）。
 *
 * @param {ArrayLike<number>} grid 长度 81，0 表示空格
 * @param {number} limit 最多数到几个解
 * @returns {number} 解的数量（不会超过 limit）
 */
export function countSolutions(grid, limit = 2) {
    const cells = Int8Array.from(grid);
    const { rows, columns, boxes } = buildMasks(cells);
    let count = 0;

    const search = () => {
        if (count >= limit) {
            return;
        }

        let best = -1;
        let bestMask = 0;
        let bestCount = SUDOKU_SIZE + 1;

        for (let index = 0; index < cells.length; index++) {
            if (cells[index]) {
                continue;
            }

            const row = Math.floor(index / SUDOKU_SIZE);
            const column = index % SUDOKU_SIZE;
            const mask = FULL_MASK & ~(rows[row] | columns[column] | boxes[boxOf(row, column)]);

            if (mask === 0) {
                return;
            }

            const matches = popcount(mask);

            if (matches < bestCount) {
                best = index;
                bestMask = mask;
                bestCount = matches;

                if (matches === 1) {
                    break;
                }
            }
        }

        if (best === -1) {
            count += 1;

            return;
        }

        const row = Math.floor(best / SUDOKU_SIZE);
        const column = best % SUDOKU_SIZE;
        const box = boxOf(row, column);

        for (let number = 1; number <= SUDOKU_SIZE; number++) {
            const bit = 1 << (number - 1);

            if (! (bestMask & bit)) {
                continue;
            }

            cells[best] = number;
            rows[row] |= bit;
            columns[column] |= bit;
            boxes[box] |= bit;

            search();

            cells[best] = 0;
            rows[row] &= ~bit;
            columns[column] &= ~bit;
            boxes[box] &= ~bit;

            if (count >= limit) {
                return;
            }
        }
    };

    search();

    return count;
}

/**
 * 从随机终盘开始逐格挖空，只在「仍然唯一解」时保留空格。
 *
 * @param {{clues?: number, random?: () => number}} options
 * @returns {{puzzle: number[], solution: number[], clues: number}} puzzle 中 0 表示空格
 */
export function generatePuzzle({ clues = 36, random = Math.random } = {}) {
    const target = Math.min(80, Math.max(17, Math.trunc(clues) || 36));
    const solution = generateSolvedGrid(random);
    const puzzle = solution.slice();
    const order = shuffle(Array.from({ length: puzzle.length }, (_, index) => index), random);
    let remaining = puzzle.length;

    for (const index of order) {
        if (remaining <= target) {
            break;
        }

        const backup = puzzle[index];

        puzzle[index] = 0;

        if (countSolutions(puzzle, 2) === 1) {
            remaining -= 1;
        } else {
            puzzle[index] = backup;
        }
    }

    return { puzzle, solution, clues: remaining };
}
