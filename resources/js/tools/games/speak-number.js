/**
 * 语音猜数字 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的玩法：目标数 1-100 随机、语音说出数字后提示「再小一点 / 再大一点」、
 * 数字非法或超出范围分别提示。相对原实现做了三处必要调整：
 * 1. 不再直接 new SpeechRecognition()（不支持时会抛错），而是先检测能力；
 * 2. 不支持语音识别时自动降级为手动输入，功能完整可用；
 * 3. 猜中后不再替换整页 body，改为页内遮罩与重开按钮。
 */

import { createBar, createOverlay, createStage, useGameStyles } from './shell.js';

const STYLES = `
.g-speak-number-transcript {
    display: grid;
    place-items: center;
    min-height: 3.5rem;
    border-radius: 1rem;
    background: var(--color-slate-50);
    padding: 0.75rem;
    font-size: 1.1rem;
    color: var(--color-slate-600);
}
.g-speak-number-field {
    width: 100%;
    border-radius: 0.75rem;
    border: 1px solid var(--color-slate-200);
    background: var(--color-white);
    padding: 0.7rem 0.9rem;
    text-align: center;
    outline: none;
}
.g-speak-number-field:focus {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgb(99 102 241 / 0.15);
}
.g-speak-number-listen {
    position: relative;
    display: grid;
    place-items: center;
    width: 5rem;
    height: 5rem;
    border-radius: 9999px;
    background: var(--color-slate-100);
    font-size: 2rem;
    cursor: pointer;
}
.g-speak-number-listen.is-on {
    background: #eef2ff;
    color: #4f46e5;
    animation: g-speak-number-pulse 1.2s ease-in-out infinite;
}
@keyframes g-speak-number-pulse {
    0%, 100% { box-shadow: 0 0 0 0 rgb(99 102 241 / 0.35); }
    50% { box-shadow: 0 0 0 14px rgb(99 102 241 / 0); }
}
`;

