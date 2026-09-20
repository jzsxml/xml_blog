/**
 * JS 字符串 ⇄ HTML 互转，以及 HTML 实体转义（纯逻辑）。
 */

const ENTITY_MAP = {
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
};

const NAMED_ENTITIES = {
    nbsp: ' ',
    amp: '&',
    lt: '<',
    gt: '>',
    quot: '"',
    apos: "'",
    copy: '©',
    reg: '®',
    hellip: '…',
    mdash: '—',
    ndash: '–',
    laquo: '«',
    raquo: '»',
};

function escapeQuoted(text, quote) {
    return text
        .replace(/\\/g, '\\\\')
        .replace(/\r/g, '\\r')
        .replace(/\n/g, '\\n')
        .replace(/\t/g, '\\t')
        .replace(new RegExp(quote === '`' ? '`' : `\\${quote}`, 'g'), `\\${quote}`);
}

/**
 * HTML → JS 字符串字面量。
 *
 * @param {'single'|'double'|'json'|'template'} style
 */
export function htmlToJsString(html, style = 'single') {
    const source = String(html ?? '');

    if (style === 'json') {
        return JSON.stringify(source);
    }

    if (style === 'template') {
        return '`'.concat(
            source.replace(/\\/g, '\\\\').replace(/`/g, '\\`').replace(/\$\{/g, '\\${'),
            '`',
        );
    }

    const quote = style === 'double' ? '"' : "'";

    return quote + escapeQuoted(source, quote) + quote;
}

/**
 * HTML → document.write 语句。
 */
export function htmlToDocumentWrite(html) {
    return `document.write(${htmlToJsString(html, 'single')});`;
}

/**
 * HTML → 按行拆分的数组拼接（避免生成超长单行）。
 */
export function htmlToArrayJoin(html) {
    const lines = String(html ?? '').replace(/\r\n?/g, '\n').split('\n');

    return `[\n${lines.map((line) => `  ${htmlToJsString(line, 'single')}`).join(',\n')}\n].join('\\n');`;
}

/**
 * 还原 JS 字符串中的转义字符。
 */
export function unescapeJsString(source) {
    let text = String(source ?? '').trim();

    if (text.length >= 2) {
        const first = text[0];
        const last = text[text.length - 1];

        if ((first === "'" || first === '"' || first === '`') && first === last) {
            text = text.slice(1, -1);
        }
    }

    return text.replace(
        /\\(u[0-9a-fA-F]{4}|x[0-9a-fA-F]{2}|n|r|t|b|f|v|0|\\|'|"|`|\$|\/)/g,
        (match, code) => {
            switch (code) {
                case 'n':
                    return '\n';
                case 'r':
                    return '\r';
                case 't':
                    return '\t';
                case 'b':
                    return '\b';
                case 'f':
                    return '\f';
                case 'v':
                    return '\v';
                case '0':
                    return '\0';
                case '$':
                    return '$';
                case '/':
                    return '/';
                case '\\':
                    return '\\';
                default:
                    if (code.startsWith('u') || code.startsWith('x')) {
                        return String.fromCharCode(parseInt(code.slice(1), 16));
                    }

                    return code;
            }
        },
    );
}

/**
 * 按顶层逗号拆分字符串数组内容。
 */
function splitTopLevel(source) {
    const items = [];
    let current = '';
    let quote = null;
    let escaped = false;

    for (const char of source) {
        if (escaped) {
            current += char;
            escaped = false;

            continue;
        }

        if (char === '\\') {
            current += char;
            escaped = true;

            continue;
        }

        if (quote !== null) {
            current += char;

            if (char === quote) {
                quote = null;
            }

            continue;
        }

        if (char === "'" || char === '"' || char === '`') {
            quote = char;
            current += char;

            continue;
        }

        if (char === ',') {
            items.push(current);
            current = '';

            continue;
        }

        current += char;
    }

    items.push(current);

    return items.map((item) => item.trim()).filter((item) => item !== '');
}

/**
 * JS 字符串（含 document.write / 数组拼接形式）→ HTML。
 */
export function jsStringToHtml(source) {
    const text = String(source ?? '').trim();

    const documentWrite = /^document\.write\(([\s\S]*)\);?$/.exec(text);

    if (documentWrite) {
        return unescapeJsString(documentWrite[1]);
    }

    const arrayJoin = /^\[([\s\S]*)\]\s*\.join\(\s*(['"`])((?:\\.|(?!\2)[\s\S])*)\2\s*\);?$/.exec(text);

    if (arrayJoin) {
        const separator = unescapeJsString(`${arrayJoin[2]}${arrayJoin[3]}${arrayJoin[2]}`);

        return splitTopLevel(arrayJoin[1])
            .map(unescapeJsString)
            .join(separator);
    }

    return unescapeJsString(text);
}

export function escapeHtmlEntities(text) {
    return String(text ?? '').replace(/[&<>"']/g, (char) => ENTITY_MAP[char]);
}

export function unescapeHtmlEntities(text) {
    return String(text ?? '')
        .replace(/&#x([0-9a-fA-F]+);/g, (match, code) => String.fromCodePoint(parseInt(code, 16)))
        .replace(/&#(\d+);/g, (match, code) => String.fromCodePoint(Number(code)))
        .replace(/&([a-zA-Z]+);/g, (match, name) => NAMED_ENTITIES[name.toLowerCase()] ?? match);
}

export const MARKUP_STYLES = [
    ['single', '单引号字符串'],
    ['double', '双引号字符串'],
    ['json', 'JSON 字符串（推荐）'],
    ['template', '模板字符串 ` `'],
];

export const MARKUP_MODES = [
    ['html-to-js', 'HTML → JS 字符串'],
    ['js-to-html', 'JS 字符串 → HTML'],
    ['html-to-document-write', 'HTML → document.write'],
    ['html-to-array', 'HTML → 数组拼接（按行）'],
    ['escape-entities', 'HTML 实体转义'],
    ['unescape-entities', 'HTML 实体还原'],
];
