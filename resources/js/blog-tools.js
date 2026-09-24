/**
 * 在线工具头部动效：电路走线。
 *
 * 用共用引擎（resources/js/lib/particles.js）的 circuit 模式，贴合「工具集合」的技术气质：
 *  - 横平竖直、对齐网格的 PCB 走线，端点与拐点是小小的方点；
 *  - 每条走线上有一颗数据脉冲沿线流动（带拖尾），像工具在运转、数据在跑；
 *  - 鼠标是「探测笔」：靠近的走线会变亮变粗、节点放大、脉冲提速，像被接通了电路；
 *  - 走线数量克制（7 条），深色底上用 indigo / violet / cyan，不抢正文。
 */

import { mountParticleField } from './lib/particles.js';

/** 配色：与头部 indigo → slate 渐变呼应 */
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

    const canvas = document.querySelector('[data-tools-particles]');

    if (canvas instanceof HTMLCanvasElement) {
        cleanup = mountParticleField(canvas, {
            colors: COLORS,
            mode: 'circuit',
            wires: 7,
            gridSize: 36,
            pointer: 1,
            opacity: 0.95,
        });
    }
}

if (typeof document !== 'undefined') {
    if (! window.__toolsParticlesBound) {
        window.__toolsParticlesBound = true;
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
