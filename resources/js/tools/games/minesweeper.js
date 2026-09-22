/**
 * 扫雷 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保持原实现的 8×8 / 10 雷、洪水式展开与插旗逻辑，
 * 改为模块化并补上：右键插旗、计时、剩余雷数、胜利提示（原实现直接改写雷数文本）。
 */

import { createBar, createOverlay, createStage } from './shell.js';

const ROWS = 8;
const COLUMNS = 8;
const MINES = 10;

/** 数字配色沿用经典扫雷方案 */
const NUMBER_COLORS = {
    1: '#1d4ed8',
    2: '#15803d',
    3: '#dc2626',
    4: '#6d28d9',
    5: '#b45309',
    6: '#0e7490',
    7: '#334155',
    8: '#831843',
};

export default {
    id: 'minesweeper',
    name: '扫雷',
    desc: '8×8 棋盘藏着 10 颗雷，翻开所有安全格子即获胜。',
    tags: ['推理', '鼠标 / 触控'],
    how: [
        '左键翻开格子，翻到雷就结束；数字表示周围 8 格里的雷数',
        '右键（触屏长按）插旗标记可疑的雷，再点一次取消',
        '也可以先点「插旗模式」再点格子插旗；翻完所有非雷格子即获胜',
    ],

    mount(root) {
        const stage = createStage(root);

        const bar = createBar([
            ['mines', '剩余雷', MINES],
            ['time', '用时', '0 秒'],
        ]);
        const flagButton = bar.button('插旗模式', () => toggleFlag());
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'game-mine-board w-full max-w-md';
        stage.append(board);

        const overlay = createOverlay(stage);

        let mines = new Set();
        let revealed = 0;
        let flagMode = false;
        let over = false;
        let startedAt = 0;
        let timer = null;
        const tiles = [];

        const buildBoard = () => {
            mines = new Set();
            revealed = 0;
            over = false;
            flagMode = false;
            flagButton.textContent = '插旗模式';
            flagButton.classList.remove('tool-btn');
            tiles.length = 0;

            while (mines.size < MINES) {
                mines.add(`${Math.floor(Math.random() * ROWS)}-${Math.floor(Math.random() * COLUMNS)}`);
            }

            board.replaceChildren();

            for (let row = 0; row < ROWS; row++) {
                const line = [];

                for (let column = 0; column < COLUMNS; column++) {
                    const tile = document.createElement('button');
                    tile.type = 'button';
                    tile.className = 'game-mine-tile';
                    tile.textContent = '';
                    tile.dataset.id = `${row}-${column}`;
                    tile.addEventListener('click', () => clickTile(row, column));
                    tile.addEventListener('contextmenu', (event) => {
                        event.preventDefault();
                        toggleFlagOn(row, column);
                    });
                    board.append(tile);
                    line.push(tile);
                }

                tiles.push(line);
            }

            bar.set('mines', MINES);
            bar.set('time', '0 秒');
        };

        const flagCount = () => tiles.flat().filter((tile) => tile.dataset.flag === '1').length;

        const refreshMineCount = () => bar.set('mines', Math.max(0, MINES - flagCount()));

        const startTimer = () => {
            if (timer) {
                return;
            }

            startedAt = Date.now();
            timer = window.setInterval(() => {
                bar.set('time', `${Math.floor((Date.now() - startedAt) / 1000)} 秒`);
            }, 1000);
        };

        const toggleFlag = () => {
            flagMode = ! flagMode;
            flagButton.textContent = flagMode ? '插旗中…' : '插旗模式';
            flagButton.classList.toggle('tool-btn', flagMode);
        };

        const toggleFlagOn = (row, column) => {
            const tile = tiles[row][column];

            if (over || tile.dataset.open === '1') {
                return;
            }

            const flagged = tile.dataset.flag === '1';
            tile.dataset.flag = flagged ? '0' : '1';
            tile.textContent = flagged ? '' : '🚩';
            tile.classList.toggle('game-mine-flag', ! flagged);
            refreshMineCount();
        };

        const clickTile = (row, column) => {
            const tile = tiles[row][column];

            if (over || tile.dataset.open === '1') {
                return;
            }

            if (flagMode) {
                toggleFlagOn(row, column);

                return;
            }

            startTimer();

            if (tile.dataset.flag === '1') {
                return;
            }

            if (mines.has(`${row}-${column}`)) {
                finish(false);
                revealMines();

                return;
            }

            checkMine(row, column);

            if (revealed === ROWS * COLUMNS - MINES) {
                finish(true);
            }
        };

        const nearMines = (row, column) => {
            if (row < 0 || row >= ROWS || column < 0 || column >= COLUMNS) {
                return 0;
            }

            return mines.has(`${row}-${column}`) ? 1 : 0;
        };

        const countAround = (row, column) => {
            let count = 0;

            for (let dr = -1; dr <= 1; dr++) {
                for (let dc = -1; dc <= 1; dc++) {
                    if (dr !== 0 || dc !== 0) {
                        count += nearMines(row + dr, column + dc);
                    }
                }
            }

            return count;
        };

        /** 洪水式展开（与原实现一致：0 雷的格子会继续展开 8 个邻居） */
        const checkMine = (row, column) => {
            if (row < 0 || row >= ROWS || column < 0 || column >= COLUMNS) {
                return;
            }

            const tile = tiles[row][column];

            if (tile.dataset.open === '1' || tile.dataset.flag === '1') {
                return;
            }

            tile.dataset.open = '1';
            tile.classList.add('game-mine-open');
            revealed += 1;

            const count = countAround(row, column);

            if (count > 0) {
                tile.textContent = String(count);
                tile.style.color = NUMBER_COLORS[count] ?? '#334155';

                return;
            }

            tile.textContent = '';

            for (let dr = -1; dr <= 1; dr++) {
                for (let dc = -1; dc <= 1; dc++) {
                    if (dr !== 0 || dc !== 0) {
                        checkMine(row + dr, column + dc);
                    }
                }
            }
        };

        const revealMines = () => {
            mines.forEach((id) => {
                const [row, column] = id.split('-').map(Number);
                const tile = tiles[row][column];
                tile.textContent = '💣';
                tile.classList.add('game-mine-boom');
            });
        };

        const finish = (win) => {
            over = true;
            window.clearInterval(timer);
            timer = null;

            const seconds = startedAt === 0 ? 0 : Math.floor((Date.now() - startedAt) / 1000);

            if (win) {
                mines.forEach((id) => {
                    const [row, column] = id.split('-').map(Number);
                    tiles[row][column].textContent = '🚩';
                });
                bar.set('mines', 0);
            }

            overlay.show({
                heading: win ? '全部排雷完成 🎉' : '踩到雷了',
                message: win ? `用时 ${seconds} 秒。` : '换个思路再试一次吧。',
                label: win ? '再来一局' : '重新开始',
                onAction: () => reset(),
            });
        };

        const reset = () => {
            window.clearInterval(timer);
            timer = null;
            overlay.hide();
            buildBoard();
        };

        reset();

        return () => {
            window.clearInterval(timer);
        };
    },
};
