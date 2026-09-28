/**
 * 3D 地球：基于开源库 cobe（https://github.com/shuding/cobe，MIT 许可）的 WebGL 地球。
 *
 * 配色与参数取自 cobe 官方站点（浅色球体 + 深色大陆点阵）：
 * 注意这里的 dark/baseColor/mapBrightness 是一组配合值，单独调 dark 会让大陆不显示。
 *
 * 功能：自动旋转、拖拽自由旋转、暂停/重置视角、全屏（原生 API + 伪全屏降级）。
 */
import createGlobe from 'cobe';

/** 标记城市：location 为 [纬度, 经度] */
const CITY_MARKERS = [
    { location: [39.9042, 116.4074], size: 0.06 }, // 北京
    { location: [31.2304, 121.4737], size: 0.05 }, // 上海
    { location: [22.5431, 114.0579], size: 0.05 }, // 深圳
    { location: [30.5728, 104.0668], size: 0.04 }, // 成都
    { location: [35.6762, 139.6503], size: 0.05 }, // 东京
    { location: [37.5665, 126.978], size: 0.04 }, // 首尔
    { location: [40.7128, -74.006], size: 0.06 }, // 纽约
    { location: [51.5074, -0.1278], size: 0.05 }, // 伦敦
    { location: [48.8566, 2.3522], size: 0.05 }, // 巴黎
    { location: [-33.8688, 151.2093], size: 0.05 }, // 悉尼
];

/** 自动旋转速度（弧度 / 帧） */
const SPIN_SPEED = 0.005;
/** 垂直旋转限位，防止翻转 */
const THETA_LIMIT = 0.6;
/** 拖拽灵敏度 */
const DRAG_SENSITIVITY = 0.005;
/** 伪全屏降级时用的类名 */
const PSEUDO_CLASS = 'is-globe-pseudo-fullscreen';

const STYLES = `
#globe-stage:fullscreen,
#globe-stage.${PSEUDO_CLASS} {
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8fafc;
    padding: 2rem;
}
#globe-stage.${PSEUDO_CLASS} {
    position: fixed;
    inset: 0;
    z-index: 70;
}
#globe-stage:fullscreen canvas,
#globe-stage.${PSEUDO_CLASS} canvas {
    width: min(86vh, 86vw);
    height: min(86vh, 86vw);
    max-width: none;
}
body.has-globe-fullscreen {
    overflow: hidden;
}
`;

