import { download, initTabs, initToolkit, showFeedback, toast } from './shared.js';

/**
 * 图片裁剪 / 证件照 / 九宫格切图。
 *
 * 全部用 Canvas 在浏览器本地处理：按目标比例从原图取景，
 * 再缩放到目标像素；九宫格把原图均分成 9 块分别下载。
 */

const ID_PRESETS = [
    { id: 'one', label: '一寸 25×35mm', width: 295, height: 413 },
    { id: 'one-small', label: '小一寸 22×32mm', width: 260, height: 378 },
    { id: 'one-large', label: '大一寸 33×48mm', width: 390, height: 567 },
    { id: 'two', label: '二寸 35×49mm', width: 413, height: 579 },
    { id: 'two-small', label: '小二寸 35×45mm', width: 413, height: 531 },
    { id: 'two-large', label: '大二寸 35×53mm', width: 413, height: 626 },
    { id: 'passport', label: '护照 33×48mm', width: 390, height: 567 },
    { id: 'visa', label: '签证 30×40mm', width: 354, height: 472 },
    { id: 'driver', label: '驾照 22×32mm', width: 260, height: 378 },
    { id: 'social', label: '社保 26×32mm', width: 358, height: 441 },
];

const ASPECTS = {
    free: null,
    '1:1': 1,
    '4:3': 4 / 3,
    '3:4': 3 / 4,
    '16:9': 16 / 9,
    '9:16': 9 / 16,
};

const extensionOf = (type) => (type === 'image/png' ? 'png' : 'jpg');

const baseName = (name) => name.replace(/\.[^.]+$/, '') || 'image';

