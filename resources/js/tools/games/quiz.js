/**
 * 知识问答 —— 移植自 he-is-talha/html-css-javascript-games（MIT）。
 *
 * 保留原实现的流程：题目选项随机打乱、单选提交、统计得分与错题、可「查看答案」与「重做」；
 * 相对原实现：题库由 19 道英文常识题替换成 18 道中文常识题（内容自撰，含解析），
 * 结果页改为本站样式的错题清单，补上进度条与最佳成绩记录。
 */

import { createBar, createOverlay, createStage, readBest, saveBest, useGameStyles } from './shell.js';

const QUESTIONS = [
    { question: '太阳系中体积最大的行星是哪一颗？', options: ['木星', '土星', '地球', '火星'], answer: '木星', tip: '木星直径约为地球的 11 倍。' },
    { question: '水的化学式是什么？', options: ['H₂O', 'CO₂', 'O₂', 'NaCl'], answer: 'H₂O', tip: '两个氢原子加一个氧原子。' },
    { question: '世界上最长的河流通常认为是哪一条？', options: ['尼罗河', '亚马逊河', '长江', '密西西比河'], answer: '尼罗河', tip: '尼罗河全长约 6650 公里。' },
    { question: '人体最大的器官是？', options: ['皮肤', '肝脏', '肺', '肾脏'], answer: '皮肤', tip: '成年人皮肤面积约 1.5-2 平方米。' },
    { question: '黄金的化学符号是？', options: ['Au', 'Ag', 'Cu', 'Fe'], answer: 'Au', tip: '来自拉丁语 aurum。' },
    { question: '《蒙娜丽莎》的作者是谁？', options: ['达·芬奇', '梵高', '毕加索', '米开朗基罗'], answer: '达·芬奇', tip: '现藏于法国卢浮宫。' },
    { question: '被称为「红色星球」的是哪颗行星？', options: ['火星', '金星', '水星', '木星'], answer: '火星', tip: '表面富含氧化铁，所以发红。' },
    { question: '光在真空中的传播速度约为多少？', options: ['30 万公里/秒', '3 万公里/秒', '300 万公里/秒', '3000 公里/秒'], answer: '30 万公里/秒', tip: '精确值为 299792458 米/秒。' },
    { question: '世界上面积最小的国家是？', options: ['梵蒂冈', '摩纳哥', '圣马力诺', '列支敦士登'], answer: '梵蒂冈', tip: '面积约 0.44 平方公里。' },
    { question: '哪个元素在元素周期表中原子序数为 1？', options: ['氢', '氦', '氧', '碳'], answer: '氢', tip: '氢是最轻的元素。' },
    { question: '《罗密欧与朱丽叶》的作者是？', options: ['莎士比亚', '狄更斯', '马克·吐温', '托尔斯泰'], answer: '莎士比亚', tip: '英国剧作家，写于 16 世纪末。' },
    { question: '地球大气中含量最多的气体是？', options: ['氮气', '氧气', '二氧化碳', '氩气'], answer: '氮气', tip: '约占体积的 78%。' },
    { question: '青霉素的发现者是？', options: ['弗莱明', '居里夫人', '巴斯德', '牛顿'], answer: '弗莱明', tip: '1928 年由亚历山大·弗莱明发现。' },
    { question: '撒哈拉沙漠位于哪个大洲？', options: ['非洲', '亚洲', '大洋洲', '南美洲'], answer: '非洲', tip: '是世界最大的热沙漠。' },
    { question: '牛油果（鳄梨）的英文是？', options: ['Avocado', 'Tomato', 'Onion', 'Pepper'], answer: 'Avocado', tip: '西班牙语为 aguacate。' },
    { question: '被称为「日出之国」的是哪个国家？', options: ['日本', '泰国', '韩国', '新加坡'], answer: '日本', tip: '源自其国名「日本」的含义。' },
    { question: '一年中白昼最短的节气是？', options: ['冬至', '夏至', '春分', '秋分'], answer: '冬至', tip: '北半球冬至白昼最短、夜最长。' },
    { question: '计算机中 1 字节（Byte）等于多少位（bit）？', options: ['8', '4', '16', '32'], answer: '8', tip: '1 Byte = 8 bit 是最常见的定义。' },
];

const shuffle = (list) => {
    const array = [...list];

    for (let index = array.length - 1; index > 0; index--) {
        const swap = Math.floor(Math.random() * (index + 1));
        [array[index], array[swap]] = [array[swap], array[index]];
    }

    return array;
};

const STYLES = `
.g-quiz-option {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    border: 1px solid var(--color-slate-200);
    border-radius: 0.75rem;
    background: var(--color-white);
    padding: 0.7rem 0.9rem;
    font-size: 0.9rem;
    color: var(--color-slate-600);
    cursor: pointer;
    transition: border-color 0.15s ease, background-color 0.15s ease;
}
.g-quiz-option:hover {
    border-color: #a5b4fc;
    background: var(--color-indigo-50);
}
.g-quiz-option input {
    accent-color: #6366f1;
}
.g-quiz-wrong-item {
    border-left: 3px solid var(--color-rose-400);
    border-radius: 0 0.75rem 0.75rem 0;
    background: var(--color-slate-50);
    padding: 0.6rem 0.8rem;
    font-size: 0.82rem;
    line-height: 1.6;
    color: var(--color-slate-500);
}
`;

