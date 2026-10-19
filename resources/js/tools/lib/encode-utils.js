import CryptoJS from 'crypto-js';
import { escapeString, unescapeString } from './json-utils.js';

const BASE64_PATTERN = /^[A-Za-z0-9+/=\s_-]*$/;
const HEX_PATTERN = /^[0-9a-fA-F\s]*$/;

function hexToBytes(hex) {
    return CryptoJS.enc.Hex.parse(hex.replace(/\s+/g, ''));
}

/**
 * 编码 / 解码操作集合，统一返回 { ok, value } 或 { ok: false, error }。
 */
export const CODECS = {
    'base64-encode': (text) => CryptoJS.enc.Base64.stringify(CryptoJS.enc.Utf8.parse(text)),
    'base64-decode': (text) => {
        const source = text.trim();

        if (!BASE64_PATTERN.test(source)) {
            throw new Error('包含 Base64 不允许的字符');
        }

        return CryptoJS.enc.Base64.parse(source).toString(CryptoJS.enc.Utf8);
    },
    'base64url-encode': (text) => {
        const base64 = CryptoJS.enc.Base64.stringify(CryptoJS.enc.Utf8.parse(text));

        return base64.replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    },
    'base64url-decode': (text) => {
        const padded = text.trim().replace(/-/g, '+').replace(/_/g, '/');

        return CryptoJS.enc.Base64.parse(padded).toString(CryptoJS.enc.Utf8);
    },
    'url-encode': (text) => encodeURIComponent(text),
    'url-decode': (text) => decodeURIComponent(text),
    'hex-encode': (text) => CryptoJS.enc.Hex.stringify(CryptoJS.enc.Utf8.parse(text)),
    'hex-decode': (text) => {
        const source = text.trim();

        if (!HEX_PATTERN.test(source) || source.replace(/\s+/g, '').length % 2 !== 0) {
            throw new Error('十六进制内容格式不正确（应为偶数个 0-9a-f 字符）');
        }

        return hexToBytes(source).toString(CryptoJS.enc.Utf8);
    },
    'unicode-encode': (text) => escapeString(text, true),
    'unicode-decode': (text) => {
        const result = unescapeString(text);

        if (!result.ok) {
            throw new Error(result.error);
        }

        return result.value;
    },
};

export const CODEC_OPTIONS = [
    ['base64-encode', 'Base64 编码'],
    ['base64-decode', 'Base64 解码'],
    ['base64url-encode', 'Base64 URL 安全编码'],
    ['base64url-decode', 'Base64 URL 安全解码'],
    ['url-encode', 'URL 编码'],
    ['url-decode', 'URL 解码'],
    ['hex-encode', '十六进制编码'],
    ['hex-decode', '十六进制解码'],
    ['unicode-encode', 'Unicode 转义'],
    ['unicode-decode', 'Unicode 还原'],
];

export const HASH_ALGORITHMS = ['MD5', 'SHA1', 'SHA256', 'SHA512', 'SHA3', 'RIPEMD160'];

/**
 * 计算哈希，可选 HMAC 密钥。
 */
export function hash(text, algorithm, key = '') {
    if (key) {
        const hmac = CryptoJS[`Hmac${algorithm}`];

        if (!hmac) {
            throw new Error(`不支持 HMAC-${algorithm}`);
        }

        return hmac(text, key).toString(CryptoJS.enc.Hex);
    }

    const fn = CryptoJS[algorithm];

    if (!fn) {
        throw new Error(`不支持算法 ${algorithm}`);
    }

    return fn(text).toString(CryptoJS.enc.Hex);
}

/* ---------------- 常见哈希格式（类 cmd5 速查） ---------------- */

const rotl = (value, shift) => ((value << shift) | (value >>> (32 - shift))) >>> 0;

const md4F = (x, y, z) => (x & y) | (~x & z);
const md4G = (x, y, z) => (x & y) | (x & z) | (y & z);
const md4H = (x, y, z) => x ^ y ^ z;

/**
 * MD4（RFC 1320）。crypto-js 只带了 MD5，而 NTLM 摘要正是「UTF-16LE 字节的 MD4」，
 * 为一个小算法再引一个依赖不划算，这里按规范实现一份。
 *
 * @param {Uint8Array} bytes
 * @returns {string} 小写十六进制
 */
function md4(bytes) {
    const length = bytes.length;
    const blocks = (((length + 8) >>> 6) + 1) * 64;
    const buffer = new Uint8Array(blocks);

    buffer.set(bytes);
    buffer[length] = 0x80;

    const view = new DataView(buffer.buffer);
    const bits = length * 8;

    view.setUint32(blocks - 8, bits >>> 0, true);
    view.setUint32(blocks - 4, Math.floor(bits / 0x100000000), true);

    let a0 = 0x67452301;
    let b0 = 0xefcdab89;
    let c0 = 0x98badcfe;
    let d0 = 0x10325476;

    const words = new Uint32Array(16);

    for (let offset = 0; offset < blocks; offset += 64) {
        for (let i = 0; i < 16; i++) {
            words[i] = view.getUint32(offset + i * 4, true);
        }

        let a = a0;
        let b = b0;
        let c = c0;
        let d = d0;

        // 第一轮：F，移位 3/7/11/19
        for (let i = 0; i < 16; i++) {
            const sum = (a + md4F(b, c, d) + words[i]) | 0;

            a = d;
            d = c;
            c = b;
            b = rotl(sum, [3, 7, 11, 19][i % 4]);
        }

        // 第二轮：G，加 0x5a827999，移位 3/5/9/13
        for (let i = 0; i < 16; i++) {
            const k = [0, 4, 8, 12, 1, 5, 9, 13, 2, 6, 10, 14, 3, 7, 11, 15][i];
            const sum = (a + md4G(b, c, d) + words[k] + 0x5a827999) | 0;

            a = d;
            d = c;
            c = b;
            b = rotl(sum, [3, 5, 9, 13][i % 4]);
        }

        // 第三轮：H，加 0x6ed9eba1，移位 3/9/11/15
        for (let i = 0; i < 16; i++) {
            const k = [0, 8, 4, 12, 2, 10, 6, 14, 1, 9, 5, 13, 3, 11, 7, 15][i];
            const sum = (a + md4H(b, c, d) + words[k] + 0x6ed9eba1) | 0;

            a = d;
            d = c;
            c = b;
            b = rotl(sum, [3, 9, 11, 15][i % 4]);
        }

        a0 = (a0 + a) | 0;
        b0 = (b0 + b) | 0;
        c0 = (c0 + c) | 0;
        d0 = (d0 + d) | 0;
    }

    return [a0, b0, c0, d0]
        .map((word) => {
            let hex = '';

            for (let i = 0; i < 4; i++) {
                hex += ((word >>> (i * 8)) & 0xff).toString(16).padStart(2, '0');
            }

            return hex;
        })
        .join('');
}

