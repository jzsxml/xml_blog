/**
 * 猜数字 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的规则：目标数为 0-99 的随机整数、共 10 次机会、提示「高了 / 低了 / 非法输入」；
 * 相对原实现：把「输掉后变成 Play Again 按钮 + 刷新页面」改成页内重开与遮罩提示，并补上剩余次数进度。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

const MAX_CHANCES = 10;
const MAX_NUMBER = 100;

const STYLES = `
.g-number-guessing-field {
    width: 100%;
    border-radius: 0.75rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.7rem 0.9rem;
    font-size: 1rem;
    text-align: center;
    outline: none;
}
.g-number-guessing-field:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
.g-number-guessing-hint {
    min-height: 1.5rem;
    font-size: 0.9rem;
    font-weight: 500;
}
`;

export default {
    id: 'number-guessing',
    name: '猜数字',
    desc: '10 次机会猜出 0-99 之间的随机数字。',
    tags: ['推理', '键盘 / 触控'],
    how: [
        '目标数字是 0 到 99 之间的随机整数，你有 10 次机会',
        '每次猜完会提示「高了」还是「低了」，输入框按回车也能提交',
        '用完 10 次机会即失败，猜中或失败都可以直接点遮罩里的按钮重开',
    ],

    mount(root) {
        useGameStyles('number-guessing', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['chances', '剩余机会', MAX_CHANCES],
            ['tries', '已猜次数', 0],
        ]);
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const form = document.createElement('form');
        form.className = 'g-number-guessing-form w-full max-w-sm space-y-3';
        stage.append(form);

        const input = document.createElement('input');
        input.className = 'g-number-guessing-field';
        input.type = 'number';
        input.inputMode = 'numeric';
        input.min = '0';
        input.max = String(MAX_NUMBER - 1);
        input.placeholder = '输入 0-99 的数字';
        input.autocomplete = 'off';

        const hint = document.createElement('p');
        hint.className = 'g-number-guessing-hint text-center text-slate-500';
        hint.textContent = '输入数字后点「猜！」或直接回车';

        const submit = document.createElement('button');
        submit.type = 'submit';
        submit.className = 'tool-btn w-full justify-center';
        submit.textContent = '猜！';

        form.append(input, submit, hint);

        const range = document.createElement('div');
        range.className = 'w-full max-w-sm rounded-2xl bg-slate-50 p-3 text-center text-xs text-slate-400';
        range.textContent = '有效范围：0 - 99';
        stage.append(range);

        const overlay = createOverlay(stage);

        let target = 0;
        let chances = MAX_CHANCES;
        let tries = 0;
        let finished = false;

        const setHint = (text, tone = 'text-slate-500') => {
            hint.className = `g-number-guessing-hint text-center ${tone}`;
            hint.textContent = text;
        };

        const finish = (win) => {
            finished = true;
            input.disabled = true;
            submit.disabled = true;

            overlay.show({
                heading: win ? '猜中了 🎉' : '机会用完了',
                message: win
                    ? `答案就是 ${target}，你用了 ${tries} 次机会。`
                    : `答案其实是 ${target}，下次试试二分法。`,
                label: '再来一局',
                onAction: () => reset(),
            });
        };

        form.addEventListener('submit', (event) => {
            event.preventDefault();

            if (finished) {
                return;
            }

            const raw = input.value.trim();
            const value = Number(raw);

            // 与原实现一致：无效输入会消耗一次机会
            chances -= 1;
            tries += 1;
            bar.set('chances', Math.max(0, chances));
            bar.set('tries', tries);
            input.value = '';

            if (raw === '' || Number.isNaN(value) || value < 0 || value >= MAX_NUMBER) {
                setHint('这不是一个有效的数字（需要 0-99）。', 'text-rose-500');
            } else if (value === target) {
                setHint('恭喜，猜对了！', 'text-emerald-600');
                finish(true);

                return;
            } else if (value > target) {
                setHint('猜高了，往小一点试。', 'text-indigo-600');
            } else {
                setHint('猜低了，往大一点试。', 'text-indigo-600');
            }

            if (chances <= 0) {
                setHint(`机会用完了，答案是 ${target}。`, 'text-rose-500');
                finish(false);
            } else if (! finished) {
                input.focus();
            }
        });

        const reset = () => {
            target = Math.floor(Math.random() * MAX_NUMBER);
            chances = MAX_CHANCES;
            tries = 0;
            finished = false;
            input.disabled = false;
            submit.disabled = false;
            input.value = '';
            setHint('输入数字后点「猜！」或直接回车');
            bar.set('chances', MAX_CHANCES);
            bar.set('tries', 0);
            overlay.hide();
            input.focus();
        };

        reset();

        return () => {};
    },
};
