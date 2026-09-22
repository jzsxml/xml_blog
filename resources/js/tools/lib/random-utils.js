/**
 * 随机数工具：安全随机数生成、随机字符串与密码、各种 ID 生成、抽签与洗牌。
 * 全部基于 crypto.getRandomValues（CSPRNG），不使用 Math.random。
 */

const HEX = '0123456789abcdef';
const CROCKFORD = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

export const CHARSETS = {
    digits: '0123456789',
    lower: 'abcdefghijklmnopqrstuvwxyz',
    upper: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
    symbol: '!@#$%^&*()-_=+[]{}<>?/~',
    hex: HEX,
    base32: CROCKFORD,
};

export const AMBIGUOUS = /[Il1O0o]/g;

function randomBytes(length) {
    const bytes = new Uint8Array(length);
    crypto.getRandomValues(bytes);

    return bytes;
}

/**
 * 无偏随机整数 [0, maxExclusive)，使用拒绝采样避免取模偏差。
 */
export function secureRandomInt(maxExclusive) {
    if (! Number.isInteger(maxExclusive) || maxExclusive <= 0) {
        throw new Error('随机范围必须是大于 0 的整数');
    }

    if (maxExclusive <= 256) {
        const limit = 256 - (256 % maxExclusive);
        const bytes = randomBytes(1);

        while (bytes[0] >= limit) {
            crypto.getRandomValues(bytes);
        }

        return bytes[0] % maxExclusive;
    }

    const max = 2 ** 32;
    const limit = max - (max % maxExclusive);
    const view = new DataView(new ArrayBuffer(4));

    while (true) {
        const bytes = randomBytes(4);
        view.setUint8(0, bytes[0]);
        view.setUint8(1, bytes[1]);
        view.setUint8(2, bytes[2]);
        view.setUint8(3, bytes[3]);
        const value = view.getUint32(0);

        if (value < limit) {
            return value % maxExclusive;
        }
    }
}

export function randomIntBetween(min, max) {
    const low = Math.ceil(Number(min));
    const high = Math.floor(Number(max));

    if (! Number.isFinite(low) || ! Number.isFinite(high)) {
        throw new Error('请输入合法的整数范围');
    }

    if (low > high) {
        throw new Error('最小值不能大于最大值');
    }

    return low + secureRandomInt(high - low + 1);
}

/**
 * 批量生成随机数，可指定范围、数量、小数位、去重与排序。
 */
export function randomNumbers({ min = 0, max = 100, count = 10, decimals = 0, unique = false, sort = 'none' } = {}) {
    const total = Math.min(Math.max(Number(count) || 1, 1), 100000);
    const precision = Math.min(Math.max(Number(decimals) || 0, 0), 10);
    const low = Number(min);
    const high = Number(max);

    if (! Number.isFinite(low) || ! Number.isFinite(high)) {
        throw new Error('请输入合法的数值范围');
    }

    if (low > high) {
        throw new Error('最小值不能大于最大值');
    }

    if (unique && precision === 0) {
        const span = Math.floor(high) - Math.ceil(low) + 1;

        if (span < total) {
            throw new Error(`范围内只有 ${span} 个整数，无法生成 ${total} 个不重复的随机数`);
        }
    }

    const values = [];
    const seen = new Set();
    let guard = 0;

    while (values.length < total) {
        if (guard++ > total * 200) {
            throw new Error('去重条件下可用数值过少，请扩大范围或关闭去重');
        }

        let value;

        if (precision === 0) {
            value = randomIntBetween(Math.ceil(low), Math.floor(high));
        } else {
            const scale = 10 ** precision;
            value = randomIntBetween(Math.ceil(low * scale), Math.floor(high * scale)) / scale;
        }

        const key = String(value);

        if (unique && seen.has(key)) {
            continue;
        }

        seen.add(key);
        values.push(value);
    }

    if (sort === 'asc') {
        values.sort((a, b) => a - b);
    } else if (sort === 'desc') {
        values.sort((a, b) => b - a);
    }

    return values.map((value) => (precision === 0 ? String(value) : value.toFixed(precision)));
}

/**
 * 随机字符串 / 密码，支持自定义字符集与排除易混淆字符。
 */
export function randomString(length = 16, { sets = ['lower', 'upper', 'digits'], custom = '', excludeAmbiguous = false, requireEach = false } = {}) {
    const size = Math.min(Math.max(Number(length) || 8, 1), 4096);
    const pools = sets.map((key) => CHARSETS[key] ?? '').filter(Boolean);

    if (custom.trim()) {
        pools.push(custom.trim());
    }

    let charset = pools.join('');

    if (excludeAmbiguous) {
        charset = charset.replace(AMBIGUOUS, '');
    }

    charset = [...new Set(charset)].join('');

    if (! charset) {
        throw new Error('请至少选择一种字符类型');
    }

    if (requireEach && pools.length > size) {
        throw new Error('长度不足以让每种字符类型都至少出现一次');
    }

    const pick = (pool) => {
        const source = excludeAmbiguous ? pool.replace(AMBIGUOUS, '') : pool;

        return source[secureRandomInt(source.length)];
    };

    const chars = [];

    if (requireEach) {
        pools.forEach((pool) => {
            const source = excludeAmbiguous ? pool.replace(AMBIGUOUS, '') : pool;

            if (source) {
                chars.push(pick(source));
            }
        });
    }

    while (chars.length < size) {
        chars.push(pick(charset));
    }

    return shuffle(chars).join('');
}

