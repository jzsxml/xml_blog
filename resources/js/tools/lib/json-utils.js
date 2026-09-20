/**
 * JSON 相关纯逻辑处理，与 DOM 无关，便于独立测试。
 */

const IDENTIFIER = /^[A-Za-z_$][A-Za-z0-9_$]*$/;

function pad(level, size) {
    return ' '.repeat(level * size);
}

const WHITESPACE = /\s/;
const DIGIT = /\d/;
const ESCAPES = ['"', '\\', '/', 'b', 'f', 'n', 'r', 't', 'u'];

class JsonSyntaxError extends Error {
    constructor(message, position) {
        super(message);
        this.position = position;
    }
}

/**
 * 自研的 JSON 校验器：定位错误行列并给出可读提示。
 * 较新的 V8 已不再在报错信息中提供 position，故不能依赖 JSON.parse 的报错文本。
 */
export function validate(text) {
    const source = String(text ?? '');
    let index = 0;

    const fail = (message, position = index) => {
        throw new JsonSyntaxError(message, position);
    };

    const skipWhitespace = () => {
        while (index < source.length && WHITESPACE.test(source[index])) {
            index += 1;
        }
    };

    const parseKeyword = (word, label) => {
        if (source.startsWith(word, index)) {
            index += word.length;

            return;
        }

        fail(`无效的字面量，期望 ${label}`);
    };

    const parseNumber = () => {
        const start = index;

        if (source[index] === '-') {
            index += 1;
        }

        if (source[index] === '0' && DIGIT.test(source[index + 1] ?? '')) {
            fail('数字不能有多余的前导 0');
        }

        while (index < source.length && DIGIT.test(source[index])) {
            index += 1;
        }

        if (source[index] === '.') {
            index += 1;

            if (!DIGIT.test(source[index] ?? '')) {
                fail('小数点后缺少数字');
            }

            while (index < source.length && DIGIT.test(source[index])) {
                index += 1;
            }
        }

        if (source[index] === 'e' || source[index] === 'E') {
            index += 1;

            if (source[index] === '+' || source[index] === '-') {
                index += 1;
            }

            if (!DIGIT.test(source[index] ?? '')) {
                fail('指数部分缺少数字');
            }

            while (index < source.length && DIGIT.test(source[index])) {
                index += 1;
            }
        }

        if (start === index) {
            fail('无效的数字');
        }
    };

    const parseString = () => {
        index += 1;

        while (index < source.length) {
            const char = source[index];

            if (char === '"') {
                index += 1;

                return;
            }

            if (char === '\\') {
                const escaped = source[index + 1];

                if (typeof escaped === 'undefined') {
                    fail('字符串以反斜杠结尾', index);
                }

                if (!ESCAPES.includes(escaped)) {
                    fail(`无效的转义字符 \\${escaped}`, index);
                }

                index += 2;

                continue;
            }

            if (char === '\n') {
                fail('字符串中不能出现未转义的换行', index);
            }

            index += 1;
        }

        fail('字符串缺少结束双引号', source.length - 1);
    };

    const parseObject = () => {
        index += 1;
        skipWhitespace();

        if (source[index] === '}') {
            index += 1;

            return;
        }

        for (;;) {
            skipWhitespace();

            if (source[index] !== '"') {
                fail(index >= source.length ? '对象未正确结束，缺少 }' : '对象的键必须是双引号包裹的字符串');
            }

            parseString();
            skipWhitespace();

            if (source[index] !== ':') {
                fail("对象键后面缺少 ':'");
            }

            index += 1;
            parseValue();
            skipWhitespace();

            if (source[index] === ',') {
                index += 1;

                continue;
            }

            if (source[index] === '}') {
                index += 1;

                return;
            }

            fail(index >= source.length ? '对象未正确结束，缺少 }' : "对象中缺少 ',' 或 '}'");
        }
    };

    const parseArray = () => {
        index += 1;
        skipWhitespace();

        if (source[index] === ']') {
            index += 1;

            return;
        }

        for (;;) {
            parseValue();
            skipWhitespace();

            if (source[index] === ',') {
                index += 1;

                continue;
            }

            if (source[index] === ']') {
                index += 1;

                return;
            }

            fail(index >= source.length ? '数组未正确结束，缺少 ]' : "数组中缺少 ',' 或 ']'");
        }
    };

    function parseValue() {
        skipWhitespace();

        if (index >= source.length) {
            fail('内容不完整，缺少值');
        }

        const char = source[index];

        if (char === '{') {
            return parseObject();
        }

        if (char === '[') {
            return parseArray();
        }

        if (char === '"') {
            return parseString();
        }

        if (char === 't') {
            return parseKeyword('true', 'true');
        }

        if (char === 'f') {
            return parseKeyword('false', 'false');
        }

        if (char === 'n') {
            return parseKeyword('null', 'null');
        }

        if (char === '-' || DIGIT.test(char)) {
            return parseNumber();
        }

        return fail(`意外的字符 ${JSON.stringify(char)}`);
    }

    try {
        parseValue();
        skipWhitespace();

        if (index < source.length) {
            fail('末尾存在多余内容', index);
        }

        return { ok: true };
    } catch (error) {
        if (error instanceof JsonSyntaxError) {
            const position = Math.min(error.position, source.length);
            const before = source.slice(0, position);
            const line = before.split('\n').length;
            const column = position - before.lastIndexOf('\n');
            const snippet = (source.split('\n')[line - 1] ?? '').trimEnd();

            return {
                ok: false,
                message: error.message,
                line,
                column,
                formatted: `${error.message}（第 ${line} 行，第 ${column} 列）\n${snippet}\n${' '.repeat(Math.max(column - 1, 0))}^`,
            };
        }

        throw error;
    }
}

