/**
 * 大小写、命名风格与全角半角转换（纯逻辑）。
 *
 * 原先由独立的「大小写 / 全角半角」工具页使用，该页已并入「文本处理」，
 * 这里只保留转换函数本身，按钮分组由 text-utils.js 统一排布。
 */

const FULL_WIDTH_OFFSET = 0xfee0;

function words(text) {
    return String(text)
        .replace(/([a-z0-9])([A-Z])/g, '$1 $2')
        .replace(/([A-Z]+)([A-Z][a-z])/g, '$1 $2')
        .replace(/[_\-.]+/g, ' ')
        .replace(/[^\p{L}\p{N} ]+/gu, ' ')
        .trim()
        .split(/\s+/)
        .filter(Boolean);
}

const capitalize = (word) => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase();

export const CASE_OPERATIONS = {
    upper: { label: '全部大写', fn: (text) => text.toUpperCase() },
    lower: { label: '全部小写', fn: (text) => text.toLowerCase() },
    title: {
        label: '标题式（每词首字母大写）',
        fn: (text) => text.replace(/[A-Za-z]+/g, (word) => capitalize(word)),
    },
    sentence: {
        label: '句子式（句首大写）',
        fn: (text) =>
            text
                .toLowerCase()
                .replace(/(^\s*|[.!?。！？]\s*|\n\s*)([a-z])/g, (match, prefix, char) => prefix + char.toUpperCase()),
    },
    toggle: {
        label: '反转大小写',
        fn: (text) =>
            [...text]
                .map((char) => (char === char.toUpperCase() ? char.toLowerCase() : char.toUpperCase()))
                .join(''),
    },
    camel: { label: 'camelCase', fn: (text) => words(text).map((word, index) => (index === 0 ? word.toLowerCase() : capitalize(word))).join('') },
    pascal: { label: 'PascalCase', fn: (text) => words(text).map(capitalize).join('') },
    snake: { label: 'snake_case', fn: (text) => words(text).map((word) => word.toLowerCase()).join('_') },
    kebab: { label: 'kebab-case', fn: (text) => words(text).map((word) => word.toLowerCase()).join('-') },
    constant: { label: 'CONSTANT_CASE', fn: (text) => words(text).map((word) => word.toUpperCase()).join('_') },
    dot: { label: 'dot.case', fn: (text) => words(text).map((word) => word.toLowerCase()).join('.') },
    'half-width': {
        label: '全角 → 半角',
        fn: (text) =>
            text
                .replace(/[\uff01-\uff5e]/g, (char) => String.fromCharCode(char.charCodeAt(0) - FULL_WIDTH_OFFSET))
                .replace(/\u3000/g, ' '),
    },
    'full-width': {
        label: '半角 → 全角',
        fn: (text) =>
            text
                .replace(/[!-~]/g, (char) => String.fromCharCode(char.charCodeAt(0) + FULL_WIDTH_OFFSET))
                .replace(/ /g, '\u3000'),
    },
    'remove-space': { label: '去掉所有空格', fn: (text) => text.replace(/[ \t\u3000]+/g, '') },
    'collapse-space': { label: '合并多余空格', fn: (text) => text.replace(/[ \t\u3000]+/g, ' ').replace(/ *\n */g, '\n') },
    trim: { label: '去首尾空白', fn: (text) => text.trim() },
};

export function applyCase(key, text) {
    const operation = CASE_OPERATIONS[key];

    if (!operation) {
        throw new Error(`未知的处理方式：${key}`);
    }

    return operation.fn(text);
}
