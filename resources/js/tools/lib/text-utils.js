/**
 * 文本处理纯逻辑：行操作、大小写转换、命名风格、全角半角与统计。
 *
 * 「大小写 / 全角半角」原本是独立工具页，现并入本页，命名风格与全角半角的实现
 * 直接复用 case-utils.js，避免两处各写一份。
 */

import { CASE_OPERATIONS, applyCase } from './case-utils.js';

const CJK = /[\u4e00-\u9fa5]/g;

const splitLines = (text) => String(text ?? '').replace(/\r\n?/g, '\n').split('\n');

export const OPERATIONS = {
    upper: { label: '全部大写', fn: (text) => text.toUpperCase() },
    lower: { label: '全部小写', fn: (text) => text.toLowerCase() },
    capitalize: {
        label: '每行首字母大写',
        fn: (text) => splitLines(text).map((line) => line.charAt(0).toUpperCase() + line.slice(1)).join('\n'),
    },
    'title-case': {
        label: '单词首字母大写',
        fn: (text) => text.replace(/\b([a-z])(\w*)/g, (match, first, rest) => first.toUpperCase() + rest),
    },
    'toggle-case': {
        label: '反转大小写',
        fn: (text) =>
            [...text]
                .map((char) => (char === char.toUpperCase() ? char.toLowerCase() : char.toUpperCase()))
                .join(''),
    },
    dedupe: {
        label: '行去重',
        fn: (text) => {
            const seen = new Set();

            return splitLines(text)
                .filter((line) => {
                    const key = line.trim();

                    if (seen.has(key)) {
                        return false;
                    }

                    seen.add(key);

                    return true;
                })
                .join('\n');
        },
    },
    'sort-asc': {
        label: '升序排序',
        fn: (text) => splitLines(text).sort((a, b) => a.localeCompare(b, 'zh-Hans-CN')).join('\n'),
    },
    'sort-desc': {
        label: '降序排序',
        fn: (text) => splitLines(text).sort((a, b) => b.localeCompare(a, 'zh-Hans-CN')).join('\n'),
    },
    'reverse-lines': { label: '反转行序', fn: (text) => splitLines(text).reverse().join('\n') },
    'remove-empty-lines': {
        label: '去掉空行',
        fn: (text) => splitLines(text).filter((line) => line.trim() !== '').join('\n'),
    },
    'trim-lines': { label: '去除行首尾空白', fn: (text) => splitLines(text).map((line) => line.trim()).join('\n') },
    'number-lines': {
        label: '添加行号',
        fn: (text) =>
            splitLines(text)
                .map((line, index) => `${String(index + 1).padStart(String(splitLines(text).length).length, ' ')}. ${line}`)
                .join('\n'),
    },
    'strip-line-numbers': {
        label: '去掉行号',
        fn: (text) => splitLines(text).map((line) => line.replace(/^\s*\d+[.、)]\s?/, '')).join('\n'),
    },
    'collapse-spaces': {
        label: '合并多余空格',
        fn: (text) => text.replace(/[ \t\u3000]+/g, ' ').replace(/ *\n */g, '\n'),
    },
    'remove-whitespace': { label: '移除所有空白', fn: (text) => text.replace(/\s+/g, '') },
    'strip-html': { label: '去除 HTML 标签', fn: (text) => text.replace(/<[^>]*>/g, '') },
    'escape-html': {
        label: 'HTML 转义',
        fn: (text) =>
            text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;'),
    },
    'unescape-html': {
        label: 'HTML 还原',
        fn: (text) =>
            text
                .replace(/&lt;/g, '<')
                .replace(/&gt;/g, '>')
                .replace(/&quot;/g, '"')
                .replace(/&#39;/g, "'")
                .replace(/&nbsp;/g, ' ')
                .replace(/&amp;/g, '&'),
    },
    'reverse-text': { label: '反转字符顺序', fn: (text) => [...text].reverse().join('') },
};

/*
 * 并入的命名风格 / 全角半角按钮：与原有用键名（upper、lower、collapse-spaces…）会冲突，
 * 统一加 case- 前缀；标签仍取自 case-utils，两处文案不会漂移。
 */
const CASE_KEYS = ['sentence', 'camel', 'pascal', 'snake', 'kebab', 'constant', 'dot', 'half-width', 'full-width'];

CASE_KEYS.forEach((key) => {
    OPERATIONS[`case-${key}`] = {
        label: CASE_OPERATIONS[key].label,
        fn: (text) => applyCase(key, text),
    };
});

export const OPERATION_GROUPS = [
    {
        title: '大小写转换',
        items: ['upper', 'lower', 'capitalize', 'title-case', 'toggle-case', 'case-sentence'],
    },
    {
        title: '命名风格',
        items: ['case-camel', 'case-pascal', 'case-snake', 'case-kebab', 'case-constant', 'case-dot'],
    },
    {
        title: '全角 / 半角',
        items: ['case-half-width', 'case-full-width'],
    },
    {
        title: '行处理',
        items: [
            'dedupe',
            'sort-asc',
            'sort-desc',
            'reverse-lines',
            'remove-empty-lines',
            'trim-lines',
            'number-lines',
            'strip-line-numbers',
        ],
    },
    {
        title: '文本清理',
        items: ['collapse-spaces', 'remove-whitespace', 'strip-html', 'escape-html', 'unescape-html', 'reverse-text'],
    },
];

export function applyOperation(key, text) {
    const operation = OPERATIONS[key];

    if (!operation) {
        throw new Error(`未知的处理方式：${key}`);
    }

    return operation.fn(text);
}

export function measureText(text) {
    const source = String(text ?? '');
    const words = source.match(/[A-Za-z0-9_'’-]+|[\u4e00-\u9fa5]/g) ?? [];
    const lines = splitLines(source);

    return {
        chars: [...source].length,
        charsNoSpace: [...source.replace(/\s/g, '')].length,
        words: words.length,
        lines: lines.length,
        nonEmptyLines: lines.filter((line) => line.trim() !== '').length,
        bytes: new TextEncoder().encode(source).length,
        cjk: (source.match(CJK) ?? []).length,
    };
}

export const STAT_LABELS = [
    ['chars', '字符数'],
    ['charsNoSpace', '字符数（不含空白）'],
    ['words', '词数'],
    ['lines', '行数'],
    ['nonEmptyLines', '非空行数'],
    ['bytes', 'UTF-8 字节'],
    ['cjk', '中文字符'],
];
