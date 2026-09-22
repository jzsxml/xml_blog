/**
 * 记忆翻牌 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保持原实现的 4×4 / 8 对、翻牌比对与「不匹配抖动」节奏，
 * 图片资源换成本站内置 emoji（原实现依赖仓库里的 images/img-*.png），并记录步数。
 */

import { createBar, createOverlay, createStage, readBest, saveBest } from './shell.js';

const PAIRS = 8;
const FACES = ['🍎', '🍇', '🍉', '🍋', '🍑', '🍒', '🥝', '🍍'];
const BEST_KEY = 'memory';

export default {
    id: 'memory',
    name: '记忆翻牌',
    desc: '翻开两张牌，图案相同即配对成功。',
    tags: ['记忆', '鼠标 / 触控'],
    how: [
        '点开两张牌，图案相同就保持翻开并配对成功',
        '图案不同会在 1.2 秒后自动翻回去',
        '用最少的步数配对完 8 对，步数越少成绩越好',
    ],

    mount(root) {
        const stage = createStage(root);

        const bar = createBar([
            ['matched', '已配对', `0 / ${PAIRS}`],
            ['moves', '步数'],
            ['best', '最少步数', readBest(BEST_KEY) || '—'],
        ]);
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'grid w-full max-w-md grid-cols-4 gap-2 sm:gap-3';
        stage.append(board);

        const overlay = createOverlay(stage);

        let first = null;
        let second = null;
        let locked = false;
        let matched = 0;
        let moves = 0;
        const cards = [];

        const buildCard = () => {
            const card = document.createElement('button');
            card.type = 'button';
            card.className = 'game-memory-card aspect-square';
            card.dataset.face = '';

            const inner = document.createElement('span');
            inner.className = 'game-memory-inner';

            const front = document.createElement('span');
            front.className = 'game-memory-face game-memory-front';
            front.textContent = '?';

            const back = document.createElement('span');
            back.className = 'game-memory-face game-memory-back';

            inner.append(front, back);
            card.append(inner);
            card.addEventListener('click', () => flip(card));

            return { card, back };
        };

        for (let index = 0; index < PAIRS * 2; index++) {
            const item = buildCard();
            board.append(item.card);
            cards.push(item);
        }

        const flip = (card) => {
            if (locked || card === first || card.dataset.done === '1' || card.classList.contains('is-flipped')) {
                return;
            }

            card.classList.add('is-flipped');

            if (! first) {
                first = card;

                return;
            }

            second = card;
            locked = true;
            moves += 1;
            bar.set('moves', moves);

            if (first.dataset.face === second.dataset.face) {
                matched += 1;
                bar.set('matched', `${matched} / ${PAIRS}`);
                first.dataset.done = '1';
                second.dataset.done = '1';
                first.classList.add('is-matched');
                second.classList.add('is-matched');
                first = null;
                second = null;
                locked = false;

                if (matched === PAIRS) {
                    const best = readBest(BEST_KEY);
                    const isBest = best === 0 || moves < best;
                    saveBest(BEST_KEY, moves);
                    bar.set('best', isBest ? moves : readBest(BEST_KEY));

                    window.setTimeout(() => {
                        overlay.show({
                            heading: '全部配对完成 🎉',
                            message: isBest ? `用了 ${moves} 步，刷新了最少步数记录！` : `用了 ${moves} 步，最少步数 ${readBest(BEST_KEY)}。`,
                            label: '再来一局',
                            onAction: () => reset(),
                        });
                    }, 600);
                }

                return;
            }

            // 不匹配：先抖一下再翻回去（与原实现的时间点一致）
            window.setTimeout(() => {
                first?.classList.add('is-shake');
                second?.classList.add('is-shake');
            }, 400);

            window.setTimeout(() => {
                [first, second].forEach((card) => card?.classList.remove('is-shake', 'is-flipped'));
                first = null;
                second = null;
                locked = false;
            }, 1200);
        };

        const reset = () => {
            overlay.hide();
            first = null;
            second = null;
            locked = false;
            matched = 0;
            moves = 0;
            bar.set('matched', `0 / ${PAIRS}`);
            bar.set('moves', 0);
            bar.set('best', readBest(BEST_KEY) || '—');

            // 与原实现一致：8 个图案各两张打乱后铺开
            const pool = [...FACES, ...FACES].sort(() => (Math.random() > 0.5 ? 1 : -1));

            cards.forEach((item, index) => {
                item.card.classList.remove('is-flipped', 'is-shake', 'is-matched');
                item.card.dataset.done = '0';
                item.card.dataset.face = pool[index];
                item.back.textContent = pool[index];
            });
        };

        reset();

        return () => {};
    },
};
