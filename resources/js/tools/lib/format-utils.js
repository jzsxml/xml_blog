/**
 * 代码格式化与 HTML 工具：多语言格式化 / 压缩、Meta 信息提取、标签与属性过滤、
 * 文本转表格、实体转义，以及 Markdown 渲染（含安全过滤与大纲提取）。
 */

import beautify from 'js-beautify';
import { dump as yamlDump, load as yamlLoad } from 'js-yaml';
import { marked } from 'marked';
import { format as formatSqlSource } from 'sql-formatter';
import { minifyHtml, minifySql } from './html-minify.js';
import { escapeHtmlEntities, unescapeHtmlEntities } from './markup-utils.js';

const { html: beautifyHtml, js: beautifyJs, css: beautifyCss } = beautify;

export const FORMAT_LANGUAGES = [
    ['html', 'HTML'],
    ['xml', 'XML'],
    ['javascript', 'JavaScript'],
    ['css', 'CSS'],
    ['json', 'JSON'],
    ['sql', 'SQL'],
    ['yaml', 'YAML'],
];

function indentOf(size) {
    return ' '.repeat(Math.max(1, Math.min(Number(size) || 2, 8)));
}

/**
 * 格式化代码。返回字符串，解析失败时抛出带位置信息的错误。
 */
export function formatCode(code, language, { indentSize = 2, keywordCase = 'upper' } = {}) {
    const source = String(code ?? '');

    if (! source.trim()) {
        throw new Error('请输入需要格式化的内容');
    }

    const size = Number(indentSize) || 2;

    switch (language) {
        case 'html':
            return beautifyHtml(source, {
                indent_size: size,
                wrap_line_length: 0,
                preserve_newlines: true,
                end_with_newline: false,
                extra_liners: [],
            }).trim();
        case 'javascript':
            return beautifyJs(source, { indent_size: size, end_with_newline: false }).trim();
        case 'css':
            return beautifyCss(source, { indent_size: size, end_with_newline: false }).trim();
        case 'json':
            return JSON.stringify(JSON.parse(source), null, size);
        case 'sql':
            return formatSqlSource(source, { language: 'sql', keywordCase, tabWidth: size }).trim();
        case 'yaml':
            return yamlDump(yamlLoad(source), { indent: size, lineWidth: 120, noRefs: true }).trim();
        case 'xml':
            return formatXml(source, size);
        default:
            throw new Error(`暂不支持格式化 ${language}`);
    }
}

/**
 * XML 格式化：按标签层级缩进，标签内只有纯文本时保持在同一行。
 */
export function formatXml(source, indentSize = 2) {
    const pad = indentOf(indentSize);
    const tokens = String(source ?? '')
        .replace(/>\s+</g, '><')
        .match(/<[^>]+>|[^<]+/g) ?? [];
    const lines = [];
    let depth = 0;

    for (let index = 0; index < tokens.length; index += 1) {
        const trimmed = tokens[index].trim();

        if (! trimmed) {
            continue;
        }

        if (/^<\?/.test(trimmed) || /^<!/.test(trimmed)) {
            lines.push(pad.repeat(depth) + trimmed);

            continue;
        }

        if (/^<\//.test(trimmed)) {
            depth = Math.max(0, depth - 1);
            lines.push(pad.repeat(depth) + trimmed);

            continue;
        }

        if (/^</.test(trimmed)) {
            const next = tokens[index + 1]?.trim() ?? '';
            const after = tokens[index + 2]?.trim() ?? '';
            const tagName = trimmed.match(/^<([^\s/>]+)/)?.[1];

            // <tag>文本</tag> 这类只含纯文本的节点保持单行
            if (! /\/>$/.test(trimmed) && tagName && next && ! next.startsWith('<') && after === `</${tagName}>`) {
                lines.push(`${pad.repeat(depth)}${trimmed}${next}${after}`);
                index += 2;

                continue;
            }

            lines.push(pad.repeat(depth) + trimmed);

            if (! /\/>$/.test(trimmed)) {
                depth += 1;
            }

            continue;
        }

        lines.push(pad.repeat(depth) + trimmed);
    }

    if (lines.length === 0) {
        throw new Error('没有解析到有效的 XML 标签');
    }

    return lines.join('\n');
}

