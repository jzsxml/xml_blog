/**
 * 资源下载头部动效：流光掠过。
 *
 * 用共用引擎（resources/js/lib/particles.js）的 sweep 模式：
 *  - 粒子沿统一方向（向右上）快速掠过，速度分布拉开档次，少数「流星」明显更快；
 *  - 速度越快拖尾拉得越长，整体呈现「加速高效」的动感；
 *  - 鼠标靠近的粒子会被临时提速（像被加速引擎推了一把），移开后回归；
 *  - 粒子出界后从入流一侧重生，保持源源不断的流动感。
 */

import { mountParticleField } from './lib/particles.js';

/** 粒子配色：与头部 indigo → slate 渐变呼应，掺少量青色增强科技感 */
const COLORS = [
    [165, 180, 252], // indigo-300
    [196, 181, 253], // violet-300
    [165, 243, 252], // cyan-200
    [255, 255, 255],
];

let cleanup = null;

function boot() {
    cleanup?.();
    cleanup = null;

    const canvas = document.querySelector('[data-resources-particles]');

    if (canvas instanceof HTMLCanvasElement) {
        cleanup = mountParticleField(canvas, {
            colors: COLORS,
            mode: 'sweep',
            baseAngle: -0.55,   // 朝右上约 -32°
            spread: 0.38,
            density: 8600,
            minCount: 20,
            maxCount: 100,
            radius: [0.8, 2.4],
            speed: [10, 95],
            sway: [2, 6],
            twinkle: 0.22,
            pointer: 1.4,
            opacity: 0.9,
            fadeZone: 0.5,
        });
    }
}

if (typeof document !== 'undefined') {
    if (! window.__resourcesParticlesBound) {
        window.__resourcesParticlesBound = true;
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
