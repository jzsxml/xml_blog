import QRCode from 'qrcode';
import jsQR from 'jsqr';
import { debounce, download, initTabs, initToolkit, showFeedback, toast } from './shared.js';

function dataUrlToBlob(dataUrl) {
    const [meta, base64] = dataUrl.split(',');
    const mime = /:(.*?);/.exec(meta)?.[1] ?? 'image/png';
    const binary = atob(base64);
    const bytes = new Uint8Array(binary.length);

    for (let index = 0; index < binary.length; index += 1) {
        bytes[index] = binary.charCodeAt(index);
    }

    return new Blob([bytes], { type: mime });
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (!root) {
        return;
    }

    initToolkit();
    initTabs();

    const content = root.querySelector('#qr-content');
    const canvas = root.querySelector('#qr-canvas');
    const preview = root.querySelector('#qr-preview');
    const status = root.querySelector('#qr-status');
    const sizeRange = root.querySelector('#qr-size');
    const sizeLabel = root.querySelector('#qr-size-label');
    const sizeHint = root.querySelector('#qr-size-hint');
    const meta = root.querySelector('#qr-meta');
    const level = root.querySelector('#qr-level');
    const margin = root.querySelector('#qr-margin');
    const foreground = root.querySelector('#qr-foreground');
    const background = root.querySelector('#qr-background');
    const decodeInput = root.querySelector('#qr-file');
    const decodeResult = root.querySelector('#qr-result');
    const decodePreview = root.querySelector('#qr-decode-preview');
    const decodeFeedback = root.querySelector('#qr-decode-feedback');
    const decodePlaceholder = root.querySelector('#qr-preview-empty');

    let dataUrl = '';

    const options = () => ({
        width: Number(sizeRange.value),
        margin: Number(margin.value),
        errorCorrectionLevel: level.value,
        color: { dark: foreground.value, light: background.value },
    });

    const generate = async () => {
        const text = content.value.trim();

        if (!text) {
            showFeedback(status, '请输入需要生成二维码的内容。');

            return;
        }

        try {
            await QRCode.toCanvas(canvas, text, options());
            dataUrl = await QRCode.toDataURL(text, options());
            preview.classList.remove('hidden');

            const side = Number(sizeRange.value);
            meta.textContent = `${side} × ${side} px · 容错 ${level.value}`;
            sizeHint.textContent = side;
            showFeedback(status, `已生成二维码 · 内容长度 ${text.length} 字符`, 'ok');
        } catch (error) {
            showFeedback(status, `生成失败：${error.message}`);
        }
    };

    const runGenerate = debounce(generate, 200);

    [content, margin, foreground, background, level].forEach((element) => {
        element?.addEventListener('input', runGenerate);
    });

    sizeRange.addEventListener('input', () => {
        sizeLabel.textContent = `${sizeRange.value} px`;
        runGenerate();
    });

    root.querySelector('#qr-generate')?.addEventListener('click', generate);

    root.querySelector('#qr-download')?.addEventListener('click', () => {
        if (!dataUrl) {
            toast('请先生成二维码', 'error');

            return;
        }

        download('qrcode.png', dataUrlToBlob(dataUrl));
        toast('二维码已开始下载');
    });

    // 识别二维码
    const decodeFile = async (file) => {
        if (!file || !file.type.startsWith('image/')) {
            showFeedback(decodeFeedback, '请选择图片文件。');

            return;
        }

        const objectUrl = URL.createObjectURL(file);

        try {
            const image = new Image();
            await new Promise((resolve, reject) => {
                image.onload = resolve;
                image.onerror = () => reject(new Error('图片解码失败'));
                image.src = objectUrl;
            });

            decodePreview.src = objectUrl;
            decodePreview.classList.remove('hidden');
            decodePlaceholder?.classList.add('hidden');

            const surface = document.createElement('canvas');
            surface.width = image.naturalWidth;
            surface.height = image.naturalHeight;

            const context = surface.getContext('2d', { willReadFrequently: true });
            context.drawImage(image, 0, 0);

            const pixels = context.getImageData(0, 0, surface.width, surface.height);
            const result = jsQR(pixels.data, pixels.width, pixels.height);

            if (result) {
                decodeResult.textContent = result.data;
                showFeedback(decodeFeedback, `识别成功（${surface.width}×${surface.height}）`, 'ok');
            } else {
                decodeResult.textContent = '';
                showFeedback(decodeFeedback, '没有识别到二维码，请更换更清晰、完整的图片。');
            }
        } catch (error) {
            showFeedback(decodeFeedback, `识别失败：${error.message}`);
        }
    };

    decodeInput?.addEventListener('change', (event) => {
        decodeFile(event.target.files?.[0]);
    });

    ['dragover', 'drop'].forEach((type) => {
        decodePreview.parentElement?.addEventListener(type, (event) => {
            event.preventDefault();

            if (type === 'drop') {
                decodeFile(event.dataTransfer?.files?.[0]);
            }
        });
    });

    document.addEventListener('paste', (event) => {
        const item = Array.from(event.clipboardData?.items ?? []).find((entry) => entry.type.startsWith('image/'));

        if (item) {
            decodeFile(item.getAsFile());
        }
    });

    root.querySelector('#qr-use-result')?.addEventListener('click', () => {
        const value = decodeResult.textContent.trim();

        if (!value) {
            toast('还没有识别结果', 'error');

            return;
        }

        content.value = value;
        root.querySelector('[data-tab="generate"]')?.click();
        generate();
    });

    generate();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