/**
 * 压缩代码：JS / CSS 使用 terser / csso（按需加载），HTML / SQL 走轻量压缩。
 */
export async function minifyCode(code, language, { indentSize = 2 } = {}) {
    const source = String(code ?? '');

    if (! source.trim()) {
        throw new Error('请输入需要压缩的内容');
    }

    switch (language) {
        case 'html':
            return minifyHtml(source);
        case 'sql':
            return minifySql(source);
        case 'json':
            return JSON.stringify(JSON.parse(source));
        case 'xml':
            return source.replace(/>\s+</g, '><').replace(/\s{2,}/g, ' ').trim();
        case 'yaml':
            return yamlDump(yamlLoad(source), { indent: Number(indentSize) || 2, flowLevel: -1, lineWidth: -1, noRefs: true }).trim();
        case 'css': {
            const { minify } = await import('csso');

            return minify(source).css;
        }
        case 'javascript': {
            const { minify } = await import('terser');
            const result = await minify(source, { compress: true, mangle: true, format: { comments: false } });

            if (typeof result.code === 'undefined') {
                throw new Error('JavaScript 压缩失败，请检查代码语法');
            }

            return result.code;
        }
        default:
            throw new Error(`暂不支持压缩 ${language}`);
    }
}

/* ------------------------------ HTML 工具 ------------------------------ */

function parseHtml(html) {
    const parser = new DOMParser();
    const doc = parser.parseFromString(String(html ?? ''), 'text/html');
    const errorNode = doc.querySelector('parsererror');

    if (errorNode) {
        throw new Error(`HTML 解析失败：${errorNode.textContent.split('\n')[0]}`);
    }

    return doc;
}

/**
 * 提取 Meta 信息与页面统计。
 */
export function extractMeta(html) {
    const source = String(html ?? '');

    if (! source.trim()) {
        throw new Error('请输入或粘贴 HTML 内容');
    }

    const doc = parseHtml(source);
    const metas = [...doc.querySelectorAll('meta')].map((meta) => ({
        key: meta.getAttribute('name') || meta.getAttribute('property') || meta.getAttribute('http-equiv') || '（未命名）',
        value: meta.getAttribute('content') ?? '',
    }));
    const links = [...doc.querySelectorAll('link')].map((link) => ({
        rel: link.getAttribute('rel') ?? '',
        href: link.getAttribute('href') ?? '',
    }));
    const headings = [...doc.querySelectorAll('h1, h2, h3, h4, h5, h6')].map((heading) => ({
        level: Number(heading.tagName.slice(1)),
        text: heading.textContent.trim().slice(0, 120),
    }));
    const images = [...doc.querySelectorAll('img')].map((image) => ({
        src: image.getAttribute('src') ?? '',
        alt: image.getAttribute('alt') ?? '',
        hasAlt: image.hasAttribute('alt'),
    }));

    return {
        title: doc.title || '（没有 title）',
        description: metas.find((meta) => meta.key.toLowerCase() === 'description')?.value ?? '',
        metas,
        links,
        headings,
        images,
        stats: {
            bytes: new TextEncoder().encode(source).length,
            lines: source.split(/\r?\n/).length,
            tags: doc.querySelectorAll('*').length,
            links: doc.querySelectorAll('a').length,
            images: images.length,
            scripts: doc.querySelectorAll('script').length,
            styles: doc.querySelectorAll('style').length,
            forms: doc.querySelectorAll('form').length,
            missingAlt: images.filter((image) => ! image.hasAlt || image.alt === '').length,
            inlineStyles: doc.querySelectorAll('[style]').length,
        },
        textLength: (doc.body?.textContent ?? '').replace(/\s+/g, '').length,
    };
}

