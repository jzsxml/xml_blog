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
