/**
 * 数字工具：进制转换、IEEE 754 浮点、原码反码补码、chmod 权限、
 * 屏幕 PPI、大小端与二进制逆序、模幂计算、数字排序去重。
 * 除 IEEE 754 外全部使用 BigInt，整数位数不受 2^53 限制。
 */

export const BASE_OPTIONS = [
    [2, '二进制'],
    [8, '八进制'],
    [10, '十进制'],
    [16, '十六进制'],
    [36, '36 进制'],
];

const DIGITS = '0123456789abcdefghijklmnopqrstuvwxyz';

/**
 * 解析成 BigInt，支持正负号、空格、下划线逗号分隔与 0x / 0b / 0o 前缀。
 */
export function parseBigInt(input, from = 10) {
    const raw = String(input ?? '').trim().replace(/[\s_,]/g, '');

    if (! raw) {
        throw new Error('请输入需要转换的数值');
    }

    const base = Number(from);

    if (! Number.isInteger(base) || base < 2 || base > 36) {
        throw new Error('源进制需要在 2 - 36 之间');
    }

    let sign = 1n;
    let body = raw;

    if (body.startsWith('-')) {
        sign = -1n;
        body = body.slice(1);
    } else if (body.startsWith('+')) {
        body = body.slice(1);
    }

    if (base === 16 && /^0x/i.test(body)) {
        body = body.slice(2);
    } else if (base === 2 && /^0b/i.test(body)) {
        body = body.slice(2);
    } else if (base === 8 && /^0o/i.test(body)) {
        body = body.slice(2);
    }

    if (! body) {
        throw new Error('请输入需要转换的数值');
    }

    const invalid = body.match(/[^0-9a-z]/i);

    if (invalid) {
        throw new Error(`包含 ${base} 进制不允许的字符「${invalid[0]}」`);
    }

    const radix = BigInt(base);
    let result = 0n;

    for (const char of body.toLowerCase()) {
        const digit = DIGITS.indexOf(char);

        if (digit < 0 || digit >= base) {
            throw new Error(`字符「${char}」不是有效的 ${base} 进制数字`);
        }

        result = result * radix + BigInt(digit);
    }

    return result * sign;
}

/**
 * BigInt → 任意进制字符串（16 进制输出大写，负数带负号）。
 */
export function toBase(value, base = 10) {
    const big = typeof value === 'bigint' ? value : BigInt(value);
    const radix = BigInt(base);
    const negative = big < 0n;
    let rest = negative ? -big : big;

    if (rest === 0n) {
        return '0';
    }

    let text = '';

    while (rest > 0n) {
        text = DIGITS[Number(rest % radix)] + text;
        rest /= radix;
    }

    text = base === 16 ? text.toUpperCase() : text;

    return (negative ? '-' : '') + text;
}

/**
 * 同一个值的常用进制写法，用于一次展示全部结果。
 */
export function describeBases(input, from = 10) {
    const big = parseBigInt(input, from);

    return BASE_OPTIONS.map(([base, label]) => {
        const value = toBase(big, base);

        return { base, label, value, digits: value.replace('-', '').length };
    });
}

/**
 * 二进制按位分组（便于阅读，例如 1111 0000）。
 */
export function groupBinary(binary, size = 4) {
    const negative = binary.startsWith('-');
    const body = negative ? binary.slice(1) : binary;
    const groups = body.match(new RegExp(`.{1,${size}}`, 'g')) ?? [];

    return (negative ? '-' : '') + groups.join(' ');
}

/* ------------------------------ IEEE 754 ------------------------------ */

const IEEE_LAYOUT = {
    32: { exponent: 8, mantissa: 23, bias: 127 },
    64: { exponent: 11, mantissa: 52, bias: 1023 },
};

function uintToBinary(value, bits) {
    return value.toString(2).padStart(bits, '0');
}

/**
 * 十进制浮点数 ↔ 二进制位布局。
 */
