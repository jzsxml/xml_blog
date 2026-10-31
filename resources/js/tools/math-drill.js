import { initToolkit, showFeedback, toast } from './shared.js';

/**
 * 小学口算题生成器：加减乘除随机出题，支持在线作答、批改、显示答案与打印。
 *
 * 加减法按所选范围控制结果，乘除法使用表内口诀，除法保证整除，
 * 避免小学生还没学负数或余数时被题目卡住。
 */

/**
 * 每页题量：A4 三列 × 20 行 = 60 题。
 * 「打印页数」× 该值 = 本次生成总题量，页数与实际打印张数严格一一对应。
 */
const PER_PAGE = 60;

const randomInt = (min, max) => Math.floor(Math.random() * (max - min + 1)) + min;

/**
 * 位数 → 取值范围：一位数 1–9、两位数 10–99、三位数 100–999……
 * 参与运算的数字都落在这个区间里（乘法另按表内口诀处理）。
 */
function rangeOfDigits(digits) {
    const d = Math.min(5, Math.max(1, Math.floor(digits) || 1));

    return { min: d === 1 ? 1 : 10 ** (d - 1), max: 10 ** d - 1 };
}

/**
 * 多个数的同类运算：a op b op c（可到四个数），运算符与所选题型一致。
 *
 * 勾「加法」+「三个数」出的是 1 + 2 + 3，不会随机混进乘除；
 * 减法每一步保证非负，除法由被除数倒推，保证连续整除。
 */
function createMultiTerm(op, digits, terms) {
    const { min, max } = rangeOfDigits(digits);

    if (op === 'add') {
        const nums = Array.from({ length: terms }, () => randomInt(min, max));

        return { op, text: nums.join(' + '), answer: nums.reduce((sum, n) => sum + n, 0) };
    }

    if (op === 'sub') {
        // 首个数要足够大，才能保证后面每个减数都不低于所选位数下限
        const floor = min * (terms - 1);
        const nums = [randomInt(Math.min(max, Math.max(min, floor)), max)];
        let left = nums[0];

        for (let i = 1; i < terms; i += 1) {
            // 每一步都为后面各步预留 min，最后一步扣到 0 为止，保证中间结果始终非负
            const restSteps = terms - i - 1;
            const limit = left - restSteps * min;
            const cut = randomInt(min, Math.max(min, limit));

            nums.push(cut);
            left -= cut;
        }

        return { op, text: nums.join(' − '), answer: left };
    }

    if (op === 'mul') {
        const top = terms === 3 ? 6 : 4;
        const nums = Array.from({ length: terms }, () => randomInt(2, top));

        return { op, text: nums.join(' × '), answer: nums.reduce((product, n) => product * n, 1) };
    }

    // 除法：商落在所选位数内，除数 2–9，倒推被除数保证连续整除
    const divisors = Array.from({ length: terms - 1 }, () => randomInt(2, 9));
    const quotient = randomInt(min, max);
    const dividend = divisors.reduce((product, n) => product * n, quotient);

    return { op, text: `${dividend} ÷ ${divisors.join(' ÷ ')}`, answer: quotient };
}

/**
 * 括号运算：两步混合运算，答案必定是非负整数。
 *
 * c 固定取 2–9，乘法落在表内口诀内；加减部分用所选范围（max）收敛，
 * 保证「(a + b) × c」这类题的结果不会离设定范围太远。
 */
function createBracket(digits) {
    // 括号题固定在小数字区：一位数 1–9，多位数封顶 20，避免 (99 + 99) × 9 这种
    const max = Math.min(20, 10 ** Math.max(1, digits) - 1);
    const kind = randomInt(0, 3);
    const c = randomInt(2, 9);

    if (kind === 0) {
        // (a + b) × c
        const sum = randomInt(2, Math.max(2, Math.floor(max / c)));
        const a = randomInt(1, sum - 1);
        const b = sum - a;

        return { op: 'bracket', answer: sum * c, text: `(${a} + ${b}) × ${c}` };
    }

    if (kind === 1) {
        // (a − b) × c
        const diff = randomInt(1, Math.max(1, Math.floor(max / c)));
        const b = randomInt(1, 9);
        const a = diff + b;

        return { op: 'bracket', answer: diff * c, text: `(${a} − ${b}) × ${c}` };
    }

    const b = randomInt(2, 9);
    const product = b * c;

    if (kind === 2 || max <= product) {
        // a + (b × c)
        const a = randomInt(1, Math.max(1, max - product));

        return { op: 'bracket', answer: a + product, text: `${a} + (${b} × ${c})` };
    }

    // a − (b × c)，保证结果非负
    const a = randomInt(product + 1, Math.max(product + 1, max));

    return { op: 'bracket', answer: a - product, text: `${a} − (${b} × ${c})` };
}

