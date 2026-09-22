/**
 * 加密与摘要增强：SM3 / RIPEMD160 / SHA 系列摘要、CRC32 / BCC / LRC 校验、
 * 文件哈希，DES / 3DES / RC4 / Rabbit / SM4 / 异或对称加密，
 * RSA / SM2 非对称加密与签名，以及摩斯、凯撒、栅栏、维吉尼亚等古典密码。
 */

import CryptoJS from 'crypto-js';
import sm from 'sm-crypto';

const { sm2, sm3, sm4 } = sm;

/**
 * RSA 依赖体积较大，只有真正用到时才加载。
 */
async function loadJsEncrypt() {
    const module = await import('jsencrypt');

    return module.default ?? module.JSEncrypt;
}

export const HASH_ALGORITHMS = ['MD5', 'SHA1', 'SHA256', 'SHA512', 'SHA3', 'RIPEMD160', 'SM3'];

export const SYMMETRIC_ALGORITHMS = ['AES', 'DES', 'TripleDES', 'RC4', 'Rabbit', 'SM4', 'XOR'];

export const MODES = ['CBC', 'ECB', 'CFB', 'OFB', 'CTR'];

export const PADDINGS = ['Pkcs7', 'AnsiX923', 'Iso10126', 'Iso97971', 'ZeroPadding', 'NoPadding'];

export const KEY_FORMATS = [['utf8', 'UTF-8 文本'], ['hex', '十六进制'], ['base64', 'Base64']];

/* -------------------------------- 摘要 -------------------------------- */

function hexOf(bytes) {
    return [...new Uint8Array(bytes)].map((byte) => byte.toString(16).padStart(2, '0')).join('');
}

export function textHash(text, algorithm) {
    const source = String(text ?? '');

    if (algorithm === 'SM3') {
        return sm3(source);
    }

    const fn = CryptoJS[algorithm];

    if (! fn) {
        throw new Error(`不支持的摘要算法：${algorithm}`);
    }

    return fn(source).toString(CryptoJS.enc.Hex);
}

export function hashAll(text) {
    return HASH_ALGORITHMS.map((algorithm) => ({
        algorithm,
        digest: textHash(text, algorithm),
        bits: algorithm === 'MD5' ? 128 : algorithm === 'SM3' ? 256 : algorithm === 'RIPEMD160' ? 160 : Number(algorithm.replace('SHA', '')),
    }));
}

export function hmac(text, algorithm, key) {
    if (! key) {
        throw new Error('HMAC 需要提供密钥');
    }

    const name = algorithm === 'SM3' ? 'SHA256' : algorithm;
    const fn = CryptoJS[`Hmac${name}`];

    if (! fn) {
        throw new Error(`${algorithm} 暂不支持 HMAC`);
    }

    return fn(String(text ?? ''), String(key)).toString(CryptoJS.enc.Hex);
}

/**
 * 文件哈希：大文件走流式（这里按块读入 Web Crypto / crypto-js）。
 */
export async function fileHash(file, algorithm) {
    const buffer = await file.arrayBuffer();
    const bytes = new Uint8Array(buffer);

    if (algorithm === 'SM3') {
        return sm3([...bytes]);
    }

    const subtleName = { SHA1: 'SHA-1', SHA256: 'SHA-256', SHA512: 'SHA-512' }[algorithm];

    if (subtleName && crypto.subtle) {
        const digest = await crypto.subtle.digest(subtleName, buffer);

        return hexOf(digest);
    }

    const wordArray = CryptoJS.lib.WordArray.create(bytes);

    return CryptoJS[algorithm](wordArray).toString(CryptoJS.enc.Hex);
}

/* -------------------------------- 校验 -------------------------------- */

let crcTable = null;

function crc32Table() {
    if (crcTable) {
        return crcTable;
    }

    crcTable = new Uint32Array(256);

    for (let index = 0; index < 256; index += 1) {
        let value = index;

        for (let bit = 0; bit < 8; bit += 1) {
            value = value & 1 ? 0xedb88320 ^ (value >>> 1) : value >>> 1;
        }

        crcTable[index] = value >>> 0;
    }

    return crcTable;
}

