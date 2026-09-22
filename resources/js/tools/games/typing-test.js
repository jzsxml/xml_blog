/**
 * 一句话打字 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的流程与判定：点「开始」随机出一句、输入完成后点「完成」，
 * 用「按空格切分的单词逐个比对」的方式统计命中词数与总词数，并给出用时。
 * 相对原实现：句库内置在本地（原版是内联英文句子），结束后用遮罩展示成绩并可再来一句。
 */

import { createBar, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const SENTENCES = [
    'A day in the life of programmer',
    'What is JavaScript?',
    'What is React?',
    'What is Programming Language?',
    'Where are you from?',
    'This is just random word',
    'What is Remix.js?',
    'New Technologies',
    'Is programming hard?',
    'Why do you wanna become a programmer?',
    'Which programming language you like the most?',
    'What is Golang? and why do you wanna learn it?',
    'What is CSS',
    'How do you debug a memory leak?',
];

const STYLES = `
.g-typing-test-target {
    display: grid;
    place-items: center;
    width: 100%;
    min-height: 6rem;
    border-radius: 1rem;
    background: var(--color-slate-50);
    padding: 1rem;
    text-align: center;
    font-size: clamp(1rem, 4.5vw, 1.35rem);
    font-weight: 600;
    line-height: 1.8;
    color: var(--color-slate-800);
}
.g-typing-test-area {
    width: 100%;
    min-height: 5rem;
    border-radius: 1rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.85rem 1rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 0.95rem;
    line-height: 1.7;
    outline: none;
    resize: vertical;
}
.g-typing-test-area:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
.g-typing-test-area:disabled {
    background: var(--color-slate-50);
    color: var(--color-slate-400);
}
`;

export default {
    id: 'typing-test',
    name: '一句话打字',
    desc: '照着例句完整敲一遍，按单词命中率和用时计分。',
    tags: ['打字', '键盘'],
    how: [
        '点「开始」后例句会出现在上方，在下方输入框里照着敲一遍',
        '敲完点「完成」（或按 Ctrl / ⌘ + Enter），系统会按空格切词逐个比对',
        '结果显示用时与命中词数（如 6 / 8），最佳命中率会被记录下来',
    ],

    mount(root) {
        useGameStyles('typing-test', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['time', '用时', '—'],
            ['score', '命中词数', '—'],
            ['best', '最佳命中', readBest('typing-test')],
        ]);
        const startButton = bar.button('开始', () => start(), { primary: true });
        const doneButton = bar.button('完成', () => done());
        stage.append(bar.element);

        const target = document.createElement('div');
        target.className = 'g-typing-test-target w-full max-w-xl';
        target.textContent = '点「开始」抽取一句话';
        stage.append(target);

        const area = document.createElement('textarea');
        area.className = 'g-typing-test-area w-full max-w-xl';
        area.placeholder = '在这里照着上面的句子输入…';
        area.disabled = true;
        area.spellcheck = false;
        area.autocapitalize = 'off';
        stage.append(area);

        const overlay = createOverlay(stage);

        let sentence = '';
        let startedAt = 0;
        let playing = false;

        const paintButtons = () => {
            startButton.textContent = playing ? '换一句' : '开始';
            doneButton.disabled = ! playing;
            doneButton.classList.toggle('opacity-50', ! playing);
        };

        const start = () => {
            sentence = SENTENCES[Math.floor(Math.random() * SENTENCES.length)];
            target.textContent = sentence;
            area.value = '';
            area.disabled = false;
            area.focus();
            startedAt = Date.now();
            playing = true;
            bar.set('time', '计时中…');
            bar.set('score', '—');
            overlay.hide();
            paintButtons();
        };

        const done = () => {
            if (! playing) {
                return;
            }

            playing = false;
            area.disabled = true;

            const seconds = Math.round(((Date.now() - startedAt) / 1000) * 10) / 10;

            // 与原实现一致的比对方式：按空格切词后逐个位置比较
            const expected = sentence.split(' ');
            const typed = area.value.split(' ');
            let hits = 0;

            expected.forEach((word, index) => {
                if (word === typed[index]) {
                    hits += 1;
                }
            });

            const best = saveBest('typing-test', hits);

            bar.set('time', `${seconds} 秒`);
            bar.set('score', `${hits} / ${expected.length}`);
            bar.set('best', best);
            paintButtons();

            overlay.show({
                heading: hits === expected.length ? '一字不差 🎉' : '本句完成',
                message: `用时 ${seconds} 秒，命中 ${hits} / ${expected.length} 个词，最佳命中 ${best} 个。`,
                label: '再来一句',
                onAction: () => start(),
            });
        };

        area.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                event.preventDefault();
                done();
            }
        });

        paintButtons();

        return () => {};
    },
};
