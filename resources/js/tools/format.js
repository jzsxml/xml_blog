import {
    FORMAT_LANGUAGES,
    escapeHtmlEntities,
    extractMeta,
    filterHtml,
    formatCode,
    markdownToDocument,
    minifyCode,
    renderMarkdown,
    textToTable,
    unescapeHtmlEntities,
} from './lib/format-utils.js';
import { byteLength, debounce, download, formatSize, initSamples, initTabs, initToolkit, showFeedback } from './shared.js';

const SAMPLE_CODE = `const users=[{id:1,name:"张三",tags:["php","laravel"]},{id:2,name:"李四",tags:["vue"]}];
function findUser(id){return users.find(function(user){return user.id===id;});}
console.log(findUser(1));`;

const SAMPLE_HTML = `<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="utf-8">
  <title>示例页面 - 工具演示</title>
  <meta name="description" content="用于演示 Meta 提取与标签过滤的示例页面">
  <meta property="og:title" content="示例页面">
  <link rel="canonical" href="https://example.com/demo">
</head>
<body>
  <!-- 页面主体 -->
  <header class="site-header" style="padding:16px">
    <h1>示例页面</h1>
    <p>带有 <strong>加粗</strong> 与 <a href="https://example.com">链接</a> 的段落。</p>
  </header>
  <img src="/images/demo.png">
  <script>console.log('inline script');</script>
</body>
</html>`;

const SAMPLE_MARKDOWN = `# Markdown 预览示例

在线 Markdown 编辑器，支持 **加粗**、*斜体*、~~删除线~~、\`行内代码\` 与链接。

## 功能列表

- 实时预览与统计
- 目录大纲提取
- 一键导出完整 HTML 文件

## 表格

| 功能 | 是否支持 |
| --- | --- |
| 表格 | 是 |
| 任务列表 | 是 |
| 代码块 | 是 |

## 代码块

\`\`\`js
export function hello(name) {
    return \`Hello \${name}\`;
}
\`\`\`

> 引用：预览渲染前会过滤脚本与危险属性。

- [x] 已完成的事项
- [ ] 待办事项`;

function statCard(label, value) {
    const box = document.createElement('div');
    box.className = 'rounded-xl bg-slate-50 px-3 py-2';

    const title = document.createElement('p');
    title.className = 'text-[11px] text-slate-400';
    title.textContent = label;

    const content = document.createElement('p');
    content.className = 'mt-0.5 break-all font-mono text-sm text-slate-700';
    content.textContent = value;

    box.append(title, content);

    return box;
}