export function floatToIeee(input, bits = 32) {
    const text = String(input ?? '').trim();

    if (! text) {
        throw new Error('请输入十进制浮点数，例如 0.1 或 -3.5');
    }

    const value = Number(text);

    if (Number.isNaN(value)) {
        throw new Error('请输入合法的浮点数（支持 1、-3.5、1e-3、Infinity、NaN）');
    }

    const size = bits === 64 ? 8 : 4;
    const view = new DataView(new ArrayBuffer(size));

    if (size === 4) {
        view.setFloat32(0, value);
    } else {
        view.setFloat64(0, value);
    }

    const raw = size === 4 ? BigInt(view.getUint32(0)) : view.getBigUint64(0);
    const layout = IEEE_LAYOUT[bits] ?? IEEE_LAYOUT[32];
    const binary = uintToBinary(raw, bits);
    const sign = binary.slice(0, 1);
    const exponent = binary.slice(1, 1 + layout.exponent);
    const mantissa = binary.slice(1 + layout.exponent);
    const exponentValue = parseInt(exponent, 2);
    const hex = `0x${raw.toString(16).toUpperCase().padStart(bits / 4, '0')}`;

    return {
        bits,
        value,
        raw,
        hex,
        binary,
        sign,
        exponent,
        mantissa,
        exponentValue,
        unbiased: exponentValue === 0 ? 1 - layout.bias : exponentValue - layout.bias,
        kind: describeFloatKind(exponentValue, mantissa, layout),
        precise: size === 4 ? Math.fround(value) === value : true,
    };
}

function describeFloatKind(exponentValue, mantissa, layout) {
    const max = (1 << layout.exponent) - 1;

    if (exponentValue === max) {
        return mantissa.includes('1') ? 'NaN（非数）' : 'Infinity（无穷大）';
    }

    if (exponentValue === 0) {
        return mantissa.includes('1') ? '非规格化数（subnormal）' : '零（±0）';
    }

    return '规格化数（normal）';
}

/**
 * 二进制位布局 → 十进制浮点数，输入支持 0x 十六进制、二进制串或空格分隔的位串。
 */
export function ieeeToFloat(input, bits = 32) {
    const raw = String(input ?? '').trim().replace(/[\s_]/g, '');

    if (! raw) {
        throw new Error('请输入十六进制（0x3DCCCCCD）或二进制位串');
    }

    let value;

    if (/^0x[0-9a-f]+$/i.test(raw)) {
        value = BigInt(raw);
    } else if (/^[01]+$/.test(raw)) {
        if (raw.length > bits) {
            throw new Error(`二进制位串为 ${raw.length} 位，超过 ${bits} 位的长度，请切换位宽或修正输入`);
        }

        value = BigInt(`0b${raw}`);
    } else {
        throw new Error('只支持 0x 开头的十六进制或 01 组成的二进制位串');
    }

    const size = bits === 64 ? 8 : 4;
    const view = new DataView(new ArrayBuffer(size));

    if (size === 4) {
        view.setUint32(0, Number(value));
    } else {
        view.setBigUint64(0, value);
    }

    const result = size === 4 ? view.getFloat32(0) : view.getFloat64(0);

    return {
        value: result,
        text: Number.isFinite(result) ? String(result) : String(result),
        exact: size === 4 ? Math.fround(result) === result : true,
    };
}

/* --------------------------- 原码 / 反码 / 补码 --------------------------- */

export const BIT_WIDTHS = [8, 16, 32, 64];

/**
 * 十进制整数 → 指定位宽的原码、反码、补码。
 */
export function complements(input, bits = 8) {
    const width = Number(bits);
    const value = parseBigInt(input, 10);
    const min = -(2n ** BigInt(width - 1));
    const max = 2n ** BigInt(width - 1) - 1n;

    if (value < min || value > max) {
        throw new Error(`超出 ${width} 位有符号整数范围（${min} ~ ${max}），请加宽位宽或修正数值`);
    }

    const negative = value < 0n;
    const magnitude = negative ? -value : value;
    const signBit = negative ? '1' : '0';
    const body = uintToBinary(magnitude, width - 1);
    const source = signBit + body;

    let ones;
    let twos;

    if (negative) {
        ones = '1' + body.split('').map((bit) => (bit === '1' ? '0' : '1')).join('');
        twos = uintToBinary((BigInt(`0b${ones}`) + 1n) & ((1n << BigInt(width)) - 1n), width);
    } else {
        ones = source;
        twos = source;
    }

    return {
        bits: width,
        value,
        source,
        ones,
        twos,
        unsigned: negative ? BigInt(`0b${twos}`) : value,
        range: `${min} ~ ${max}`,
    };
}

