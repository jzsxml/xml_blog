/**
 * 2048 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 相对原始实现做了三处修正：跨行合并的边界判断、满盘时随机补位可能死循环、
 * 以及只在棋盘真的发生变化时才生成新数字；界面按本站样式重写并补上撤销与触控。
 */

import { bindSwipe, createBar, createOverlay, createStage, readBest, saveBest } from './shell.js';

const SIZE = 4;
const BEST_KEY = '2048';

/** 参考原站配色，按数值给出方块底色与文字颜色 */
const PALETTE = {
    0: ['#cdc1b4', '#776e65'],
    2: ['#eee4da', '#776e65'],
    4: ['#ede0c8', '#776e65'],
    8: ['#f2b179', '#f9f6f2'],
    16: ['#ffcea4', '#f9f6f2'],
    32: ['#e8c064', '#f9f6f2'],
    64: ['#ffab6e', '#f9f6f2'],
    128: ['#fd9982', '#f9f6f2'],
    256: ['#ead79c', '#f9f6f2'],
    512: ['#76daff', '#f9f6f2'],
    1024: ['#beeaa5', '#f9f6f2'],
    2048: ['#d7d4f0', '#776e65'],
};

export default {
    id: 'g2048',
    name: '2048',
    desc: '滑动合并相同的数字，凑出 2048 方块。',
    tags: ['数字', '键盘 / 触控'],
    how: [
        '↑ ↓ ← → 或 W A S D 移动方块，手机上可直接在棋盘上滑动',
        '两个相同数字相撞会合并成两倍，每步之后会随机出现一个 2',
        '凑出 2048 即获胜，也可以继续挑战更高分；「撤销一步」可回退最近一次移动',
    ],

    mount(root) {
        const stage = createStage(root);

        const CELLS = SIZE * SIZE;
        const bar = createBar([
            ['score', '得分'],
            ['best', '最高', readBest(BEST_KEY)],
            ['moves', '步数'],
        ]);
        const undoButton = bar.button('撤销一步', () => undo(), {});
        bar.button('重新开始', () => reset(), { primary: true });

        undoButton.disabled = true;
        undoButton.classList.add('opacity-50');
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'grid w-full aspect-square max-w-md grid-cols-4 gap-2 rounded-2xl bg-slate-200 p-2 sm:gap-3 sm:p-3';
        stage.append(board);

        const cells = [];

        for (let index = 0; index < CELLS; index++) {
            const cell = document.createElement('div');
            cell.className = 'grid place-items-center rounded-xl font-bold transition-colors duration-150';
            cell.style.fontSize = 'clamp(1rem, 5vw, 1.75rem)';
            board.append(cell);
            cells.push(cell);
        }

        const overlay = createOverlay(stage);

        let values = new Array(CELLS).fill(0);
        let score = 0;
        let moves = 0;
        let history = [];
        let reached2048 = false;
        let finished = false;

        const paint = () => {
            cells.forEach((cell, index) => {
                const value = values[index];
                const [background, color] = PALETTE[value] ?? ['#3c3a32', '#f9f6f2'];

                cell.textContent = value === 0 ? '' : String(value);
                cell.style.backgroundColor = background;
                cell.style.color = color;
                cell.style.fontSize = value >= 1024 ? 'clamp(0.9rem, 4vw, 1.4rem)' : 'clamp(1rem, 5vw, 1.75rem)';
            });

            bar.set('score', score);
            bar.set('best', readBest(BEST_KEY));
            bar.set('moves', moves);
        };

        /** 随机在空格里放一个 2（棋盘已满时不再补位，避免死循环） */
        const spawn = () => {
            const empty = values.map((value, index) => (value === 0 ? index : -1)).filter((index) => index >= 0);

            if (empty.length === 0) {
                return false;
            }

            values[empty[Math.floor(Math.random() * empty.length)]] = Math.random() < 0.9 ? 2 : 4;

            return true;
        };

        /** 压缩 + 合并一行（数组顺序即「向左合并」） */
        const slideLine = (line) => {
            const numbers = line.filter((value) => value !== 0);
            const merged = [];
            let gained = 0;

            for (let index = 0; index < numbers.length; index++) {
                if (numbers[index] === numbers[index + 1]) {
                    const doubled = numbers[index] * 2;
                    merged.push(doubled);
                    gained += doubled;
                    index++;
                } else {
                    merged.push(numbers[index]);
                }
            }

            while (merged.length < SIZE) {
                merged.push(0);
            }

            return { line: merged, gained };
        };

        /** 四个方向各自的行 / 列下标顺序（数组顺序表示「往这边合并」） */
        const buildLines = (byRow, reversed) => Array.from({ length: SIZE }, (_, line) => {
            const indexes = Array.from({ length: SIZE }, (_, step) => (
                byRow ? line * SIZE + step : step * SIZE + line
            ));

            return reversed ? indexes.reverse() : indexes;
        });

        const LINES = {
            left: buildLines(true, false),
            right: buildLines(true, true),
            up: buildLines(false, false),
            down: buildLines(false, true),
        };

        const move = (direction) => {
            if (finished) {
                return;
            }

            const previous = values.slice();
            const next = previous.slice();
            let gained = 0;

            LINES[direction].forEach((indexes) => {
                const { line, gained: lineGain } = slideLine(indexes.map((index) => previous[index]));
                gained += lineGain;
                indexes.forEach((index, step) => {
                    next[index] = line[step];
                });
            });

            if (next.every((value, index) => value === previous[index])) {
                checkFinished();

                return;
            }

            history.push({ values: previous, score });
            history = history.slice(-20);
            undoButton.disabled = false;
            undoButton.classList.remove('opacity-50');

            values = next;
            score += gained;
            moves += 1;
            saveBest(BEST_KEY, score);

            spawn();
            paint();
            checkFinished();
        };

        const maxValue = () => Math.max(...values);

        const checkFinished = () => {
            if (! reached2048 && maxValue() >= 2048) {
                reached2048 = true;
                saveBest(BEST_KEY, Math.max(score, readBest(BEST_KEY)));
                paint();
                overlay.show({
                    heading: '达成 2048！🎉',
                    message: `用了 ${moves} 步，当前得分 ${score}。可以继续挑战更高分。`,
                    label: '继续游戏',
                    onAction: () => {},
                });

                return;
            }

            if (canMove()) {
                return;
            }

            finished = true;
            saveBest(BEST_KEY, score);
            paint();
            overlay.show({
                heading: '没有可以移动的方块了',
                message: `本局得分 ${score}，最高分 ${readBest(BEST_KEY)}。`,
                label: '重新开始',
                onAction: () => reset(),
            });
        };

        /** 是否还有可行的移动（有空格或相邻同值即可） */
        const canMove = () => {
            if (values.includes(0)) {
                return true;
            }

            for (let row = 0; row < SIZE; row++) {
                for (let column = 0; column < SIZE; column++) {
                    const value = values[row * SIZE + column];

                    if (column + 1 < SIZE && values[row * SIZE + column + 1] === value) {
                        return true;
                    }

                    if (row + 1 < SIZE && values[(row + 1) * SIZE + column] === value) {
                        return true;
                    }
                }
            }

            return false;
        };

        const undo = () => {
            const snapshot = history.pop();

            if (! snapshot) {
                return;
            }

            values = snapshot.values;
            score = snapshot.score;
            finished = false;
            overlay.hide();
            paint();

            if (history.length === 0) {
                undoButton.disabled = true;
                undoButton.classList.add('opacity-50');
            }
        };

        const reset = () => {
            values = new Array(CELLS).fill(0);
            score = 0;
            moves = 0;
            history = [];
            reached2048 = false;
            finished = false;
            undoButton.disabled = true;
            undoButton.classList.add('opacity-50');
            overlay.hide();
            spawn();
            spawn();
            paint();
        };

        const KEY_MAP = {
            ArrowLeft: 'left', ArrowRight: 'right', ArrowUp: 'up', ArrowDown: 'down',
            a: 'left', d: 'right', w: 'up', s: 'down', A: 'left', D: 'right', W: 'up', S: 'down',
        };

        const onKeydown = (event) => {
            const direction = KEY_MAP[event.key];

            if (! direction || event.metaKey || event.ctrlKey) {
                return;
            }

            event.preventDefault();
            move(direction);
        };

        window.addEventListener('keydown', onKeydown);
        const unbindSwipe = bindSwipe(board, (direction) => move(direction));

        reset();

        return () => {
            window.removeEventListener('keydown', onKeydown);
            unbindSwipe();
        };
    },
};
