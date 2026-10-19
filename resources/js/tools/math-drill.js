import { initToolkit, showFeedback, toast } from './shared.js';

/**
 * 小学口算题生成器：加减乘除随机出题，支持在线作答、批改、显示答案与打印。
 *
 * 加减法按所选范围控制结果，乘除法使用表内口诀，除法保证整除，
 * 避免小学生还没学负数或余数时被题目卡住。
 */

const OP_LABELS = {
    add: '+',
    sub: '−',
    mul: '×',
    div: '÷',
};

const randomInt = (min, max) => Math.floor(Math.random() * (max - min + 1)) + min;

function createQuestion(op, max) {
    if (op === 'add') {
        const a = randomInt(1, max - 1);
        const b = randomInt(1, max - a);

        return { op, a, b, answer: a + b, text: `${a} + ${b}` };
    }

    if (op === 'sub') {
        const a = randomInt(2, max);
        const b = randomInt(1, a - 1);

        return { op, a, b, answer: a - b, text: `${a} − ${b}` };
    }

    if (op === 'mul') {
        const a = randomInt(2, 9);
        const b = randomInt(2, 9);

        return { op, a, b, answer: a * b, text: `${a} × ${b}` };
    }

    const divisor = randomInt(2, 9);
    const quotient = randomInt(2, 9);

    return { op, a: divisor * quotient, b: divisor, answer: quotient, text: `${divisor * quotient} ÷ ${divisor}` };
}