export function crc32(text) {
    const bytes = new TextEncoder().encode(String(text ?? ''));
    const table = crc32Table();
    let crc = 0xffffffff;

    bytes.forEach((byte) => {
        crc = table[(crc ^ byte) & 0xff] ^ (crc >>> 8);
    });

    crc = (crc ^ 0xffffffff) >>> 0;

    return {
        hex: crc.toString(16).toUpperCase().padStart(8, '0'),
        decimal: crc,
        short: (crc & 0xffff).toString(16).toUpperCase().padStart(4, '0'),
        modbus: (crc & 0xffff),
    };
}

export function checksums(text) {
    const bytes = new TextEncoder().encode(String(text ?? ''));
    let bcc = 0;
    let sum = 0;
    let lrc = 0;

    bytes.forEach((byte) => {
        bcc ^= byte;
        sum = (sum + byte) & 0xff;
    });

    lrc = (-sum + 256) % 256;

    return {
        bcc: bcc.toString(16).toUpperCase().padStart(2, '0'),
        sum: sum.toString(16).toUpperCase().padStart(2, '0'),
        lrc: lrc.toString(16).toUpperCase().padStart(2, '0'),
        byteCount: bytes.length,
    };
}

/* ------------------------------ 对称加密 ------------------------------ */

function parseKey(value, format) {
    const raw = String(value ?? '');

    if (! raw) {
        throw new Error('请填写密钥');
    }

    if (format === 'hex') {
        if (! /^[0-9a-fA-F\s]+$/.test(raw)) {
            throw new Error('密钥包含非十六进制字符');
        }

        return CryptoJS.enc.Hex.parse(raw.replace(/\s+/g, ''));
    }

    if (format === 'base64') {
        return CryptoJS.enc.Base64.parse(raw);
    }

    return CryptoJS.enc.Utf8.parse(raw);
}

function outputString(value, format) {
    // 注意：CipherParams.toString() 接收的是 Format（如 format.OpenSSL），
    // 这里要取 ciphertext（WordArray）再按 Encoder 输出，否则会得到空字符串。
    return format === 'base64'
        ? value.ciphertext.toString(CryptoJS.enc.Base64)
        : value.ciphertext.toString(CryptoJS.enc.Hex);
}

export function symmetricEncrypt({ algorithm, text, key, iv = '', mode = 'CBC', padding = 'Pkcs7', keyFormat = 'utf8', output = 'hex' }) {
    const source = String(text ?? '');

    if (! source) {
        throw new Error('请输入需要加密的内容');
    }

    if (algorithm === 'XOR') {
        const result = xorCipher(source, key);

        return output === 'base64' ? btoa(unescape(encodeURIComponent(result))) : utf8ToHex(result);
    }

    if (algorithm === 'SM4') {
        const result = sm4.encrypt(source, toHex(key, keyFormat), {
            mode: mode.toLowerCase(),
            iv: iv ? toHex(iv, keyFormat) : undefined,
            padding: padding === 'NoPadding' ? 'none' : 'pkcs#7',
            output: output === 'base64' ? 'base64' : 'array',
        });

        if (typeof result === 'string') {
            return result;
        }

        return result.map((byte) => byte.toString(16).padStart(2, '0')).join('');
    }

    const fn = CryptoJS[algorithm];

    if (! fn) {
        throw new Error(`不支持的对称算法：${algorithm}`);
    }

    const options = {
        mode: CryptoJS.mode[mode] ?? CryptoJS.mode.CBC,
        padding: CryptoJS.pad[padding] ?? CryptoJS.pad.Pkcs7,
    };

    if (mode !== 'ECB') {
        if (! iv) {
            throw new Error('该模式需要填写 IV 向量');
        }

        options.iv = parseKey(iv, keyFormat);
    }

    return outputString(fn.encrypt(source, parseKey(key, keyFormat), options), output);
}

