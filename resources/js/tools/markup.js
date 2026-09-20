import {
    MARKUP_MODES,
    MARKUP_STYLES,
    escapeHtmlEntities,
    htmlToArrayJoin,
    htmlToDocumentWrite,
    htmlToJsString,
    jsStringToHtml,
    unescapeHtmlEntities,
} from './lib/markup-utils.js';
import { byteLength, formatSize, initSamples, initToolkit, showFeedback } from './shared.js';

const samples = {
    html: `<div class="card">
  <h2 class="title">标题</h2>
  <p>这是一段包含 <strong>加粗</strong> 与 <a href="/link">链接</a> 的文字。</p>
</div>`,
    js: `'<div class="card">\\n  <p>你好 &amp; welcome</p>\\n</div>'`,
};

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initSamples(samples);

    const find = (id) => root.querySelector(`#${id}`);

    const mode = find('markup-mode');
    const style = find('markup-style');
    const styleRow = find('markup-style-row');
    const input = find('markup-input');
    const output = find('markup-output');
    const status = find('markup-status');
    const stats = find('markup-stats');

    MARKUP_MODES.forEach(([value, label]) => mode.add(new Option(label, value)));
    MARKUP_STYLES.forEach(([value, label]) => style.add(new Option(label, value)));

    const syncStyleRow = () => {
        styleRow.classList.toggle('hidden', mode.value !== 'html-to-js');
        input.placeholder =
            mode.value === 'js-to-html'
                ? '粘贴 JS 字符串、document.write(...) 或数组拼接代码…'
                : '粘贴 HTML 源码…';
    };

    const run = () => {
        const text = input.value;

        if (!text) {
            output.textContent = '';
            stats.textContent = '';
            status.classList.add('hidden');

            return;
        }

        try {
            const result = (() => {
                switch (mode.value) {
                    case 'js-to-html':
                        return jsStringToHtml(text);
                    case 'html-to-document-write':
                        return htmlToDocumentWrite(text);
                    case 'html-to-array':
                        return htmlToArrayJoin(text);
                    case 'escape-entities':
                        return escapeHtmlEntities(text);
                    case 'unescape-entities':
                        return unescapeHtmlEntities(text);
                    default:
                        return htmlToJsString(text, style.value);
                }
            })();

            output.textContent = result;
            stats.textContent = `${formatSize(byteLength(text))} → ${formatSize(byteLength(result))}`;
            find('markup-download').dataset.filename = mode.value === 'js-to-html' ? 'output.html' : 'output.txt';
            showFeedback(status, '转换完成。', 'ok');
        } catch (error) {
            output.textContent = '';
            stats.textContent = '';
            showFeedback(status, `转换失败：${error.message}`);
        }
    };

    [mode, style].forEach((element) => element.addEventListener('change', () => {
        syncStyleRow();
        run();
    }));

    input.addEventListener('input', run);
    find('markup-run').addEventListener('click', run);

    find('markup-sample-html').addEventListener('click', () => {
        mode.value = 'html-to-js';
        syncStyleRow();
        input.value = samples.html;
        run();
    });

    find('markup-sample-js').addEventListener('click', () => {
        mode.value = 'js-to-html';
        syncStyleRow();
        input.value = samples.js;
        run();
    });

    syncStyleRow();
    input.value = samples.html;
    run();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
