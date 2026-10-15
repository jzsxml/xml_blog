/**
 * 轻量 canvas 粒子场：页面头部的装饰动效引擎。
 *
 * 四种运动模式：
 *  - rise  ：从底部向上升腾（热度上升的感觉，用于「热榜」）
 *  - float ：自由漂浮游走 + 偶发闪烁（发现 / 探索的感觉，用于「收藏夹」）
 *  - sweep ：沿统一方向斜向掠过，高速粒子拉出拖尾，指针靠近会被加速（加速高效的感觉，用于「资源下载」）
 *  - grid  ：按网格整齐排布、呼吸发光，随机一粒跳到相邻格，指针附近的粒子被点亮（有序工具箱的感觉）
 *  - mesh  ：漂浮粒子之间按距离连线成星座网络，鼠标作为节点参与连线，并随机浮现旋转的几何线框（科技线条感）
 *  - tunnel：极坐标星流从中心向外飞出，近大远小、越远越快，配少量同心圆环，形成时空隧道（纵深穿梭感）
 *  - wormhole：粒子沿螺旋线向中心卷入（越靠内转得越快），配多层摆动的旋涡环与中心光核，形成虫洞（漩涡吸入感）
 *  - circuit：横平竖直的电路走线 + 沿线流动的数据脉冲，鼠标靠近会「接通」走线（技术工具感，用于「在线工具」）
 *  - bubbles：实心小圆点自下而上匀速漂移，透明度恒定、到寿命终点后从底部再生（泡泡上浮，用于「首页」头部）
 *
 * 内建能力（调用方不用再操心）：
 *  - 光斑预渲染成贴图，绘制时缩放贴图而非每帧建渐变；
 *  - 按容器面积自适应粒子数量，DPR 适配（上限 2x）；
 *  - 页面切后台、或画布滚出视口时暂停绘制；
 *  - 尊重 prefers-reduced-motion：用户开启「减少动态效果」时不启动；
 *  - 返回 destroy 函数，pjax 换页时释放 rAF / 监听 / Observer。
 */

/** 把颜色预渲染成柔和光斑贴图 */
function createSprite(rgb) {
    const size = 32;
    const sprite = document.createElement('canvas');

    sprite.width = size;
    sprite.height = size;

    const ctx = sprite.getContext('2d');

    if (! ctx) {
        return sprite;
    }

    const gradient = ctx.createRadialGradient(size / 2, size / 2, 0, size / 2, size / 2, size / 2);

    gradient.addColorStop(0, `rgba(${rgb.join(',')},1)`);
    gradient.addColorStop(0.35, `rgba(${rgb.join(',')},0.5)`);
    gradient.addColorStop(1, `rgba(${rgb.join(',')},0)`);

    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, size, size);

    return sprite;
}

/**
 * @param {HTMLCanvasElement} canvas
 * @param {object} options
 * @param {number[][]} [options.colors]   粒子颜色（RGB 数组）
 * @param {'rise'|'float'|'sweep'|'grid'|'mesh'|'tunnel'|'wormhole'|'circuit'|'bubbles'} [options.mode]
 * @param {number} [options.baseAngle]  sweep 模式：主运动方向（弧度）
 * @param {number} [options.spread]     sweep 模式：方向离散程度（弧度）
 * @param {number} [options.cellSize]   grid 模式：网格间距（px）
 * @param {number} [options.linkDistance] mesh 模式：连线的最大距离（px）
 * @param {number} [options.rings]      tunnel / wormhole 模式：圆环数量
 * @param {number} [options.coreSize]   wormhole 模式：中心光核直径（px）
 * @param {number} [options.wires]      circuit 模式：走线条数
 * @param {number} [options.gridSize]   circuit 模式：走线对齐的网格尺寸（px）
 * @param {number} [options.bubbleRadius]  bubbles 模式：圆点半径基准（实际半径为基准的 0.1~0.4 倍）
 * @param {number} [options.bubbleDensity] bubbles 模式：每像素宽度的圆点数量（参考站为 0.2）
 * @param {number} [options.bubbleAlpha] bubbles 模式：圆点不透明度（恒定，不做淡入淡出）
 * @param {number[]} [options.bubbleLife] bubbles 模式：单个圆点的存活时间范围（秒）
 * @param {number} [options.density]      面积除数：越大粒子越少
 * @param {number} [options.minCount]
 * @param {number} [options.maxCount]
 * @param {number[]} [options.radius]     半径范围
 * @param {number[]} [options.speed]      速度范围（px/s）
 * @param {number[]} [options.sway]       横向摆动幅度范围
 * @param {number} [options.twinkle]      参与闪烁的粒子比例（0~1）
 * @param {number} [options.pointer]      指针吸引力强度（0 表示不响应）
 * @param {number} [options.opacity]      整体不透明度上限
 * @param {number} [options.fadeZone]     顶部淡出起始位置（占高度比例）
 * @returns {() => void} destroy
 */
