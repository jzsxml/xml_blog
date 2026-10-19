import { initToolkit, toast } from './shared.js';

/**
 * 应援文字：把手机或电脑变成全屏应援灯牌。
 * 支持静态、滚动、闪烁、呼吸四种效果，字号、颜色、背景与字体可调，
 * 设置自动保存在浏览器本地，适合演唱会、球赛、生日与活动现场。
 */

const STORAGE_KEY = 'tools:cheer-text';

const DEFAULT_SETTINGS = {
    text: '加油！你是最棒的',
    effect: 'static',
    font: 'sans',
    size: 100,
    speed: 8,
    color: '#ffffff',
    bg: '#111827',
    bgStyle: 'neon',
    bold: true,
    outline: false,
};

const EFFECTS = ['static', 'scroll', 'blink', 'breathe'];
const FONTS = ['sans', 'serif', 'kai', 'round'];
const BG_STYLES = ['solid', 'neon', 'sunset', 'starry', 'led'];

const FONT_STACKS = {
    sans: '"PingFang SC", "Microsoft YaHei", "Noto Sans SC", system-ui, sans-serif',
    serif: '"Songti SC", "SimSun", "Noto Serif SC", serif',
    kai: '"Kaiti SC", "KaiTi", "STKaiti", serif',
    round: '"Yuanti SC", "YouYuan", "PingFang SC", system-ui, sans-serif',
};

const PRESETS = ['加油！', '你是最棒的', '生日快乐', '永远支持你', '冠军属于我们', '辛苦了，我爱你'];

const clampInt = (value, min, max, fallback) => {
    const number = Number.parseInt(value, 10);

    if (! Number.isFinite(number)) {
        return fallback;
    }

    return Math.min(max, Math.max(min, number));
};

const isHexColor = (value) => typeof value === 'string' && /^#[0-9a-f]{6}$/i.test(value);

