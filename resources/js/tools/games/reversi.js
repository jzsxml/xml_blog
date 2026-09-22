/**
 * 黑白棋 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的全部规则与 AI 策略：8×8 棋盘、开局四子居中、八个方向夹吃判定、
 * 无子可下时自动过手、双方都无子可下即结算比较子数；
 * 三档难度分别使用「随机（30% 概率选边角）/ 贪心（先角后吃子最多）/ 极小极大（深度 2 + alpha-beta 剪枝，估值用固定权重表）」
 * 与对应的落子延迟 250 / 400 / 600 毫秒、悔棋次数 ∞ / 3 / 0、简单难度提供提示。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

const SIZE = 8;
const EMPTY = 0;
const BLACK = 1;
const WHITE = -1;

const DIRS = [
    [-1, -1], [-1, 0], [-1, 1],
    [0, -1], [0, 1],
    [1, -1], [1, 0], [1, 1],
];

/** 与原实现相同的估值权重表（角最大、角旁边最差） */
const WEIGHTS = [
    [100, -20, 10, 5, 5, 10, -20, 100],
    [-20, -40, -5, -5, -5, -5, -40, -20],
    [10, -5, 2, 1, 1, 2, -5, 10],
    [5, -5, 1, 0, 0, 1, -5, 5],
    [5, -5, 1, 0, 0, 1, -5, 5],
    [10, -5, 2, 1, 1, 2, -5, 10],
    [-20, -40, -5, -5, -5, -5, -40, -20],
    [100, -20, 10, 5, 5, 10, -20, 100],
];

const LEVELS = {
    easy: { label: '简单（随机走子）', ai: 'random', hint: true, undo: Infinity, delay: 250 },
    medium: { label: '中等（贪心）', ai: 'greedy', hint: false, undo: 3, delay: 400 },
    hard: { label: '困难（极小极大）', ai: 'minimax', hint: false, undo: 0, delay: 600 },
};

const STYLES = `
.g-reversi-board {
    display: grid;
    width: 100%;
    max-width: 26rem;
    aspect-ratio: 1 / 1;
    grid-template-columns: repeat(8, minmax(0, 1fr));
    gap: 2px;
    border-radius: 1rem;
    background: #14532d;
    padding: 6px;
}
.g-reversi-square {
    position: relative;
    display: grid;
    place-items: center;
    border: 0;
    border-radius: 4px;
    background: #166534;
    cursor: pointer;
}
.g-reversi-square.is-legal::after {
    content: '';
    position: absolute;
    width: 26%;
    height: 26%;
    border-radius: 9999px;
    background: rgb(250 250 250 / 0.45);
}
.g-reversi-square.is-hint {
    box-shadow: inset 0 0 0 2px #facc15;
}
.g-reversi-disc {
    width: 78%;
    height: 78%;
    border-radius: 9999px;
    transition: transform 0.15s ease;
}
.g-reversi-disc.is-black {
    background: radial-gradient(circle at 35% 30%, #475569, #0f172a 70%);
}
.g-reversi-disc.is-white {
    background: radial-gradient(circle at 35% 30%, #ffffff, #cbd5e1 70%);
}
`;