function renderTable(container, headers, rows, { empty = '没有数据' } = {}) {
    container.replaceChildren();

    if (! rows.length) {
        const tip = document.createElement('p');
        tip.className = 'text-sm text-slate-400';
        tip.textContent = empty;
        container.append(tip);

        return;
    }

    const table = document.createElement('table');
    table.className = 'min-w-full border-collapse text-sm';

    const thead = document.createElement('thead');
    const headRow = document.createElement('tr');

    headers.forEach((header) => {
        const cell = document.createElement('th');
        cell.className = 'border-b border-slate-200 bg-slate-50 px-3 py-2 text-left text-xs font-semibold text-slate-500';
        cell.textContent = header;
        headRow.append(cell);
    });

    thead.append(headRow);
    table.append(thead);

    const tbody = document.createElement('tbody');

    rows.forEach((row) => {
        const line = document.createElement('tr');
        line.className = 'odd:bg-white even:bg-slate-50/60';

        row.forEach((value, index) => {
            const cell = document.createElement('td');
            cell.className = index === 1
                ? 'border-b border-slate-100 px-3 py-1.5 font-mono text-[13px] text-slate-700'
                : 'border-b border-slate-100 px-3 py-1.5 text-slate-600';
            cell.textContent = value;
            line.append(cell);
        });

        tbody.append(line);
    });

    table.append(tbody);
    container.append(table);
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initTabs();
    initSamples({ code: SAMPLE_CODE, html: SAMPLE_HTML, markdown: SAMPLE_MARKDOWN });

    const find = (id) => root.querySelector(`#${id}`);
    const language = find('format-language');

    FORMAT_LANGUAGES.forEach(([value, label]) => language.add(new Option(label, value)));
    language.value = 'javascript';

    /* ------------------------------ 代码格式化 ------------------------------ */
    const paintSize = (source, result) => {
        const before = byteLength(source);
        const after = byteLength(result);
        const ratio = before === 0 ? 0 : Math.round((after / before) * 1000) / 10;

        find('format-size').replaceChildren(
            statCard('原始大小', formatSize(before)),
            statCard('结果大小', formatSize(after)),
            statCard('大小变化', `${ratio}%`),
            statCard('字符数', `${source.length} → ${result.length}`),
        );
    };

    const run = async (mode) => {
        const source = find('format-input').value;

        try {
            const result = mode === 'minify'
                ? await minifyCode(source, language.value, { indentSize: find('format-indent').value })
                : formatCode(source, language.value, {
                    indentSize: find('format-indent').value,
                    keywordCase: find('format-keyword').value,
                });

            find('format-output').value = result;
            paintSize(source, result);
            showFeedback(
                find('format-status'),
                `${language.selectedOptions[0]?.textContent ?? ''} ${mode === 'minify' ? '压缩' : '格式化'}完成：${formatSize(byteLength(source))} → ${formatSize(byteLength(result))}`,
                'ok',
            );
        } catch (error) {
            find('format-output').value = '';
            find('format-size').replaceChildren();
            showFeedback(find('format-status'), error.message);
        }
    };

    find('format-run').addEventListener('click', () => run('format'));
    find('format-minify').addEventListener('click', () => run('minify'));
    ['format-language', 'format-indent', 'format-keyword'].forEach((id) => {
        find(id).addEventListener('change', () => run('format'));
    });

    /* -------------------------------- HTML -------------------------------- */
    const runMeta = () => {
        try {
            const info = extractMeta(find('html-input').value);

            find('meta-summary').replaceChildren(
                statCard('页面标题', info.title),
                statCard('描述', info.description || '（未设置）'),
                statCard('标题层级', `${info.headings.length} 个`),
                statCard('标签总数', String(info.stats.tags)),
                statCard('图片 / 缺 alt', `${info.stats.images} / ${info.stats.missingAlt}`),
                statCard('正文字数', String(info.textLength)),
            );

            renderTable(
                find('meta-table'),
                ['类型', '键', '内容'],
                [
                    ['title', 'title', info.title],
                    ...info.metas.map((meta) => ['meta', meta.key, meta.value]),
                    ...info.links.map((link) => ['link', link.rel, link.href]),
                ],
            );

            renderTable(
                find('meta-headings'),
                ['层级', '标题', '图片资源'],
                [
                    ...info.headings.map((heading) => [`H${heading.level}`, heading.text, '']),
                    ...info.images.map((image) => ['图片', image.src, image.hasAlt ? `alt: ${image.alt}` : '缺少 alt']),
                ],
            );

            showFeedback(
                find('html-status'),
                `解析完成：${info.stats.tags} 个标签 · ${info.stats.links} 个链接 · ${info.stats.images} 张图片 · ${formatSize(info.stats.bytes)}`,
                'ok',
            );
        } catch (error) {
            find('meta-summary').replaceChildren();
            find('meta-table').replaceChildren();
            find('meta-headings').replaceChildren();
            showFeedback(find('html-status'), error.message);
        }
    };

    find('meta-run').addEventListener('click', runMeta);

    const runFilter = () => {
        try {
            const result = filterHtml(find('html-input').value, {
                removeTags: find('filter-remove-tags').value.split(','),
                unwrapTags: find('filter-unwrap-tags').value.split(','),
                removeAttributes: find('filter-remove-attrs').value.split(','),
                removeComments: find('filter-comments').checked,
            });

            find('filter-output').textContent = result.html;
            showFeedback(
                find('filter-status'),
                `已处理 ${result.removed} 处节点/注释，删除 ${result.tags} 类标签、${result.attributes} 类属性。`,
                'ok',
            );
        } catch (error) {
            find('filter-output').textContent = '';
            showFeedback(find('filter-status'), error.message);
        }
    };

    find('filter-run').addEventListener('click', runFilter);

    const runTable = () => {
        try {
            const result = textToTable(find('table-input').value, {
                delimiter: find('table-delimiter').value || ',',
                hasHeader: find('table-header').checked,
                firstColumnIndex: find('table-index').checked,
                format: find('table-format').value,
            });

            find('table-output').textContent = result.table;
            showFeedback(find('table-status'), `已生成 ${result.rows} 行 × ${result.columns} 列的表格。`, 'ok');
        } catch (error) {
            find('table-output').textContent = '';
            showFeedback(find('table-status'), error.message);
        }
    };

    find('table-run').addEventListener('click', runTable);
    find('table-input').addEventListener('input', debounce(runTable, 300));

    const runEntity = (mode) => {
        const text = find('entity-input').value;

        try {
            const result = mode === 'escape' ? escapeHtmlEntities(text) : unescapeHtmlEntities(text);

            find('entity-output').textContent = result;
            showFeedback(find('entity-status'), mode === 'escape' ? '转义完成。' : '反转义完成。', 'ok');
        } catch (error) {
            find('entity-output').textContent = '';
            showFeedback(find('entity-status'), error.message);
        }
    };

    find('entity-escape').addEventListener('click', () => runEntity('escape'));
    find('entity-unescape').addEventListener('click', () => runEntity('unescape'));

    /* ------------------------------ Markdown ------------------------------ */
    let markdownSource = '';

    const runMarkdown = () => {
        markdownSource = find('md-input').value;

        if (! markdownSource.trim()) {
            find('md-preview').replaceChildren();
            find('md-outline').textContent = '';
            find('md-stats').replaceChildren();
            find('md-html').textContent = '';

            return;
        }

        try {
            const result = renderMarkdown(markdownSource);

            find('md-preview').innerHTML = result.html;
            find('md-outline').textContent = result.outline || '（没有标题）';
            find('md-html').textContent = result.html;

            find('md-stats').replaceChildren(
                statCard('字符数', String(result.stats.characters)),
                statCard('行数', String(result.stats.lines)),
                statCard('标题数', String(result.stats.headings)),
                statCard('代码块', String(result.stats.codeBlocks)),
                statCard('链接', String(result.stats.links)),
                statCard('图片', String(result.stats.images)),
                statCard('表格行', String(result.stats.tables)),
                statCard('总词数', String(result.stats.words)),
            );

            showFeedback(find('md-status'), '预览已更新，可复制 HTML 或下载完整文件。', 'ok');
        } catch (error) {
            find('md-preview').replaceChildren();
            showFeedback(find('md-status'), error.message);
        }
    };

    find('md-input').addEventListener('input', debounce(runMarkdown, 250));

    find('md-export').addEventListener('click', () => {
        if (! markdownSource.trim()) {
            showFeedback(find('md-status'), '请先输入 Markdown 内容');

            return;
        }

        try {
            const title = markdownSource.match(/^#\s+(.+)$/m)?.[1] ?? 'Markdown 导出';
            download('markdown.html', markdownToDocument(markdownSource, title), 'text/html;charset=utf-8');
            showFeedback(find('md-status'), '已开始下载 HTML 文件。', 'ok');
        } catch (error) {
            showFeedback(find('md-status'), error.message);
        }
    });

    /* -------------------------------- 初始化 -------------------------------- */
    run('format');
    runMeta();
    runFilter();
    runTable();
    runEntity('escape');
    runMarkdown();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