/**
 * 解析 JSON，失败时返回可读的错误位置说明。
 */
export function parse(text) {
    const source = String(text ?? '').trim();

    if (!source) {
        return { ok: false, error: '请输入 JSON 内容。' };
    }

    const checked = validate(source);

    if (!checked.ok) {
        return { ok: false, error: checked.formatted };
    }

    try {
        return { ok: true, value: JSON.parse(source) };
    } catch (error) {
        return { ok: false, error: `JSON 语法错误：${error.message}` };
    }
}

export function formatJson(value, indent = 2) {
    return JSON.stringify(value, null, indent);
}

export function minifyJson(value) {
    return JSON.stringify(value);
}

/**
 * 递归统计节点数量与嵌套深度。
 */
export function measure(value) {
    let nodes = 0;
    let depth = 0;

    const walk = (node, level) => {
        nodes += 1;
        depth = Math.max(depth, level);

        if (Array.isArray(node)) {
            node.forEach((item) => walk(item, level + 1));
        } else if (node && typeof node === 'object') {
            Object.values(node).forEach((item) => walk(item, level + 1));
        }
    };

    walk(value, 1);

    return { nodes, depth };
}

/**
 * 递归按字母顺序排序对象键。
 */
export function sortKeys(value) {
    if (Array.isArray(value)) {
        return value.map(sortKeys);
    }

    if (value && typeof value === 'object') {
        return Object.keys(value)
            .sort((a, b) => a.localeCompare(b))
            .reduce((result, key) => {
                result[key] = sortKeys(value[key]);

                return result;
            }, {});
    }

    return value;
}

function serializeJs(value, level, size, quoteKeys) {
    if (value === null) {
        return 'null';
    }

    if (Array.isArray(value)) {
        if (value.length === 0) {
            return '[]';
        }

        const items = value
            .map((item) => pad(level + 1, size) + serializeJs(item, level + 1, size, quoteKeys))
            .join(',\n');

        return `[\n${items}\n${pad(level, size)}]`;
    }

    if (typeof value === 'object') {
        const entries = Object.entries(value);

        if (entries.length === 0) {
            return '{}';
        }

        const items = entries
            .map(([key, item]) => {
                const name = !quoteKeys && IDENTIFIER.test(key) ? key : JSON.stringify(key);

                return `${pad(level + 1, size)}${name}: ${serializeJs(item, level + 1, size, quoteKeys)}`;
            })
            .join(',\n');

        return `{\n${items}\n${pad(level, size)}}`;
    }

    return JSON.stringify(value);
}

/**
 * 转换为 JavaScript 对象字面量（可省略合法键名的引号）。
 */
export function toJsObject(value, size = 2, quoteKeys = false) {
    return serializeJs(value, 0, size, quoteKeys);
}