/* ------------------------------- chmod ------------------------------- */

const PERMISSION_LABELS = {
    r: '读取（read）',
    w: '写入（write）',
    x: '执行 / 进入目录（execute）',
    s: 'SUID / SGID',
    t: 'Sticky 位',
};

export function permissionText(symbolic) {
    const map = {
        r: '读取',
        w: '写入',
        x: '执行',
        s: 'SUID / SGID',
        t: 'Sticky',
        '-': '无权限',
    };

    return [...symbolic].map((char) => map[char] ?? char).join('、');
}

/**
 * 八进制权限（755 / 0644 / 4755）→ 符号表示与逐位说明。
 */
export function chmodFromOctal(input) {
    const raw = String(input ?? '').trim().replace(/^0o/i, '').replace(/^0+(?=\d)/, '');

    if (! /^[0-7]{1,4}$/.test(raw)) {
        throw new Error('请输入 1 - 4 位八进制权限，例如 755、644、4755');
    }

    const digits = [...raw].map(Number);
    const padded = digits.length === 4 ? digits : [0, ...digits];
    const [special, user, group, other] = padded;
    const specialBits = { 4: 's', 2: 's', 1: 't' };
    const build = (value, withSpecial, owner) => {
        const read = value & 4 ? 'r' : '-';
        const write = value & 2 ? 'w' : '-';
        let execute = value & 1 ? 'x' : '-';

        if (withSpecial) {
            execute = value & 1 ? (owner === 'other' ? 't' : 's') : owner === 'other' ? 'T' : 'S';
        }

        return read + write + execute;
    };

    const flags = {
        user: Boolean(special & 4),
        group: Boolean(special & 2),
        other: Boolean(special & 1),
    };

    const symbolic = `-${build(user, flags.user, 'user')}${build(group, flags.group, 'group')}${build(other, flags.other, 'other')}`;
    const items = [];

    if (special) {
        items.push({
            who: '特殊位',
            symbol: [...Object.entries(flags)].filter(([, on]) => on).map(([key]) => specialBits[{ user: 4, group: 2, other: 1 }[key]]).join('') || '-',
            desc: [
                flags.user ? 'SUID：以文件所有者身份执行' : null,
                flags.group ? 'SGID：以文件所属组身份执行' : null,
                flags.other ? 'Sticky：仅本人可删除目录内文件' : null,
            ].filter(Boolean).join('；') || '没有设置特殊位',
        });
    }

    [['所有者', user, '-'], ['所属组', group, '-'], ['其他用户', other, '-']].forEach(([label, value]) => {
        items.push({
            who: label,
            symbol: build(value, false, 'user'),
            desc: `${value} = ${permissionText(build(value, false, 'user'))}`,
        });
    });

    return {
        octal: padded.join(''),
        short: String(parseInt(padded.join(''), 8)),
        symbolic,
        command: `chmod ${raw} 文件名`,
        items,
        special: special
            ? [flags.user ? 'SUID' : null, flags.group ? 'SGID' : null, flags.other ? 'Sticky' : null].filter(Boolean).join(' + ')
            : '无',
    };
}

/**
 * 符号表示（rwxr-xr-x / -rwxr-xr-x）→ 八进制。
 */
export function chmodFromSymbolic(input) {
    const raw = String(input ?? '').trim();
    const body = raw.startsWith('-') || raw.startsWith('d') || raw.startsWith('l') ? raw.slice(1) : raw;

    if (! /^[rwxstST-]{9}$/.test(body)) {
        throw new Error('请输入 9 位符号权限，例如 rwxr-xr-x 或 -rwxr-xr-x');
    }

    const [user, group, other] = [body.slice(0, 3), body.slice(3, 6), body.slice(6, 9)];
    const toDigit = (chunk, isOther) => {
        let value = 0;

        if (chunk[0] === 'r') value += 4;
        if (chunk[1] === 'w') value += 2;
        if (chunk[2] === 'x') value += 1;
        if (chunk[2] === 's' || chunk[2] === 'S') value += 1;
        if (isOther && (chunk[2] === 't' || chunk[2] === 'T')) value += 1;

        return value;
    };

    let special = 0;
    if (/[sS]/.test(user)) special += 4;
    if (/[sS]/.test(group)) special += 2;
    if (/[tT]/.test(other)) special += 1;

    const octal = `${special}${toDigit(user, false)}${toDigit(group, false)}${toDigit(other, true)}`;

    return { octal, normalized: octal.replace(/^0(?=\d{3}$)/, ''), symbolic: `${special ? 's' : '-'}${body}` };
}