export default {
    id: 'quiz',
    name: '知识问答',
    desc: '18 道中文常识题，逐题作答并查看错题解析。',
    tags: ['常识', '鼠标 / 触控'],
    how: [
        '每题四个选项（顺序会随机打乱），选好后点「提交答案」进入下一题',
        '全部答完显示得分，可以「查看答案」看错题清单与解析，或点「重做」再来一轮',
        '每题的解析会在错题清单里一并给出，方便记住知识点',
    ],

    mount(root) {
        useGameStyles('quiz', STYLES);

        const stage = createStage(root);

        const bar = createBar([
            ['progress', '进度', `0 / ${QUESTIONS.length}`],
            ['score', '答对', 0],
            ['best', '最佳正确数', readBest('quiz')],
        ]);
        const submit = bar.button('提交答案', () => check(), { primary: true });
        const retry = bar.button('重做', () => reset());
        const showAnswer = bar.button('查看答案', () => reveal());
        stage.append(bar.element);

        const progress = document.createElement('div');
        progress.className = 'h-1.5 w-full max-w-xl overflow-hidden rounded-full bg-slate-200';

        const progressFill = document.createElement('div');
        progressFill.className = 'h-full w-0 rounded-full bg-indigo-500 transition-all duration-300';
        progress.append(progressFill);
        stage.append(progress);

        const panel = document.createElement('div');
        panel.className = 'w-full max-w-xl space-y-3';
        stage.append(panel);

        const overlay = createOverlay(stage);

        let order = [];
        let current = 0;
        let score = 0;
        let wrong = [];
        let finished = false;

        const paintProgress = () => {
            bar.set('progress', `${Math.min(current, QUESTIONS.length)} / ${QUESTIONS.length}`);
            bar.set('score', score);
            progressFill.style.width = `${Math.round((current / QUESTIONS.length) * 100)}%`;
        };

        const paintQuestion = () => {
            const data = order[current];
            panel.replaceChildren();

            const title = document.createElement('p');
            title.className = 'text-base font-semibold text-slate-800';
            title.textContent = `${current + 1}. ${data.question}`;

            panel.append(title);

            shuffle(data.options).forEach((option) => {
                const label = document.createElement('label');
                label.className = 'g-quiz-option';

                const radio = document.createElement('input');
                radio.type = 'radio';
                radio.name = 'quiz';
                radio.value = option;

                const text = document.createElement('span');
                text.textContent = option;

                label.append(radio, text);
                panel.append(label);
            });

            paintProgress();
            submit.disabled = false;
            submit.classList.remove('opacity-50');
        };

        const check = () => {
            if (finished) {
                return;
            }

            const chosen = panel.querySelector('input[name="quiz"]:checked');

            if (! chosen) {
                overlay.show({
                    heading: '还没选答案',
                    message: '先选一个选项，再点「提交答案」。',
                    label: '知道了',
                    onAction: () => {},
                });

                return;
            }

            const data = order[current];

            if (chosen.value === data.answer) {
                score += 1;
            } else {
                wrong.push({ ...data, picked: chosen.value });
            }

            current += 1;

            if (current < order.length) {
                paintQuestion();

                return;
            }

            finished = true;
            bar.set('best', saveBest('quiz', score));
            paintProgress();
            submit.disabled = true;
            submit.classList.add('opacity-50');
            panel.replaceChildren();

            const summary = document.createElement('p');
            summary.className = 'text-sm text-slate-600';
            summary.textContent = `答完啦：${order.length} 题答对 ${score} 题，正确率 ${Math.round((score / order.length) * 100)}%。点「查看答案」看错题解析，或「重做」再来一轮。`;
            panel.append(summary);

            overlay.show({
                heading: score === order.length ? '全部答对 🎉' : '本轮结束',
                message: `答对 ${score} / ${order.length} 题。`,
                label: '查看错题',
                onAction: () => reveal(),
            });
        };

        const reveal = () => {
            if (! finished) {
                overlay.show({
                    heading: '先答完再对答案吧',
                    message: `当前进度 ${Math.min(current, order.length)} / ${order.length}。`,
                    label: '继续答题',
                    onAction: () => {},
                });

                return;
            }

            panel.replaceChildren();

            const summary = document.createElement('p');
            summary.className = 'text-sm font-medium text-slate-700';
            summary.textContent = `得分：${score} / ${order.length}`;
            panel.append(summary);

            if (wrong.length === 0) {
                const perfect = document.createElement('p');
                perfect.className = 'text-sm text-emerald-600';
                perfect.textContent = '全部答对，没有错题。';
                panel.append(perfect);

                return;
            }

            wrong.forEach((item) => {
                const box = document.createElement('div');
                box.className = 'g-quiz-wrong-item';

                const question = document.createElement('p');
                question.className = 'font-medium text-slate-600';
                question.textContent = item.question;

                const detail = document.createElement('p');
                detail.textContent = `你选了「${item.picked}」，正确答案是「${item.answer}」。${item.tip}`;

                box.append(question, detail);
                panel.append(box);
            });
        };

        const reset = () => {
            order = shuffle(QUESTIONS);
            current = 0;
            score = 0;
            wrong = [];
            finished = false;
            overlay.hide();
            paintQuestion();
        };

        reset();

        return () => {};
    },
};
