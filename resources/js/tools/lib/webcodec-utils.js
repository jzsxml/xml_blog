/**
 * URL 参数与编码查询：URL 结构拆解、参数与 JSON 互转、批量生成链接，
 * ASCII / Unicode / UTF-16 / GBK 编码查询，Emoji 与特殊符号大全。
 */

/* ------------------------------- URL 参数 ------------------------------- */

/**
 * 拆解 URL（支持只粘贴 query 串或完整链接）。
 */
export function parseUrl(input) {
    const source = String(input ?? '').trim();

    if (! source) {
        throw new Error('请输入需要解析的 URL 或查询参数');
    }

    let url;
    let query;

    if (/^[a-zA-Z][\w+.-]*:\/\//.test(source) || source.startsWith('//')) {
        try {
            url = new URL(source.startsWith('//') ? `https:${source}` : source);
        } catch {
            throw new Error('URL 格式不正确，请检查是否包含非法字符');
        }

        query = url.search.replace(/^\?/, '');
    } else {
        query = source.replace(/^\?/, '');
    }

    const params = [];
    let index = 0;

    if (query) {
        new URLSearchParams(query).forEach((value, key) => {
            index += 1;
            params.push({
                index,
                key,
                raw: value,
                value,
                decoded: safeDecode(value),
                encoded: encodeURIComponent(value),
                empty: value === '',
            });
        });
    }

    const duplicates = params
        .map((param) => param.key)
        .filter((key, position, list) => list.indexOf(key) !== position);

    const object = {};

    params.forEach((param) => {
        if (Object.prototype.hasOwnProperty.call(object, param.key)) {
            object[param.key] = Array.isArray(object[param.key]) ? [...object[param.key], param.value] : [object[param.key], param.value];
        } else {
            object[param.key] = param.value;
        }
    });

    const base = url
        ? {
            protocol: url.protocol.replace(':', ''),
            host: url.hostname,
            port: url.port || (url.protocol === 'https:' ? '443' : '80'),
            path: url.pathname,
            hash: url.hash.replace(/^\?/, ''),
            origin: url.origin,
            search: url.search,
        }
        : null;

    return {
        base,
        params,
        count: params.length,
        duplicates: [...new Set(duplicates)],
        json: JSON.stringify(object, null, 2),
        summary: base
            ? `协议 ${base.protocol} · 主机 ${base.host} · 端口 ${base.port} · 路径 ${base.path || '/'} · 参数 ${params.length} 个`
            : `查询参数 ${params.length} 个`,
    };
}

function safeDecode(value) {
    try {
        return decodeURIComponent(value);
    } catch {
        return value;
    }
}

/**
 * JSON 对象 → URL 查询参数。
 */
export function jsonToParams(input, { encode = true, sort = false } = {}) {
    const text = String(input ?? '').trim();

    if (! text) {
        throw new Error('请输入 JSON 对象');
    }

    let data;

    try {
        data = JSON.parse(text);
    } catch (error) {
        throw new Error(`JSON 解析失败：${error.message}`);
    }

    if (Array.isArray(data) || typeof data !== 'object' || data === null) {
        throw new Error('需要的是 JSON 对象，例如 {"page": 1}');
    }

    let entries = Object.entries(data).flatMap(([key, value]) => {
        if (Array.isArray(value)) {
            return value.map((item) => [key, stringifyValue(item)]);
        }

        if (typeof value === 'object' && value !== null) {
            return [[key, JSON.stringify(value)]];
        }

        return [[key, stringifyValue(value)]];
    });

    if (sort) {
        entries = entries.sort((a, b) => a[0].localeCompare(b[0], 'zh-Hans-CN'));
    }

    const pairs = entries.map(([key, value]) => {
        const name = encode ? encodeURIComponent(key) : key;
        const content = encode ? encodeURIComponent(value) : value;

        return `${name}=${content}`;
    });

    return {
        query: pairs.join('&'),
        prefixed: pairs.length ? `?${pairs.join('&')}` : '',
        pairs,
        count: pairs.length,
    };
}