export default {
    id: 'reversi',
    name: '黑白棋',
    desc: '八个方向夹住对方棋子即可翻面，最后子多者胜。',
    tags: ['棋类', '鼠标 / 触控'],
    how: [
        '你是黑棋，点棋盘上的小圆点落子，落子后八个方向被夹住的对方棋子都会翻成你的颜色',
        '一方无子可下时自动过手，双方都无子可下就结算子数；棋子多的一方获胜',
        '三档难度对应随机 / 贪心 / 极小极大三种 AI；简单难度可看提示，中等可悔棋 3 次，困难不可悔棋',
    ],

    mount(root) {
        useGameStyles('reversi', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '比分（● 黑 / ○ 白）', '2 / 2'],
            ['turn', '当前', '你（黑）'],
            ['undo', '可用悔棋', '∞'],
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

        const hintButton = bar.button('提示', () => showHint());
        const undoButton = bar.button('悔棋', () => undo());
        bar.button('重新开局', () => startGame(), { primary: true });
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'g-reversi-board';
        stage.append(board);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '你是黑棋，点小圆点落子';
        stage.append(status);

        const overlay = createOverlay(stage);

        const squares = [];
        let grid = [];
        let level = 'easy';
        let current = BLACK;
        let legal = [];
        let history = [];
        let undosLeft = Infinity;
        let finished = false;
        let thinking = false;
        let hintSquare = null;

        for (let row = 0; row < SIZE; row++) {
            const line = [];

            for (let column = 0; column < SIZE; column++) {
                const square = document.createElement('button');
                square.type = 'button';
                square.className = 'g-reversi-square';
                square.addEventListener('click', () => place(row, column));
                board.append(square);
                line.push(square);
            }

            squares.push(line);
        }

        const cfg = () => LEVELS[level];

        const inBounds = (row, column) => row >= 0 && row < SIZE && column >= 0 && column < SIZE;

        const cloneBoard = (source) => source.map((row) => row.slice());

        const createBoard = () => {
            const next = Array.from({ length: SIZE }, () => new Array(SIZE).fill(EMPTY));
            next[3][3] = WHITE;
            next[3][4] = BLACK;
            next[4][3] = BLACK;
            next[4][4] = WHITE;

            return next;
        };

        /** 某个位置能夹住哪些棋子（与原实现的 flipsFor 一致） */
        const flipsFor = (source, row, column, color) => {
            if (source[row][column] !== EMPTY) {
                return [];
            }

            const flips = [];

            DIRS.forEach(([dr, dc]) => {
                const line = [];
                let r = row + dr;
                let c = column + dc;

                while (inBounds(r, c) && source[r][c] === -color) {
                    line.push([r, c]);
                    r += dr;
                    c += dc;
                }

                if (line.length > 0 && inBounds(r, c) && source[r][c] === color) {
                    flips.push(...line);
                }
            });

            return flips;
        };

        const legalMoves = (source, color) => {
            const moves = [];

            for (let row = 0; row < SIZE; row++) {
                for (let column = 0; column < SIZE; column++) {
                    const flips = flipsFor(source, row, column, color);

                    if (flips.length > 0) {
                        moves.push({ row, column, flips });
                    }
                }
            }

            return moves;
        };

        const applyMove = (source, move, color) => {
            const next = cloneBoard(source);
            next[move.row][move.column] = color;
            move.flips.forEach(([r, c]) => {
                next[r][c] = color;
            });

            return next;
        };

        const count = (source, color) => source.flat().filter((value) => value === color).length;

        const evaluate = (source) => {
            let score = 0;

            for (let row = 0; row < SIZE; row++) {
                for (let column = 0; column < SIZE; column++) {
                    if (source[row][column] === BLACK) {
                        score += WEIGHTS[row][column];
                    } else if (source[row][column] === WHITE) {
                        score -= WEIGHTS[row][column];
                    }
                }
            }

            score += (legalMoves(source, BLACK).length - legalMoves(source, WHITE).length) * 3;

            return score;
        };

        /** 与原实现相同的极小极大 + alpha-beta（深度 2） */
        const minimax = (source, depth, maximizing, alpha, beta) => {
            const color = maximizing ? BLACK : WHITE;
            const moves = legalMoves(source, color);

            if (depth === 0) {
                return evaluate(source);
            }

            if (moves.length === 0) {
                const opponent = legalMoves(source, -color);

                if (opponent.length === 0) {
                    const black = count(source, BLACK);
                    const white = count(source, WHITE);

                    if (black > white) {
                        return 100000;
                    }

                    return white > black ? -100000 : 0;
                }

                return minimax(source, depth - 1, ! maximizing, alpha, beta);
            }

            if (maximizing) {
                let best = -Infinity;

                moves.forEach((move) => {
                    best = Math.max(best, minimax(applyMove(source, move, color), depth - 1, false, alpha, beta));
                    alpha = Math.max(alpha, best);
                });

                return best;
            }

            let best = Infinity;

            moves.forEach((move) => {
                best = Math.min(best, minimax(applyMove(source, move, color), depth - 1, true, alpha, beta));
                beta = Math.min(beta, best);
            });

            return best;
        };

        const pickAiMove = () => {
            const moves = legalMoves(grid, WHITE);

            if (moves.length === 0) {
                return null;
            }

            if (cfg().ai === 'random') {
                const edges = moves.filter((move) => move.row === 0 || move.row === 7 || move.column === 0 || move.column === 7);
                const pool = Math.random() < 0.3 && edges.length > 0 ? edges : moves;

                return pool[Math.floor(Math.random() * pool.length)];
            }

            if (cfg().ai === 'greedy') {
                const corners = moves.filter((move) => (move.row === 0 || move.row === 7) && (move.column === 0 || move.column === 7));

                if (corners.length > 0) {
                    return corners[0];
                }

                return [...moves].sort((a, b) => b.flips.length - a.flips.length)[0];
            }

            let bestScore = Infinity;
            let best = [];

            moves.forEach((move) => {
                const score = minimax(applyMove(grid, move, WHITE), 2, true, -Infinity, Infinity);

                if (score < bestScore) {
                    bestScore = score;
                    best = [move];
                } else if (score === bestScore) {
                    best.push(move);
                }
            });

            return best[Math.floor(Math.random() * best.length)];
        };

        const paint = () => {
            const legalKeys = new Set(legal.map((move) => `${move.row},${move.column}`));

            for (let row = 0; row < SIZE; row++) {
                for (let column = 0; column < SIZE; column++) {
                    const square = squares[row][column];
                    square.className = 'g-reversi-square';
                    square.replaceChildren();

                    if (! finished && ! thinking && current === BLACK && legalKeys.has(`${row},${column}`)) {
                        square.classList.add('is-legal');
                    }

                    if (hintSquare && hintSquare.row === row && hintSquare.column === column) {
                        square.classList.add('is-hint');
                    }

                    if (grid[row][column] !== EMPTY) {
                        const disc = document.createElement('span');
                        disc.className = `g-reversi-disc ${grid[row][column] === BLACK ? 'is-black' : 'is-white'}`;
                        square.append(disc);
                    }
                }
            }

            bar.set('score', `${count(grid, BLACK)} / ${count(grid, WHITE)}`);
            bar.set('turn', finished ? '本局结束' : current === BLACK ? '你（黑）' : thinking ? 'AI 思考中…' : 'AI（白）');
            bar.set('undo', cfg().undo === Infinity ? '∞' : String(Math.max(0, undosLeft)));
            undoButton.disabled = cfg().undo === 0 || history.length === 0 || undosLeft <= 0 || thinking || finished;
            undoButton.classList.toggle('opacity-50', undoButton.disabled);
            hintButton.classList.toggle('hidden', ! cfg().hint);
            hintButton.disabled = finished || thinking || current !== BLACK;
        };

        const finish = () => {
            finished = true;
            legal = [];
            hintSquare = null;

            const black = count(grid, BLACK);
            const white = count(grid, WHITE);
            const title = black > white ? '你赢了 🎉' : white > black ? 'AI 获胜' : '平局';

            status.textContent = `${title}　黑 ${black} ： 白 ${white}`;
            overlay.show({
                heading: title,
                message: `黑 ${black} 子，白 ${white} 子。`,
                label: '再来一局',
                onAction: () => startGame(),
            });
            paint();
        };

        const afterMove = () => {
            hintSquare = null;
            const mover = current;
            const opponent = -mover;

            if (legalMoves(grid, opponent).length > 0) {
                current = opponent;

                if (current === WHITE) {
                    startAi();
                } else {
                    beginPlayer();
                }

                return;
            }

            if (legalMoves(grid, mover).length === 0) {
                finish();

                return;
            }

            status.textContent = opponent === WHITE ? 'AI 无子可下，过手给你' : '你无子可下，过手给 AI';

            if (mover === WHITE) {
                startAi();
            } else {
                beginPlayer();
            }
        };

        const beginPlayer = () => {
            current = BLACK;
            thinking = false;
            legal = legalMoves(grid, BLACK);

            if (legal.length === 0) {
                if (legalMoves(grid, WHITE).length === 0) {
                    finish();

                    return;
                }

                status.textContent = '你无子可下，过手给 AI';
                startAi();

                return;
            }

            status.textContent = '轮到你了，点小圆点落子';
            paint();
        };

        const startAi = () => {
            current = WHITE;
            thinking = true;
            legal = [];
            hintSquare = null;
            status.textContent = 'AI 思考中…';
            paint();

            window.setTimeout(() => {
                if (finished) {
                    return;
                }

                const move = pickAiMove();

                if (! move) {
                    afterMove();

                    return;
                }

                grid = applyMove(grid, move, WHITE);
                thinking = false;
                afterMove();
            }, cfg().delay);
        };

        const place = (row, column) => {
            if (finished || thinking || current !== BLACK) {
                return;
            }

            const move = legal.find((entry) => entry.row === row && entry.column === column);

            if (! move) {
                return;
            }

            history.push(cloneBoard(grid));
            grid = applyMove(grid, move, BLACK);
            afterMove();
        };

        const showHint = () => {
            if (! cfg().hint || finished || thinking || current !== BLACK || legal.length === 0) {
                return;
            }

            const corners = legal.filter((move) => (move.row === 0 || move.row === 7) && (move.column === 0 || move.column === 7));
            hintSquare = corners[0] ?? [...legal].sort((a, b) => b.flips.length - a.flips.length)[0];
            status.textContent = '黄色方框是推荐落点（优先占角、其次多吃子）';
            paint();
        };

        const undo = () => {
            if (cfg().undo === 0 || undosLeft <= 0 || history.length === 0 || thinking || finished) {
                return;
            }

            grid = history.pop();
            undosLeft = cfg().undo === Infinity ? Infinity : undosLeft - 1;
            hintSquare = null;
            finished = false;
            current = BLACK;
            overlay.hide();
            beginPlayer();
        };

        const startGame = () => {
            level = LEVELS[levelSelect.value] ? levelSelect.value : 'easy';
            grid = createBoard();
            current = BLACK;
            legal = [];
            history = [];
            finished = false;
            thinking = false;
            hintSquare = null;
            undosLeft = cfg().undo;
            overlay.hide();
            beginPlayer();
        };

        levelSelect.addEventListener('change', () => startGame());
        startGame();

        return () => {};
    },
};
