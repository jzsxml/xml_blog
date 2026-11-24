/**
 * 首页头部动效。
 *
 * 1. 泡泡上浮。
 * 仿 vvhan.com 首页头部的 canvas 泡泡（其源码里叫 vh-paopao）：
 * 一片实心小白点从画面下方缓慢升起，透明度恒定，寿命耗尽后从底部再来一枚，
 * 数量按「每像素宽度 0.2 枚」计算（1280px 宽约 256 枚），整体克制、不抢文案。
 * 用共用引擎（resources/js/lib/particles.js）的 bubbles 模式，
 * 尺寸自适应、DPR 适配、滚出视口自动暂停、prefers-reduced-motion 时不启动，均由引擎内建处理。
 *
 * 2. 开场白打字机。
 * 服务端每次随机挑几句文案（app/Support/HomeVerses.php），这里随机取其中一句逐字打出，
 * 打完就定格 —— 不擦除、不换句、不轮播；想看别的句子就刷新页面。
 * 光标是 .hero-caret 的 CSS 硬闪（见 resources/css/app.css）。
 */

import { mountParticleField } from './lib/particles.js';

/** 配色：纯白 / indigo-50 / violet-100，在亮色渐变上像穿透而来的微光 */
const COLORS = [
    [255, 255, 255],
    [224, 231, 255], // indigo-50
    [237, 233, 254], // violet-100
];

/** 打字节奏（毫秒）：逐字间隔 + 随机抖动，读起来更像真的在敲键盘 */
const TYPE_DELAY = 95;
const TYPE_JITTER = 70;
const START_DELAY = 600;

/**
 * pjax 每次换页都会重新注入并执行本脚本，而 pjax:navigate 监听只绑一次，
 * 所以清理句柄放在 window 上，保证收掉的是「最新一次」挂载，而不是首个模块实例的。
 */
const state = (window.__homeEffects ??= { particle: null, typing: null, searchShortcut: null });

/**
 * 挂载打字机，返回清理函数（没有可用的文案时返回 null）。
 */
function mountTypewriter(root) {
    if (! (root instanceof HTMLElement)) {
        return null;
    }

    const text = root.querySelector('[data-hero-typing-text]');

    if (! (text instanceof HTMLElement)) {
        return null;
    }

    let lines = [];

    try {
        const parsed = JSON.parse(root.dataset.heroTypingLines ?? '[]');
        lines = Array.isArray(parsed)
            ? parsed.filter((line) => typeof line === 'string' && line.trim() !== '')
            : [];
    } catch {
        lines = [];
    }

    if (lines.length === 0) {
        return null;
    }

    // 本次要展示的那一句：从候选里随机挑，所以刷新后不会总是同一句
    const line = lines[Math.floor(Math.random() * lines.length)];

    // 尊重系统「减少动态效果」：直接给出这一句，不做逐字动画
    if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
        text.textContent = line;

        return null;
    }

    let typed = 0;
    let timer = 0;

    const step = () => {
        typed = Math.min(line.length, typed + 1);
        text.textContent = line.slice(0, typed);

        // 打完即定格：不擦除、不换下一句，也定时不换稿
        if (typed >= line.length) {
            return;
        }

        timer = window.setTimeout(step, TYPE_DELAY + Math.random() * TYPE_JITTER);
    };

    timer = window.setTimeout(step, START_DELAY);

    return () => window.clearTimeout(timer);
}

function teardown() {
    state.particle?.();
    state.typing?.();
    state.searchShortcut?.();
    state.particle = null;
    state.typing = null;
    state.searchShortcut = null;
}

function bindSearchShortcut() {
    const input = document.querySelector('[data-home-search]');

    if (! (input instanceof HTMLInputElement)) {
        return null;
    }

    const onKeyDown = (event) => {
        const tag = (event.target?.tagName || '').toLowerCase();

        if (event.key !== '/' || tag === 'input' || tag === 'textarea' || tag === 'select' || event.target?.isContentEditable) {
            return;
        }

        if (! window.location.pathname.match(/^\/?$/)) {
            return;
        }

        event.preventDefault();
        input.focus();
        input.select?.();
    };

    document.addEventListener('keydown', onKeyDown);

    return () => document.removeEventListener('keydown', onKeyDown);
}

function boot() {
    teardown();

    const canvas = document.querySelector('[data-home-particles]');

    if (canvas instanceof HTMLCanvasElement) {
        state.particle = mountParticleField(canvas, {
            mode: 'bubbles',
            colors: COLORS,
            minCount: 60,
            maxCount: 320,
            bubbleRadius: 10,    // 实际半径 = 10 × (0.1~0.4) → 1~4px
            bubbleDensity: 0.2,  // 数量 = 画布宽度 × 0.2
            bubbleAlpha: 0.4,    // 白色 40%，与参考站一致
            bubbleLife: [6, 28], // 单枚存活 6~28 秒后回收
            speed: [6, 36],      // 约 0.1~0.6px/帧，缓慢上浮
        });
    }

    state.typing = mountTypewriter(document.querySelector('[data-hero-typing]'));
    state.searchShortcut = bindSearchShortcut();
}

if (typeof document !== 'undefined') {
    if (! window.__homeParticlesBound) {
        window.__homeParticlesBound = true;
        document.addEventListener('pjax:navigate', teardown);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
}