export function mountParticleField(canvas, options = {}) {
    const {
        colors = [[255, 255, 255]],
        mode = 'rise',
        baseAngle = -0.6,
        spread = 0.4,
        cellSize = 52,
        linkDistance = 134,
        rings = 2,
        coreSize = 64,
        wires = 7,
        gridSize = 36,
        bubbleRadius = 10,
        bubbleDensity = 0.2,
        bubbleAlpha = 0.4,
        bubbleLife = [6, 28],
        density = 8200,
        minCount = 18,
        maxCount = 110,
        radius = [1.1, 3.5],
        speed = [7, 31],
        sway = [5, 21],
        twinkle = 0,
        pointer = 0,
        opacity = 0.85,
        fadeZone = 0.45,
    } = options;

    const ctx = canvas.getContext('2d');

    if (! ctx || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
        return () => {};
    }

    const sprites = colors.map(createSprite);
    const floats = mode === 'float';
    const sweeps = mode === 'sweep';
    const grids = mode === 'grid';
    const meshes = mode === 'mesh';
    const tunnels = mode === 'tunnel';
    const wormholes = mode === 'wormhole';
    const circuits = mode === 'circuit';
    const bubbles = mode === 'bubbles';

    /** bubbles 模式：圆点填充样式（整场共用一种颜色，透明度恒定） */
    const bubbleStyle = `rgba(${(colors[0] ?? [255, 255, 255]).join(',')},${bubbleAlpha})`;

    /** circuit 模式：电路走线（每条含折线点、脉冲进度与亮度） */
    let circuitWires = [];

    /** tunnel 模式：同心圆环（相位错开，循环向外扩散） */
    let tunnelRings = [];

    /** wormhole 模式：多层旋涡环（固定半径，缓慢自转并摆动） */
    let wormholeRings = [];
    /** mesh 模式：自由漂移的粒子（漂浮 + 掠过都是自驱动的，连线模式与漂浮一致） */
    const drifting = floats || meshes;

    /** mesh 模式专用：随机浮现的几何线框 */
    let shapes = [];

    let width = 0;
    let height = 0;
    let particles = [];
    let frame = 0;
    let last = 0;
    let visible = document.visibilityState === 'visible';
    let inView = true;
    let pointerX = 0;
    let pointerY = 0;
    let pointerActive = false;

    const makeParticle = (initial) => {
        // sweep 模式：方向围绕主角度小幅离散，速度偏慢速分布（少数高速粒子更醒目）
        const angle = sweeps
            ? baseAngle + (Math.random() - 0.5) * spread
            : Math.random() * Math.PI * 2;
        const speedBias = sweeps ? Math.pow(Math.random(), 1.6) : Math.random();
        const baseSpeed = speed[0] + speedBias * (speed[1] - speed[0]);
        const r = radius[0] + Math.random() * (radius[1] - radius[0]);

        return {
            x: Math.random() * width,
            // 升腾模式从底部之外生成，漂浮 / 掠过 / 连线模式在画布内随机落点
            y: drifting || sweeps
                ? Math.random() * height
                : (initial ? Math.random() * height : height + 12 + Math.random() * 48),
            vx: drifting || sweeps ? Math.cos(angle) * baseSpeed : 0,
            vy: drifting || sweeps ? Math.sin(angle) * baseSpeed : -baseSpeed,
            angle,
            baseSpeed,
            swayAmp: sway[0] + Math.random() * (sway[1] - sway[0]),
            phase: Math.random() * Math.PI * 2,
            wave: 0.4 + Math.random() * 0.8,
            alpha: initial ? 0.4 + Math.random() * 0.5 : 0,
            fadeIn: 0.9 + Math.random() * 1.3,
            sprite: sprites[Math.floor(Math.random() * sprites.length)],
            scale: r * 3.4,
            twinkling: Math.random() < twinkle,
            pulse: Math.random() * Math.PI * 2,
            pulseRate: 1.2 + Math.random() * 2.4,
        };
    };

    /** tunnel 模式：一枚从中心向外飞出的星点（极坐标） */
    const makeTunnelParticle = (initial) => ({
        angle: Math.random() * Math.PI * 2,
        radius: initial
            ? 20 + Math.random() * (Math.hypot(width, height) / 2)
            : 6 + Math.random() * 26,
        speed: speed[0] + Math.random() * (speed[1] - speed[0]),
        swirl: (Math.random() - 0.5) * 0.35,
        scale: 6 + Math.random() * 6,
        phase: Math.random() * Math.PI * 2,
        sprite: sprites[Math.floor(Math.random() * sprites.length)],
    });

    /** wormhole 模式：一枚沿螺旋线卷入中心的星点（极坐标） */
    const makeWormholeParticle = (initial) => {
        const outer = Math.hypot(width, height) / 2 * 0.98;

        return {
            angle: Math.random() * Math.PI * 2,
            radius: initial ? 30 + Math.random() * outer : outer * (0.92 + Math.random() * 0.14),
            spin: 0.55 + Math.random() * 0.85,   // 基础角速度（实际会随半径变大而加快）
            inflow: 26 + Math.random() * 46,     // 向内卷入速度
            size: 3 + Math.random() * 6,
            trail: 1.8 + Math.random() * 2.8,    // 切向拖尾长度倍率
            phase: Math.random() * Math.PI * 2,
            sprite: sprites[Math.floor(Math.random() * sprites.length)],
        };
    };

    /** circuit 模式：生成一条曼哈顿走线（横竖折线，对齐网格） */
    const makeWire = () => {
        const margin = 14;
        const snap = (value, limit) => Math.min(limit - margin, Math.max(margin, Math.round(value / gridSize) * gridSize));
        const index = Math.floor(Math.random() * colors.length);

        let x = snap(Math.random() * width, width);
        let y = snap(Math.random() * height, height);

        const points = [{ x, y }];
        const segmentCount = 2 + Math.floor(Math.random() * 3);
        let horizontal = Math.random() < 0.5;

        for (let i = 0; i < segmentCount; i++) {
            const step = (60 + Math.random() * 110) * (Math.random() < 0.5 ? -1 : 1);
            const previous = points[points.length - 1];
            let nextX = x;
            let nextY = y;

            if (horizontal) {
                nextX = snap(x + step, width);
            } else {
                nextY = snap(y + step, height);
            }

            // 对齐到同一格点时换一个方向走，避免零长度线段
            if (nextX === previous.x && nextY === previous.y) {
                if (horizontal) {
                    nextY = snap(y + step, height);
                } else {
                    nextX = snap(x + step, width);
                }
            }

            x = nextX;
            y = nextY;
            points.push({ x, y });
            horizontal = ! horizontal;
        }

        const lengths = [];
        let total = 0;

        for (let i = 1; i < points.length; i++) {
            const segment = Math.hypot(points[i].x - points[i - 1].x, points[i].y - points[i - 1].y);

            lengths.push(segment);
            total += segment;
        }

        return {
            points,
            lengths,
            total: Math.max(1, total),
            pulse: Math.random(),
            pulseSpeed: 34 + Math.random() * 56,
            rgb: colors[index],
            sprite: sprites[index],
            base: 0.09 + Math.random() * 0.09,
            lit: 0,
            phase: Math.random() * Math.PI * 2,
        };
    };

    /** 取走线上距起点 distance 处的坐标（按弧长插值） */
    const pointAlong = (wire, distance) => {
        let remaining = Math.max(0, Math.min(distance, wire.total));

        for (let i = 0; i < wire.lengths.length; i++) {
            if (remaining <= wire.lengths[i]) {
                const from = wire.points[i];
                const to = wire.points[i + 1];
                const ratio = wire.lengths[i] === 0 ? 0 : remaining / wire.lengths[i];

                return { x: from.x + (to.x - from.x) * ratio, y: from.y + (to.y - from.y) * ratio };
            }

            remaining -= wire.lengths[i];
        }

        return wire.points[wire.points.length - 1];
    };

    /** 走线到鼠标的最近距离（决定「接通」程度） */
    const distanceToPointer = (wire) => {
        let min = Infinity;

        for (let i = 0; i < wire.points.length - 1; i++) {
            const from = wire.points[i];
            const to = wire.points[i + 1];
            const dx = to.x - from.x;
            const dy = to.y - from.y;
            const length2 = dx * dx + dy * dy || 1;
            const ratio = Math.max(0, Math.min(1, ((pointerX - from.x) * dx + (pointerY - from.y) * dy) / length2));

            min = Math.min(min, Math.hypot(pointerX - (from.x + dx * ratio), pointerY - (from.y + dy * ratio)));
        }

        return min;
    };

    /** mesh 模式：生成一个缓慢漂移、自转、淡入淡出的几何线框 */
    const makeShape = (initial) => {
        const direction = Math.random() * Math.PI * 2;
        const driftSpeed = 7 + Math.random() * 13;

        return {
            x: Math.random() * width,
            y: Math.random() * height,
            vx: Math.cos(direction) * driftSpeed,
            vy: Math.sin(direction) * driftSpeed,
            sides: [3, 4, 5, 6][Math.floor(Math.random() * 4)],
            radius: 15 + Math.random() * 26,
            angle: Math.random() * Math.PI * 2,
            spin: (Math.random() - 0.5) * 0.45,
            life: initial ? 2.5 + Math.random() * 4 : 0,
            ttl: 7 + Math.random() * 5,
            maxAlpha: 0.16 + Math.random() * 0.2,
            rgb: colors[Math.floor(Math.random() * colors.length)],
        };
    };

    /** bubbles 模式：一枚自下而上匀速漂移的实心圆点 */
    const makeBubble = (initial) => {
        const ttl = bubbleLife[0] + Math.random() * (bubbleLife[1] - bubbleLife[0]);

        return {
            x: Math.random() * width,
            // 一律从画布下方之外冒出来，首屏不会看到「凭空出现」的圆点
            y: height + (initial ? Math.random() * 80 : 8 + Math.random() * 80),
            // 参考站的半径是基准值的 0.1~0.4 倍（基准 10 → 实际 1~4px）
            r: bubbleRadius * (0.1 + Math.random() * 0.3),
            vy: speed[0] + Math.random() * (speed[1] - speed[0]),
            ttl,
            // 初始打散剩余寿命，避免整场圆点同一时刻集体消失
            life: initial ? Math.random() * ttl : ttl,
        };
    };

    const seed = () => {
        if (bubbles) {
            // 数量按「每像素宽度」算，与参考站一致：1280px 宽约 256 枚
            const count = Math.max(minCount, Math.min(maxCount, Math.round(width * bubbleDensity)));

            particles = Array.from({ length: count }, () => makeBubble(true));

            return;
        }

        if (circuits) {
            circuitWires = Array.from({ length: Math.max(1, wires) }, () => makeWire());

            return;
        }

        if (wormholes) {
            const count = Math.max(minCount, Math.min(maxCount, Math.round((width * height) / density)));
            const ringCount = Math.max(0, rings);
            const maxRadius = Math.hypot(width, height) / 2;

            particles = Array.from({ length: count }, () => makeWormholeParticle(true));

            // 由内到外的多层旋涡环，构成洞口层次
            wormholeRings = Array.from({ length: ringCount }, (_, index) => ({
                radius: maxRadius * (0.17 + (index / Math.max(1, ringCount)) * 0.7),
                speed: 0.35 + Math.random() * 0.45,
                wander: Math.random() * Math.PI * 2,
                wanderSpeed: 0.35 + Math.random() * 0.5,
                tilt: 0.72 + Math.random() * 0.26,
                rotation: Math.random() * Math.PI,
            }));

            return;
        }

        if (tunnels) {
            const count = Math.max(minCount, Math.min(maxCount, Math.round((width * height) / density)));
            const ringCount = Math.max(0, rings);

            particles = Array.from({ length: count }, () => makeTunnelParticle(true));
            // 初始就让内外各有环（而不是全部从圆心 0 开始挤在一起）
            tunnelRings = Array.from({ length: ringCount }, (_, index) => ({
                progress: ringCount === 0 ? 0 : (index + 0.4) / ringCount,
                speed: 0.26 + Math.random() * 0.08,
            }));

            return;
        }

        if (meshes) {
            const count = Math.max(22, Math.min(64, Math.round((width * height) / density)));

            particles = Array.from({ length: count }, () => makeParticle(true));
            shapes = [makeShape(true), makeShape(true)];

            return;
        }

        if (grids) {
            // 网格模式：每个格点一粒微光（带少量随机偏移），像一格一格的工具
            const cell = cellSize;
            const cols = Math.max(3, Math.floor(width / cell));
            const rows = Math.max(2, Math.floor(height / cell));
            const offsetX = (width - (cols - 1) * cell) / 2;
            const offsetY = (height - (rows - 1) * cell) / 2;

            particles = [];

            for (let row = 0; row < rows; row++) {
                for (let col = 0; col < cols; col++) {
                    particles.push({
                        homeX: offsetX + col * cell + (Math.random() - 0.5) * cell * 0.26,
                        homeY: offsetY + row * cell + (Math.random() - 0.5) * cell * 0.26,
                        x: 0,
                        y: 0,
                        hopFrom: null,
                        hopTo: null,
                        hopT: 1,
                        phase: Math.random() * Math.PI * 2,
                        rate: 0.6 + Math.random() * 0.9,
                        lit: 0,
                        alpha: 1,
                        sprite: sprites[Math.floor(Math.random() * sprites.length)],
                        scale: (2 + Math.random() * 1.8) * 2.4,
                    });
                }
            }

            particles.forEach((particle) => {
                particle.x = particle.homeX;
                particle.y = particle.homeY;
            });

            return;
        }

        const count = Math.max(minCount, Math.min(maxCount, Math.round((width * height) / density)));

        particles = Array.from({ length: count }, () => makeParticle(true));
    };

    const resize = () => {
        const rect = canvas.getBoundingClientRect();

        if (rect.width === 0 || rect.height === 0) {
            return;
        }

        const dpr = Math.min(window.devicePixelRatio || 1, 2);

        width = rect.width;
        height = rect.height;
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        seed();
    };

    /** 指针交互：漂浮模式是「聚拢」，掠过模式是「加速」 */
    const applyPointer = (particle, dt) => {
        if (! pointerActive || pointer <= 0) {
            return;
        }

        const dx = pointerX - particle.x;
        const dy = pointerY - particle.y;
        const range = 170;
        const distance2 = dx * dx + dy * dy;

        if (distance2 < 1 || distance2 > range * range) {
            return;
        }

        const influence = 1 - distance2 / (range * range);

        if (sweeps) {
            // 指针像加速引擎：靠近的粒子沿原运动方向提速，拖尾随之变长
            const boost = influence * pointer * 130 * dt;

            particle.vx += Math.cos(particle.angle) * boost;
            particle.vy += Math.sin(particle.angle) * boost;

            const current = Math.hypot(particle.vx, particle.vy) || 1;
            const max = particle.baseSpeed * 3;

            if (current > max) {
                particle.vx = (particle.vx / current) * max;
                particle.vy = (particle.vy / current) * max;
            }

            return;
        }

        const distance = Math.sqrt(distance2);
        const force = influence * pointer * 30 * dt;

        particle.vx += (dx / distance) * force;
        particle.vy += (dy / distance) * force;

        // 限制速度区间：既不被吸飞，也不会停住
        const current2 = particle.vx * particle.vx + particle.vy * particle.vy;
        const min = particle.baseSpeed * 0.55;
        const max = particle.baseSpeed * 2.4;
        const current = Math.sqrt(current2) || 1;

        if (current < min) {
            particle.vx = (particle.vx / current) * min;
            particle.vy = (particle.vy / current) * min;
        } else if (current > max) {
            particle.vx = (particle.vx / current) * max;
            particle.vy = (particle.vy / current) * max;
        }
    };

    const draw = (now) => {
        frame = requestAnimationFrame(draw);

        const dt = Math.min((now - last) / 1000, 0.05);
        last = now;

        if (! visible || ! inView || width === 0) {
            return;
        }

        const time = now / 1000;

        ctx.clearRect(0, 0, width, height);

        if (bubbles) {
            // 实心圆点垂直上浮：不淡入淡出，寿命耗尽后从底部再生（与参考站一致）
            ctx.fillStyle = bubbleStyle;

            particles.forEach((particle, index) => {
                particle.life -= dt;
                particle.y -= particle.vy * dt;

                if (particle.life <= 0) {
                    particles[index] = makeBubble(false);

                    return;
                }

                ctx.beginPath();
                ctx.arc(particle.x, particle.y, particle.r, 0, Math.PI * 2);
                ctx.fill();
            });

            return;
        }

        if (circuits) {
            const range = 150;

            ctx.lineCap = 'round';

            circuitWires.forEach((wire) => {
                const distance = pointerActive ? distanceToPointer(wire) : Infinity;
                const target = distance < range ? 1 - distance / range : 0;

                // 鼠标靠近 = 电路被接通
                wire.lit += (target - wire.lit) * Math.min(1, dt * 6);

                const breathe = 0.82 + 0.18 * Math.sin(time * 0.9 + wire.phase);
                const alpha = wire.base + wire.lit * 0.5;

                // 走线本体
                ctx.strokeStyle = `rgba(${wire.rgb.join(',')},${(alpha * breathe).toFixed(3)})`;
                ctx.lineWidth = 1 + wire.lit * 0.9;
                ctx.beginPath();
                ctx.moveTo(wire.points[0].x, wire.points[0].y);

                for (let i = 1; i < wire.points.length; i++) {
                    ctx.lineTo(wire.points[i].x, wire.points[i].y);
                }

                ctx.stroke();

                // 端点与拐点的小方点（接通时放大）
                ctx.fillStyle = `rgba(${wire.rgb.join(',')},${Math.min(1, alpha * 1.8).toFixed(3)})`;

                wire.points.forEach((point) => {
                    const size = 2 + wire.lit * 1.8;

                    ctx.fillRect(point.x - size / 2, point.y - size / 2, size, size);
                });

                // 数据脉冲：沿走线流动，接通时提速
                wire.pulse += (wire.pulseSpeed * (1 + wire.lit * 1.4) * dt) / wire.total;

                if (wire.pulse > 1) {
                    wire.pulse -= 1;
                }

                for (let step = 0; step < 3; step++) {
                    const spot = pointAlong(wire, wire.pulse * wire.total - step * 15);
                    const size = (13 - step * 3.6) * (1 + wire.lit * 0.35);

                    ctx.globalAlpha = (0.7 - step * 0.2) * (0.65 + wire.lit * 0.35);
                    ctx.drawImage(wire.sprite, spot.x - size / 2, spot.y - size / 2, size, size);
                }

                ctx.globalAlpha = 1;
            });

            ctx.lineWidth = 1;

            return;
        }

        if (wormholes) {
            const centerX = width / 2;
            const centerY = height / 2;
            const maxRadius = Math.hypot(width, height) / 2;
            const coreRadius = Math.max(16, coreSize * 0.32);

            // 多层旋涡环：缓慢自转 + 摆动 + 椭圆倾斜，勾出洞口
            ctx.lineWidth = 1;

            wormholeRings.forEach((ring) => {
                ring.rotation += ring.speed * dt * 0.25;
                ring.wander += ring.wanderSpeed * dt;

                const swing = Math.sin(ring.wander) * 0.12;
                const alpha = 0.05 + 0.07 * (1 - ring.radius / maxRadius);

                ctx.strokeStyle = `rgba(196,181,253,${alpha.toFixed(3)})`;
                ctx.beginPath();
                ctx.ellipse(centerX, centerY, ring.radius, ring.radius * (ring.tilt + swing), ring.rotation, 0, Math.PI * 2);
                ctx.stroke();
            });

            // 中心光核：脉动的亮团，像虫洞的出口
            const coreScale = coreSize * (1 + Math.sin(time * 1.3) * 0.12);

            ctx.globalAlpha = 0.45;
            ctx.drawImage(sprites[sprites.length - 1], centerX - coreScale / 2, centerY - coreScale / 2, coreScale, coreScale);
            ctx.globalAlpha = 1;

            // 螺旋星流：越靠内转得越快、吸得越快，并沿切向拉出拖尾
            particles.forEach((particle, index) => {
                const depth = 1 - particle.radius / maxRadius;   // 0 = 外圈，1 = 中心
                const spinFactor = 0.6 + depth * 2.4;
                const inflowFactor = 0.5 + depth * 1.9;

                particle.angle += particle.spin * spinFactor * dt;
                particle.radius -= particle.inflow * inflowFactor * dt;

                // 被吸入中心后，从外缘重新卷入
                if (particle.radius < coreRadius) {
                    particles[index] = makeWormholeParticle(false);

                    return;
                }

                const x = centerX + Math.cos(particle.angle) * particle.radius;
                const y = centerY + Math.sin(particle.angle) * particle.radius;

                const fadeOut = Math.min(1, (particle.radius - coreRadius) / (coreRadius * 1.2));
                const scale = particle.size * (0.7 + depth * 0.9);
                const breathe = 0.85 + 0.15 * Math.sin(time * 1.6 + particle.phase);

                ctx.globalAlpha = Math.max(0, fadeOut) * opacity * breathe;
                ctx.save();
                ctx.translate(x, y);
                ctx.rotate(particle.angle + Math.PI / 2);
                ctx.drawImage(particle.sprite, -(scale * particle.trail) / 2, -scale / 2, scale * particle.trail, scale);
                ctx.restore();
            });

            ctx.globalAlpha = 1;

            return;
        }

        if (tunnels) {
            const centerX = width / 2;
            const centerY = height / 2;
            const maxRadius = Math.hypot(width, height) / 2;

            // 同心圆环：从中心向外扩散并淡出，充当隧道壁（数量很少，保持简洁）
            ctx.lineWidth = 1;

            tunnelRings.forEach((ring) => {
                ring.progress += ring.speed * dt;

                if (ring.progress > 1) {
                    ring.progress -= 1;
                }

                const radius = ring.progress * maxRadius;

                if (radius < 8) {
                    return;
                }

                const alpha = (1 - ring.progress) * 0.13 * Math.min(1, ring.progress / 0.12);

                ctx.strokeStyle = `rgba(255,255,255,${alpha.toFixed(3)})`;
                ctx.beginPath();
                ctx.arc(centerX, centerY, radius, 0, Math.PI * 2);
                ctx.stroke();
            });

            // 星流：越靠外越快越大（透视），飞出画布后从中心重新出发
            particles.forEach((particle, index) => {
                const perspective = 0.35 + (particle.radius / maxRadius) * 1.7;

                particle.radius += particle.speed * perspective * dt;
                particle.angle += particle.swirl * dt;

                if (particle.radius > maxRadius) {
                    particles[index] = makeTunnelParticle(false);

                    return;
                }

                const x = centerX + Math.cos(particle.angle) * particle.radius;
                const y = centerY + Math.sin(particle.angle) * particle.radius;
                const depth = particle.radius / maxRadius;

                // 近大远小：尺寸随半径平方增长，“扑面而来”
                const scale = particle.scale * (0.35 + depth * depth * 4.2);
                const fadeIn = Math.min(1, particle.radius / 46);
                const fadeOut = Math.min(1, (maxRadius - particle.radius) / (maxRadius * 0.42));
                const breathe = 0.85 + 0.15 * Math.sin(time * 1.6 + particle.phase);

                ctx.globalAlpha = Math.max(0, fadeIn * fadeOut) * opacity * breathe;
                ctx.drawImage(particle.sprite, x - scale / 2, y - scale / 2, scale, scale);
            });

            ctx.globalAlpha = 1;

            return;
        }

        if (meshes) {
            // 粒子漂移 + 边界环绕（连线网络因此缓慢流动）
            particles.forEach((particle) => {
                particle.x += particle.vx * dt;
                particle.y += particle.vy * dt;

                if (particle.x < -20) particle.x = width + 20;
                if (particle.x > width + 20) particle.x = -20;
                if (particle.y < -20) particle.y = height + 20;
                if (particle.y > height + 20) particle.y = -20;

                particle.alpha = Math.min(1, particle.alpha + particle.fadeIn * dt);
            });

            // 几何线框：缓慢漂移 + 自转，生命周期结束后换新的（最多同时 3 个）
            shapes.forEach((shape) => {
                shape.life += dt;
                shape.x += shape.vx * dt;
                shape.y += shape.vy * dt;
                shape.angle += shape.spin * dt;
            });

            shapes = shapes.filter((shape) => shape.life < shape.ttl);

            if (shapes.length < 3 && Math.random() < dt * 0.5) {
                shapes.push(makeShape(false));
            }

            const link2 = linkDistance * linkDistance;
            const near2 = (linkDistance * 0.6) * (linkDistance * 0.6);

            ctx.lineWidth = 1;

            // 连线分两档（近处亮 / 远处暗），每档只做一次 stroke，避免逐条设置样式
            [
                { limit: near2, style: 'rgba(196,181,253,0.34)' },
                { limit: link2, style: 'rgba(165,180,252,0.16)' },
            ].forEach((tier, tierIndex) => {
                ctx.strokeStyle = tier.style;
                ctx.beginPath();

                for (let i = 0; i < particles.length; i++) {
                    for (let j = i + 1; j < particles.length; j++) {
                        const dx = particles[i].x - particles[j].x;
                        const dy = particles[i].y - particles[j].y;
                        const distance2 = dx * dx + dy * dy;

                        if (distance2 > tier.limit) {
                            continue;
                        }

                        // 第一档只画近处的线，第二档补上远处（更暗）的线
                        if (tierIndex === 1 && distance2 <= near2) {
                            continue;
                        }

                        ctx.moveTo(particles[i].x, particles[i].y);
                        ctx.lineTo(particles[j].x, particles[j].y);
                    }
                }

                ctx.stroke();
            });

            // 鼠标作为虚拟节点参与连线
            if (pointerActive) {
                ctx.strokeStyle = 'rgba(255,255,255,0.4)';
                ctx.beginPath();

                particles.forEach((particle) => {
                    const dx = pointerX - particle.x;
                    const dy = pointerY - particle.y;

                    if (dx * dx + dy * dy <= link2) {
                        ctx.moveTo(pointerX, pointerY);
                        ctx.lineTo(particle.x, particle.y);
                    }
                });

                ctx.stroke();

                ctx.globalAlpha = 0.45;
                ctx.drawImage(sprites[sprites.length - 1], pointerX - 15, pointerY - 15, 30, 30);
                ctx.globalAlpha = 1;
            }

            // 几何线框：淡入 → 保持 → 淡出
            ctx.lineWidth = 1.2;

            shapes.forEach((shape) => {
                const fadeIn = Math.min(1, shape.life / 1.6);
                const fadeOut = Math.min(1, Math.max(0, (shape.ttl - shape.life) / 1.8));
                const alpha = shape.maxAlpha * fadeIn * fadeOut;

                ctx.strokeStyle = `rgba(${shape.rgb.join(',')},${alpha.toFixed(3)})`;
                ctx.beginPath();

                for (let corner = 0; corner <= shape.sides; corner++) {
                    const pointAngle = shape.angle + (corner / shape.sides) * Math.PI * 2;
                    const pointX = shape.x + Math.cos(pointAngle) * shape.radius;
                    const pointY = shape.y + Math.sin(pointAngle) * shape.radius;

                    if (corner === 0) {
                        ctx.moveTo(pointX, pointY);
                    } else {
                        ctx.lineTo(pointX, pointY);
                    }
                }

                ctx.stroke();
            });

            ctx.lineWidth = 1;

            // 粒子光斑画在最上层
            particles.forEach((particle) => {
                const breathe = 0.72 + 0.28 * Math.sin(time * 1.4 + particle.phase);
                const scale = particle.scale * breathe;

                ctx.globalAlpha = particle.alpha * 0.9;
                ctx.drawImage(particle.sprite, particle.x - scale / 2, particle.y - scale / 2, scale, scale);
            });

            ctx.globalAlpha = 1;

            return;
        }

        if (grids) {
            // 随机触发一粒「跳格」，像某个工具被取用
            if (Math.random() < dt * 1.8) {
                const pick = particles[Math.floor(Math.random() * particles.length)];

                if (pick && pick.hopT >= 1) {
                    const step = [[cellSize, 0], [-cellSize, 0], [0, cellSize], [0, -cellSize]][Math.floor(Math.random() * 4)];
                    const targetX = pick.homeX + step[0];
                    const targetY = pick.homeY + step[1];

                    if (targetX > 10 && targetX < width - 10 && targetY > 10 && targetY < height - 10) {
                        pick.hopFrom = { x: pick.x, y: pick.y };
                        pick.hopTo = { x: targetX, y: targetY };
                        pick.hopT = 0;
                        pick.homeX = targetX;
                        pick.homeY = targetY;
                    }
                }
            }

            particles.forEach((particle) => {
                // 跳格插值（缓出），平时向自己的格点缓慢归位
                if (particle.hopT < 1) {
                    particle.hopT = Math.min(1, particle.hopT + dt * 2.4);
                    const ease = 1 - (1 - particle.hopT) ** 2;
                    particle.x = particle.hopFrom.x + (particle.hopTo.x - particle.hopFrom.x) * ease;
                    particle.y = particle.hopFrom.y + (particle.hopTo.y - particle.hopFrom.y) * ease;
                } else {
                    particle.x += (particle.homeX - particle.x) * Math.min(1, dt * 3);
                    particle.y += (particle.homeY - particle.y) * Math.min(1, dt * 3);
                }

                // 呼吸发光
                const breathe = 0.55 + 0.45 * Math.sin(time * particle.rate + particle.phase);

                // 指针附近的粒子被「点亮」
                let litTarget = 0;

                if (pointerActive) {
                    const dx = pointerX - particle.x;
                    const dy = pointerY - particle.y;
                    const distance = Math.hypot(dx, dy);

                    litTarget = distance < 120 ? 1 - distance / 120 : 0;
                }

                particle.lit += (litTarget - particle.lit) * Math.min(1, dt * 8);

                const scale = particle.scale * (1 + particle.lit * 0.45) * (0.9 + 0.1 * breathe);
                const alpha = Math.min(1, (0.26 + 0.38 * breathe) * opacity + particle.lit * 0.55);

                ctx.globalAlpha = alpha;
                ctx.drawImage(particle.sprite, particle.x - scale / 2, particle.y - scale / 2, scale, scale);
            });

            ctx.globalAlpha = 1;

            return;
        }

        particles.forEach((particle, index) => {
            if (sweeps) {
                applyPointer(particle, dt);
                particle.x += particle.vx * dt;
                particle.y += particle.vy * dt;

                // 出界后从入流一侧重生，保持整体流动方向感
                if (particle.x < -24 || particle.x > width + 24 || particle.y < -24 || particle.y > height + 24) {
                    const reborn = makeParticle(false);

                    reborn.x = particle.vx > 0 ? -20 : width + 20;
                    reborn.y = particle.vy > 0 ? -20 : height + 20;
                    particles[index] = reborn;

                    return;
                }
            } else if (floats) {
                applyPointer(particle, dt);
                particle.x += particle.vx * dt;
                particle.y += particle.vy * dt;

                // 环绕边界，粒子始终在画布内游走
                if (particle.x < -20) particle.x = width + 20;
                if (particle.x > width + 20) particle.x = -20;
                if (particle.y < -20) particle.y = height + 20;
                if (particle.y > height + 20) particle.y = -20;
            } else {
                particle.y -= particle.baseSpeed * dt;
            }

            particle.alpha = Math.min(1, particle.alpha + particle.fadeIn * dt);

            // 升腾模式接近顶部时淡出，漂浮与掠过模式不淡出
            const fadingOut = mode === 'rise' && particle.y < height * fadeZone
                ? Math.max(0, particle.y / (height * fadeZone))
                : 1;

            if (mode === 'rise' && (particle.y < -20 || (fadingOut === 0 && particle.alpha >= 1))) {
                particles[index] = makeParticle(false);

                return;
            }

            const drawX = particle.x + Math.sin(time * particle.wave + particle.phase) * particle.swayAmp;
            const twinkleScale = particle.twinkling
                ? 0.55 + 0.45 * Math.sin(time * particle.pulseRate + particle.pulse)
                : 1;

            // 掠过模式：速度越快拖尾越长
            const stretch = sweeps ? Math.min(4.5, 1 + Math.hypot(particle.vx, particle.vy) / 42) : 1;
            const drawWidth = particle.scale * stretch * twinkleScale;
            const drawHeight = particle.scale * twinkleScale;

            ctx.globalAlpha = particle.alpha * fadingOut * opacity * (particle.twinkling ? 0.6 + 0.4 * twinkleScale : 1);

            if (sweeps) {
                // 沿运动方向旋转绘制，形成拖尾
                ctx.save();
                ctx.translate(drawX, particle.y);
                ctx.rotate(particle.angle);
                ctx.drawImage(particle.sprite, -drawWidth / 2, -drawHeight / 2, drawWidth, drawHeight);
                ctx.restore();
            } else {
                ctx.drawImage(
                    particle.sprite,
                    drawX - drawWidth / 2,
                    particle.y - drawHeight / 2,
                    drawWidth,
                    drawHeight,
                );
            }
        });

        ctx.globalAlpha = 1;
    };

    const syncVisibility = () => {
        visible = document.visibilityState === 'visible';
    };

    const onPointerMove = (event) => {
        const rect = canvas.getBoundingClientRect();

        pointerX = event.clientX - rect.left;
        pointerY = event.clientY - rect.top;
        pointerActive = true;
    };

    const onPointerLeave = () => {
        pointerActive = false;
    };

    const observer = new IntersectionObserver(([entry]) => {
        inView = entry.isIntersecting;
    }, { threshold: 0 });

    const resizeObserver = new ResizeObserver(resize);
    const host = pointer > 0 ? canvas.parentElement : null;

    resizeObserver.observe(canvas);
    document.addEventListener('visibilitychange', syncVisibility);
    observer.observe(canvas);

    if (host) {
        host.addEventListener('pointermove', onPointerMove, { passive: true });
        host.addEventListener('pointerleave', onPointerLeave);
    }

    resize();
    last = performance.now();
    frame = requestAnimationFrame(draw);

    return () => {
        cancelAnimationFrame(frame);
        resizeObserver.disconnect();
        observer.disconnect();
        document.removeEventListener('visibilitychange', syncVisibility);
        host?.removeEventListener('pointermove', onPointerMove);
        host?.removeEventListener('pointerleave', onPointerLeave);
        ctx.clearRect(0, 0, width, height);
    };
}

