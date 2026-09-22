/**
 * 海战棋 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的全部规则与 AI：10×10 海域、五艘舰船（航母 5 / 战列舰 4 / 巡洋舰 3 / 潜艇 3 / 驱逐舰 2）、
 * 布阵阶段可选船、悬停预览合法性、R 或按钮旋转、双击已放置的船可以拿回来重放；
 * 战斗中命中 / 击沉分别标记，全部击沉即获胜；AI 三档分别是「随机」「命中后打上下左右（带搜索队列）」
 * 「再加沿轴线延伸补射 + 棋盘奇偶格搜索」；玩家每次射击后 AI 延迟 400-600 毫秒还击。
 * 相对原实现：文案中文化，界面用本站样式重绘，并补上射击与命中统计。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

const SIZE = 10;
const FLEET = [
    { id: 'carrier', name: '航母', length: 5 },
    { id: 'battleship', name: '战列舰', length: 4 },
    { id: 'cruiser', name: '巡洋舰', length: 3 },
    { id: 'submarine', name: '潜艇', length: 3 },
    { id: 'destroyer', name: '驱逐舰', length: 2 },
];

const LEVELS = {
    easy: { label: '简单（随机射击）' },
    medium: { label: '中等（命中后追打四周）' },
    hard: { label: '困难（轴线补射 + 奇偶搜索）' },
};

const STYLES = `
.g-battleship-boards {
    display: grid;
    gap: 1rem;
    width: 100%;
}
@media (min-width: 640px) {
    .g-battleship-boards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
.g-battleship-board {
    display: grid;
    grid-template-columns: repeat(10, minmax(0, 1fr));
    gap: 2px;
    width: 100%;
    border-radius: 0.75rem;
    background: var(--color-slate-300);
    padding: 3px;
}
.g-battleship-cell {
    aspect-ratio: 1 / 1;
    border: 0;
    border-radius: 3px;
    background: #0ea5e9;
    cursor: pointer;
    font-size: 0.55rem;
    line-height: 1;
    color: #fff;
    transition: background-color 0.12s ease;
}
.g-battleship-cell.is-ship {
    background: #334155;
}
.g-battleship-cell.is-miss {
    background: #7dd3fc;
}
.g-battleship-cell.is-hit {
    background: #f97316;
}
.g-battleship-cell.is-sunk {
    background: #b91c1c;
}
.g-battleship-cell.is-preview-valid {
    background: #22c55e;
}
.g-battleship-cell.is-preview-invalid {
    background: #ef4444;
}
.g-battleship-ship-chip {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    border-radius: 9999px;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.3rem 0.7rem;
    font-size: 0.75rem;
    color: var(--color-slate-600);
    cursor: pointer;
}
.g-battleship-ship-chip.is-placed {
    opacity: 0.45;
    cursor: default;
}
.g-battleship-ship-chip.is-selected {
    border-color: #6366f1;
    background: var(--color-indigo-50);
    color: #4338ca;
}
.g-battleship-ship-chip i {
    display: inline-block;
    width: 0.55rem;
    height: 0.55rem;
    border-radius: 2px;
    background: #334155;
}
`;

export default {
    id: 'battleship',
    name: '海战棋',
    desc: '布阵后轮流开炮，先击沉对方全部舰船者获胜。',
    tags: ['策略', '鼠标 / 触控'],
    how: [
        '布阵阶段：点下方的舰船选中它，再点左边自己的海域放置；按 R 或点「旋转」切换横竖，双击已放的船可以拿回来',
        '放好五艘船后点「开战」，然后点右侧敌方海域开炮：橙色是命中、红色是击沉、浅蓝是落空',
        '先击沉对方全部舰船即获胜；三档难度对应 AI 的随机射击 / 命中后追打四周 / 轴线补射加奇偶搜索',
    ],

    mount(root) {
        useGameStyles('battleship', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['phase', '阶段', '布阵'],
            ['ships', '我方存活', FLEET.length],
            ['enemy', '敌方存活', FLEET.length],
            ['shots', '我方开炮', 0],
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

        const rotateButton = bar.button('旋转', () => rotate());
        const readyButton = bar.button('开战', () => startCombat(), { primary: true });
        bar.button('重新布阵', () => startPlacement(), { primary: true });
        stage.append(bar.element);

        const tray = document.createElement('div');
        tray.className = 'flex w-full flex-wrap gap-2';
        stage.append(tray);

        const boards = document.createElement('div');
        boards.className = 'g-battleship-boards';

        const playerBox = document.createElement('div');
        playerBox.className = 'space-y-1.5';
        const playerLabel = document.createElement('p');
        playerLabel.className = 'text-xs font-medium text-slate-400';
        playerLabel.textContent = '我方海域（布阵时点这里放船，双击拿回）';
        const playerBoard = document.createElement('div');
        playerBoard.className = 'g-battleship-board';
        playerBox.append(playerLabel, playerBoard);

        const enemyBox = document.createElement('div');
        enemyBox.className = 'space-y-1.5';
        const enemyLabel = document.createElement('p');
        enemyLabel.className = 'text-xs font-medium text-slate-400';
        enemyLabel.textContent = '敌方海域（点格子开炮）';
        const enemyBoard = document.createElement('div');
        enemyBoard.className = 'g-battleship-board';
        enemyBox.append(enemyLabel, enemyBoard);

        boards.append(playerBox, enemyBox);
        stage.append(boards);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点下方舰船，再点自己的海域放置';
        stage.append(status);

        const overlay = createOverlay(stage);

        let level = 'easy';
        let phase = 'placement';
        let horizontal = true;
        let selectedShipId = FLEET[0].id;
        let playerTurn = true;
        let thinking = false;
        let hoverCell = null;
        let shotsFired = 0;

        let playerGrid = [];
        let enemyGrid = [];
        let playerShips = [];
        let enemyShips = [];
        let playerShots = [];
        let enemyShots = [];
        let huntQueue = [];
        let hitCells = [];
        let parity = 0;

        const playerCells = [];
        const enemyCells = [];

        const createGrid = () => Array.from({ length: SIZE }, () => new Array(SIZE).fill(null));

        const inBounds = (row, column) => row >= 0 && row < SIZE && column >= 0 && column < SIZE;

        const shuffle = (list) => {
            const copy = list.slice();

            for (let index = copy.length - 1; index > 0; index--) {
                const swap = Math.floor(Math.random() * (index + 1));
                [copy[index], copy[swap]] = [copy[swap], copy[index]];
            }

            return copy;
        };

        const shipCells = (row, column, length, isHorizontal) => Array.from({ length }, (_, index) => ({
            row: isHorizontal ? row : row + index,
            column: isHorizontal ? column + index : column,
        }));

        const canPlace = (grid, row, column, length, isHorizontal) => shipCells(row, column, length, isHorizontal)
            .every((cell) => inBounds(cell.row, cell.column) && grid[cell.row][cell.column] === null);

        const findShip = (ships, id) => ships.find((ship) => ship.id === id);

        const placeShip = (grid, ships, def, row, column, isHorizontal) => {
            if (! canPlace(grid, row, column, def.length, isHorizontal)) {
                return false;
            }

            const cells = shipCells(row, column, def.length, isHorizontal);
            cells.forEach((cell) => {
                grid[cell.row][cell.column] = def.id;
            });
            ships.push({ ...def, cells, hits: 0, sunk: false });

            return true;
        };

        const removeShip = (grid, ships, id) => {
            const index = ships.findIndex((ship) => ship.id === id);

            if (index < 0) {
                return;
            }

            ships[index].cells.forEach((cell) => {
                grid[cell.row][cell.column] = null;
            });
            ships.splice(index, 1);
        };

        const autoPlaceFleet = (grid, ships) => {
            for (let row = 0; row < SIZE; row++) {
                for (let column = 0; column < SIZE; column++) {
                    grid[row][column] = null;
                }
            }

            ships.length = 0;

            for (const def of FLEET) {
                let placed = false;

                for (let attempt = 0; attempt < 400 && ! placed; attempt++) {
                    placed = placeShip(
                        grid,
                        ships,
                        def,
                        Math.floor(Math.random() * SIZE),
                        Math.floor(Math.random() * SIZE),
                        Math.random() < 0.5,
                    );
                }

                if (! placed) {
                    return false;
                }
            }

            return true;
        };

        const fleetSunk = (ships) => ships.length > 0 && ships.every((ship) => ship.sunk);

        const applyShot = (grid, ships, shots, row, column) => {
            if (shots[row][column] !== null) {
                return null;
            }

            const shipId = grid[row][column];

            if (! shipId) {
                shots[row][column] = 'miss';

                return { result: 'miss', ship: null };
            }

            shots[row][column] = 'hit';
            const ship = findShip(ships, shipId);
            ship.hits += 1;

            if (ship.hits >= ship.length) {
                ship.sunk = true;
                ship.cells.forEach((cell) => {
                    shots[cell.row][cell.column] = 'sunk';
                });

                return { result: 'sunk', ship };
            }

            return { result: 'hit', ship };
        };

        const resetAiMemory = () => {
            huntQueue = [];
            hitCells = [];
            parity = Math.random() < 0.5 ? 0 : 1;
        };

        const neighbors = (row, column) => [
            { row: row - 1, column },
            { row: row + 1, column },
            { row, column: column - 1 },
            { row, column: column + 1 },
        ].filter((cell) => inBounds(cell.row, cell.column));

        const unshotCells = () => {
            const cells = [];

            for (let row = 0; row < SIZE; row++) {
                for (let column = 0; column < SIZE; column++) {
                    if (enemyShots[row][column] === null) {
                        cells.push({ row, column });
                    }
                }
            }

            return cells;
        };

        const enqueueAround = (row, column) => {
            shuffle(neighbors(row, column)).forEach((cell) => {
                if (enemyShots[cell.row][cell.column] !== null) {
                    return;
                }

                if (huntQueue.some((entry) => entry.row === cell.row && entry.column === cell.column)) {
                    return;
                }

                huntQueue.push(cell);
            });
        };

        /** 沿已经命中的轴线继续补射（困难难度） */
        const alignedContinuation = () => {
            if (hitCells.length < 2) {
                return null;
            }

            const rows = hitCells.map((cell) => cell.row);
            const columns = hitCells.map((cell) => cell.column);
            const sameRow = rows.every((row) => row === rows[0]);
            const sameColumn = columns.every((column) => column === columns[0]);

            if (! sameRow && ! sameColumn) {
                return null;
            }

            const candidates = [];

            if (sameRow) {
                const sorted = [...columns].sort((a, b) => a - b);
                const left = sorted[0] - 1;
                const right = sorted[sorted.length - 1] + 1;

                if (inBounds(rows[0], left) && enemyShots[rows[0]][left] === null) {
                    candidates.push({ row: rows[0], column: left });
                }

                if (inBounds(rows[0], right) && enemyShots[rows[0]][right] === null) {
                    candidates.push({ row: rows[0], column: right });
                }
            } else {
                const sorted = [...rows].sort((a, b) => a - b);
                const up = sorted[0] - 1;
                const down = sorted[sorted.length - 1] + 1;

                if (inBounds(up, columns[0]) && enemyShots[up][columns[0]] === null) {
                    candidates.push({ row: up, column: columns[0] });
                }

                if (inBounds(down, columns[0]) && enemyShots[down][columns[0]] === null) {
                    candidates.push({ row: down, column: columns[0] });
                }
            }

            return candidates.length > 0 ? candidates[Math.floor(Math.random() * candidates.length)] : null;
        };

        const pickParityCell = () => {
            const open = unshotCells();
            const matching = open.filter((cell) => (cell.row + cell.column) % 2 === parity);
            const pool = matching.length > 0 ? matching : open;

            return pool.length > 0 ? pool[Math.floor(Math.random() * pool.length)] : null;
        };

        const pickRandom = () => {
            const open = unshotCells();

            return open.length > 0 ? open[Math.floor(Math.random() * open.length)] : null;
        };

        const chooseAiShot = () => {
            if (level === 'easy') {
                return pickRandom();
            }

            huntQueue = huntQueue.filter((cell) => enemyShots[cell.row][cell.column] === null);

            if (level === 'hard') {
                const continuation = alignedContinuation();

                if (continuation) {
                    return continuation;
                }
            }

            while (huntQueue.length > 0) {
                const next = huntQueue.shift();

                if (enemyShots[next.row][next.column] === null) {
                    return next;
                }
            }

            return level === 'hard' ? pickParityCell() : pickRandom();
        };

        const onAiShotResult = (row, column, outcome) => {
            if (level === 'easy') {
                return;
            }

            if (outcome.result === 'hit') {
                hitCells.push({ row, column });
                enqueueAround(row, column);
            } else if (outcome.result === 'sunk') {
                hitCells = [];
                huntQueue = [];
            }
        };

        const paintBar = () => {
            const playerAlive = playerShips.filter((ship) => ! ship.sunk).length;
            const enemyAlive = enemyShips.filter((ship) => ! ship.sunk).length;

            bar.set('phase', phase === 'placement' ? '布阵' : phase === 'combat' ? (playerTurn ? '轮到你开炮' : '敌方回合') : '已结束');
            bar.set('ships', playerAlive);
            bar.set('enemy', enemyAlive);
            bar.set('shots', shotsFired);
            readyButton.disabled = phase !== 'placement' || playerShips.length !== FLEET.length;
            readyButton.classList.toggle('opacity-50', readyButton.disabled);
            rotateButton.disabled = phase !== 'placement';
            rotateButton.classList.toggle('opacity-50', rotateButton.disabled);
        };

        const paintTray = () => {
            tray.replaceChildren(...FLEET.map((def) => {
                const placed = Boolean(findShip(playerShips, def.id));
                const button = document.createElement('button');
                button.type = 'button';
                button.className = `g-battleship-ship-chip${placed ? ' is-placed' : ''}${selectedShipId === def.id ? ' is-selected' : ''}`;
                button.disabled = placed;
                button.dataset.shipId = def.id;

                const name = document.createElement('span');
                name.textContent = `${def.name}（${def.length}）`;

                const dots = document.createElement('span');
                dots.className = 'flex gap-0.5';

                for (let index = 0; index < def.length; index++) {
                    dots.append(document.createElement('i'));
                }

                button.append(name, dots);

                if (! placed) {
                    button.addEventListener('click', () => {
                        selectedShipId = def.id;
                        paintTray();
                        paintBoards();
                        status.textContent = `已选${def.name}，点自己的海域放置（R 或「旋转」切换方向）`;
                    });
                }

                return button;
            }));
        };

        const previewCells = () => {
            if (phase !== 'placement' || ! selectedShipId || ! hoverCell) {
                return null;
            }

            const def = FLEET.find((ship) => ship.id === selectedShipId);

            if (! def) {
                return null;
            }

            return {
                cells: shipCells(hoverCell.row, hoverCell.column, def.length, horizontal),
                valid: canPlace(playerGrid, hoverCell.row, hoverCell.column, def.length, horizontal),
            };
        };

        const paintBoards = () => {
            const preview = previewCells();
            const previewKeys = new Set((preview?.cells ?? []).filter((cell) => inBounds(cell.row, cell.column)).map((cell) => `${cell.row},${cell.column}`));

            for (let row = 0; row < SIZE; row++) {
                for (let column = 0; column < SIZE; column++) {
                    const pCell = playerCells[row][column];
                    pCell.className = 'g-battleship-cell';
                    const shot = enemyShots[row][column];
                    const occupied = playerGrid[row][column];

                    if (shot === 'sunk') {
                        pCell.classList.add('is-sunk');
                    } else if (shot === 'hit') {
                        pCell.classList.add('is-hit');
                    } else if (shot === 'miss') {
                        pCell.classList.add('is-miss');
                    } else if (occupied) {
                        pCell.classList.add('is-ship');
                    }

                    if (previewKeys.has(`${row},${column}`)) {
                        pCell.classList.add(preview.valid ? 'is-preview-valid' : 'is-preview-invalid');
                    }

                    const eCell = enemyCells[row][column];
                    eCell.className = 'g-battleship-cell';
                    const enemyShot = playerShots[row][column];

                    if (enemyShot === 'sunk') {
                        eCell.classList.add('is-sunk');
                    } else if (enemyShot === 'hit') {
                        eCell.classList.add('is-hit');
                    } else if (enemyShot === 'miss') {
                        eCell.classList.add('is-miss');
                    }
                }
            }

            paintBar();
        };

        const finish = (won) => {
            phase = 'result';
            playerTurn = false;
            thinking = false;
            paintBoards();

            overlay.show({
                heading: won ? '全歼敌舰队 🎉' : '我方舰队被击沉',
                message: `${won ? '你把对方五艘舰船全部击沉' : '对方击沉了你全部舰船'}（开炮 ${shotsFired} 次），再来一局？`,
                label: '重新布阵',
                onAction: () => startPlacement(),
            });
        };

        const endIfOver = () => {
            if (fleetSunk(enemyShips)) {
                finish(true);

                return true;
            }

            if (fleetSunk(playerShips)) {
                finish(false);

                return true;
            }

            return false;
        };

        const scheduleAiTurn = () => {
            thinking = true;
            status.textContent = '敌方瞄准中…';
            paintBar();

            window.setTimeout(() => {
                if (phase !== 'combat') {
                    return;
                }

                const target = chooseAiShot();

                if (! target) {
                    thinking = false;
                    playerTurn = true;
                    status.textContent = '轮到你开炮';
                    paintBoards();

                    return;
                }

                const outcome = applyShot(playerGrid, playerShips, enemyShots, target.row, target.column);
                onAiShotResult(target.row, target.column, outcome);

                if (outcome.result === 'miss') {
                    status.textContent = '敌方落空';
                } else if (outcome.result === 'hit') {
                    status.textContent = `敌方命中了你的${outcome.ship.name}！`;
                } else {
                    status.textContent = `敌方击沉了你的${outcome.ship.name}！`;
                }

                thinking = false;
                paintBoards();

                if (endIfOver()) {
                    return;
                }

                playerTurn = true;
                status.textContent = '轮到你开炮';
                paintBoards();
            }, 400 + Math.floor(Math.random() * 201));
        };

        const fire = (row, column) => {
            if (phase !== 'combat' || ! playerTurn || thinking || playerShots[row][column] !== null) {
                return;
            }

            const outcome = applyShot(enemyGrid, enemyShips, playerShots, row, column);

            if (! outcome) {
                return;
            }

            shotsFired += 1;

            if (outcome.result === 'miss') {
                status.textContent = '落空';
            } else if (outcome.result === 'hit') {
                status.textContent = `命中${outcome.ship.name}！`;
            } else {
                status.textContent = `击沉对方${outcome.ship.name}！`;
            }

            paintBoards();

            if (endIfOver()) {
                return;
            }

            playerTurn = false;
            scheduleAiTurn();
        };

        const tryPlace = (row, column) => {
            if (phase !== 'placement' || ! selectedShipId) {
                return;
            }

            const def = FLEET.find((ship) => ship.id === selectedShipId);

            if (! def || findShip(playerShips, def.id)) {
                return;
            }

            if (! canPlace(playerGrid, row, column, def.length, horizontal)) {
                status.textContent = '这里放不下，换个位置或旋转方向';

                return;
            }

            placeShip(playerGrid, playerShips, def, row, column, horizontal);
            const next = FLEET.find((ship) => ! findShip(playerShips, ship.id));
            selectedShipId = next ? next.id : null;
            hoverCell = null;
            paintTray();
            paintBoards();

            if (playerShips.length === FLEET.length) {
                status.textContent = '五艘船就位，点「开战」开始对轰';
            } else if (next) {
                status.textContent = `接着放${next.name}（R 或「旋转」切方向）`;
            }
        };

        const rotate = () => {
            if (phase !== 'placement') {
                return;
            }

            horizontal = ! horizontal;
            paintBoards();
            status.textContent = horizontal ? '方向：横向' : '方向：纵向';
        };

        const startCombat = () => {
            if (playerShips.length !== FLEET.length) {
                return;
            }

            let ok = false;

            for (let attempt = 0; attempt < 50 && ! ok; attempt++) {
                ok = autoPlaceFleet(enemyGrid, enemyShips);
            }

            if (! ok) {
                status.textContent = '敌方布阵失败，请再点一次「开战」';

                return;
            }

            phase = 'combat';
            playerTurn = true;
            thinking = false;
            selectedShipId = null;
            hoverCell = null;
            shotsFired = 0;
            status.textContent = '轮到你开炮：点右侧敌方海域';
            paintBoards();
        };

        const startPlacement = () => {
            level = LEVELS[levelSelect.value] ? levelSelect.value : 'easy';
            phase = 'placement';
            horizontal = true;
            selectedShipId = FLEET[0].id;
            playerTurn = true;
            thinking = false;
            hoverCell = null;
            shotsFired = 0;
            playerGrid = createGrid();
            enemyGrid = createGrid();
            playerShips = [];
            enemyShips = [];
            playerShots = createGrid();
            enemyShots = createGrid();
            resetAiMemory();
            overlay.hide();
            status.textContent = '点下方舰船，再点自己的海域放置';
            paintTray();
            paintBoards();
        };

        for (let row = 0; row < SIZE; row++) {
            const playerLine = [];
            const enemyLine = [];

            for (let column = 0; column < SIZE; column++) {
                const pCell = document.createElement('button');
                pCell.type = 'button';
                pCell.className = 'g-battleship-cell';
                pCell.addEventListener('click', () => tryPlace(row, column));
                pCell.addEventListener('mouseenter', () => {
                    if (phase === 'placement' && selectedShipId) {
                        hoverCell = { row, column };
                        paintBoards();
                    }
                });
                pCell.addEventListener('dblclick', () => {
                    if (phase !== 'placement') {
                        return;
                    }

                    const shipId = playerGrid[row][column];

                    if (! shipId) {
                        return;
                    }

                    removeShip(playerGrid, playerShips, shipId);
                    selectedShipId = shipId;
                    paintTray();
                    paintBoards();
                    status.textContent = '把拿回的船重新放好';
                });
                playerBoard.append(pCell);
                playerLine.push(pCell);

                const eCell = document.createElement('button');
                eCell.type = 'button';
                eCell.className = 'g-battleship-cell';
                eCell.addEventListener('click', () => fire(row, column));
                enemyBoard.append(eCell);
                enemyLine.push(eCell);
            }

            playerCells.push(playerLine);
            enemyCells.push(enemyLine);
        }

        playerBoard.addEventListener('mouseleave', () => {
            if (phase === 'placement' && hoverCell) {
                hoverCell = null;
                paintBoards();
            }
        });

        const onKeydown = (event) => {
            if (phase === 'placement' && (event.key === 'r' || event.key === 'R')) {
                event.preventDefault();
                rotate();
            }
        };

        window.addEventListener('keydown', onKeydown);
        levelSelect.addEventListener('change', () => startPlacement());
        startPlacement();

        return () => {
            window.removeEventListener('keydown', onKeydown);
        };
    },
};
