import { debounce, initSamples, initToolkit, postJson, showFeedback } from './shared.js';

const samples = {
    金额1: '1234.56',
    金额2: '10000',
    金额3: '1234567.89',
    金额4: '0.5',
    金额5: '100000000',
    大写1: '壹万贰仟叁佰肆拾伍元陆角柒分',
    大写2: '人民币壹亿元整',
};

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initSamples(samples);

    const find = (id) => root.querySelector(`#${id}`);

    const input = find('rmb-input');
    const output = find('rmb-output');
    const status = find('rmb-status');
    const stats = find('rmb-stats');
    const direction = find('rmb-direction');

    const endpoint = root.dataset.endpoint;
    let sequence = 0;

    root.querySelectorAll('[data-set-direction]').forEach((button) => {
        button.addEventListener('click', () => {
            direction.value = button.dataset.setDirection;
            run();
        });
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
            const data = await postJson(endpoint, { text, direction: direction.value });

            if (current !== sequence) {
                return;
            }

            output.textContent = data.output;

            stats.textContent =
                data.direction === 'to-upper'
                    ? `规范化金额 ${data.normalized ?? ''}`
                    : '已还原为阿拉伯数字';

            showFeedback(
                status,
                data.direction === 'to-upper' ? '服务端大写金额转换完成。' : '服务端解析完成。',
                'ok',
            );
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
    direction.addEventListener('change', run);
    find('rmb-run').addEventListener('click', run);

    // 结果作为输入，并切换方向，方便反复核对
    find('rmb-swap').addEventListener('click', () => {
        const value = output.textContent.trim();

        if (!value) {
            showFeedback(status, '还没有转换结果。');

            return;
        }

        input.value = value;
        direction.value = direction.value === 'to-upper' ? 'to-number' : 'to-upper';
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
