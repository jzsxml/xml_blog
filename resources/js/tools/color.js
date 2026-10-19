import { copyText, initToolkit, toast } from './shared.js';

/**
 * 颜色选择与配色：HEX / RGB / HSL 互转、常用配色方案、CSS 渐变生成。
 *
 * 颜色计算全部在本地完成，配色结果与渐变代码都可以一键复制。
 */

const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

const normalizeHex = (value) => {
    let hex = String(value ?? '').trim().replace(/^#/, '');

    if (/^[0-9a-f]{3}$/i.test(hex)) {
        hex = hex.split('').map((char) => char + char).join('');
    }

    return /^[0-9a-f]{6}$/i.test(hex) ? `#${hex.toLowerCase()}` : null;
};

const hexToRgb = (hex) => {
    const value = normalizeHex(hex) ?? '#000000';

    return {
        r: parseInt(value.slice(1, 3), 16),
        g: parseInt(value.slice(3, 5), 16),
        b: parseInt(value.slice(5, 7), 16),
    };
};

const rgbToHex = ({ r, g, b }) => `#${[r, g, b].map((value) => clamp(Math.round(value), 0, 255).toString(16).padStart(2, '0')).join('')}`;

const rgbToHsl = ({ r, g, b }) => {
    const red = r / 255;
    const green = g / 255;
    const blue = b / 255;
    const max = Math.max(red, green, blue);
    const min = Math.min(red, green, blue);
    const delta = max - min;
    let hue = 0;

    if (delta !== 0) {
        if (max === red) {
            hue = ((green - blue) / delta) % 6;
        } else if (max === green) {
            hue = (blue - red) / delta + 2;
        } else {
            hue = (red - green) / delta + 4;
        }
    }

    hue = Math.round(hue * 60);

    if (hue < 0) {
        hue += 360;
    }

    const lightness = (max + min) / 2;
    const saturation = delta === 0 ? 0 : delta / (1 - Math.abs(2 * lightness - 1));

    return {
        h: hue,
        s: Math.round(saturation * 100),
        l: Math.round(lightness * 100),
    };
};

const hslToHex = (h, s, l) => {
    const hue = ((h % 360) + 360) % 360;
    const saturation = clamp(s, 0, 100) / 100;
    const lightness = clamp(l, 0, 100) / 100;
    const chroma = (1 - Math.abs(2 * lightness - 1)) * saturation;
    const x = chroma * (1 - Math.abs(((hue / 60) % 2) - 1));
    const m = lightness - chroma / 2;
    let rgb;

    if (hue < 60) {
        rgb = [chroma, x, 0];
    } else if (hue < 120) {
        rgb = [x, chroma, 0];
    } else if (hue < 180) {
        rgb = [0, chroma, x];
    } else if (hue < 240) {
        rgb = [0, x, chroma];
    } else if (hue < 300) {
        rgb = [x, 0, chroma];
    } else {
        rgb = [chroma, 0, x];
    }

    return rgbToHex({
        r: (rgb[0] + m) * 255,
        g: (rgb[1] + m) * 255,
        b: (rgb[2] + m) * 255,
    });
};

const TEXT_COLOR = (hex) => {
    const { r, g, b } = hexToRgb(hex);
    const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;

    return luminance > 0.62 ? '#0f172a' : '#ffffff';
};

const colorDistance = (a, b) => {
    const first = hexToRgb(a);
    const second = hexToRgb(b);

    return (first.r - second.r) ** 2 + (first.g - second.g) ** 2 + (first.b - second.b) ** 2;
};

const farthestColor = (colors, base) => colors.reduce(
    (best, color) => (colorDistance(color, base) > colorDistance(best, base) ? color : best),
    colors[0] ?? base,
);

const PALETTE_MODES = {
    mono: '单色渐变',
    analogous: '类似色',
    complementary: '互补色',
    triadic: '三角配色',
    split: '分裂互补',
    tetradic: '四方配色',
};

function buildPalette(hex, mode) {
    const { h, s, l } = rgbToHsl(hexToRgb(hex));
    const baseLightness = clamp(l, 18, 82);

    if (mode === 'mono') {
        return [18, 34, 50, 66, 82].map((lightness) => hslToHex(h, s, lightness));
    }

    const offsets = {
        analogous: [-60, -30, 0, 30, 60],
        complementary: [0, 0, 180, 180, 0],
        triadic: [0, 120, 240, 0, 120],
        split: [0, 150, 210, 0, 150],
        tetradic: [0, 90, 180, 270, 0],
    }[mode] ?? [0, 0, 0, 0, 0];

    return offsets.map((offset, index) => {
        const lightness = clamp(baseLightness + (index - 2) * 8, 18, 84);

        return hslToHex(h + offset, s, lightness);
    });
}

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();

    const picker = root.querySelector('#cl-main');
    const hexInput = root.querySelector('#cl-hex');
    const rgbText = root.querySelector('#cl-rgb');
    const hslText = root.querySelector('#cl-hsl');
    const modeSelect = root.querySelector('#cl-mode');
    const generateButton = root.querySelector('#cl-generate');
    const randomButton = root.querySelector('#cl-random');
    const palette = root.querySelector('#cl-palette');
    const gradientStart = root.querySelector('#cl-start');
    const gradientEnd = root.querySelector('#cl-end');
    const gradientAngle = root.querySelector('#cl-angle');
    const gradientLabel = root.querySelector('#cl-angle-label');
    const gradientPreview = root.querySelector('#cl-gradient');
    const gradientCode = root.querySelector('#cl-code');
    const gradientCopy = root.querySelector('#cl-copy');

    let main = '#6366f1';
    let colors = [];

    const renderMain = () => {
        const rgb = hexToRgb(main);
        const hsl = rgbToHsl(rgb);

        picker.value = main;
        hexInput.value = main;
        rgbText.textContent = `rgb(${rgb.r}, ${rgb.g}, ${rgb.b})`;
        hslText.textContent = `hsl(${hsl.h}, ${hsl.s}%, ${hsl.l}%)`;
        gradientStart.value = main;

        if (! gradientEnd.value) {
            gradientEnd.value = main;
        }

        renderGradient();
    };

    const renderPalette = () => {
        palette.replaceChildren();

        colors.forEach((color) => {
            const item = document.createElement('button');

            item.type = 'button';
            item.className = 'flex min-h-24 flex-col justify-between rounded-xl border border-slate-200 p-3 text-left transition hover:-translate-y-0.5 hover:shadow-md';
            item.style.backgroundColor = color;
            item.style.color = TEXT_COLOR(color);
            item.title = '点击复制色值';

            const hex = document.createElement('span');
            hex.className = 'font-mono text-sm font-semibold';
            hex.textContent = color.toUpperCase();

            const hint = document.createElement('span');
            hint.className = 'text-[11px] opacity-70';
            hint.textContent = '点击复制';

            item.append(hex, hint);
            item.addEventListener('click', () => copyText(color.toUpperCase(), `已复制 ${color.toUpperCase()}`));
            palette.append(item);
        });
    };

    const renderGradient = () => {
        const angle = Number(gradientAngle.value);
        const css = `linear-gradient(${angle}deg, ${gradientStart.value}, ${gradientEnd.value})`;

        gradientPreview.style.background = css;
        gradientCode.textContent = `background: ${css};`;
        gradientLabel.textContent = `${angle}°`;
    };

    const generate = () => {
        const hex = normalizeHex(hexInput.value) ?? main;

        main = hex;
        colors = buildPalette(hex, modeSelect.value);
        gradientEnd.value = farthestColor(colors, hex);
        renderMain();
        renderPalette();
        toast(`已生成「${PALETTE_MODES[modeSelect.value]}」配色`);
    };

    picker.addEventListener('input', () => {
        main = picker.value;
        renderMain();
    });

    hexInput.addEventListener('input', () => {
        const hex = normalizeHex(hexInput.value);

        if (hex) {
            main = hex;
            renderMain();
            colors = buildPalette(hex, modeSelect.value);
            renderPalette();
        }
    });

    hexInput.addEventListener('blur', () => {
        if (! normalizeHex(hexInput.value)) {
            hexInput.value = main;
        }
    });

    generateButton.addEventListener('click', generate);

    randomButton.addEventListener('click', () => {
        main = `#${Math.floor(Math.random() * 0xffffff).toString(16).padStart(6, '0')}`;
        colors = buildPalette(main, modeSelect.value);
        gradientEnd.value = farthestColor(colors, main);
        renderMain();
        renderPalette();
    });

    modeSelect.addEventListener('change', generate);
    gradientStart.addEventListener('input', renderGradient);
    gradientEnd.addEventListener('input', renderGradient);
    gradientAngle.addEventListener('input', renderGradient);

    gradientCopy.addEventListener('click', () => {
        copyText(gradientCode.textContent, '已复制渐变 CSS');
    });

    colors = buildPalette(main, modeSelect.value);
    gradientEnd.value = farthestColor(colors, main);
    renderMain();
    renderPalette();
    renderGradient();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