function stringifyValue(value) {
    if (value === null) {
        return 'null';
    }

    if (typeof value === 'boolean' || typeof value === 'number') {
        return String(value);
    }

    return String(value);
}

/**
 * 查询参数 JSON → 可复制的完整链接。
 */
export function buildUrl(base, json, { encode = true, sort = false } = {}) {
    const result = jsonToParams(json, { encode, sort });
    const origin = String(base ?? '').trim().replace(/\?.*$/, '').replace(/\/$/, '');

    if (! origin) {
        return { ...result, url: result.prefixed };
    }

    return { ...result, url: `${origin}${result.prefixed}` };
}

/**
 * 批量生成链接：模板支持 {i}（序号）、{n}（补零序号）、{v}（列表值）。
 */
export function batchUrls(template, { values = '', start = 1, end = 10, pad = 3, step = 1 } = {}) {
    const tpl = String(template ?? '').trim();

    if (! tpl) {
        throw new Error('请填写链接模板，例如 https://example.com/page/{n}');
    }

    if (! /\{(i|n|v|key|value)\}/.test(tpl)) {
        throw new Error('模板中至少需要包含 {i}、{n} 或 {v} 占位符');
    }

    const list = String(values ?? '')
        .split(/\r?\n|,/)
        .map((item) => item.trim())
        .filter((item) => item !== '');
    const urls = [];

    if (list.length) {
        list.forEach((value, index) => {
            urls.push(
                tpl
                    .replace(/\{v\}/g, encodeURIComponent(value))
                    .replace(/\{value\}/g, encodeURIComponent(value))
                    .replace(/\{key\}/g, String(index + 1))
                    .replace(/\{i\}/g, String(index + 1))
                    .replace(/\{n\}/g, String(index + 1).padStart(Math.max(1, Number(pad) || 1), '0')),
            );
        });
    } else {
        const from = Number(start) || 1;
        const to = Number(end) || from;
        const increment = Math.max(1, Number(step) || 1);

        if (to < from) {
            throw new Error('结束序号不能小于开始序号');
        }

        if ((to - from) / increment > 5000) {
            throw new Error('一次最多生成 5000 条链接，请缩小范围');
        }

        for (let index = from; index <= to; index += increment) {
            urls.push(
                tpl
                    .replace(/\{i\}/g, String(index))
                    .replace(/\{n\}/g, String(index).padStart(Math.max(1, Number(pad) || 1), '0')),
            );
        }
    }

    return {
        urls,
        text: urls.join('\n'),
        count: urls.length,
    };
}

/* ------------------------------ 编码查询 ------------------------------ */

const ASCII_NAMES = {
    0: 'NUL 空字符', 7: 'BEL 响铃', 8: 'BS 退格', 9: 'HT 制表符', 10: 'LF 换行', 13: 'CR 回车',
    27: 'ESC 转义', 32: 'SPACE 空格', 127: 'DEL 删除',
};

export function asciiTable(from = 0, to = 127) {
    const start = Math.max(0, Math.min(Number(from) || 0, 127));
    const end = Math.max(start, Math.min(Number(to) || 0, 127));
    const rows = [];

    for (let code = start; code <= end; code += 1) {
        rows.push({
            char: code < 32 || code === 127 ? '' : String.fromCharCode(code),
            decimal: code,
            hex: `0x${code.toString(16).toUpperCase().padStart(2, '0')}`,
            binary: code.toString(2).padStart(8, '0'),
            octal: code.toString(8).padStart(3, '0'),
            html: `&#${code};`,
            name: ASCII_NAMES[code] ?? (code < 32 || code === 127 ? '控制字符' : describeCharRange(code)),
        });
    }

    return { rows, count: rows.length };
}

function describeCharRange(code) {
    if (code >= 48 && code <= 57) {
        return '数字';
    }

    if (code >= 65 && code <= 90) {
        return '大写字母';
    }

    if (code >= 97 && code <= 122) {
        return '小写字母';
    }

    return '可打印字符';
}

/**
 * Unicode 码点表，start 支持 0x4E00 与 19968 两种写法。
 */