/** UTF-16LE 字节：NTLM 的输入编码 */
function utf16leBytes(text) {
    const bytes = new Uint8Array(text.length * 2);

    for (let i = 0; i < text.length; i++) {
        const code = text.charCodeAt(i);

        bytes[i * 2] = code & 0xff;
        bytes[i * 2 + 1] = code >>> 8;
    }

    return bytes;
}

const md5Hex = (text) => CryptoJS.MD5(text).toString(CryptoJS.enc.Hex);
const sha1Hex = (text) => CryptoJS.SHA1(text).toString(CryptoJS.enc.Hex);

/**
 * 常见哈希写法速查表（对齐 cmd5 的常见格式）。
 *
 * salt 为 true 的条目在没填盐值时返回空字符串，由界面提示「需填写盐值」。
 */
export const HASH_VARIANTS = [
    { label: 'MD5（32 位）', value: (text) => md5Hex(text) },
    { label: 'MD5（16 位）', value: (text) => md5Hex(text).slice(8, 24) },
    { label: 'MD5（32 位大写）', value: (text) => md5Hex(text).toUpperCase() },
    { label: 'MD5(MD5($pass))', value: (text) => md5Hex(md5Hex(text)) },
    { label: 'MD5(MD5($pass)) 16 位', value: (text) => md5Hex(md5Hex(text)).slice(8, 24) },
    { label: 'MD5(MD5(MD5($pass)))', value: (text) => md5Hex(md5Hex(md5Hex(text))) },
    { label: 'MD5(strtoupper(MD5($pass)))', value: (text) => md5Hex(md5Hex(text).toUpperCase()) },
    { label: 'MD5(substr(MD5($pass),0,8))', value: (text) => md5Hex(text).slice(0, 8) },
    { label: 'MD5($pass.$salt)', salt: true, value: (text, salt) => md5Hex(text + salt) },
    { label: 'MD5($salt.$pass)', salt: true, value: (text, salt) => md5Hex(salt + text) },
    { label: 'MD5($salt.$pass.$salt)', salt: true, value: (text, salt) => md5Hex(salt + text + salt) },
    { label: 'MD5(MD5($pass).$salt)', salt: true, value: (text, salt) => md5Hex(md5Hex(text) + salt) },
    { label: 'SHA1', value: (text) => sha1Hex(text) },
    { label: 'SHA1(SHA1($pass))', value: (text) => sha1Hex(sha1Hex(text)) },
    { label: 'SHA256', value: (text) => CryptoJS.SHA256(text).toString(CryptoJS.enc.Hex) },
    { label: 'SHA512', value: (text) => CryptoJS.SHA512(text).toString(CryptoJS.enc.Hex) },
    { label: 'RIPEMD160', value: (text) => CryptoJS.RIPEMD160(text).toString(CryptoJS.enc.Hex) },
    {
        label: 'MySQL PASSWORD()',
        value: (text) => `*${CryptoJS.SHA1(CryptoJS.SHA1(text)).toString(CryptoJS.enc.Hex).toUpperCase()}`,
    },
    { label: 'Shiro / Base64(MD5($pass))', value: (text) => CryptoJS.enc.Base64.stringify(CryptoJS.MD5(text)) },
    { label: 'Base64(SHA1($pass))', value: (text) => CryptoJS.enc.Base64.stringify(CryptoJS.SHA1(text)) },
    { label: 'NTLM（MD4 of UTF-16LE）', value: (text) => md4(utf16leBytes(text)) },
];

/**
 * 一次算出上表所有格式；缺盐值的条目返回空字符串。
 */
export function hashVariants(text, salt = '') {
    return HASH_VARIANTS.map((variant) => ({
        label: variant.label,
        value: variant.salt && !salt ? '' : variant.value(text, salt),
    }));
}

export function aesEncrypt(text, passphrase) {
    if (!passphrase) {
        throw new Error('请输入加密密码');
    }

    return CryptoJS.AES.encrypt(text, passphrase).toString();
}

export function aesDecrypt(cipher, passphrase) {
    if (!passphrase) {
        throw new Error('请输入解密密码');
    }

    const decrypted = CryptoJS.AES.decrypt(cipher.trim(), passphrase);
    const text = decrypted.toString(CryptoJS.enc.Utf8);

    if (!text) {
        throw new Error('解密失败：密码不正确，或密文格式不合法');
    }

    return text;
}
