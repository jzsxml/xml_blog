/**
 * 国际跳棋 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的规则与 AI：美式跳棋 8×8、只走深色格、可吃可不吃、连吃（多跳）、
 * 走到对方底线升王、王可四向移动；三档难度分别是「随机（优先吃子）/ 极小极大深度 2 / 深度 4」，
 * 估值函数沿用原实现（兵 100 分、王 175 分，加上前进奖励与靠中路奖励），
 * 并保留「对方无子或无法走子即结束」与「同一局面出现三次判和」。
 * 相对原实现：原版有棋子飞行位移动画（大量 getBoundingClientRect），这里改成 CSS 过渡的简化表现。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

const SIZE = 8;
const LEVELS = {
    easy: { label: '简单（随机）', depth: 0 },
    medium: { label: '中等（深度 2）', depth: 2 },
    hard: { label: '困难（深度 4）', depth: 4 },
};

const STYLES = `
.g-checkers-board {
    display: grid;
    width: 100%;
    max-width: 28rem;
    aspect-ratio: 1 / 1;
    grid-template-columns: repeat(8, minmax(0, 1fr));
    border-radius: 1rem;
    overflow: hidden;
    box-shadow: 0 6px 18px rgb(15 23 42 / 0.15);
}
.g-checkers-square {
    position: relative;
    display: grid;
    place-items: center;
    border: 0;
    cursor: pointer;
}
.g-checkers-square.is-light {
    background: #f1f5f9;
}
.g-checkers-square.is-dark {
    background: #64748b;
}
.g-checkers-square.is-selected {
    box-shadow: inset 0 0 0 3px #6366f1;
}
.g-checkers-square.is-target::after {
    content: '';
    position: absolute;
    width: 30%;
    height: 30%;
    border-radius: 9999px;
    background: rgb(250 250 250 / 0.55);
}
.g-checkers-square.is-capture-target::after {
    background: rgb(248 113 113 / 0.75);
}
.g-checkers-square.is-capture-origin::before {
    content: '';
    position: absolute;
    inset: 6%;
    border-radius: 0.4rem;
    border: 2px dashed #facc15;
}
.g-checkers-piece {
    width: 74%;
    height: 74%;
    border-radius: 9999px;
    box-shadow: 0 2px 6px rgb(15 23 42 / 0.35);
    transition: transform 0.15s ease;
}
.g-checkers-piece.is-red {
    background: radial-gradient(circle at 35% 30%, #fca5a5, #dc2626 70%);
}
.g-checkers-piece.is-black {
    background: radial-gradient(circle at 35% 30%, #64748b, #0f172a 70%);
}
.g-checkers-piece.is-king {
    display: grid;
    place-items: center;
    font-size: 0.9rem;
    color: #fde68a;
}
.g-checkers-piece.is-king::after {
    content: '♛';
}
`;

export default {
    id: 'checkers',
    name: '国际跳棋',
    desc: '美式跳棋：斜走一格、跳吃对方棋子，走到对方底线升王。',
    tags: ['棋类', '鼠标 / 触控'],
    how: [
        '你是红方，点自己的棋子再点目标格落子；只能沿斜线走一格，跳吃时越过对方棋子落到它后面的空格',
        '可以连吃多颗（原实现是可吃可不吃），走到对方底线即升王，王可以四个斜向移动与跳吃',
        '吃光对方所有棋子或让对方无子可走即获胜；同一局面重复三次判和。三档难度对应随机 / 深度 2 / 深度 4 的 AI',
    ],

    mount(root) {
        useGameStyles('checkers', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['red', '红方（你）', 12],
            ['black', '黑方（AI）', 12],
            ['turn', '当前', '你'],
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
        bar.button('重新开局', () => start(), { primary: true });
        stage.append(bar.element);

        const boardElement = document.createElement('div');
        boardElement.className = 'g-checkers-board';
        stage.append(boardElement);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '你是红方，点自己的棋子开始';
        stage.append(status);

        const overlay = createOverlay(stage);

        let board = [];
        let level = 'easy';
        let currentPlayer = 1;
        let selected = null;
        let legalMoves = [];
        let allPlayerMoves = [];
        let over = false;
        let thinking = false;
        let history = [];
        const squares = [];

        const cfg = () => LEVELS[level];

        const isDark = (row, column) => (row + column) % 2 === 1;

        const inBounds = (row, column) => row >= 0 && row < SIZE && column >= 0 && column < SIZE;

        const cloneBoard = (source) => source.map((line) => line.slice());

        const owner = (value) => (value > 0 ? 1 : value < 0 ? -1 : 0);

        const isKing = (value) => Math.abs(value) === 2;

        const boardKey = (source, player) => `${player}|${source.map((line) => line.join(',')).join(';')}`;

        const createInitialBoard = () => {
            const next = Array.from({ length: SIZE }, () => new Array(SIZE).fill(0));

            for (let row = 0; row < SIZE; row++) {
                for (let column = 0; column < SIZE; column++) {
                    if (! isDark(row, column)) {
                        continue;
                    }

                    if (row < 3) {
                        next[row][column] = -1;
                    } else if (row > 4) {
                        next[row][column] = 1;
                    }
                }
            }

            return next;
        };

        const moveDirs = (piece) => {
            if (isKing(piece)) {
                return [[-1, -1], [-1, 1], [1, -1], [1, 1]];
            }

            return piece === 1 ? [[-1, -1], [-1, 1]] : [[1, -1], [1, 1]];
        };

        const quietMovesFrom = (source, row, column) => {
            const piece = source[row][column];
            const moves = [];

            moveDirs(piece).forEach(([dr, dc]) => {
                const r = row + dr;
                const c = column + dc;

                if (inBounds(r, c) && isDark(r, c) && source[r][c] === 0) {
                    moves.push({ from: { row, column }, path: [{ row: r, column: c }], captures: [] });
                }
            });

            return moves;
        };

        /** 连吃搜索：与原实现同样用深度优先枚举所有吃子路径 */
        const jumpsFrom = (source, startRow, startColumn) => {
            const results = [];
            const startPiece = source[startRow][startColumn];

            const walk = (current, row, column, path, captures, piece) => {
                let extended = false;

                moveDirs(piece).forEach(([dr, dc]) => {
                    const midRow = row + dr;
                    const midColumn = column + dc;
                    const landRow = row + 2 * dr;
                    const landColumn = column + 2 * dc;

                    if (! inBounds(landRow, landColumn) || ! isDark(landRow, landColumn)) {
                        return;
                    }

                    if (current[landRow][landColumn] !== 0) {
                        return;
                    }

                    if (owner(current[midRow][midColumn]) !== -owner(piece)) {
                        return;
                    }

                    if (captures.some((cap) => cap.row === midRow && cap.column === midColumn)) {
                        return;
                    }

                    extended = true;
                    const next = cloneBoard(current);
                    next[row][column] = 0;
                    next[midRow][midColumn] = 0;
                    next[landRow][landColumn] = piece;

                    walk(
                        next,
                        landRow,
                        landColumn,
                        path.concat([{ row: landRow, column: landColumn }]),
                        captures.concat([{ row: midRow, column: midColumn }]),
                        piece,
                    );
                });

                if (! extended && path.length > 0) {
                    results.push({
                        from: { row: startRow, column: startColumn },
                        path: path.slice(),
                        captures: captures.slice(),
                    });
                }
            };

            walk(source, startRow, startColumn, [], [], startPiece);

            return results;
        };

        const allMoves = (source, player) => {
            const moves = [];

            for (let row = 0; row < SIZE; row++) {
                for (let column = 0; column < SIZE; column++) {
                    if (owner(source[row][column]) !== player) {
                        continue;
                    }

                    moves.push(...jumpsFrom(source, row, column));
                    moves.push(...quietMovesFrom(source, row, column));
                }
            }

            return moves;
        };

        const applyMove = (source, move) => {
            const next = cloneBoard(source);
            let piece = next[move.from.row][move.from.column];
            next[move.from.row][move.from.column] = 0;
            move.captures.forEach((cap) => {
                next[cap.row][cap.column] = 0;
            });

            const destination = move.path[move.path.length - 1];

            if (piece === 1 && destination.row === 0) {
                piece = 2;
            }

            if (piece === -1 && destination.row === SIZE - 1) {
                piece = -2;
            }

            next[destination.row][destination.column] = piece;

            return next;
        };

        const countPieces = (source, player) => source.flat().filter((value) => owner(value) === player).length;

        /** 与原实现相同的估值函数 */
        const evaluate = (source) => {
            let score = 0;

            for (let row = 0; row < SIZE; row++) {
                for (let column = 0; column < SIZE; column++) {
                    const value = source[row][column];

                    if (value === 0) {
                        continue;
                    }

                    let points = Math.abs(value) === 2 ? 175 : 100;

                    if (value === 1) {
                        points += (SIZE - 1 - row) * 3;
                    }

                    if (value === -1) {
                        points += row * 3;
                    }

                    points += (3 - Math.abs(column - 3.5)) * 2;
                    score += value > 0 ? points : -points;
                }
            }

            return score;
        };

        const minimax = (source, depth, maximizing, alpha, beta) => {
            const player = maximizing ? 1 : -1;
            const moves = allMoves(source, player);

            if (moves.length === 0) {
                return maximizing ? -100000 + depth : 100000 - depth;
            }

            if (depth === 0) {
                return evaluate(source);
            }

            if (maximizing) {
                let best = -Infinity;

                moves.forEach((move) => {
                    best = Math.max(best, minimax(applyMove(source, move), depth - 1, false, alpha, beta));
                    alpha = Math.max(alpha, best);
                });

                return best;
            }

            let best = Infinity;

            moves.forEach((move) => {
                best = Math.min(best, minimax(applyMove(source, move), depth - 1, true, alpha, beta));
                beta = Math.min(beta, best);
            });

            return best;
        };

        const pickAiMove = () => {
            const moves = allMoves(board, -1);

            if (moves.length === 0) {
                return null;
            }

            if (level === 'easy') {
                const captures = moves.filter((move) => move.captures.length > 0);
                const pool = captures.length > 0 ? captures : moves;

                return pool[Math.floor(Math.random() * pool.length)];
            }

            const depth = cfg().depth - 1;
            let bestScore = Infinity;
            let bestMoves = [];

            moves.forEach((move) => {
                const score = minimax(applyMove(board, move), depth, true, -Infinity, Infinity);

                if (score < bestScore) {
                    bestScore = score;
                    bestMoves = [move];
                } else if (score === bestScore) {
                    bestMoves.push(move);
                }
            });

            return bestMoves[Math.floor(Math.random() * bestMoves.length)];
        };

        const paint = () => {
            const targets = new Map();

            legalMoves.forEach((move) => {
                const destination = move.path[move.path.length - 1];
                const key = `${destination.row},${destination.column}`;
                targets.set(key, [...(targets.get(key) ?? []), move]);
            });

            const captureOrigins = new Set(
                allPlayerMoves.filter((move) => move.captures.length > 0).map((move) => `${move.from.row},${move.from.column}`),
            );

            for (let row = 0; row < SIZE; row++) {
                for (let column = 0; column < SIZE; column++) {
                    const square = squares[row][column];
                    const key = `${row},${column}`;
                    square.className = `g-checkers-square ${isDark(row, column) ? 'is-dark' : 'is-light'}`;
                    square.replaceChildren();

                    if (selected && selected.row === row && selected.column === column) {
                        square.classList.add('is-selected');
                    }

                    if (targets.has(key)) {
                        square.classList.add('is-target');

                        if (targets.get(key).some((move) => move.captures.length > 0)) {
                            square.classList.add('is-capture-target');
                        }
                    }

                    if (currentPlayer === 1 && ! thinking && ! selected && captureOrigins.has(key)) {
                        square.classList.add('is-capture-origin');
                    }

                    const value = board[row][column];

                    if (value !== 0) {
                        const piece = document.createElement('span');
                        piece.className = `g-checkers-piece ${value > 0 ? 'is-red' : 'is-black'}${isKing(value) ? ' is-king' : ''}`;
                        square.append(piece);
                    }
                }
            }

            bar.set('red', countPieces(board, 1));
            bar.set('black', countPieces(board, -1));
            bar.set('turn', over ? '本局结束' : currentPlayer === 1 ? '你（红）' : thinking ? 'AI 思考中…' : 'AI（黑）');
        };

        const finish = (win, message) => {
            over = true;
            thinking = false;
            status.textContent = message;
            paint();

            const heading = win === 'win' ? '你赢了 🎉' : win === 'lose' ? '你输了' : '和棋';
            overlay.show({
                heading,
                message,
                label: '再来一局',
                onAction: () => start(),
            });
        };

        const afterMove = (mover) => {
            const nextPlayer = -mover;
            history.push(boardKey(board, nextPlayer));

            if (countPieces(board, nextPlayer) === 0) {
                finish(mover === 1 ? 'win' : 'lose', mover === 1 ? '对方棋子全被吃光了。' : '你的棋子全被吃光了。');

                return;
            }

            if (allMoves(board, nextPlayer).length === 0) {
                finish(mover === 1 ? 'win' : 'lose', mover === 1 ? '对方无子可走。' : '你无子可走。');

                return;
            }

            const key = boardKey(board, nextPlayer);

            if (history.filter((entry) => entry === key).length >= 3) {
                finish('draw', '同一局面重复三次，判和。');

                return;
            }

            currentPlayer = nextPlayer;

            if (currentPlayer === -1) {
                startAi();
            } else {
                beginPlayer();
            }
        };

        const beginPlayer = () => {
            currentPlayer = 1;
            thinking = false;
            selected = null;
            legalMoves = [];
            allPlayerMoves = allMoves(board, 1);
            status.textContent = '轮到你了，点棋子再点目标格';
            paint();

            const origins = new Set(allPlayerMoves.map((move) => `${move.from.row},${move.from.column}`));

            if (origins.size === 1) {
                const [only] = [...origins];
                const [row, column] = only.split(',').map(Number);
                selected = { row, column };
                legalMoves = allPlayerMoves.filter((move) => move.from.row === row && move.from.column === column);
                paint();
            }
        };

        const startAi = () => {
            currentPlayer = -1;
            thinking = true;
            selected = null;
            legalMoves = [];
            allPlayerMoves = [];
            status.textContent = level === 'hard' ? 'AI 思考中（深度 4 可能需要一两秒）…' : 'AI 思考中…';
            paint();

            window.setTimeout(() => {
                if (over) {
                    return;
                }

                const move = pickAiMove();

                if (! move) {
                    finish('win', '对方无子可走。');

                    return;
                }

                board = applyMove(board, move);
                thinking = false;
                afterMove(-1);
            }, level === 'hard' ? 300 : 200);
        };

        const click = (row, column) => {
            if (over || thinking || currentPlayer !== 1) {
                return;
            }

            const destinations = legalMoves.filter((move) => {
                const destination = move.path[move.path.length - 1];

                return destination.row === row && destination.column === column;
            });

            if (destinations.length > 0 && selected) {
                destinations.sort((a, b) => b.captures.length - a.captures.length);
                board = applyMove(board, destinations[0]);
                selected = null;
                legalMoves = [];
                allPlayerMoves = [];
                afterMove(1);

                return;
            }

            if (owner(board[row][column]) === 1) {
                const moves = allPlayerMoves.filter((move) => move.from.row === row && move.from.column === column);

                if (moves.length === 0) {
                    selected = null;
                    legalMoves = [];
                    paint();

                    return;
                }

                selected = { row, column };
                legalMoves = moves;
                paint();

                return;
            }

            selected = null;
            legalMoves = [];
            paint();
        };

        for (let row = 0; row < SIZE; row++) {
            const line = [];

            for (let column = 0; column < SIZE; column++) {
                const square = document.createElement('button');
                square.type = 'button';
                square.className = 'g-checkers-square';
                square.addEventListener('click', () => click(row, column));
                boardElement.append(square);
                line.push(square);
            }

            squares.push(line);
        }

        const start = () => {
            level = LEVELS[levelSelect.value] ? levelSelect.value : 'easy';
            board = createInitialBoard();
            over = false;
            thinking = false;
            selected = null;
            legalMoves = [];
            allPlayerMoves = [];
            history = [boardKey(board, 1)];
            overlay.hide();
            beginPlayer();
        };

        levelSelect.addEventListener('change', () => start());
        start();

        return () => {};
    },
};