/**
 * Fisher–Yates 洗牌（使用安全随机源）。
 */
export function shuffle(list) {
    const items = [...list];

    for (let index = items.length - 1; index > 0; index -= 1) {
        const target = secureRandomInt(index + 1);
        [items[index], items[target]] = [items[target], items[index]];
    }

    return items;
}

/**
 * 从列表中抽取若干个不重复元素。
 */
export function sample(list, count) {
    const items = [...list];
    const size = Math.min(Math.max(Number(count) || 1, 1), items.length);

    return shuffle(items).slice(0, size);
}

/* -------------------------------- ID 生成 -------------------------------- */

function hexString(bytes) {
    return [...bytes].map((byte) => HEX[byte >> 4] + HEX[byte & 15]).join('');
}

export function uuidV4({ upper = false, hyphens = true } = {}) {
    const bytes = randomBytes(16);
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = hexString(bytes);
    const value = hyphens
        ? `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`
        : hex;

    return upper ? value.toUpperCase() : value;
}

export function uuidV7({ upper = false } = {}) {
    const bytes = randomBytes(16);
    const timestamp = BigInt(Date.now());

    for (let index = 0; index < 6; index += 1) {
        bytes[index] = Number((timestamp >> BigInt(8 * (5 - index))) & 0xffn);
    }

    bytes[6] = (bytes[6] & 0x0f) | 0x70;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = hexString(bytes);
    const value = `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;

    return upper ? value.toUpperCase() : value;
}

/**
 * ULID：48 位毫秒时间戳 + 80 位随机数，Crockford Base32 编码，字典序即时间序。
 */
export function ulid() {
    const time = Date.now();
    let head = '';

    for (let index = 9; index >= 0; index -= 1) {
        head += CROCKFORD[Math.floor(time / 32 ** index) % 32];
    }

    const random = randomBytes(16);
    let tail = '';

    for (let index = 0; index < 16; index += 1) {
        tail += CROCKFORD[random[index] % 32];
    }

    return head + tail;
}

/**
 * NanoID：默认 21 位，URL 安全字母表。
 */
export function nanoid(size = 21, alphabet = 'useandom-26T198340PX75pxJACKVERYMINDBUSHWOLF_GQZbfghjklqvwyzrict') {
    const length = Math.min(Math.max(Number(size) || 21, 1), 255);
    let id = '';

    for (let index = 0; index < length; index += 1) {
        id += alphabet[secureRandomInt(alphabet.length)];
    }

    return id;
}

/**
 * MongoDB ObjectId 风格：4 字节时间 + 5 字节随机 + 3 字节计数。
 */
export function objectId() {
    const bytes = randomBytes(12);
    const time = Math.floor(Date.now() / 1000);

    bytes[0] = (time >> 24) & 0xff;
    bytes[1] = (time >> 16) & 0xff;
    bytes[2] = (time >> 8) & 0xff;
    bytes[3] = time & 0xff;

    return hexString(bytes);
}

/**
 * 短 ID：指定字母表与长度，适合邀请码、短链接后缀。
 */
export function shortId(size = 8, alphabet = '23456789abcdefghjkmnpqrstuvwxyz') {
    const length = Math.min(Math.max(Number(size) || 8, 1), 64);
    let id = '';

    for (let index = 0; index < length; index += 1) {
        id += alphabet[secureRandomInt(alphabet.length)];
    }

    return id;
}

/**
 * 掷骰子：count 个 sides 面骰子。
 */
export function rollDice({ count = 2, sides = 6 } = {}) {
    const total = Math.min(Math.max(Number(count) || 1, 1), 100);
    const faces = Math.min(Math.max(Number(sides) || 6, 2), 1000);
    const values = Array.from({ length: total }, () => randomIntBetween(1, faces));

    return {
        values,
        sum: values.reduce((acc, value) => acc + value, 0),
        average: values.reduce((acc, value) => acc + value, 0) / values.length,
    };
}

/**
 * 抽签：从候选名单中抽出 count 个（不重复），可保留候选项文本格式。
 */
export function drawLots(list, count) {
    const items = String(list ?? '')
        .split(/\r?\n/)
        .map((item) => item.trim())
        .filter(Boolean);

    if (items.length === 0) {
        throw new Error('请先输入候选名单，每行一个');
    }

    const size = Math.min(Math.max(Number(count) || 1, 1), items.length);

    return {
        winners: sample(items, size),
        total: items.length,
        size,
    };
}
