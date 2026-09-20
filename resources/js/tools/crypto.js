import { CODEC_OPTIONS, CODECS, HASH_ALGORITHMS, aesDecrypt, aesEncrypt, hash } from './lib/encode-utils.js';
import { debounce, initTabs, initToolkit, showFeedback } from './shared.js';

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initTabs();

    /* ---------------- 编码 / 解码 ---------------- */
    const codecMode = root.querySelector('#codec-mode');
    const codecInput = root.querySelector('#codec-input');
    const codecOutput = root.querySelector('#codec-output');
    const codecStatus = root.querySelector('#codec-status');

    CODEC_OPTIONS.forEach(([value, label]) => codecMode.add(new Option(label, value)));

    const runCodec = () => {
        const label = codecMode.options[codecMode.selectedIndex]?.text ?? '';
        const source = codecInput.value;

        if (!source) {
            codecOutput.textContent = '';
            codecStatus.classList.add('hidden');

            return;
        }

        try {
            const result = CODECS[codecMode.value](source);
            codecOutput.textContent = result;
            showFeedback(codecStatus, `${label}完成 · ${source.length} 字符 → ${result.length} 字符`, 'ok');
        } catch (error) {
            codecOutput.textContent = '';
            showFeedback(codecStatus, `转换失败：${error.message}`);
        }
    };

    codecMode.addEventListener('change', runCodec);
    codecInput.addEventListener('input', debounce(runCodec, 250));
    root.querySelector('#codec-run')?.addEventListener('click', runCodec);

    /* ---------------- 哈希 ---------------- */
    const hashAlgorithm = root.querySelector('#hash-algorithm');
    const hashInput = root.querySelector('#hash-input');
    const hashKey = root.querySelector('#hash-key');
    const hashOutput = root.querySelector('#hash-output');
    const hashStatus = root.querySelector('#hash-status');

    HASH_ALGORITHMS.forEach((name) => hashAlgorithm.add(new Option(name, name)));

    const runHash = () => {
        const algorithm = hashAlgorithm.value;
        const source = hashInput.value;

        if (!source) {
            hashOutput.textContent = '';
            hashStatus.classList.add('hidden');

            return;
        }

        try {
            const digest = hash(source, algorithm, hashKey.value);
            hashOutput.textContent = digest;
            showFeedback(
                hashStatus,
                `${hashKey.value ? `HMAC-${algorithm}` : algorithm} · ${digest.length * 4} bit · 常用作数据校验`,
                'ok',
            );
        } catch (error) {
            hashOutput.textContent = '';
            showFeedback(hashStatus, `计算失败：${error.message}`);
        }
    };

    [hashAlgorithm, hashKey].forEach((element) => element.addEventListener('change', runHash));
    hashInput.addEventListener('input', debounce(runHash, 250));

    /* ---------------- AES ---------------- */
    const aesMode = root.querySelector('#aes-mode');
    const aesInput = root.querySelector('#aes-input');
    const aesPassword = root.querySelector('#aes-password');
    const aesOutput = root.querySelector('#aes-output');
    const aesStatus = root.querySelector('#aes-status');

    const runAes = () => {
        const source = aesInput.value;

        if (!source) {
            aesOutput.textContent = '';
            aesStatus.classList.add('hidden');

            return;
        }

        try {
            const result =
                aesMode.value === 'encrypt'
                    ? aesEncrypt(source, aesPassword.value)
                    : aesDecrypt(source, aesPassword.value);

            aesOutput.textContent = result;
            showFeedback(
                aesStatus,
                aesMode.value === 'encrypt' ? '加密完成（AES + 随机 Salt，结果可安全复制）' : '解密完成',
                'ok',
            );
        } catch (error) {
            aesOutput.textContent = '';
            showFeedback(aesStatus, error.message);
        }
    };

    root.querySelector('#aes-run')?.addEventListener('click', runAes);
    [aesMode, aesPassword].forEach((element) => element.addEventListener('change', runAes));
    aesInput.addEventListener('input', debounce(runAes, 300));

    runHash();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
