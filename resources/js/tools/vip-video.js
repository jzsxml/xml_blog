import { copyText, initToolkit, postJson, showFeedback, toast } from './shared.js';

/**
 * VIP 视频解析：把播放地址交给服务端校验并拼接到所选接口前缀后面，
 * 再把拼接结果塞进 iframe 播放。
 */
function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();

    const frame = root.querySelector('[data-vip-frame]');
    const placeholder = root.querySelector('[data-vip-placeholder]');
    const select = root.querySelector('[data-vip-interface]');
    const input = root.querySelector('[data-vip-url]');
    const runButton = root.querySelector('[data-vip-run]');
    const resetButton = root.querySelector('[data-vip-reset]');
    const copyButton = root.querySelector('[data-vip-copy]');
    const openLink = root.querySelector('[data-vip-open]');
    const status = root.querySelector('[data-vip-status]');
    const targetText = root.querySelector('[data-vip-target]');

    // 未配置接口时页面上没有这些控件，直接跳过
    if (! frame || ! select || ! input || ! runButton) {
        return;
    }

    const endpoint = root.dataset.endpoint;
    let target = '';

    /** 记录拼接结果，并同步「复制 / 新窗口打开」的可用状态 */
    const setTarget = (url) => {
        target = url || '';

        const empty = target === '';

        if (targetText) {
            targetText.textContent = empty ? '' : `解析地址：${target}`;
        }

        if (copyButton) {
            copyButton.disabled = empty;
            copyButton.classList.toggle('opacity-50', empty);
        }

        if (openLink) {
            openLink.href = empty ? '#' : target;
            openLink.setAttribute('aria-disabled', empty ? 'true' : 'false');
            openLink.classList.toggle('pointer-events-none', empty);
            openLink.classList.toggle('opacity-50', empty);
        }
    };

    const reset = () => {
        input.value = '';
        setTarget('');
        frame.src = 'about:blank';
        placeholder?.classList.remove('hidden');
        status?.classList.add('hidden');
    };

    const run = async () => {
        const url = input.value.trim();

        if (url === '') {
            showFeedback(status, '请先粘贴需要解析的播放地址。');
            input.focus();

            return;
        }

        runButton.disabled = true;
        runButton.textContent = '解析中…';
        showFeedback(status, '正在拼接解析地址…', 'ok');

        try {
            // 原样提交：下拉框的 value 可能是接口下标，也可能是接口地址前缀
            const data = await postJson(endpoint, {
                interface: select.value,
                url,
            });

            setTarget(data.target);
            frame.src = data.target;
            placeholder?.classList.add('hidden');

            // 接口由第三方提供，播放失败时多半需要在「选择接口」里换一个
            showFeedback(status, `解析成功 · 接口「${data.interface}」；若播放器没有画面，请切换其它接口重试。`, 'ok');
        } catch (error) {
            showFeedback(status, error.message);
        } finally {
            runButton.disabled = false;
            runButton.textContent = '解析视频';
        }
    };

    runButton.addEventListener('click', run);

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            run();
        }
    });

    resetButton?.addEventListener('click', () => {
        reset();
        input.focus();
    });

    copyButton?.addEventListener('click', () => {
        if (target === '') {
            toast('请先解析视频', 'error');

            return;
        }

        copyText(target, '已复制解析地址');
    });

    // 切换接口后直接重解析，省去再点一次
    select.addEventListener('change', () => {
        if (input.value.trim() !== '' && target !== '') {
            run();
        }
    });

    setTarget('');
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
