/**
 * 井字棋 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保持原实现的 8 种连线判定与「重新开始」流程，
 * 棋子由图片改成本站文字符号，并额外提供人机对战与战绩统计。
 */

import { createBar, createOverlay, createStage } from './shell.js';

const LINES = [
    [0, 1, 2], [3, 4, 5], [6, 7, 8],
    [0, 3, 6], [1, 4, 7], [2, 5, 8],
    [0, 4, 8], [2, 4, 6],
];

export default {
    id: 'tictactoe',
    name: '井字棋',
    desc: '三连成线即胜，可双人对战或挑战电脑。',
    tags: ['棋类', '鼠标 / 触控'],
    how: [
        '轮流在 3×3 棋盘上落子，先连成一条线（横 / 竖 / 斜）者获胜',
        '默认与电脑对战（电脑会先堵你的连线），也可切换成双人对战',
        '点「重新开始」清空棋盘，右侧记录累计胜负平局数',
    ],

    mount(root) {
        const stage = createStage(root);

        const bar = createBar([
            ['score', '你 / X 胜'],
            ['draw', '平局'],
        ]);
        const modeButton = bar.button('双人对战', () => toggleMode());
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const status = document.createElement('p');
        status.className = 'text-sm font-medium text-slate-600';
        stage.append(status);

        const board = document.createElement('div');
        board.className = 'grid w-full max-w-sm grid-cols-3 gap-2';
        stage.append(board);

        const overlay = createOverlay(stage);

        const cells = [];

        for (let index = 0; index < 9; index++) {
            const cell = document.createElement('button');
            cell.type = 'button';
            cell.className = 'game-ttt-cell aspect-square';
            cell.dataset.index = String(index);
            cell.addEventListener('click', () => play(index));
            board.append(cell);
            cells.push(cell);
        }

        let options = new Array(9).fill('');
        let player = 'X';
        let running = false;
        let aiMode = true;
        let wins = 0;
        let draws = 0;

        const paint = () => {
            cells.forEach((cell, index) => {
                cell.textContent = options[index] === 'X' ? '✕' : options[index] === 'O' ? '◯' : '';
                cell.classList.toggle('is-x', options[index] === 'X');
                cell.classList.toggle('is-o', options[index] === 'O');
            });

            bar.set('score', wins);
            bar.set('draw', draws);
        };

        const play = (index) => {
            if (options[index] !== '' || ! running) {
                return;
            }

            options[index] = player;
            paint();

            if (settle()) {
                return;
            }

            player = player === 'X' ? 'O' : 'X';
            status.textContent = aiMode ? '电脑思考中…' : `轮到 ${player} 落子`;

            if (aiMode && player === 'O') {
                window.setTimeout(() => {
                    if (! running) {
                        return;
                    }

                    const move = chooseMove();
                    options[move] = 'O';
                    paint();

                    if (! settle()) {
                        player = 'X';
                        status.textContent = '轮到你落子';
                    }
                }, 260);
            }
        };

        /** 结算：返回 true 表示本局已结束 */
        const settle = () => {
            for (const [a, b, c] of LINES) {
                if (options[a] !== '' && options[a] === options[b] && options[b] === options[c]) {
                    running = false;
                    [a, b, c].forEach((index) => cells[index].classList.add('is-win'));
                    const winner = options[a];

                    if (winner === 'X') {
                        wins += 1;
                    }

                    paint();
                    status.textContent = winner === 'X' ? '你赢了 🎉' : aiMode ? '电脑获胜' : 'O 获胜';

                    if (aiMode && winner === 'O') {
                        overlay.show({
                            heading: '电脑获胜',
                            message: '再试一次？电脑会优先堵住你的连线。',
                            label: '再来一局',
                            onAction: () => reset(),
                        });
                    } else if (! aiMode) {
                        overlay.show({
                            heading: `${winner} 获胜 🎉`,
                            message: '点「重新开始」清空棋盘继续对战。',
                            label: '再来一局',
                            onAction: () => reset(),
                        });
                    }

                    return true;
                }
            }

            if (! options.includes('')) {
                running = false;
                draws += 1;
                paint();
                status.textContent = '平局';
                overlay.show({
                    heading: '平局',
                    message: '棋盘已满，谁都没能连成三子。',
                    label: '再来一局',
                    onAction: () => reset(),
                });

                return true;
            }

            return false;
        };

        /** 电脑走子：先看自己能否直接赢，再看要不要堵住对手，否则优先占中心 / 角 */
        const chooseMove = () => {
            const empty = options.map((value, index) => (value === '' ? index : -1)).filter((index) => index >= 0);

            const findLine = (mark) => {
                for (const line of LINES) {
                    const marks = line.filter((index) => options[index] === mark);
                    const blanks = line.filter((index) => options[index] === '');

                    if (marks.length === 2 && blanks.length === 1) {
                        return blanks[0];
                    }
                }

                return -1;
            };

            const winning = findLine('O');

            if (winning >= 0) {
                return winning;
            }

            const blocking = findLine('X');

            if (blocking >= 0) {
                return blocking;
            }

            const preferred = [4, 0, 2, 6, 8, 1, 3, 5, 7];

            return preferred.find((index) => empty.includes(index)) ?? empty[0];
        };

        const toggleMode = () => {
            aiMode = ! aiMode;
            modeButton.textContent = aiMode ? '双人对战' : '人机对战';
            reset();
        };

        const reset = () => {
            options = new Array(9).fill('');
            player = 'X';
            running = true;
            overlay.hide();
            cells.forEach((cell) => cell.classList.remove('is-win'));
            paint();
            status.textContent = aiMode ? '轮到你落子（你先手 ✕）' : '轮到 X 落子';
        };

        reset();

        return () => {};
    },
};
