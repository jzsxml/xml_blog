import {
    HASH_ALGORITHMS,
    KEY_FORMATS,
    MODES,
    PADDINGS,
    SYMMETRIC_ALGORITHMS,
    atbash,
    caesar,
    caesarBruteForce,
    checksums,
    crc32,
    fileHash,
    hashAll,
    hmac,
    morseDecode,
    morseEncode,
    railFence,
    rsaDecrypt,
    rsaEncrypt,
    rsaGenerate,
    rsaSign,
    rsaVerify,
    sm2Decrypt,
    sm2Encrypt,
    sm2Generate,
    sm2Sign,
    sm2Verify,
    symmetricDecrypt,
    symmetricEncrypt,
    vigenere,
} from './lib/crypto-extra-utils.js';
import { copyText, debounce, initTabs, initToolkit, showFeedback } from './shared.js';

function valueRow(label, value, { copy = true } = {}) {
    const row = document.createElement('div');
    row.className = 'flex flex-wrap items-center gap-2 rounded-xl bg-slate-50 px-3 py-2';

    const title = document.createElement('span');
    title.className = 'w-28 shrink-0 text-xs text-slate-400';
    title.textContent = label;

    const content = document.createElement('code');
    content.className = 'min-w-0 flex-1 break-all font-mono text-[13px] text-slate-700';
    content.textContent = value;

    row.append(title, content);

    if (copy && value) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'tool-chip shrink-0';
        button.textContent = '复制';
        button.addEventListener('click', () => copyText(value));
        row.append(button);
    }

    return row;
}

function renderTable(container, headers, rows) {
    container.replaceChildren();

    const table = document.createElement('table');
    table.className = 'min-w-full border-collapse text-sm';

    const thead = document.createElement('thead');
    const headRow = document.createElement('tr');

    headers.forEach((header) => {
        const cell = document.createElement('th');
        cell.className = 'border-b border-slate-200 bg-slate-50 px-3 py-2 text-left text-xs font-semibold text-slate-500';
        cell.textContent = header;
        headRow.append(cell);
    });

    thead.append(headRow);
    table.append(thead);

    const tbody = document.createElement('tbody');

    rows.forEach((row) => {
        const line = document.createElement('tr');
        line.className = 'odd:bg-white even:bg-slate-50/60';

        row.forEach((value, index) => {
            const cell = document.createElement('td');
            cell.className = index === 1
                ? 'border-b border-slate-100 px-3 py-1.5 font-mono text-[13px] text-slate-700'
                : 'border-b border-slate-100 px-3 py-1.5 text-slate-600';
            cell.textContent = value;
            line.append(cell);
        });

        tbody.append(line);
    });

    table.append(tbody);
    container.append(table);
}

