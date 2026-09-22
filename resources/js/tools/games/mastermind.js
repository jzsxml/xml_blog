/**
 * 猜颜色 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的三档配置（4 孔 4 色 12 次 / 4 孔 6 色 10 次 / 5 孔 8 色 8 次）、
 * 黑钉（颜色与位置都对）+ 白钉（颜色对但位置不对）的判定算法、清空与提交交互；
 * 相对原实现：调色板与历史记录按本站样式重绘，结束时用遮罩提示并公布答案。
 */

import {
    createBar, createOverlay, createStage, readBest, saveBest, useGameStyles,
} from './shell.js';

const COLORS = ['#e74c3c', '#3498db', '#2ecc71', '#f1c40f', '#9b59b6', '#e67e22', '#1abc9c', '#94a3b8'];

const LEVELS = {
    easy: { label: '简单 4 孔 4 色', pegs: 4, colors: 4, guesses: 12 },
    medium: { label: '中等 4 孔 6 色', pegs: 4, colors: 6, guesses: 10 },
    hard: { label: '困难 5 孔 8 色', pegs: 5, colors: 8, guesses: 8 },
};

const STYLES = `
.g-mastermind-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.4rem;
}
.g-mastermind-peg {
    display: grid;
    place-items: center;
    width: 1.9rem;
    height: 1.9rem;
    border-radius: 9999px;
    border: 1px solid var(--color-slate-300);
    background: var(--color-white);
    cursor: pointer;
    transition: transform 0.1s ease;
}
.g-mastermind-peg.is-hidden {
    background: repeating-linear-gradient(45deg, var(--color-slate-200), var(--color-slate-200) 4px, var(--color-slate-300) 4px, var(--color-slate-300) 8px);
    cursor: default;
}
.g-mastermind-peg.is-empty {
    box-shadow: inset 0 0 0 2px var(--color-slate-100);
}
.g-mastermind-history {
    display: grid;
    gap: 0.4rem;
    max-height: 15rem;
    overflow-y: auto;
}
.g-mastermind-history-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    border-radius: 0.75rem;
    background: var(--color-slate-50);
    padding: 0.35rem 0.6rem;
}
.g-mastermind-feedback {
    display: flex;
    gap: 0.2rem;
}
.g-mastermind-fb {
    width: 0.7rem;
    height: 0.7rem;
    border-radius: 9999px;
    border: 1px solid var(--color-slate-300);
}
.g-mastermind-fb.is-black {
    background: #0f172a;
    border-color: #0f172a;
}
.g-mastermind-fb.is-white {
    background: var(--color-white);
}
`;

