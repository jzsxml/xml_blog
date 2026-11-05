import { initToolkit, showFeedback, toast } from './shared.js';

/**
 * 公众号文章转 Word。
 *
 * 接口成功时直接返回 docx 文件流，标题与统计放在 X-Wechat-Stats 响应头（字段经过 rawurlencode）；
 * 失败时返回 422 JSON。拿到 blob 后自动下载一次，并保留按钮支持重复下载。
 */
const SAMPLE = '【示例文章】 https://mp.weixin.qq.com/s/DE_b1pxSco0FoyAILdXKSw';

function humanSize(bytes) {
    if (bytes >= 1048576) {
        return `${(bytes / 1048576).toFixed(2)} MB`;
    }

    if (bytes >= 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${bytes} B`;
}

function readStats(response) {
    try {
        return JSON.parse(response.headers.get('X-Wechat-Stats') ?? 'null');
    } catch {
        return null;
    }
}

async function readError(response) {
    try {
        const data = await response.json();
        const first = data?.errors ? Object.values(data.errors).flat()[0] : null;

        return first || data?.message || `转换失败（HTTP ${response.status}）`;
    } catch {
        return `转换失败（HTTP ${response.status}）`;
    }
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root || ! root.dataset.endpoint) {
        return;
    }

    initToolkit();

    const endpoint = root.dataset.endpoint;
    const input = root.querySelector('#wechat-url');
    const runButton = root.querySelector('#wechat-run');
    const clearButton = root.querySelector('#wechat-clear');
    const sampleButton = root.querySelector('[data-wechat-sample]');
    const status = root.querySelector('#wechat-status');
    const resultBox = root.querySelector('[data-wechat-result]');
    const filenameLabel = root.querySelector('[data-wechat-filename]');
    const summaryLabel = root.querySelector('[data-wechat-summary]');
    const downloadButton = root.querySelector('[data-wechat-download]');

    let lastBlob = null;
    let lastName = '';

    const saveBlob = (blob, name) => {
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);

        link.href = url;
        link.download = name;
        document.body.appendChild(link);
        link.click();
        link.remove();

        setTimeout(() => URL.revokeObjectURL(url), 3000);
    };

    const showResult = (blob, stats) => {
        const name = stats?.filename ? decodeURIComponent(stats.filename) : '公众号文章.docx';

        lastBlob = blob;
        lastName = name;

        const parts = [];

        if (stats?.images) {
            parts.push(`${stats.images} 张图片`);
        }

        if (stats?.chars) {
            parts.push(`约 ${stats.chars} 字`);
        }

        parts.push(humanSize(blob.size));

        if (filenameLabel) {
            filenameLabel.textContent = name;
        }

        if (summaryLabel) {
            const meta = [stats?.author ? `作者 ${decodeURIComponent(stats.author)}` : '', stats?.published_at]
                .filter(Boolean)
                .join(' · ');

            summaryLabel.textContent = [meta, parts.join(' · ')].filter(Boolean).join(' ｜ ');
        }

        resultBox?.classList.remove('hidden');

        saveBlob(blob, name);
    };

    const run = async () => {
        const url = input.value.trim();

        if (! url) {
            showFeedback(status, '请先粘贴公众号文章链接或分享文案。');
            input.focus();

            return;
        }

        if (runButton.disabled) {
            return;
        }

        runButton.disabled = true;
        runButton.textContent = '转换中…';
        status?.classList.add('hidden');

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({ url }),
            });

            if (! response.ok) {
                showFeedback(status, await readError(response));

                return;
            }

            const blob = await response.blob();

            showResult(blob, readStats(response));
            toast('Word 文档已生成');
        } catch {
            showFeedback(status, '网络请求失败，请检查连接后重试。');
        } finally {
            runButton.disabled = false;
            runButton.textContent = '转换成 Word';
        }
    };

    runButton?.addEventListener('click', run);

    // Ctrl / Cmd + Enter 直接提交
    input?.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
            event.preventDefault();
            run();
        }
    });

    clearButton?.addEventListener('click', () => {
        if (input) {
            input.value = '';
            input.focus();
        }

        status?.classList.add('hidden');
        resultBox?.classList.add('hidden');

        lastBlob = null;
        lastName = '';
    });

    sampleButton?.addEventListener('click', () => {
        if (input) {
            input.value = SAMPLE;
            input.focus();
        }

        status?.classList.add('hidden');
    });

    downloadButton?.addEventListener('click', () => {
        if (lastBlob) {
            saveBlob(lastBlob, lastName);
        }
    });
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