export default {
    id: 'speak-number',
    name: '语音猜数字',
    desc: '用嘴说出 1-100 的数字来猜答案，不支持语音识别时可手动输入。',
    tags: ['语音 / 输入', '麦克风'],
    how: [
        '点麦克风按钮开始收音，直接说出 1 到 100 之间的数字',
        '每次猜完会提示「再小一点」或「再大一点」，猜中即结束',
        '浏览器不支持语音识别（如部分 Firefox / Safari）时，页面会自动切换成手动输入模式',
    ],

    mount(root) {
        useGameStyles('speak-number', STYLES);

        const stage = createStage(root);

        const SpeechRecognition = window.SpeechRecognition ?? window.webkitSpeechRecognition;

        const bar = createBar([
            ['rounds', '已猜次数', 0],
            ['best', '最少次数', '—'],
        ]);
        bar.button('重新开始', () => reset(), { primary: true });
        stage.append(bar.element);

        const hint = document.createElement('p');
        hint.className = 'text-sm text-slate-500';
        hint.textContent = '点下面的麦克风，说出你猜的数字';
        stage.append(hint);

        const transcript = document.createElement('div');
        transcript.className = 'g-speak-number-transcript w-full max-w-sm';
        transcript.textContent = '等待语音输入…';
        stage.append(transcript);

        const mic = document.createElement('button');
        mic.type = 'button';
        mic.className = 'g-speak-number-listen';
        mic.textContent = '🎤';
        mic.title = SpeechRecognition ? '开始 / 停止收音' : '当前浏览器不支持语音识别';
        stage.append(mic);

        // 语音识别不可用时的降级表单
        const form = document.createElement('form');
        form.className = 'w-full max-w-sm space-y-2';

        const input = document.createElement('input');
        input.className = 'g-speak-number-field';
        input.type = 'number';
        input.inputMode = 'numeric';
        input.min = '1';
        input.max = '100';
        input.placeholder = '手动输入 1-100';

        const submit = document.createElement('button');
        submit.type = 'submit';
        submit.className = 'tool-btn w-full justify-center';
        submit.textContent = '提交数字';

        form.append(input, submit);
        stage.append(form);

        const overlay = createOverlay(stage);

        let target = 0;
        let rounds = 0;
        let recording = false;
        let recognition = null;

        const setHint = (text, tone = 'text-slate-500') => {
            hint.className = `text-sm ${tone}`;
            hint.textContent = text;
        };

        const restartRecognition = () => {
            if (! recognition || ! recording) {
                return;
            }

            try {
                recognition.start();
            } catch {
                /* 已在收音中，忽略重复 start */
            }
        };

        const finish = (value) => {
            recording = false;
            recognition?.stop();
            mic.classList.remove('is-on');

            overlay.show({
                heading: `猜中了，答案是 ${target} 🎉`,
                message: `你一共说了 ${rounds} 次。`,
                label: '再来一局',
                onAction: () => reset(),
            });
        };

        /** 与原实现一致的判定顺序：非法 → 超出范围 → 命中 / 偏大 / 偏小 */
        const checkNumber = (raw) => {
            const number = Number(String(raw).replace(/[^\d.-]/g, ''));

            rounds += 1;
            bar.set('rounds', rounds);

            if (String(raw).trim() === '' || Number.isNaN(number)) {
                transcript.textContent = `听到的是「${raw}」，这好像不是一个数字`;
                setHint('请说一个数字，例如「五十七」。', 'text-rose-500');

                return;
            }

            if (number < 1 || number > 100) {
                transcript.textContent = `听到的是 ${number}`;
                setHint('数字需要在 1 到 100 之间。', 'text-rose-500');

                return;
            }

            transcript.textContent = `听到的是 ${number}`;

            if (number === target) {
                setHint('猜对了！', 'text-emerald-600');
                finish(number);

                return;
            }

            if (number > target) {
                setHint(`${number} 太大了，再小一点。`, 'text-indigo-600');
            } else {
                setHint(`${number} 太小了，再大一点。`, 'text-indigo-600');
            }
        };

        if (SpeechRecognition) {
            recognition = new SpeechRecognition();
            recognition.lang = 'zh-CN';
            recognition.interimResults = false;
            recognition.continuous = false;

            recognition.addEventListener('result', (event) => {
                const said = event.results?.[0]?.[0]?.transcript ?? '';
                checkNumber(said);
            });
            // 与原实现一样，识别结束会自动重启，实现连续收音
            recognition.addEventListener('end', () => restartRecognition());
            recognition.addEventListener('error', (event) => {
                if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
                    recording = false;
                    mic.classList.remove('is-on');
                    setHint('麦克风被拒绝或不可用，请改用手动输入。', 'text-rose-500');
                }
            });
        } else {
            mic.disabled = true;
            mic.classList.add('opacity-50');
            setHint('这个浏览器不支持语音识别，已切换为手动输入模式。', 'text-amber-600');
            transcript.textContent = '请在下方输入数字';
        }

        mic.addEventListener('click', () => {
            if (! recognition) {
                return;
            }

            recording = ! recording;
            mic.classList.toggle('is-on', recording);

            if (recording) {
                setHint('正在收音，请说出 1-100 的数字…', 'text-indigo-600');
                restartRecognition();
            } else {
                setHint('已停止收音，再点一次可以继续。');
                recognition.stop();
            }
        });

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            checkNumber(input.value);
            input.value = '';
        });

        const reset = () => {
            target = Math.floor(Math.random() * 100) + 1;
            rounds = 0;
            overlay.hide();
            transcript.textContent = SpeechRecognition ? '等待语音输入…' : '请在下方输入数字';
            setHint(SpeechRecognition ? '点下面的麦克风，说出你猜的数字' : '这个浏览器不支持语音识别，请手动输入 1-100。', SpeechRecognition ? 'text-slate-500' : 'text-amber-600');
            bar.set('rounds', 0);
            bar.set('best', '—');
        };

        reset();

        return () => {
            recording = false;
            recognition?.abort?.();
        };
    },
};
