import { convertDomainInput } from './lib/punycode-utils.js';
import { copyText, debounce, initSamples, initToolkit, showFeedback } from './shared.js';

const SAMPLES = {
    简体: '中文.中国',
    繁体: '例子.測試',
    链接: 'https://中文域名.中国/路径?q=1',
};

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();
    initSamples(SAMPLES);

    const find = (id) => root.querySelector(`#${id}`);

    const input = find('puny-input');
    const status = find('puny-status');
    const result = find('puny-result');
    const empty = find('puny-empty');

    if (! input) {
        return;
    }

    let output = '';

    const renderRows = (rows) => {
        const container = find('puny-rows');
        container.replaceChildren();

        rows.forEach((row) => {
            const line = document.createElement('div');
            line.className = 'flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 px-3 py-2';

            const from = document.createElement('code');
            from.className = 'shrink-0 font-mono text-xs text-slate-600';
            from.textContent = row.label;

            const arrow = document.createElement('span');
            arrow.className = 'shrink-0 text-xs text-slate-400';
            arrow.textContent = row.isUnicode ? '→' : '已是 ASCII';

            line.append(from, arrow);

            if (row.isUnicode) {
                const to = document.createElement('code');
                to.className = 'min-w-0 flex-1 truncate font-mono text-xs text-indigo-600';
                to.textContent = row.punycode;
                to.title = row.punycode;
                line.append(to);
            }

            container.append(line);
        });
    };

    const convert = () => {
        const info = convertDomainInput(input.value);

        if (! info.ok) {
            output = '';
            result.classList.add('hidden');
            empty.classList.remove('hidden');
            status.classList.add('hidden');

            // 输入为空时不必报错，清空即可
            if (input.value.trim() !== '') {
                showFeedback(status, info.message);
            }

            return;
        }

        output = info.host;

        find('puny-output').textContent = info.host;

        // 只有粘贴了完整链接（带协议 / 路径）时才额外给出整条链接
        const fullWrap = find('puny-full-wrap');
        const hasTail = info.full !== info.host;

        fullWrap.classList.toggle('hidden', ! hasTail);
        find('puny-full').textContent = hasTail ? info.full : '';

        renderRows(info.rows);

        find('puny-original').textContent = info.original;

        empty.classList.add('hidden');
        result.classList.remove('hidden');

        showFeedback(
            status,
            info.changed ? `已转码 ${info.rows.filter((row) => row.isUnicode).length} 个非 ASCII 标签。` : '该域名不含非 ASCII 字符，无需转码。',
            'ok',
        );
    };

    find('puny-run')?.addEventListener('click', convert);

    input.addEventListener('input', debounce(convert, 200));

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            convert();
        }
    });

    find('puny-reset')?.addEventListener('click', () => {
        input.value = '';
        output = '';
        result.classList.add('hidden');
        empty.classList.remove('hidden');
        status.classList.add('hidden');
        input.focus();
    });

    find('puny-copy')?.addEventListener('click', () => {
        if (output === '') {
            showFeedback(status, '还没有可复制的结果。');

            return;
        }

        copyText(output, '已复制 Punycode 域名');
    });

    convert();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
