/**
 * 生成与转换纯逻辑：UUID、随机串、占位文本、颜色、进制、时间。
 */

const DIGITS = '0123456789abcdefghijklmnopqrstuvwxyz';

export const PASSWORD_SETS = {
    lower: 'abcdefghijklmnopqrstuvwxyz',
    upper: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
    digits: '0123456789',
    symbols: '!@#$%^&*()-_=+[]{}<>?,.:;',
};

export const AMBIGUOUS = /[Il1O0o]/g;

const CN_SENTENCES = [
    '清晨的阳光透过窗帘落在书桌上，房间慢慢亮了起来。',
    '把复杂的问题拆成几个小步骤，往往更容易找到突破口。',
    '记录下来的想法未必立刻有用，但总会在某个时刻派上用场。',
    '代码写得越清晰，读起来就越像在陈述一件简单的事情。',
    '沿着河边走一段路，风里带着草木和水的味道。',
    '好的工具应该让人感觉不到它的存在，只是顺手完成工作。',
    '窗外的雨下了一整夜，早晨的空气格外清冷。',
    '反复打磨的细节，最终会成为作品里最耐看的部分。',
    '慢下来的时候，才容易注意到平时忽略的小事。',
    '把今天要做的事情写下来，心里就踏实了许多。',
];

const LOREM_WORDS = (
    'lorem ipsum dolor sit amet consectetur adipiscing elit sed do eiusmod tempor incididunt ut labore et ' +
    'dolore magna aliqua enim ad minim veniam quis nostrud exercitation ullamco laboris nisi aliquip ex ea ' +
    'commodo consequat duis aute irure in reprehenderit voluptate velit esse cillum eu fugiat nulla pariatur'
).split(' ');

export function randomBytes(length) {
    const bytes = new Uint8Array(length);
    crypto.getRandomValues(bytes);

    return bytes;
}

