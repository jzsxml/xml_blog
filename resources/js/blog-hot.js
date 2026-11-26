/**
 * 热榜头部动效：上升粒子 + 实时时钟。
 *
 * 粒子用共用引擎（resources/js/lib/particles.js）的 rise 模式：
 * 从底部升腾、接近顶部淡出，配合「热度上升」的主题。
 * 时钟是真实的当前时间，让「实时更新」不只是一句文案。
 */

import { mountParticleField } from './lib/particles.js';
import { initHotRefresh } from './blog-hot-refresh.js';

/** 粒子配色：与头部 rose → slate 渐变呼应 */
const COLORS = [
    [251, 113, 133], // rose-400
    [253, 164, 175], // rose-300
    [252, 211, 77],  // amber-300
    [255, 255, 255],
];

/** 顶部「实时更新」徽标里的秒级时钟 */
function startClock(element) {
    const pad = (value) => String(value).padStart(2, '0');

    const tick = () => {
        const now = new Date();

        element.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
    };

    tick();

    const timer = window.setInterval(tick, 1000);

    return () => window.clearInterval(timer);
}

let cleanups = [];

function teardown() {
    cleanups.forEach((cleanup) => cleanup?.());
    cleanups = [];
}

function boot() {
    teardown();

    const canvas = document.querySelector('[data-hot-particles]');

    if (canvas instanceof HTMLCanvasElement) {
        cleanups.push(mountParticleField(canvas, {
            colors: COLORS,
            mode: 'rise',
            density: 8200,
            radius: [1.1, 3.5],
            speed: [7, 31],
            sway: [5, 21],
        }));
    }

    document.querySelectorAll('[data-hot-clock]').forEach((element) => {
        cleanups.push(startClock(element));
    });
}

if (typeof document !== 'undefined') {
    initHotRefresh();

    // pjax 换页时收尾（只绑一次，脚本会被反复注入）
    if (! window.__hotParticlesBound) {
        window.__hotParticlesBound = true;
        document.addEventListener('pjax:navigate', teardown);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
}
