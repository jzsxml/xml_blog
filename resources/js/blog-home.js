/**
 * 首页头部动效：泡泡上浮。
 *
 * 仿 vvhan.com 首页头部的 canvas 泡泡（其源码里叫 vh-paopao）：
 * 一片实心小白点从画面下方缓慢升起，透明度恒定，寿命耗尽后从底部再来一枚，
 * 数量按「每像素宽度 0.2 枚」计算（1280px 宽约 256 枚），整体克制、不抢文案。
 *
 * 用共用引擎（resources/js/lib/particles.js）的 bubbles 模式，
 * 尺寸自适应、DPR 适配、滚出视口自动暂停、prefers-reduced-motion 时不启动，均由引擎内建处理。
 *
 * 首页 hero 是亮色 indigo → violet 渐变，因此圆点用白色系。
 */

import { mountParticleField } from './lib/particles.js';

/** 配色：纯白 / indigo-50 / violet-100，在亮色渐变上像穿透而来的微光 */
const COLORS = [
    [255, 255, 255],
    [224, 231, 255], // indigo-50
    [237, 233, 254], // violet-100
];

let cleanup = null;

function boot() {
    cleanup?.();
    cleanup = null;

    const canvas = document.querySelector('[data-home-particles]');

    if (canvas instanceof HTMLCanvasElement) {
        cleanup = mountParticleField(canvas, {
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
}

if (typeof document !== 'undefined') {
    if (! window.__homeParticlesBound) {
        window.__homeParticlesBound = true;
        document.addEventListener('pjax:navigate', () => {
            cleanup?.();
            cleanup = null;
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
}