/**
 * 通用画布动画外壳：把 DPR 适配、尺寸监听、可见性暂停、rAF 循环与清理都包掉，
 * 业务只专注「每一帧画什么」。适合放不进粒子场模式的定制动效（例如随音频律动的频谱）。
 *
 * @param {HTMLCanvasElement} canvas
 * @param {object} options
 * @param {(ctx: CanvasRenderingContext2D, frame: {time: number, dt: number, width: number, height: number}) => void} options.onFrame
 * @param {(point: {x: number, y: number}|null) => void} [options.onPointer] 指针移动时回调，移出时传 null
 * @returns {() => void} destroy
 */
export function createSurface(canvas, { onFrame, onPointer } = {}) {
    const ctx = canvas.getContext('2d');

    if (! ctx || typeof onFrame !== 'function') {
        return () => {};
    }

    let width = 0;
    let height = 0;
    let frame = 0;
    let last = 0;
    let visible = document.visibilityState === 'visible';
    let inView = true;

    const resize = () => {
        const rect = canvas.getBoundingClientRect();

        if (rect.width === 0 || rect.height === 0) {
            return;
        }

        const dpr = Math.min(window.devicePixelRatio || 1, 2);

        width = rect.width;
        height = rect.height;
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    };

    const loop = (now) => {
        frame = requestAnimationFrame(loop);

        const dt = Math.min((now - last) / 1000, 0.05);

        last = now;

        if (! visible || ! inView || width === 0) {
            return;
        }

        onFrame(ctx, { time: now / 1000, dt, width, height });
    };

    const syncVisibility = () => {
        visible = document.visibilityState === 'visible';
    };

    const handlePointerMove = (event) => {
        const rect = canvas.getBoundingClientRect();

        onPointer?.({ x: event.clientX - rect.left, y: event.clientY - rect.top });
    };

    const handlePointerLeave = () => {
        onPointer?.(null);
    };

    const observer = new IntersectionObserver(([entry]) => {
        inView = entry.isIntersecting;
    }, { threshold: 0 });

    const resizeObserver = new ResizeObserver(resize);
    const host = onPointer ? canvas.parentElement : null;

    resizeObserver.observe(canvas);
    observer.observe(canvas);
    document.addEventListener('visibilitychange', syncVisibility);

    if (host) {
        host.addEventListener('pointermove', handlePointerMove, { passive: true });
        host.addEventListener('pointerleave', handlePointerLeave);
    }

    resize();
    last = performance.now();
    frame = requestAnimationFrame(loop);

    return () => {
        cancelAnimationFrame(frame);
        resizeObserver.disconnect();
        observer.disconnect();
        document.removeEventListener('visibilitychange', syncVisibility);
        host?.removeEventListener('pointermove', handlePointerMove);
        host?.removeEventListener('pointerleave', handlePointerLeave);
        ctx.clearRect(0, 0, width, height);
    };
}