export function unicodeTable(startInput, count = 64) {
    const start = parseCodePoint(startInput);
    const size = Math.max(1, Math.min(Number(count) || 64, 4096));
    const rows = [];

    for (let offset = 0; offset < size; offset += 1) {
        const code = start + offset;

        if (code > 0x10ffff) {
            break;
        }

        let char = '';

        try {
            char = String.fromCodePoint(code);
        } catch {
            break;
        }

        rows.push({
            char,
            codePoint: `U+${code.toString(16).toUpperCase().padStart(4, '0')}`,
            decimal: code,
            hex: `0x${code.toString(16).toUpperCase()}`,
            utf8: utf8Hex(char),
            html: `&#${code};`,
            js: code > 0xffff
                ? `\\u{${code.toString(16)}}`
                : `\\u${code.toString(16).padStart(4, '0')}`,
        });
    }

    return { rows, start, count: rows.length };
}

function parseCodePoint(input) {
    const raw = String(input ?? '').trim().replace(/^U\+/i, '');

    if (raw === '') {
        throw new Error('请输入起始码点，例如 4E00 或 0x4E00 或 19968');
    }

    // 约定：带 0x 前缀或含 a-f 的按十六进制解析，纯数字按十进制解析
    const value = /^0x/i.test(raw)
        ? Number.parseInt(raw.slice(2), 16)
        : /[a-f]/i.test(raw) && /^[0-9a-f]+$/i.test(raw)
            ? Number.parseInt(raw, 16)
            : Number.parseInt(raw, 10);

    if (! Number.isFinite(value) || value < 0 || value > 0x10ffff) {
        throw new Error('码点需要是 0 ~ 0x10FFFF 之间的数值');
    }

    return value;
}

/**
 * UTF-8 编码的十六进制字节。
 */
export function utf8Hex(text) {
    return [...new TextEncoder().encode(String(text ?? ''))]
        .map((byte) => byte.toString(16).toUpperCase().padStart(2, '0'))
        .join(' ');
}

/**
 * UTF-16 码元（代理对会拆成两个）。
 */
export function utf16Units(text) {
    const source = String(text ?? '');
    const units = [];

    for (let index = 0; index < source.length; index += 1) {
        const code = source.charCodeAt(index);
        units.push(`U+${code.toString(16).toUpperCase().padStart(4, '0')}`);
    }

    return units;
}

/**
 * 单字符综合信息：码点、UTF-8、UTF-16、HTML 实体、GBK 编码。
 */
export function describeChar(char) {
    const source = [...String(char ?? '')];

    if (source.length === 0) {
        throw new Error('请输入需要查询的字符');
    }

    const first = source[0];
    const code = first.codePointAt(0);

    return {
        char: first,
        length: source.length,
        codePoint: `U+${code.toString(16).toUpperCase().padStart(4, '0')}`,
        decimal: code,
        utf8: utf8Hex(first),
        utf16: utf16Units(first).join(' '),
        html: `&#${code};`,
        htmlHex: `&#x${code.toString(16).toUpperCase()};`,
        js: `\\u${code.toString(16).padStart(4, '0')}`,
        isCjk: code >= 0x4e00 && code <= 0x9fff,
        isEmoji: code > 0xffff || (code >= 0x2600 && code <= 0x27bf),
        gbk: gbkBytes(first),
    };
}

/**
 * 单个字符的 GBK 字节（依赖浏览器内置 GBK 解码表，不支持时返回 null）。
 */
export function gbkBytes(text, { toHex = true } = {}) {
    const bytes = gbkEncode(String(text ?? ''));

    if (! bytes) {
        return null;
    }

    return toHex ? bytes.map((byte) => byte.toString(16).toUpperCase().padStart(2, '0')).join(' ') : bytes;
}

let gbkDecoderSupported = null;

function gbkDecoder() {
    if (gbkDecoderSupported === null) {
        try {
            new TextDecoder('gbk');
            gbkDecoderSupported = true;
        } catch {
            gbkDecoderSupported = false;
        }
    }

    return gbkDecoderSupported;
}

