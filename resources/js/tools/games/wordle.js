/**
 * 猜单词 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的核心玩法：难度决定单词长度与猜测次数（4 / 5 / 6 字母，6 / 6 / 5 次机会）、
 * 键盘与屏幕键盘输入、绿（位置正确）/ 黄（字母存在但位置不对）/ 灰（没有这个字母）三色反馈。
 * 相对原实现：原版 41 KB 的脚本里大部分是各难度的超大词表，这里换成内联的精简常用词表；
 * 反馈判定改用标准的「先判位置正确、再判剩余字母」两轮算法（原实现对重复字母的判定会偏松）；
 * 另外不校验猜测是否为合法单词，避免精简词表后出现「词在表里但猜不了」的尴尬。
 */

import { createBar, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

/** 精简词表（按长度分类），全部为常见英文单词 */
const WORDS = {
    4: [
        'able', 'acid', 'area', 'army', 'away', 'baby', 'back', 'ball', 'band', 'bank',
        'base', 'bath', 'bear', 'beat', 'bell', 'best', 'bird', 'blue', 'boat', 'body',
        'bone', 'book', 'boot', 'bowl', 'cake', 'calm', 'card', 'care', 'case', 'cash',
        'city', 'club', 'coat', 'code', 'cold', 'cook', 'cool', 'copy', 'dark', 'data',
        'dawn', 'deep', 'desk', 'door', 'down', 'draw', 'east', 'easy', 'edge', 'face',
    ],
    5: [
        'about', 'above', 'actor', 'admit', 'adopt', 'adult', 'after', 'again', 'agent', 'agree',
        'ahead', 'alarm', 'album', 'alert', 'alive', 'allow', 'alone', 'along', 'among', 'anger',
        'angle', 'apple', 'apply', 'arena', 'argue', 'arise', 'array', 'aside', 'asset', 'audio',
        'avoid', 'awake', 'award', 'aware', 'basic', 'beach', 'begin', 'below', 'bench', 'birth',
        'black', 'blame', 'blind', 'block', 'blood', 'board', 'boost', 'brain', 'brand', 'bread',
        'break', 'brief', 'bring', 'broad', 'brown', 'build', 'buyer', 'cable', 'carry', 'catch',
        'cause', 'chain', 'chair', 'charm', 'chart', 'chase', 'cheap', 'check', 'chest', 'chief',
        'child', 'civil', 'claim', 'class', 'clean', 'clear', 'click', 'clock', 'close', 'coach',
        'coast', 'count', 'court', 'cover', 'craft', 'crash', 'cream', 'crime', 'cross', 'crowd',
        'crown', 'curve', 'cycle', 'daily', 'dance', 'dealt', 'death', 'delay', 'depth', 'doubt',
    ],
    6: [
        'accept', 'access', 'across', 'action', 'active', 'actual', 'advice', 'affect', 'afford', 'agenda',
        'almost', 'always', 'amount', 'animal', 'annual', 'answer', 'anyone', 'appeal', 'appear', 'around',
        'artist', 'aspect', 'assess', 'assist', 'assume', 'attach', 'attack', 'attend', 'author', 'avenue',
        'backup', 'balance', 'barrel', 'basket', 'battle', 'beauty', 'become', 'before', 'behalf', 'behind',
        'belief', 'belong', 'better', 'beyond', 'bitter', 'border', 'bottle', 'bottom', 'branch', 'breath',
        'bridge', 'bright', 'broken', 'budget', 'button', 'camera', 'cancel', 'cancer', 'candle', 'canvas',
    ],
};

/** 与原实现一致的难度设置：字母数与允许猜测次数 */
const LEVELS = {
    4: { guesses: 6, label: '简单（4 字母 · 6 次）' },
    5: { guesses: 6, label: '中等（5 字母 · 6 次）' },
    6: { guesses: 5, label: '困难（6 字母 · 5 次）' },
};

const KEY_ROWS = ['qwertyuiop', 'asdfghjkl', 'zxcvbnm'];

const STYLES = `
.g-wordle-board {
    display: grid;
    gap: 0.4rem;
}
.g-wordle-row {
    display: grid;
    gap: 0.4rem;
}
.g-wordle-tile {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    border-radius: 0.6rem;
    border: 2px solid var(--color-slate-200);
    background: var(--color-white);
    font-size: clamp(1rem, 4vw, 1.35rem);
    font-weight: 700;
    text-transform: uppercase;
    color: var(--color-slate-700);
    transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.1s ease;
}
.g-wordle-tile.is-filled {
    border-color: var(--color-slate-400);
}
.g-wordle-tile.is-correct {
    border-color: #16a34a;
    background: #16a34a;
    color: #fff;
}
.g-wordle-tile.is-present {
    border-color: #ca8a04;
    background: #ca8a04;
    color: #fff;
}
.g-wordle-tile.is-absent {
    border-color: var(--color-slate-400);
    background: var(--color-slate-400);
    color: #fff;
}
.g-wordle-keys {
    display: grid;
    width: 100%;
    max-width: 24rem;
    gap: 0.3rem;
}
.g-wordle-key {
    flex: 1 1 auto;
    min-width: 1.9rem;
    padding: 0.5rem 0;
    border-radius: 0.5rem;
    background: var(--color-slate-200);
    font-size: 0.78rem;
    font-weight: 600;
    text-transform: uppercase;
    color: var(--color-slate-600);
    cursor: pointer;
}
.g-wordle-key.is-correct {
    background: #16a34a;
    color: #fff;
}
.g-wordle-key.is-present {
    background: #ca8a04;
    color: #fff;
}
.g-wordle-key.is-absent {
    background: var(--color-slate-300);
    color: var(--color-slate-500);
}
`;

export default {
    id: 'wordle',
    name: '猜单词',
    desc: '6 次机会猜出隐藏的英文单词，用颜色反馈逐步逼近答案。',
    tags: ['单词', '键盘 / 触控'],
    how: [
        '先选难度：4 / 5 字母有 6 次机会，6 字母有 5 次机会',
        '每猜一个词后，绿色表示字母和位置都对，黄色表示字母存在但位置不对，灰色表示答案里没有这个字母',
        '实体键盘直接输入，回车提交、退格删除；也可以点屏幕键盘。猜中会显示用了多少次机会',
    ],

    mount(root) {
        useGameStyles('wordle', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['row', '已猜', 0],
            ['left', '剩余机会', 0],
            ['best', '最少次数', readBest('wordle') || '—'],
        ]);

        const levelSelect = document.createElement('select');
        levelSelect.className = 'rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600';

        Object.entries(LEVELS).forEach(([length, config]) => {
            const option = document.createElement('option');
            option.value = length;
            option.textContent = config.label;
            levelSelect.append(option);
        });

        levelSelect.value = '5';
        bar.actions.append(levelSelect);
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const board = document.createElement('div');
        board.className = 'g-wordle-board';
        stage.append(board);

        const keyboard = document.createElement('div');
        keyboard.className = 'g-wordle-keys';
        stage.append(keyboard);

        const status = document.createElement('p');
        status.className = 'text-sm text-slate-500';
        status.textContent = '用键盘或屏幕键盘输入单词，回车提交';
        stage.append(status);

        const overlay = createOverlay(stage);

        let length = 5;
        let maxGuesses = 6;
        let answer = '';
        let guesses = [];
        let draft = '';
        let finished = false;
        const letterState = new Map();

        const keys = [];
        const tiles = [];

        const paintKeys = () => {
            keys.forEach((key) => {
                const state = letterState.get(key.dataset.letter);

                key.classList.remove('is-correct', 'is-present', 'is-absent');

                if (state) {
                    key.classList.add(`is-${state}`);
                }
            });
        };

        const paintBoard = () => {
            tiles.forEach((row, rowIndex) => {
                const guess = guesses[rowIndex] ?? '';
                const result = guesses[rowIndex] ? scoreGuess(guess) : null;

                row.forEach((tile, column) => {
                    const letter = result ? guess[column] : (rowIndex === guesses.length ? draft[column] ?? '' : '');

                    tile.textContent = letter ?? '';
                    tile.classList.toggle('is-filled', Boolean(letter));
                    tile.classList.remove('is-correct', 'is-present', 'is-absent');

                    if (result) {
                        tile.classList.add(`is-${result[column]}`);
                    }
                });
            });

            bar.set('row', guesses.length);
            bar.set('left', Math.max(0, maxGuesses - guesses.length));
        };

        /** 标准两轮判定：先标记位置正确的，再在剩余字母里找存在但错位的 */
        const scoreGuess = (guess) => {
            const result = new Array(length).fill('absent');
            const pool = answer.split('');

            guess.split('').forEach((letter, index) => {
                if (letter === answer[index]) {
                    result[index] = 'correct';
                    pool[index] = null;
                }
            });

            guess.split('').forEach((letter, index) => {
                if (result[index] === 'correct') {
                    return;
                }

                const found = pool.indexOf(letter);

                if (found >= 0) {
                    result[index] = 'present';
                    pool[found] = null;
                }
            });

            return result;
        };

        const rememberLetters = (guess) => {
            const result = scoreGuess(guess);
            const rank = { absent: 0, present: 1, correct: 2 };

            guess.split('').forEach((letter, index) => {
                const state = result[index];
                const current = letterState.get(letter);

                if (! current || rank[state] > rank[current]) {
                    letterState.set(letter, state);
                }
            });

            paintKeys();
        };

        const finish = (win) => {
            finished = true;
            const used = guesses.length;
            const best = win ? saveBest('wordle', Math.max(1, maxGuesses - used + 1)) : readBest('wordle');

            bar.set('best', best || '—');
            status.textContent = win ? `猜中了！答案 ${answer}` : `没猜出来，答案是 ${answer}`;

            overlay.show({
                heading: win ? `猜中了 🎉（第 ${used} 次）` : '机会用完了',
                message: win ? `答案是 ${answer}，最少次数记录已更新为 ${best}。` : `正确答案是 ${answer}，再试一次吧。`,
                label: '再来一局',
                onAction: () => reset(),
            });
        };

        const submit = () => {
            if (finished) {
                return;
            }

            if (draft.length !== length) {
                status.textContent = `需要输入 ${length} 个字母`;

                return;
            }

            guesses.push(draft);
            rememberLetters(draft);
            draft = '';
            paintBoard();

            if (guesses[guesses.length - 1] === answer) {
                finish(true);

                return;
            }

            if (guesses.length >= maxGuesses) {
                finish(false);

                return;
            }

            status.textContent = `还剩 ${maxGuesses - guesses.length} 次机会`;
        };

        const type = (letter) => {
            if (finished || draft.length >= length) {
                return;
            }

            draft += letter;
            paintBoard();
        };

        const backspace = () => {
            if (finished || draft.length === 0) {
                return;
            }

            draft = draft.slice(0, -1);
            paintBoard();
        };

        const onKeydown = (event) => {
            if (event.metaKey || event.ctrlKey || event.altKey) {
                return;
            }

            if (event.key === 'Enter') {
                event.preventDefault();
                submit();

                return;
            }

            if (event.key === 'Backspace') {
                event.preventDefault();
                backspace();

                return;
            }

            if (event.key.length === 1 && /[a-zA-Z]/.test(event.key)) {
                type(event.key.toLowerCase());
            }
        };

        KEY_ROWS.forEach((rows, rowIndex) => {
            const line = document.createElement('div');
            line.className = 'flex justify-center gap-1';

            if (rowIndex === 2) {
                const enter = document.createElement('button');
                enter.type = 'button';
                enter.className = 'g-wordle-key';
                enter.textContent = '回车';
                enter.addEventListener('click', () => submit());
                line.append(enter);
            }

            rows.split('').forEach((letter) => {
                const key = document.createElement('button');
                key.type = 'button';
                key.className = 'g-wordle-key';
                key.dataset.letter = letter;
                key.textContent = letter;
                key.addEventListener('click', () => type(letter));
                line.append(key);
                keys.push(key);
            });

            if (rowIndex === 2) {
                const back = document.createElement('button');
                back.type = 'button';
                back.className = 'g-wordle-key';
                back.textContent = '⌫';
                back.addEventListener('click', () => backspace());
                line.append(back);
            }

            keyboard.append(line);
        });

        const reset = () => {
            length = Number(levelSelect.value) || 5;
            maxGuesses = LEVELS[length].guesses;
            answer = WORDS[length][Math.floor(Math.random() * WORDS[length].length)];
            guesses = [];
            draft = '';
            finished = false;
            letterState.clear();
            paintKeys();
            overlay.hide();
            status.textContent = `${length} 个字母，共 ${maxGuesses} 次机会，回车提交`;

            board.replaceChildren();

            const existing = board.style.gridTemplateColumns;

            board.style.gridTemplateColumns = `repeat(${length}, minmax(0, 1fr))`;
            void existing;
            tiles.length = 0;

            for (let row = 0; row < maxGuesses; row++) {
                const line = document.createElement('div');
                line.className = 'g-wordle-row';
                line.style.gridTemplateColumns = `repeat(${length}, minmax(0, 1fr))`;

                const rowTiles = [];

                for (let column = 0; column < length; column++) {
                    const tile = document.createElement('div');
                    tile.className = 'g-wordle-tile';
                    line.append(tile);
                    rowTiles.push(tile);
                }

                board.append(line);
                tiles.push(rowTiles);
            }

            paintBoard();
        };

        levelSelect.addEventListener('change', () => reset());
        window.addEventListener('keydown', onKeydown);
        reset();

        return () => {
            window.removeEventListener('keydown', onKeydown);
        };
    },
};
