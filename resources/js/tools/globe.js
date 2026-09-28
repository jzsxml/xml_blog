/**
 * 3D 地球：基于开源库 cobe（https://github.com/shuding/cobe，MIT 许可）的 WebGL 地球。
 *
 * 配色与参数取自 cobe 官方站点（浅色球体 + 深色大陆点阵）：
 * 注意这里的 dark/baseColor/mapBrightness 是一组配合值，单独调 dark 会让大陆不显示。
 *
 * 功能：自动旋转、拖拽自由旋转、暂停/重置视角、全屏（原生 API + 伪全屏降级）。
 *
 * 注意：cobe v2 移除了 v1 的 onRender 回调与内部渲染循环，动画必须由外部
 * 每帧调用 globe.update({ phi, theta }) 驱动（见下方 animate()）。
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

/** 地球半径：与 cobe shader 中 sqrt(0.64) 一致，保证标签贴合球面 */
const GLOBE_RADIUS = 0.8;

/** 国家 / 地区信息：location 为 [纬度, 经度]，锚点取该国的代表性位置 */
const REGIONS = [
    { name: '中国', en: 'China', flag: '🇨🇳', location: [35, 105], capital: '北京', continent: '亚洲', population: '约 14.1 亿', timezone: 'UTC+8' },
    { name: '日本', en: 'Japan', flag: '🇯🇵', location: [36, 138], capital: '东京', continent: '亚洲', population: '约 1.24 亿', timezone: 'UTC+9' },
    { name: '韩国', en: 'South Korea', flag: '🇰🇷', location: [36.5, 127.8], capital: '首尔', continent: '亚洲', population: '约 5200 万', timezone: 'UTC+9' },
    { name: '印度', en: 'India', flag: '🇮🇳', location: [22, 79], capital: '新德里', continent: '亚洲', population: '约 14.4 亿', timezone: 'UTC+5:30' },
    { name: '印度尼西亚', en: 'Indonesia', flag: '🇮🇩', location: [-2, 118], capital: '雅加达', continent: '亚洲', population: '约 2.8 亿', timezone: 'UTC+7 ~ +9' },
    { name: '沙特阿拉伯', en: 'Saudi Arabia', flag: '🇸🇦', location: [24, 45], capital: '利雅得', continent: '亚洲', population: '约 3700 万', timezone: 'UTC+3' },
    { name: '哈萨克斯坦', en: 'Kazakhstan', flag: '🇰🇿', location: [48, 67], capital: '阿斯塔纳', continent: '亚洲', population: '约 2000 万', timezone: 'UTC+5 ~ +6' },
    { name: '俄罗斯', en: 'Russia', flag: '🇷🇺', location: [60, 92], capital: '莫斯科', continent: '欧洲 / 亚洲', population: '约 1.44 亿', timezone: 'UTC+3 ~ +12' },
    { name: '德国', en: 'Germany', flag: '🇩🇪', location: [51, 10], capital: '柏林', continent: '欧洲', population: '约 8400 万', timezone: 'UTC+1' },
    { name: '法国', en: 'France', flag: '🇫🇷', location: [46.5, 2.5], capital: '巴黎', continent: '欧洲', population: '约 6800 万', timezone: 'UTC+1' },
    { name: '英国', en: 'United Kingdom', flag: '🇬🇧', location: [54, -2.5], capital: '伦敦', continent: '欧洲', population: '约 6800 万', timezone: 'UTC+0' },
    { name: '意大利', en: 'Italy', flag: '🇮🇹', location: [42.5, 12.5], capital: '罗马', continent: '欧洲', population: '约 5900 万', timezone: 'UTC+1' },
    { name: '西班牙', en: 'Spain', flag: '🇪🇸', location: [40, -3.5], capital: '马德里', continent: '欧洲', population: '约 4800 万', timezone: 'UTC+1' },
    { name: '埃及', en: 'Egypt', flag: '🇪🇬', location: [26.5, 30], capital: '开罗', continent: '非洲', population: '约 1.1 亿', timezone: 'UTC+2' },
    { name: '尼日利亚', en: 'Nigeria', flag: '🇳🇬', location: [9, 8], capital: '阿布贾', continent: '非洲', population: '约 2.2 亿', timezone: 'UTC+1' },
    { name: '肯尼亚', en: 'Kenya', flag: '🇰🇪', location: [0.5, 37.5], capital: '内罗毕', continent: '非洲', population: '约 5500 万', timezone: 'UTC+3' },
    { name: '南非', en: 'South Africa', flag: '🇿🇦', location: [-29, 24], capital: '比勒陀利亚', continent: '非洲', population: '约 6200 万', timezone: 'UTC+2' },
    { name: '美国', en: 'United States', flag: '🇺🇸', location: [39.5, -98.5], capital: '华盛顿哥伦比亚特区', continent: '北美洲', population: '约 3.4 亿', timezone: 'UTC-5 ~ -10' },
    { name: '加拿大', en: 'Canada', flag: '🇨🇦', location: [56, -106], capital: '渥太华', continent: '北美洲', population: '约 4000 万', timezone: 'UTC-3.5 ~ -8' },
    { name: '墨西哥', en: 'Mexico', flag: '🇲🇽', location: [23, -102], capital: '墨西哥城', continent: '北美洲', population: '约 1.29 亿', timezone: 'UTC-6 ~ -8' },
    { name: '巴西', en: 'Brazil', flag: '🇧🇷', location: [-10, -55], capital: '巴西利亚', continent: '南美洲', population: '约 2.17 亿', timezone: 'UTC-2 ~ -5' },
    { name: '阿根廷', en: 'Argentina', flag: '🇦🇷', location: [-38, -64], capital: '布宜诺斯艾利斯', continent: '南美洲', population: '约 4600 万', timezone: 'UTC-3' },
    { name: '智利', en: 'Chile', flag: '🇨🇱', location: [-30, -71], capital: '圣地亚哥', continent: '南美洲', population: '约 1960 万', timezone: 'UTC-4' },
    { name: '秘鲁', en: 'Peru', flag: '🇵🇪', location: [-10, -76], capital: '利马', continent: '南美洲', population: '约 3400 万', timezone: 'UTC-5' },
    { name: '澳大利亚', en: 'Australia', flag: '🇦🇺', location: [-25, 133], capital: '堪培拉', continent: '大洋洲', population: '约 2660 万', timezone: 'UTC+8 ~ +11' },
    { name: '新西兰', en: 'New Zealand', flag: '🇳🇿', location: [-41, 174], capital: '惠灵顿', continent: '大洋洲', population: '约 520 万', timezone: 'UTC+12 ~ +13' },
];

