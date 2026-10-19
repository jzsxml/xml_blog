import { debounce, initToolkit, showFeedback, toast } from './shared.js';

/**
 * JWT 解析与校验：本地解码 Header / Payload，并用 WebCrypto 校验签名。
 *
 * 支持 HS256/384/512、RS256/384/512、PS256/384/512、ES256/384/512；
 * 密钥只停留在当前页面，不会发送到服务器。
 */

const SAMPLE = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiIxMjM0NTY3ODkwIiwibmFtZSI6IuW8oOS4iSIsInJvbGUiOiJhZG1pbiIsImlhdCI6MTc2MDAwMDAwMCwiZXhwIjoxODkwMDAwMDAwfQ.5GVyIeSxiNF-FHaIpK9xLqO7-NKEQTGR0bY4PSNwsL0';

const ALGORITHMS = {
    HS256: { family: 'hmac', hash: 'SHA-256' },
    HS384: { family: 'hmac', hash: 'SHA-384' },
    HS512: { family: 'hmac', hash: 'SHA-512' },
    RS256: { family: 'rsa', hash: 'SHA-256' },
    RS384: { family: 'rsa', hash: 'SHA-384' },
    RS512: { family: 'rsa', hash: 'SHA-512' },
    PS256: { family: 'pss', hash: 'SHA-256' },
    PS384: { family: 'pss', hash: 'SHA-384' },
    PS512: { family: 'pss', hash: 'SHA-512' },
    ES256: { family: 'ecdsa', hash: 'SHA-256', curve: 'P-256' },
    ES384: { family: 'ecdsa', hash: 'SHA-384', curve: 'P-384' },
    ES512: { family: 'ecdsa', hash: 'SHA-512', curve: 'P-521' },
};

const decoder = new TextDecoder();

const base64UrlToBytes = (value) => {
    const normalized = value.replace(/-/g, '+').replace(/_/g, '/');
    const padded = normalized.padEnd(Math.ceil(normalized.length / 4) * 4, '=');
    const binary = atob(padded);
    const bytes = new Uint8Array(binary.length);

    for (let index = 0; index < binary.length; index += 1) {
        bytes[index] = binary.charCodeAt(index);
    }

    return bytes;
};

const decodeJson = (segment) => JSON.parse(decoder.decode(base64UrlToBytes(segment)));