const gcd = (a, b) => (b === 0 ? a : gcd(b, a % b));

/**
 * 分数答案统一化成最简形式（假分数不转带分数）；分母为 1 时显示成整数。
 */
function fractionQuestion(text, num, den) {
    const g = gcd(num, den) || 1;
    const n = num / g;
    const d = den / g;

    return {
        op: 'fraction',
        text,
        answerType: 'fraction',
        answer: n / d,
        answerText: d === 1 ? String(n) : `${n}/${d}`,
        num: n,
        den: d,
    };
}

/**
 * 从 1..den-1 里取一个与 den 互质的分子，避免出现 2/6 这类没化简的加数。
 */
function coprimeNumerator(den) {
    for (let i = 0; i < 20; i += 1) {
        const n = randomInt(1, den - 1);

        if (gcd(n, den) === 1) {
            return n;
        }
    }

    return 1;
}

/**
 * 分数：同分母加减、异分母加法、分数乘整数。答案最简，未约分的等价写法也判对。
 */
function createFraction() {
    const kind = randomInt(0, 2);

    if (kind === 0) {
        const den = randomInt(3, 12);
        const a = coprimeNumerator(den);
        const b = coprimeNumerator(den);

        if (a === b) {
            return fractionQuestion(`${a}/${den} + ${b}/${den}`, a + b, den);
        }

        const big = Math.max(a, b);
        const small = Math.min(a, b);

        return Math.random() < 0.5
            ? fractionQuestion(`${a}/${den} + ${b}/${den}`, a + b, den)
            : fractionQuestion(`${big}/${den} − ${small}/${den}`, big - small, den);
    }

    if (kind === 1) {
        // 异分母加法：分母只取 2/3/4/6/8，公分母不会太大
        const dens = [2, 3, 4, 6, 8];
        const d1 = dens[randomInt(0, dens.length - 1)];
        const d2 = dens[randomInt(0, dens.length - 1)];
        const n1 = coprimeNumerator(d1);
        const n2 = coprimeNumerator(d2);

        return fractionQuestion(`${n1}/${d1} + ${n2}/${d2}`, n1 * d2 + n2 * d1, d1 * d2);
    }

    const den = randomInt(2, 9);
    const num = coprimeNumerator(den);
    const k = randomInt(2, 9);

    return fractionQuestion(`${num}/${den} × ${k}`, num * k, den);
}

/**
 * 平方 / 立方：底数固定 2–20 / 2–12（与数值范围无关，平方表本身就不该被范围截断），
 * 并在纯 a² / a³ 之外混入 a² ± b，避免只勾这一项时来回重复那十几个算式。
 */
function createPower(power) {
    const op = power === 2 ? 'square' : 'cube';
    const symbol = power === 2 ? '²' : '³';
    const a = randomInt(2, power === 2 ? 20 : 12);
    const value = power === 2 ? a * a : a * a * a;
    const kind = randomInt(0, 2);

    if (kind === 0) {
        return { op, text: `${a}${symbol}`, answer: value };
    }

    const b = randomInt(1, Math.min(power === 2 ? 20 : 12, value - 1));

    return kind === 1
        ? { op, text: `${a}${symbol} + ${b}`, answer: value + b }
        : { op, text: `${a}${symbol} − ${b}`, answer: value - b };
}

/**
 * 一位小数加减：内部按「十分位整数」运算，避免 0.1 + 0.2 = 0.30000000000000004 这类浮点误差。
 */
function createDecimal() {
    // 0.5–100.0 之间的一位小数，和「几位数」设置无关
    const tenths = 1000;
    const xa = randomInt(5, tenths);
    const xb = randomInt(5, tenths);
    const minus = Math.random() < 0.5;
    const big = Math.max(xa, xb);
    const small = Math.min(xa, xb);
    const result = minus ? big - small : xa + xb;

    return {
        op: 'decimal',
        text: minus
            ? `${(big / 10).toFixed(1)} − ${(small / 10).toFixed(1)}`
            : `${(xa / 10).toFixed(1)} + ${(xb / 10).toFixed(1)}`,
        answerType: 'decimal',
        answer: result / 10,
        answerText: (result / 10).toFixed(1),
    };
}

/**
 * 百分比：底数取 20 的倍数，百分比取 10/20/25/50/75，答案必为整数。
 */
function createPercent() {
    // 底数都是 20 的倍数、百分比都是 5 的倍数，所以答案必定是整数
    const percents = [5, 10, 20, 25, 30, 40, 50, 60, 70, 75, 80, 90];
    const bases = [20, 40, 60, 80, 100, 120, 200, 300, 400, 500, 600, 800];
    const percent = percents[randomInt(0, percents.length - 1)];
    const base = bases[randomInt(0, bases.length - 1)];

    return {
        op: 'percent',
        text: `${base} 的 ${percent}%`,
        answer: (base * percent) / 100,
    };
}