export function uuidV4() {
    const bytes = randomBytes(16);
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;

    const hex = [...bytes].map((byte) => byte.toString(16).padStart(2, '0')).join('');

    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

export function uuidList(count = 1, { upper = false, hyphens = true } = {}) {
    const total = Math.min(Math.max(Number(count) || 1, 1), 100);

    return Array.from({ length: total }, () => {
        let value = uuidV4();

        if (!hyphens) {
            value = value.replace(/-/g, '');
        }

        return upper ? value.toUpperCase() : value;
    });
}

/**
 * 使用拒绝采样避免取模偏差。
 */
export function randomString(length, charset) {
    if (!charset) {
        throw new Error('字符集不能为空');
    }

    const size = Math.min(Math.max(Number(length) || 1, 1), 4096);
    const limit = 256 - (256 % charset.length);
    const result = [];

    while (result.length < size) {
        for (const byte of randomBytes(size * 2)) {
            if (byte >= limit) {
                continue;
            }

            result.push(charset[byte % charset.length]);

            if (result.length === size) {
                break;
            }
        }
    }

    return result.join('');
}

export function buildPasswordCharset({ lower, upper, digits, symbols, excludeAmbiguous }) {
    let charset = '';

    if (lower) {
        charset += PASSWORD_SETS.lower;
    }

    if (upper) {
        charset += PASSWORD_SETS.upper;
    }

    if (digits) {
        charset += PASSWORD_SETS.digits;
    }

    if (symbols) {
        charset += PASSWORD_SETS.symbols;
    }

    if (excludeAmbiguous) {
        charset = charset.replace(AMBIGUOUS, '');
    }

    return [...new Set(charset)].join('');
}

export function passwordStrength(password) {
    if (!password) {
        return { label: '—', percent: 0, tone: 'text-slate-400' };
    }

    const pool = [/[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/]
        .map((pattern) => (pattern.test(password) ? 1 : 0))
        .reduce((total, flag) => total + flag, 0);

    const entropy = [...password].length * Math.log2(Math.max(pool * 20, 2));

    if (entropy < 40) {
        return { label: `弱（约 ${Math.round(entropy)} bit）`, percent: 30, tone: 'text-rose-500' };
    }

    if (entropy < 65) {
        return { label: `中（约 ${Math.round(entropy)} bit）`, percent: 60, tone: 'text-amber-500' };
    }

    if (entropy < 90) {
        return { label: `强（约 ${Math.round(entropy)} bit）`, percent: 85, tone: 'text-emerald-600' };
    }

    return { label: `非常强（约 ${Math.round(entropy)} bit）`, percent: 100, tone: 'text-emerald-600' };
}

export function shuffle(list) {
    const items = [...list];

    for (let index = items.length - 1; index > 0; index -= 1) {
        const swap = randomBytes(1)[0] % (index + 1);
        [items[index], items[swap]] = [items[swap], items[index]];
    }

    return items;
}

/**
 * 生成密码：保证每类被选中的字符至少出现一次。
 */
export function generatePasswords({
    length = 16,
    count = 5,
    lower = true,
    upper = true,
    digits = true,
    symbols = true,
    excludeAmbiguous = false,
} = {}) {
    const filter = (value) => (excludeAmbiguous ? value.replace(AMBIGUOUS, '') : value);
    const sets = [];

    if (lower) {
        sets.push(filter(PASSWORD_SETS.lower));
    }

    if (upper) {
        sets.push(filter(PASSWORD_SETS.upper));
    }

    if (digits) {
        sets.push(filter(PASSWORD_SETS.digits));
    }

    if (symbols) {
        sets.push(filter(PASSWORD_SETS.symbols));
    }

    if (sets.length === 0) {
        throw new Error('请至少选择一类字符');
    }

    const pool = [...new Set(sets.join(''))].join('');
    const size = Math.min(Math.max(Number(length) || 16, 4), 128);
    const total = Math.min(Math.max(Number(count) || 1, 1), 50);

    return Array.from({ length: total }, () => {
        const chars = sets.map((set) => randomString(1, set));
        chars.push(...randomString(Math.max(0, size - chars.length), pool).split(''));

        return shuffle(chars).join('');
    });
}

export function loremParagraphs(paragraphs = 3, wordsPerParagraph = 40) {
    const total = Math.min(Math.max(Number(paragraphs) || 1, 1), 20);
    const words = Math.min(Math.max(Number(wordsPerParagraph) || 40, 8), 200);

    return Array.from({ length: total }, () => {
        const sentences = [];
        let used = 0;

        while (used < words) {
            const length = Math.min(words - used, 8 + Math.floor(Math.random() * 7));
            const chunk = Array.from({ length }, () => LOREM_WORDS[Math.floor(Math.random() * LOREM_WORDS.length)]);
            chunk[0] = chunk[0].charAt(0).toUpperCase() + chunk[0].slice(1);
            sentences.push(`${chunk.join(' ')}.`);
            used += length;
        }

        return sentences.join(' ');
    }).join('\n\n');
}

export function chineseParagraphs(paragraphs = 3, sentencesPerParagraph = 4) {
    const total = Math.min(Math.max(Number(paragraphs) || 1, 1), 20);
    const sentences = Math.min(Math.max(Number(sentencesPerParagraph) || 4, 1), 12);

    return Array.from({ length: total }, () => {
        return Array.from(
            { length: sentences },
            () => CN_SENTENCES[Math.floor(Math.random() * CN_SENTENCES.length)],
        ).join('');
    }).join('\n\n');
}

export function convertBase(value, from, to) {
    const source = String(value ?? '').trim().toLowerCase().replace(/[\s_]/g, '');
    const fromBase = Number(from);
    const toBase = Number(to);

    if (![fromBase, toBase].every((base) => Number.isInteger(base) && base >= 2 && base <= 36)) {
        throw new Error('进制需要在 2 - 36 之间');
    }

    if (!source) {
        throw new Error('请输入需要转换的数值');
    }

    const negative = source.startsWith('-');
    const body = negative ? source.slice(1) : source;

    if (!body) {
        throw new Error('数值格式不正确');
    }

    const alphabet = DIGITS.slice(0, fromBase);
    let total = 0n;

    for (const char of body) {
        const index = alphabet.indexOf(char);

        if (index < 0) {
            throw new Error(`字符 “${char}” 不属于 ${fromBase} 进制`);
        }

        total = total * BigInt(fromBase) + BigInt(index);
    }

    return (negative ? '-' : '') + total.toString(toBase).toUpperCase();
}

export function hexToRgb(hex) {
    const source = String(hex ?? '').trim().replace(/^#/, '');

    if (![3, 6].includes(source.length) || !/^[0-9a-fA-F]+$/.test(source)) {
        return null;
    }

    const full = source.length === 3 ? [...source].map((char) => char + char).join('') : source;

    return {
        r: parseInt(full.slice(0, 2), 16),
        g: parseInt(full.slice(2, 4), 16),
        b: parseInt(full.slice(4, 6), 16),
    };
}

export function rgbToHex({ r, g, b }) {
    const toHex = (value) => Math.min(255, Math.max(0, Math.round(value))).toString(16).padStart(2, '0');

    return `#${toHex(r)}${toHex(g)}${toHex(b)}`;
}

export function rgbToHsl({ r, g, b }) {
    const red = r / 255;
    const green = g / 255;
    const blue = b / 255;
    const max = Math.max(red, green, blue);
    const min = Math.min(red, green, blue);
    const delta = max - min;

    let hue = 0;

    if (delta !== 0) {
        if (max === red) {
            hue = ((green - blue) / delta) % 6;
        } else if (max === green) {
            hue = (blue - red) / delta + 2;
        } else {
            hue = (red - green) / delta + 4;
        }
    }

    hue = Math.round(hue * 60);
    hue = hue < 0 ? hue + 360 : hue;

    const lightness = (max + min) / 2;
    const saturation = delta === 0 ? 0 : delta / (1 - Math.abs(2 * lightness - 1));

    return {
        h: hue,
        s: Math.round(saturation * 100),
        l: Math.round(lightness * 100),
    };
}

export function hslToRgb({ h, s, l }) {
    const hue = ((h % 360) + 360) % 360;
    const saturation = Math.min(Math.max(s, 0), 100) / 100;
    const lightness = Math.min(Math.max(l, 0), 100) / 100;

    const chroma = (1 - Math.abs(2 * lightness - 1)) * saturation;
    const second = chroma * (1 - Math.abs(((hue / 60) % 2) - 1));
    const match = lightness - chroma / 2;

    const [red, green, blue] = (() => {
        if (hue < 60) return [chroma, second, 0];
        if (hue < 120) return [second, chroma, 0];
        if (hue < 180) return [0, chroma, second];
        if (hue < 240) return [0, second, chroma];
        if (hue < 300) return [second, 0, chroma];

        return [chroma, 0, second];
    })();

    return {
        r: Math.round((red + match) * 255),
        g: Math.round((green + match) * 255),
        b: Math.round((blue + match) * 255),
    };
}

export function parseColor(input) {
    const source = String(input ?? '').trim().toLowerCase();

    if (!source) {
        throw new Error('请输入颜色值');
    }

    if (source.startsWith('#')) {
        const rgb = hexToRgb(source);

        if (!rgb) {
            throw new Error('十六进制颜色格式不正确');
        }

        return rgb;
    }

    const rgbMatch = /^rgba?\(([^)]+)\)$/.exec(source);

    if (rgbMatch) {
        const parts = rgbMatch[1].split(',').map((item) => Number.parseFloat(item));

        if (parts.length < 3 || parts.slice(0, 3).some((value) => Number.isNaN(value))) {
            throw new Error('rgb() 颜色格式不正确');
        }

        return { r: parts[0], g: parts[1], b: parts[2] };
    }

    const hslMatch = /^hsla?\(([^)]+)\)$/.exec(source);

    if (hslMatch) {
        const parts = hslMatch[1].split(',').map((item) => Number.parseFloat(item));

        if (parts.length < 3 || parts.slice(0, 3).some((value) => Number.isNaN(value))) {
            throw new Error('hsl() 颜色格式不正确');
        }

        return hslToRgb({ h: parts[0], s: parts[1], l: parts[2] });
    }

    const plain = source.split(',').map((item) => Number.parseFloat(item));

    if (plain.length === 3 && plain.every((value) => !Number.isNaN(value))) {
        return { r: plain[0], g: plain[1], b: plain[2] };
    }

    throw new Error('无法识别的颜色格式，支持 #hex、rgb() 与 hsl()');
}

export function describeColor(input) {
    const rgb = parseColor(input);
    const hex = rgbToHex(rgb);
    const hsl = rgbToHsl(rgb);

    return {
        hex,
        rgb: `rgb(${Math.round(rgb.r)}, ${Math.round(rgb.g)}, ${Math.round(rgb.b)})`,
        hsl: `hsl(${hsl.h}, ${hsl.s}%, ${hsl.l}%)`,
        values: rgb,
    };
}

export function toTimestamp(date, unit = 'second') {
    return unit === 'millisecond' ? date.getTime() : Math.floor(date.getTime() / 1000);
}

export function parseTimestamp(value, unit = 'second') {
    const source = String(value ?? '').trim();

    if (!/^-?\d+$/.test(source)) {
        throw new Error('时间戳应为纯数字');
    }

    const date = new Date(unit === 'millisecond' ? Number(source) : Number(source) * 1000);

    if (Number.isNaN(date.getTime())) {
        throw new Error('时间戳超出可表示范围');
    }

    return date;
}

export function formatDateTime(date, utc = false) {
    const pad = (value) => String(value).padStart(2, '0');
    const year = utc ? date.getUTCFullYear() : date.getFullYear();
    const month = utc ? date.getUTCMonth() + 1 : date.getMonth() + 1;
    const day = utc ? date.getUTCDate() : date.getDate();
    const hours = utc ? date.getUTCHours() : date.getHours();
    const minutes = utc ? date.getUTCMinutes() : date.getMinutes();
    const seconds = utc ? date.getUTCSeconds() : date.getSeconds();

    return `${year}-${pad(month)}-${pad(day)} ${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
}

export function relativeTime(date) {
    const diff = Date.now() - date.getTime();
    const absolute = Math.abs(diff);
    const units = [
        ['年', 31536000000],
        ['个月', 2592000000],
        ['天', 86400000],
        ['小时', 3600000],
        ['分钟', 60000],
        ['秒', 1000],
    ];

    for (const [label, milliseconds] of units) {
        if (absolute >= milliseconds) {
            return `${Math.floor(absolute / milliseconds)} ${label}${diff >= 0 ? '前' : '后'}`;
        }
    }

    return '刚刚';
}