/**
 * 经纬度 → canvas 内的相对位置（0~1）与深度。
 *
 * 公式取自 cobe 内部实现，保证标签与球体上的地理位置严格对齐：
 *   U() 经纬度转单位球面坐标（lon 含 -PI 偏移，化简后见下方）
 *   O() 按当前 phi / theta 旋转后正交投影
 * 返回的 depth > 0 表示该点位于朝向观察者的一侧。
 */
const project = ([lat, lon], rotationPhi, rotationTheta) => {
    const latRad = (lat * Math.PI) / 180;
    const lonRad = (lon * Math.PI) / 180;
    const cosLat = Math.cos(latRad);

    const x = cosLat * Math.cos(lonRad);
    const y = Math.sin(latRad);
    const z = -cosLat * Math.sin(lonRad);

    const cosPhi = Math.cos(rotationPhi);
    const sinPhi = Math.sin(rotationPhi);
    const cosTheta = Math.cos(rotationTheta);
    const sinTheta = Math.sin(rotationTheta);

    const horizontal = cosPhi * x + sinPhi * z;
    const vertical = sinPhi * sinTheta * x + cosTheta * y - cosPhi * sinTheta * z;
    const depth = -sinPhi * cosTheta * x + sinTheta * y + cosPhi * cosTheta * z;

    return {
        left: (GLOBE_RADIUS * horizontal + 1) / 2,
        top: (1 - GLOBE_RADIUS * vertical) / 2,
        depth,
    };
};

/** 坐标格式化：35.0°N, 105.0°E */
const formatCoord = ([lat, lon]) =>
    `${Math.abs(lat).toFixed(1)}°${lat >= 0 ? 'N' : 'S'}, ${Math.abs(lon).toFixed(1)}°${lon >= 0 ? 'E' : 'W'}`;

/** 标签防重叠：水平 / 垂直方向的最小间距（超出即判定拥挤） */
const LABEL_GAP_X = 62;
const LABEL_GAP_Y = 15;

/** 自动旋转速度（弧度 / 帧） */
const SPIN_SPEED = 0.005;
/** 垂直旋转限位，防止翻转 */
const THETA_LIMIT = 0.6;
/** 拖拽灵敏度 */
const DRAG_SENSITIVITY = 0.005;
/** 伪全屏降级时用的类名 */
const PSEUDO_CLASS = 'is-globe-pseudo-fullscreen';