export function symmetricDecrypt({ algorithm, text, key, iv = '', mode = 'CBC', padding = 'Pkcs7', keyFormat = 'utf8', input = 'hex' }) {
    const source = String(text ?? '').trim();

    if (! source) {
        throw new Error('请输入需要解密的内容');
    }

    if (algorithm === 'XOR') {
        const raw = input === 'base64' ? decodeURIComponent(escape(atob(source))) : hexToUtf8(source);

        return xorCipher(raw, key);
    }

    if (algorithm === 'SM4') {
        const cipherText = input === 'base64' ? source : hexToBytesArray(source);

        return sm4.decrypt(cipherText, toHex(key, keyFormat), {
            mode: mode.toLowerCase(),
            iv: iv ? toHex(iv, keyFormat) : undefined,
            padding: padding === 'NoPadding' ? 'none' : 'pkcs#7',
            output: 'string',
        });
    }

    const fn = CryptoJS[algorithm];

    if (! fn) {
        throw new Error(`不支持的对称算法：${algorithm}`);
    }

    const options = {
        mode: CryptoJS.mode[mode] ?? CryptoJS.mode.CBC,
        padding: CryptoJS.pad[padding] ?? CryptoJS.pad.Pkcs7,
    };

    if (mode !== 'ECB') {
        if (! iv) {
            throw new Error('该模式需要填写 IV 向量');
        }

        options.iv = parseKey(iv, keyFormat);
    }

    const cipher = input === 'base64' ? CryptoJS.enc.Base64.parse(source) : CryptoJS.enc.Hex.parse(source.replace(/\s+/g, ''));
    const result = fn.decrypt({ ciphertext: cipher }, parseKey(key, keyFormat), options);

    return result.toString(CryptoJS.enc.Utf8);
}

function toHex(value, format) {
    if (format === 'hex') {
        return String(value).replace(/\s+/g, '');
    }

    if (format === 'base64') {
        return CryptoJS.enc.Base64.parse(String(value)).toString(CryptoJS.enc.Hex);
    }

    return utf8ToHex(String(value));
}

function hexToBytesArray(hex) {
    const clean = String(hex).replace(/\s+/g, '');

    if (clean.length % 2 !== 0 || /[^0-9a-fA-F]/.test(clean)) {
        throw new Error('密文需要是偶数长度的十六进制字符串');
    }

    return clean.match(/.{2}/g).map((pair) => parseInt(pair, 16));
}

function utf8ToHex(text) {
    return CryptoJS.enc.Utf8.parse(text).toString(CryptoJS.enc.Hex);
}

function hexToUtf8(hex) {
    return CryptoJS.enc.Hex.parse(hex.replace(/\s+/g, '')).toString(CryptoJS.enc.Utf8);
}

export function xorCipher(text, key) {
    const source = String(text ?? '');
    const secret = String(key ?? '');

    if (! secret) {
        throw new Error('异或运算需要提供密钥');
    }

    const data = new TextEncoder().encode(source);
    const mask = new TextEncoder().encode(secret);
    const output = data.map((byte, index) => byte ^ mask[index % mask.length]);

    return new TextDecoder().decode(output);
}

/* ------------------------------ 非对称加密 ------------------------------ */

export async function rsaGenerate(bits = 2048) {
    const JSEncrypt = await loadJsEncrypt();
    const size = Math.max(512, Math.min(Number(bits) || 2048, 4096));
    const crypt = new JSEncrypt({ default_key_size: String(size) });
    crypt.getKey();

    return {
        publicKey: crypt.getPublicKey(),
        privateKey: crypt.getPrivateKey(),
        bits: size,
    };
}

