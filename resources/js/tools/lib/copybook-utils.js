/**
 * 字帖排版的纯计算：取字、重复、分页与页面布局。
 *
 * 不做任何绘制，方便单独验证；A4 尺寸按 96 DPI 计（794 × 1123），
 * 绘制时再按倍率放大，保证导出与打印都清晰。
 */

export const PAGE_WIDTH = 794;
export const PAGE_HEIGHT = 1123;
export const MARGIN = 56;
export const HEADER_HEIGHT = 72;
export const FOOTER_HEIGHT = 32;

export const CELL_SIZES = [
    { id: 'large', label: '大格（72）', size: 72 },
    { id: 'medium', label: '中格（56）', size: 56 },
    { id: 'small', label: '小格（44）', size: 44 },
];

export const GRID_STYLES = [
    { id: 'tian', label: '田字格' },
    { id: 'mi', label: '米字格' },
    { id: 'hui', label: '回宫格' },
    { id: 'plain', label: '方格' },
];

export const TRACE_STYLES = [
    { id: 'trace', label: '浅灰描红' },
    { id: 'hollow', label: '空心描边' },
    { id: 'solid', label: '实心' },
];

export const FONTS = [
    { id: 'kai', label: '楷体', stack: '"KaiTi", "STKaiti", "Kaiti SC", "楷体", serif' },
    { id: 'song', label: '宋体', stack: '"SimSun", "Songti SC", "宋体", serif' },
    { id: 'hei', label: '黑体', stack: '"SimHei", "Heiti SC", "Microsoft YaHei", "黑体", sans-serif' },
];

/**
 * 取要练的字：去掉空白与标点，只留汉字。
 *
 * 拼音接口按汉字逐个返回，标点会被丢掉；先去标点才能和拼音一一对应。
 *
 * @param {string} text
 * @returns {string[]}
 */
export function toCharacters(text) {
    return Array.from(String(text ?? '').replace(/\s+/g, '')).filter((char) => /\p{Script=Han}/u.test(char));
}

/**
 * 把界面上的重复次数收敛到 1–6；非法值回落到默认 3。
 *
 * @param {string|number} value
 * @returns {number}
 */
export function clampRepeat(value) {
    const times = Math.trunc(Number(value));

    return Number.isFinite(times) ? Math.min(6, Math.max(1, times)) : 3;
}

/**
 * 把「每字重复」的界面值换算成实际重复次数。
 *
 * 传 'row' 表示「整行重复」：一个字占满一整行，也就是重复「每行格数」遍。
 *
 * @param {string|number} value 1–6 或 'row'
 * @param {number} cols 每行格数
 * @returns {number}
 */
export function resolveRepeat(value, cols = 12) {
    if (value === 'row') {
        return Math.max(1, Math.trunc(Number(cols)) || 1);
    }

    return clampRepeat(value);
}

/**
 * 每个字重复若干遍，排成练字序列。
 *
 * 传 'row' 时每字重复「每行格数」遍，正好占满一行；
 * 每页格数是「行数 × 每行格数」，所以分页边界也始终落在整行上。
 *
 * @param {string[]} characters
 * @param {number|'row'} repeat 1–6 或整行
 * @param {number} cols 每行格数（整行重复时需要）
 * @returns {string[]}
 */
export function buildSequence(characters, repeat = 3, cols = 12) {
    const times = resolveRepeat(repeat, cols);
    const sequence = [];

    characters.forEach((char) => {
        for (let i = 0; i < times; i++) {
            sequence.push(char);
        }
    });

    return sequence;
}

/**
 * 把「大/中/小」（或直接的像素值）解析成格子像素。
 *
 * 下拉框的 value 是 large/medium/small 这类字符串，直接 Number() 会得到 NaN，
 * 所以统一在这里换算出数字，避免把 NaN 带进布局计算。
 *
 * @param {string|number} id
 * @returns {number}
 */
export function resolveCellSize(id) {
    const found = CELL_SIZES.find((item) => item.id === id || String(item.size) === String(id));

    return found ? found.size : CELL_SIZES[1].size;
}

/**
 * 按格子大小算出每页几列几行。
 *
 * @param {{cell: number, pageWidth?: number, pageHeight?: number, margin?: number, headerHeight?: number, footerHeight?: number}} options
 * @returns {{cols: number, rows: number, perPage: number, gridWidth: number, gridHeight: number, originX: number, originY: number}}
 */
export function computeLayout({
    cell,
    pageWidth = PAGE_WIDTH,
    pageHeight = PAGE_HEIGHT,
    margin = MARGIN,
    headerHeight = HEADER_HEIGHT,
    footerHeight = FOOTER_HEIGHT,
}) {
    const usableWidth = pageWidth - margin * 2;
    const usableHeight = pageHeight - margin * 2 - headerHeight - footerHeight;
    const cols = Math.max(1, Math.floor(usableWidth / cell));
    const rows = Math.max(1, Math.floor(usableHeight / cell));

    return {
        cols,
        rows,
        perPage: cols * rows,
        gridWidth: cols * cell,
        gridHeight: rows * cell,
        // 网格居中，左右留白对称
        originX: margin + Math.floor((usableWidth - cols * cell) / 2),
        originY: margin + headerHeight,
    };
}

/**
 * 把序列切成每页一段。
 *
 * @param {string[]} sequence
 * @param {number} perPage
 * @returns {string[][]}
 */
export function paginate(sequence, perPage) {
    if (perPage <= 0) {
        return [];
    }

    const pages = [];

    for (let i = 0; i < sequence.length; i += perPage) {
        pages.push(sequence.slice(i, i + perPage));
    }

    return pages;
}
