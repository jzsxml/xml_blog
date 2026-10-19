import { SUDOKU_LEVELS, generatePuzzle } from './lib/sudoku-utils.js';
import { initToolkit, showFeedback, toast } from './shared.js';

/**
 * 在线数独生成器：四档难度随机出题（保证唯一解），支持候选数笔记、
 * 提示、撤销、检查、显示答案、计时与打印，全部在浏览器本地完成。
 */

const SIZE = 9;
const BOX = 3;
const CELL_COUNT = SIZE * SIZE;

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();

    const levelSelect = root.querySelector('#sd-level');
    const levelHint = root.querySelector('#sd-level-hint');
    const levelBadge = root.querySelector('#sd-level-badge');
    const timerEl = root.querySelector('#sd-timer');
    const emptyEl = root.querySelector('#sd-empty');
    const progressEl = root.querySelector('#sd-progress');
    const board = root.querySelector('#sd-board');
    const pad = root.querySelector('#sd-pad');
    const status = root.querySelector('#sd-status');
    const newButton = root.querySelector('#sd-new');
    const restartButton = root.querySelector('#sd-restart');
    const undoButton = root.querySelector('#sd-undo');
    const hintButton = root.querySelector('#sd-hint');
    const checkButton = root.querySelector('#sd-check');
    const notesButton = root.querySelector('#sd-notes');
    const solveButton = root.querySelector('#sd-solve');
    const printButton = root.querySelector('#sd-print');

    let level = SUDOKU_LEVELS[0];
    let solution = new Array(CELL_COUNT).fill(0);
    let puzzle = new Array(CELL_COUNT).fill(0);
    let values = new Array(CELL_COUNT).fill(0);
    let given = new Array(CELL_COUNT).fill(false);
    let notes = Array.from({ length: CELL_COUNT }, () => new Set());
    let hinted = new Set();
    let wrong = new Set();
    let history = [];
    let selected = -1;
    let notesMode = false;
    let finished = false;
    let generating = false;
    let startedAt = 0;
    let timerId = 0;
    let elapsedText = '0:00';

    const cellNodes = [];
    const valueNodes = [];
    const noteNodes = [];
    const digitButtons = new Map();

    /* ---------------- 棋盘与数字键盘 ---------------- */

    for (let index = 0; index < CELL_COUNT; index++) {
        const row = Math.floor(index / SIZE);
        const column = index % SIZE;
        const cell = document.createElement('div');

        cell.className = 'sd-cell';
        cell.dataset.index = String(index);
        cell.setAttribute('role', 'gridcell');

        if (column % BOX === BOX - 1 && column !== SIZE - 1) {
            cell.classList.add('is-box-r');
        }

        if (row % BOX === BOX - 1 && row !== SIZE - 1) {
            cell.classList.add('is-box-b');
        }

        const value = document.createElement('span');
        value.className = 'sd-value';

        const noteBox = document.createElement('span');
        noteBox.className = 'sd-notes';
        const noteSpans = [];

        for (let number = 1; number <= SIZE; number++) {
            const span = document.createElement('span');
            span.textContent = '';
            noteBox.append(span);
            noteSpans.push(span);
        }

        cell.append(value, noteBox);
        board.append(cell);
        cellNodes.push(cell);
        valueNodes.push(value);
        noteNodes.push(noteSpans);
    }

    const makePadButton = (text, className) => {
        const button = document.createElement('button');

        button.type = 'button';
        button.className = className ? `sd-key ${className}` : 'sd-key';
        button.textContent = text;

        return button;
    };

    for (let number = 1; number <= SIZE; number++) {
        const button = makePadButton(String(number));
        const count = document.createElement('span');

        count.className = 'sd-count';
        count.textContent = String(SIZE);
        button.append(count);
        button.addEventListener('click', () => applyNumber(number));
        pad.append(button);
        digitButtons.set(number, count);
    }

    const eraseButton = makePadButton('擦除', 'sd-key-erase');
    eraseButton.addEventListener('click', () => eraseCell());
    pad.append(eraseButton);

    /* ---------------- 规则与渲染 ---------------- */

    const peerIndexes = (index) => {
        const row = Math.floor(index / SIZE);
        const column = index % SIZE;
        const boxRow = Math.floor(row / BOX) * BOX;
        const boxColumn = Math.floor(column / BOX) * BOX;
        const peers = [];

        for (let i = 0; i < CELL_COUNT; i++) {
            if (i === index) {
                continue;
            }

            const r = Math.floor(i / SIZE);
            const c = i % SIZE;

            if (r === row || c === column || (r >= boxRow && r < boxRow + BOX && c >= boxColumn && c < boxColumn + BOX)) {
                peers.push(i);
            }
        }

        return peers;
    };

    const isPeer = (a, b) => {
        const rowA = Math.floor(a / SIZE);
        const columnA = a % SIZE;
        const rowB = Math.floor(b / SIZE);
        const columnB = b % SIZE;

        return rowA === rowB
            || columnA === columnB
            || (Math.floor(rowA / BOX) === Math.floor(rowB / BOX) && Math.floor(columnA / BOX) === Math.floor(columnB / BOX));
    };

    const hasConflict = (index) => {
        const value = values[index];

        if (! value) {
            return false;
        }

        const row = Math.floor(index / SIZE);
        const column = index % SIZE;
        const boxRow = Math.floor(row / BOX) * BOX;
        const boxColumn = Math.floor(column / BOX) * BOX;

        for (let i = 0; i < CELL_COUNT; i++) {
            if (i === index || values[i] !== value) {
                continue;
            }

            const r = Math.floor(i / SIZE);
            const c = i % SIZE;

            if (r === row || c === column || (r >= boxRow && r < boxRow + BOX && c >= boxColumn && c < boxColumn + BOX)) {
                return true;
            }
        }

        return false;
    };

    const paint = () => {
        const selectedValue = selected >= 0 ? values[selected] : 0;
        const counts = new Array(SIZE + 1).fill(0);
        let empty = 0;

        for (let index = 0; index < CELL_COUNT; index++) {
            const cell = cellNodes[index];
            const value = values[index];
            const hasValue = value > 0;

            if (hasValue) {
                counts[value] += 1;
            } else {
                empty += 1;
            }

            cell.classList.toggle('is-given', given[index]);
            cell.classList.toggle('is-hint', hinted.has(index));
            cell.classList.toggle('is-wrong', wrong.has(index));
            cell.classList.toggle('is-conflict', hasValue && ! given[index] && hasConflict(index));
            cell.classList.toggle('is-selected', index === selected);
            cell.classList.toggle('is-peer', selected >= 0 && index !== selected && isPeer(index, selected));
            cell.classList.toggle('is-same', hasValue && index !== selected && selectedValue === value);
            cell.classList.toggle('has-value', hasValue);

            valueNodes[index].textContent = hasValue ? String(value) : '';

            for (let number = 1; number <= SIZE; number++) {
                noteNodes[index][number - 1].textContent = ! hasValue && notes[index].has(number) ? String(number) : '';
            }
        }

        digitButtons.forEach((count, number) => {
            const remaining = Math.max(0, SIZE - counts[number]);

            count.textContent = String(remaining);
            count.classList.toggle('is-done', remaining === 0);
        });

        emptyEl.textContent = String(empty);
        progressEl.textContent = `${CELL_COUNT - empty} / ${CELL_COUNT}`;
    };

    /* ---------------- 计时 ---------------- */

    const stopTimer = () => {
        if (timerId) {
            window.clearInterval(timerId);
            timerId = 0;
        }
    };

    const startTimer = () => {
        stopTimer();
        startedAt = Date.now();
        elapsedText = '0:00';
        timerEl.textContent = elapsedText;

        timerId = window.setInterval(() => {
            const seconds = Math.floor((Date.now() - startedAt) / 1000);

            elapsedText = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
            timerEl.textContent = elapsedText;
        }, 1000);
    };

    /* ---------------- 操作 ---------------- */

    const pushHistory = (index) => {
        history.push({
            index,
            value: values[index],
            notes: [...notes[index]],
            hinted: hinted.has(index),
        });

        if (history.length > 400) {
            history.shift();
        }
    };

    const finish = () => {
        if (finished) {
            return;
        }

        finished = true;
        stopTimer();
        paint();
        showFeedback(status, `完成！难度「${level.label}」，用时 ${elapsedText}。`, 'ok');
    };

    const checkComplete = () => {
        for (let index = 0; index < CELL_COUNT; index++) {
            if (values[index] !== solution[index]) {
                return;
            }
        }

        finish();
    };

    const applyNumber = (number) => {
        if (finished || generating || selected < 0 || given[selected]) {
            return;
        }

        const index = selected;

        if (notesMode) {
            if (values[index]) {
                return;
            }

            pushHistory(index);

            if (notes[index].has(number)) {
                notes[index].delete(number);
            } else {
                notes[index].add(number);
            }

            paint();

            return;
        }

        if (values[index] === number) {
            return;
        }

        pushHistory(index);

        values[index] = number;
        notes[index].clear();
        hinted.delete(index);
        wrong.delete(index);

        // 同行 / 列 / 宫里的同一数字不可能再出现，顺手清掉对应候选数
        peerIndexes(index).forEach((peer) => notes[peer].delete(number));

        paint();
        checkComplete();
    };

    const eraseCell = () => {
        if (finished || generating || selected < 0 || given[selected]) {
            return;
        }

        const index = selected;

        if (! values[index] && notes[index].size === 0 && ! hinted.has(index)) {
            return;
        }

        pushHistory(index);

        values[index] = 0;
        notes[index].clear();
        hinted.delete(index);
        wrong.delete(index);
        paint();
    };

    const undo = () => {
        if (finished || generating) {
            return;
        }

        const entry = history.pop();

        if (! entry) {
            toast('没有可以撤销的操作');
            return;
        }

        values[entry.index] = entry.value;
        notes[entry.index] = new Set(entry.notes);
        wrong.clear();
        selected = entry.index;

        if (entry.hinted) {
            hinted.add(entry.index);
        } else {
            hinted.delete(entry.index);
        }

        paint();
    };

    const giveHint = () => {
        if (finished || generating) {
            return;
        }

        let index = selected;

        if (index < 0 || given[index] || values[index] === solution[index]) {
            const candidates = [];

            for (let i = 0; i < CELL_COUNT; i++) {
                if (! given[i] && values[i] !== solution[i]) {
                    candidates.push(i);
                }
            }

            if (candidates.length === 0) {
                toast('当前盘面没有需要提示的格子');
                return;
            }

            index = candidates[Math.floor(Math.random() * candidates.length)];
        }

        pushHistory(index);

        values[index] = solution[index];
        notes[index].clear();
        hinted.add(index);
        wrong.delete(index);
        selected = index;

        peerIndexes(index).forEach((peer) => notes[peer].delete(solution[index]));

        paint();
        toast('已填入一个提示');
        checkComplete();
    };

    const checkBoard = () => {
        if (finished || generating) {
            return;
        }

        wrong.clear();
        let wrongCount = 0;
        let emptyCount = 0;

        for (let index = 0; index < CELL_COUNT; index++) {
            if (given[index]) {
                continue;
            }

            if (! values[index]) {
                emptyCount += 1;
            } else if (values[index] !== solution[index]) {
                wrong.add(index);
                wrongCount += 1;
            }
        }

        paint();

        if (wrongCount > 0) {
            showFeedback(status, `有 ${wrongCount} 处填错了，已用红色标出。`, 'error');
        } else if (emptyCount > 0) {
            showFeedback(status, `目前填写的都正确，还剩 ${emptyCount} 个空格。`, 'ok');
        } else {
            checkComplete();
        }
    };

    const showSolution = () => {
        if (generating || finished) {
            return;
        }

        values = solution.slice();
        notes = Array.from({ length: CELL_COUNT }, () => new Set());
        hinted.clear();
        wrong.clear();
        history = [];
        selected = -1;
        finished = true;
        stopTimer();
        paint();
        showFeedback(status, `已显示「${level.label}」题目的完整答案，点「重新开始」再练一次。`, 'ok');
    };

    const selectCell = (index) => {
        if (index < 0 || index >= CELL_COUNT) {
            return;
        }

        selected = index;
        paint();
        board.focus({ preventScroll: true });
    };

    const moveSelection = (deltaRow, deltaColumn) => {
        const row = selected < 0 ? 0 : Math.floor(selected / SIZE);
        const column = selected < 0 ? 0 : selected % SIZE;
        const nextRow = Math.min(SIZE - 1, Math.max(0, row + deltaRow));
        const nextColumn = Math.min(SIZE - 1, Math.max(0, column + deltaColumn));

        selected = nextRow * SIZE + nextColumn;
        paint();
    };

    const toggleNotes = () => {
        notesMode = ! notesMode;
        notesButton.textContent = notesMode ? '笔记：开' : '笔记：关';
        notesButton.classList.toggle('is-active', notesMode);
        notesButton.setAttribute('aria-pressed', notesMode ? 'true' : 'false');
    };

    const onKeydown = (event) => {
        if (event.key >= '1' && event.key <= '9') {
            event.preventDefault();
            applyNumber(Number(event.key));

            return;
        }

        if (event.key === 'Backspace' || event.key === 'Delete' || event.key === '0') {
            event.preventDefault();
            eraseCell();

            return;
        }

        if (event.key === 'n' || event.key === 'N') {
            event.preventDefault();
            toggleNotes();

            return;
        }

        const moves = {
            ArrowUp: [-1, 0],
            ArrowDown: [1, 0],
            ArrowLeft: [0, -1],
            ArrowRight: [0, 1],
        };
        const move = moves[event.key];

        if (move) {
            event.preventDefault();
            moveSelection(move[0], move[1]);
        }
    };

    /* ---------------- 出题 ---------------- */

    const restartGame = () => {
        values = puzzle.slice();
        given = puzzle.map((value) => value > 0);
        notes = Array.from({ length: CELL_COUNT }, () => new Set());
        hinted = new Set();
        wrong = new Set();
        history = [];
        selected = -1;
        finished = false;
        notesMode = false;
        notesButton.textContent = '笔记：关';
        notesButton.classList.remove('is-active');
        notesButton.setAttribute('aria-pressed', 'false');
        paint();
        startTimer();
    };

    const readLevel = () => {
        level = SUDOKU_LEVELS.find((item) => item.id === levelSelect.value) ?? SUDOKU_LEVELS[0];
        levelBadge.textContent = level.label;
        levelHint.textContent = level.hint;
    };

    const newGame = () => {
        if (generating) {
            return;
        }

        readLevel();
        generating = true;
        newButton.disabled = true;
        showFeedback(status, '正在生成题目…', 'ok');

        // 让浏览器先把「正在生成」画出来，再跑同步的生成算法
        window.setTimeout(() => {
            const result = generatePuzzle({ clues: level.clues });

            puzzle = result.puzzle;
            solution = result.solution;
            restartGame();
            generating = false;
            newButton.disabled = false;

            showFeedback(status, `已生成「${level.label}」题目：${result.clues} 个提示数，答案唯一。`, 'ok');
        }, 20);
    };

    /* ---------------- 打印 ---------------- */

    const printPuzzle = () => {
        const win = window.open('', '_blank');

        if (! win) {
            toast('打印窗口被浏览器拦截，请允许弹窗后再试', 'error');

            return;
        }

        const rows = [];

        for (let row = 0; row < SIZE; row++) {
            const cells = [];

            for (let column = 0; column < SIZE; column++) {
                const value = puzzle[row * SIZE + column];

                cells.push(`<td>${value ? value : ''}</td>`);
            }

            rows.push(`<tr>${cells.join('')}</tr>`);
        }

        const html = `<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title>数独 · ${level.label}</title>
<style>
    @page { size: A4 portrait; margin: 18mm; }
    * { box-sizing: border-box; }
    body { margin: 0; color: #0f172a; font-family: "PingFang SC", "Microsoft YaHei", system-ui, sans-serif; }
    h1 { margin: 0 0 6px; font-size: 20px; }
    p { margin: 0 0 18px; color: #64748b; font-size: 12px; }
    table { width: 100%; max-width: 168mm; margin: 0 auto; table-layout: fixed; border-collapse: collapse; border: 2.5px solid #0f172a; }
    td { width: 11.111%; aspect-ratio: 1 / 1; border: 1px solid #94a3b8; text-align: center; vertical-align: middle; font-size: 26px; font-weight: 600; }
    td:nth-child(3n) { border-right: 2.5px solid #0f172a; }
    tr:nth-child(3n) td { border-bottom: 2.5px solid #0f172a; }
    .rule { margin-top: 14px; color: #475569; font-size: 12px; }
</style>
</head>
<body>
    <h1>数独 · ${level.label}</h1>
    <p>提示数 ${puzzle.filter((value) => value > 0).length} 个 · 答案唯一</p>
    <table>${rows.join('')}</table>
    <p class="rule">规则：每一行、每一列、每一个 3×3 宫格里，数字 1–9 都要各出现一次。</p>
</body>
</html>`;

        win.document.open();
        win.document.write(html);
        win.document.close();
        win.focus();
        window.setTimeout(() => win.print(), 300);
    };

    /* ---------------- 事件绑定 ---------------- */

    SUDOKU_LEVELS.forEach((item) => {
        const option = document.createElement('option');

        option.value = item.id;
        option.textContent = item.label;
        levelSelect.append(option);
    });

    levelSelect.value = level.id;
    readLevel();

    board.addEventListener('click', (event) => {
        const cell = event.target instanceof Element ? event.target.closest('.sd-cell') : null;

        if (cell) {
            selectCell(Number(cell.dataset.index));
        }
    });

    board.addEventListener('keydown', onKeydown);

    levelSelect.addEventListener('change', () => {
        readLevel();
        showFeedback(status, `难度已切换为「${level.label}」，点「生成新题」开始。`, 'ok');
    });

    newButton.addEventListener('click', newGame);
    restartButton.addEventListener('click', () => {
        if (generating) {
            return;
        }

        restartGame();
        showFeedback(status, '已清空填写内容，题目不变。', 'ok');
    });
    undoButton.addEventListener('click', undo);
    hintButton.addEventListener('click', giveHint);
    checkButton.addEventListener('click', checkBoard);
    notesButton.addEventListener('click', toggleNotes);
    solveButton.addEventListener('click', showSolution);
    printButton.addEventListener('click', printPuzzle);

    newGame();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