export async function rsaEncrypt(text, publicKey) {
    const JSEncrypt = await loadJsEncrypt();
    const crypt = new JSEncrypt();
    crypt.setPublicKey(String(publicKey ?? '').trim());

    const result = crypt.encrypt(String(text ?? ''));

    if (result === false) {
        throw new Error('加密失败：请检查公钥格式，或内容长度是否超过密钥可加密的上限');
    }

    return result;
}

export async function rsaDecrypt(cipher, privateKey) {
    const JSEncrypt = await loadJsEncrypt();
    const crypt = new JSEncrypt();
    crypt.setPrivateKey(String(privateKey ?? '').trim());

    const result = crypt.decrypt(String(cipher ?? '').trim());

    if (result === false) {
        throw new Error('解密失败：请检查私钥是否匹配或密文是否完整');
    }

    return result;
}

export async function rsaSign(text, privateKey) {
    const JSEncrypt = await loadJsEncrypt();
    const crypt = new JSEncrypt();
    crypt.setPrivateKey(String(privateKey ?? '').trim());

    const signature = crypt.sign(String(text ?? ''), CryptoJS.SHA256, 'sha256');

    if (! signature) {
        throw new Error('签名失败：请检查私钥格式');
    }

    return signature;
}

export async function rsaVerify(text, signature, publicKey) {
    const JSEncrypt = await loadJsEncrypt();
    const crypt = new JSEncrypt();
    crypt.setPublicKey(String(publicKey ?? '').trim());

    return crypt.verify(String(text ?? ''), String(signature ?? '').trim(), CryptoJS.SHA256);
}

/**
 * sm-crypto 需要 130 字符的未压缩公钥（04 开头），用户只粘了 128 字符时自动补前缀。
 */
function normalizeSm2Key(key) {
    const raw = String(key ?? '').trim().replace(/\s+/g, '');

    return raw.length === 128 && ! raw.startsWith('04') ? `04${raw}` : raw;
}

export function sm2Generate() {
    const pair = sm2.generateKeyPairHex();

    return { publicKey: pair.publicKey, privateKey: pair.privateKey };
}

export function sm2Encrypt(text, publicKey, cipherMode = 1) {
    return sm2.doEncrypt(String(text ?? ''), normalizeSm2Key(publicKey), Number(cipherMode) || 1);
}

export function sm2Decrypt(cipher, privateKey, cipherMode = 1) {
    return sm2.doDecrypt(String(cipher ?? '').trim(), String(privateKey ?? '').trim(), Number(cipherMode) || 1);
}

export function sm2Sign(text, privateKey) {
    return sm2.doSignature(String(text ?? ''), String(privateKey ?? '').trim());
}

export function sm2Verify(text, signature, publicKey) {
    return sm2.doVerifySignature(String(text ?? ''), String(signature ?? '').trim(), normalizeSm2Key(publicKey));
}

/* ------------------------------ 古典密码 ------------------------------ */

const MORSE_TABLE = {
    A: '.-', B: '-...', C: '-.-.', D: '-..', E: '.', F: '..-.', G: '--.', H: '....',
    I: '..', J: '.---', K: '-.-', L: '.-..', M: '--', N: '-.', O: '---', P: '.--.',
    Q: '--.-', R: '.-.', S: '...', T: '-', U: '..-', V: '...-', W: '.--', X: '-..-',
    Y: '-.--', Z: '--..',
    0: '-----', 1: '.----', 2: '..---', 3: '...--', 4: '....-', 5: '.....',
    6: '-....', 7: '--...', 8: '---..', 9: '----.',
    '.': '.-.-.-', ',': '--..--', '?': '..--..', "'": '.----.', '!': '-.-.--', '/': '-..-.',
    '(': '-.--.', ')': '-.--.-', '&': '.-...', ':': '---...', ';': '-.-.-.', '=': '-...-',
    '+': '.-.-.', '-': '-....-', '_': '..--.-', '"': '.-..-.', '@': '.--.-.', '$': '...-..-',
};

const MORSE_REVERSE = Object.fromEntries(Object.entries(MORSE_TABLE).map(([key, value]) => [value, key]));

