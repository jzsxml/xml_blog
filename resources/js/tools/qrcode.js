import JsBarcode from 'jsbarcode';
import QRCode from 'qrcode';
import jsQR from 'jsqr';
import { debounce, download, initTabs, initToolkit, showFeedback, toast } from './shared.js';

const BARCODE_SAMPLES = {
    EAN13: '6901234567892',
    CODE128: 'ABC-123456',
    CODE39: 'ABC-1234',
    UPC: '123456789012',
    ITF14: '1234567890123',
    MSI: '1234567',
    pharmacode: '1234',
    codabar: 'A123456B',
};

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

    /* ---------------- 条形码 ---------------- */

    const bcText = root.querySelector('#bc-text');
    const bcFormat = root.querySelector('#bc-format');
    const bcColor = root.querySelector('#bc-color');
    const bcWidth = root.querySelector('#bc-width');
    const bcHeight = root.querySelector('#bc-height');
    const bcWidthLabel = root.querySelector('#bc-width-label');
    const bcHeightLabel = root.querySelector('#bc-height-label');
    const bcDisplay = root.querySelector('#bc-display');
    const bcGenerate = root.querySelector('#bc-generate');
    const bcDownloadPng = root.querySelector('#bc-download-png');
    const bcDownloadSvg = root.querySelector('#bc-download-svg');
    const bcStatus = root.querySelector('#bc-status');
    const bcMeta = root.querySelector('#bc-meta');
    const bcSvg = root.querySelector('#bc-svg');

    let lastSample = BARCODE_SAMPLES[bcFormat.value];

    const barcodeOptions = () => ({
        format: bcFormat.value,
        width: Number(bcWidth.value),
        height: Number(bcHeight.value),
        displayValue: bcDisplay.checked,
        fontSize: 16,
        textMargin: 2,
        margin: 10,
        lineColor: bcColor.value,
        background: '#ffffff',
    });

    const renderBarcode = () => {
        const value = bcText.value.trim();

        if (value === '') {
            bcSvg.replaceChildren();
            bcDownloadPng.disabled = true;
            bcDownloadSvg.disabled = true;
            showFeedback(bcStatus, '请输入条码内容。', 'error');

            return;
        }

        try {
            JsBarcode(bcSvg, value, barcodeOptions());
            bcMeta.textContent = `${bcFormat.options[bcFormat.selectedIndex].text.split('（')[0]} · ${value.length} 位`;
            bcDownloadPng.disabled = false;
            bcDownloadSvg.disabled = false;
            showFeedback(bcStatus, '条形码已生成。', 'ok');
        } catch (error) {
            bcSvg.replaceChildren();
            bcDownloadPng.disabled = true;
            bcDownloadSvg.disabled = true;
            showFeedback(bcStatus, `生成失败：${error.message || '当前内容不符合所选条码格式'}`, 'error');
        }
    };

    const runBarcode = debounce(renderBarcode, 250);

    const svgDimensions = () => {
        const width = Number(bcSvg.getAttribute('width')) || bcSvg.viewBox?.baseVal?.width || 400;
        const height = Number(bcSvg.getAttribute('height')) || bcSvg.viewBox?.baseVal?.height || 150;

        return { width, height };
    };

    bcDownloadSvg.addEventListener('click', () => {
        const source = new XMLSerializer().serializeToString(bcSvg);
        const blob = new Blob([`<?xml version="1.0" encoding="UTF-8"?>\n${source}`], { type: 'image/svg+xml;charset=utf-8' });

        download(`barcode-${bcFormat.value}.svg`, blob);
        toast('条形码 SVG 已开始下载');
    });

    bcDownloadPng.addEventListener('click', () => {
        const { width, height } = svgDimensions();
        const source = new XMLSerializer().serializeToString(bcSvg);
        const url = URL.createObjectURL(new Blob([source], { type: 'image/svg+xml;charset=utf-8' }));
        const image = new Image();

        image.onload = () => {
            const canvas = document.createElement('canvas');
            const scale = 2;

            canvas.width = Math.round(width * scale);
            canvas.height = Math.round(height * scale);

            const context = canvas.getContext('2d');
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(image, 0, 0, canvas.width, canvas.height);

            canvas.toBlob((blob) => {
                if (blob) {
                    download(`barcode-${bcFormat.value}.png`, blob);
                    toast('条形码 PNG 已开始下载');
                }
            }, 'image/png');

            URL.revokeObjectURL(url);
        };

        image.onerror = () => {
            URL.revokeObjectURL(url);
            toast('PNG 导出失败，请改用 SVG', 'error');
        };

        image.src = url;
    });

    bcFormat.addEventListener('change', () => {
        const next = BARCODE_SAMPLES[bcFormat.value] ?? '';

        if (bcText.value.trim() === '' || bcText.value.trim() === lastSample) {
            bcText.value = next;
        }

        lastSample = next;
        renderBarcode();
    });

    [bcText, bcColor, bcDisplay].forEach((element) => {
        element?.addEventListener('input', runBarcode);
        element?.addEventListener('change', runBarcode);
    });

    bcWidth.addEventListener('input', () => {
        bcWidthLabel.textContent = `${bcWidth.value} px`;
        runBarcode();
    });

    bcHeight.addEventListener('input', () => {
        bcHeightLabel.textContent = `${bcHeight.value} px`;
        runBarcode();
    });

    bcGenerate.addEventListener('click', renderBarcode);

    renderBarcode();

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
