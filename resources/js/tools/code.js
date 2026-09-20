import { minifyHtml, minifySql } from './lib/html-minify.js';
import { byteLength, formatSize, initToolkit, showFeedback } from './shared.js';

/**
 * 各语言的处理方式。体积较大的格式化 / 压缩引擎按需动态加载，
 * 只有真正点击“格式化 / 压缩”时才下载对应依赖。
 */
export const LANGUAGES = {
    javascript: {
        label: 'JavaScript',
        extension: 'js',
        format: async (code) => {
            const [prettier, babel, estree] = await Promise.all([
                import('prettier/standalone'),
                import('prettier/plugins/babel'),
                import('prettier/plugins/estree'),
            ]);

            return prettier.format(code, {
                parser: 'babel',
                plugins: [babel, estree],
                printWidth: 100,
                singleQuote: true,
            });
        },
        minify: async (code) => {
            const { minify } = await import('terser');
            const result = await minify(code, {
                compress: true,
                mangle: true,
                format: { comments: false },
            });

            if (typeof result.code === 'undefined') {
                throw new Error('压缩失败，未返回结果');
            }

            return result.code;
        },
    },
    css: {
        label: 'CSS',
        extension: 'css',
        format: async (code) => {
            const [prettier, postcss] = await Promise.all([
                import('prettier/standalone'),
                import('prettier/plugins/postcss'),
            ]);

            return prettier.format(code, { parser: 'css', plugins: [postcss] });
        },
        minify: async (code) => {
            const { minify } = await import('csso');

            return minify(code).css;
        },
    },
    html: {
        label: 'HTML',
        extension: 'html',
        format: async (code) => {
            const [prettier, babel, estree, postcss, html] = await Promise.all([
                import('prettier/standalone'),
                import('prettier/plugins/babel'),
                import('prettier/plugins/estree'),
                import('prettier/plugins/postcss'),
                import('prettier/plugins/html'),
            ]);

            return prettier.format(code, {
                parser: 'html',
                plugins: [html, babel, estree, postcss],
                printWidth: 100,
            });
        },
        minify: (code) => minifyHtml(code),
    },
    json: {
        label: 'JSON',
        extension: 'json',
        format: (code) => JSON.stringify(JSON.parse(code), null, 2),
        minify: (code) => JSON.stringify(JSON.parse(code)),
    },
    sql: {
        label: 'SQL',
        extension: 'sql',
        format: async (code) => {
            const { format } = await import('sql-formatter');

            return format(code, { language: 'sql', keywordCase: 'upper', tabWidth: 2 });
        },
        minify: (code) => minifySql(code),
    },
};

export const SAMPLES = {
    javascript: `// 斐波那契数列
function fib(n) {
  if (n <= 1) { return n; }
  return fib(n - 1) + fib(n - 2);
}

const cache = new Map();
const result = [1, 2, 3, 4, 5].map(function (item) { return item * 2; });
console.log("结果", result, fib(10), cache);`,
    css: `/* 卡片样式 */
.card   {
    display:flex;
    padding :  16px 20px ;
    border-radius:12px;
    background : #ffffff ;
}
.card:hover{ box-shadow:0 10px 20px rgba(15,23,42,.08); }`,
    html: `<!-- 页面片段 -->
<div class="card">
  <h2 class="title">  标题  </h2>
  <p>
     这是一段文字，行内 <strong> 加粗 </strong> 以及 <a href="#">链接</a>。
  </p>
  <pre>  这里的空白   会被保留  </pre>
</div>`,
    json: `{"name":"blog","tags":["laravel","tailwind"],"author":{"name":"站长","admin":true}}`,
    sql: `-- 查询最近发布的文章
SELECT p.id, p.title, c.name AS category, COUNT(v.id) AS views
FROM posts p
LEFT JOIN categories c ON c.id = p.category_id
LEFT JOIN views v ON v.post_id = p.id
/* 只看已发布 */
WHERE p.status = 'published' AND p.published_at <= NOW()
GROUP BY p.id, p.title, c.name
ORDER BY p.published_at DESC
LIMIT 20;`,
};

function describeFailure(error) {
    const line = error?.loc?.start?.line ?? error?.line;
    const column = error?.loc?.start?.column ?? error?.col;
    const message = String(error?.message ?? error).split('\n')[0];

    if (!line) {
        return message;
    }

    return `${message}（第 ${line} 行${typeof column === 'number' ? `，第 ${column + 1} 列` : ''}）`;
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();

    const languageSelect = root.querySelector('#code-language');
    const input = root.querySelector('#code-input');
    const output = root.querySelector('#code-output');
    const status = root.querySelector('#code-status');
    const stats = root.querySelector('#code-stats');
    const downloadButton = root.querySelector('[data-download]');

    const language = () => LANGUAGES[languageSelect.value];

    let busy = false;

    const run = async (action) => {
        const source = input.value;

        if (busy) {
            return;
        }

        if (!source.trim()) {
            showFeedback(status, '请输入需要处理的代码。');

            return;
        }

        busy = true;
        showFeedback(status, '正在加载处理引擎…', 'ok');

        try {
            const text = await language()[action](source);
            const before = byteLength(source);
            const after = byteLength(text);

            output.textContent = text;
            stats.textContent =
                action === 'minify'
                    ? `${formatSize(before)} → ${formatSize(after)} · 减少 ${Math.max(0, Math.round((1 - after / before) * 100))}%`
                    : `${formatSize(before)} → ${formatSize(after)}`;

            if (downloadButton) {
                downloadButton.dataset.filename = `result.${language().extension}`;
            }

            showFeedback(status, action === 'minify' ? '压缩完成。' : '格式化完成。', 'ok');
        } catch (error) {
            showFeedback(status, `处理失败：${describeFailure(error)}`);
        } finally {
            busy = false;
        }
    };

    root.querySelector('#code-format')?.addEventListener('click', () => run('format'));
    root.querySelector('#code-minify')?.addEventListener('click', () => run('minify'));

    root.querySelector('#code-sample')?.addEventListener('click', () => {
        input.value = SAMPLES[languageSelect.value] ?? '';
        output.textContent = '';
        stats.textContent = '';
        showFeedback(status, `已载入 ${language().label} 示例代码。`, 'ok');
    });

    languageSelect.addEventListener('change', () => {
        output.textContent = '';
        stats.textContent = '';
        status.classList.add('hidden');

        if (downloadButton) {
            downloadButton.dataset.filename = `result.${language().extension}`;
        }
    });

    input.addEventListener('input', () => {
        stats.textContent = input.value ? `输入 ${formatSize(byteLength(input.value))}` : '';
    });

    input.value = SAMPLES.javascript;
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