const pemToBytes = (pem) => {
    const body = pem
        .replace(/-----BEGIN [^-]+-----/g, '')
        .replace(/-----END [^-]+-----/g, '')
        .replace(/\s+/g, '');

    if (! body) {
        throw new Error('公钥内容为空');
    }

    return base64UrlToBytes(body.replace(/\+/g, '-').replace(/\//g, '_'));
};

const formatTime = (seconds) => {
    const date = new Date(Number(seconds) * 1000);

    return Number.isNaN(date.getTime()) ? String(seconds) : date.toLocaleString('zh-CN', { hour12: false });
};

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();

    const tokenInput = root.querySelector('#jwt-token');
    const parseButton = root.querySelector('#jwt-parse');
    const sampleButton = root.querySelector('#jwt-sample');
    const clearButton = root.querySelector('#jwt-clear');
    const status = root.querySelector('#jwt-status');
    const algBadge = root.querySelector('#jwt-alg');
    const headerOutput = root.querySelector('#jwt-header');
    const payloadOutput = root.querySelector('#jwt-payload');
    const signatureOutput = root.querySelector('#jwt-signature');
    const claims = root.querySelector('#jwt-claims');
    const secretWrap = root.querySelector('#jwt-secret-wrap');
    const secretInput = root.querySelector('#jwt-secret');
    const keyWrap = root.querySelector('#jwt-key-wrap');
    const keyInput = root.querySelector('#jwt-key');
    const verifyButton = root.querySelector('#jwt-verify');
    const verifyStatus = root.querySelector('#jwt-verify-status');

    let parsed = null;

    const clearOutputs = () => {
        parsed = null;
        algBadge.textContent = '—';
        headerOutput.textContent = '';
        payloadOutput.textContent = '';
        signatureOutput.textContent = '';
        claims.replaceChildren();
        verifyStatus.className = 'hidden';
        verifyButton.disabled = true;
    };

    const renderClaims = (payload) => {
        claims.replaceChildren();

        const rows = [
            ['签发时间 iat', payload.iat],
            ['生效时间 nbf', payload.nbf],
            ['过期时间 exp', payload.exp],
        ].filter(([, value]) => typeof value === 'number');

        if (rows.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'text-xs text-slate-400';
            empty.textContent = 'Payload 中没有 iat / nbf / exp 时间字段。';
            claims.append(empty);

            return;
        }

        rows.forEach(([label, value]) => {
            const row = document.createElement('div');
            row.className = 'flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 py-1.5 last:border-0';

            const key = document.createElement('span');
            key.className = 'text-xs text-slate-400';
            key.textContent = label;

            const text = document.createElement('span');
            text.className = 'font-mono text-xs text-slate-600';
            text.textContent = formatTime(value);

            row.append(key, text);
            claims.append(row);
        });

        if (typeof payload.exp === 'number') {
            const expired = payload.exp * 1000 < Date.now();
            const badge = document.createElement('p');
            badge.className = expired
                ? 'mt-2 rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs text-rose-600'
                : 'mt-2 rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs text-emerald-600';
            badge.textContent = expired ? '该令牌已过期' : '该令牌尚未过期';
            claims.append(badge);
        }
    };

    const parse = () => {
        const token = tokenInput.value.trim();

        if (token === '') {
            clearOutputs();
            showFeedback(status, '请先粘贴 JWT。', 'error');

            return;
        }

        const parts = token.split('.');

        if (parts.length !== 3) {
            clearOutputs();
            showFeedback(status, `JWT 应该由 3 段组成，当前有 ${parts.length} 段。`, 'error');

            return;
        }

        try {
            const header = decodeJson(parts[0]);
            const payload = decodeJson(parts[1]);

            parsed = { header, payload, parts };
            algBadge.textContent = header.alg ?? '未知';
            headerOutput.textContent = JSON.stringify(header, null, 2);
            payloadOutput.textContent = JSON.stringify(payload, null, 2);
            signatureOutput.textContent = parts[2];
            renderClaims(payload);

            const algorithm = ALGORITHMS[header.alg];
            const isHmac = algorithm?.family === 'hmac';

            secretWrap.classList.toggle('hidden', ! isHmac);
            keyWrap.classList.toggle('hidden', Boolean(isHmac) || ! algorithm);
            verifyButton.disabled = ! algorithm;

            if (! algorithm) {
                showFeedback(status, `不支持或不安全的算法「${header.alg ?? '空'}」，仅完成解码。`, 'error');
            } else if (header.alg === 'none') {
                showFeedback(status, 'alg 为 none 的令牌没有签名，生产环境不应接受。', 'error');
            } else {
                showFeedback(status, `解析成功 · 签名算法 ${header.alg}`, 'ok');
            }
        } catch (error) {
            clearOutputs();
            showFeedback(status, `解析失败：${error.message}`, 'error');
        }
    };

    const verify = async () => {
        if (! parsed) {
            showFeedback(verifyStatus, '请先解析 JWT。', 'error');

            return;
        }

        const config = ALGORITHMS[parsed.header.alg];

        if (! config) {
            showFeedback(verifyStatus, '当前算法不支持校验。', 'error');

            return;
        }

        if (! window.crypto?.subtle) {
            showFeedback(verifyStatus, '当前浏览器环境不支持 WebCrypto，请使用 HTTPS 或 localhost 打开。', 'error');

            return;
        }

        const encoder = new TextEncoder();
        const signingInput = encoder.encode(`${parsed.parts[0]}.${parsed.parts[1]}`);
        const signature = base64UrlToBytes(parsed.parts[2]);

        try {
            let key;
            let params;

            if (config.family === 'hmac') {
                const secret = secretInput.value;

                if (! secret) {
                    showFeedback(verifyStatus, '请填写 HMAC 密钥。', 'error');

                    return;
                }

                key = await window.crypto.subtle.importKey(
                    'raw',
                    encoder.encode(secret),
                    { name: 'HMAC', hash: config.hash },
                    false,
                    ['verify'],
                );
                params = { name: 'HMAC' };
            } else if (config.family === 'ecdsa') {
                key = await window.crypto.subtle.importKey(
                    'spki',
                    pemToBytes(keyInput.value),
                    { name: 'ECDSA', namedCurve: config.curve },
                    false,
                    ['verify'],
                );
                params = { name: 'ECDSA', hash: config.hash };
            } else {
                key = await window.crypto.subtle.importKey(
                    'spki',
                    pemToBytes(keyInput.value),
                    { name: config.family === 'pss' ? 'RSA-PSS' : 'RSASSA-PKCS1-v1_5', hash: config.hash },
                    false,
                    ['verify'],
                );
                params = { name: config.family === 'pss' ? 'RSA-PSS' : 'RSASSA-PKCS1-v1_5', saltLength: config.hash === 'SHA-256' ? 32 : config.hash === 'SHA-384' ? 48 : 64 };
            }

            const valid = await window.crypto.subtle.verify(params, key, signature, signingInput);

            showFeedback(
                verifyStatus,
                valid ? `签名有效，令牌由持有对应密钥的一方签发（${parsed.header.alg}）。` : '签名无效：令牌内容或签名不匹配。',
                valid ? 'ok' : 'error',
            );
        } catch (error) {
            showFeedback(verifyStatus, `校验失败：${error.message}`, 'error');
        }
    };

    parseButton.addEventListener('click', parse);
    verifyButton.addEventListener('click', verify);

    sampleButton.addEventListener('click', () => {
        tokenInput.value = SAMPLE;
        secretInput.value = 'secret';
        parse();
        toast('已填入 HS256 示例，密钥为 secret');
    });

    clearButton.addEventListener('click', () => {
        tokenInput.value = '';
        secretInput.value = '';
        keyInput.value = '';
        clearOutputs();
        status.className = 'hidden';
        verifyButton.disabled = true;
    });

    tokenInput.addEventListener('input', debounce(parse, 300));

    tokenInput.value = '';
    clearOutputs();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