function init() {
    const root = document.querySelector('[data-tool]');

    if (! root) {
        return;
    }

    initToolkit();

    const stage = root.querySelector('#ct-stage');
    const textArea = root.querySelector('#ct-text');
    const presetBox = root.querySelector('#ct-presets');
    const effectSelect = root.querySelector('#ct-effect');
    const fontSelect = root.querySelector('#ct-font');
    const bgStyleSelect = root.querySelector('#ct-bg-style');
    const sizeRange = root.querySelector('#ct-size');
    const sizeOutput = root.querySelector('#ct-size-value');
    const speedRange = root.querySelector('#ct-speed');
    const speedOutput = root.querySelector('#ct-speed-value');
    const speedRow = root.querySelector('#ct-speed-row');
    const colorInput = root.querySelector('#ct-color');
    const bgInput = root.querySelector('#ct-bg');
    const boldToggle = root.querySelector('#ct-bold');
    const outlineToggle = root.querySelector('#ct-outline');
    const fullscreenButton = root.querySelector('#ct-fullscreen');
    const expandButton = root.querySelector('#ct-expand');
    const exitButton = root.querySelector('#ct-exit');
    const resetButton = root.querySelector('#ct-reset');
    const themeButtons = root.querySelectorAll('[data-ct-theme]');
    const textNode = root.querySelector('#ct-text-main');
    const copyNode = root.querySelector('#ct-text-copy');

    const settings = { ...DEFAULT_SETTINGS };
    let saveTimer = 0;

    const readText = () => textArea.value.trim() || '加油！';

    const apply = () => {
        stage.dataset.effect = settings.effect;
        stage.dataset.bg = settings.bgStyle;
        stage.style.setProperty('--ct-size', String(settings.size));
        stage.style.setProperty('--ct-duration', `${settings.speed}s`);
        stage.style.setProperty('--ct-color', settings.color);
        stage.style.setProperty('--ct-bg', settings.bg);
        stage.style.fontFamily = FONT_STACKS[settings.font];
        stage.classList.toggle('is-bold', settings.bold);
        stage.classList.toggle('is-outline', settings.outline);

        textNode.textContent = readText();
        copyNode.textContent = readText();

        sizeOutput.textContent = `${settings.size}%`;
        speedOutput.textContent = `${settings.speed} 秒`;
        speedRow.classList.toggle('opacity-50', settings.effect !== 'scroll');
        speedRange.disabled = settings.effect !== 'scroll';
        effectSelect.value = settings.effect;
        fontSelect.value = settings.font;
        bgStyleSelect.value = settings.bgStyle;
        colorInput.value = settings.color;
        bgInput.value = settings.bg;
        boldToggle.checked = settings.bold;
        outlineToggle.checked = settings.outline;
    };

    const save = () => {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(settings));
        } catch {
            // 隐私模式下忽略保存失败
        }
    };

    const scheduleSave = () => {
        window.clearTimeout(saveTimer);
        saveTimer = window.setTimeout(save, 200);
    };

    const load = () => {
        let data = null;

        try {
            data = JSON.parse(window.localStorage.getItem(STORAGE_KEY) ?? 'null');
        } catch {
            data = null;
        }

        if (! data || typeof data !== 'object') {
            return;
        }

        settings.text = typeof data.text === 'string' && data.text.trim()
            ? data.text.slice(0, 120)
            : DEFAULT_SETTINGS.text;
        settings.effect = EFFECTS.includes(data.effect) ? data.effect : DEFAULT_SETTINGS.effect;
        settings.font = FONTS.includes(data.font) ? data.font : DEFAULT_SETTINGS.font;
        settings.size = clampInt(data.size, 40, 220, DEFAULT_SETTINGS.size);
        settings.speed = clampInt(data.speed, 3, 20, DEFAULT_SETTINGS.speed);
        settings.color = isHexColor(data.color) ? data.color : DEFAULT_SETTINGS.color;
        settings.bg = isHexColor(data.bg) ? data.bg : DEFAULT_SETTINGS.bg;
        settings.bgStyle = BG_STYLES.includes(data.bgStyle) ? data.bgStyle : DEFAULT_SETTINGS.bgStyle;
        settings.bold = data.bold !== false;
        settings.outline = data.outline === true;
    };

    const updateText = () => {
        settings.text = textArea.value.slice(0, 120);
        textNode.textContent = readText();
        copyNode.textContent = readText();
        scheduleSave();
    };

    textArea.addEventListener('input', updateText);

    PRESETS.forEach((preset) => {
        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'tool-chip';
        button.textContent = preset;
        button.addEventListener('click', () => {
            textArea.value = preset;
            settings.text = preset;
            apply();
            save();
        });
        presetBox.append(button);
    });

    effectSelect.addEventListener('change', () => {
        settings.effect = EFFECTS.includes(effectSelect.value) ? effectSelect.value : 'static';
        apply();
        save();
    });

    fontSelect.addEventListener('change', () => {
        settings.font = FONTS.includes(fontSelect.value) ? fontSelect.value : 'sans';
        apply();
        save();
    });

    bgStyleSelect.addEventListener('change', () => {
        settings.bgStyle = BG_STYLES.includes(bgStyleSelect.value) ? bgStyleSelect.value : 'solid';
        apply();
        save();
    });

    sizeRange.addEventListener('input', () => {
        settings.size = clampInt(sizeRange.value, 40, 220, 100);
        apply();
        scheduleSave();
    });

    speedRange.addEventListener('input', () => {
        settings.speed = clampInt(speedRange.value, 3, 20, 8);
        apply();
        scheduleSave();
    });

    colorInput.addEventListener('input', () => {
        settings.color = colorInput.value;
        apply();
        scheduleSave();
    });

    bgInput.addEventListener('input', () => {
        settings.bg = bgInput.value;
        settings.bgStyle = 'solid';
        apply();
        scheduleSave();
    });

    boldToggle.addEventListener('change', () => {
        settings.bold = boldToggle.checked;
        apply();
        save();
    });

    outlineToggle.addEventListener('change', () => {
        settings.outline = outlineToggle.checked;
        apply();
        save();
    });

    themeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const theme = button.dataset.ctTheme;

            settings.color = button.dataset.text ?? settings.color;
            settings.bg = button.dataset.bg ?? settings.bg;
            settings.bgStyle = theme ?? 'solid';
            apply();
            save();
        });
    });

    resetButton.addEventListener('click', () => {
        Object.assign(settings, DEFAULT_SETTINGS);
        textArea.value = settings.text;
        apply();
        save();
        toast('已恢复默认设置');
    });

    const toggleFullscreen = async () => {
        if (document.fullscreenElement === stage) {
            await document.exitFullscreen?.();

            return;
        }

        if (! stage.requestFullscreen) {
            toast('当前浏览器不支持全屏，请尝试横屏或系统投屏。', 'error');

            return;
        }

        try {
            await stage.requestFullscreen();
        } catch {
            toast('进入全屏失败，请检查浏览器的全屏权限。', 'error');
        }
    };

    fullscreenButton.addEventListener('click', toggleFullscreen);
    expandButton.addEventListener('click', (event) => {
        event.stopPropagation();
        toggleFullscreen();
    });
    exitButton.addEventListener('click', (event) => {
        event.stopPropagation();
        document.exitFullscreen?.();
    });
    stage.addEventListener('dblclick', toggleFullscreen);

    document.addEventListener('fullscreenchange', () => {
        const active = document.fullscreenElement === stage;

        exitButton.classList.toggle('hidden', ! active);
        expandButton.classList.toggle('hidden', active);
        stage.classList.toggle('is-fullscreen', active);
        fullscreenButton.textContent = active ? '退出全屏' : '全屏应援';
    });

    load();
    textArea.value = settings.text;
    apply();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