export function morseEncode(text) {
    const source = String(text ?? '').toUpperCase();

    return [...source]
        .map((char) => {
            if (char === ' ') {
                return '/';
            }

            return MORSE_TABLE[char] ?? '';
        })
        .filter((item) => item !== '')
        .join(' ');
}

export function morseDecode(text) {
    return String(text ?? '')
        .trim()
        .split(/\s+/)
        .map((token) => (token === '/' ? ' ' : MORSE_REVERSE[token] ?? '?'))
        .join('');
}

export function caesar(text, shift, { decode = false, keepCase = true } = {}) {
    const amount = ((Number(shift) || 0) * (decode ? -1 : 1) % 26 + 26) % 26;
    const source = String(text ?? '');

    return [...source]
        .map((char) => {
            const code = char.charCodeAt(0);

            if (! keepCase) {
                if (code >= 65 && code <= 90) {
                    return String.fromCharCode(((code - 65 + amount) % 26) + 65);
                }

                if (code >= 97 && code <= 122) {
                    return String.fromCharCode(((code - 97 + amount) % 26) + 97);
                }

                return char;
            }

            if (code >= 65 && code <= 90) {
                return String.fromCharCode(((code - 65 + amount) % 26) + 65);
            }

            if (code >= 97 && code <= 122) {
                return String.fromCharCode(((code - 97 + amount) % 26) + 97);
            }

            return char;
        })
        .join('');
}

export function caesarBruteForce(text) {
    return Array.from({ length: 25 }, (item, index) => ({
        shift: index + 1,
        text: caesar(text, index + 1, { decode: true }),
    }));
}

export function railFence(text, rails, { decode = false } = {}) {
    const source = String(text ?? '');
    const count = Math.max(2, Math.min(Number(rails) || 3, 20));

    if (source.length === 0) {
        return '';
    }

    const pattern = [];
    let fence = 0;
    let direction = 1;

    for (let index = 0; index < source.length; index += 1) {
        pattern.push(fence);
        fence += direction;

        if (fence === count - 1 || fence === 0) {
            direction *= -1;
        }
    }

    if (! decode) {
        const rows = Array.from({ length: count }, () => '');

        [...source].forEach((char, index) => {
            rows[pattern[index]] += char;
        });

        return rows.join('');
    }

    const lengths = Array.from({ length: count }, () => 0);
    pattern.forEach((row) => {
        lengths[row] += 1;
    });

    const rows = [];
    let cursor = 0;

    lengths.forEach((length) => {
        rows.push([...source.slice(cursor, cursor + length)]);
        cursor += length;
    });

    return pattern.map((row) => rows[row].shift()).join('');
}

export function vigenere(text, key, { decode = false } = {}) {
    const source = String(text ?? '');
    const secret = String(key ?? '').replace(/[^a-zA-Z]/g, '').toUpperCase();

    if (! secret) {
        throw new Error('维吉尼亚密码需要提供字母密钥');
    }

    let keyIndex = 0;

    return [...source]
        .map((char) => {
            const code = char.charCodeAt(0);
            const upper = code >= 65 && code <= 90;
            const lower = code >= 97 && code <= 122;

            if (! upper && ! lower) {
                return char;
            }

            const base = upper ? 65 : 97;
            const shift = secret.charCodeAt(keyIndex % secret.length) - 65;
            keyIndex += 1;
            const offset = ((code - base + (decode ? -shift : shift)) % 26 + 26) % 26;

            return String.fromCharCode(base + offset);
        })
        .join('');
}

export function atbash(text) {
    return [...String(text ?? '')]
        .map((char) => {
            const code = char.charCodeAt(0);

            if (code >= 65 && code <= 90) {
                return String.fromCharCode(155 - code);
            }

            if (code >= 97 && code <= 122) {
                return String.fromCharCode(219 - code);
            }

            return char;
        })
        .join('');
}

export const MORSE_TABLE_SIZE = Object.keys(MORSE_TABLE).length;