export default {
    id: 'mastermind',
    name: '猜颜色',
    desc: '猜出隐藏的颜色组合，黑钉表示位置和颜色都对。',
    tags: ['推理', '鼠标 / 触控'],
    how: [
        '从下方调色板点颜色填入孔位，填满后点「提交」给出反馈',
        '反馈里黑色表示颜色和位置都对，白色表示颜色对但位置不对（不含具体是哪一个）',
        '在规定的猜测次数内猜中全部孔位即获胜；三档难度分别是 4 孔 4 色 12 次、4 孔 6 色 10 次、5 孔 8 色 8 次',
    ],

    mount(root) {
        useGameStyles('mastermind', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['left', '剩余次数', 0],
            ['round', '已猜次数', 0],
            ['best', '最少次数', '—'],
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
        bar.button('重新开局', () => reset(), { primary: true });
        stage.append(bar.element);

        const secretRow = document.createElement('div');
        secretRow.className = 'g-mastermind-row justify-center';
        stage.append(secretRow);

        const currentRow = document.createElement('div');
        currentRow.className = 'g-mastermind-row justify-center';
        stage.append(currentRow);

        const palette = document.createElement('div');
        palette.className = 'g-mastermind-row justify-center';
        stage.append(palette);

        const actions = document.createElement('div');
        actions.className = 'flex gap-2';

        const clearButton = document.createElement('button');
        clearButton.type = 'button';
        clearButton.className = 'tool-chip';
        clearButton.textContent = '清空本行';

        const submitButton = document.createElement('button');
        submitButton.type = 'button';
        submitButton.className = 'tool-btn';
        submitButton.textContent = '提交';

        actions.append(clearButton, submitButton);
        stage.append(actions);

        const history = document.createElement('div');
        history.className = 'g-mastermind-history w-full max-w-md';
        stage.append(history);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '点调色板填满本行后提交';
        stage.append(status);

        const overlay = createOverlay(stage);

        let level = 'easy';
        let config = LEVELS.easy;
        let secret = [];
        let current = [];
        let rounds = [];
        let finished = false;

        const makePeg = (colorIndex, { hidden = false } = {}) => {
            const peg = document.createElement('span');
            peg.className = `g-mastermind-peg${hidden ? ' is-hidden' : colorIndex === undefined ? ' is-empty' : ''}`;

            if (! hidden && colorIndex !== undefined) {
                peg.style.backgroundColor = COLORS[colorIndex];
            }

            return peg;
        };

        /** 与原实现一致的黑白钉算法 */
        const score = (guess) => {
            let blacks = 0;
            const secretLeft = [];
            const guessLeft = [];

            guess.forEach((value, index) => {
                if (value === secret[index]) {
                    blacks += 1;
                } else {
                    secretLeft.push(secret[index]);
                    guessLeft.push(value);
                }
            });

            let whites = 0;
            const used = new Array(secretLeft.length).fill(false);

            guessLeft.forEach((value) => {
                const found = secretLeft.findIndex((entry, index) => ! used[index] && entry === value);

                if (found >= 0) {
                    used[found] = true;
                    whites += 1;
                }
            });

            return { blacks, whites };
        };

        const paintSecret = (reveal) => {
            secretRow.replaceChildren(...secret.map((value, index) => makePeg(reveal ? value : undefined, { hidden: ! reveal })));

            const label = document.createElement('span');
            label.className = 'text-xs text-slate-400';
            label.textContent = reveal ? '答案：' : '答案：';
            secretRow.prepend(label);
        };

        const paintCurrent = () => {
            currentRow.replaceChildren(...current.map((value, index) => {
                const peg = makePeg(value);

                peg.addEventListener('click', () => {
                    if (finished) {
                        return;
                    }

                    current[index] = undefined;
                    paintCurrent();
                });

                return peg;
            }));

            const filled = current.filter((value) => value !== undefined).length;
            submitButton.disabled = finished || filled !== config.pegs;
            submitButton.classList.toggle('opacity-50', submitButton.disabled);
        };

        const paintPalette = () => {
            palette.replaceChildren(...Array.from({ length: config.colors }, (_, index) => {
                const peg = makePeg(index);
                peg.style.width = '2.2rem';
                peg.style.height = '2.2rem';
                peg.addEventListener('click', () => pick(index));

                return peg;
            }));
        };

        const paintHistory = () => {
            history.replaceChildren(...rounds.map((round) => {
                const row = document.createElement('div');
                row.className = 'g-mastermind-history-row';

                const pegs = document.createElement('div');
                pegs.className = 'flex gap-1.5';
                round.guess.forEach((value) => pegs.append(makePeg(value)));

                const feedback = document.createElement('div');
                feedback.className = 'g-mastermind-feedback';

                Array.from({ length: config.pegs }, (_, index) => {
                    const dot = document.createElement('span');
                    dot.className = `g-mastermind-fb${index < round.blacks ? ' is-black' : index < round.blacks + round.whites ? ' is-white' : ''}`;

                    return dot;
                }).forEach((dot) => feedback.append(dot));

                row.append(pegs, feedback);

                return row;
            }));

            bar.set('round', rounds.length);
            bar.set('left', Math.max(0, config.guesses - rounds.length));
        };

        const pick = (colorIndex) => {
            if (finished) {
                return;
            }

            const slot = current.findIndex((value) => value === undefined);

            if (slot < 0) {
                return;
            }

            current[slot] = colorIndex;
            paintCurrent();
        };

        const finish = (won) => {
            finished = true;
            paintSecret(true);
            paintCurrent();

            const best = readBest(`mastermind:${level}`);
            const isBest = won && (best === 0 || rounds.length < best);

            if (isBest) {
                saveBest(`mastermind:${level}`, rounds.length);
            }

            bar.set('best', (isBest ? rounds.length : best) || '—');
            status.textContent = won ? `猜中了，用了 ${rounds.length} 次` : '次数用完了，答案已公布';

            overlay.show({
                heading: won ? '猜中了 🎉' : '机会用完了',
                message: won
                    ? `用了 ${rounds.length} 次猜出颜色组合${isBest ? '，刷新了最少次数记录！' : '。'}`
                    : `正确答案已经显示在上方，再来一局吧。`,
                label: '再来一局',
                onAction: () => reset(),
            });
        };

        submitButton.addEventListener('click', () => {
            if (finished || current.filter((value) => value !== undefined).length !== config.pegs) {
                return;
            }

            const guess = current.slice();
            const { blacks, whites } = score(guess);
            rounds.push({ guess, blacks, whites });
            current = new Array(config.pegs).fill(undefined);
            paintHistory();
            paintCurrent();

            if (blacks === config.pegs) {
                finish(true);

                return;
            }

            if (rounds.length >= config.guesses) {
                finish(false);

                return;
            }

            status.textContent = `黑钉 ${blacks} 个（位置和颜色都对），白钉 ${whites} 个（颜色对但位置不对）`;
        });

        clearButton.addEventListener('click', () => {
            if (finished) {
                return;
            }

            current = new Array(config.pegs).fill(undefined);
            paintCurrent();
        });

        const reset = () => {
            level = levelSelect.value;
            config = LEVELS[level];
            secret = Array.from({ length: config.pegs }, () => Math.floor(Math.random() * config.colors));
            current = new Array(config.pegs).fill(undefined);
            rounds = [];
            finished = false;
            bar.set('best', readBest(`mastermind:${level}`) || '—');
            status.textContent = `共 ${config.guesses} 次机会，点调色板填满本行后提交`;
            overlay.hide();
            paintSecret(false);
            paintPalette();
            paintCurrent();
            paintHistory();
        };

        levelSelect.addEventListener('change', () => reset());
        reset();

        return () => {};
    },
};
