import exifr from 'exifr';
import { copyText, formatSize, initToolkit, showFeedback, toast } from './shared.js';

/**
 * EXIF 信息查看：读取 JPEG / HEIC / PNG / WebP 等图片的拍摄参数与 GPS。
 *
 * 文件只在浏览器里解析，不上传；没有 EXIF 的图片会明确提示，
 * 而不是显示一张空白表格。
 */

const LABELS = {
    Make: '相机品牌',
    Model: '相机型号',
    LensMake: '镜头品牌',
    LensModel: '镜头型号',
    Software: '处理软件',
    Artist: '作者',
    Copyright: '版权',
    DateTimeOriginal: '拍摄时间',
    CreateDate: '创建时间',
    ModifyDate: '修改时间',
    ExposureTime: '快门速度',
    FNumber: '光圈',
    ISO: 'ISO 感光度',
    ISOSpeedRatings: 'ISO 感光度',
    FocalLength: '焦距',
    FocalLengthIn35mmFormat: '等效焦距',
    ExposureProgram: '曝光程序',
    ExposureMode: '曝光模式',
    MeteringMode: '测光模式',
    WhiteBalance: '白平衡',
    Flash: '闪光灯',
    Orientation: '方向',
    ColorSpace: '色彩空间',
    PixelXDimension: '图像宽度',
    PixelYDimension: '图像高度',
    ImageWidth: '图像宽度',
    ImageHeight: '图像高度',
    XResolution: '水平分辨率',
    YResolution: '垂直分辨率',
    ResolutionUnit: '分辨率单位',
    latitude: '纬度',
    longitude: '经度',
    GPSLatitude: 'GPS 纬度',
    GPSLongitude: 'GPS 经度',
    GPSAltitude: '海拔',
    GPSAltitudeRef: '海拔基准',
    GPSTimeStamp: 'GPS 时间',
    GPSDateStamp: 'GPS 日期',
    GPSImgDirection: '拍摄方向',
};

const GROUP_ORDER = [
    { id: 'file', label: '文件信息' },
    { id: 'camera', label: '相机与镜头' },
    { id: 'shoot', label: '拍摄参数' },
    { id: 'gps', label: '位置信息' },
    { id: 'other', label: '其他信息' },
];

const CAMERA_KEYS = ['Make', 'Model', 'LensMake', 'LensModel', 'Software', 'Artist', 'Copyright'];
const SHOOT_KEYS = [
    'DateTimeOriginal', 'CreateDate', 'ModifyDate', 'ExposureTime', 'FNumber', 'ISO', 'ISOSpeedRatings',
    'FocalLength', 'FocalLengthIn35mmFormat', 'ExposureProgram', 'ExposureMode', 'MeteringMode',
    'WhiteBalance', 'Flash', 'Orientation', 'ColorSpace', 'PixelXDimension', 'PixelYDimension',
    'ImageWidth', 'ImageHeight', 'XResolution', 'YResolution', 'ResolutionUnit',
];
const GPS_KEYS = ['latitude', 'longitude', 'GPSLatitude', 'GPSLongitude', 'GPSAltitude', 'GPSAltitudeRef', 'GPSTimeStamp', 'GPSDateStamp', 'GPSImgDirection'];

const formatValue = (key, value) => {
    if (value instanceof Date) {
        return value.toLocaleString('zh-CN', { hour12: false });
    }

    if (Array.isArray(value)) {
        return value.map((item) => (item instanceof Date ? formatValue(key, item) : String(item))).join(', ');
    }

    if (ArrayBuffer.isView(value)) {
        return `[${value.length} 字节]`;
    }

    if (typeof value === 'object' && value !== null) {
        try {
            return JSON.stringify(value);
        } catch {
            return String(value);
        }
    }

    if (key === 'ExposureTime' && typeof value === 'number') {
        return value >= 1 ? `${value} 秒` : `1/${Math.round(1 / value)} 秒`;
    }

    if (key === 'FNumber' && typeof value === 'number') {
        return `f/${value}`;
    }

    if (key === 'FocalLength' && typeof value === 'number') {
        return `${value} mm`;
    }

    if ((key === 'latitude' || key === 'longitude') && typeof value === 'number') {
        return value.toFixed(6);
    }

    return String(value);
};

