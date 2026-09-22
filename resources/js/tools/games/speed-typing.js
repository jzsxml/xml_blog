/**
 * 打字测速 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的判定与算法：逐字符比对并分别标绿 / 标红、整句正确后自动换句、
 * 速度按原公式 `正确字符数 × 60 ÷ (秒数 × 5)` 计算（相当于每分钟单词数）。
 * 相对原实现：原版用 fetch 调 quotable.io 接口取随机句子（离线不可用），这里换成本地句库；
 * 修正了原版 `timer.textContent` 的隐式全局笔误，并补上最佳成绩与计时器清理。
 */

import { createBar, createStage, readBest, saveBest, useGameStyles } from './shell.js';

/** 本地句库：原文是从接口取随机名言，这里内置常用句子（不联网） */
const SENTENCES = [
    'The quick brown fox jumps over the lazy dog.',
    'Practice makes perfect when you keep typing every day.',
    'A journey of a thousand miles begins with a single step.',
    'Clean code always looks like it was written by someone who cares.',
    'Knowledge is power, but character is more.',
    'Simplicity is the soul of efficiency.',
    'Talk is cheap, show me the code.',
    'Every bug is a lesson written in a language you can read.',
    'Stay hungry, stay foolish, and keep learning new things.',
    'The best way to predict the future is to invent it.',
    'Small steps every day lead to big changes over time.',
    'Reading without thinking is like eating without digesting.',
];

const STYLES = `
.g-speed-typing-text {
    width: 100%;
    border-radius: 1rem;
    background: var(--color-slate-50);
    padding: 1rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 1rem;
    line-height: 1.9;
    letter-spacing: 0.01em;
    color: var(--color-slate-500);
    word-break: break-word;
}
.g-speed-typing-text span.is-right {
    color: #059669;
}
.g-speed-typing-text span.is-wrong {
    color: #e11d48;
    text-decoration: underline wavy #e11d48;
}
.g-speed-typing-input {
    width: 100%;
    min-height: 5rem;
    border-radius: 1rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.85rem 1rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 1rem;
    line-height: 1.7;
    outline: none;
    resize: vertical;
}
.g-speed-typing-input:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
`;

export default {
    id: 'speed-typing',
    name: '打字测速',
    desc: '照着屏幕上的句子打字，实时统计准确度与速度。',
    tags: ['打字', '键盘'],
    how: [
        '在下方输入框里照着上面的句子逐字输入，打对的字变绿、打错的变红',
        '整句一字不差输完会自动换下一句，速度按「正确字符数 × 60 ÷ (秒数 × 5)」实时计算',
        '计时从第一句开始累加，速度与用时都会显示在状态条上',
    ],

    mount(root) {
        useGameStyles('speed-typing', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['speed', '速度（WPM）', 0],
            ['time', '用时', '0 秒'],
            ['right', '正确字符', 0],
            ['best', '最佳速度', readBest('speed-typing')],
        ]);
        bar.button('换一句', () => next(), { primary: true });
        stage.append(bar.element);

        const text = document.createElement('div');
        text.className = 'g-speed-typing-text';
        stage.append(text);

        const input = document.createElement('textarea');
        input.className = 'g-speed-typing-input';
        input.placeholder = '在这里照着上面的句子输入…';
        input.spellcheck = false;
        input.autocapitalize = 'off';
        input.autocomplete = 'off';
        stage.append(input);

        let target = '';
        let startedAt = 0;
        let timer = null;
        let rightCount = 0;
        let bestSpeed = readBest('speed-typing');

        const paintTimer = () => {
            const seconds = startedAt === 0 ? 0 : Math.floor((Date.now() - startedAt) / 1000);
            bar.set('time', `${seconds} 秒`);
        };

        const paintTarget = () => {
            text.replaceChildren(...target.split('').map((character) => {
                const span = document.createElement('span');
                span.textContent = character;

                return span;
            }));
        };

        const next = () => {
            target = SENTENCES[Math.floor(Math.random() * SENTENCES.length)];
            input.value = '';
            rightCount = 0;
            paintTarget();
            input.focus();
        };

        input.addEventListener('input', () => {
            if (startedAt === 0) {
                startedAt = Date.now();
                timer = window.setInterval(paintTimer, 1000);
            }

            const spans = [...text.querySelectorAll('span')];
            const typed = input.value.split('');
            let allRight = true;
            let count = 0;

            spans.forEach((span, index) => {
                const character = typed[index];

                if (character === undefined) {
                    span.classList.remove('is-right', 'is-wrong');
                    allRight = false;
                } else if (character === span.textContent) {
                    span.classList.add('is-right');
                    span.classList.remove('is-wrong');
                    count += 1;
                } else {
                    span.classList.remove('is-right');
                    span.classList.add('is-wrong');
                    allRight = false;
                }
            });

            rightCount = count;
            const seconds = Math.max(1, (Date.now() - startedAt) / 1000);

            // 与原实现一致的速度公式（字符数 × 60 ÷ (秒数 × 5)）
            const speed = Math.round(((count * 60) / (seconds * 5)) * 10) / 10;

            bar.set('right', count);
            bar.set('speed', speed);

            if (speed > bestSpeed && count > 0) {
                bestSpeed = saveBest('speed-typing', speed);
                bar.set('best', bestSpeed);
            }

            if (allRight && typed.length === spans.length) {
                next();
            }
        });

        next();

        return () => {
            window.clearInterval(timer);
        };
    },
};