const STYLES = `
#globe-frame {
    touch-action: none;
}
#globe-labels {
    position: absolute;
    inset: 0;
    pointer-events: none;
}
.globe-label {
    position: absolute;
    left: 0;
    top: 0;
    display: flex;
    align-items: center;
    gap: 4px;
    white-space: nowrap;
    font-size: 11px;
    line-height: 1;
    color: #1e293b;
    text-shadow: 0 0 3px #fff, 0 0 4px #fff, 0 1px 2px rgba(255, 255, 255, .95);
    pointer-events: none;
    will-change: transform, opacity;
}
.globe-dot {
    flex: none;
    width: 9px;
    height: 9px;
    padding: 0;
    border: 0;
    border-radius: 9999px;
    background: #2563eb;
    box-shadow: 0 0 0 2px rgba(255, 255, 255, .9);
    cursor: pointer;
    pointer-events: auto;
    transition: transform .15s ease, background-color .15s ease;
}
.globe-dot:hover,
.globe-dot:focus-visible {
    background: #dc2626;
    transform: scale(1.4);
    outline: none;
}
.globe-label.is-active .globe-dot {
    background: #dc2626;
}
.globe-label.is-active .globe-name {
    font-weight: 700;
    color: #b91c1c;
}
.globe-tip {
    position: absolute;
    left: 0;
    top: 0;
    z-index: 200;
    min-width: 11rem;
    max-width: 15rem;
    padding: .5rem .625rem;
    border-radius: .75rem;
    background: rgba(15, 23, 42, .95);
    color: #f8fafc;
    font-size: 12px;
    line-height: 1.6;
    white-space: nowrap;
    pointer-events: none;
    opacity: 0;
    visibility: hidden;
    transition: opacity .15s ease;
    box-shadow: 0 10px 25px -8px rgba(15, 23, 42, .55);
}
.globe-tip.is-open {
    opacity: 1;
    visibility: visible;
}
.globe-tip .tip-title {
    margin-bottom: 2px;
    font-size: 13px;
    font-weight: 700;
}
.globe-tip .tip-row {
    color: #cbd5e1;
}
.globe-tip .tip-row span {
    color: #f8fafc;
}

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
#globe-stage:fullscreen #globe-frame,
#globe-stage.${PSEUDO_CLASS} #globe-frame {
    width: min(86vh, 86vw);
    height: min(86vh, 86vw);
    max-width: none;
}
#globe-stage:fullscreen .globe-label,
#globe-stage.${PSEUDO_CLASS} .globe-label {
    font-size: 14px;
}
#globe-stage:fullscreen .globe-dot,
#globe-stage.${PSEUDO_CLASS} .globe-dot {
    width: 12px;
    height: 12px;
}
body.has-globe-fullscreen {
    overflow: hidden;
}
`;

