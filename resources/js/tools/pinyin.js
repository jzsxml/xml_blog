import { debounce, initSamples, initToolkit, postJson, showFeedback } from './shared.js';

const samples = {
    重庆银行: '重庆银行重视协商，单田芳先生在长城饭店参加会议。',
    你好世界: '你好世界，欢迎使用在线工具。',
    成语: '中华人民共和国万岁，实事求是，为人民服务。',
    姓名: '诸葛亮 曹操 单田芳 乐正绫',
};

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initSamples(samples);

    const find = (id) => root.querySelector(`#${id}`);

    const input = find('pinyin-input');
    const output = find('pinyin-output');
    const status = find('pinyin-status');
    const stats = find('pinyin-stats');
    const mode = find('pinyin-mode');
    const tone = find('pinyin-tone');
    const separator = find('pinyin-separator');
    const uppercase = find('pinyin-uppercase');
    const capitalize = find('pinyin-capitalize');

    const endpoint = root.dataset.endpoint;
    let sequence = 0;

    // 首字母 / slug 模式下自动切换到合适的分隔符
    mode.addEventListener('change', () => {
        if (mode.value === 'abbr') {
            separator.value = 'none';
        } else if (mode.value === 'permalink' && separator.value === 'none') {
            separator.value = '-';
        }
    });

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
            const data = await postJson(endpoint, {
                text,
                mode: mode.value,
                tone: mode.value === 'abbr' ? 'none' : tone.value,
                separator: separator.value,
                uppercase: uppercase.checked,
                capitalize: capitalize.checked,
            });

            if (current !== sequence) {
                return;
            }

            output.textContent = data.output;
            stats.textContent = `${data.length} 字 → ${data.items.length} 个音节`;
            showFeedback(status, `服务端转换完成 · 模式 ${data.mode} · 声调 ${data.tone}`, 'ok');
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
    [mode, tone, separator, uppercase, capitalize].forEach((element) => {
        element.addEventListener('change', run);
    });

    find('pinyin-run').addEventListener('click', run);

    find('pinyin-short').addEventListener('click', () => {
        const value = output.textContent.trim();

        if (!value) {
            showFeedback(status, '还没有转换结果。');

            return;
        }

        input.value = value;
        mode.value = 'sentence';
        tone.value = 'none';
        separator.value = ' ';
        run();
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
