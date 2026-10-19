import {
    CODEC_OPTIONS,
    CODECS,
    HASH_ALGORITHMS,
    aesDecrypt,
    aesEncrypt,
    hash,
    hashVariants,
} from './lib/encode-utils.js';
import { debounce, initTabs, initToolkit, showFeedback, toast } from './shared.js';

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

    /* ---------------- 常见格式速查（类 cmd5） ---------------- */
    const hashSalt = root.querySelector('#hash-salt');
    const variantsBox = root.querySelector('#hash-variants');
    const variantsEmpty = root.querySelector('#hash-variants-empty');

    const renderVariants = () => {
        const source = hashInput.value;
        const salt = hashSalt?.value ?? '';

        variantsBox.replaceChildren();

        if (! source) {
            variantsEmpty?.classList.remove('hidden');

            return;
        }

        variantsEmpty?.classList.add('hidden');

        hashVariants(source, salt).forEach((variant, index) => {
            const row = document.createElement('div');
            row.className =
                'flex flex-wrap items-baseline gap-x-3 gap-y-1 border-t border-slate-100 py-2 first:border-t-0 first:pt-0';

            const label = document.createElement('span');
            label.className = 'w-40 shrink-0 text-xs font-medium text-slate-500 sm:w-52';
            label.textContent = variant.label;

            const valueId = `hash-variant-${index}`;
            const value = document.createElement('code');
            value.id = valueId;
            value.className = variant.value
                ? 'min-w-0 flex-1 break-all font-mono text-[13px] text-slate-800'
                : 'min-w-0 flex-1 text-xs text-slate-400';
            value.textContent = variant.value || '— 需填写盐值';

            row.append(label, value);

            if (variant.value) {
                const copy = document.createElement('button');
                copy.type = 'button';
                copy.className = 'tool-chip';
                copy.setAttribute('data-copy', `#${valueId}`);
                copy.textContent = '复制';
                row.append(copy);
            }

            variantsBox.append(row);
        });
    };

    hashInput.addEventListener('input', debounce(renderVariants, 250));
    hashSalt?.addEventListener('input', debounce(renderVariants, 250));

    root.querySelector('#hash-variants-copy')?.addEventListener('click', async () => {
        const source = hashInput.value;

        if (! source) {
            toast('先输入要计算的内容', 'error');

            return;
        }

        const text = hashVariants(source, hashSalt?.value ?? '')
            .filter((variant) => variant.value !== '')
            .map((variant) => `${variant.label}: ${variant.value}`)
            .join('\n');

        try {
            await navigator.clipboard.writeText(text);
            toast('已复制全部格式');
        } catch {
            toast('复制失败，请手动选择复制', 'error');
        }
    });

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
    renderVariants();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