/**
 * 判分：整数直接比数值；小数按容差比较；分数支持「3/4」和未约分的「6/8」。
 */
function isCorrect(raw, question) {
    const value = raw.trim();

    if (value === '') {
        return false;
    }

    if (question.answerType === 'fraction') {
        const match = value.replace(/\s/g, '').match(/^(\d+)\/(\d+)$/);
        const parsed = match
            ? { num: Number(match[1]), den: Number(match[2]) }
            : (/^\d+$/.test(value.replace(/\s/g, '')) ? { num: Number(value), den: 1 } : null);

        if (parsed === null) {
            // 也接受等价的小数写法，例如 1/2 写成 0.5
            return Math.abs(Number(value) - question.answer) < 1e-9;
        }

        return parsed.den !== 0 && parsed.num * question.den === question.num * parsed.den;
    }

    if (question.answerType === 'decimal') {
        return Math.abs(Number(value) - question.answer) < 1e-9;
    }

    return Number(value) === question.answer;
}

function createQuestion(op, digits, terms = 2) {
    const { min, max } = rangeOfDigits(digits);

    // 只对加减乘除生效：选了三个/四个数就出 a op b op c (op d)，括号/分数/平方等自带结构、不受影响
    if (terms >= 3 && ['add', 'sub', 'mul', 'div'].includes(op)) {
        return createMultiTerm(op, digits, terms);
    }

    if (op === 'bracket') {
        return createBracket(digits);
    }

    if (op === 'fraction') {
        return createFraction();
    }

    if (op === 'square') {
        return createPower(2);
    }

    if (op === 'cube') {
        return createPower(3);
    }

    if (op === 'decimal') {
        return createDecimal();
    }

    if (op === 'percent') {
        return createPercent();
    }

    if (op === 'add') {
        const a = randomInt(min, max);
        const b = randomInt(min, max);

        return { op, a, b, answer: a + b, text: `${a} + ${b}` };
    }

    if (op === 'sub') {
        const a = randomInt(Math.min(max, min + 1), max);
        const b = randomInt(min, a - 1);

        return { op, a, b, answer: a - b, text: `${a} − ${b}` };
    }

    if (op === 'mul') {
        // 乘法固定「多位数 × 一位数」：两位数 × 两位数口算不现实
        const a = randomInt(Math.max(2, min), Math.max(2, max));
        const b = randomInt(2, 9);

        return { op, a, b, answer: a * b, text: `${a} × ${b}` };
    }

    // 除法：商落在所选位数内，除数取 2–9，被除数由乘积倒推，保证整除
    const divisor = randomInt(2, 9);
    const quotient = randomInt(min, max);

    return { op, a: divisor * quotient, b: divisor, answer: quotient, text: `${divisor * quotient} ÷ ${divisor}` };
}

