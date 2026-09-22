/**
 * 文本进阶工具：文本对比、重复统计、分割与拼接、行长度过滤、
 * 转义与反转义、字数统计、标点转换、目录树、键值对转代码、正则测试。
 */

import { diffLines, diffWords } from 'diff';

const CJK = /[\u4e00-\u9fa5]/g;
const CJK_PUNCTUATION = /[\u3000-\u303f\uff00-\uffef]/g;

export function splitLines(text) {
    return String(text ?? '').replace(/\r\n?/g, '\n').split('\n');
}

/* ------------------------------- 文本对比 ------------------------------- */

/**
 * 行级差异：输出统一 diff 文本、逐行结果与统计。
 */
export function diffByLine(left, right, { ignoreCase = false, ignoreWhitespace = false } = {}) {
    const normalize = (text) => {
        let value = String(text ?? '');

        if (ignoreWhitespace) {
            value = value.replace(/[ \t\u3000]+/g, ' ').replace(/^ +| +$/gm, '');
        }

        return ignoreCase ? value.toLowerCase() : value;
    };

    const parts = diffLines(normalize(left), normalize(right));
    const rows = [];
    let added = 0;
    let removed = 0;
    let unchanged = 0;

    parts.forEach((part) => {
        const lines = part.value.split('\n');

        // diff 会带上末尾空行，这里去掉纯粹的收尾空行
        if (lines.length && lines[lines.length - 1] === '') {
            lines.pop();
        }

        lines.forEach((line) => {
            const type = part.added ? 'added' : part.removed ? 'removed' : 'keep';

            if (type === 'added') {
                added += 1;
            } else if (type === 'removed') {
                removed += 1;
            } else {
                unchanged += 1;
            }

            rows.push({ type, text: line });
        });
    });

    const unified = rows
        .map((row) => `${row.type === 'added' ? '+' : row.type === 'removed' ? '-' : ' '} ${row.text}`)
        .join('\n');

    const total = rows.length;

    return {
        rows,
        unified,
        stats: {
            added,
            removed,
            unchanged,
            total,
            similarity: total === 0 ? 100 : Number(((unchanged / total) * 100).toFixed(2)),
        },
    };
}

/**
 * 词级差异，适合单行文本的精细对比。
 */
export function diffByWord(left, right) {
    const parts = diffWords(String(left ?? ''), String(right ?? ''));

    return parts.map((part) => ({
        type: part.added ? 'added' : part.removed ? 'removed' : 'keep',
        text: part.value,
    }));
}

/* ------------------------------- 重复统计 ------------------------------- */

export function repeatStats(text, { ignoreCase = false, trim = true, minCount = 1 } = {}) {
    const counter = new Map();

    splitLines(text).forEach((line, index) => {
        const key = trim ? line.trim() : line;

        if (! key) {
            return;
        }

        const normalized = ignoreCase ? key.toLowerCase() : key;
        const entry = counter.get(normalized) ?? { value: key, count: 0, firstLine: index + 1, lines: [] };
        entry.count += 1;
        entry.lines.push(index + 1);
        counter.set(normalized, entry);
    });

    const rows = [...counter.values()]
        .filter((row) => row.count >= Math.max(1, Number(minCount) || 1))
        .sort((a, b) => b.count - a.count || a.value.localeCompare(b.value, 'zh-Hans-CN'));

    return {
        rows,
        total: rows.reduce((sum, row) => sum + row.count, 0),
        unique: rows.length,
        duplicated: rows.filter((row) => row.count > 1).length,
        text: rows.map((row) => `${row.count} 次\t${row.value}`).join('\n'),
    };
}

/* ----------------------------- 分割与拼接 ----------------------------- */

/**
 * 按固定长度、分隔符或行数切分文本。
 */