/* ------------------------------- 屏幕 PPI ------------------------------- */

function gcd(a, b) {
    return b === 0 ? a : gcd(b, a % b);
}

/**
 * 屏幕像素密度：像素尺寸 + 对角线英寸 → PPI、点距与宽高比。
 */
export function screenPpi({ width, height, diagonal }) {
    const w = Number(width);
    const h = Number(height);
    const inch = Number(diagonal);

    if (! Number.isFinite(w) || ! Number.isFinite(h) || w <= 0 || h <= 0) {
        throw new Error('请输入正确的分辨率像素值');
    }

    if (! Number.isFinite(inch) || inch <= 0) {
        throw new Error('请输入正确的屏幕尺寸（英寸）');
    }

    const diagonalPx = Math.sqrt(w ** 2 + h ** 2);
    const ppi = diagonalPx / inch;
    const divisor = gcd(Math.round(w), Math.round(h));

    return {
        ppi,
        dotPitch: 25.4 / ppi,
        diagonalPx,
        ratio: `${Math.round(w / divisor)}:${Math.round(h / divisor)}`,
        megapixels: (w * h) / 1e6,
        physical: {
            width: (w / ppi).toFixed(2),
            height: (h / ppi).toFixed(2),
        },
    };
}

/* ---------------------------- 字节与位运算 ---------------------------- */

/**
 * 十六进制串（或十进制串）按单位字节数做大小端转换。
 */
export function endianSwap(input, { base = 16, unit = 1 } = {}) {
    const raw = String(input ?? '').trim().replace(/[\s_,]/g, '').replace(/^0x/i, '');

    if (! raw) {
        throw new Error('请输入需要转换的十六进制内容');
    }

    if (base === 16 && ! /^[0-9a-f]+$/i.test(raw)) {
        throw new Error('十六进制内容只能包含 0-9、a-f');
    }

    let hex = raw;

    if (base === 10) {
        let value;

        try {
            value = BigInt(raw);
        } catch {
            throw new Error('请输入合法的十进制整数');
        }

        if (value < 0n) {
            throw new Error('暂不支持负数的大小端转换，请使用原反补码工具');
        }

        hex = value.toString(16);
    }

    if (hex.length % 2 !== 0) {
        hex = `0${hex}`;
    }

    const bytes = hex.match(/.{2}/g) ?? [];
    const groups = [];

    for (let index = 0; index < bytes.length; index += unit) {
        groups.push(bytes.slice(index, index + unit));
    }

    const swapped = groups.map((group) => group.slice().reverse().join('')).reverse().join('');
    const byteReversed = bytes.slice().reverse().join('');
    const format = (text) => (text.match(/.{1,2}/g) ?? []).join(' ').toUpperCase();

    return {
        bytes: format(hex),
        byteCount: bytes.length,
        unit,
        bigEndian: format(hex),
        littleEndian: format(byteReversed),
        unitSwapped: format(swapped),
    };
}

/**
 * 二进制按位逆序，例如 1000 0001 → 1000 0001（8 位）与 1000 0001 → 1000 0001。
 */
export function binaryReverse(input, bits = 8) {
    const raw = String(input ?? '').trim().replace(/[\s_]/g, '');
    const width = Number(bits) > 0 ? Number(bits) : 8;

    if (! /^[01]+$/.test(raw)) {
        throw new Error('请输入只包含 0 和 1 的二进制串');
    }

    const padded = raw.padStart(width, '0');
    const reversed = [...padded].reverse().join('');
    const bytes = (reversed.match(/.{1,8}/g) ?? []).join(' ');
    const value = BigInt(`0b${padded}`);

    return {
        bits: width,
        source: padded.match(/.{1,4}/g).join(' '),
        reversed: reversed.match(/.{1,4}/g).join(' '),
        bytes,
        decimal: value.toString(),
        reversedDecimal: BigInt(`0b${reversed}`).toString(),
        hex: `0x${value.toString(16).toUpperCase()}`,
        reversedHex: `0x${BigInt(`0b${reversed}`).toString(16).toUpperCase()}`,
        onesCount: [...padded].filter((bit) => bit === '1').length,
    };
}

