/**
 * 打字消词 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的玩法与节奏：10 秒倒计时、打对一个词加 1 分、
 * 按难度（easy / medium / hard）分别给 5 / 3 / 2 秒奖励，时间归零即结束。
 * 相对原实现：结束提示由「整块替换 + 刷新页面重开」改为遮罩重开，
 * 词表补足到 30 个常用词，并补上最高分与计时器清理。
 */

import { createBar, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const WORDS = [
    'sigh', 'tense', 'airplane', 'ball', 'pies', 'juice', 'warlike', 'bad',
    'north', 'dependent', 'steer', 'silver', 'highfalutin', 'superficial',
    'quince', 'eight', 'feeble', 'admit', 'drag', 'loving', 'breeze', 'cabin',
    'dolphin', 'engine', 'forest', 'gadget', 'harbor', 'island', 'jungle', 'kettle',
];

/** 与原实现一致：三种难度对应不同的加时秒数 */
const BONUS = { easy: 5, medium: 3, hard: 2 };
const START_TIME = 10;

const STYLES = `
.g-typing-game-word {
    display: grid;
    place-items: center;
    width: 100%;
    min-height: 6rem;
    border-radius: 1rem;
    background: var(--color-slate-50);
    font-size: clamp(1.5rem, 8vw, 2.25rem);
    font-weight: 700;
    letter-spacing: 0.02em;
    color: var(--color-slate-800);
}
.g-typing-game-word.is-wrong {
    animation: g-typing-game-shake 0.25s ease;
    color: var(--color-rose-500);
}
@keyframes g-typing-game-shake {
    0%, 100% { transform: translateX(0); }
    30% { transform: translateX(-8px); }
    70% { transform: translateX(8px); }
}
.g-typing-game-input {
    width: 100%;
    border-radius: 1rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.8rem 1rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 1.05rem;
    text-align: center;
    outline: none;
}
.g-typing-game-input:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
.g-typing-game-time {
    height: 0.5rem;
    overflow: hidden;
    border-radius: 9999px;
    background: var(--color-slate-200);
}
.g-typing-game-time > span {
    display: block;
    height: 100%;
    border-radius: 9999px;
    background: #6366f1;
    transition: width 0.25s linear;
}
`;

export default {
    id: 'typing-game',
    name: '打字消词',
    desc: '10 秒内尽可能多地把屏幕上的单词打出来，打对加时。',
    tags: ['打字', '键盘'],
    how: [
        '在输入框里照着屏幕上的单词原样输入，输入正确会自动换下一个词并加 1 分',
        '每打对一个词获得加时：简单 +5 秒、中等 +3 秒、困难 +2 秒',
        '初始只有 10 秒，时间归零结束；难度会记住你上次的选择',
    ],

    mount(root) {
        useGameStyles('typing-game', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['score', '得分', 0],
            ['time', '剩余', `${START_TIME}s`],
            ['best', '最高分', readBest('typing-game')],
        ]);

        const difficulty = document.createElement('select');
        difficulty.className = 'rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600';

        ['easy', 'medium', 'hard'].forEach((value) => {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = { easy: '简单 +5s', medium: '中等 +3s', hard: '困难 +2s' }[value];
            difficulty.append(option);
        });

        const saved = window.localStorage.getItem('games:typing-game:difficulty');
        difficulty.value = BONUS[saved] ? saved : 'medium';

        bar.actions.append(difficulty);
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const timeTrack = document.createElement('div');
        timeTrack.className = 'g-typing-game-time w-full max-w-xl';
        const timeFill = document.createElement('span');
        timeFill.style.width = '100%';
        timeTrack.append(timeFill);
        stage.append(timeTrack);

        const word = document.createElement('div');
        word.className = 'g-typing-game-word w-full max-w-xl';
        stage.append(word);

        const input = document.createElement('input');
        input.className = 'g-typing-game-input w-full max-w-xl';
        input.type = 'text';
        input.placeholder = '照着上面的单词输入，回车提交';
        input.autocapitalize = 'off';
        input.autocomplete = 'off';
        input.spellcheck = false;
        stage.append(input);

        const overlay = createOverlay(stage);

        let current = '';
        let score = 0;
        let time = START_TIME;
        let timer = null;
        let playing = false;

        const paintTime = () => {
            bar.set('time', `${time}s`);
            timeFill.style.width = `${Math.max(0, Math.min(100, (time / (START_TIME + 10)) * 100))}%`;
        };

        const nextWord = () => {
            current = WORDS[Math.floor(Math.random() * WORDS.length)];
            word.classList.remove('is-wrong');
            word.textContent = current;
            input.value = '';
        };

        const finish = () => {
            playing = false;
            window.clearInterval(timer);
            timer = null;
            input.disabled = true;

            const best = saveBest('typing-game', score);
            bar.set('best', best);

            overlay.show({
                heading: '时间到',
                message: `本轮得分 ${score}，最高分 ${best}。`,
                label: '再来一局',
                onAction: () => reset(),
            });
        };

        const tick = () => {
            time -= 1;
            paintTime();

            if (time <= 0) {
                time = 0;
                finish();
            }
        };

        const submit = () => {
            if (! playing) {
                return;
            }

            if (input.value.trim().toLowerCase() !== current.toLowerCase()) {
                word.classList.add('is-wrong');
                window.setTimeout(() => word.classList.remove('is-wrong'), 260);

                return;
            }

            score += 1;
            bar.set('score', score);

            // 与原实现一致：medium 默认难度，三种难度加时不同
            time += BONUS[difficulty.value] ?? BONUS.medium;
            paintTime();
            nextWord();
        };

        input.addEventListener('input', () => {
            if (playing && input.value.trim().toLowerCase() === current.toLowerCase()) {
                submit();
            }
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                submit();
            }
        });

        difficulty.addEventListener('change', () => {
            window.localStorage.setItem('games:typing-game:difficulty', difficulty.value);

            if (playing) {
                nextWord();
            }
        });

        const reset = () => {
            window.clearInterval(timer);
            score = 0;
            time = START_TIME;
            playing = true;
            input.disabled = false;
            overlay.hide();
            bar.set('score', 0);
            bar.set('best', readBest('typing-game'));
            paintTime();
            nextWord();
            input.focus();
            timer = window.setInterval(tick, 1000);
        };

        reset();

        return () => {
            playing = false;
            window.clearInterval(timer);
        };
    },
};