/**
 * 过滤标签与属性：removeTags 中的标签整体删除，removeAttributes 中的属性删除。
 */
export function filterHtml(html, { removeTags = [], removeAttributes = [], removeComments = true, unwrapTags = [] } = {}) {
    const source = String(html ?? '');

    if (! source.trim()) {
        throw new Error('请输入需要过滤的 HTML 内容');
    }

    const doc = parseHtml(source);
    const tags = removeTags.map((tag) => tag.trim().toLowerCase()).filter(Boolean);
    const attributes = removeAttributes.map((attribute) => attribute.trim().toLowerCase()).filter(Boolean);
    let removed = 0;

    if (removeComments) {
        const walker = doc.createTreeWalker(doc, NodeFilter.SHOW_COMMENT);

        const comments = [];

        while (walker.nextNode()) {
            comments.push(walker.currentNode);
        }

        comments.forEach((node) => {
            node.remove();
            removed += 1;
        });
    }

    tags.forEach((tag) => {
        doc.querySelectorAll(tag).forEach((element) => {
            element.remove();
            removed += 1;
        });
    });

    unwrapTags
        .map((tag) => tag.trim().toLowerCase())
        .filter(Boolean)
        .forEach((tag) => {
            doc.querySelectorAll(tag).forEach((element) => {
                element.replaceWith(...element.childNodes);
                removed += 1;
            });
        });

    if (attributes.length) {
        doc.querySelectorAll('*').forEach((element) => {
            attributes.forEach((attribute) => {
                if (element.hasAttribute(attribute)) {
                    element.removeAttribute(attribute);
                }
            });
        });
    }

    return {
        html: doc.documentElement.outerHTML,
        removed,
        tags: tags.length,
        attributes: attributes.length,
    };
}

/**
 * 文本转 HTML 表格 / Markdown 表格。
 */
export function textToTable(text, { delimiter = ',', hasHeader = true, format = 'html', firstColumnIndex = false } = {}) {
    const lines = String(text ?? '')
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter((line) => line !== '');

    if (lines.length === 0) {
        throw new Error('请输入表格数据，每行一条记录');
    }

    const rows = lines.map((line, index) => {
        const cells = line.split(delimiter).map((cell) => cell.trim());
        const withIndex = firstColumnIndex ? [String(index + 1), ...cells] : cells;

        return withIndex;
    });
    const width = Math.max(...rows.map((row) => row.length));
    const normalized = rows.map((row) => [...row, ...Array.from({ length: width - row.length }, () => '')]);
    const header = hasHeader ? normalized[0] : Array.from({ length: width }, (item, index) => `列 ${index + 1}`);
    const body = hasHeader ? normalized.slice(1) : normalized;

    if (format === 'markdown') {
        const head = `| ${header.join(' | ')} |`;
        const divider = `| ${Array.from({ length: width }, () => '---').join(' | ')} |`;
        const lines2 = body.map((row) => `| ${row.join(' | ')} |`);

        return { table: [head, divider, ...lines2].join('\n'), rows: body.length, columns: width };
    }

    const escape = (value) => escapeHtmlEntities(value);
    const headHtml = `<tr>${header.map((cell) => `<th>${escape(cell)}</th>`).join('')}</tr>`;
    const bodyHtml = body.map((row) => `<tr>${row.map((cell) => `<td>${escape(cell)}</td>`).join('')}</tr>`).join('\n    ');

    return {
        table: `<table>\n  <thead>\n    ${headHtml}\n  </thead>\n  <tbody>\n    ${bodyHtml}\n  </tbody>\n</table>`,
        rows: body.length,
        columns: width,
    };
}

export { escapeHtmlEntities, unescapeHtmlEntities };

/* ---------------------------- Markdown 预览 ---------------------------- */

