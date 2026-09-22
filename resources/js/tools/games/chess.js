/**
 * 国际象棋 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的完整规则：六个兵种走子与吃子、兵的首步两格、吃过路兵、王车易位（含易位路径受攻击检查）、
 * 兵到底线升变（可选后 / 车 / 象 / 马）、合法走子需要模拟后自己的王不被将军、
 * 将杀与逼和判定；AI 使用「材料估值 + 极小极大深度 2 + alpha-beta 剪枝」，走黑方，延迟 300 毫秒。
 * 相对原实现：棋子用 Unicode 字形绘制，界面按本站样式重绘，并补上「双人 / 人机」切换与走子提示。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

/**
 * 双方统一使用「实心」字形（♚♛♜♝♞♟），再靠颜色 + 描边区分白黑。
 * 原来的空心字形（♔♕♖…）填成白色后，在浅色格上几乎看不见，看起来就像棋子丢失了。
 */
const GLYPHS = {
    K: '♚',
    Q: '♛',
    R: '♜',
    B: '♝',
    N: '♞',
    P: '♟',
};

const COORD_FILES = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'];

const VALUES = { P: 1, N: 3, B: 3, R: 5, Q: 9, K: 0 };
const NAMES = { K: '王', Q: '后', R: '车', B: '象', N: '马', P: '兵' };

const STYLES = `
.g-chess-board {
    display: grid;
    width: 100%;
    max-width: 30rem;
    aspect-ratio: 1 / 1;
    /* 行列都强制均分：否则行高按内容自适应，有棋子的格子会被字形撑大 */
    grid-template-columns: repeat(8, minmax(0, 1fr));
    grid-template-rows: repeat(8, minmax(0, 1fr));
    border-radius: 0.6rem;
    overflow: hidden;
    border: 1px solid rgb(15 23 42 / 0.12);
    background: #a9b6c8;
    box-shadow: 0 8px 22px rgb(15 23 42 / 0.22);
    touch-action: manipulation;
    user-select: none;
    -webkit-user-select: none;
}
.g-chess-square {
    position: relative;
    display: grid;
    place-items: center;
    min-width: 0;
    min-height: 0;
    padding: 0;
    border: 0;
    background: none;
    font-family: "Segoe UI Symbol", "Noto Sans Symbols 2", "Apple Symbols", "DejaVu Sans", system-ui, sans-serif;
    font-size: clamp(1.5rem, 6.4vw, 2.25rem);
    line-height: 1;
    cursor: pointer;
    transition: filter 0.12s ease;
    -webkit-tap-highlight-color: transparent;
    overflow: hidden;
}
/* 深浅格拉开对比，棋子黑白都清楚 */
.g-chess-square.is-light {
    background: #eef2f7;
}
.g-chess-square.is-dark {
    background: #93a3ba;
}
.g-chess-square:hover {
    filter: brightness(1.06);
}
/* 棋子用独立元素承载：白子填白 + 深色描边，黑子填深色 + 浅色描边 */
.g-chess-piece {
    position: relative;
    z-index: 1;
    line-height: 1;
    pointer-events: none;
}
.g-chess-piece.is-white {
    color: #ffffff;
    -webkit-text-stroke: 1.2px #1f2937;
    text-shadow: 0 1px 2px rgb(15 23 42 / 0.45);
}
.g-chess-piece.is-black {
    color: #131c2b;
    -webkit-text-stroke: 1px rgb(248 250 252 / 0.5);
    text-shadow: 0 1px 2px rgb(248 250 252 / 0.35);
}
/* 坐标角标：底行 a-h、首列 1-8，淡淡的，不抢棋子 */
.g-chess-coord {
    position: absolute;
    z-index: 2;
    font-family: system-ui, sans-serif;
    font-size: 0.55rem;
    font-weight: 600;
    line-height: 1;
    pointer-events: none;
}
.g-chess-coord.is-file {
    right: 3px;
    bottom: 2px;
}
.g-chess-coord.is-rank {
    left: 3px;
    top: 2px;
}
.g-chess-square.is-light .g-chess-coord {
    color: rgb(100 116 139 / 0.7);
}
.g-chess-square.is-dark .g-chess-coord {
    color: rgb(241 245 249 / 0.85);
}
/* 上一步走的格子 */
.g-chess-square.is-last::before {
    content: '';
    position: absolute;
    inset: 0;
    background: rgb(99 102 241 / 0.24);
}
.g-chess-square.is-selected {
    box-shadow: inset 0 0 0 3px #4f46e5;
}
/* 可走格：空格显示圆点，可吃子的格显示圆环 */
.g-chess-square.is-target::after {
    content: '';
    position: absolute;
    width: 30%;
    height: 30%;
    border-radius: 9999px;
    background: rgb(79 70 229 / 0.45);
}
.g-chess-square.is-target-capture::after {
    content: '';
    position: absolute;
    width: 78%;
    height: 78%;
    border-radius: 9999px;
    box-shadow: inset 0 0 0 3px rgb(79 70 229 / 0.85);
}
/* 被将军：红框 + 红光 */
.g-chess-square.is-check::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle, rgb(239 68 68 / 0.55), rgb(239 68 68 / 0.08));
}
.g-chess-square.is-check {
    box-shadow: inset 0 0 0 3px #ef4444;
}
.g-chess-promo {
    display: grid;
    place-items: center;
    width: 3rem;
    height: 3rem;
    border-radius: 0.75rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    font-size: 1.9rem;
    font-family: "Segoe UI Symbol", "Noto Sans Symbols 2", "Apple Symbols", system-ui, sans-serif;
    cursor: pointer;
}
.g-chess-promo.is-white-piece {
    color: #ffffff;
    -webkit-text-stroke: 1.2px #1f2937;
}
.g-chess-promo.is-black-piece {
    color: #131c2b;
}
`;