function detectKeyType(key) {
    const raw = String(key ?? '').trim();

    if (! raw) {
        return null;
    }

    if (raw.includes('BEGIN')) {
        return 'rsa';
    }

    return /^[0-9a-fA-F]{64,}$/.test(raw.replace(/\s+/g, '')) ? 'sm2' : null;
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initTabs();

    const find = (id) => root.querySelector(`#${id}`);

    /* ------------------------------ 摘要与校验 ------------------------------ */
    const runHash = () => {
        const text = find('hash-input').value;
        const key = find('hmac-key').value;
        const rows = hashAll(text).map((item) => [
            item.algorithm,
            `${item.bits} bit`,
            text ? item.digest : '（请输入内容）',
        ]);

        if (key) {
            rows.forEach((row, index) => {
                try {
                    row.push(hmac(text, HASH_ALGORITHMS[index], key));
                } catch {
                    row.push('—');
                }
            });
        }

        renderTable(
            find('hash-table'),
            key ? ['算法', '位数', '摘要（hex）', 'HMAC（hex）'] : ['算法', '位数', '摘要（hex）'],
            rows,
        );

        const sums = checksums(text);
        const crc = crc32(text);

        renderTable(
            find('checksum-table'),
            ['校验类型', '结果', '说明'],
            [
                ['CRC32', crc.hex, `十进制 ${crc.decimal} · 低 16 位 ${crc.short}`],
                ['BCC（异或校验）', sums.bcc, '逐字节异或，常用于串口通信'],
                ['SUM（累加和）', sums.sum, '逐字节相加取低 8 位'],
                ['LRC（纵向冗余）', sums.lrc, '累加和的二进制补码'],
                ['字节数', String(sums.byteCount), '按 UTF-8 编码统计'],
            ],
        );

        if (text) {
            showFeedback(find('hash-status'), `已计算 ${HASH_ALGORITHMS.length} 种摘要 · 内容 ${sums.byteCount} 字节`, 'ok');
        } else {
            find('hash-status').classList.add('hidden');
        }
    };

    find('hash-input').addEventListener('input', debounce(runHash, 250));
    find('hmac-key').addEventListener('input', debounce(runHash, 300));

    const fileAlgorithm = find('file-algorithm');
    HASH_ALGORITHMS.forEach((algorithm) => fileAlgorithm.add(new Option(algorithm, algorithm)));
    fileAlgorithm.value = 'SHA256';

    find('file-run').addEventListener('click', async () => {
        const file = find('file-input').files?.[0];

        if (! file) {
            showFeedback(find('file-status'), '请先选择需要计算哈希的文件');

            return;
        }

        try {
            showFeedback(find('file-status'), `正在计算 ${file.name} 的 ${fileAlgorithm.value}…`, 'ok');
            const digest = await fileHash(file, fileAlgorithm.value);

            find('file-result').replaceChildren(
                valueRow('文件名', file.name),
                valueRow('文件大小', `${(file.size / 1024).toFixed(2)} KB`),
                valueRow(fileAlgorithm.value, digest),
            );

            showFeedback(find('file-status'), `${fileAlgorithm.value} 计算完成。`, 'ok');
        } catch (error) {
            find('file-result').replaceChildren();
            showFeedback(find('file-status'), error.message);
        }
    });

    /* ------------------------------- 对称加密 ------------------------------- */
    const algorithmSelect = find('sym-algorithm');
    const modeSelect = find('sym-mode');
    const paddingSelect = find('sym-padding');
    const keyFormatSelect = find('sym-key-format');

    SYMMETRIC_ALGORITHMS.forEach((algorithm) => algorithmSelect.add(new Option(algorithm, algorithm)));
    MODES.forEach((mode) => modeSelect.add(new Option(mode, mode)));
    PADDINGS.forEach((padding) => paddingSelect.add(new Option(padding, padding)));
    KEY_FORMATS.forEach(([value, label]) => keyFormatSelect.add(new Option(label, value)));

    algorithmSelect.value = 'AES';

    const runSymmetric = (direction) => {
        try {
            const payload = {
                algorithm: algorithmSelect.value,
                text: find('sym-input').value,
                key: find('sym-key').value,
                iv: find('sym-iv').value,
                mode: modeSelect.value,
                padding: paddingSelect.value,
                keyFormat: keyFormatSelect.value,
                output: find('sym-output').value,
                input: find('sym-output').value,
            };

            const result = direction === 'encrypt' ? symmetricEncrypt(payload) : symmetricDecrypt(payload);

            find('sym-result').value = result;
            showFeedback(
                find('sym-status'),
                `${algorithmSelect.value} ${direction === 'encrypt' ? '加密' : '解密'}完成 · ${modeSelect.value} / ${paddingSelect.value}`,
                'ok',
            );
        } catch (error) {
            find('sym-result').value = '';
            showFeedback(find('sym-status'), error.message);
        }
    };

    find('sym-encrypt').addEventListener('click', () => runSymmetric('encrypt'));
    find('sym-decrypt').addEventListener('click', () => runSymmetric('decrypt'));

    /* ------------------------------ 非对称加密 ------------------------------ */
    find('rsa-generate').addEventListener('click', async () => {
        try {
            const pair = await rsaGenerate(find('rsa-bits').value);

            find('public-key').value = pair.publicKey;
            find('private-key').value = pair.privateKey;
            find('key-status').textContent = `已生成 ${pair.bits} 位 RSA 密钥对（本地生成，刷新后即丢失）`;
            find('asym-result').replaceChildren();
            showFeedback(find('asym-status'), `RSA ${pair.bits} 位密钥对生成完成。`, 'ok');
        } catch (error) {
            showFeedback(find('asym-status'), error.message);
        }
    });

    find('sm2-generate').addEventListener('click', () => {
        try {
            const pair = sm2Generate();

            find('public-key').value = pair.publicKey;
            find('private-key').value = pair.privateKey;
            find('key-status').textContent = '已生成 SM2 密钥对（hex 形式，本地生成）';
            find('asym-result').replaceChildren();
            showFeedback(find('asym-status'), 'SM2 密钥对生成完成。', 'ok');
        } catch (error) {
            showFeedback(find('asym-status'), error.message);
        }
    });

    const runAsymmetric = async (action) => {
        const publicKey = find('public-key').value;
        const privateKey = find('private-key').value;
        const text = find('asym-input').value;
        const box = find('asym-result');
        const type = detectKeyType(action.includes('encrypt') || action === 'verify' ? publicKey : privateKey)
            ?? detectKeyType(publicKey) ?? detectKeyType(privateKey);

        if (! type) {
            showFeedback(find('asym-status'), '请先生成或粘贴密钥（RSA 为 PEM 格式，SM2 为 hex 字符串）');

            return;
        }

        try {
            if (action === 'encrypt') {
                const result = type === 'rsa'
                    ? await rsaEncrypt(text, publicKey)
                    : sm2Encrypt(text, publicKey, find('sm2-cipher-mode').value);
                box.replaceChildren(valueRow('密文', result));
                showFeedback(find('asym-status'), `已使用 ${type.toUpperCase()} 公钥加密，可复制密文再点击私钥解密。`, 'ok');
            } else if (action === 'decrypt') {
                const result = type === 'rsa'
                    ? await rsaDecrypt(text.trim(), privateKey)
                    : sm2Decrypt(text.trim(), privateKey, find('sm2-cipher-mode').value);
                box.replaceChildren(valueRow('明文', result));
                showFeedback(find('asym-status'), `${type.toUpperCase()} 解密完成。`, 'ok');
            } else if (action === 'sign') {
                const signature = type === 'rsa' ? await rsaSign(text, privateKey) : sm2Sign(text, privateKey);
                find('signature-input').value = signature;
                box.replaceChildren(valueRow('签名值', signature));
                showFeedback(find('asym-status'), `${type.toUpperCase()} 签名完成（RSA 使用 SHA-256）。`, 'ok');
            } else {
                const signature = find('signature-input').value || text.trim();
                const valid = type === 'rsa'
                    ? await rsaVerify(text, signature, publicKey)
                    : sm2Verify(text, signature, publicKey);
                box.replaceChildren(valueRow('验签结果', valid ? '通过（签名与内容、公钥匹配）' : '不通过', { copy: false }));
                showFeedback(find('asym-status'), valid ? '验签通过。' : '验签未通过，请检查内容、签名与公钥是否匹配。', valid ? 'ok' : 'error');
            }
        } catch (error) {
            box.replaceChildren();
            showFeedback(find('asym-status'), error.message);
        }
    };

    find('asym-encrypt').addEventListener('click', () => runAsymmetric('encrypt'));
    find('asym-decrypt').addEventListener('click', () => runAsymmetric('decrypt'));
    find('asym-sign').addEventListener('click', () => runAsymmetric('sign'));
    find('asym-verify').addEventListener('click', () => runAsymmetric('verify'));

    /* ------------------------------- 古典密码 ------------------------------- */
    const runClassic = (action) => {
        const input = find('classic-input').value;
        const output = find('classic-output');

        try {
            let result;

            switch (action) {
                case 'morse-encode':
                    result = morseEncode(input);
                    break;
                case 'morse-decode':
                    result = morseDecode(input);
                    break;
                case 'caesar-encode':
                    result = caesar(input, find('caesar-shift').value);
                    break;
                case 'caesar-decode':
                    result = caesar(input, find('caesar-shift').value, { decode: true });
                    break;
                case 'caesar-brute':
                    result = caesarBruteForce(input)
                        .map((item) => `位移 ${String(item.shift).padStart(2, ' ')} → ${item.text}`)
                        .join('\n');
                    break;
                case 'rail-encode':
                    result = railFence(input, find('rail-count').value);
                    break;
                case 'rail-decode':
                    result = railFence(input, find('rail-count').value, { decode: true });
                    break;
                case 'vigenere-encode':
                    result = vigenere(input, find('vigenere-key').value);
                    break;
                case 'vigenere-decode':
                    result = vigenere(input, find('vigenere-key').value, { decode: true });
                    break;
                default:
                    result = atbash(input);
            }

            output.textContent = result;
            showFeedback(find('classic-status'), '转换完成，可复制结果或点击「结果用作原文」继续处理。', 'ok');
        } catch (error) {
            output.textContent = '';
            showFeedback(find('classic-status'), error.message);
        }
    };

    root.querySelectorAll('[data-classic]').forEach((button) => {
        button.addEventListener('click', () => runClassic(button.dataset.classic));
    });

    runHash();
    runClassic('morse-encode');
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