function init() {
    const canvas = document.querySelector('#globe-canvas');
    const stage = document.querySelector('#globe-stage');

    if (! canvas) {
        return;
    }

    if (! document.head.querySelector('[data-globe-style]')) {
        const style = document.createElement('style');
        style.setAttribute('data-globe-style', '');
        style.textContent = STYLES;
        document.head.append(style);
    }

    let globe = null;
    let phi = 0;
    let theta = 0;
    let spinning = true;
    let dragging = false;
    let lastX = 0;
    let lastY = 0;

    const size = () => Math.round(canvas.clientWidth || 600);

    const start = () => {
        if (globe) {
            return;
        }

        const side = size();

        globe = createGlobe(canvas, {
            devicePixelRatio: Math.min(window.devicePixelRatio || 1, 2),
            width: side,
            height: side,
            phi,
            theta,
            // 以下配色取自 cobe 官方站点：dark=0 + 白色 baseColor + mapBrightness=10
            // 组合出「浅色球体 + 深色大陆点阵」，单独改 dark 会看不到大陆
            dark: 0,
            diffuse: 1.5,
            mapSamples: 16000,
            mapBrightness: 10,
            baseColor: [1, 1, 1],
            markerColor: [0.3, 0.45, 0.85],
            glowColor: [0.94, 0.93, 0.91],
            markerElevation: 0,
            opacity: 0.85,
            markers: CITY_MARKERS,
            onRender: (state) => {
                if (spinning && ! dragging) {
                    phi += SPIN_SPEED;
                }

                state.phi = phi;
                state.theta = theta;
            },
        });
    };

    const destroy = () => {
        globe?.destroy();
        globe = null;
    };

    /** 容器尺寸变化（全屏 / 窗口缩放）后同步给 cobe */
    const resize = () => {
        if (! globe) {
            return;
        }

        const side = size();
        globe.update({ width: side, height: side });
    };

    /* ------------------------------ 拖拽旋转 ------------------------------ */

    canvas.addEventListener('pointerdown', (event) => {
        dragging = true;
        lastX = event.clientX;
        lastY = event.clientY;
        canvas.style.cursor = 'grabbing';
        canvas.setPointerCapture?.(event.pointerId);
    });

    canvas.addEventListener('pointermove', (event) => {
        if (! dragging) {
            return;
        }

        phi += (event.clientX - lastX) * DRAG_SENSITIVITY;
        theta = Math.max(
            -THETA_LIMIT,
            Math.min(THETA_LIMIT, theta + (event.clientY - lastY) * DRAG_SENSITIVITY),
        );
        lastX = event.clientX;
        lastY = event.clientY;
    });

    const stopDrag = () => {
        dragging = false;
        canvas.style.cursor = 'grab';
    };

    canvas.addEventListener('pointerup', stopDrag);
    canvas.addEventListener('pointercancel', stopDrag);

    /* ------------------------------ 控制按钮 ------------------------------ */

    const toggleButton = document.querySelector('#globe-toggle');
    const resetButton = document.querySelector('#globe-reset');

    toggleButton?.addEventListener('click', () => {
        spinning = ! spinning;
        toggleButton.textContent = spinning ? '暂停旋转' : '继续旋转';
    });

    resetButton?.addEventListener('click', () => {
        phi = 0;
        theta = 0;
    });

    /* -------------------------------- 全屏 -------------------------------- */

    const fullscreenButton = document.querySelector('#globe-fullscreen');
    const fullscreenLabel = document.querySelector('#globe-fullscreen-label');

    const isNative = () => document.fullscreenElement === stage;
    const isPseudo = () => Boolean(stage?.classList.contains(PSEUDO_CLASS));
    const isFullscreen = () => isNative() || isPseudo();

    const syncFullscreen = () => {
        const active = isFullscreen();

        document.body.classList.toggle('has-globe-fullscreen', active);

        if (fullscreenLabel) {
            fullscreenLabel.textContent = active ? '退出全屏' : '全屏';
        }

        fullscreenButton?.setAttribute('aria-pressed', active ? 'true' : 'false');

        // 等浏览器把布局切换完，再把新尺寸交给 cobe
        window.setTimeout(resize, 60);
    };

    const toggleFullscreen = async () => {
        if (! stage) {
            return;
        }

        if (isNative()) {
            await document.exitFullscreen?.();
            syncFullscreen();

            return;
        }

        if (isPseudo()) {
            stage.classList.remove(PSEUDO_CLASS);
            syncFullscreen();

            return;
        }

        try {
            if (typeof stage.requestFullscreen !== 'function') {
                throw new Error('fullscreen-unsupported');
            }

            await stage.requestFullscreen({ navigationUI: 'hide' });
            syncFullscreen();
        } catch {
            // iPhone Safari、嵌入式 WebView 等不支持全屏 API 时用浮层兜底
            stage.classList.add(PSEUDO_CLASS);
            syncFullscreen();
        }
    };

    fullscreenButton?.addEventListener('click', toggleFullscreen);
    document.addEventListener('fullscreenchange', syncFullscreen);
    window.addEventListener('resize', resize);

    // 尺寸同步兜底：canvas 自身尺寸一变（进/出全屏、窗口缩放、侧栏折叠）就重算
    const sizeObserver = typeof ResizeObserver === 'function' ? new ResizeObserver(resize) : null;
    sizeObserver?.observe(canvas);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isPseudo()) {
            stage.classList.remove(PSEUDO_CLASS);
            syncFullscreen();
        }
    });

    /* 离开页面（pjax 无刷新换页）时销毁 WebGL 实例，避免后台空转 */
    document.addEventListener('pjax:navigate', () => {
        sizeObserver?.disconnect();
        destroy();
    });

    start();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}
