import { byteLength, debounce, formatSize, initSamples, initToolkit, showFeedback } from './shared.js';
import {
    escapeString,
    formatJson,
    measure,
    minifyJson,
    parse,
    sortKeys,
    toJsObject,
    toPhpArray,
    toTsInterface,
    unescapeString,
} from './lib/json-utils.js';

const samples = {
    sample: JSON.stringify(
        {
            site: '我的博客',
            version: 2,
            online: true,
            tags: ['laravel', 'blade', 'tailwind'],
            author: { name: '站长', email: 'admin@example.com', roles: ['admin', 'editor'] },
            posts: [{ id: 1, title: '你好，世界', published: true, views: 128 }],
        },
        null,
        4,
    ),
};

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    const input = root.querySelector('#json-input');
    const output = root.querySelector('#json-output');
    const status = root.querySelector('#json-status');
    const size = root.querySelector('#json-size');
    const downloadButton = root.querySelector('[data-download]');

    initToolkit();
    initSamples(samples);

    const setStatus = (message, type = 'ok') => {
        if (!message) {
            status.classList.add('hidden');

            return;
        }

        showFeedback(status, message, type);
    };

    const write = (text, filename) => {
        output.textContent = text;
        size.textContent = formatSize(byteLength(text));

        if (filename && downloadButton) {
            downloadButton.dataset.filename = filename;
        }
    };

    const currentValue = () => {
        const result = parse(input.value);

        if (!result.ok) {
            setStatus(result.error, 'error');

            return null;
        }

        const { nodes, depth } = measure(result.value);
        setStatus(`JSON 语法校验通过 · ${nodes} 个节点 · 嵌套深度 ${depth}`);

        return result.value;
    };

    const run = (handler, filename) => {
        const value = currentValue();

        if (value === null) {
            return;
        }

        write(handler(value), filename);
    };

    const actions = {
        'json-format-2': () => run((value) => formatJson(value, 2), 'formatted.json'),
        'json-format-4': () => run((value) => formatJson(value, 4), 'formatted.json'),
        'json-minify': () => run((value) => minifyJson(value), 'minified.json'),
        'json-sort': () => run((value) => formatJson(sortKeys(value), 2), 'sorted.json'),
        'json-validate': () => {
            const value = currentValue();

            if (value !== null) {
                write(JSON.stringify(value, null, 2), 'formatted.json');
            }
        },
        'json-to-js': () => run((value) => toJsObject(value, 2), 'data.js'),
        'json-to-ts': () => run((value) => toTsInterface(value, 'Root'), 'types.ts'),
        'json-to-php': () => run((value) => toPhpArray(value, 4), 'data.php'),
        'json-escape': () => write(escapeString(input.value.trim()), 'escaped.txt'),
        'json-escape-unicode': () => write(escapeString(input.value.trim(), true), 'escaped-unicode.txt'),
        'json-unescape': () => {
            const result = unescapeString(input.value);

            if (!result.ok) {
                setStatus(result.error, 'error');

                return;
            }

            input.value = result.value;
            write(result.value, 'unescaped.txt');
            setStatus('已还原转义字符，结果已放回输入框。');
        },
    };

    Object.entries(actions).forEach(([id, handler]) => {
        root.querySelector(`#${id}`)?.addEventListener('click', handler);
    });

    input.addEventListener(
        'input',
        debounce(() => {
            if (!input.value.trim()) {
                setStatus(null);

                return;
            }

            const result = parse(input.value);

            if (!result.ok) {
                setStatus(result.error, 'error');

                return;
            }

            const { nodes, depth } = measure(result.value);
            setStatus(`JSON 语法校验通过 · ${nodes} 个节点 · 嵌套深度 ${depth}`);
        }, 300),
    );

    input.value = samples.sample;
    setStatus(null);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
