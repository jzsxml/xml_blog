/**
 * 猜词吊人 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的玩法：从词表随机取词、逐字母猜、猜错累计到上限即失败、重复字母给提示；
 * 相对原实现：用「剩余机会」进度条代替原本的 CSS 小人部件（6 次机会一致），
 * 补上屏幕字母键盘（原先只有实体键盘，触屏没法玩），弹窗改为页内遮罩。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

/** 原实现的词表（开发常用词），额外补了几个同类型单词 */
const WORDS = [
    'application', 'programming', 'interface', 'wizard', 'element', 'prototype',
    'callback', 'undefined', 'arguments', 'settings', 'selector', 'container',
    'instance', 'response', 'console', 'constructor', 'token', 'function',
    'return', 'length', 'type', 'node', 'variable', 'component',
];

/** 与原实现一致的 6 次机会 */
const MAX_WRONG = 6;
const ALPHABET = 'abcdefghijklmnopqrstuvwxyz'.split('');

const STYLES = `
.g-hangman-word {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.4rem;
    font-size: clamp(1.25rem, 6vw, 1.75rem);
    font-weight: 700;
    letter-spacing: 0.05em;
    color: var(--color-slate-800);
}
.g-hangman-word span {
    display: grid;
    place-items: center;
    width: 2rem;
    height: 2.5rem;
    border-bottom: 2px solid var(--color-slate-300);
}
.g-hangman-wrong {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.35rem;
    min-height: 2rem;
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--color-rose-500);
}
.g-hangman-keys {
    display: grid;
    width: 100%;
    max-width: 26rem;
    grid-template-columns: repeat(9, minmax(0, 1fr));
    gap: 0.35rem;
}
.g-hangman-key {
    padding: 0.4rem 0;
    border: 1px solid var(--color-slate-200);
    border-radius: 0.5rem;
    background: var(--color-white);
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: uppercase;
    color: var(--color-slate-600);
    cursor: pointer;
}
.g-hangman-key:disabled {
    opacity: 0.35;
    cursor: default;
}
.g-hangman-hearts {
    letter-spacing: 0.15em;
    font-size: 1.1rem;
}
`;

export default {
    id: 'hangman',
    name: '猜词吊人',
    desc: '逐个字母猜出隐藏的英文单词，猜错 6 次就输。',
    tags: ['单词', '键盘 / 触控'],
    how: [
        '隐藏单词有几个字母就有几条下划线，用键盘或屏幕键盘猜字母',
        '猜对会填进对应的位置，猜错累计一次，错 6 次即失败',
        '同一个字母猜两次会提示「已经猜过了」，不会浪费机会',
    ],

    mount(root) {
        useGameStyles('hangman', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['row', '已经猜过的字母', 0],
            ['chances', '剩余机会', MAX_WRONG],
        ]);
        bar.button('换一个词', () => reset(), { primary: true });
        stage.append(bar.element);

        const hearts = document.createElement('p');
        hearts.className = 'g-hangman-hearts text-slate-500';
        stage.append(hearts);

        const word = document.createElement('div');
        word.className = 'g-hangman-word';
        stage.append(word);

        const wrong = document.createElement('div');
        wrong.className = 'g-hangman-wrong';
        stage.append(wrong);

        const keyboard = document.createElement('div');
        keyboard.className = 'g-hangman-keys';
        stage.append(keyboard);

        const note = document.createElement('p');
        note.className = 'text-sm text-slate-500';
        note.textContent = '按键盘字母，或点下面的字母键';
        stage.append(note);

        const overlay = createOverlay(stage);

        let selected = '';
        let correct = [];
        let wrongLetters = [];
        let playable = true;

        const keys = ALPHABET.map((letter) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'g-hangman-key';
            button.textContent = letter;
            button.addEventListener('click', () => guess(letter));
            keyboard.append(button);

            return button;
        });

        const paintWord = () => {
            word.replaceChildren(...selected.split('').map((letter) => {
                const span = document.createElement('span');
                span.textContent = correct.includes(letter) ? letter : '';

                return span;
            }));
        };

        const paintWrong = () => {
            wrong.replaceChildren();

            if (wrongLetters.length === 0) {
                return;
            }

            const label = document.createElement('span');
            label.className = 'text-xs font-normal text-slate-400';
            label.textContent = '猜错的字母：';
            wrong.append(label);

            wrongLetters.forEach((letter) => {
                const span = document.createElement('span');
                span.textContent = letter.toUpperCase();
                wrong.append(span);
            });
        };

        const paintBar = () => {
            bar.set('row', new Set([...correct, ...wrongLetters]).size);
            bar.set('chances', Math.max(0, MAX_WRONG - wrongLetters.length));
            hearts.textContent = '❤️'.repeat(Math.max(0, MAX_WRONG - wrongLetters.length))
                + '🖤'.repeat(Math.min(MAX_WRONG, wrongLetters.length));
        };

        const finish = (win) => {
            playable = false;
            keys.forEach((key) => {
                key.disabled = true;
            });

            overlay.show({
                heading: win ? '猜对了 🎉' : '机会用完了',
                message: win ? `答案就是 ${selected}。` : `正确答案是 ${selected}。`,
                label: '换一个词',
                onAction: () => reset(),
            });
        };

        const guess = (raw) => {
            if (! playable) {
                return;
            }

            const letter = String(raw).toLowerCase();

            if (letter < 'a' || letter > 'z') {
                return;
            }

            if (correct.includes(letter) || wrongLetters.includes(letter)) {
                note.textContent = `字母 ${letter.toUpperCase()} 已经猜过了`;
                note.className = 'text-sm text-amber-600';

                return;
            }

            note.className = 'text-sm text-slate-500';
            keys.find((key) => key.textContent === letter).disabled = true;

            if (selected.includes(letter)) {
                correct.push(letter);
                paintWord();
                note.textContent = `猜对了，单词里有 ${letter.toUpperCase()}`;

                const filled = selected.split('').every((char) => correct.includes(char));

                if (filled) {
                    paintBar();
                    finish(true);
                }

                return;
            }

            wrongLetters.push(letter);
            paintWrong();
            paintBar();
            note.textContent = `单词里没有 ${letter.toUpperCase()}`;

            if (wrongLetters.length >= MAX_WRONG) {
                finish(false);
            }
        };

        const onKeydown = (event) => {
            if (event.metaKey || event.ctrlKey || event.altKey || event.key.length !== 1) {
                return;
            }

            const letter = event.key.toLowerCase();

            if (letter >= 'a' && letter <= 'z') {
                guess(letter);
            }
        };

        const reset = () => {
            selected = WORDS[Math.floor(Math.random() * WORDS.length)];
            correct = [];
            wrongLetters = [];
            playable = true;
            keys.forEach((key) => {
                key.disabled = false;
            });
            note.className = 'text-sm text-slate-500';
            note.textContent = '按键盘字母，或点下面的字母键';
            overlay.hide();
            paintWord();
            paintWrong();
            paintBar();
        };

        window.addEventListener('keydown', onKeydown);
        reset();

        return () => {
            window.removeEventListener('keydown', onKeydown);
        };
    },
};