/**
 * GBK 编码：遍历双字节区间反查（浏览器没有内置 GBK 编码器，这里用解码表反查）。
 * 为控制耗时，只在用户主动查询时按区间扫描，并做缓存。
 */
const gbkCache = new Map();

function gbkEncode(text) {
    if (! gbkDecoder()) {
        return null;
    }

    if (gbkCache.has(text)) {
        return gbkCache.get(text);
    }

    const decoder = new TextDecoder('gbk');

    if (text.length === 1) {
        const code = text.codePointAt(0);

        if (code < 0x80) {
            const single = [code];
            gbkCache.set(text, single);

            return single;
        }
    }

    for (let high = 0x81; high <= 0xfe; high += 1) {
        for (let low = 0x40; low <= 0xfe; low += 1) {
            if (low === 0x7f) {
                continue;
            }

            const decoded = decoder.decode(new Uint8Array([high, low]));

            if (decoded === '\uFFFD' || decoded.length === 0) {
                continue;
            }

            if (! gbkCache.has(decoded)) {
                gbkCache.set(decoded, [high, low]);
            }
        }
    }

    const hit = gbkCache.get(text) ?? null;

    return hit;
}

/**
 * GBK 编码表：按高位字节区间列出（默认 0xB0 - 0xB2，即常用汉字区）。
 */
export function gbkTable(from = 0xb0, to = 0xb2) {
    if (! gbkDecoder()) {
        throw new Error('当前浏览器不支持 GBK 解码，请使用 Chrome / Edge / Firefox 最新版');
    }

    const start = Math.max(0x81, Math.min(Number(from) || 0xb0, 0xfe));
    const end = Math.max(start, Math.min(Number(to) || start, 0xfe));
    const decoder = new TextDecoder('gbk');
    const rows = [];
    const maxRows = 2000;

    outer:
    for (let high = start; high <= end; high += 1) {
        for (let low = 0x40; low <= 0xfe; low += 1) {
            if (low === 0x7f) {
                continue;
            }

            const char = decoder.decode(new Uint8Array([high, low]));

            if (char === '\uFFFD' || char.length === 0) {
                continue;
            }

            rows.push({
                char,
                hex: `0x${high.toString(16).toUpperCase()}${low.toString(16).toUpperCase().padStart(2, '0')}`,
                decimal: `${high}, ${low}`,
                utf8: utf8Hex(char),
                codePoint: `U+${char.codePointAt(0).toString(16).toUpperCase()}`,
            });

            if (rows.length >= maxRows) {
                break outer;
            }
        }
    }

    return { rows, count: rows.length, from: start, to: end };
}

/**
 * 按字符或编码检索：优先 ASCII，其次 Unicode 区间，最后在 GBK 常用区反查。
 */
export function searchChar(input) {
    const raw = String(input ?? '').trim();

    if (! raw) {
        throw new Error('请输入字符、十进制码或 0x 十六进制');
    }

    const rows = [];

    if (/^0x[0-9a-f]+$/i.test(raw) || /^\d+$/.test(raw) || /^U\+[0-9a-f]+$/i.test(raw)) {
        rows.push(...unicodeTable(raw, 8).rows);
    } else {
        [...raw].slice(0, 8).forEach((char) => {
            try {
                rows.push(...describeCharRows(char));
            } catch {
                rows.push({ char, codePoint: '-', decimal: '-', utf8: '-', utf16: '-', gbk: '-' });
            }
        });
    }

    if (rows.length === 0) {
        throw new Error('没有查询到结果');
    }

    return { rows, count: rows.length };
}

function describeCharRows(char) {
    const info = describeChar(char);

    return [
        {
            char: info.char,
            codePoint: info.codePoint,
            decimal: String(info.decimal),
            utf8: info.utf8,
            utf16: info.utf16,
            gbk: info.gbk ?? '不支持',
        },
    ];
}

/* --------------------------- Emoji 与特殊符号 --------------------------- */