export function splitText(text, { mode = 'fixed', size = 500, delimiter = ',', keepDelimiter = false, prefix = '', suffix = '' } = {}) {
    const source = String(text ?? '');
    let chunks = [];

    if (mode === 'delimiter') {
        if (! delimiter) {
            throw new Error('请填写分隔符');
        }

        chunks = keepDelimiter
            ? source.split(new RegExp(`(?<=${delimiter.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'g'))
            : source.split(delimiter);
    } else if (mode === 'lines') {
        const step = Math.max(1, Number(size) || 1);
        const lines = splitLines(source);

        for (let index = 0; index < lines.length; index += step) {
            chunks.push(lines.slice(index, index + step).join('\n'));
        }
    } else {
        const step = Math.max(1, Number(size) || 1);

        if (step < 1) {
            throw new Error('每段长度需要大于 0');
        }

        for (let index = 0; index < source.length; index += step) {
            chunks.push(source.slice(index, index + step));
        }
    }

    if (chunks.length === 0) {
        chunks = [''];
    }

    const decorated = chunks.map((chunk, index) => `${prefix}${chunk}${suffix}${index < chunks.length - 1 ? '' : ''}`);

    return {
        chunks: decorated,
        count: chunks.length,
        sizes: chunks.map((chunk) => chunk.length),
        text: decorated.map((chunk, index) => `#${index + 1}（${chunk.length} 字符）\n${chunk}`).join('\n\n'),
    };
}

function csvCell(value) {
    return /[",\n]/.test(value) ? `"${value.replace(/"/g, '""')}"` : value;
}

/**
 * 逐行拼接成常用代码片段。
 */
export function joinLines(text, { mode = 'comma', quote = "'", table = 'table_name', column = 'name' } = {}) {
    const items = splitLines(text)
        .map((line) => line.trim())
        .filter((line) => line !== '');

    if (items.length === 0) {
        throw new Error('没有可拼接的内容');
    }

    const quoteText = (value) => `${quote}${value.replace(new RegExp(quote, 'g'), `\\${quote}`)}${quote}`;

    switch (mode) {
        case 'quote':
            return items.map(quoteText).join(', ');
        case 'csv':
            return items.map(csvCell).join(',');
        case 'sql-in':
            return `IN (${items.map(quoteText).join(', ')})`;
        case 'sql-insert':
            return `INSERT INTO ${table} (${column}) VALUES\n${items.map((item) => `    (${quoteText(item)})`).join(',\n')};`;
        case 'json':
            return JSON.stringify(items, null, 2);
        case 'php':
            return `[\n${items.map((item) => `    ${quoteText(item)},`).join('\n')}\n]`;
        case 'js-array':
            return `[\n${items.map((item) => `    ${quoteText(item)},`).join('\n')}\n]`;
        case 'markdown':
            return items.map((item) => `- ${item}`).join('\n');
        case 'table':
            return `| 序号 | 内容 |\n| --- | --- |\n${items.map((item, index) => `| ${index + 1} | ${item} |`).join('\n')}`;
        case 'newline':
        default:
            return items.join('\n');
    }
}

/* ---------------------------- 行长度过滤 ---------------------------- */

export function filterByLineLength(text, { min = 0, max = Infinity, mode = 'keep' } = {}) {
    const low = Number(min) || 0;
    const high = Number.isFinite(Number(max)) && Number(max) > 0 ? Number(max) : Infinity;
    const lines = splitLines(text);
    const matched = [];
    const rest = [];

    lines.forEach((line, index) => {
        const length = [...line].length;
        const hit = length >= low && length <= high;

        if (hit) {
            matched.push({ line, length, index: index + 1 });
        } else {
            rest.push({ line, length, index: index + 1 });
        }
    });

    const result = mode === 'drop' ? rest : matched;

    return {
        rows: result,
        text: result.map((row) => row.line).join('\n'),
        matched: matched.length,
        dropped: rest.length,
        longest: [...lines]
            .map((line, index) => ({ line, length: [...line].length, index: index + 1 }))
            .sort((a, b) => b.length - a.length)
            .slice(0, 5),
    };
}

/* --------------------------- 转义与反转义 --------------------------- */

const ESCAPE_MAP = {
    '\\': '\\\\',
    '\n': '\\n',
    '\r': '\\r',
    '\t': '\\t',
    '\f': '\\f',
    '\b': '\\b',
    '"': '\\"',
    "'": "\\'",
};

const UNESCAPE_MAP = {
    '\\\\': '\\',
    '\\n': '\n',
    '\\r': '\r',
    '\\t': '\t',
    '\\f': '\f',
    '\\b': '\b',
    '\\"': '"',
    "\\'": "'",
    '\\/': '/',
};

/**
 * 转义为 C / JSON 风格字符串字面量内容。
 */
export function escapeText(text, { style = 'c', unicode = false } = {}) {
    let result = [...String(text ?? '')]
        .map((char) => {
            if (ESCAPE_MAP[char]) {
                return ESCAPE_MAP[char];
            }

            const code = char.codePointAt(0);

            if (unicode && (code < 32 || code > 126)) {
                return `\\u${code.toString(16).padStart(4, '0')}`;
            }

            if (char === '\u2028' || char === '\u2029') {
                return `\\u${code.toString(16)}`;
            }

            return char;
        })
        .join('');

    if (style === 'json') {
        result = result.replace(/\\'/g, "'");
    }

    if (style === 'csv') {
        result = /[",\n]/.test(result) ? `"${result.replace(/"/g, '""')}"` : result;
    }

    if (style === 'regex') {
        result = String(text ?? '').replace(/[.*+?^${}()|[\]\\/]/g, '\\$&');
    }

    if (style === 'html') {
        result = String(text ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    return result;
}

export function unescapeText(text) {
    let result = String(text ?? '');

    // 先处理 \uXXXX
    result = result.replace(/\\u\{([0-9a-fA-F]+)\}/g, (match, code) => String.fromCodePoint(parseInt(code, 16)));
    result = result.replace(/\\u([0-9a-fA-F]{4})/g, (match, code) => String.fromCharCode(parseInt(code, 16)));
    result = result.replace(/\\x([0-9a-fA-F]{2})/g, (match, code) => String.fromCharCode(parseInt(code, 16)));

    Object.entries(UNESCAPE_MAP).forEach(([from, to]) => {
        result = result.split(from).join(to);
    });

    return result;
}

/* ------------------------------ 字数统计 ------------------------------ */

export function textDetail(text) {
    const source = String(text ?? '');
    const chars = [...source];
    const noSpace = chars.filter((char) => ! /\s/.test(char));
    const cjk = source.match(CJK)?.length ?? 0;
    const punctuation = source.match(CJK_PUNCTUATION)?.length ?? 0;
    const words = source.match(/[A-Za-z][A-Za-z'-]*/g)?.length ?? 0;
    const numbers = source.match(/\d+(?:\.\d+)?/g)?.length ?? 0;
    const lines = splitLines(source);
    const paragraphs = source.split(/\n\s*\n/).filter((item) => item.trim() !== '').length;
    const sentences = source.split(/[.!?。！？…]+/).filter((item) => item.trim() !== '').length;
    const maxLine = lines.reduce((max, line) => Math.max(max, [...line].length), 0);
    const longestLine = lines.reduce(
        (best, line, index) => ([...line].length > best.length ? { length: [...line].length, index: index + 1 } : best),
        { length: 0, index: 0 },
    );

    return {
        total: chars.length,
        noSpace: noSpace.length,
        cjk,
        words,
        numbers,
        punctuation,
        letters: chars.filter((char) => /[A-Za-z]/.test(char)).length,
        digits: chars.filter((char) => /\d/.test(char)).length,
        spaces: chars.length - noSpace.length,
        lines: lines.length,
        nonEmptyLines: lines.filter((line) => line.trim() !== '').length,
        paragraphs,
        sentences,
        bytes: new TextEncoder().encode(source).length,
        maxLine,
        longestLine,
        readingMinutes: Math.max(1, Math.round((cjk + words) / 400)),
        speakingMinutes: Math.max(1, Math.round((cjk + words) / 220)),
    };
}

/* ------------------------------ 标点转换 ------------------------------ */

const PUNCTUATION_PAIRS = [
    ['，', ','], ['。', '.'], ['！', '!'], ['？', '?'], ['：', ':'], ['；', ';'], ['、', ','],
    ['（', '('], ['）', ')'], ['【', '['], ['】', ']'], ['《', '<'], ['》', '>'], ['「', '"'], ['」', '"'],
    ['“', '"'], ['”', '"'], ['‘', "'"], ['’', "'"], ['—', '-'], ['–', '-'], ['…', '...'], ['　', ' '],
    ['·', '·'],
];

export function convertPunctuation(text, target = 'en') {
    const toEnglish = target === 'en';
    let result = String(text ?? '');

    PUNCTUATION_PAIRS.forEach(([cn, en]) => {
        if (cn === en) {
            return;
        }

        result = toEnglish
            ? result.split(cn).join(en)
            : result.split(en).join(cn);
    });

    return result;
}

/* ------------------------------ 目录树 ------------------------------ */

export function buildTree(text, { sort = true, showFiles = true } = {}) {
    const paths = splitLines(text)
        .map((line) => line.trim().replace(/^\.?[\\/]+/, '').replace(/[\\/]+$/, ''))
        .filter((line) => line !== '');

    if (paths.length === 0) {
        throw new Error('请输入路径列表，每行一个（例如 src/app/Http/Kernel.php）');
    }

    const root = { name: '', children: new Map() };

    paths.forEach((path) => {
        const parts = path.split(/[\\/]+/).filter(Boolean);
        let node = root;

        parts.forEach((part) => {
            if (! node.children.has(part)) {
                node.children.set(part, { name: part, children: new Map() });
            }

            node = node.children.get(part);
        });
    });

    const lines = [];
    let directories = 0;
    let files = 0;

    const walk = (node, prefix = '', depth = 0) => {
        let entries = [...node.children.values()];

        if (sort) {
            entries = entries.sort((a, b) => {
                const aDir = a.children.size > 0;
                const bDir = b.children.size > 0;

                if (aDir !== bDir) {
                    return aDir ? -1 : 1;
                }

                return a.name.localeCompare(b.name, 'zh-Hans-CN');
            });
        }

        entries.forEach((entry, index) => {
            const isLast = index === entries.length - 1;
            const isDirectory = entry.children.size > 0;

            if (isDirectory) {
                directories += 1;
            } else {
                files += 1;
            }

            if (! isDirectory && ! showFiles) {
                return;
            }

            lines.push(`${prefix}${isLast ? '└── ' : '├── '}${entry.name}${isDirectory ? '/' : ''}`);
            walk(entry, `${prefix}${isLast ? '    ' : '│   '}`, depth + 1);
        });
    };

    walk(root);

    return {
        tree: lines.join('\n'),
        files,
        directories,
        depth: paths.reduce((max, path) => Math.max(max, path.split(/[\\/]+/).length), 0),
        count: paths.length,
    };
}

/* --------------------------- 键值对转代码 --------------------------- */

export function kvToCode(text, { format = 'json', separator = '=', indent = 2 } = {}) {
    const pairs = [];
    const invalid = [];

    splitLines(text).forEach((line) => {
        const trimmed = line.trim();

        if (! trimmed || trimmed.startsWith('#') || trimmed.startsWith('//')) {
            return;
        }

        const index = trimmed.indexOf(separator);

        if (index <= 0) {
            invalid.push(line);

            return;
        }

        const key = trimmed.slice(0, index).trim();
        const raw = trimmed.slice(index + separator.length).trim();
        const number = Number(raw);
        const value = raw === 'true' || raw === 'false' || raw === 'null'
            ? { true: true, false: false, null: null }[raw]
            : /^-?\d+(?:\.\d+)?$/.test(raw) && Number.isFinite(number) ? number : raw;

        pairs.push([key, value]);
    });

    if (pairs.length === 0) {
        throw new Error('没有解析到键值对，请检查分隔符是否正确');
    }

    const quote = (value) => (typeof value === 'string' ? `"${value.replace(/"/g, '\\"')}"` : JSON.stringify(value));
    const pad = ' '.repeat(Math.max(0, Number(indent) || 2));
    let code;

    switch (format) {
        case 'ts':
            code = `export interface Config {\n${pairs.map(([key, value]) => `${pad}${key}: ${typeof value === 'number' ? 'number' : typeof value === 'boolean' ? 'boolean' : 'string'};`).join('\n')}\n}`;
            break;
        case 'js-const':
            code = pairs.map(([key, value]) => `const ${key} = ${quote(value)};`).join('\n');
            break;
        case 'env':
            code = pairs.map(([key, value]) => `${key.toUpperCase().replace(/[.\-\s]/g, '_')}=${value}`).join('\n');
            break;
        case 'php':
            code = `[\n${pairs.map(([key, value]) => `${pad}'${key}' => ${typeof value === 'string' ? `'${value.replace(/'/g, "\\'")}'` : JSON.stringify(value)},`).join('\n')}\n]`;
            break;
        case 'sql':
            code = `UPDATE config SET\n${pairs.map(([key, value]) => `${pad}${key} = ${typeof value === 'string' ? `'${value}'` : value}`).join(',\n')}\nWHERE id = 1;`;
            break;
        case 'yaml':
            code = pairs.map(([key, value]) => `${key}: ${typeof value === 'string' ? value : value}`).join('\n');
            break;
        case 'markdown':
            code = `| 键 | 值 |\n| --- | --- |\n${pairs.map(([key, value]) => `| ${key} | ${value} |`).join('\n')}`;
            break;
        default:
            code = JSON.stringify(Object.fromEntries(pairs), null, Number(indent) || 2);
    }

    return {
        code,
        count: pairs.length,
        keys: pairs.map(([key]) => key),
        invalid,
    };
}

/* ------------------------------ 正则测试 ------------------------------ */

export function regexTest(pattern, flags, text) {
    if (! pattern) {
        throw new Error('请输入正则表达式');
    }

    const safeFlags = [...new Set(String(flags ?? '').replace(/[^gimsuy]/g, ''))].join('');
    let regex;

    try {
        regex = new RegExp(pattern, safeFlags);
    } catch (error) {
        throw new Error(`正则表达式不合法：${error.message}`);
    }

    const source = String(text ?? '');
    const matches = [];
    let guard = 0;

    if (safeFlags.includes('g')) {
        let hit = regex.exec(source);

        while (hit && guard++ < 5000) {
            matches.push({
                value: hit[0],
                index: hit.index,
                groups: hit.slice(1),
                named: hit.groups ?? {},
            });

            if (hit[0] === '') {
                regex.lastIndex += 1;
            }

            hit = regex.exec(source);
        }
    } else {
        const hit = regex.exec(source);

        if (hit) {
            matches.push({ value: hit[0], index: hit.index, groups: hit.slice(1), named: hit.groups ?? {} });
        }
    }

    return {
        matches,
        count: matches.length,
        flags: safeFlags,
        test: matches.length > 0,
        text: matches
            .map((match, index) => `${index + 1}. 位置 ${match.index}：${match.value}${match.groups.length ? `  →  分组 ${match.groups.map((group) => group ?? '(未匹配)').join(' | ')}` : ''}`)
            .join('\n'),
    };
}

export function regexReplace(pattern, flags, text, replacement) {
    if (! pattern) {
        throw new Error('请输入正则表达式');
    }

    const safeFlags = [...new Set(String(flags ?? '').replace(/[^gimsuy]/g, ''))].join('');
    let regex;

    try {
        regex = new RegExp(pattern, safeFlags);
    } catch (error) {
        throw new Error(`正则表达式不合法：${error.message}`);
    }

    return String(text ?? '').replace(regex, replacement);
}
