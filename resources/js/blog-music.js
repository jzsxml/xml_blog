/**
 * 音乐盒页面动效：随音乐律动的频谱 + 上升音符。
 *
 * 这里不只是装饰粒子，而是**真的在听音乐**：
 *  - 布局里的播放器是 <audio id="mb-audio">，用 Web Audio 的 AnalyserNode 实时取频谱，
 *    底部的频谱柱会跟着真实音乐跳动（低频到高频映射到不同位置的柱子）；
 *  - 拿不到音频（没播放、浏览器限制、上下文未激活）时自动换成虚拟节拍，
 *    所以暂停时页面仍会「呼吸」，不会变成一张死图；
 *  - 音符 ♪ ♫ 从底部升起，节拍越强升得越快；
 *  - 鼠标在卡片上移动会激起声波涟漪。
 *
 * 播放器在页面容器之外（pjax 换页不重建），因此分析器单例挂在 window 上复用：
 * MediaElementSource 对同一个 audio 元素只能创建一次。
 */

import { createSurface } from './lib/particles.js';

const BAR_COUNT = 30;
const NOTE_GLYPHS = ['♪', '♫', '♬'];
const NOTE_COUNT = 6;
const MAX_RIPPLES = 4;

const BAR_COLORS = [
    [129, 140, 248], // indigo-400
    [167, 139, 250], // violet-400
    [56, 189, 248],  // sky-400
];

const NOTE_COLOR = '99,102,241';   // indigo-500
const RIPPLE_COLOR = '139,92,246'; // violet-500

/** 音频分析器单例（跨 pjax 复用，避免重复创建 MediaElementSource 报错） */
function getAnalyser() {
    if ('__musicAnalyser' in window) {
        return window.__musicAnalyser;
    }

    const audio = document.querySelector('#mb-audio');

    window.__musicAnalyser = null;

    if (! audio) {
        return null;
    }

    try {
        const AudioContextClass = window.AudioContext ?? window.webkitAudioContext;

        if (! AudioContextClass) {
            return null;
        }

        const context = new AudioContextClass();
        const source = context.createMediaElementSource(audio);
        const analyser = context.createAnalyser();

        analyser.fftSize = 256;
        analyser.smoothingTimeConstant = 0.78;

        source.connect(analyser);
        analyser.connect(context.destination);   // 必须接回输出，否则就没声音了

        window.__musicAnalyser = {
            context,
            analyser,
            data: new Uint8Array(analyser.frequencyBinCount),
        };
    } catch {
        window.__musicAnalyser = null;
    }

    return window.__musicAnalyser;
}

/** 虚拟节拍：无音频可分析时的兜底律动 */
function fakeBars(time, bars, dt) {
    const beat = Math.max(0, Math.sin(time * 3.1)) ** 3;

    for (let i = 0; i < BAR_COUNT; i++) {
        const position = i / BAR_COUNT;
        const wave = Math.sin(time * 2.2 + position * 7.5) * 0.5 + 0.5;
        const shape = 0.6 + 0.4 * (1 - Math.abs(position - 0.5) * 2);   // 中间高两边低
        const target = (0.16 + wave * 0.24) * shape + beat * 0.3 * wave;

        bars[i] += (target - bars[i]) * Math.min(1, dt * 5);
    }
}

/** 真实频谱 → 各柱高度（0~1，带平滑） */
function realBars(analyser, bars) {
    analyser.analyser.getByteFrequencyData(analyser.data);

    const data = analyser.data;

    // 高频段基本是空的，只取前面 70%
    const usable = Math.floor(data.length * 0.7);

    for (let i = 0; i < BAR_COUNT; i++) {
        const from = Math.floor((i / BAR_COUNT) * usable);
        const to = Math.max(from + 1, Math.floor(((i + 1) / BAR_COUNT) * usable));
        let sum = 0;

        for (let j = from; j < to; j++) {
            sum += data[j];
        }

        const level = sum / ((to - from) * 255);

        // 平滑跟随，避免柱子上蹿下跳
        bars[i] += (level - bars[i]) * 0.35;
    }
}

function makeNote(initial) {
    return {
        glyph: NOTE_GLYPHS[Math.floor(Math.random() * NOTE_GLYPHS.length)],
        x: Math.random(),
        y: initial ? Math.random() : 1.06 + Math.random() * 0.08,
        speed: 0.05 + Math.random() * 0.06,
        sway: 8 + Math.random() * 18,
        phase: Math.random() * Math.PI * 2,
        size: 13 + Math.random() * 10,
        alpha: 0.22 + Math.random() * 0.3,
    };
}

