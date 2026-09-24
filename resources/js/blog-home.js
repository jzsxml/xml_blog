/**
 * 首页头部动效：时空隧道。
 *
 * 用共用引擎（resources/js/lib/particles.js）的 tunnel 模式：
 *  - 星点从画面中心向外飞出，越靠外越快越大，形成「穿梭」的纵深；
 *  - 只有 2 条极淡的同心圆环向外扩散，充当隧道壁，不画任何线段；
 *  - 不做指针互动、不闪烁，保持简洁，避免干扰首屏文案与搜索。
 *
 * 首页 hero 是亮色 indigo → violet 渐变，因此粒子用白色系。
 */

import { mountParticleField } from './lib/particles.js';

/** 配色：白 / indigo-50 / violet-100，在亮色渐变上像穿透而来的星点 */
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
            colors: COLORS,
            mode: 'tunnel',
            density: 9000,     // 星点数量克制，保持简洁
            minCount: 14,
            maxCount: 44,
            speed: [26, 78],
            rings: 2,
            opacity: 0.9,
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
