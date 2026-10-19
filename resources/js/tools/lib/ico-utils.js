/**
 * favicon 生成用到的工具函数。
 *
 * ICO 结构本身很简单：6 字节文件头 + 每个尺寸一条 16 字节目录项 + 各尺寸的图像数据。
 * 这里的图像数据统一用 PNG 负载（Windows Vista 及以上、现代浏览器与常见图标库都支持），
 * 比手写 32 位 BMP + 透明掩码省一半代码，也能完整保留透明通道。
 *
 * 与 DOM 相关的部分（canvas / ImageBitmap）都写在函数内部，模块被导入时不会碰浏览器 API。
 */

/** 可打包的尺寸，顺序即写入 ICO 的顺序 */
export const ICO_SIZES = [16, 32, 48, 64, 128, 256];

/** 浏览器处理上限：再大也只会被缩到 256，白白吃内存 */
export const MAX_SOURCE_BYTES = 20 * 1024 * 1024;

/**
 * 把若干张 PNG 打包成 .ico。
 *
 * @param {Array<{size: number, png: Uint8Array}>} entries
 * @returns {Blob}
 */
export function buildIco(entries) {
    const header = new DataView(new ArrayBuffer(6));

    header.setUint16(0, 0, true); // reserved
    header.setUint16(2, 1, true); // type：1 表示图标
    header.setUint16(4, entries.length, true); // 图像数量

    const directory = new DataView(new ArrayBuffer(16 * entries.length));
    let offset = 6 + 16 * entries.length;

    entries.forEach((entry, index) => {
        const base = index * 16;
        // 256 在 ICO 里用 0 表示（宽高各占 1 字节，装不下 256）
        const dimension = entry.size >= 256 ? 0 : entry.size;

        directory.setUint8(base, dimension); // 宽
        directory.setUint8(base + 1, dimension); // 高
        directory.setUint8(base + 2, 0); // 调色板色数：真彩色填 0
        directory.setUint8(base + 3, 0); // 保留位
        directory.setUint16(base + 4, 1, true); // color planes
        directory.setUint16(base + 6, 32, true); // 每像素位数
        directory.setUint32(base + 8, entry.png.byteLength, true); // 图像数据长度
        directory.setUint32(base + 12, offset, true); // 图像数据偏移

        offset += entry.png.byteLength;
    });

    return new Blob([header.buffer, directory.buffer, ...entries.map((entry) => entry.png)], {
        type: 'image/x-icon',
    });
}

/**
 * 读入图片。GIF / 动图只取首帧，这是 canvas 的固有行为。
 *
 * @param {File} file
 * @returns {Promise<ImageBitmap|HTMLImageElement>}
 */
export async function loadBitmap(file) {
    if ('createImageBitmap' in window) {
        return createImageBitmap(file);
    }

    // 老浏览器兜底：<img> + ObjectURL
    const url = URL.createObjectURL(file);

    try {
        const image = new Image();

        image.src = url;
        await image.decode();

        return image;
    } finally {
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    }
}

/**
 * 取居中的正方形并缩放到指定尺寸。
 *
 * 非正方形的原图不拉伸，而是裁掉两侧（favicon 必须是正方形）；
 * 缩小时逐级减半，避免从几千像素一步压到 16px 时糊成一片。
 *
 * @param {ImageBitmap|HTMLImageElement} source
 * @param {number} size
 * @returns {HTMLCanvasElement}
 */
export function renderIcon(source, size) {
    const side = Math.min(source.width, source.height);
    const originX = (source.width - side) / 2;
    const originY = (source.height - side) / 2;

    let current = source;
    let currentSide = side;

    while (currentSide > size * 2) {
        const next = Math.max(size, Math.round(currentSide / 2));
        const step = document.createElement('canvas');
        const context = step.getContext('2d');

        step.width = next;
        step.height = next;
        context.imageSmoothingEnabled = true;
        context.imageSmoothingQuality = 'high';

        if (current === source) {
            context.drawImage(current, originX, originY, side, side, 0, 0, next, next);
        } else {
            context.drawImage(current, 0, 0, next, next);
        }

        current = step;
        currentSide = next;
    }

    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');

    canvas.width = size;
    canvas.height = size;
    context.imageSmoothingEnabled = true;
    context.imageSmoothingQuality = 'high';

    if (current === source) {
        context.drawImage(current, originX, originY, side, side, 0, 0, size, size);
    } else {
        context.drawImage(current, 0, 0, size, size);
    }

    return canvas;
}

/**
 * canvas → PNG Blob。
 *
 * @param {HTMLCanvasElement} canvas
 * @returns {Promise<Blob>}
 */
export function canvasToPng(canvas) {
    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (! blob) {
                reject(new Error('PNG 导出失败，请换一张图片再试'));

                return;
            }

            resolve(blob);
        }, 'image/png');
    });
}

/**
 * 一次生成多个尺寸并打包成 ICO。
 *
 * @param {ImageBitmap|HTMLImageElement} source
 * @param {number[]} sizes
 * @returns {Promise<{blob: Blob, items: Array<{size: number, blob: Blob}>}>}
 */
export async function createIco(source, sizes) {
    const items = [];

    for (const size of sizes) {
        const blob = await canvasToPng(renderIcon(source, size));

        items.push({ size, blob });
    }

    const blob = buildIco(
        await Promise.all(
            items.map(async (item) => ({
                size: item.size,
                png: new Uint8Array(await item.blob.arrayBuffer()),
            })),
        ),
    );

    return { blob, items };
}