function serializePhp(value, level, size) {
    if (value === null) {
        return 'null';
    }

    if (typeof value === 'boolean') {
        return value ? 'true' : 'false';
    }

    if (typeof value === 'number') {
        return String(value);
    }

    if (typeof value === 'string') {
        return `'${value.replace(/\\/g, '\\\\').replace(/'/g, "\\'")}'`;
    }

    if (Array.isArray(value)) {
        if (value.length === 0) {
            return '[]';
        }

        const items = value
            .map((item) => `${pad(level + 1, size)}${serializePhp(item, level + 1, size)}`)
            .join(",\n");

        return `[\n${items}\n${pad(level, size)}]`;
    }

    const entries = Object.entries(value);

    if (entries.length === 0) {
        return '[]';
    }

    const items = entries
        .map(([key, item]) => {
            const name = `'${key.replace(/\\/g, '\\\\').replace(/'/g, "\\'")}'`;

            return `${pad(level + 1, size)}${name} => ${serializePhp(item, level + 1, size)}`;
        })
        .join(",\n");

    return `[\n${items}\n${pad(level, size)}]`;
}

/**
 * 转换为 PHP 数组（短语法）。
 */
export function toPhpArray(value, size = 4) {
    return serializePhp(value, 0, size);
}

/**
 * 根据 JSON 结构生成 TypeScript 接口定义。
 */
export function toTsInterface(value, rootName = 'Root') {
    const interfaces = [];
    const usedNames = new Set([rootName]);

    const uniqueName = (base) => {
        let name = base || 'Item';
        let index = 2;

        while (usedNames.has(name)) {
            name = `${base}${index}`;
            index += 1;
        }

        usedNames.add(name);

        return name;
    };

    const pascal = (key) => {
        const name = String(key)
            .replace(/[^A-Za-z0-9]+(.)?/g, (match, char) => (char ? char.toUpperCase() : ''))
            .replace(/^[a-z]/, (char) => char.toUpperCase());

        return name || 'Item';
    };

    const propertyKey = (key) => (IDENTIFIER.test(key) ? key : `'${key.replace(/'/g, "\\'")}'`);

    const typeOf = (node, hint) => {
        if (node === null) {
            return 'null';
        }

        if (Array.isArray(node)) {
            if (node.length === 0) {
                return 'unknown[]';
            }

            const types = [...new Set(node.map((item) => typeOf(item, hint)))];

            return types.length === 1 ? `${types[0]}[]` : `(${types.join(' | ')})[]`;
        }

        if (typeof node === 'object') {
            return build(node, uniqueName(pascal(hint)));
        }

        if (typeof node === 'string') {
            return 'string';
        }

        if (typeof node === 'number') {
            return 'number';
        }

        if (typeof node === 'boolean') {
            return 'boolean';
        }

        return 'unknown';
    };

    const build = (object, name) => {
        const fields = Object.entries(object).map(([key, node]) => {
            return `  ${propertyKey(key)}: ${typeOf(node, key)};`;
        });

        interfaces.push(`export interface ${name} {\n${fields.join('\n')}\n}`);

        return name;
    };

    if (Array.isArray(value)) {
        const itemType = value.length ? typeOf(value[0], rootName.replace(/s$/, '') || 'Item') : 'unknown';

        interfaces.push(`export type ${rootName} = ${itemType}[];`);
    } else if (value && typeof value === 'object') {
        build(value, rootName);
    } else {
        interfaces.push(`export type ${rootName} = ${typeOf(value, rootName)};`);
    }

    return ['// 由 JSON 结构生成的 TypeScript 类型', ...interfaces].join('\n\n');
}

/**
 * 把文本转义为可嵌入字符串字面量的内容（不含首尾引号）。
 */
export function escapeString(text, unicode = false) {
    const escaped = JSON.stringify(String(text ?? '')).slice(1, -1);

    if (!unicode) {
        return escaped;
    }

    return escaped.replace(/[\u007f-\uffff]/g, (char) => `\\u${char.charCodeAt(0).toString(16).padStart(4, '0')}`);
}

/**
 * 去除转义，还原为原始文本。
 */
export function unescapeString(text) {
    const source = String(text ?? '').trim();

    if (!source) {
        return { ok: false, error: '请输入需要去转义的内容。' };
    }

    try {
        return { ok: true, value: JSON.parse(`"${source}"`) };
    } catch {
        // 忽略，继续尝试按完整字符串字面量解析
    }

    try {
        const parsed = JSON.parse(source);

        return typeof parsed === 'string'
            ? { ok: true, value: parsed }
            : { ok: false, error: '内容不是字符串字面量。' };
    } catch (error) {
        return { ok: false, error: `无法解析转义内容：${error.message}` };
    }
}
