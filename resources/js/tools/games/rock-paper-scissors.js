/**
 * 石头剪刀布 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的「电脑从 rock / paper / scissor 中随机取值 + 三种胜法判定 + 双方累计比分」；
 * 相对原实现：三张图片素材换成 emoji（✊ ✋ ✌️），英文提示改为中文，并补上比分重置与选择高亮。
 */

import { createBar, createStage, useGameStyles } from './shell.js';

const CHOICES = [
    { id: 'rock', label: '石头', emoji: '✊', beats: 'scissor' },
    { id: 'paper', label: '布', emoji: '✋', beats: 'rock' },
    { id: 'scissor', label: '剪刀', emoji: '✌️', beats: 'paper' },
];

const STYLES = `
.g-rps-choice {
    display: grid;
    place-items: center;
    gap: 0.25rem;
    aspect-ratio: 1 / 1;
    border-radius: 1rem;
    background: var(--color-slate-100);
    font-size: clamp(2rem, 9vw, 2.75rem);
    cursor: pointer;
    transition: background-color 0.15s ease, transform 0.1s ease;
}
.g-rps-choice:hover {
    background: var(--color-slate-200);
}
.g-rps-choice:active {
    transform: scale(0.95);
}
.g-rps-choice.is-picked {
    background: var(--color-indigo-50);
    box-shadow: inset 0 0 0 2px #6366f1;
}
.g-rps-choice small {
    font-size: 0.7rem;
    color: var(--color-slate-500);
}
.g-rps-hand {
    display: grid;
    place-items: center;
    gap: 0.25rem;
    border-radius: 1rem;
    background: var(--color-slate-50);
    padding: 0.75rem;
}
.g-rps-hand span {
    font-size: clamp(2rem, 10vw, 3rem);
    line-height: 1;
}
.g-rps-hand small {
    font-size: 0.7rem;
    color: var(--color-slate-400);
}
`;

export default {
    id: 'rock-paper-scissors',
    name: '石头剪刀布',
    desc: '和电脑猜拳，石头赢剪刀、剪刀赢布、布赢石头。',
    tags: ['手速', '鼠标 / 触控'],
    how: [
        '点石头 ✊、布 ✋ 或剪刀 ✌️ 出招，电脑同时随机出手',
        '三种胜负关系判定与原文一致：石头 > 剪刀 > 布 > 石头，同拳算平局',
        '双方比分一直累计，可点「重置比分」重新开始',
    ],

    mount(root) {
        useGameStyles('rock-paper-scissors', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['user', '你的得分', 0],
            ['computer', '电脑得分', 0],
            ['rounds', '回合数', 0],
        ]);
        bar.button('重置比分', () => reset(), { primary: true });
        stage.append(bar.element);

        const hands = document.createElement('div');
        hands.className = 'grid w-full max-w-md grid-cols-2 gap-3';
        stage.append(hands);

        const makeHand = (label) => {
            const box = document.createElement('div');
            box.className = 'g-rps-hand';

            const emoji = document.createElement('span');
            emoji.textContent = '❔';

            const caption = document.createElement('small');
            caption.textContent = label;

            box.append(emoji, caption);

            return { box, emoji };
        };

        const userHand = makeHand('你出');
        const computerHand = makeHand('电脑出');
        hands.append(userHand.box, computerHand.box);

        const result = document.createElement('p');
        result.className = 'text-sm font-medium text-slate-600';
        result.textContent = '选一个手势开始吧';
        stage.append(result);

        const choices = document.createElement('div');
        choices.className = 'grid w-full max-w-md grid-cols-3 gap-3';
        stage.append(choices);

        let userPoints = 0;
        let computerPoints = 0;
        let rounds = 0;

        const buttons = CHOICES.map((choice) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'g-rps-choice';
            button.dataset.choice = choice.id;

            const emoji = document.createElement('span');
            emoji.textContent = choice.emoji;

            const label = document.createElement('small');
            label.textContent = choice.label;

            button.append(emoji, label);
            button.addEventListener('click', () => play(choice));
            choices.append(button);

            return button;
        });

        /** 电脑随机出手（与原实现同一套随机逻辑） */
        const computerChoice = () => CHOICES[Math.floor(Math.random() * CHOICES.length)];

        const play = (user) => {
            const computer = computerChoice();

            buttons.forEach((button) => {
                button.classList.toggle('is-picked', button.dataset.choice === user.id);
            });

            userHand.emoji.textContent = user.emoji;
            computerHand.emoji.textContent = computer.emoji;
            rounds += 1;

            if (user.id === computer.id) {
                result.textContent = `都是${user.label}，平局`;
            } else if (user.beats === computer.id) {
                userPoints += 1;
                result.textContent = `你赢了：${user.label} 胜过 ${computer.label}`;
            } else {
                computerPoints += 1;
                result.textContent = `你输了：${computer.label} 胜过 ${user.label}`;
            }

            bar.set('user', userPoints);
            bar.set('computer', computerPoints);
            bar.set('rounds', rounds);
        };

        const reset = () => {
            userPoints = 0;
            computerPoints = 0;
            rounds = 0;
            userHand.emoji.textContent = '❔';
            computerHand.emoji.textContent = '❔';
            result.textContent = '比分已重置，选一个手势继续';
            buttons.forEach((button) => button.classList.remove('is-picked'));
            bar.set('user', 0);
            bar.set('computer', 0);
            bar.set('rounds', 0);
        };

        return () => {};
    },
};