function mount(canvas) {
    let analyser = null;
    const bars = new Array(BAR_COUNT).fill(0.1);
    const notes = Array.from({ length: NOTE_COUNT }, () => makeNote(true));
    const ripples = [];

    const surface = createSurface(canvas, {
        onPointer: (point) => {
            if (point && ripples.length < MAX_RIPPLES && Math.random() < 0.3) {
                ripples.push({ x: point.x, y: point.y, radius: 4, alpha: 0.45 });
            }
        },
        onFrame: (ctx, { time, dt, width, height }) => {
            ctx.clearRect(0, 0, width, height);

            /* ---------------------------- 采样当前能量 ---------------------------- */
            // 等用户真正点了播放再接入分析器：遵循自动播放策略，也避免创建即被挂起
            if (! analyser) {
                const audio = document.querySelector('#mb-audio');

                if (audio && ! audio.paused) {
                    analyser = getAnalyser();
                }
            }

            if (analyser) {
                // 自动播放策略下上下文可能是挂起的，尝试恢复
                if (analyser.context.state === 'suspended') {
                    analyser.context.resume().catch(() => {});
                }

                realBars(analyser, bars);
            } else {
                fakeBars(time, bars, dt);
            }

            const energy = Math.min(1, Math.max(0.08, bars.reduce((sum, value) => sum + value, 0) / BAR_COUNT));

            /* ----------------------- 频谱柱：光点竖排、底部对齐 ----------------------- */
            const gap = width / BAR_COUNT;
            const maxHeight = height * 0.6;

            bars.forEach((level, index) => {
                const x = gap * (index + 0.5);
                const dotSize = Math.max(2, gap * 0.32);
                const barHeight = Math.max(dotSize, level * maxHeight);
                const dots = Math.max(2, Math.round(barHeight / (dotSize * 1.5)));
                const rgb = BAR_COLORS[index % BAR_COLORS.length];

                ctx.fillStyle = `rgb(${rgb.join(',')})`;

                for (let dot = 0; dot < dots; dot++) {
                    const ratio = dot / dots;
                    const y = height - 8 - ratio * barHeight;
                    const size = dotSize * (1 - ratio * 0.35);

                    ctx.globalAlpha = (0.46 - ratio * 0.28) * (0.6 + energy * 0.7);
                    ctx.fillRect(x - size / 2, y - size / 2, size, size);
                }
            });

            ctx.globalAlpha = 1;

            /* ------------------------ 上升音符：节拍越强升得越快 ------------------------ */
            ctx.fillStyle = `rgb(${NOTE_COLOR})`;

            notes.forEach((note, index) => {
                note.y -= note.speed * (0.7 + energy * 1.2) * dt;
                note.phase += dt * 1.6;

                if (note.y < -0.12) {
                    notes[index] = makeNote(false);

                    return;
                }

                const x = note.x * width + Math.sin(note.phase) * note.sway;
                const y = note.y * height;

                ctx.globalAlpha = note.alpha * Math.min(1, (1.06 - note.y) * 4) * (0.6 + energy * 0.8);
                ctx.font = `600 ${note.size}px "Segoe UI Symbol", "Apple Symbols", system-ui, sans-serif`;
                ctx.fillText(note.glyph, x, y);
            });

            ctx.globalAlpha = 1;

            /* --------------------------- 鼠标涟漪：声波扩散 --------------------------- */
            for (let i = ripples.length - 1; i >= 0; i--) {
                const ripple = ripples[i];

                ripple.radius += dt * 90;
                ripple.alpha -= dt * 0.55;

                if (ripple.alpha <= 0 || ripple.radius > 160) {
                    ripples.splice(i, 1);

                    continue;
                }

                ctx.globalAlpha = ripple.alpha;
                ctx.strokeStyle = `rgb(${RIPPLE_COLOR})`;
                ctx.lineWidth = 1.2;
                ctx.beginPath();
                ctx.arc(ripple.x, ripple.y, ripple.radius, 0, Math.PI * 2);
                ctx.stroke();
            }

            ctx.globalAlpha = 1;
        },
    });

    return surface;
}

let cleanup = null;

function boot() {
    cleanup?.();
    cleanup = null;

    const canvas = document.querySelector('[data-music-particles]');

    if (canvas instanceof HTMLCanvasElement) {
        cleanup = mount(canvas);
    }
}

if (typeof document !== 'undefined') {
    if (! window.__musicParticlesBound) {
        window.__musicParticlesBound = true;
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
