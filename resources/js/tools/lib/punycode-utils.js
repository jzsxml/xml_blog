/**
 * 中文域名转码纯逻辑：把包含中文等非 ASCII 字符的域名转换成 Punycode（xn-- 前缀）。
 *
 * 编码算法为 RFC 3492 的 Punycode（与浏览器地址栏、IDNA 的 ToASCII 结果一致）。
 */

const BASE = 36;
const TMIN = 1;
const TMAX = 26;
const SKEW = 38;
const DAMP = 700;
const INITIAL_BIAS = 72;
const INITIAL_N = 128;

/** 单个标签（label）的最大长度与整个域名的最大长度 */
const MAX_LABEL = 63;
const MAX_DOMAIN = 253;

/** 偏差自适应（RFC 3492 6.1） */
function adapt(delta, numPoints, firstTime) {
    delta = firstTime ? Math.floor(delta / DAMP) : delta >> 1;
    delta += Math.floor(delta / numPoints);

    let k = 0;

    while (delta > ((BASE - TMIN) * TMAX) >> 1) {
        delta = Math.floor(delta / (BASE - TMIN));
        k += BASE;
    }

    return k + Math.floor(((BASE - TMIN + 1) * delta) / (delta + SKEW));
}

/** 0 - 35 → 'a' - 'z' / '0' - '9' */
function digitToBasic(digit) {
    return String.fromCharCode(digit + 22 + 75 * (digit < 26));
}

const isAscii = (value) => /^[\x00-\x7F]*$/.test(value);

/**
 * 单个标签的 Punycode 编码（不含 xn-- 前缀）。
 */
export function encodeLabel(label) {
    const codePoints = Array.from(label, (char) => char.codePointAt(0));
    const output = [];
    let basicCount = 0;

    codePoints.forEach((cp) => {
        if (cp < 0x80) {
            output.push(String.fromCharCode(cp));
            basicCount += 1;
        }
    });

    const basicLength = basicCount;
    let handled = basicCount;

    // 基本字符后面要跟一个分隔符，之后才是编码部分
    if (basicLength > 0 && basicLength < codePoints.length) {
        output.push('-');
    }

    let n = INITIAL_N;
    let delta = 0;
    let bias = INITIAL_BIAS;

    while (handled < codePoints.length) {
        let m = Infinity;

        codePoints.forEach((cp) => {
            if (cp >= n && cp < m) {
                m = cp;
            }
        });

        delta += (m - n) * (handled + 1);
        n = m;

        codePoints.forEach((cp) => {
            if (cp < n) {
                delta += 1;

                return;
            }

            if (cp !== n) {
                return;
            }

            let q = delta;

            for (let k = BASE; ; k += BASE) {
                const t = k <= bias ? TMIN : (k >= bias + TMAX ? TMAX : k - bias);

                if (q < t) {
                    break;
                }

                output.push(digitToBasic(t + ((q - t) % (BASE - t))));
                q = Math.floor((q - t) / (BASE - t));
            }

            output.push(digitToBasic(q));
            bias = adapt(delta, handled + 1, handled === basicLength);
            delta = 0;
            handled += 1;
        });

        delta += 1;
        n += 1;
    }

    return output.join('');
}

/**
 * 把输入（域名或整条链接）里的主机名转换为 Punycode。
 *
 * @returns {{ok: true, original: string, host: string, full: string, rows: Array<{label: string, punycode: string, isUnicode: boolean}>, changed: boolean} | {ok: false, message: string}}
 */
export function convertDomainInput(input) {
    const raw = String(input ?? '').trim();

    if (raw === '') {
        return { ok: false, message: '请输入中文域名，例如：中文.中国' };
    }

    // 中文句号 / 全角句点也当作分隔符（中文输入法下很常见）
    let value = raw.replace(/[\u3002\uFF0E\uFF61]/g, '.');

    let scheme = '';
    const schemeMatch = value.match(/^([a-z][a-z0-9+.-]*:\/\/)/i);

    if (schemeMatch) {
        scheme = schemeMatch[1];
        value = value.slice(scheme.length);
    }

    // 主机名到 / ? # 为止，其余（路径、查询、锚点）原样保留
    const endIndex = value.search(/[/?#]/);
    let host = endIndex === -1 ? value : value.slice(0, endIndex);
    const tail = endIndex === -1 ? '' : value.slice(endIndex);

    // 去掉 user:pass@ 与端口，再统一小写
    host = host.split('@').pop().split(':')[0].replace(/^\.+|\.+$/g, '').toLowerCase();

    if (host === '') {
        return { ok: false, message: '没有识别到域名，请检查输入内容。' };
    }

    if (/[^\p{L}\p{N}\p{M}.-]/u.test(host)) {
        return { ok: false, message: '域名中包含不允许的字符，仅支持字母、数字、连字符与各国文字。' };
    }

    const labels = host.split('.').filter((label) => label !== '');
    const rows = [];
    const asciiLabels = [];

    for (const label of labels) {
        const unicode = !isAscii(label);
        const punycode = unicode ? `xn--${encodeLabel(label)}` : label;

        if (punycode.length > MAX_LABEL) {
            return { ok: false, message: `标签「${label}」转码后超过 ${MAX_LABEL} 个字符，不能作为域名使用。` };
        }

        rows.push({ label, punycode, isUnicode: unicode });
        asciiLabels.push(punycode);
    }

    const asciiHost = asciiLabels.join('.');

    if (asciiHost.length > MAX_DOMAIN) {
        return { ok: false, message: `转码后的域名超过 ${MAX_DOMAIN} 个字符，不能作为域名使用。` };
    }

    return {
        ok: true,
        original: host,
        host: asciiHost,
        full: scheme + asciiHost + tail,
        rows,
        changed: asciiHost !== host,
    };
}