function buildQuestions({ ops, max, count }) {
    const questions = [];
    const seen = new Set();
    let guard = 0;

    while (questions.length < count && guard < count * 50) {
        guard += 1;

        const op = ops[randomInt(0, ops.length - 1)];
        const question = createQuestion(op, max);
        const key = question.text;

        if (seen.has(key)) {
            continue;
        }

        seen.add(key);
        questions.push(question);
    }

    return questions;
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();

    const maxSelect = root.querySelector('#md-max');
    const countSelect = root.querySelector('#md-count');
    const opsBox = root.querySelector('#md-ops');
    const generateButton = root.querySelector('#md-generate');
    const checkButton = root.querySelector('#md-check');
    const revealButton = root.querySelector('#md-reveal');
    const printButton = root.querySelector('#md-print');
    const resetButton = root.querySelector('#md-reset');
    const list = root.querySelector('#md-list');
    const status = root.querySelector('#md-status');
    const score = root.querySelector('#md-score');
    const timerEl = root.querySelector('#md-timer');

    let questions = [];
    let startedAt = 0;
    let timer = 0;
    let elapsed = '00:00';

    const stopTimer = () => {
        if (timer) {
            window.clearInterval(timer);
            timer = 0;
        }
    };

    const startTimer = () => {
        stopTimer();
        startedAt = Date.now();
        elapsed = '00:00';
        timerEl.textContent = elapsed;

        timer = window.setInterval(() => {
            const seconds = Math.floor((Date.now() - startedAt) / 1000);
            elapsed = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
            timerEl.textContent = elapsed;
        }, 1000);
    };

    const readOps = () => {
        const ops = Array.from(opsBox.querySelectorAll('input[type="checkbox"]:checked')).map((input) => input.value);

        return ops.length > 0 ? ops : ['add'];
    };

    const paint = () => {
        list.replaceChildren();

        if (questions.length === 0) {
            return;
        }

        questions.forEach((question, index) => {
            const card = document.createElement('div');
            card.className = 'md-question';

            const label = document.createElement('span');
            label.className = 'md-index';
            label.textContent = String(index + 1).padStart(2, '0');

            const text = document.createElement('span');
            text.className = 'md-text';
            text.textContent = `${question.text} =`;

            const input = document.createElement('input');
            input.type = 'text';
            input.inputMode = 'numeric';
            input.autocomplete = 'off';
            input.className = 'md-input';
            input.dataset.index = String(index);
            input.setAttribute('aria-label', `第 ${index + 1} 题答案`);

            input.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    const next = list.querySelector(`.md-input[data-index="${index + 1}"]`);
                    next?.focus();
                }
            });

            card.append(label, text, input);
            list.append(card);
        });
    };

    const generate = () => {
        const max = Number(maxSelect.value);
        const count = Number(countSelect.value);
        const ops = readOps();

        questions = buildQuestions({ ops, max, count });
        score.textContent = '未批改';
        score.className = 'text-xs text-slate-400';
        paint();
        startTimer();
        showFeedback(status, `已生成 ${questions.length} 道题，可以开始作答。`, 'ok');
    };

    const check = () => {
        if (questions.length === 0) {
            return;
        }

        let correct = 0;
        let answered = 0;

        list.querySelectorAll('.md-input').forEach((input) => {
            const index = Number(input.dataset.index);
            const question = questions[index];
            const value = input.value.trim();
            const card = input.closest('.md-question');

            card.classList.remove('is-right', 'is-wrong');

            if (value === '') {
                return;
            }

            answered += 1;

            if (Number(value) === question.answer) {
                correct += 1;
                card.classList.add('is-right');
            } else {
                card.classList.add('is-wrong');
            }
        });

        score.textContent = `${correct} / ${questions.length} 正确（已答 ${answered}）`;
        score.className = correct === questions.length ? 'text-xs font-medium text-emerald-600' : 'text-xs text-slate-500';

        if (answered === 0) {
            showFeedback(status, '还没有填写答案。', 'error');
        } else if (correct === questions.length) {
            stopTimer();
            showFeedback(status, `全部正确，用时 ${elapsed}。`, 'ok');
        } else {
            showFeedback(status, `批改完成：答对 ${correct} 题，答错 ${answered - correct} 题。`, 'error');
        }
    };

    const reveal = () => {
        if (questions.length === 0) {
            return;
        }

        list.querySelectorAll('.md-input').forEach((input) => {
            input.value = String(questions[Number(input.dataset.index)].answer);
        });

        stopTimer();
        score.textContent = '已显示答案';
        score.className = 'text-xs text-slate-400';
        showFeedback(status, '答案已填入，点「重做」可以清空后重新练习。', 'ok');
    };

    const reset = () => {
        list.querySelectorAll('.md-input').forEach((input) => {
            input.value = '';
            input.closest('.md-question')?.classList.remove('is-right', 'is-wrong');
        });

        score.textContent = '未批改';
        score.className = 'text-xs text-slate-400';
        startTimer();
        showFeedback(status, '已清空答案，重新计时。', 'ok');
    };

    const print = () => {
        if (questions.length === 0) {
            return;
        }

        const win = window.open('', '_blank');

        if (! win) {
            toast('打印窗口被浏览器拦截，请允许弹窗后再试', 'error');

            return;
        }

        const rows = questions.map((question, index) => `
            <div class="item">
                <span class="no">${index + 1}.</span>
                <span class="q">${question.text} =</span>
                <span class="line"></span>
            </div>`).join('');

        win.document.open();
        win.document.write(`<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<title>小学口算题</title>
<style>
    @page { size: A4 portrait; margin: 16mm; }
    * { box-sizing: border-box; }
    body { margin: 0; color: #0f172a; font-family: "PingFang SC", "Microsoft YaHei", system-ui, sans-serif; }
    h1 { margin: 0 0 4px; font-size: 20px; }
    p { margin: 0 0 16px; color: #64748b; font-size: 12px; }
    .sheet { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px 28px; }
    .item { display: flex; align-items: flex-end; gap: 6px; font-size: 18px; }
    .no { width: 2.2em; color: #94a3b8; font-size: 13px; }
    .q { white-space: nowrap; }
    .line { flex: 1; border-bottom: 1px solid #94a3b8; height: 1.2em; }
</style>
</head>
<body>
    <h1>小学口算题</h1>
    <p>共 ${questions.length} 题 · 范围 ${maxSelect.value} · 建议用时 ${Math.max(1, Math.round(questions.length / 2))} 分钟</p>
    <div class="sheet">${rows}</div>
</body>
</html>`);
        win.document.close();
        win.focus();
        window.setTimeout(() => win.print(), 300);
    };

    generateButton.addEventListener('click', generate);
    checkButton.addEventListener('click', check);
    revealButton.addEventListener('click', reveal);
    resetButton.addEventListener('click', reset);
    printButton.addEventListener('click', print);

    opsBox.querySelectorAll('input[type="checkbox"]').forEach((input) => {
        input.addEventListener('change', () => {
            if (opsBox.querySelectorAll('input[type="checkbox"]:checked').length === 0) {
                input.checked = true;
            }
        });
    });

    generate();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