/**
 * 模幂：(base ** exponent) mod modulus，指数可以是超大整数。
 */
export function modPow(baseInput, exponentInput, modulusInput) {
    const base = parseBigInt(baseInput, 10);
    const exponent = parseBigInt(exponentInput, 10);
    const modulus = parseBigInt(modulusInput, 10);

    if (modulus === 0n) {
        throw new Error('模数不能为 0');
    }

    if (exponent < 0n) {
        throw new Error('指数需要是非负整数');
    }

    const mod = modulus < 0n ? -modulus : modulus;
    let result = 1n;
    let factor = ((base % mod) + mod) % mod;
    let power = exponent;

    while (power > 0n) {
        if (power & 1n) {
            result = (result * factor) % mod;
        }

        factor = (factor * factor) % mod;
        power >>= 1n;
    }

    return {
        value: result,
        result: result.toString(),
        base: base.toString(),
        exponent: exponent.toString(),
        modulus: modulus.toString(),
    };
}

/* ------------------------------ 数字排序 ------------------------------ */

/**
 * 逐行数字的排序、去重与统计。
 */
export function processNumberList(text, { desc = false, unique = false, numeric = true, trim = true } = {}) {
    let items = String(text ?? '').split(/\r?\n/);

    if (trim) {
        items = items.map((item) => item.trim()).filter((item) => item !== '');
    }

    if (numeric) {
        items.sort((a, b) => {
            const left = Number(a);
            const right = Number(b);
            const leftOk = Number.isFinite(left);
            const rightOk = Number.isFinite(right);

            if (leftOk && rightOk) {
                return left - right;
            }

            if (leftOk !== rightOk) {
                return leftOk ? -1 : 1;
            }

            return a.localeCompare(b, 'zh-Hans-CN');
        });
    } else {
        items.sort((a, b) => a.localeCompare(b, 'zh-Hans-CN'));
    }

    if (desc) {
        items.reverse();
    }

    const total = items.length;
    const uniqueCount = new Set(items).size;

    if (unique) {
        items = [...new Set(items)];
    }

    const numbers = items.map(Number).filter((value) => Number.isFinite(value));
    const sum = numbers.reduce((acc, value) => acc + value, 0);

    return {
        lines: items,
        text: items.join('\n'),
        count: items.length,
        removed: total - items.length,
        duplicates: total - uniqueCount,
        stats: numbers.length
            ? {
                count: numbers.length,
                min: Math.min(...numbers),
                max: Math.max(...numbers),
                sum,
                average: sum / numbers.length,
                median: (() => {
                    const sorted = [...numbers].sort((a, b) => a - b);
                    const middle = Math.floor(sorted.length / 2);

                    return sorted.length % 2 ? sorted[middle] : (sorted[middle - 1] + sorted[middle]) / 2;
                })(),
            }
            : null,
    };
}

/**
 * 统计重复行，按出现次数排序。
 */
export function countDuplicates(text, { ignoreCase = false, trim = true } = {}) {
    const counter = new Map();

    String(text ?? '').split(/\r?\n/).forEach((line) => {
        const key = trim ? line.trim() : line;

        if (! key) {
            return;
        }

        const normalized = ignoreCase ? key.toLowerCase() : key;
        const entry = counter.get(normalized) ?? { value: key, count: 0 };
        entry.count += 1;
        counter.set(normalized, entry);
    });

    const rows = [...counter.values()].sort((a, b) => b.count - a.count || a.value.localeCompare(b.value, 'zh-Hans-CN'));

    return {
        rows,
        total: rows.reduce((sum, row) => sum + row.count, 0),
        unique: rows.length,
        duplicated: rows.filter((row) => row.count > 1).length,
        text: rows.map((row) => `${row.count} 次  ${row.value}`).join('\n'),
    };
}

export { PERMISSION_LABELS };