function init() {
    // 已并入「图片处理」页面，页面上还有一个服务端处理区块，用属性值精确定位
    const root = document.querySelector('[data-tool="photo"]');

    if (! root) {
        return;
    }

    initToolkit();
    initTabs();

    // 页面顶部的分类切换：选到裁剪类分类才显示本区块，切回压缩与水印时收起
    const cropTabs = ['crop', 'id', 'grid'];

    document.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-tab]');

        if (tab) {
            root.classList.toggle('hidden', ! cropTabs.includes(tab.dataset.tab));
        }
    });

    const fileInput = root.querySelector('#pc-file');
    const preview = root.querySelector('#pc-original');
    const placeholder = root.querySelector('#pc-empty');
    const meta = root.querySelector('#pc-meta');
    const status = root.querySelector('#pc-status');
    const resetButton = root.querySelector('#pc-reset');

    const cropAspect = root.querySelector('#pc-aspect');
    const cropPosition = root.querySelector('#pc-position');
    const cropWidth = root.querySelector('#pc-width');
    const cropHeight = root.querySelector('#pc-height');
    const cropCanvas = root.querySelector('#pc-crop-canvas');
    const cropGenerate = root.querySelector('#pc-crop-generate');
    const cropDownload = root.querySelector('#pc-crop-download');

    const idPreset = root.querySelector('#pc-id-preset');
    const idPosition = root.querySelector('#pc-id-position');
    const idCanvas = root.querySelector('#pc-id-canvas');
    const idDownload = root.querySelector('#pc-id-download');

    const formatSelect = root.querySelector('#pc-format');
    const qualityRange = root.querySelector('#pc-quality');
    const qualityLabel = root.querySelector('#pc-quality-label');

    const gridBox = root.querySelector('#pc-grid');
    const gridDownloadAll = root.querySelector('#pc-grid-download');
    const gridEmpty = root.querySelector('#pc-grid-empty');

    let image = null;
    let file = null;
    let objectUrl = '';
    let gridTiles = [];

    ID_PRESETS.forEach((preset) => {
        const option = document.createElement('option');

        option.value = preset.id;
        option.textContent = `${preset.label} · ${preset.width}×${preset.height}px`;
        idPreset.append(option);
    });

    const quality = () => Number(qualityRange.value) / 100;
    const mime = () => (formatSelect.value === 'png' ? 'image/png' : 'image/jpeg');

    const drawBackground = (canvas) => {
        const context = canvas.getContext('2d');

        context.clearRect(0, 0, canvas.width, canvas.height);

        if (mime() === 'image/jpeg') {
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, canvas.width, canvas.height);
        }

        return context;
    };

    const cropSource = (ratio, position) => {
        const width = image.naturalWidth;
        const height = image.naturalHeight;

        if (! ratio) {
            return { x: 0, y: 0, width, height };
        }

        const sourceRatio = width / height;
        let cropWidth = width;
        let cropHeight = height;
        let x = 0;
        let y = 0;

        if (sourceRatio > ratio) {
            cropWidth = height * ratio;
            x = position.includes('left') ? 0 : position.includes('right') ? width - cropWidth : (width - cropWidth) / 2;
        } else {
            cropHeight = width / ratio;
            y = position.includes('top') ? 0 : position.includes('bottom') ? height - cropHeight : (height - cropHeight) / 2;
        }

        return { x: Math.max(0, x), y: Math.max(0, y), width: cropWidth, height: cropHeight };
    };

    const outputSize = (source, desiredWidth, desiredHeight) => {
        let width = Math.max(1, Math.round(Number(desiredWidth) || 0));
        let height = Math.max(1, Math.round(Number(desiredHeight) || 0));

        if (! desiredWidth && ! desiredHeight) {
            width = Math.round(source.width);
            height = Math.round(source.height);
        } else if (! desiredWidth) {
            width = Math.round(height * (source.width / source.height));
        } else if (! desiredHeight) {
            height = Math.round(width * (source.height / source.width));
        }

        // 防止误输入超大尺寸把浏览器内存打满
        const max = 5000;
        const scale = Math.min(1, max / Math.max(width, height));

        return {
            width: Math.max(1, Math.round(width * scale)),
            height: Math.max(1, Math.round(height * scale)),
        };
    };

    const renderTo = (canvas, source, size) => {
        canvas.width = size.width;
        canvas.height = size.height;

        const context = drawBackground(canvas);

        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';
        context.drawImage(
            image,
            source.x,
            source.y,
            source.width,
            source.height,
            0,
            0,
            size.width,
            size.height,
        );

        canvas.classList.remove('hidden');
    };

    const cropPreview = () => {
        if (! image) {
            return;
        }

        const aspect = ASPECTS[cropAspect.value] ?? null;
        const source = cropSource(aspect, cropPosition.value);

        if (! cropWidth.value && ! cropHeight.value) {
            cropWidth.value = String(Math.round(source.width));
        }

        const size = outputSize(source, cropWidth.value, cropHeight.value);
        renderTo(cropCanvas, source, size);
        cropDownload.disabled = false;
    };

    const idPreview = () => {
        if (! image) {
            return;
        }

        const preset = ID_PRESETS.find((item) => item.id === idPreset.value) ?? ID_PRESETS[0];
        const source = cropSource(preset.width / preset.height, idPosition.value);

        renderTo(idCanvas, source, { width: preset.width, height: preset.height });
        idDownload.disabled = false;
    };

    const renderGrid = () => {
        gridBox.replaceChildren();
        gridTiles = [];

        if (! image) {
            return;
        }

        const tileWidth = Math.floor(image.naturalWidth / 3);
        const tileHeight = Math.floor(image.naturalHeight / 3);

        for (let row = 0; row < 3; row += 1) {
            for (let column = 0; column < 3; column += 1) {
                const canvas = document.createElement('canvas');

                canvas.width = tileWidth;
                canvas.height = tileHeight;

                const context = canvas.getContext('2d');
                context.drawImage(
                    image,
                    column * tileWidth,
                    row * tileHeight,
                    tileWidth,
                    tileHeight,
                    0,
                    0,
                    tileWidth,
                    tileHeight,
                );

                const item = document.createElement('div');
                item.className = 'space-y-2 rounded-xl border border-slate-200 bg-white p-2';

                const thumb = document.createElement('img');
                thumb.src = canvas.toDataURL('image/jpeg', 0.8);
                thumb.alt = `九宫格第 ${row * 3 + column + 1} 张`;
                thumb.className = 'aspect-square w-full rounded-lg object-cover';

                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'tool-chip w-full justify-center';
                button.textContent = `下载第 ${row * 3 + column + 1} 张`;
                button.addEventListener('click', () => {
                    const name = `${baseName(file.name)}-九宫格-${row * 3 + column + 1}.${extensionOf(mime())}`;
                    canvas.toBlob((blob) => {
                        if (blob) {
                            download(name, blob);
                            toast('已开始下载');
                        }
                    }, mime(), quality());
                });

                item.append(thumb, button);
                gridBox.append(item);
                gridTiles.push({ canvas, row, column });
            }
        }

        gridDownloadAll.disabled = gridTiles.length === 0;
        gridEmpty.classList.add('hidden');
    };

    const loadFile = async (selected) => {
        if (! selected || ! selected.type.startsWith('image/')) {
            showFeedback(status, '请选择图片文件。', 'error');

            return;
        }

        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
        }

        objectUrl = URL.createObjectURL(selected);
        file = selected;

        try {
            image = await new Promise((resolve, reject) => {
                const element = new Image();

                element.onload = () => resolve(element);
                element.onerror = () => reject(new Error('图片无法解码，可能是浏览器不支持的格式'));
                element.src = objectUrl;
            });

            preview.src = objectUrl;
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
            meta.textContent = `${selected.name} · ${image.naturalWidth} × ${image.naturalHeight} px`;

            cropWidth.value = '';
            cropHeight.value = '';
            cropPreview();
            idPreview();
            renderGrid();
            showFeedback(status, '图片已载入，可以裁剪或切图。', 'ok');
        } catch (error) {
            image = null;
            showFeedback(status, `载入失败：${error.message}`, 'error');
        }
    };

    const saveCanvas = (canvas, name) => {
        canvas.toBlob((blob) => {
            if (blob) {
                download(name, blob);
                toast('已开始下载');
            }
        }, mime(), quality());
    };

    fileInput.addEventListener('change', (event) => loadFile(event.target.files?.[0]));

    cropAspect.addEventListener('change', () => {
        const aspect = ASPECTS[cropAspect.value];

        if (aspect) {
            cropHeight.value = '';
            cropWidth.value = '';
        }

        cropPreview();
    });

    cropPosition.addEventListener('change', cropPreview);
    cropWidth.addEventListener('input', cropPreview);
    cropHeight.addEventListener('input', cropPreview);
    cropGenerate.addEventListener('click', cropPreview);

    cropDownload.addEventListener('click', () => {
        if (! image) {
            return;
        }

        const { width, height } = cropCanvas;
        saveCanvas(cropCanvas, `${baseName(file.name)}-${width}x${height}.${extensionOf(mime())}`);
    });

    idPreset.addEventListener('change', idPreview);
    idPosition.addEventListener('change', idPreview);

    idDownload.addEventListener('click', () => {
        if (! image) {
            return;
        }

        const preset = ID_PRESETS.find((item) => item.id === idPreset.value) ?? ID_PRESETS[0];
        saveCanvas(idCanvas, `${baseName(file.name)}-${preset.label.split(' ')[0]}-${preset.width}x${preset.height}.${extensionOf(mime())}`);
    });

    formatSelect.addEventListener('change', () => {
        qualityRange.disabled = formatSelect.value === 'png';
        cropPreview();
        idPreview();
    });

    qualityRange.addEventListener('input', () => {
        qualityLabel.textContent = `${qualityRange.value}%`;

        if (image) {
            cropPreview();
            idPreview();
        }
    });

    gridDownloadAll.addEventListener('click', () => {
        if (gridTiles.length === 0) {
            return;
        }

        gridTiles.forEach((tile, index) => {
            window.setTimeout(() => {
                const name = `${baseName(file.name)}-九宫格-${tile.row * 3 + tile.column + 1}.${extensionOf(mime())}`;

                tile.canvas.toBlob((blob) => {
                    if (blob) {
                        download(name, blob);
                    }
                }, mime(), quality());
            }, index * 350);
        });

        toast('正在依次下载 9 张切图，请允许浏览器保存多个文件');
    });

    resetButton.addEventListener('click', () => {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = '';
        }

        image = null;
        file = null;
        gridTiles = [];
        fileInput.value = '';
        preview.removeAttribute('src');
        preview.classList.add('hidden');
        placeholder.classList.remove('hidden');
        cropCanvas.classList.add('hidden');
        idCanvas.classList.add('hidden');
        gridBox.replaceChildren();
        gridEmpty.classList.remove('hidden');
        gridDownloadAll.disabled = true;
        cropDownload.disabled = true;
        idDownload.disabled = true;
        cropWidth.value = '';
        cropHeight.value = '';
        meta.textContent = '';
        status.className = 'hidden';
    });

    cropDownload.disabled = true;
    idDownload.disabled = true;
    gridDownloadAll.disabled = true;
    qualityRange.disabled = false;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
