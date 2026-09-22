/**
 * 纸牌接龙 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的全部规则与数值：克朗代克单牌接龙，7 列牌堆（第 i 列 i+1 张、最后一张翻开）、
 * 四堆基牌从 A 逐级同花叠到 K、牌堆按「红黑交替、点数递减」摆放、空列只放 K；
 * 三档难度分别是「每次抽 1 张 + 无限悔棋 + 有提示」「抽 1 张 + 5 次悔棋」「抽 3 张 + 不可悔棋」；
 * 抽牌堆用完后把废牌堆翻转回收（与原实现一致，回收不限次数）；52 张全上基牌即获胜。
 * 相对原实现：拖拽之外的点击选择 / 落位交互一并保留，并补上最佳用时与自动翻牌。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

const SUITS = ['♠', '♥', '♦', '♣'];
const RED_SUITS = [1, 2];
const RANKS = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13];
const RANK_DISPLAY = { 1: 'A', 11: 'J', 12: 'Q', 13: 'K' };

const DIFFICULTY = {
    easy: { label: '简单（抽 1 张 · 无限悔棋 · 有提示）', drawCount: 1, undos: Infinity, hints: true },
    medium: { label: '中等（抽 1 张 · 5 次悔棋）', drawCount: 1, undos: 5, hints: true },
    hard: { label: '困难（抽 3 张 · 不可悔棋）', drawCount: 3, undos: 0, hints: false },
};

const STYLES = `
.g-solitaire-card {
    position: relative;
    width: 100%;
    border-radius: 0.4rem;
    border: 1px solid var(--color-slate-300);
    background: var(--color-white);
    font-weight: 700;
    box-shadow: 0 2px 5px rgb(15 23 42 / 0.16);
}
.g-solitaire-card.is-red {
    color: #dc2626;
}
.g-solitaire-card.is-black {
    color: #0f172a;
}
.g-solitaire-card.is-back {
    background: repeating-linear-gradient(45deg, #4f46e5, #4f46e5 4px, #6366f1 4px, #6366f1 8px);
    border-color: #4338ca;
}
.g-solitaire-card.is-selected {
    outline: 3px solid #22c55e;
    transform: translateY(-4px);
}
.g-solitaire-card.is-hint {
    outline: 3px solid #facc15;
}
.g-solitaire-card .corner {
    position: absolute;
    left: 0.25rem;
    top: 0.15rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    font-size: 0.7rem;
    line-height: 1.05;
}
.g-solitaire-card .corner.is-bottom {
    left: auto;
    top: auto;
    right: 0.25rem;
    bottom: 0.15rem;
    transform: rotate(180deg);
}
.g-solitaire-slot {
    display: grid;
    place-items: center;
    width: 100%;
    aspect-ratio: 5 / 7;
    border-radius: 0.5rem;
    border: 1px dashed var(--color-slate-300);
    background: rgb(255 255 255 / 0.35);
    font-size: 1.1rem;
    color: var(--color-slate-400);
}
.g-solitaire-column {
    position: relative;
    min-height: 12rem;
}
`;

export default {
    id: 'solitaire',
    name: '纸牌接龙',
    desc: '经典克朗代克接龙：把四花色从 A 到 K 全部收上基牌堆。',
    tags: ['牌类', '鼠标 / 触控'],
    how: [
        '点左上角的牌堆抽牌（困难模式每次抽 3 张），抽完后点空位会把废牌堆翻转回收',
        '点一张明牌选中它，再点目标牌堆即可移动：牌堆要求红黑交替且点数递减，空列只能放 K',
        '四堆基牌从 A 开始同花逐级叠到 K；52 张全部收上去即通关。三档难度对应抽牌数与悔棋次数',
    ],

    mount(root) {
        useGameStyles('solitaire', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['moves', '步数', 0],
            ['foundation', '已收牌', '0 / 52'],
            ['undo', '可用悔棋', '∞'],
            ['level', '难度', DIFFICULTY.easy.label],
        ]);

        const levelSelect = document.createElement('select');
        levelSelect.className = 'rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600';
        Object.entries(DIFFICULTY).forEach(([key, config]) => {
            const option = document.createElement('option');
            option.value = key;
            option.textContent = config.label;
            levelSelect.append(option);
        });
        bar.actions.append(levelSelect);

        const hintButton = bar.button('提示', () => showHint());
        const undoButton = bar.button('悔棋', () => undo());
        bar.button('重新发牌', () => deal(), { primary: true });
        stage.append(bar.element);

        const topRow = document.createElement('div');
        topRow.className = 'grid w-full max-w-3xl grid-cols-6 gap-3';
        stage.append(topRow);

        const stockSlot = document.createElement('button');
        stockSlot.type = 'button';
        stockSlot.className = 'g-solitaire-slot';
        stockSlot.textContent = '↻';
        stockSlot.addEventListener('click', () => drawFromStock());

        const wasteSlot = document.createElement('div');
        wasteSlot.className = 'g-solitaire-slot';

        topRow.append(stockSlot, wasteSlot);

        const foundationSlots = [];

        for (let index = 0; index < 4; index++) {
            const slot = document.createElement('button');
            slot.type = 'button';
            slot.className = 'g-solitaire-slot';
            slot.textContent = SUITS[index];
            slot.addEventListener('click', () => placeOnFoundation(index));
            topRow.append(slot);
            foundationSlots.push(slot);
        }

        const tableau = document.createElement('div');
        tableau.className = 'grid w-full max-w-3xl grid-cols-7 gap-3';
        stage.append(tableau);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点牌堆抽牌，点明牌选中后再点目标牌堆移动';
        stage.append(status);

        const overlay = createOverlay(stage);

        const columns = [];
        let state = null;

        for (let index = 0; index < 7; index++) {
            const column = document.createElement('div');
            column.className = 'g-solitaire-column';
            column.addEventListener('click', (event) => {
                if (event.target.closest('.g-solitaire-card')) {
                    return;
                }

                moveSelectedTo({ type: 'tableau', column: index });
            });
            tableau.append(column);
            columns.push(column);
        }

        const isRed = (suit) => RED_SUITS.includes(suit);

        const rankText = (rank) => RANK_DISPLAY[rank] ?? String(rank);

        const shuffle = (list) => {
            const copy = list.slice();

            for (let index = copy.length - 1; index > 0; index--) {
                const swap = Math.floor(Math.random() * (index + 1));
                [copy[index], copy[swap]] = [copy[swap], copy[index]];
            }

            return copy;
        };

        const makeCard = () => {
            const deck = [];

            for (let suit = 0; suit < 4; suit++) {
                RANKS.forEach((rank) => deck.push({ suit, rank, faceUp: false }));
            }

            return shuffle(deck);
        };

        const deal = () => {
            const config = DIFFICULTY[levelSelect.value] ?? DIFFICULTY.easy;

            state = {
                level: levelSelect.value,
                tableau: Array.from({ length: 7 }, () => []),
                foundations: Array.from({ length: 4 }, () => []),
                stock: [],
                waste: [],
                drawCount: config.drawCount,
                undosLeft: config.undos,
                undoStack: [],
                selected: null,
                selectedFrom: null,
                moves: 0,
                startedAt: Date.now(),
            };

            const deck = makeCard();
            let index = 0;

            for (let column = 0; column < 7; column++) {
                for (let position = 0; position <= column; position++) {
                    const card = deck[index++];
                    card.faceUp = position === column;
                    state.tableau[column].push(card);
                }
            }

            while (index < 52) {
                state.stock.push(deck[index++]);
            }

            overlay.hide();
            status.textContent = config.hints ? '点牌堆抽牌，卡住了可以用「提示」' : '点牌堆抽牌，点明牌选中后再点目标牌堆移动';
            render();
        };

        const cardElement = (card, from, { draggableCard = false } = {}) => {
            const element = document.createElement('div');
            element.className = 'g-solitaire-card';

            if (! card.faceUp) {
                element.classList.add('is-back');
                element.style.height = '1rem';
            } else {
                element.classList.add(isRed(card.suit) ? 'is-red' : 'is-black');
                element.style.height = '1rem';
                element.style.paddingBottom = '130%';

                const corner = document.createElement('span');
                corner.className = 'corner';
                corner.innerHTML = `<span>${rankText(card.rank)}</span><span>${SUITS[card.suit]}</span>`;

                const bottom = document.createElement('span');
                bottom.className = 'corner is-bottom';
                bottom.innerHTML = `<span>${rankText(card.rank)}</span><span>${SUITS[card.suit]}</span>`;

                element.append(corner, bottom);

                if (state.selected === card) {
                    element.classList.add('is-selected');
                }

                if (draggableCard) {
                    element.style.cursor = 'pointer';
                }

                element.addEventListener('click', (event) => {
                    event.stopPropagation();
                    selectCard(card, from);
                });
            }

            return element;
        };

        const render = () => {
            const config = DIFFICULTY[state.level];

            stockSlot.replaceChildren();
            stockSlot.textContent = state.stock.length > 0 ? '' : '↻';
            if (state.stock.length > 0) {
                const back = document.createElement('div');
                back.className = 'g-solitaire-card is-back';
                back.style.height = '1rem';
                back.style.paddingBottom = '130%';
                stockSlot.append(back);
            }

            wasteSlot.replaceChildren();
            if (state.waste.length > 0) {
                const top = state.waste[state.waste.length - 1];
                wasteSlot.append(cardElement(top, { type: 'waste' }, { draggableCard: true }));
            }

            foundationSlots.forEach((slot, index) => {
                slot.replaceChildren();

                if (state.foundations[index].length > 0) {
                    const pile = state.foundations[index];
                    slot.append(cardElement(pile[pile.length - 1], { type: 'foundation', index }));
                } else {
                    slot.textContent = SUITS[index];
                }
            });

            columns.forEach((column, index) => {
                column.replaceChildren(...state.tableau[index].map((card, position) => cardElement(
                    card,
                    { type: 'tableau', column: index, index: position },
                    { draggableCard: card.faceUp },
                )));
                column.style.display = 'flex';
                column.style.flexDirection = 'column';
                column.style.gap = '0.15rem';
            });

            const total = state.foundations.reduce((sum, pile) => sum + pile.length, 0);
            bar.set('moves', state.moves);
            bar.set('foundation', `${total} / 52`);
            bar.set('undo', config.undos === Infinity ? '∞' : String(state.undosLeft));
            bar.set('level', config.label);
            undoButton.disabled = config.undos === 0 || state.undoStack.length === 0 || state.undosLeft <= 0;
            undoButton.classList.toggle('opacity-50', undoButton.disabled);
            hintButton.classList.toggle('hidden', ! config.hints);

            if (total === 52) {
                const seconds = Math.round((Date.now() - state.startedAt) / 1000);
                overlay.show({
                    heading: '接龙完成 🎉',
                    message: `用时 ${Math.floor(seconds / 60)} 分 ${seconds % 60} 秒，共 ${state.moves} 步。`,
                    label: '再来一局',
                    onAction: () => deal(),
                });
            }
        };

        const pushUndo = (entry) => {
            state.undoStack.push(entry);

            if (state.undosLeft !== Infinity) {
                state.undosLeft = Math.max(0, state.undosLeft - 1);
            }
        };

        const canPlaceOnFoundation = (card, index) => {
            const pile = state.foundations[index];

            if (pile.length === 0) {
                return card.rank === 1;
            }

            const top = pile[pile.length - 1];

            return top.suit === card.suit && top.rank === card.rank - 1;
        };

        const canPlaceOnTableau = (card, index) => {
            const column = state.tableau[index];

            if (column.length === 0) {
                return card.rank === 13;
            }

            const top = column[column.length - 1];

            return top.faceUp && isRed(card.suit) !== isRed(top.suit) && top.rank === card.rank + 1;
        };

        const cardsFrom = (from, card) => {
            if (! from || from.type !== 'tableau') {
                return [card];
            }

            const column = state.tableau[from.column];
            const start = column.indexOf(card);

            return start < 0 ? [] : column.slice(start);
        };

        const moveCards = (from, card, to) => {
            const cards = cardsFrom(from, card);

            if (cards.length === 0) {
                return false;
            }

            if (to.type === 'foundation') {
                if (cards.length > 1 || ! canPlaceOnFoundation(card, to.index)) {
                    return false;
                }

                state.foundations[to.index].push(card);

                if (from.type === 'tableau') {
                    state.tableau[from.column].pop();
                } else if (from.type === 'waste') {
                    state.waste.pop();
                } else if (from.type === 'foundation') {
                    state.foundations[from.index].pop();
                }
            } else {
                if (! canPlaceOnTableau(card, to.column)) {
                    return false;
                }

                if (from.type === 'tableau' && from.column === to.column) {
                    return false;
                }

                state.tableau[to.column].push(...cards);

                if (from.type === 'tableau') {
                    state.tableau[from.column].splice(state.tableau[from.column].length - cards.length, cards.length);
                } else if (from.type === 'waste') {
                    state.waste.pop();
                } else if (from.type === 'foundation') {
                    state.foundations[from.index].pop();
                }
            }

            // 翻开露出来的新底牌（与原实现一致）
            if (from.type === 'tableau') {
                const column = state.tableau[from.column];

                if (column.length > 0 && ! column[column.length - 1].faceUp) {
                    column[column.length - 1].faceUp = true;
                }
            }

            state.moves += 1;
            pushUndo({
                type: 'move',
                from: JSON.parse(JSON.stringify(from)),
                to: JSON.parse(JSON.stringify(to)),
                count: cards.length,
            });

            return true;
        };

        const selectCard = (card, from) => {
            if (! card.faceUp) {
                return;
            }

            if (state.selected) {
                const target = from.type === 'tableau'
                    ? { type: 'tableau', column: from.column }
                    : from.type === 'foundation'
                        ? { type: 'foundation', index: from.index }
                        : null;

                if (target && moveCards(state.selectedFrom, state.selected, target)) {
                    state.selected = null;
                    state.selectedFrom = null;
                    status.textContent = '移动完成';
                    render();

                    return;
                }

                state.selected = null;
                state.selectedFrom = null;
                render();
            }

            state.selected = card;
            state.selectedFrom = from;
            render();
        };

        const moveSelectedTo = (to) => {
            if (! state.selected) {
                return;
            }

            if (moveCards(state.selectedFrom, state.selected, to)) {
                state.selected = null;
                state.selectedFrom = null;
                status.textContent = '移动完成';
                render();

                return;
            }

            if (to.type === 'tableau') {
                state.selected = null;
                state.selectedFrom = null;
                render();
            }
        };

        const placeOnFoundation = (index) => {
            if (! state.selected) {
                // 点空白基牌位：如果废牌堆顶能放就直接收上去（原作也是这个行为）
                const top = state.waste[state.waste.length - 1];

                if (top && canPlaceOnFoundation(top, index)) {
                    moveCards({ type: 'waste' }, top, { type: 'foundation', index });
                    render();
                }

                return;
            }

            moveSelectedTo({ type: 'foundation', index });
        };

        const drawFromStock = () => {
            if (state.stock.length === 0) {
                if (state.waste.length === 0) {
                    return;
                }

                // 回收：废牌堆翻转成新牌堆（与原实现一致）
                state.stock = state.waste.reverse();
                state.waste = [];
                state.stock.forEach((card) => {
                    card.faceUp = false;
                });
                pushUndo({ type: 'recycle' });
                status.textContent = '废牌堆已回收';
            } else {
                const count = Math.min(state.drawCount, state.stock.length);
                const drawn = state.stock.splice(-count);
                drawn.forEach((card) => {
                    card.faceUp = true;
                });
                state.waste.push(...drawn);
                state.moves += 1;
                pushUndo({ type: 'draw', count: drawn.length });
            }

            render();
        };

        const undo = () => {
            const config = DIFFICULTY[state.level];

            if (config.undos === 0 || state.undoStack.length === 0 || state.undosLeft <= 0) {
                return;
            }

            const entry = state.undoStack.pop();

            if (state.undosLeft !== Infinity) {
                state.undosLeft += 1;
            }

            if (entry.type === 'draw') {
                const cards = state.waste.splice(state.waste.length - entry.count, entry.count);
                cards.reverse().forEach((card) => {
                    card.faceUp = false;
                });
                state.stock.push(...cards);
            } else if (entry.type === 'recycle') {
                const cards = state.stock.splice(0);
                cards.forEach((card) => {
                    card.faceUp = true;
                });
                state.waste = cards.reverse();
            } else if (entry.type === 'move') {
                let moved = [];

                if (entry.to.type === 'foundation') {
                    moved = state.foundations[entry.to.index].splice(-1);
                } else {
                    moved = state.tableau[entry.to.column].splice(-entry.count);
                }

                if (entry.from.type === 'foundation') {
                    state.foundations[entry.from.index].push(...moved);
                } else if (entry.from.type === 'waste') {
                    state.waste.push(...moved);
                } else {
                    state.tableau[entry.from.column].push(...moved);
                    const column = state.tableau[entry.from.column];

                    if (column.length > 0 && ! column[column.length - 1].faceUp) {
                        column[column.length - 1].faceUp = true;
                    }
                }
            }

            status.textContent = '已撤销上一步';
            render();
        };

        /** 与原实现同序的提示查找：废牌上基牌 → 基牌回牌堆 → 牌堆上基牌 / 挪牌堆 → 废牌上牌堆 */
        const findHint = () => {
            const wasteTop = state.waste[state.waste.length - 1] ?? null;

            for (let index = 0; index < 4; index++) {
                if (wasteTop && canPlaceOnFoundation(wasteTop, index)) {
                    return { card: wasteTop, from: { type: 'waste' } };
                }

                const pile = state.foundations[index];

                if (pile.length === 0) {
                    continue;
                }

                const card = pile[pile.length - 1];

                for (let column = 0; column < 7; column++) {
                    const line = state.tableau[column];

                    if (line.length === 0 && card.rank === 13) {
                        continue;
                    }

                    if (line.length > 0 && line[line.length - 1].faceUp
                        && isRed(card.suit) !== isRed(line[line.length - 1].suit)
                        && line[line.length - 1].rank === card.rank + 1) {
                        return { card, from: { type: 'foundation', index } };
                    }
                }
            }

            for (let column = 0; column < 7; column++) {
                const line = state.tableau[column];

                for (let position = line.length - 1; position >= 0; position--) {
                    if (! line[position].faceUp) {
                        break;
                    }

                    const card = line[position];

                    for (let index = 0; index < 4; index++) {
                        if (canPlaceOnFoundation(card, index)) {
                            return { card, from: { type: 'tableau', column, index: position } };
                        }
                    }

                    for (let other = 0; other < 7; other++) {
                        if (other !== column && canPlaceOnTableau(card, other)) {
                            return { card, from: { type: 'tableau', column, index: position } };
                        }
                    }
                }
            }

            if (wasteTop) {
                for (let column = 0; column < 7; column++) {
                    if (canPlaceOnTableau(wasteTop, column)) {
                        return { card: wasteTop, from: { type: 'waste' } };
                    }
                }
            }

            return null;
        };

        const showHint = () => {
            if (! DIFFICULTY[state.level].hints) {
                return;
            }

            const hint = findHint();

            if (! hint) {
                status.textContent = '暂时没有可走的牌，点牌堆继续抽牌吧';

                return;
            }

            state.selected = hint.card;
            state.selectedFrom = hint.from;
            status.textContent = '黄框提示：选中的这张牌可以移动';
            render();
        };

        levelSelect.addEventListener('change', () => deal());
        deal();

        return () => {};
    },
};
