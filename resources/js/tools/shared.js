/**
 * 在线工具公共能力：提示、复制、下载以及按钮行为绑定。
 */

const TOAST_BASE = 'pointer-events-none fixed bottom-6 left-1/2 z-50 -translate-x-1/2 rounded-xl px-4 py-2.5 text-sm font-medium text-white shadow-lg transition-opacity duration-200';

export function toast(message, type = 'success') {
    let element = document.getElementById('tool-toast');

    if (!element) {
        element = document.createElement('div');
        element.id = 'tool-toast';
        document.body.appendChild(element);
    }

    element.className = `${TOAST_BASE} ${type === 'error' ? 'bg-rose-600' : 'bg-slate-900'} opacity-0`;
    element.textContent = message;

    requestAnimationFrame(() => {
        element.classList.remove('opacity-0');
        element.classList.add('opacity-100');
    });

    clearTimeout(element.dataset.timer);
    element.dataset.timer = setTimeout(() => {
        element.classList.add('opacity-0');
        element.classList.remove('opacity-100');
    }, 2000);
}

export function scope(button) {
    return button?.closest('[data-tool]') ?? document;
}

export function resolve(button, selector) {
    if (selector) {
        return document.querySelector(selector);
    }

    return scope(button).querySelector('[data-output]');
}

export function valueOf(element) {
    if (!element) {
        return '';
    }

    return element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement
        ? element.value
        : element.textContent.trim();
}

export function setValue(element, text) {
    if (!element) {
        return;
    }

    if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
        element.value = text;
    } else {
        element.textContent = text;
    }
}

export function byteLength(text) {
    return new TextEncoder().encode(text).length;
}

export function formatSize(bytes) {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    return `${(bytes / 1024).toFixed(2)} KB`;
}

export function debounce(callback, wait = 250) {
    let timer;

    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => callback(...args), wait);
    };
}

export function showFeedback(element, message, type = 'error') {
    if (!element) {
        return;
    }

    element.textContent = message;
    element.className = type === 'error' ? 'tool-error' : 'tool-ok';
    element.classList.remove('hidden');
}

export function clearFeedback(button) {
    scope(button).querySelectorAll('.tool-error, .tool-ok').forEach((element) => {
        element.classList.add('hidden');
    });
}

export async function copyText(text, message = '已复制到剪贴板') {
    if (!text) {
        toast('没有可复制的内容', 'error');

        return;
    }

    try {
        await navigator.clipboard.writeText(text);
        toast(message);
    } catch {
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', 'readonly');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        const copied = document.execCommand('copy');
        area.remove();
        toast(copied ? message : '复制失败，请手动选择复制', copied ? 'success' : 'error');
    }
}

export function download(filename, content, mime = 'text/plain;charset=utf-8') {
    const blob = content instanceof Blob ? content : new Blob([content], { type: mime });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();

    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

/**
 * 统一绑定 data-copy / data-download / data-swap / data-clear 按钮。
 */
/**
 * 无刷新切换页面时，页面级脚本会重新执行；文档级的事件只需绑定一次，
 * 否则重复绑定会让点击一次触发多次。
 */
const bound = {
    toolkit: false,
    tabs: false,
    samples: false,
};

// 示例按钮的数据随页面变化，这里保存最新的一份供事件回调读取
let currentSamples = {};

export function initToolkit() {
    if (bound.toolkit) {
        return;
    }

    bound.toolkit = true;

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-copy], [data-download], [data-swap], [data-clear]');

        if (!button) {
            return;
        }

        if (button.hasAttribute('data-copy')) {
            event.preventDefault();
            copyText(valueOf(resolve(button, button.getAttribute('data-copy'))), button.dataset.copyMessage);

            return;
        }

        if (button.hasAttribute('data-download')) {
            event.preventDefault();
            download(button.dataset.filename || 'download.txt', valueOf(resolve(button, button.getAttribute('data-download'))));
            toast('已开始下载');

            return;
        }

        if (button.hasAttribute('data-swap')) {
            event.preventDefault();
            const [from, to] = button.getAttribute('data-swap').split(',').map((item) => item.trim());
            setValue(resolve(button, to), valueOf(resolve(button, from)));
            toast('已放入输入框');

            return;
        }

        if (button.hasAttribute('data-clear')) {
            event.preventDefault();
            const selector = button.getAttribute('data-clear');
            const targets = selector
                ? selector.split(',').map((item) => resolve(button, item.trim()))
                : Array.from(scope(button).querySelectorAll('textarea, [data-output]'));

            targets.forEach((element) => setValue(element, ''));
            clearFeedback(button);
        }
    });
}

/**
 * 调用服务端接口（JSON），失败时抛出带可读信息的错误。
 */
export async function postJson(url, payload) {
    let response;

    try {
        response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        });
    } catch {
        throw new Error('网络请求失败，请检查连接后重试。');
    }

    let data = null;

    try {
        data = await response.json();
    } catch {
        data = null;
    }

    if (! response.ok) {
        const firstError = data?.errors ? Object.values(data.errors).flat()[0] : null;
        const error = new Error(firstError || data?.message || `请求失败（HTTP ${response.status}）`);

        // 附带原始响应，便于调用方处理限流、验证码等场景
        error.status = response.status;
        error.payload = data;

        throw error;
    }

    return data;
}

/**
 * 轮询短时异步任务（热榜刷新、B 站解析等）。
 */
export async function pollAsyncTask(pollUrl, { interval = 1500, maxAttempts = 90, onTick } = {}) {
    for (let attempt = 0; attempt < maxAttempts; attempt += 1) {
        let response;
        let data;

        try {
            response = await fetch(pollUrl, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            data = await response.json();
        } catch {
            throw new Error('轮询失败，请检查网络后重试。');
        }

        if (typeof onTick === 'function') {
            onTick(data, attempt);
        }

        if (data?.status === 'pending') {
            await new Promise((resolve) => {
                setTimeout(resolve, interval);
            });

            continue;
        }

        if (data?.status === 'failed' || data?.ok === false || (! response.ok && ! data?.title && data?.message)) {
            const error = new Error(data?.message || '任务失败，请稍后重试。');

            error.status = response.status;
            error.payload = data;
            throw error;
        }

        return data;
    }

    throw new Error('任务超时，请稍后再试。');
}

/**
 * 标签页切换：容器 [data-tabs]，按钮 data-tab="名称"，面板 data-panel="名称"。
 */
export function initTabs() {
    if (bound.tabs) {
        return;
    }

    bound.tabs = true;

    document.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-tab]');

        if (!tab) {
            return;
        }

        const group = tab.closest('[data-tabs]') ?? document;

        group.querySelectorAll('[data-tab]').forEach((item) => {
            item.classList.toggle('tool-tab-active', item === tab);
        });

        const container = tab.closest('[data-tool]') ?? document;

        container.querySelectorAll('[data-panel]').forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.panel !== tab.dataset.tab);
        });
    });
}

/**
 * 示例数据按钮：data-sample="键名" 配合 data-sample-target="#输入框"。
 */
export function initSamples(samples) {
    currentSamples = { ...samples };

    if (bound.samples) {
        return;
    }

    bound.samples = true;

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-sample]');

        if (!button) {
            return;
        }

        const text = currentSamples[button.dataset.sample];

        if (typeof text === 'undefined') {
            return;
        }

        event.preventDefault();
        setValue(document.querySelector(button.dataset.sampleTarget || '[data-input]'), text);
        clearFeedback(button);
    });
}
