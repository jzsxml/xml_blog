/**
 * 收藏夹头部动效：漂浮游走的萤光粒子。
 *
 * 用共用引擎（resources/js/lib/particles.js）的 float 模式，和热榜的「上升火星」区分开：
 *  - 粒子在画布内自由飘移 + 环绕边界，永远不会消失；
 *  - 约四成粒子带呼吸式闪烁，像偶尔亮起的新发现；
 *  - 鼠标靠近时粒子轻微聚拢，离开后自然散开，增加「活跃」的手感（触屏设备无副作用）。
 */

import { mountParticleField } from './lib/particles.js';

/** 粒子配色：与头部 emerald → slate 渐变呼应，掺少量暖色点亮 */
const COLORS = [
    [110, 231, 183], // emerald-300
    [94, 234, 212],  // teal-300
    [209, 250, 229], // emerald-100
    [253, 230, 138], // amber-200（少量暖色）
];

let cleanup = null;

function boot() {
    cleanup?.();
    cleanup = null;

    const canvas = document.querySelector('[data-bookmarks-particles]');

    if (canvas instanceof HTMLCanvasElement) {
        cleanup = mountParticleField(canvas, {
            colors: COLORS,
            mode: 'float',
            density: 9000,
            minCount: 16,
            maxCount: 90,
            radius: [0.9, 2.7],
            speed: [5, 15],
            sway: [3, 10],
            twinkle: 0.4,
            pointer: 1,
            opacity: 0.8,
        });
    }
}

if (typeof document !== 'undefined') {
    if (! window.__bookmarksParticlesBound) {
        window.__bookmarksParticlesBound = true;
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