function init() {
    const canvas = document.querySelector('#globe-canvas');
    const stage = document.querySelector('#globe-stage');
    const labelsLayer = document.querySelector('#globe-labels');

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
    let frame = 0;
    let phi = 0;
    let theta = 0;
    let spinning = true;
    let dragging = false;
    let lastX = 0;
    let lastY = 0;

    const size = () => Math.round(canvas.clientWidth || 600);

    /* ------------------------------ 国家标签 ------------------------------ */

    let showLabels = true;
    let activeLabel = null;
    let pinned = false;

    const tip = document.createElement('div');
    tip.className = 'globe-tip';
    labelsLayer?.append(tip);

    /** 填充详情浮层（用 DOM API 构造，避免拼接 HTML） */
    const fillTip = (region) => {
        tip.textContent = '';

        const title = document.createElement('div');
        title.className = 'tip-title';
        title.textContent = `${region.flag} ${region.name} · ${region.en}`;
        tip.append(title);

        [
            ['首都', region.capital],
            ['大洲', region.continent],
            ['人口', region.population],
            ['时区', region.timezone],
            ['坐标', formatCoord(region.location)],
        ].forEach(([label, value]) => {
            const row = document.createElement('div');
            row.className = 'tip-row';
            const key = document.createElement('span');
            key.textContent = `${label} `;
            row.append(key, document.createTextNode(value));
            tip.append(row);
        });
    };

    /** 把浮层贴到它所属标签的正上方 */
    const positionTip = () => {
        if (! activeLabel || ! labelsLayer) {
            return;
        }

        const { left, top } = project(activeLabel.region.location, phi, theta);
        const width = labelsLayer.clientWidth;
        const height = labelsLayer.clientHeight;

        tip.style.transform =
            `translate(${(left * width).toFixed(1)}px, ${(top * height).toFixed(1)}px)` +
            ' translate(-50%, -100%) translateY(-14px)';
    };

    const labelsEntries = labelsLayer
        ? REGIONS.map((region) => {
            const el = document.createElement('div');
            el.className = 'globe-label';

            const dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'globe-dot';
            dot.setAttribute('aria-label', `${region.name}：首都${region.capital}，人口${region.population}，时区${region.timezone}`);

            const name = document.createElement('span');
            name.className = 'globe-name';
            name.textContent = region.name;

            el.append(dot, name);
            labelsLayer.append(el);

            return { region, el, dot };
        })
        : [];

    const closeTip = (force = false) => {
        if (pinned && ! force) {
            return;
        }

        pinned = false;
        activeLabel = null;
        tip.classList.remove('is-open');
        labelsEntries.forEach((entry) => entry.el.classList.remove('is-active'));
    };

    const openTip = (entry) => {
        activeLabel = entry;
        fillTip(entry.region);
        labelsEntries.forEach((item) => item.el.classList.toggle('is-active', item === entry));
        tip.classList.add('is-open');
        positionTip();
    };

    labelsEntries.forEach((entry) => {
        entry.dot.addEventListener('mouseenter', () => {
            if (! pinned) {
                openTip(entry);
            }
        });
        entry.dot.addEventListener('focus', () => {
            if (! pinned) {
                openTip(entry);
            }
        });
        entry.dot.addEventListener('mouseleave', () => closeTip());
        entry.dot.addEventListener('blur', () => closeTip());
        entry.dot.addEventListener('click', (event) => {
            event.stopPropagation();
            openTip(entry);
            pinned = ! pinned;
        });
    });

    // 点击地球以外的空白处收起浮层
    const handleOutsideClick = () => closeTip(true);
    document.addEventListener('click', handleOutsideClick);

    /** 每帧同步标签位置：只显示朝向观察者的一侧，靠边缘的淡出以免挤成一团 */
    const updateLabels = () => {
        if (! labelsLayer) {
            return;
        }

        const width = labelsLayer.clientWidth;
        const height = labelsLayer.clientHeight;

        const projected = labelsEntries
            .map((entry) => ({ entry, ...project(entry.region.location, phi, theta) }))
            // 越朝向正面越优先保留：欧洲这类密集区域的次要标签会被挤掉
            .sort((a, b) => b.depth - a.depth);

        const placed = [];

        projected.forEach((item) => {
            const x = item.left * width;
            const y = item.top * height;
            let opacity = showLabels ? Math.max(0, Math.min(1, (item.depth - 0.04) / 0.2)) : 0;

            const crowded = placed.some(
                (spot) => Math.abs(spot.x - x) < LABEL_GAP_X && Math.abs(spot.y - y) < LABEL_GAP_Y,
            );

            if (crowded) {
                opacity = 0;
            } else if (opacity > 0.04) {
                placed.push({ x, y });
            }

            const el = item.entry.el;
            el.style.opacity = opacity.toFixed(2);
            el.style.visibility = opacity > 0.04 ? 'visible' : 'hidden';
            el.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0) translate(-50%, -50%)`;
            el.style.zIndex = String(100 + Math.round(item.depth * 100));
        });

        positionTip();
    };

    /** 渲染循环：cobe v2 没有内部动画循环，必须每帧调用 globe.update() 才会重绘 */
    const animate = () => {
        if (spinning && ! dragging) {
            phi += SPIN_SPEED;
        }

        globe?.update({ phi, theta });
        updateLabels();
        frame = requestAnimationFrame(animate);
    };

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
        });

        animate();
    };

    const destroy = () => {
        cancelAnimationFrame(frame);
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

    const labelsButton = document.querySelector('#globe-labels-toggle');

    labelsButton?.addEventListener('click', () => {
        showLabels = ! showLabels;
        labelsButton.textContent = showLabels ? '隐藏标签' : '显示标签';
        labelsButton.setAttribute('aria-pressed', showLabels ? 'false' : 'true');
        closeTip(true);
        updateLabels();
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
        document.removeEventListener('click', handleOutsideClick);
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