const DANGEROUS_TAGS = ['script', 'style', 'iframe', 'object', 'embed', 'link', 'meta', 'base', 'form'];
const URL_ATTRIBUTES = ['href', 'src', 'xlink:href', 'action'];

/**
 * 去除 Markdown 渲染结果中的危险标签与事件属性（保留 data:image）。
 */
export function sanitizeHtml(html) {
    const doc = parseHtml(html);

    DANGEROUS_TAGS.forEach((tag) => {
        doc.querySelectorAll(tag).forEach((element) => element.remove());
    });

    doc.querySelectorAll('*').forEach((element) => {
        [...element.attributes].forEach((attribute) => {
            const name = attribute.name.toLowerCase();
            const value = attribute.value.trim().toLowerCase();

            if (name.startsWith('on')) {
                element.removeAttribute(attribute.name);

                return;
            }

            if (URL_ATTRIBUTES.includes(name) && (/^javascript:/i.test(value) || /^data:text\/html/i.test(value))) {
                element.removeAttribute(attribute.name);
            }
        });
    });

    return doc.body.innerHTML;
}

/**
 * Markdown → HTML，附带大纲与统计。
 */
export function renderMarkdown(markdown) {
    const source = String(markdown ?? '');

    if (! source.trim()) {
        throw new Error('请输入 Markdown 内容');
    }

    marked.setOptions({ gfm: true, breaks: true });
    const raw = marked.parse(source);
    const html = sanitizeHtml(raw);
    const headings = [...html.matchAll(/<h([1-6])[^>]*>([\s\S]*?)<\/h\1>/g)].map((match) => ({
        level: Number(match[1]),
        text: match[2].replace(/<[^>]+>/g, '').trim(),
    }));

    return {
        html,
        headings,
        outline: headings.map((heading) => `${'  '.repeat(heading.level - 1)}${'#'.repeat(heading.level)} ${heading.text}`).join('\n'),
        stats: {
            characters: source.length,
            lines: source.split(/\r?\n/).length,
            headings: headings.length,
            codeBlocks: (source.match(/```/g)?.length ?? 0) / 2,
            links: (source.match(/\[[^\]]*\]\([^)]*\)/g) ?? []).length,
            images: (source.match(/!\[[^\]]*\]\([^)]*\)/g) ?? []).length,
            tables: (source.match(/^\|.*\|$/gm) ?? []).length,
            words: (source.replace(/[#*`>\-|]/g, ' ').match(/[\u4e00-\u9fa5]|[A-Za-z]+/g) ?? []).length,
        },
    };
}

/**
 * Markdown 导出为完整 HTML 文档。
 */
export function markdownToDocument(markdown, title = 'Markdown 导出') {
    const result = renderMarkdown(markdown);
    const escape = (value) => escapeHtmlEntities(value);

    return `<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${escape(title)}</title>
<style>
body { margin: 0 auto; max-width: 46rem; padding: 2.5rem 1.25rem; font: 16px/1.8 -apple-system, "Segoe UI", "Microsoft YaHei", sans-serif; color: #1e293b; }
h1, h2, h3 { line-height: 1.4; margin: 1.8em 0 0.6em; }
code { background: #f1f5f9; padding: 0.15em 0.4em; border-radius: 4px; font-size: 0.9em; }
pre { background: #0f172a; color: #e2e8f0; padding: 1rem; border-radius: 10px; overflow: auto; }
pre code { background: none; color: inherit; padding: 0; }
blockquote { margin: 1.2em 0; padding: 0.4em 1em; border-left: 4px solid #c7d2fe; background: #eef2ff; }
table { border-collapse: collapse; width: 100%; }
th, td { border: 1px solid #e2e8f0; padding: 0.5em 0.75em; }
th { background: #f8fafc; }
img { max-width: 100%; }
</style>
</head>
<body>
${result.html}
</body>
</html>`;
}
