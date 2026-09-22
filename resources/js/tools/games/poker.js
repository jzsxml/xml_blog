/**
 * 视频扑克 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的完整牌型判定与对局逻辑：标准 52 张牌、五张抽牌（换牌最多 3 张）、
 * 九种牌型的分类与逐个比大小（含 A2345 小顺子、皇家同花顺单列一档）、
 * 三档难度（1000 筹码 / 底注 10 且给提示，500 / 25，250 / 50 且 AI 更强）、
 * 底注双方各压一份组成底池、赢者通吃、平局退还底注，AI 也有「弱 / 稳 / 稳+」三种换牌策略。
 * 相对原实现：牌面用 Unicode 花色绘制，文案中文化，并明确为虚拟筹码。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

const SUITS = ['♠', '♥', '♦', '♣'];
const RANKS = ['2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'];
const RANK_VALUE = {};
RANKS.forEach((rank, index) => {
    RANK_VALUE[rank] = index + 2;
});

const HAND_NAMES = ['高牌', '一对', '两对', '三条', '顺子', '同花', '葫芦', '四条', '同花顺', '皇家同花顺'];

const LEVELS = {
    easy: { label: '简单（1000 / 底注 10，有提示）', chips: 1000, ante: 10, hints: true, ai: 'weak', showAiDiscard: true },
    medium: { label: '中等（500 / 底注 25）', chips: 500, ante: 25, hints: false, ai: 'solid', showAiDiscard: false },
    hard: { label: '困难（250 / 底注 50，AI 更强）', chips: 250, ante: 50, hints: false, ai: 'solid+', showAiDiscard: false },
};

const STYLES = `
.g-poker-hand {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    min-height: 4.4rem;
}
.g-poker-card {
    display: grid;
    place-items: center;
    width: 2.9rem;
    height: 4.1rem;
    border-radius: 0.55rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    font-weight: 700;
    box-shadow: 0 3px 8px rgb(15 23 42 / 0.12);
}
.g-poker-card.is-selectable {
    cursor: pointer;
}
.g-poker-card.is-selectable:hover {
    transform: translateY(-3px);
}
.g-poker-card.is-marked {
    outline: 3px solid #6366f1;
    transform: translateY(-6px);
}
.g-poker-card.is-red {
    color: #dc2626;
}
.g-poker-card.is-black {
    color: #0f172a;
}
.g-poker-card.is-back {
    background: repeating-linear-gradient(45deg, #4f46e5, #4f46e5 6px, #6366f1 6px, #6366f1 12px);
}
`;

export default {
    id: 'poker',
    name: '视频扑克',
    desc: '五张抽牌比大小，最多换三张，赢下底池。',
    tags: ['牌类', '鼠标 / 触控'],
    how: [
        '点「下注并发牌」双方各压一份底注，你会拿到 5 张牌，点想换掉的牌（最多 3 张）再点「换牌」',
        '然后与 AI 比牌型大小：高牌 < 一对 < 两对 < 三条 < 顺子 < 同花 < 葫芦 < 四条 < 同花顺 < 皇家同花顺',
        '赢者通吃底池，平局退还底注；筹码不够底注时需要重新开局。全部是虚拟筹码，不涉及真钱',
    ],

    mount(root) {
        useGameStyles('poker', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['chips', '筹码', LEVELS.easy.chips],
            ['pot', '底池', 0],
            ['hands', '已玩局数', 0],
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
        stage.append(bar.element);

        const aiBox = document.createElement('div');
        aiBox.className = 'w-full max-w-xl space-y-2';
        const aiLabel = document.createElement('p');
        aiLabel.className = 'text-xs font-medium text-slate-400';
        aiLabel.textContent = 'AI 手牌';
        const aiHand = document.createElement('div');
        aiHand.className = 'g-poker-hand';
        aiBox.append(aiLabel, aiHand);

        const playerBox = document.createElement('div');
        playerBox.className = 'w-full max-w-xl space-y-2';
        const playerLabel = document.createElement('p');
        playerLabel.className = 'text-xs font-medium text-slate-400';
        playerLabel.textContent = '你的手牌';
        const playerHand = document.createElement('div');
        playerHand.className = 'g-poker-hand';
        playerBox.append(playerLabel, playerHand);

        stage.append(aiBox, playerBox);

        const controls = document.createElement('div');
        controls.className = 'flex w-full max-w-xl flex-wrap items-center gap-2';

        const makeButton = (label, className = 'tool-chip') => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = className;
            button.textContent = label;
            controls.append(button);

            return button;
        };

        const anteButton = makeButton('下注并发牌', 'tool-btn');
        const drawButton = makeButton('换牌');
        const hintButton = makeButton('换牌提示');
        stage.append(controls);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点「下注并发牌」开始一手';
        stage.append(status);

        const overlay = createOverlay(stage);

        let level = 'easy';
        let chips = LEVELS.easy.chips;
        let pot = 0;
        let deck = [];
        let player = [];
        let ai = [];
        let marked = [];
        let aiDiscarded = [];
        let phase = 'betting';
        let hideAi = true;
        let hands = 0;

        const cfg = () => LEVELS[level];

        const createDeck = () => {
            const cards = [];

            SUITS.forEach((suit) => RANKS.forEach((rank) => cards.push({ suit, rank })));

            for (let index = cards.length - 1; index > 0; index--) {
                const swap = Math.floor(Math.random() * (index + 1));
                [cards[index], cards[swap]] = [cards[swap], cards[index]];
            }

            return cards;
        };

        const drawCard = () => {
            if (deck.length < 1) {
                deck = createDeck();
            }

            return deck.pop();
        };

        /** 与原实现完全一致的牌型判定 */
        const evaluateHand = (hand) => {
            const values = hand.map((card) => RANK_VALUE[card.rank]).sort((a, b) => b - a);
            const suits = hand.map((card) => card.suit);
            const counts = {};
            values.forEach((value) => {
                counts[value] = (counts[value] ?? 0) + 1;
            });

            const byCount = Object.keys(counts)
                .map(Number)
                .sort((a, b) => counts[b] - counts[a] || b - a);
            const flush = suits.every((suit) => suit === suits[0]);

            let straight = false;
            let straightHigh = 0;
            const unique = [...new Set(values)].sort((a, b) => b - a);

            if (unique.length === 5) {
                if (unique[0] - unique[4] === 4) {
                    straight = true;
                    straightHigh = unique[0];
                } else if (unique[0] === 14 && unique[1] === 5 && unique[2] === 4 && unique[3] === 3 && unique[4] === 2) {
                    straight = true;
                    straightHigh = 5;
                }
            }

            const first = counts[byCount[0]];
            const second = counts[byCount[1]] ?? 0;

            if (straight && flush) {
                const category = straightHigh === 14 ? 9 : 8;

                return { category, kickers: [straightHigh], name: HAND_NAMES[category] };
            }

            if (first === 4) {
                return { category: 7, kickers: [byCount[0], byCount[1]], name: HAND_NAMES[7] };
            }

            if (first === 3 && second === 2) {
                return { category: 6, kickers: [byCount[0], byCount[1]], name: HAND_NAMES[6] };
            }

            if (flush) {
                return { category: 5, kickers: values.slice(), name: HAND_NAMES[5] };
            }

            if (straight) {
                return { category: 4, kickers: [straightHigh], name: HAND_NAMES[4] };
            }

            if (first === 3) {
                const kickers = byCount.filter((value) => value !== byCount[0]).sort((a, b) => b - a);

                return { category: 3, kickers: [byCount[0], ...kickers], name: HAND_NAMES[3] };
            }

            if (first === 2 && second === 2) {
                const pairs = byCount.filter((value) => counts[value] === 2).sort((a, b) => b - a);
                const kicker = byCount.find((value) => counts[value] === 1);

                return { category: 2, kickers: [pairs[0], pairs[1], kicker], name: HAND_NAMES[2] };
            }

            if (first === 2) {
                const kickers = byCount.filter((value) => value !== byCount[0]).sort((a, b) => b - a);

                return { category: 1, kickers: [byCount[0], ...kickers], name: HAND_NAMES[1] };
            }

            return { category: 0, kickers: values.slice(), name: HAND_NAMES[0] };
        };

        const compareHands = (a, b) => {
            if (a.category !== b.category) {
                return a.category - b.category;
            }

            for (let index = 0; index < Math.max(a.kickers.length, b.kickers.length); index++) {
                const left = a.kickers[index] ?? 0;
                const right = b.kickers[index] ?? 0;

                if (left !== right) {
                    return left - right;
                }
            }

            return 0;
        };

        const paintCard = (card, { faceDown = false, selectable = false, marked: isMarked = false, onClick } = {}) => {
            const element = document.createElement('div');
            element.className = 'g-poker-card';

            if (faceDown) {
                element.classList.add('is-back');

                return element;
            }

            element.classList.add(['♥', '♦'].includes(card.suit) ? 'is-red' : 'is-black');

            if (selectable) {
                element.classList.add('is-selectable');
            }

            if (isMarked) {
                element.classList.add('is-marked');
            }

            const rank = document.createElement('span');
            rank.textContent = card.rank;

            const suit = document.createElement('span');
            suit.textContent = card.suit;

            element.append(rank, suit);

            if (onClick) {
                element.addEventListener('click', onClick);
            }

            return element;
        };

        const paintHands = () => {
            aiHand.replaceChildren(...ai.map((card, index) => {
                const hidden = hideAi || (phase === 'discard' && ! cfg().showAiDiscard && aiDiscarded.includes(index));
                const showMark = cfg().showAiDiscard && phase === 'discard' && aiDiscarded.includes(index);

                return paintCard(card, { faceDown: hidden && ! showMark, marked: showMark });
            }));

            playerHand.replaceChildren(...player.map((card, index) => paintCard(card, {
                selectable: phase === 'discard',
                marked: marked.includes(index),
                onClick: phase === 'discard' ? () => toggleMark(index) : null,
            })));

            if (phase === 'showdown' || phase === 'handOver') {
                playerLabel.textContent = `你的手牌（${evaluateHand(player).name}）`;
                aiLabel.textContent = `AI 手牌（${evaluateHand(ai).name}）`;
            } else {
                playerLabel.textContent = '你的手牌';
                aiLabel.textContent = 'AI 手牌';
            }
        };

        const paintBar = () => {
            bar.set('chips', chips);
            bar.set('pot', pot);
            bar.set('hands', hands);
        };

        const setPhase = (next) => {
            phase = next;
            anteButton.disabled = phase !== 'betting';
            drawButton.disabled = phase !== 'discard';
            hintButton.disabled = phase !== 'discard';
            hintButton.classList.toggle('hidden', ! cfg().hints);
            [anteButton, drawButton].forEach((button) => {
                button.classList.toggle('opacity-50', button.disabled);
            });
        };

        const toggleMark = (index) => {
            const position = marked.indexOf(index);

            if (position >= 0) {
                marked.splice(position, 1);
            } else {
                if (marked.length >= 3) {
                    status.textContent = '最多只能换 3 张牌。';

                    return;
                }

                marked.push(index);
            }

            status.textContent = '';
            paintHands();
        };

        /** 与原实现一致的换牌建议 */
        const suggestDiscards = (hand) => {
            const evaluated = evaluateHand(hand);

            if (evaluated.category >= 4) {
                return [];
            }

            const values = hand.map((card) => RANK_VALUE[card.rank]);
            const counts = {};
            values.forEach((value) => {
                counts[value] = (counts[value] ?? 0) + 1;
            });

            const keep = new Set();

            if (evaluated.category >= 1) {
                Object.keys(counts).forEach((value) => {
                    if (counts[value] >= 2) {
                        keep.add(Number(value));
                    }
                });
            }

            const indices = [];
            hand.forEach((card, index) => {
                const value = RANK_VALUE[card.rank];

                if (keep.size > 0 && ! keep.has(value)) {
                    indices.push(index);
                } else if (keep.size === 0 && value < 11) {
                    indices.push(index);
                }
            });

            return indices.slice(0, 3);
        };

        const aiChooseDiscards = (hand, mode) => {
            const evaluated = evaluateHand(hand);

            if (mode === 'solid+' && evaluated.category >= 3) {
                return [];
            }

            if (evaluated.category >= 4) {
                return [];
            }

            if (mode === 'weak') {
                const counts = {};
                hand.forEach((card) => {
                    const value = RANK_VALUE[card.rank];
                    counts[value] = (counts[value] ?? 0) + 1;
                });

                if (Object.values(counts).some((count) => count >= 2)) {
                    return hand
                        .map((card, index) => index)
                        .filter((index) => counts[RANK_VALUE[hand[index].rank]] === 1)
                        .slice(0, 3);
                }

                return hand
                    .map((card, index) => ({ index, value: RANK_VALUE[card.rank] }))
                    .sort((a, b) => a.value - b.value)
                    .slice(0, 3)
                    .map((entry) => entry.index);
            }

            return suggestDiscards(hand);
        };

        const anteAndDeal = () => {
            const ante = cfg().ante;

            if (chips < ante) {
                setPhase('betting');
                overlay.show({
                    heading: '筹码不足',
                    message: `底注需要 ${ante}，当前只有 ${chips}。可以换个难度或重新开局。`,
                    label: '重新开局',
                    onAction: () => startSession(),
                });

                return;
            }

            chips -= ante;
            pot = ante * 2;
            deck = createDeck();
            player = [drawCard(), drawCard(), drawCard(), drawCard(), drawCard()];
            ai = [drawCard(), drawCard(), drawCard(), drawCard(), drawCard()];
            marked = [];
            aiDiscarded = aiChooseDiscards(ai, cfg().ai);
            hideAi = true;
            paintBar();
            setPhase('discard');
            paintHands();
            overlay.hide();
            status.textContent = '点你想换掉的牌（最多 3 张），然后点「换牌」';
        };

        const doDraw = () => {
            if (phase !== 'discard') {
                return;
            }

            const keptPlayer = player.filter((_, index) => ! marked.includes(index));

            while (keptPlayer.length < 5) {
                keptPlayer.push(drawCard());
            }

            player = keptPlayer;
            marked = [];

            const keptAi = ai.filter((_, index) => ! aiDiscarded.includes(index));

            while (keptAi.length < 5) {
                keptAi.push(drawCard());
            }

            ai = keptAi;
            aiDiscarded = [];
            hideAi = false;

            setPhase('showdown');
            paintHands();
            settle();
        };

        const settle = () => {
            const playerResult = evaluateHand(player);
            const aiResult = evaluateHand(ai);
            const comparison = compareHands(playerResult, aiResult);
            hands += 1;

            let title;
            let message;

            if (comparison > 0) {
                chips += pot;
                title = '你赢了！';
                message = `${playerResult.name} 胜过 ${aiResult.name}，赢得 ${pot} 筹码。`;
            } else if (comparison < 0) {
                title = 'AI 获胜';
                message = `${aiResult.name} 胜过 ${playerResult.name}，底池 ${pot} 筹码归 AI。`;
            } else {
                chips += Math.floor(pot / 2);
                title = '平局';
                message = `双方都是${playerResult.name}，退还底注。`;
            }

            pot = 0;
            paintBar();
            phase = 'handOver';
            paintHands();
            status.textContent = message;

            const broke = chips < cfg().ante;

            overlay.show({
                heading: title,
                message: `${message}${broke ? ' 筹码不够底注了，将重新开局。' : ''}`,
                label: broke ? '重新开局' : '再来一手',
                onAction: () => (broke ? startSession() : nextHand()),
            });
        };

        const nextHand = () => {
            overlay.hide();
            player = [];
            ai = [];
            marked = [];
            aiDiscarded = [];
            pot = 0;
            setPhase('betting');
            paintBar();
            paintHands();
            status.textContent = '点「下注并发牌」开始一手';
        };

        const startSession = () => {
            level = LEVELS[levelSelect.value] ? levelSelect.value : 'easy';
            chips = cfg().chips;
            hands = 0;
            nextHand();
        };

        anteButton.addEventListener('click', () => anteAndDeal());
        drawButton.addEventListener('click', () => doDraw());
        hintButton.addEventListener('click', () => {
            marked = suggestDiscards(player).slice();
            paintHands();
            status.textContent = marked.length === 0 ? '提示：这手牌可以全留。' : '提示：高亮的牌建议换掉。';
        });
        levelSelect.addEventListener('change', () => startSession());

        startSession();
        setPhase('betting');

        return () => {};
    },
};