export const EMOJI_GROUPS = [
    { title: '常用表情', items: ['😀', '😄', '😁', '😆', '😅', '😂', '🙂', '😉', '😊', '😍', '😘', '😜', '🤔', '🤗', '😴', '😭', '😡', '🥳', '😱', '🤯'] },
    { title: '手势与人', items: ['👍', '👎', '👌', '✌️', '🤝', '👏', '🙏', '💪', '🤞', '✋', '👋', '🫡', '🧑‍💻', '👨‍🏫', '👩‍⚕️', '🧑‍🍳'] },
    { title: '动物与自然', items: ['🐶', '🐱', '🐭', '🐹', '🐰', '🦊', '🐻', '🐼', '🐨', '🐯', '🦁', '🐮', '🌵', '🌴', '🌳', '🌸', '🌼', '🌻', '🌞', '🌈'] },
    { title: '食物与饮品', items: ['🍎', '🍊', '🍋', '🍉', '🍇', '🍓', '🍒', '🍑', '🥭', '🍍', '🥑', '🍞', '🧀', '🍖', '🍜', '🍚', '🍣', '🍰', '☕', '🍺'] },
    { title: '出行与物品', items: ['🚗', '🚕', '🚌', '🚑', '🚒', '🚲', '✈️', '🚀', '🚁', '🛰️', '🚉', '⛵', '🏠', '🏢', '💡', '📱', '💻', '⌨️', '🖨️', '🖱️'] },
    { title: '符号与标记', items: ['✅', '❌', '⚠️', '❗', '❓', '💯', '🔥', '⭐', '✨', '🎉', '🎯', '📌', '🔔', '🔒', '🔑', '📎', '🕐', '⏳', '♻️', '🆗'] },
];

export const SYMBOL_GROUPS = [
    { title: '数学符号', items: ['+', '−', '×', '÷', '±', '∓', '≈', '≠', '≡', '≤', '≥', '<', '>', '∞', '√', '∛', '∑', '∏', '∫', '∂', 'π', '°', '‰', '％', '∝', '∈', '∉', '⊂', '⊃', '∪', '∩'] },
    { title: '箭头符号', items: ['←', '↑', '→', '↓', '↔', '↕', '⇐', '⇒', '⇑', '⇓', '⇔', '↖', '↗', '↘', '↙', '⟵', '⟶', '➜', '➤', '▶', '◀', '▲', '▼', '⤴', '⤵'] },
    { title: '货币与单位', items: ['¥', '$', '€', '£', '₩', '₽', '₹', '฿', '₫', '₴', '℃', '℉', 'K', 'Ω', 'µ', 'Å', 'ℓ', '㎡', '㎏', '㎞', '№', '™', '©', '®'] },
    { title: '图形与框线', items: ['●', '○', '◆', '◇', '■', '□', '▲', '△', '★', '☆', '✓', '✔', '✗', '✘', '♦', '♠', '♣', '♥', '─', '│', '┌', '┐', '└', '┘', '├', '┤', '┬', '┴', '┼', '═'] },
    { title: '序号与列表', items: ['①', '②', '③', '④', '⑤', '⑥', '⑦', '⑧', '⑨', '⑩', '⑴', '⑵', '⑶', '⒈', '⒉', '⒊', 'ⅰ', 'ⅱ', 'ⅲ', 'ⅳ', 'Ⅰ', 'Ⅱ', 'Ⅲ', 'Ⅳ', '㊀', '㊁', '㊂'] },
    { title: '希腊与俄语', items: ['α', 'β', 'γ', 'δ', 'ε', 'ζ', 'η', 'θ', 'λ', 'μ', 'ξ', 'ρ', 'σ', 'τ', 'φ', 'χ', 'ψ', 'ω', 'Δ', 'Σ', 'Φ', 'Ψ', 'Ω', 'Д', 'Ж', 'Я'] },
    { title: '标点与引号', items: ['，', '。', '、', '；', '：', '？', '！', '“', '”', '‘', '’', '（', '）', '《', '》', '「', '」', '【', '】', '—', '…', '·', '～', '　'] },
];
