import { debounce, initSamples, initToolkit, postJson, showFeedback } from './shared.js';

const samples = {
    默认: '服务器内存不足，程序员正在优化软件，网络连接非常流畅。',
    词汇: '计算机、互联网、打印机、出租车、软件、硬盘、激光、视频。',
    台湾: '这个软件的信息处理能力很强，里面包含很多视频和网络数据。',
    繁体: '這個軟體資訊處理能力很強，裡面包含很多影片和網路資料。',
};

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initSamples(samples);

    const find = (id) => root.querySelector(`#${id}`);

    const input = find('chinese-input');
    const output = find('chinese-output');
    const status = find('chinese-status');
    const stats = find('chinese-stats');
    const strategy = find('chinese-strategy');

    const endpoint = root.dataset.endpoint;
    let sequence = 0;
    let lastReverse = null;

    const run = async () => {
        const text = input.value.trim();

        if (!text) {
            output.textContent = '';
            stats.textContent = '';
            status.classList.add('hidden');

            return;
        }

        const current = ++sequence;
        showFeedback(status, '正在请求服务端转换…', 'ok');

        try {
            const data = await postJson(endpoint, { text, strategy: strategy.value });

            if (current !== sequence) {
                return;
            }

            lastReverse = data.reverse;
            output.textContent = data.output;
            stats.textContent = `${data.length} 字`;
            showFeedback(status, `服务端 OpenCC 转换完成 · 策略 ${data.strategy}`, 'ok');
        } catch (error) {
            if (current !== sequence) {
                return;
            }

            output.textContent = '';
            stats.textContent = '';
            showFeedback(status, error.message);
        }
    };

    const schedule = debounce(run, 400);

    input.addEventListener('input', schedule);
    strategy.addEventListener('change', run);
    find('chinese-run').addEventListener('click', run);

    // 反向转换：结果作为输入，并切换到对应的反向策略
    find('chinese-reverse').addEventListener('click', () => {
        const value = output.textContent.trim();

        if (!value) {
            showFeedback(status, '还没有转换结果。');

            return;
        }

        input.value = value;

        if (lastReverse) {
            strategy.value = lastReverse;
        }

        run();
    });

    // 对比模式：简体与繁体同时展示
    find('chinese-compare').addEventListener('click', async () => {
        const text = input.value.trim();

        if (!text) {
            showFeedback(status, '请先输入内容。');

            return;
        }

        showFeedback(status, '正在请求服务端对比转换…', 'ok');

        try {
            const [simplified, traditional] = await Promise.all([
                postJson(endpoint, { text, strategy: 'T2S' }),
                postJson(endpoint, { text, strategy: 'S2T' }),
            ]);

            output.textContent = [
                '【简体】',
                simplified.output,
                '',
                '【繁体】',
                traditional.output,
            ].join('\n');

            stats.textContent = '双向对比';
            showFeedback(status, '已同时生成简体与繁体结果。', 'ok');
        } catch (error) {
            showFeedback(status, error.message);
        }
    });

    run();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
