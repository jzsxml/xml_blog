/**
 * 21 点 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的全部规则与数值：标准 52 张牌洗牌（剩余不足 20 张自动重洗）、
 * A 记 11 点但爆点时降为 1 点、Blackjack 按 3:2 赔付、庄家 17 点以下必须补牌、
 * 三档难度（1000 筹码 / 最低 10 注，500 / 25，200 / 50，简单档提供基本策略提示）、
 * 支持加注、加倍、平局退注，筹码低于最低注时自动重开一局。
 * 相对原实现：花牌用 Unicode 花色绘制、文案中文化，并明确为「虚拟筹码、不涉及真钱」。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

const SUITS = ['♠', '♥', '♦', '♣'];
const RANKS = ['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'];

const LEVELS = {
    easy: { label: '简单（1000 筹码 / 最低 10）', chips: 1000, minBet: 10, hints: true },
    medium: { label: '中等（500 筹码 / 最低 25）', chips: 500, minBet: 25, hints: false },
    hard: { label: '困难（200 筹码 / 最低 50）', chips: 200, minBet: 50, hints: false },
};

const STYLES = `
.g-blackjack-hand {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    min-height: 5rem;
}
.g-blackjack-card {
    display: grid;
    place-items: center;
    width: 3.1rem;
    height: 4.4rem;
    border-radius: 0.6rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    font-weight: 700;
    box-shadow: 0 3px 8px rgb(15 23 42 / 0.12);
}
.g-blackjack-card span.rank {
    font-size: 1.05rem;
}
.g-blackjack-card span.suit {
    font-size: 1.25rem;
}
.g-blackjack-card.is-red {
    color: #dc2626;
}
.g-blackjack-card.is-black {
    color: #0f172a;
}
.g-blackjack-card.is-back {
    background: repeating-linear-gradient(45deg, #4f46e5, #4f46e5 6px, #6366f1 6px, #6366f1 12px);
}
`;

export default {
    id: 'blackjack',
    name: '21 点',
    desc: '经典的 21 点牌局：要牌、停牌或加倍，比谁更接近 21。',
    tags: ['牌类', '鼠标 / 触控'],
    how: [
        '先选难度并用「加注 / 减注」调整下注额，再点「发牌」开始',
        '手牌点数尽量接近 21 但不超过：点「要牌」补牌、「停牌」交给庄家、「加倍」再压一倍只能再补一张',
        'A 可算 11 或 1 点，两张牌凑成 21 即 Blackjack（按 3:2 赔付）；庄家未满 17 点必须继续补牌。全部是虚拟筹码，不涉及真钱',
    ],

    mount(root) {
        useGameStyles('blackjack', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['chips', '筹码', LEVELS.easy.chips],
            ['bet', '当前下注', LEVELS.easy.minBet],
            ['rounds', '已玩局数', 0],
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

        const dealerBox = document.createElement('div');
        dealerBox.className = 'w-full max-w-xl space-y-2';
        const dealerLabel = document.createElement('p');
        dealerLabel.className = 'text-xs font-medium text-slate-400';
        dealerLabel.textContent = '庄家';
        const dealerHand = document.createElement('div');
        dealerHand.className = 'g-blackjack-hand';
        dealerBox.append(dealerLabel, dealerHand);

        const playerBox = document.createElement('div');
        playerBox.className = 'w-full max-w-xl space-y-2';
        const playerLabel = document.createElement('p');
        playerLabel.className = 'text-xs font-medium text-slate-400';
        playerLabel.textContent = '你的手牌';
        const playerHand = document.createElement('div');
        playerHand.className = 'g-blackjack-hand';
        playerBox.append(playerLabel, playerHand);

        stage.append(dealerBox, playerBox);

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

        const betMinus = makeButton('减注');
        const betPlus = makeButton('加注');
        const dealButton = makeButton('发牌', 'tool-btn');
        const hitButton = makeButton('要牌');
        const standButton = makeButton('停牌');
        const doubleButton = makeButton('加倍');
        const hintButton = makeButton('策略提示');
        stage.append(controls);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '调整下注后点「发牌」';
        stage.append(status);

        const overlay = createOverlay(stage);

        let level = 'easy';
        let chips = LEVELS.easy.chips;
        let bet = LEVELS.easy.minBet;
        let deck = [];
        let player = [];
        let dealer = [];
        let phase = 'betting';
        let hideDealer = true;
        let rounds = 0;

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
            if (deck.length < 20) {
                deck = createDeck();
            }

            return deck.pop();
        };

        const cardValue = (rank) => {
            if (rank === 'A') {
                return 11;
            }

            return ['K', 'Q', 'J'].includes(rank) ? 10 : parseInt(rank, 10);
        };

        const handValue = (hand) => {
            let total = hand.reduce((sum, card) => sum + cardValue(card.rank), 0);
            let aces = hand.filter((card) => card.rank === 'A').length;

            while (total > 21 && aces > 0) {
                total -= 10;
                aces -= 1;
            }

            return total;
        };

        const isBlackjack = (hand) => hand.length === 2 && handValue(hand) === 21;

        const paintBar = () => {
            bar.set('chips', chips);
            bar.set('bet', Math.min(bet, Math.max(chips, cfg().minBet)));
            bar.set('rounds', rounds);
        };

        const paintCard = (card, faceDown) => {
            const element = document.createElement('div');
            element.className = 'g-blackjack-card';

            if (faceDown) {
                element.classList.add('is-back');

                return element;
            }

            element.classList.add(['♥', '♦'].includes(card.suit) ? 'is-red' : 'is-black');

            const rank = document.createElement('span');
            rank.className = 'rank';
            rank.textContent = card.rank;

            const suit = document.createElement('span');
            suit.className = 'suit';
            suit.textContent = card.suit;

            element.append(rank, suit);

            return element;
        };

        const paintHands = () => {
            dealerHand.replaceChildren(...dealer.map((card, index) => paintCard(card, hideDealer && index === 0)));
            playerHand.replaceChildren(...player.map((card) => paintCard(card, false)));

            const dealerTotal = hideDealer && dealer.length > 0 ? '(?)' : (dealer.length > 0 ? `(${handValue(dealer)})` : '');
            dealerLabel.textContent = `庄家 ${dealerTotal}`;
            playerLabel.textContent = player.length > 0 ? `你的手牌 (${handValue(player)})` : '你的手牌';
        };

        const setPhase = (next) => {
            phase = next;
            betMinus.disabled = phase !== 'betting';
            betPlus.disabled = phase !== 'betting';
            dealButton.disabled = phase !== 'betting';
            hitButton.disabled = phase !== 'playing';
            standButton.disabled = phase !== 'playing';
            doubleButton.disabled = ! (phase === 'playing' && player.length === 2 && chips >= bet);
            hintButton.disabled = ! (cfg().hints && phase === 'playing');
            hintButton.classList.toggle('hidden', ! cfg().hints);
            [betMinus, betPlus, dealButton, hitButton, standButton, doubleButton].forEach((button) => {
                button.classList.toggle('opacity-50', button.disabled);
            });
        };

        /** 与原实现一致的基本策略提示 */
        const hint = () => {
            const total = handValue(player);
            const up = hideDealer ? cardValue(dealer[1]?.rank ?? '2') : handValue(dealer);

            if (total >= 17) {
                return '停牌';
            }

            if (total <= 11) {
                return '要牌';
            }

            if (total >= 12 && total <= 16 && up >= 7) {
                return '要牌';
            }

            if (total >= 12 && total <= 16 && up <= 6) {
                return '停牌';
            }

            return total < 17 ? '要牌' : '停牌';
        };

        const settle = (checkNatural) => {
            hideDealer = false;
            paintHands();
            setPhase('settled');
            rounds += 1;

            const playerTotal = handValue(player);
            const dealerTotal = handValue(dealer);
            const playerBJ = isBlackjack(player);
            const dealerBJ = isBlackjack(dealer);
            let title = '';
            let message = '';
            let payout = 0;

            if (checkNatural) {
                if (playerBJ && dealerBJ) {
                    title = '平局';
                    message = '双方都是 Blackjack。';
                    payout = bet;
                } else if (playerBJ) {
                    title = 'Blackjack！';
                    message = '按 3:2 赔付。';
                    payout = bet + Math.floor(bet * 1.5);
                } else {
                    title = '庄家 Blackjack';
                    message = '这局你输了。';
                    payout = 0;
                }
            } else if (playerTotal > 21) {
                title = '爆点';
                message = '你的点数超过 21。';
            } else if (dealerTotal > 21) {
                title = '你赢了！';
                message = '庄家爆点。';
                payout = bet * 2;
            } else if (playerTotal > dealerTotal) {
                title = '你赢了！';
                message = `${playerTotal} 比 ${dealerTotal}。`;
                payout = bet * 2;
            } else if (playerTotal < dealerTotal) {
                title = '庄家胜';
                message = `${dealerTotal} 比 ${playerTotal}。`;
            } else {
                title = '平局';
                message = `双方都是 ${playerTotal} 点，退还下注。`;
                payout = bet;
            }

            chips += payout;
            paintBar();

            const out = chips < cfg().minBet;

            overlay.show({
                heading: title,
                message: `${message}${out ? ' 筹码不够了，将开始新的一局。' : ''}`,
                label: out ? '重新开始' : '下一局',
                onAction: () => (out ? startSession() : resetRound()),
            });

            status.textContent = `${title}　筹码 ${chips}`;
        };

        const deal = () => {
            if (chips < bet) {
                status.textContent = '筹码不足，先减少下注额。';

                return;
            }

            chips -= bet;
            player = [drawCard(), drawCard()];
            dealer = [drawCard(), drawCard()];
            hideDealer = true;
            paintBar();
            paintHands();
            overlay.hide();

            if (isBlackjack(player) || isBlackjack(dealer)) {
                settle(true);

                return;
            }

            setPhase('playing');
            status.textContent = '要牌、停牌或加倍';
        };

        const hit = () => {
            if (phase !== 'playing') {
                return;
            }

            player.push(drawCard());
            paintHands();
            doubleButton.disabled = true;

            if (handValue(player) > 21) {
                settle(false);
            }
        };

        const stand = () => {
            if (phase !== 'playing') {
                return;
            }

            hideDealer = false;

            while (handValue(dealer) < 17) {
                dealer.push(drawCard());
            }

            paintHands();
            settle(false);
        };

        const double = () => {
            if (phase !== 'playing' || player.length !== 2 || chips < bet) {
                return;
            }

            chips -= bet;
            bet *= 2;
            paintBar();
            player.push(drawCard());
            paintHands();

            if (handValue(player) > 21) {
                settle(false);

                return;
            }

            hideDealer = false;

            while (handValue(dealer) < 17) {
                dealer.push(drawCard());
            }

            paintHands();
            settle(false);
        };

        const resetRound = () => {
            const config = cfg();

            if (chips < config.minBet) {
                chips = config.chips;
            }

            bet = Math.min(Math.max(config.minBet, Math.min(bet, chips)), chips);
            player = [];
            dealer = [];
            hideDealer = true;
            overlay.hide();
            paintBar();
            paintHands();
            setPhase('betting');
            status.textContent = '调整下注后点「发牌」';
        };

        const startSession = () => {
            level = LEVELS[levelSelect.value] ? levelSelect.value : 'easy';
            chips = cfg().chips;
            bet = cfg().minBet;
            rounds = 0;
            deck = createDeck();
            resetRound();
        };

        betPlus.addEventListener('click', () => {
            bet = Math.min(bet + cfg().minBet, chips);
            paintBar();
        });

        betMinus.addEventListener('click', () => {
            bet = Math.max(bet - cfg().minBet, cfg().minBet);
            paintBar();
        });

        dealButton.addEventListener('click', () => deal());
        hitButton.addEventListener('click', () => hit());
        standButton.addEventListener('click', () => stand());
        doubleButton.addEventListener('click', () => double());
        hintButton.addEventListener('click', () => {
            status.textContent = `策略建议：${hint()}（基于基本策略表）`;
        });
        levelSelect.addEventListener('change', () => startSession());

        startSession();

        return () => {};
    },
};
