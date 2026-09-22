/**
 * 麻将连连看 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的牌面与牌局：36 种牌面（筒 / 竹 / 萬 各 1-9、四风、三龙、两种特殊牌）×4 = 144 张，
 * 「易」用 72 格的精简龟壳布局（每种 2 份），「中 / 难」用 144 格经典龟壳布局（每种 4 份）；
 * 三档难度同样照搬：易 = 无限提示 / 无限悔棋 / 2 次重排 / 不限时，
 * 中 = 3 次提示 / 5 次悔棋 / 1 次重排 / 12 分钟倒计时，难 = 无提示无悔棋无重排 / 8 分钟倒计时且超时判负。
 * 可点判定沿用麻将规则：左右没有同层牌压住、上方没有更高层的牌压住才可点。
 * 相对原实现：牌面用本站样式绘制，并补上剩余对数与得分统计。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

const TILE_W = 44;
const TILE_H = 56;

const FACES = (() => {
    const faces = [];

    for (let number = 1; number <= 9; number++) {
        faces.push({ id: `c${number}`, label: String(number), sub: '筒', tone: '#0ea5e9' });
        faces.push({ id: `b${number}`, label: String(number), sub: '竹', tone: '#16a34a' });
        faces.push({ id: `h${number}`, label: String(number), sub: '萬', tone: '#dc2626' });
    }

    [['we', 'E'], ['ws', 'S'], ['ww', 'W'], ['wn', 'N']].forEach(([id, label]) => {
        faces.push({ id, label, sub: '風', tone: '#4f46e5' });
    });

    faces.push({ id: 'dr', label: 'R', sub: '龍', tone: '#dc2626' });
    faces.push({ id: 'dg', label: 'G', sub: '龍', tone: '#16a34a' });
    faces.push({ id: 'dw', label: 'W', sub: '龍', tone: '#0f172a' });
    faces.push({ id: 'x1', label: '★', sub: '特', tone: '#f59e0b' });
    faces.push({ id: 'x2', label: '◆', sub: '特', tone: '#7c3aed' });

    return faces;
})();

const TILE_BY_ID = new Map(FACES.map((face) => [face.id, face]));

const LEVELS = {
    easy: { label: '简单（72 张 · 无限提示悔棋）', layout: 'easy', copies: 2, hints: Infinity, undos: Infinity, reshuffles: 2, timerSec: null },
    medium: { label: '中等（144 张 · 12 分钟）', layout: 'turtle', copies: 4, hints: 3, undos: 5, reshuffles: 1, timerSec: 720 },
    hard: { label: '困难（144 张 · 8 分钟且超时判负）', layout: 'turtle', copies: 4, hints: 0, undos: 0, reshuffles: 0, timerSec: 480 },
};

const STYLES = `
.g-mahjong-board {
    position: relative;
    margin: 0 auto;
    touch-action: manipulation;
}
.g-mahjong-tile {
    position: absolute;
    display: grid;
    place-items: center;
    border-radius: 0.35rem;
    border: 1px solid #b45309;
    background: linear-gradient(160deg, #fef3c7, #fde68a);
    box-shadow: 0 2px 0 #b45309, 0 3px 6px rgb(15 23 42 / 0.25);
    cursor: pointer;
    transition: transform 0.1s ease, box-shadow 0.1s ease;
}
.g-mahjong-tile:hover {
    transform: translateY(-2px);
}
.g-mahjong-tile.is-blocked {
    filter: brightness(0.82);
}
.g-mahjong-tile.is-selected {
    outline: 3px solid #6366f1;
    transform: translateY(-4px);
}
.g-mahjong-tile.is-hint {
    outline: 3px solid #22c55e;
    animation: g-mahjong-pulse 0.6s ease-in-out infinite;
}
@keyframes g-mahjong-pulse {
    50% { transform: translateY(-5px); }
}
.g-mahjong-tile span.label {
    font-size: 1rem;
    font-weight: 700;
    line-height: 1;
}
.g-mahjong-tile span.sub {
    font-size: 0.62rem;
    line-height: 1;
}
`;

export default {
    id: 'mahjong-solitaire',
    name: '麻将连连看',
    desc: '点两张相同的可点麻将牌消除，清空整副牌即获胜。',
    tags: ['消除', '鼠标 / 触控'],
    how: [
        '只有「左右没有被同层牌压住、上方没有更高层的牌」的牌才能点，被压住的牌会显示得暗一些',
        '先点一张牌，再点另一张同花色的可点牌即可消除；提示会高亮一对可消的牌',
        '清空所有牌即获胜；三档难度分别是 72 张不限时 / 144 张 12 分钟 / 144 张 8 分钟且超时判负，并限制提示、悔棋与重排次数',
    ],

    mount(root) {
        useGameStyles('mahjong-solitaire', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['left', '剩余张数', 0],
            ['pairs', '已消对数', 0],
            ['time', '剩余时间', '不限时'],
            ['hint', '提示', '∞'],
        ]);

        const levelSelect = document.createElement('select');
        levelSelect.className = 'rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600';
        Object.entries(LEVELS).forEach(([key, config]) => {
            const option = document.createElement('option');
            option.value = key;
            option.textContent = config.label;
            levelSelect.append(option);
        });
        levelSelect.value = 'easy';
        bar.actions.append(levelSelect);

        const hintButton = bar.button('提示', () => showHint());
        const undoButton = bar.button('悔棋', () => undo());
        const reshuffleButton = bar.button('重排', () => reshuffle());
        bar.button('重新开局', () => start(), { primary: true });
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'g-mahjong-board';
        stage.append(board);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点两张相同的可点牌消除';
        stage.append(status);

        const overlay = createOverlay(stage);

        let tiles = [];
        let selected = null;
        let level = 'easy';
        let pairsCleared = 0;
        let hintsLeft = Infinity;
        let undosLeft = Infinity;
        let reshufflesLeft = 2;
        let timeLeft = 0;
        let finished = false;
        let clock = null;
        let hintTimer = null;

        const range = (from, to) => Array.from({ length: to - from + 1 }, (_, index) => from + index);

        const addRow = (layout, y, xs, z) => xs.forEach((x) => {
            layout.push({ x, y, z });
        });

        const buildEasyLayout = () => {
            const layout = [];
            addRow(layout, 0, range(2, 9), 0);
            addRow(layout, 1, range(1, 10), 0);
            addRow(layout, 2, range(1, 10), 0);
            addRow(layout, 3, range(1, 10), 0);
            addRow(layout, 4, range(2, 9), 0);
            layout.push({ x: 0, y: 2, z: 0 });
            layout.push({ x: 11, y: 2, z: 0 });

            for (let y = 1; y <= 3; y++) {
                for (let x = 3; x <= 7; x++) {
                    layout.push({ x, y, z: 1 });
                }
            }

            for (let y = 1; y <= 3; y++) {
                for (let x = 4; x <= 6; x++) {
                    layout.push({ x, y, z: 2 });
                }
            }

            return layout;
        };

        const buildTurtleLayout = () => {
            const layout = [];
            addRow(layout, 0, range(1, 12), 0);
            addRow(layout, 1, range(3, 10), 0);
            addRow(layout, 2, range(2, 11), 0);
            addRow(layout, 3, range(1, 12), 0);
            addRow(layout, 4, range(1, 12), 0);
            addRow(layout, 5, range(2, 11), 0);
            addRow(layout, 6, range(3, 10), 0);
            addRow(layout, 7, range(1, 12), 0);
            layout.push({ x: 0, y: 3.5, z: 0 });
            layout.push({ x: 13, y: 3.5, z: 0 });
            layout.push({ x: 14, y: 3.5, z: 0 });

            for (let y = 1; y <= 6; y++) {
                for (let x = 4; x <= 9; x++) {
                    layout.push({ x, y, z: 1 });
                }
            }

            for (let y = 2; y <= 5; y++) {
                for (let x = 5; x <= 8; x++) {
                    layout.push({ x, y, z: 2 });
                }
            }

            for (let y = 3; y <= 4; y++) {
                for (let x = 6; x <= 7; x++) {
                    layout.push({ x, y, z: 3 });
                }
            }

            layout.push({ x: 6.5, y: 3.5, z: 4 });

            return layout;
        };

        const shuffle = (list) => {
            const copy = list.slice();

            for (let index = copy.length - 1; index > 0; index--) {
                const swap = Math.floor(Math.random() * (index + 1));
                [copy[index], copy[swap]] = [copy[swap], copy[index]];
            }

            return copy;
        };

        /** 可点判定：左右同层没有被压住、上方没有更高层的牌压住 */
        const isFree = (tile) => {
            const blockedLeft = tiles.some((other) => other !== tile && ! other.removed && other.z === tile.z
                && Math.abs(other.y - tile.y) < 1 && other.x < tile.x && other.x + 1 > tile.x);
            const blockedRight = tiles.some((other) => other !== tile && ! other.removed && other.z === tile.z
                && Math.abs(other.y - tile.y) < 1 && other.x > tile.x && other.x < tile.x + 1);
            const covered = tiles.some((other) => other !== tile && ! other.removed && other.z === tile.z + 1
                && Math.abs(other.x - tile.x) < 1.5 && Math.abs(other.y - tile.y) < 1.5);

            return ! blockedLeft && ! blockedRight && ! covered;
        };

        const remaining = () => tiles.filter((tile) => ! tile.removed);

        const paintTile = (tile) => {
            const element = tile.element;

            if (tile.removed) {
                element.style.display = 'none';

                return;
            }

            element.style.display = 'grid';
            element.classList.toggle('is-blocked', ! isFree(tile));
            element.classList.toggle('is-selected', selected === tile);
            element.classList.toggle('is-hint', Boolean(tile.hinted));
        };

        const paintAll = () => {
            tiles.forEach(paintTile);

            const left = remaining().length;
            bar.set('left', left);
            bar.set('pairs', pairsCleared);
            bar.set('time', LEVELS[level].timerSec === null ? '不限时' : `${Math.floor(timeLeft / 60)}:${String(timeLeft % 60).padStart(2, '0')}`);
            bar.set('hint', hintsLeft === Infinity ? '∞' : String(hintsLeft));
            undoButton.disabled = LEVELS[level].undos === 0 || undosLeft <= 0 || history.length === 0;
            undoButton.classList.toggle('opacity-50', undoButton.disabled);
            reshuffleButton.disabled = reshufflesLeft <= 0;
            reshuffleButton.classList.toggle('opacity-50', reshuffleButton.disabled);
            hintButton.disabled = hintsLeft <= 0;
            hintButton.classList.toggle('opacity-50', hintButton.disabled);
            hintButton.classList.toggle('hidden', LEVELS[level].hints === 0);
        };

        let history = [];

        /** 找出一对可消的牌（提示与死局判定都用它） */
        const findPair = () => {
            const free = remaining().filter(isFree);

            for (let i = 0; i < free.length; i++) {
                for (let j = i + 1; j < free.length; j++) {
                    if (free[i].face === free[j].face) {
                        return [free[i], free[j]];
                    }
                }
            }

            return null;
        };

        const finish = (won, message) => {
            finished = true;
            window.clearInterval(clock);

            overlay.show({
                heading: won ? '全部消完 🎉' : '没有可消的牌了',
                message,
                label: won ? '再来一局' : '重新开局',
                onAction: () => start(),
            });
        };

        const checkState = () => {
            if (remaining().length === 0) {
                finish(true, `用了 ${pairsCleared} 步消完，剩余提示 ${hintsLeft === Infinity ? '∞' : hintsLeft} 次。`);

                return true;
            }

            if (! findPair() && reshufflesLeft <= 0) {
                finish(false, `还剩 ${remaining().length} 张牌，但已经找不到可消的一对了。`);

                return true;
            }

            return false;
        };

        const removeTile = (tile) => {
            tile.removed = true;
            tile.hinted = false;
            paintTile(tile);
        };

        const click = (tile) => {
            if (finished || tile.removed || ! isFree(tile)) {
                return;
            }

            if (! selected) {
                selected = tile;
                paintAll();
                status.textContent = '再点一张相同的牌';

                return;
            }

            if (selected === tile) {
                selected = null;
                paintAll();

                return;
            }

            if (selected.face !== tile.face) {
                selected = tile;
                paintAll();
                status.textContent = '两张牌不同，重新选了这一张';

                return;
            }

            const first = selected;
            selected = null;
            removeTile(first);
            removeTile(tile);
            pairsCleared += 1;
            history.push([first, tile]);
            status.textContent = `消掉一对，还剩 ${remaining().length} 张`;
            paintAll();
            checkState();
        };

        const showHint = () => {
            if (finished || hintsLeft <= 0) {
                return;
            }

            const pair = findPair();

            if (! pair) {
                status.textContent = '没有可消的对子了，试试重排';

                return;
            }

            hintsLeft = hintsLeft === Infinity ? Infinity : hintsLeft - 1;
            pair.forEach((tile) => {
                tile.hinted = true;
            });
            paintAll();
            status.textContent = '绿框是提示的一对';

            window.clearTimeout(hintTimer);
            hintTimer = window.setTimeout(() => {
                pair.forEach((tile) => {
                    tile.hinted = false;
                });
                paintAll();
            }, 1600);
        };

        const undo = () => {
            if (finished || LEVELS[level].undos === 0 || undosLeft <= 0 || history.length === 0) {
                return;
            }

            const pair = history.pop();
            pair.forEach((tile) => {
                tile.removed = false;
            });
            undosLeft = undosLeft === Infinity ? Infinity : undosLeft - 1;
            pairsCleared = Math.max(0, pairsCleared - 1);
            status.textContent = '已撤销上一步';
            paintAll();
        };

        const reshuffle = () => {
            if (finished || reshufflesLeft <= 0) {
                return;
            }

            const alive = remaining();
            const deck = shuffle(alive.map((tile) => tile.face));
            alive.forEach((tile, index) => {
                tile.face = deck[index];
                tile.element.querySelector('.label').textContent = TILE_BY_ID.get(tile.face).label;
                tile.element.querySelector('.sub').textContent = TILE_BY_ID.get(tile.face).sub;
                tile.element.querySelector('.label').style.color = TILE_BY_ID.get(tile.face).tone;
            });
            reshufflesLeft -= 1;
            selected = null;
            status.textContent = '已重新排布剩余的牌';
            paintAll();

            if (! findPair() && reshufflesLeft <= 0) {
                checkState();
            }
        };

        const start = () => {
            window.clearInterval(clock);
            window.clearTimeout(hintTimer);

            const config = LEVELS[levelSelect.value] ? levelSelect.value : 'easy';
            level = config;
            const settings = LEVELS[level];
            const layout = settings.layout === 'easy' ? buildEasyLayout() : buildTurtleLayout();
            const deck = shuffle(FACES.flatMap((face) => Array.from({ length: settings.copies }, () => face.id)));

            // 布局格子数与牌数一一对应（易 72 / 中难 144）
            const total = layout.length;
            const faces = shuffle(deck.slice(0, total));
            tiles = [];
            selected = null;
            pairsCleared = 0;
            history = [];
            finished = false;
            hintsLeft = settings.hints;
            undosLeft = settings.undos;
            reshufflesLeft = settings.reshuffles;
            timeLeft = settings.timerSec ?? 0;

            const minX = Math.min(...layout.map((slot) => slot.x));
            const maxX = Math.max(...layout.map((slot) => slot.x));
            const maxY = Math.max(...layout.map((slot) => slot.y));

            board.replaceChildren();
            board.style.width = `${(maxX - minX + 2) * TILE_W}px`;
            board.style.height = `${(maxY + 1) * TILE_H}px`;
            board.style.maxWidth = '100%';

            layout.forEach((slot, index) => {
                const face = faces[index % faces.length];
                const info = TILE_BY_ID.get(face);
                const element = document.createElement('button');
                element.type = 'button';
                element.className = 'g-mahjong-tile';
                element.style.width = `${TILE_W - 2}px`;
                element.style.height = `${TILE_H - 6}px`;
                element.style.left = `${(slot.x - minX) * TILE_W}px`;
                element.style.top = `${slot.y * TILE_H - slot.z * 6}px`;
                element.style.zIndex = String(10 + slot.z * 10 + Math.round(slot.y));

                const label = document.createElement('span');
                label.className = 'label';
                label.textContent = info.label;
                label.style.color = info.tone;

                const sub = document.createElement('span');
                sub.className = 'sub';
                sub.textContent = info.sub;

                element.append(label, sub);

                const tile = { ...slot, face, element, removed: false, hinted: false };
                element.addEventListener('click', () => click(tile));
                board.append(element);
                tiles.push(tile);
            });

            overlay.hide();
            status.textContent = '点两张相同的可点牌消除';
            paintAll();

            if (settings.timerSec !== null) {
                clock = window.setInterval(() => {
                    timeLeft -= 1;
                    paintAll();

                    if (timeLeft <= 0) {
                        finish(false, '时间到，未能清空牌局。');
                    }
                }, 1000);
            }
        };

        levelSelect.addEventListener('change', () => start());
        start();

        return () => {
            window.clearInterval(clock);
            window.clearTimeout(hintTimer);
        };
    },
};
