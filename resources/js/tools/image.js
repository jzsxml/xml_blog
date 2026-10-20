import { formatSize, initTabs, initToolkit, showFeedback, toast } from './shared.js';

/**
 * 图片处理：压缩优化 / 裁剪 / 水印。
 *
 * 处理在服务端完成，接口直接返回处理后的图片二进制，统计信息放在 X-Image-Stats 响应头，
 * 前端拿到 blob 后既用于预览也用于下载，不再向服务器索取第二次。
 */
function init() {
    // 与合并进来的裁剪区块同页，用属性值区分，避免各自取错根节点
    const root = document.querySelector('[data-tool="image"]');

    // 分类切换与通用交互先绑定：即使接口地址缺失，标签页也应能正常切换
    initToolkit();
    initTabs();

    if (! root || ! root.dataset.endpoint) {
        return;
    }

    const endpoint = root.dataset.endpoint;

    const fileInput = root.querySelector('#img-file');
    const runButton = root.querySelector('#img-run');
    const downloadButton = root.querySelector('#img-download');
    const resetButton = root.querySelector('#img-reset');
    const status = root.querySelector('#img-status');

    const formatSelect = root.querySelector('#img-format');
    const qualityRange = root.querySelector('#img-quality');
    const qualityLabel = root.querySelector('#img-quality-label');
    const maxWidth = root.querySelector('#img-max-width');
    const maxHeight = root.querySelector('#img-max-height');

    const cropEnabled = root.querySelector('#img-crop-enabled');
    const cropWidth = root.querySelector('#img-crop-width');
    const cropHeight = root.querySelector('#img-crop-height');
    const cropMode = root.querySelector('#img-crop-mode');
    const cropPosition = root.querySelector('#img-crop-position');

    const wmEnabled = root.querySelector('#img-wm-enabled');
    const wmType = root.querySelector('#img-wm-type');
    const wmText = root.querySelector('#img-wm-text');
    const wmSize = root.querySelector('#img-wm-size');
    const wmColor = root.querySelector('#img-wm-color');
    const wmFile = root.querySelector('#img-wm-file');
    const wmScale = root.querySelector('#img-wm-scale');
    const wmPosition = root.querySelector('#img-wm-position');
    const wmMargin = root.querySelector('#img-wm-margin');
    const wmOpacity = root.querySelector('#img-wm-opacity');
    const wmOpacityLabel = root.querySelector('#img-wm-opacity-label');

    const dropZone = root.querySelector('#img-source-drop');
    const sourceImage = root.querySelector('#img-source-preview');
    const sourceEmpty = root.querySelector('#img-source-empty');
    const sourceMeta = root.querySelector('#img-source-meta');

    const outputImage = root.querySelector('#img-output-image');
    const outputEmpty = root.querySelector('#img-output-empty');
    const outputMeta = root.querySelector('#img-output-meta');
    const summary = root.querySelector('#img-summary');

    const ENGINE_LABELS = {
        gd: 'GD 重编码',
        'gd+cli': 'GD 重编码 + 命令行优化',
    };

    const OPERATION_LABELS = {
        compress: '压缩优化',
        crop: '裁剪',
        resize: '缩放',
        'text-watermark': '文字水印',
        'image-watermark': '图片水印',
        'static-frame': '取首帧',
    };

    let sourceFile = null;
    let sourceUrl = '';
    let resultUrl = '';
    let resultName = '';

    const clearResult = () => {
        if (resultUrl) {
            URL.revokeObjectURL(resultUrl);
            resultUrl = '';
        }

        resultName = '';
        outputImage?.classList.add('hidden');
        outputEmpty?.classList.remove('hidden');
        downloadButton.disabled = true;

        if (outputMeta) {
            outputMeta.textContent = '';
        }

        if (summary) {
            summary.textContent = '';
        }
    };

    const setSource = (file) => {
        if (! file) {
            return;
        }

        if (! file.type.startsWith('image/')) {
            showFeedback(status, '请选择图片文件（JPG / PNG / WebP / GIF / BMP / AVIF）。');

            return;
        }

        if (sourceUrl) {
            URL.revokeObjectURL(sourceUrl);
        }

        sourceFile = file;
        sourceUrl = URL.createObjectURL(file);
        clearResult();

        if (sourceImage) {
            sourceImage.src = sourceUrl;
            sourceImage.classList.remove('hidden');
        }

        sourceEmpty?.classList.add('hidden');
        runButton.disabled = false;

        // 用图片自身尺寸补全信息，避免只显示文件体积
        const probe = new Image();

        probe.onload = () => {
            if (sourceMeta) {
                sourceMeta.textContent = `${probe.naturalWidth} × ${probe.naturalHeight} · ${formatSize(file.size)}`;
            }
        };

        probe.src = sourceUrl;

        if (sourceMeta) {
            sourceMeta.textContent = formatSize(file.size);
        }

        showFeedback(status, `已选择「${file.name}」，点击「开始处理」生成结果。`, 'ok');
    };

    const payload = () => {
        const data = new FormData();

        data.append('image', sourceFile);
        data.append('format', formatSelect.value);
        data.append('quality', qualityRange.value);

        if (maxWidth.value.trim() !== '') {
            data.append('max_width', maxWidth.value.trim());
        }

        if (maxHeight.value.trim() !== '') {
            data.append('max_height', maxHeight.value.trim());
        }

        data.append('crop', cropEnabled.checked ? '1' : '0');

        if (cropEnabled.checked) {
            data.append('crop_mode', cropMode.value);
            data.append('crop_position', cropPosition.value);

            if (cropWidth.value.trim() !== '') {
                data.append('crop_width', cropWidth.value.trim());
            }

            if (cropHeight.value.trim() !== '') {
                data.append('crop_height', cropHeight.value.trim());
            }
        }

        data.append('watermark', wmEnabled.checked ? '1' : '0');

        if (wmEnabled.checked) {
            data.append('watermark_type', wmType.value);
            data.append('watermark_position', wmPosition.value);
            data.append('watermark_margin', wmMargin.value);
            data.append('watermark_opacity', wmOpacity.value);

            if (wmType.value === 'image') {
                data.append('watermark_scale', wmScale.value);

                if (wmFile.files?.[0]) {
                    data.append('watermark_image', wmFile.files[0]);
                }
            } else {
                data.append('watermark_text', wmText.value.trim());
                data.append('watermark_size', wmSize.value);
                data.append('watermark_color', wmColor.value);
            }
        }

        return data;
    };

    const readStats = (response) => {
        try {
            return JSON.parse(response.headers.get('X-Image-Stats') ?? 'null');
        } catch {
            return null;
        }
    };

    const readError = async (response) => {
        let data = null;

        try {
            data = await response.json();
        } catch {
            data = null;
        }

        const first = data?.errors ? Object.values(data.errors).flat()[0] : null;

        return first || data?.message || `处理失败（HTTP ${response.status}）`;
    };

    const run = async () => {
        if (! sourceFile) {
            showFeedback(status, '请先选择需要处理的图片。');

            return;
        }

        if (wmEnabled.checked && wmType.value === 'text' && wmText.value.trim() === '') {
            showFeedback(status, '已勾选文字水印，请填写水印文字。');

            return;
        }

        if (wmEnabled.checked && wmType.value === 'image' && ! wmFile.files?.[0]) {
            showFeedback(status, '已勾选图片水印，请先选择水印图片。');

            return;
        }

        if (cropEnabled.checked && cropWidth.value.trim() === '' && cropHeight.value.trim() === '') {
            showFeedback(status, '已勾选裁剪，请填写目标宽度或高度。');

            return;
        }

        runButton.disabled = true;
        runButton.textContent = '处理中…';
        showFeedback(status, '正在上传并处理，稍等片刻…', 'ok');

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: payload(),
            });

            if (! response.ok) {
                throw new Error(await readError(response));
            }

            const stats = readStats(response);
            const blob = await response.blob();

            if (resultUrl) {
                URL.revokeObjectURL(resultUrl);
            }

            resultUrl = URL.createObjectURL(blob);
            resultName = stats?.filename ? decodeURIComponent(stats.filename) : 'image-processed';

            if (outputImage) {
                outputImage.src = resultUrl;
                outputImage.classList.remove('hidden');
            }

            outputEmpty?.classList.add('hidden');
            downloadButton.disabled = false;

            const operations = (stats?.operations ?? [])
                .map((operation) => OPERATION_LABELS[operation] ?? operation)
                .join(' + ');

            const saved = Number(stats?.saved_percent ?? 0);
            const grew = saved < 0;

            if (outputMeta) {
                outputMeta.textContent = `${stats?.output?.width ?? '?'} × ${stats?.output?.height ?? '?'} · ${formatSize(blob.size)}`;
            }

            if (summary) {
                summary.textContent = [
                    `原始 ${formatSize(stats?.original?.bytes ?? 0)}`,
                    `处理后 ${formatSize(blob.size)}`,
                    grew ? `体积 +${Math.abs(saved)}%` : `体积 -${saved}%`,
                    operations || '仅重新编码',
                    ENGINE_LABELS[stats?.engine] ?? '',
                ].filter(Boolean).join(' · ');
            }

            showFeedback(
                status,
                grew
                    ? '处理完成。当前参数让文件变大了，可调低质量或改输出格式后重试。'
                    : `处理完成，体积减少 ${saved}%，点击「下载结果」保存。`,
                grew ? 'error' : 'ok',
            );
        } catch (error) {
            showFeedback(status, error.message);
        } finally {
            runButton.disabled = false;
            runButton.textContent = '开始处理';
        }
    };

    const reset = () => {
        if (sourceUrl) {
            URL.revokeObjectURL(sourceUrl);
            sourceUrl = '';
        }

        sourceFile = null;
        fileInput.value = '';
        wmFile.value = '';
        clearResult();

        sourceImage?.classList.add('hidden');
        sourceImage?.removeAttribute('src');
        sourceEmpty?.classList.remove('hidden');

        if (sourceMeta) {
            sourceMeta.textContent = '';
        }

        runButton.disabled = true;
        status?.classList.add('hidden');
    };

    runButton.addEventListener('click', run);

    resetButton?.addEventListener('click', () => {
        reset();
        toast('已重置');
    });

    downloadButton?.addEventListener('click', () => {
        if (! resultUrl || ! resultName) {
            toast('请先处理图片', 'error');

            return;
        }

        const link = document.createElement('a');

        link.href = resultUrl;
        link.download = resultName;
        document.body.appendChild(link);
        link.click();
        link.remove();
        toast('已开始下载');
    });

    fileInput.addEventListener('change', (event) => setSource(event.target.files?.[0]));

    ['dragover', 'drop'].forEach((type) => {
        dropZone?.addEventListener(type, (event) => {
            event.preventDefault();

            if (type === 'drop') {
                setSource(event.dataTransfer?.files?.[0]);
            }
        });
    });

    document.addEventListener('paste', (event) => {
        // 同页并列多个图片工具：只有当前分类是压缩与水印时才接管粘贴
        const panel = root.querySelector('[data-panel="compress"]');

        if (panel && panel.classList.contains('hidden')) {
            return;
        }

        const item = Array.from(event.clipboardData?.items ?? []).find((entry) => entry.type.startsWith('image/'));

        if (item) {
            setSource(item.getAsFile());
        }
    });

    qualityRange.addEventListener('input', () => {
        qualityLabel.textContent = qualityRange.value;
    });

    wmOpacity.addEventListener('input', () => {
        wmOpacityLabel.textContent = wmOpacity.value;
    });

    // 文字 / 图片水印面板切换
    const syncWmPanels = () => {
        root.querySelectorAll('[data-wm-panel]').forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.wmPanel !== wmType.value);
        });
    };

    wmType.addEventListener('change', syncWmPanels);
    syncWmPanels();

    // 选择水印图片后立即提示，避免处理时才发现没选
    wmFile.addEventListener('change', () => {
        const file = wmFile.files?.[0];

        if (file) {
            showFeedback(status, `已选择水印图片「${file.name}」。`, 'ok');
        }
    });

    reset();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
