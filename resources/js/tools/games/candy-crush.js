/**
 * 消消乐 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的规则与节奏：8×8 棋盘、六种糖果、每 100 毫秒跑一轮
 * 「先检查四连（横竖）再检查三连（横竖）→ 消除 → 上方掉落补充」，
 * 四连加 4 分、三连加 3 分，并提供「无尽模式」与「限时模式（120 秒）」。
 * 相对原实现：糖果由远程 PNG 换成本站色块 + 符号绘制，交换操作改成「点一个再点相邻格」（触屏可用），
 * 限时结束用遮罩代替 alert，并补上最高分记录。
 */

import { createBar, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const SIZE = 8;
const TICK_MS = 100;
const TIMED_SECONDS = 120;

const CANDIES = [
    { color: '#ef4444', face: '🍓' },
    { color: '#3b82f6', face: '🫐' },
    { color: '#22c55e', face: '🍏' },
    { color: '#eab308', face: '🍋' },
    { color: '#f97316', face: '🍊' },
    { color: '#a855f7', face: '🍇' },
];

const STYLES = `
.g-candy-crush-board {
    display: grid;
    width: 100%;
    max-width: 26rem;
    aspect-ratio: 1 / 1;
    grid-template-columns: repeat(8, minmax(0, 1fr));
    gap: 3px;
    border-radius: 1rem;
    background: var(--color-slate-200);
    padding: 4px;
    touch-action: manipulation;
}
.g-candy-crush-cell {
    display: grid;
    place-items: center;
    border: 0;
    border-radius: 0.5rem;
    font-size: clamp(0.8rem, 3.4vw, 1.15rem);
    cursor: pointer;
    transition: transform 0.1s ease, box-shadow 0.15s ease;
}
.g-candy-crush-cell.is-picked {
    box-shadow: 0 0 0 3px #6366f1;
    transform: scale(0.94);
}
.g-candy-crush-cell.is-empty {
    background: var(--color-slate-100);
    cursor: default;
}
`;

export default {
    id: 'candy-crush',
    name: '消消乐',
    desc: '交换相邻糖果组成三连或四连来消除得分。',
    tags: ['消除', '鼠标 / 触控'],
    how: [
        '点一个糖果再点它上下左右相邻的糖果即可交换，只有相邻两格能换',
        '连成三个一线得 3 分、四个一线得 4 分，消除后上方糖果会掉落补充',
        '可选无尽模式或 120 秒限时模式，限时结束会结算得分并记录最高分',
    ],

    mount(root) {
        useGameStyles('candy-crush', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['time', '剩余时间', '无尽模式'],
            ['best', '最高分', readBest('candy-crush')],
        ]);

        const modeSelect = document.createElement('select');
        modeSelect.className = 'rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600';
        [['endless', '无尽模式'], ['timed', '限时 120 秒']].forEach(([value, label]) => {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = label;
            modeSelect.append(option);
        });
        bar.actions.append(modeSelect);
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'g-candy-crush-board';
        stage.append(board);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点两个相邻的糖果交换位置';
        stage.append(status);

        const overlay = createOverlay(stage);

        const cells = [];
        let values = [];
        let picked = null;
        let score = 0;
        let timeLeft = 0;
        let loopTimer = null;
        let clockTimer = null;
        let running = false;
        let mode = 'endless';

        const randomCandy = () => Math.floor(Math.random() * CANDIES.length);

        const paintCell = (index) => {
            const cell = cells[index];
            const value = values[index];

            if (value === null || value === undefined) {
                cell.textContent = '';
                cell.classList.add('is-empty');
                cell.style.backgroundColor = '';

                return;
            }

            cell.classList.remove('is-empty');
            cell.style.backgroundColor = CANDIES[value].color;
            cell.textContent = CANDIES[value].face;
        };

        const buildBoard = () => {
            board.replaceChildren();
            cells.length = 0;
            values = new Array(SIZE * SIZE).fill(0).map(() => randomCandy());

            for (let index = 0; index < SIZE * SIZE; index++) {
                const cell = document.createElement('button');
                cell.type = 'button';
                cell.className = 'g-candy-crush-cell';
                cell.addEventListener('click', () => pick(index));
                board.append(cell);
                cells.push(cell);
                paintCell(index);
            }
        };

        const paintBar = () => {
            bar.set('score', score);
            bar.set('best', Math.max(readBest('candy-crush'), score));
            bar.set('time', mode === 'timed' ? `${timeLeft} 秒` : '无尽模式');
        };

        /** 交换：只允许上下左右相邻的两格 */
        const pick = (index) => {
            if (! running) {
                return;
            }

            if (picked === null) {
                picked = index;
                cells[index].classList.add('is-picked');

                return;
            }

            if (picked === index) {
                cells[index].classList.remove('is-picked');
                picked = null;

                return;
            }

            const row = Math.floor(picked / SIZE);
            const column = picked % SIZE;
            const nextRow = Math.floor(index / SIZE);
            const nextColumn = index % SIZE;
            const adjacent = Math.abs(row - nextRow) + Math.abs(column - nextColumn) === 1;

            cells[picked].classList.remove('is-picked');

            if (! adjacent) {
                picked = index;
                cells[index].classList.add('is-picked');

                return;
            }

            const from = picked;
            picked = null;

            [values[from], values[index]] = [values[index], values[from]];
            paintCell(from);
            paintCell(index);
            status.textContent = '已交换，等待消除结算…';
        };

        const blank = (indexes) => {
            indexes.forEach((index) => {
                values[index] = null;
                paintCell(index);
            });
        };

        /** 与原实现一致：先检查横向四连、纵向四连，再检查三连 */
        const checkMatches = () => {
            let matched = false;

            for (let index = 0; index < SIZE * SIZE - 3; index++) {
                if (index % SIZE >= SIZE - 3) {
                    continue;
                }

                const line = [index, index + 1, index + 2, index + 3];
                const color = values[line[0]];

                if (color !== null && line.every((cell) => values[cell] === color)) {
                    score += 4;
                    blank(line);
                    matched = true;
                }
            }

            for (let index = 0; index < SIZE * (SIZE - 3); index++) {
                const line = [index, index + SIZE, index + 2 * SIZE, index + 3 * SIZE];
                const color = values[line[0]];

                if (color !== null && line.every((cell) => values[cell] === color)) {
                    score += 4;
                    blank(line);
                    matched = true;
                }
            }

            for (let index = 0; index < SIZE * SIZE - 2; index++) {
                if (index % SIZE >= SIZE - 2) {
                    continue;
                }

                const line = [index, index + 1, index + 2];
                const color = values[line[0]];

                if (color !== null && line.every((cell) => values[cell] === color)) {
                    score += 3;
                    blank(line);
                    matched = true;
                }
            }

            for (let index = 0; index < SIZE * (SIZE - 2); index++) {
                const line = [index, index + SIZE, index + 2 * SIZE];
                const color = values[line[0]];

                if (color !== null && line.every((cell) => values[cell] === color)) {
                    score += 3;
                    blank(line);
                    matched = true;
                }
            }

            return matched;
        };

        /** 空位从上方掉落，最上面一行补新糖果 */
        const collapse = () => {
            for (let index = 0; index < SIZE; index++) {
                if (values[index] === null) {
                    values[index] = randomCandy();
                    paintCell(index);
                }
            }

            for (let index = 0; index < SIZE * (SIZE - 1); index++) {
                if (values[index + SIZE] === null && values[index] !== null) {
                    values[index + SIZE] = values[index];
                    values[index] = null;
                    paintCell(index + SIZE);
                    paintCell(index);
                }
            }
        };

        const tick = () => {
            if (! running) {
                return;
            }

            if (checkMatches()) {
                paintBar();
                status.textContent = '消除成功！';
            }

            collapse();
        };

        const finish = (reason) => {
            running = false;
            window.clearInterval(loopTimer);
            window.clearInterval(clockTimer);
            loopTimer = null;
            clockTimer = null;
            picked = null;
            const best = saveBest('candy-crush', score);
            paintBar();

            overlay.show({
                heading: reason === 'time' ? '时间到' : '本局结束',
                message: `得分 ${score}，最高分 ${best}。`,
                label: '再来一局',
                onAction: () => reset(),
            });
        };

        const reset = () => {
            window.clearInterval(loopTimer);
            window.clearInterval(clockTimer);
            mode = modeSelect.value;
            score = 0;
            picked = null;
            running = true;
            timeLeft = mode === 'timed' ? TIMED_SECONDS : 0;
            overlay.hide();
            buildBoard();
            paintBar();
            status.textContent = mode === 'timed' ? '限时 120 秒，尽量多消几组' : '点两个相邻的糖果交换位置';

            loopTimer = window.setInterval(tick, TICK_MS);

            if (mode === 'timed') {
                clockTimer = window.setInterval(() => {
                    timeLeft -= 1;
                    paintBar();

                    if (timeLeft <= 0) {
                        finish('time');
                    }
                }, 1000);
            }
        };

        modeSelect.addEventListener('change', () => reset());
        reset();

        return () => {
            running = false;
            window.clearInterval(loopTimer);
            window.clearInterval(clockTimer);
        };
    },
};