export default {
    id: 'chess',
    name: '国际象棋',
    desc: '完整规则的象棋对局，可双人对战或挑战电脑。',
    tags: ['棋类', '鼠标 / 触控'],
    how: [
        '点自己的棋子，再点高亮的目标格落子；支持吃过路兵、王车易位与兵到底线升变',
        '被将军时格子会红框提示，将杀或逼和会立即结算',
        '默认人机对战（你执白，电脑用材料估值 + 深度 2 的极小极大），也可以切换成双人对战',
    ],

    mount(root) {
        useGameStyles('chess', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['turn', '当前', '白方走子'],
            ['white', '白方战力', 39],
            ['black', '黑方战力', 39],
            ['eaten', '已吃子', '—'],
        ]);
        const modeButton = bar.button('双人对战', () => toggleMode());
        bar.button('重新开局', () => start(), { primary: true });
        stage.append(bar.element);

        const boardElement = document.createElement('div');
        boardElement.className = 'g-chess-board';
        stage.append(boardElement);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点自己的棋子选棋，再点目标格落子';
        stage.append(status);

        const overlay = createOverlay(stage);

        const squares = [];
        const pieceElements = [];
        let board = [];
        let turn = 'w';
        let selected = null;
        let validMoves = [];
        let mode = 'ai';
        let kingMoved = { w: false, b: false };
        let rookMoved = { w: [false, false], b: [false, false] };
        let lastMove = null;
        let gameOver = false;
        let pendingPromotion = null;

        const inBounds = (row, column) => row >= 0 && row < 8 && column >= 0 && column < 8;

        const at = (row, column) => (inBounds(row, column) ? board[row][column] : null);

        const initBoard = () => {
            board = [
                [
                    { type: 'R', color: 'b' }, { type: 'N', color: 'b' }, { type: 'B', color: 'b' }, { type: 'Q', color: 'b' },
                    { type: 'K', color: 'b' }, { type: 'B', color: 'b' }, { type: 'N', color: 'b' }, { type: 'R', color: 'b' },
                ],
                Array.from({ length: 8 }, () => ({ type: 'P', color: 'b' })),
                ...Array.from({ length: 4 }, () => new Array(8).fill(null)),
                Array.from({ length: 8 }, () => ({ type: 'P', color: 'w' })),
                [
                    { type: 'R', color: 'w' }, { type: 'N', color: 'w' }, { type: 'B', color: 'w' }, { type: 'Q', color: 'w' },
                    { type: 'K', color: 'w' }, { type: 'B', color: 'w' }, { type: 'N', color: 'w' }, { type: 'R', color: 'w' },
                ],
            ];
            turn = 'w';
            selected = null;
            validMoves = [];
            kingMoved = { w: false, b: false };
            rookMoved = { w: [false, false], b: [false, false] };
            lastMove = null;
            pendingPromotion = null;
            gameOver = false;
        };

        const kingPos = (color) => {
            for (let row = 0; row < 8; row++) {
                for (let column = 0; column < 8; column++) {
                    const piece = at(row, column);

                    if (piece && piece.type === 'K' && piece.color === color) {
                        return [row, column];
                    }
                }
            }

            return null;
        };

        const attacked = (row, column, byColor) => {
            for (let r = 0; r < 8; r++) {
                for (let c = 0; c < 8; c++) {
                    const piece = at(r, c);

                    if (! piece || piece.color !== byColor) {
                        continue;
                    }

                    if (rawMoves(r, c, true).some(([mr, mc]) => mr === row && mc === column)) {
                        return true;
                    }
                }
            }

            return false;
        };

        /** 原样保留原实现的走子生成：滑动棋子、马、王（含易位）、兵（含吃过路兵） */
        const rawMoves = (row, column, forAttackOnly) => {
            const piece = at(row, column);

            if (! piece) {
                return [];
            }

            const { type, color } = piece;
            const moves = [];
            const dirs = [[-1, 0], [1, 0], [0, -1], [0, 1], [-1, -1], [-1, 1], [1, -1], [1, 1]];
            const knightDirs = [[-2, -1], [-2, 1], [-1, -2], [-1, 2], [1, -2], [1, 2], [2, -1], [2, 1]];

            const add = (r, c) => {
                if (! inBounds(r, c)) {
                    return;
                }

                const target = at(r, c);

                if (! target || target.color !== color) {
                    moves.push([r, c]);
                }
            };

            const slide = (dr, dc) => {
                let r = row + dr;
                let c = column + dc;

                while (inBounds(r, c)) {
                    const target = at(r, c);

                    if (! target) {
                        moves.push([r, c]);
                        r += dr;
                        c += dc;

                        continue;
                    }

                    if (target.color !== color) {
                        moves.push([r, c]);
                    }

                    break;
                }
            };

            if (type === 'R') {
                [[-1, 0], [1, 0], [0, -1], [0, 1]].forEach(([dr, dc]) => slide(dr, dc));
            } else if (type === 'B') {
                [[-1, -1], [-1, 1], [1, -1], [1, 1]].forEach(([dr, dc]) => slide(dr, dc));
            } else if (type === 'Q') {
                dirs.forEach(([dr, dc]) => slide(dr, dc));
            } else if (type === 'N') {
                knightDirs.forEach(([dr, dc]) => add(row + dr, column + dc));
            } else if (type === 'K') {
                dirs.forEach(([dr, dc]) => add(row + dr, column + dc));

                if (! forAttackOnly) {
                    const home = color === 'w' ? 7 : 0;
                    const enemy = color === 'w' ? 'b' : 'w';
                    const flags = color === 'w' ? kingMoved.w : kingMoved.b;
                    const rooks = color === 'w' ? rookMoved.w : rookMoved.b;

                    if (! flags && ! rooks[0] && ! at(home, 1) && ! at(home, 2) && ! at(home, 3)
                        && ! attacked(home, 4, enemy) && ! attacked(home, 3, enemy) && ! attacked(home, 2, enemy)) {
                        moves.push([home, 2]);
                    }

                    if (! flags && ! rooks[1] && ! at(home, 5) && ! at(home, 6)
                        && ! attacked(home, 4, enemy) && ! attacked(home, 5, enemy) && ! attacked(home, 6, enemy)) {
                        moves.push([home, 6]);
                    }
                }
            } else if (type === 'P') {
                const forward = color === 'w' ? -1 : 1;
                const startRow = color === 'w' ? 6 : 1;

                if (! forAttackOnly) {
                    if (! at(row + forward, column)) {
                        moves.push([row + forward, column]);

                        if (row === startRow && ! at(row + 2 * forward, column)) {
                            moves.push([row + 2 * forward, column]);
                        }
                    }
                }

                [[row + forward, column - 1], [row + forward, column + 1]].forEach(([r, c]) => {
                    if (! inBounds(r, c)) {
                        return;
                    }

                    const target = at(r, c);

                    if (target && target.color !== color) {
                        moves.push([r, c]);
                    }

                    if (! forAttackOnly && lastMove?.piece === 'P'
                        && lastMove.fromColumn === lastMove.toColumn
                        && lastMove.toRow === row
                        && lastMove.fromRow === row + 2 * forward
                        && lastMove.toColumn === c) {
                        moves.push([r, c]);
                    }
                });
            }

            return moves;
        };

        /** 过滤掉会让自己被将军的走法（模拟落子后检测） */
        const legalMoves = (row, column) => {
            const piece = at(row, column);

            if (! piece || piece.color !== turn) {
                return [];
            }

            const raw = rawMoves(row, column, false);
            const legal = [];
            const king = piece.type === 'K' ? [row, column] : kingPos(turn);

            raw.forEach(([toRow, toColumn]) => {
                const captured = board[toRow][toColumn];
                const moving = board[row][column];
                board[toRow][toColumn] = moving;
                board[row][column] = null;

                let enPassantSquare = null;

                if (piece.type === 'P' && lastMove?.piece === 'P' && lastMove.fromColumn === lastMove.toColumn
                    && lastMove.toRow === row && lastMove.fromRow === row + (turn === 'w' ? -2 : 2)
                    && lastMove.toColumn === toColumn) {
                    enPassantSquare = [lastMove.toRow, lastMove.toColumn];
                    board[lastMove.toRow][lastMove.toColumn] = null;
                }

                let castling = null;

                if (piece.type === 'K' && Math.abs(toColumn - column) === 2) {
                    const rookColumn = toColumn === 2 ? 0 : 7;
                    const targetColumn = toColumn === 2 ? 3 : 5;
                    castling = { from: [row, rookColumn], to: [row, targetColumn], piece: board[row][rookColumn] };
                    board[row][targetColumn] = board[row][rookColumn];
                    board[row][rookColumn] = null;
                }

                const kingRow = piece.type === 'K' ? toRow : king[0];
                const kingColumn = piece.type === 'K' ? toColumn : king[1];
                const inCheck = attacked(kingRow, kingColumn, turn === 'w' ? 'b' : 'w');

                board[row][column] = moving;
                board[toRow][toColumn] = captured;

                if (enPassantSquare) {
                    board[enPassantSquare[0]][enPassantSquare[1]] = { type: 'P', color: turn === 'w' ? 'b' : 'w' };
                }

                if (castling) {
                    board[castling.from[0]][castling.from[1]] = castling.piece;
                    board[castling.to[0]][castling.to[1]] = null;
                }

                if (! inCheck) {
                    legal.push([toRow, toColumn]);
                }
            });

            return legal;
        };

        const allMoves = (color) => {
            const moves = [];

            for (let row = 0; row < 8; row++) {
                for (let column = 0; column < 8; column++) {
                    const piece = at(row, column);

                    if (piece && piece.color === color) {
                        legalMoves(row, column).forEach(([toRow, toColumn]) => moves.push({ from: [row, column], to: [toRow, toColumn] }));
                    }
                }
            }

            return moves;
        };

        const inCheck = (color) => {
            const king = kingPos(color);

            return Boolean(king) && attacked(king[0], king[1], color === 'w' ? 'b' : 'w');
        };

        const isCheckmate = (color) => inCheck(color) && allMoves(color).length === 0;

        const isStalemate = (color) => ! inCheck(color) && allMoves(color).length === 0;

        const makeMove = (fromRow, fromColumn, toRow, toColumn, promotionType) => {
            const piece = board[fromRow][fromColumn];

            if (! piece) {
                return false;
            }

            if (! legalMoves(fromRow, fromColumn).some(([r, c]) => r === toRow && c === toColumn)) {
                return false;
            }

            lastMove = {
                piece: piece.type,
                fromRow,
                fromColumn,
                toRow,
                toColumn,
            };

            if (piece.type === 'K') {
                if (piece.color === 'w') {
                    kingMoved.w = true;
                } else {
                    kingMoved.b = true;
                }

                if (Math.abs(toColumn - fromColumn) === 2) {
                    const rookColumn = toColumn === 2 ? 0 : 7;
                    const targetColumn = toColumn === 2 ? 3 : 5;
                    board[fromRow][targetColumn] = board[fromRow][rookColumn];
                    board[fromRow][rookColumn] = null;
                }
            }

            if (piece.type === 'R') {
                const flags = piece.color === 'w' ? rookMoved.w : rookMoved.b;

                if (fromColumn === 0) {
                    flags[0] = true;
                }

                if (fromColumn === 7) {
                    flags[1] = true;
                }
            }

            // 吃过路兵：把被吃掉的兵移除
            if (piece.type === 'P' && lastMove.piece === 'P' && Math.abs(lastMove.fromColumn - lastMove.toColumn) === 1
                && lastMove.toRow === fromRow && lastMove.fromRow === fromRow + (piece.color === 'w' ? -2 : 2)
                && lastMove.toColumn === toColumn) {
                board[lastMove.toRow][lastMove.toColumn] = null;
            }

            let promotion = promotionType;

            if (piece.type === 'P' && (toRow === 0 || toRow === 7)) {
                promotion = promotion || 'Q';
            }

            board[toRow][toColumn] = promotion ? { type: promotion, color: piece.color } : piece;
            board[fromRow][fromColumn] = null;
            turn = turn === 'w' ? 'b' : 'w';

            return true;
        };

        const copyBoard = () => board.map((row) => row.map((cell) => (cell ? { ...cell } : null)));

        const copyFlags = () => ({
            kingMoved: { ...kingMoved },
            rookMoved: { w: [...rookMoved.w], b: [...rookMoved.b] },
        });

        const restore = (snapshot, flags, turnSnapshot, moveSnapshot) => {
            board = snapshot.map((row) => row.map((cell) => (cell ? { ...cell } : null)));
            kingMoved = flags.kingMoved;
            rookMoved = { w: [...flags.rookMoved.w], b: [...flags.rookMoved.b] };
            turn = turnSnapshot;
            lastMove = moveSnapshot;
        };

        /** 原实现的估值：只算材料差 */
        const evaluate = () => {
            let score = 0;

            for (let row = 0; row < 8; row++) {
                for (let column = 0; column < 8; column++) {
                    const piece = at(row, column);

                    if (piece) {
                        score += piece.color === 'w' ? VALUES[piece.type] : -VALUES[piece.type];
                    }
                }
            }

            return score;
        };

        const minimax = (depth, alpha, beta, maximizing) => {
            if (depth === 0) {
                return evaluate();
            }

            const color = maximizing ? 'b' : 'w';
            const moves = allMoves(color);

            if (moves.length === 0) {
                if (inCheck(color)) {
                    return maximizing ? -10000 : 10000;
                }

                return 0;
            }

            const snapshot = copyBoard();
            const flags = copyFlags();
            const turnSnapshot = turn;
            const moveSnapshot = lastMove ? { ...lastMove } : null;

            if (maximizing) {
                let best = -Infinity;

                moves.forEach((move) => {
                    makeMove(move.from[0], move.from[1], move.to[0], move.to[1]);
                    const value = minimax(depth - 1, alpha, beta, false);
                    restore(snapshot, flags, turnSnapshot, moveSnapshot);
                    best = Math.max(best, value);
                    alpha = Math.max(alpha, value);
                });

                return best;
            }

            let best = Infinity;

            moves.forEach((move) => {
                makeMove(move.from[0], move.from[1], move.to[0], move.to[1]);
                const value = minimax(depth - 1, alpha, beta, true);
                restore(snapshot, flags, turnSnapshot, moveSnapshot);
                best = Math.min(best, value);
                beta = Math.min(beta, value);
            });

            return best;
        };

        const bestAiMove = (depth) => {
            const moves = allMoves('b');

            if (moves.length === 0) {
                return null;
            }

            const snapshot = copyBoard();
            const flags = copyFlags();
            const turnSnapshot = turn;
            const moveSnapshot = lastMove ? { ...lastMove } : null;
            let bestScore = -Infinity;
            let best = moves[0];

            moves.forEach((move) => {
                makeMove(move.from[0], move.from[1], move.to[0], move.to[1]);
                const score = -minimax(depth - 1, -Infinity, Infinity, false);
                restore(snapshot, flags, turnSnapshot, moveSnapshot);

                if (score > bestScore) {
                    bestScore = score;
                    best = move;
                }
            });

            return best;
        };

        const materialScore = (color) => board.flat().reduce((total, piece) => (
            piece && piece.color === color ? total + VALUES[piece.type] : total
        ), 0);

        const paintBar = () => {
            bar.set('turn', gameOver ? '本局结束' : turn === 'w' ? '白方走子' : mode === 'ai' ? '电脑思考中…' : '黑方走子');
            bar.set('white', materialScore('w'));
            bar.set('black', materialScore('b'));
            const eaten = 39 - materialScore('w') + 39 - materialScore('b');
            bar.set('eaten', eaten > 0 ? `${eaten} 点` : '—');
        };

        const render = () => {
            const king = kingPos(turn);
            const kingInCheck = king && attacked(king[0], king[1], turn === 'w' ? 'b' : 'w');
            const targets = new Set(validMoves.map(([r, c]) => `${r},${c}`));

            for (let row = 0; row < 8; row++) {
                for (let column = 0; column < 8; column++) {
                    const square = squares[row][column];
                    const pieceElement = pieceElements[row][column];
                    const piece = at(row, column);

                    square.className = `g-chess-square ${(row + column) % 2 === 0 ? 'is-light' : 'is-dark'}`;

                    // 棋子放在独立子元素里，和坐标角标互不干扰
                    pieceElement.className = `g-chess-piece${piece ? (piece.color === 'w' ? ' is-white' : ' is-black') : ''}`;
                    pieceElement.textContent = piece ? GLYPHS[piece.type] : '';

                    if (selected && selected[0] === row && selected[1] === column) {
                        square.classList.add('is-selected');
                    }

                    if (targets.has(`${row},${column}`)) {
                        square.classList.add(piece ? 'is-target-capture' : 'is-target');
                    }

                    if (king && row === king[0] && column === king[1] && kingInCheck) {
                        square.classList.add('is-check');
                    }

                    if (lastMove && ((row === lastMove.fromRow && column === lastMove.fromColumn)
                        || (row === lastMove.toRow && column === lastMove.toColumn))) {
                        square.classList.add('is-last');
                    }
                }
            }

            paintBar();
        };

        const showPromotion = (fromRow, fromColumn, toRow, toColumn) => {
            pendingPromotion = { fromRow, fromColumn, toRow, toColumn };
            const color = board[fromRow][fromColumn].color;

            overlay.show({
                heading: '选择升变的棋子',
                message: `${color === 'w' ? '白' : '黑'}兵走到了底线，选一个棋子：`,
                label: '升变为后',
                onAction: () => choosePromotion('Q'),
            });

            const picker = document.createElement('div');
            picker.className = 'mt-3 flex justify-center gap-2';
            picker.dataset.promotion = '1';

            ['Q', 'R', 'B', 'N'].forEach((type) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = `g-chess-promo ${color === 'w' ? 'is-white-piece' : 'is-black-piece'}`;
                button.textContent = GLYPHS[type];
                button.title = NAMES[type];
                button.addEventListener('click', () => choosePromotion(type));
                picker.append(button);
            });

            overlay.element.querySelector('.max-w-xs')?.append(picker);
        };

        const choosePromotion = (type) => {
            if (! pendingPromotion) {
                return;
            }

            const { fromRow, fromColumn, toRow, toColumn } = pendingPromotion;
            pendingPromotion = null;
            makeMove(fromRow, fromColumn, toRow, toColumn, type);
            selected = null;
            validMoves = [];
            render();
            // 升变后按升变后的兵种描述（兵 e7 → e8 后）
            afterMove(`${describeMove({ type }, [fromRow, fromColumn], [toRow, toColumn])}（升变）`);
        };

        /** 把一步棋描述成 e2 → e4 这样好读的着法 */
        const describeMove = (piece, from, to, prefix = '') => {
            const fromSquare = `${COORD_FILES[from[1]]}${8 - from[0]}`;
            const toSquare = `${COORD_FILES[to[1]]}${8 - to[0]}`;

            return `${prefix}${NAMES[piece.type]} ${fromSquare} → ${toSquare}`;
        };

        const afterMove = (describe) => {
            if (isCheckmate('w')) {
                gameOver = true;
                render();
                overlay.show({ heading: '将杀！黑方获胜', message: '白方被将杀。', label: '再来一局', onAction: () => start() });

                return;
            }

            if (isCheckmate('b')) {
                gameOver = true;
                render();
                overlay.show({ heading: '将杀！白方获胜 🎉', message: '黑方被将杀。', label: '再来一局', onAction: () => start() });

                return;
            }

            if (isStalemate(turn)) {
                gameOver = true;
                render();
                overlay.show({ heading: '逼和', message: '当前一方无子可动但未被将军，判和。', label: '再来一局', onAction: () => start() });

                return;
            }

            if (inCheck(turn)) {
                status.textContent = describe ? `${describe}，将军！` : `${turn === 'w' ? '白方' : '黑方'}被将军！`;
            } else {
                status.textContent = describe ?? (turn === 'w' ? '轮到白方走子' : '轮到黑方走子');
            }

            render();

            if (mode === 'ai' && turn === 'b') {
                status.textContent = '电脑思考中…';

                window.setTimeout(() => {
                    if (gameOver) {
                        return;
                    }

                    const move = bestAiMove(2);

                    if (! move) {
                        return;
                    }

                    const piece = board[move.from[0]][move.from[1]];
                    const promotion = piece.type === 'P' && (move.to[0] === 0 || move.to[0] === 7) ? 'Q' : undefined;
                    makeMove(move.from[0], move.from[1], move.to[0], move.to[1], promotion);
                    render();
                    // 着法说明交给 afterMove 保留，否则会被「轮到白方走子」覆盖掉
                    afterMove(describeMove(piece, move.from, move.to, '电脑走了 '));
                }, 300);
            }
        };

        const click = (row, column) => {
            if (gameOver || pendingPromotion) {
                return;
            }

            if (mode === 'ai' && turn === 'b') {
                return;
            }

            // 再点一次已选中的棋子 = 取消选择
            if (selected && selected[0] === row && selected[1] === column) {
                selected = null;
                validMoves = [];
                status.textContent = '已取消选择';
                render();

                return;
            }

            if (selected) {
                const [fromRow, fromColumn] = selected;

                if (validMoves.some(([r, c]) => r === row && c === column)) {
                    const moving = board[fromRow][fromColumn];

                    if (moving.type === 'P' && (row === 0 || row === 7)) {
                        showPromotion(fromRow, fromColumn, row, column);

                        return;
                    }

                    makeMove(fromRow, fromColumn, row, column);
                    selected = null;
                    validMoves = [];
                    render();
                    afterMove(describeMove(moving, [fromRow, fromColumn], [row, column]));

                    return;
                }
            }

            const piece = at(row, column);

            if (piece && piece.color === turn) {
                selected = [row, column];
                validMoves = legalMoves(row, column);
                const square = `${COORD_FILES[column]}${8 - row}`;
                status.textContent = validMoves.length > 0
                    ? `${NAMES[piece.type]}（${square}）可走 ${validMoves.length} 步，点高亮格落子`
                    : `${NAMES[piece.type]}（${square}）暂时没有可走的格子`;
                render();

                return;
            }

            selected = null;
            validMoves = [];
            render();
        };

        for (let row = 0; row < 8; row++) {
            const line = [];
            const pieceLine = [];

            for (let column = 0; column < 8; column++) {
                const square = document.createElement('button');
                square.type = 'button';
                square.className = 'g-chess-square';
                square.setAttribute('aria-label', `${COORD_FILES[column]}${8 - row}`);
                square.addEventListener('click', () => click(row, column));

                // 坐标角标：底行标 a-h，首列标 8-1
                if (row === 7) {
                    const file = document.createElement('span');
                    file.className = 'g-chess-coord is-file';
                    file.textContent = COORD_FILES[column];
                    square.append(file);
                }

                if (column === 0) {
                    const rank = document.createElement('span');
                    rank.className = 'g-chess-coord is-rank';
                    rank.textContent = String(8 - row);
                    square.append(rank);
                }

                const pieceElement = document.createElement('span');
                pieceElement.className = 'g-chess-piece';
                square.append(pieceElement);

                boardElement.append(square);
                line.push(square);
                pieceLine.push(pieceElement);
            }

            squares.push(line);
            pieceElements.push(pieceLine);
        }

        const toggleMode = () => {
            mode = mode === 'ai' ? 'friend' : 'ai';
            modeButton.textContent = mode === 'ai' ? '双人对战' : '人机对战';
            start();
        };

        const start = () => {
            initBoard();
            overlay.hide();
            const picker = overlay.element.querySelector('[data-promotion]');
            picker?.remove();
            status.textContent = mode === 'ai' ? '你执白，点棋子选棋' : '双人对战：白方先走';
            render();
        };

        start();

        return () => {};
    },
};
