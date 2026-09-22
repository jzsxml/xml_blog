/**
 * 打地鼠 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保持原实现的随机出洞（200–1000ms）、10 秒限时与计分逻辑，
 * 改为 3×3 九洞布局并加上「最高分」（原实现每次开始会把分数清零）。
 */

import { createBar, createOverlay, createStage, readBest, saveBest } from './shell.js';

const HOLES = 9;
const ROUND_MS = 10000;
const BEST_KEY = 'whack';

export default {
    id: 'whack',
    name: '打地鼠',
    desc: '10 秒内尽量多地敲中冒出来的地鼠。',
    tags: ['反应', '鼠标 / 触控'],
    how: [
        '点「开始挑战」后地鼠会在九个洞里随机冒头，敲中一次得 1 分',
        '每只地鼠停留 200–1000 毫秒，不会连续两次出现在同一个洞',
        '限时 10 秒，结束后可以再来一次，最高分会记在本地',
    ],

    mount(root) {
        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分'],
            ['best', '最高', readBest(BEST_KEY)],
            ['time', '剩余', `${ROUND_MS / 1000} 秒`],
        ]);
        const startButton = bar.button('开始挑战', () => start(), { primary: true });
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'grid w-full max-w-md grid-cols-3 gap-3';
        stage.append(board);

        const overlay = createOverlay(stage);

        const holes = [];

        for (let index = 0; index < HOLES; index++) {
            const hole = document.createElement('button');
            hole.type = 'button';
            hole.className = 'game-whack-hole aspect-square';
            hole.dataset.index = String(index);

            const mole = document.createElement('span');
            mole.className = 'game-whack-mole';
            mole.textContent = '🐹';

            hole.append(mole);
            hole.addEventListener('click', () => bonk(hole));
            board.append(hole);
            holes.push(hole);
        }

        let score = 0;
        let playing = false;
        let lastHole = null;
        let peepTimer = null;
        let roundTimer = null;
        let countdownTimer = null;

        const up = () => holes.filter((hole) => hole.classList.contains('is-up'));

        const randomHole = () => {
            const candidates = holes.filter((hole) => hole !== lastHole);
            const hole = candidates[Math.floor(Math.random() * candidates.length)];
            lastHole = hole;

            return hole;
        };

        const peep = () => {
            if (! playing) {
                return;
            }

            const hole = randomHole();
            const duration = Math.round(Math.random() * 800 + 200);

            hole.classList.add('is-up');

            window.setTimeout(() => {
                hole.classList.remove('is-up');

                if (playing) {
                    peep();
                }
            }, duration);
        };

        const bonk = (hole) => {
            if (! playing || ! hole.classList.contains('is-up')) {
                return;
            }

            score += 1;
            hole.classList.remove('is-up');
            hole.classList.add('is-hit');
            window.setTimeout(() => hole.classList.remove('is-hit'), 200);
            bar.set('score', score);
        };

        const start = () => {
            window.clearTimeout(peepTimer);
            window.clearInterval(roundTimer);
            window.clearInterval(countdownTimer);
            up().forEach((hole) => hole.classList.remove('is-up'));

            score = 0;
            playing = true;
            lastHole = null;
            bar.set('score', score);
            bar.set('time', `${ROUND_MS / 1000} 秒`);
            overlay.hide();
            startButton.disabled = true;
            startButton.classList.add('opacity-50');
            startButton.textContent = '进行中…';

            const endsAt = Date.now() + ROUND_MS;

            peep();

            countdownTimer = window.setInterval(() => {
                const left = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));
                bar.set('time', `${left} 秒`);
            }, 250);

            roundTimer = window.setInterval(() => {
                if (Date.now() < endsAt) {
                    return;
                }

                window.clearInterval(roundTimer);
                window.clearInterval(countdownTimer);
                playing = false;
                up().forEach((hole) => hole.classList.remove('is-up'));

                const best = readBest(BEST_KEY);
                const isBest = score > best;
                saveBest(BEST_KEY, score);
                bar.set('best', readBest(BEST_KEY));
                bar.set('time', '0 秒');
                startButton.disabled = false;
                startButton.classList.remove('opacity-50');
                startButton.textContent = '再来一次';

                overlay.show({
                    heading: isBest ? '刷新最高分 🎉' : '时间到',
                    message: isBest ? `敲中 ${score} 只地鼠，是新的最高分！` : `敲中 ${score} 只地鼠，最高分 ${readBest(BEST_KEY)}。`,
                    label: '再来一次',
                    onAction: () => start(),
                });
            }, 200);
        };

        return () => {
            playing = false;
            window.clearTimeout(peepTimer);
            window.clearInterval(roundTimer);
            window.clearInterval(countdownTimer);
        };
    },
};