function init() {
    // 已并入「图片处理」页面，同页还有多个 [data-tool] 区块，用属性值精确定位
    const root = document.querySelector('[data-tool="exif"]');

    if (! root) {
        return;
    }

    initToolkit();

    const fileInput = root.querySelector('#ex-file');
    const drop = root.querySelector('#ex-drop');
    const preview = root.querySelector('#ex-preview');
    const placeholder = root.querySelector('#ex-empty');
    const status = root.querySelector('#ex-status');
    const meta = root.querySelector('#ex-meta');
    const results = root.querySelector('#ex-results');
    const copyButton = root.querySelector('#ex-copy');
    const resetButton = root.querySelector('#ex-reset');

    let raw = null;
    let parsed = null;
    let objectUrl = '';

    const groupOf = (key) => {
        if (CAMERA_KEYS.includes(key)) {
            return 'camera';
        }

        if (SHOOT_KEYS.includes(key)) {
            return 'shoot';
        }

        if (GPS_KEYS.includes(key)) {
            return 'gps';
        }

        return 'other';
    };

    const renderRows = (rows) => {
        const wrapper = document.createElement('dl');
        wrapper.className = 'divide-y divide-slate-100';

        rows.forEach(([label, value]) => {
            const row = document.createElement('div');
            row.className = 'flex flex-col gap-0.5 py-2 sm:flex-row sm:items-start sm:justify-between sm:gap-4';

            const key = document.createElement('dt');
            key.className = 'shrink-0 text-xs text-slate-400 sm:w-36';
            key.textContent = label;

            const content = document.createElement('dd');
            content.className = 'min-w-0 break-all text-sm text-slate-700';
            content.textContent = value;

            row.append(key, content);
            wrapper.append(row);
        });

        return wrapper;
    };

    const render = (file, data, dimensions) => {
        results.replaceChildren();

        if (! data) {
            meta.textContent = '';
            copyButton.disabled = true;
            showFeedback(status, '这张图片没有可读取的 EXIF 信息（可能被平台压缩或清除了元数据）。', 'error');

            return;
        }

        const rows = {
            file: [
                ['文件名', file.name],
                ['文件大小', formatSize(file.size)],
                ['文件类型', file.type || '未知'],
                ['图片尺寸', `${dimensions.width} × ${dimensions.height} px`],
                ['修改时间', new Date(file.lastModified).toLocaleString('zh-CN', { hour12: false })],
            ],
            camera: [],
            shoot: [],
            gps: [],
            other: [],
        };

        Object.entries(data).forEach(([key, value]) => {
            if (value === undefined || value === null || value === '') {
                return;
            }

            const group = groupOf(key);
            const label = LABELS[key] ?? key;

            rows[group].push([label, formatValue(key, value)]);
        });

        const gpsLink = typeof data.latitude === 'number' && typeof data.longitude === 'number'
            ? `https://www.openstreetmap.org/?mlat=${data.latitude}&mlon=${data.longitude}#map=15/${data.latitude}/${data.longitude}`
            : '';

        GROUP_ORDER.forEach((group) => {
            if (rows[group.id].length === 0) {
                return;
            }

            const section = document.createElement('section');
            section.className = 'tool-card';

            const title = document.createElement('h2');
            title.className = 'mb-1 text-sm font-semibold text-slate-900';
            title.textContent = group.label;

            section.append(title, renderRows(rows[group.id]));

            if (group.id === 'gps' && gpsLink) {
                const link = document.createElement('a');
                link.href = gpsLink;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.className = 'mt-2 inline-block text-xs font-medium text-indigo-600 hover:underline';
                link.textContent = '在地图中查看拍摄位置 →';
                section.append(link);
            }

            results.append(section);
        });

        meta.textContent = `${Object.keys(data).length} 个字段 · 本地解析`;
        copyButton.disabled = false;
        showFeedback(status, `读取成功：${file.name}`, 'ok');
    };

    const parseFile = async (file) => {
        if (! file || ! file.type.startsWith('image/')) {
            showFeedback(status, '请选择图片文件（JPEG、HEIC、PNG、WebP 等）。', 'error');

            return;
        }

        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
        }

        objectUrl = URL.createObjectURL(file);
        preview.src = objectUrl;
        preview.classList.remove('hidden');
        placeholder.classList.add('hidden');
        copyButton.disabled = true;
        results.replaceChildren();
        meta.textContent = '正在读取…';
        showFeedback(status, '正在解析 EXIF，请稍候…', 'ok');

        try {
            const image = await new Promise((resolve, reject) => {
                const element = new Image();

                element.onload = () => resolve(element);
                element.onerror = () => reject(new Error('图片无法解码'));
                element.src = objectUrl;
            });

            parsed = await exifr.parse(file, {
                tiff: true,
                ifd0: true,
                exif: true,
                gps: true,
                interop: true,
                translateValues: true,
                reviveValues: true,
            });

            raw = parsed;

            if (! parsed || Object.keys(parsed).length === 0) {
                meta.textContent = '未发现 EXIF';
                showFeedback(status, '这张图片没有可读取的 EXIF 信息（可能被平台压缩或清除了元数据）。', 'error');
                copyButton.disabled = true;

                return;
            }

            render(file, parsed, { width: image.naturalWidth, height: image.naturalHeight });
        } catch (error) {
            raw = null;
            meta.textContent = '';
            showFeedback(status, `解析失败：${error.message}`, 'error');
            copyButton.disabled = true;
        }
    };

    const reset = () => {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = '';
        }

        raw = null;
        parsed = null;
        fileInput.value = '';
        preview.removeAttribute('src');
        preview.classList.add('hidden');
        placeholder.classList.remove('hidden');
        results.replaceChildren();
        meta.textContent = '';
        copyButton.disabled = true;
        status.className = 'hidden';
        drop.classList.remove('is-over');
    };

    fileInput.addEventListener('change', (event) => parseFile(event.target.files?.[0]));

    ['dragenter', 'dragover'].forEach((type) => {
        drop.addEventListener(type, (event) => {
            event.preventDefault();
            drop.classList.add('is-over');
        });
    });

    ['dragleave', 'drop'].forEach((type) => {
        drop.addEventListener(type, (event) => {
            event.preventDefault();
            drop.classList.remove('is-over');

            if (type === 'drop') {
                parseFile(event.dataTransfer?.files?.[0]);
            }
        });
    });

    document.addEventListener('paste', (event) => {
        // 同页并列多个图片工具：只有 EXIF 分类可见时才接管粘贴
        if (root.offsetParent === null) {
            return;
        }

        const item = Array.from(event.clipboardData?.items ?? []).find((entry) => entry.type.startsWith('image/'));

        if (item) {
            parseFile(item.getAsFile());
        }
    });

    copyButton.addEventListener('click', () => {
        if (! raw) {
            toast('还没有可复制的 EXIF', 'error');

            return;
        }

        const text = JSON.stringify(raw, (key, value) => (value instanceof Date ? value.toISOString() : value), 2);
        copyText(text, '已复制 EXIF JSON');
    });

    resetButton.addEventListener('click', reset);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