function buildQuestions({ ops, digits, count, terms = 2 }) {
    const questions = [];
    const seen = new Set();
    let guard = 0;

    while (questions.length < count && guard < count * 50) {
        guard += 1;

        const op = ops[randomInt(0, ops.length - 1)];
        const question = createQuestion(op, digits, terms);
        const key = question.text;

        if (seen.has(key)) {
            continue;
        }

        seen.add(key);
        questions.push(question);
    }

    // 题型组合本身有限（比如只勾表内除法最多 64 种），去重凑不满时允许重复补足题量
    while (questions.length < count) {
        questions.push(createQuestion(ops[randomInt(0, ops.length - 1)], digits, terms));
    }

    return questions;
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();

    const digitsSelect = root.querySelector('#md-digits');
    const pagesSelect = root.querySelector('#md-pages');
    const termsSelect = root.querySelector('#md-terms');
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

    // 页面模板和脚本版本可能不同步（比如 CDN/浏览器缓存了旧 HTML），缺控件时直接退出，
    // 不要在半初始化的状态下继续跑生成逻辑，否则会抛 null.value 之类的异常。
    if (! opsBox || ! list || ! status || ! score || ! timerEl
        || ! generateButton || ! checkButton || ! revealButton || ! printButton || ! resetButton) {
        return;
    }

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
            // 分数要输入「/」，小数要输入「.」，手机上不能让键盘只剩数字
            input.inputMode = question.answerType === 'fraction'
                ? 'text'
                : (question.answerType === 'decimal' ? 'decimal' : 'numeric');
            input.autocomplete = 'off';
            input.className = 'md-input';
            input.dataset.index = String(index);
            input.setAttribute('aria-label', `第 ${index + 1} 题答案`);

            // 宽度跟着答案长度走：6 位数（如 99999 + 99999）也显示得下，短答案维持原来的 4.2rem
            const answerText = String(question.answerText ?? question.answer);
            input.style.width = `max(4.2rem, calc(${(answerText.length + 1.2).toFixed(1)}ch + 0.9rem))`;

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
        const digits = Number(digitsSelect?.value) || 2;
        const pages = Math.max(1, Number(pagesSelect?.value) || 1);
        const count = pages * PER_PAGE;
        const ops = readOps();
        const terms = Math.min(4, Math.max(2, Number(termsSelect?.value) || 2));

        questions = buildQuestions({ ops, digits, count, terms });
        score.textContent = '未批改';
        score.className = 'text-xs text-slate-400';
        paint();
        startTimer();
        showFeedback(status, `已生成 ${questions.length} 道题（${pages} 页），可以开始作答。`, 'ok');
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

            if (isCorrect(value, question)) {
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
            const question = questions[Number(input.dataset.index)];
            input.value = question.answerText ?? String(question.answer);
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

        const rangeText = digitsSelect?.selectedOptions?.[0]?.textContent ?? `${digitsSelect?.value ?? 2} 位数`;
        const pages = Math.max(1, Math.ceil(questions.length / PER_PAGE));
        const info = `共 ${questions.length} 题 · ${rangeText} · 建议用时 ${Math.max(1, Math.round(questions.length / 2))} 分钟`;

        // 估算一行文字占几个字号宽（em）：数字 0.56、运算符 0.72、空格 0.3。
        // 四位数 + 四个数会写出 9999 − 8888 − 7777 − 6666 =，三列宽度装不下，靠它换列降字号。
        const emWidth = (text) => [...text].reduce((width, ch) => {
            if (ch === ' ') return width + 0.3;
            if ('+−×÷='.includes(ch)) return width + 0.72;
            if ('/²³.'.includes(ch)) return width + 0.4;

            return width + 0.56;
        }, 0);

        const PAGE_INNER_MM = 210 - 32; // A4 宽 210mm 减去左右各 16mm 页边距
        const COL_GAP_MM = 5;
        const SHEET_MM = 225;
        const BASE_FONT_MM = 4.6;
        const MIN_FONT_MM = 3.9; // 窄于这个字号（约 11pt）就换两列，宁可少一列也要看清楚
        // 等号右侧手写答案的留白：四位数答案手写约 16mm，再多留 10mm 缓冲，
        // 保证「6288 − 4091 − 1004 − 1051 =」这类长题后面也写得开。
        const ANSWER_GAP_MM = 26;

        const longest = Math.max(...questions.map((question) => emWidth(`${question.text} =`)), 1);

        // 先试三列（每页 60 题 = 3 列 × 20 行），放不下就退到两列（2 列 × 30 行），
        // 字号同时受行高和列宽约束，保证长题目不会被裁掉、也不会压到相邻列。
        let cols = 3;
        let rowMm = 0;
        let fontMm = 0;

        for (const candidate of [3, 2]) {
            const rows = Math.ceil(PER_PAGE / candidate);
            const colWidth = (PAGE_INNER_MM - (candidate - 1) * COL_GAP_MM) / candidate;
            const fit = ((colWidth - ANSWER_GAP_MM) * 0.98) / longest;

            cols = candidate;
            rowMm = SHEET_MM / rows;
            fontMm = Math.min(BASE_FONT_MM, rowMm * 0.62, fit);

            if (fontMm >= MIN_FONT_MM) {
                break;
            }
        }

        // 每页固定 PER_PAGE 题，页数与打印张数一一对应；列数/行高按最长题目算好后写死，
        // 多页之间排版完全一致，不出现「多挤一行」的溢页。
        let sheet = '';

        for (let page = 0; page < pages; page += 1) {
            const items = questions
                .slice(page * PER_PAGE, (page + 1) * PER_PAGE)
                .map((question) => `<div class="item">${question.text} =</div>`)
                .join('');

            sheet += `
<section class="page">
    <h2><span>小学口算题</span><span>${info} · 第 ${page + 1} / ${pages} 页</span></h2>
    <div class="sheet">${items}</div>
</section>`;
        }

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
    .page { break-after: page; page-break-after: always; }
    .page:last-child { break-after: auto; page-break-after: auto; }
    h2 { display: flex; justify-content: space-between; align-items: baseline; gap: 8mm; margin: 0 0 3mm; font-size: 4mm; font-weight: 600; }
    h2 span:last-child { font-size: 3.2mm; font-weight: 400; color: #64748b; white-space: nowrap; }
    .sheet { display: grid; grid-template-columns: repeat(${cols}, minmax(0, 1fr)); column-gap: ${COL_GAP_MM}mm; row-gap: 0; }
    .item { height: ${rowMm.toFixed(2)}mm; line-height: ${rowMm.toFixed(2)}mm; font-size: ${fontMm.toFixed(2)}mm; white-space: nowrap; break-inside: avoid; page-break-inside: avoid; }
</style>
</head>
<body>
${sheet}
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
