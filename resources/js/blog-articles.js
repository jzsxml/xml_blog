/**
 * 文章栏目页：头部粒子 + 「/」聚焦搜索框。
 */

import { mountParticleField } from './lib/particles.js';

const COLORS = [
    [165, 180, 252],
    [196, 181, 253],
    [224, 231, 255],
    [255, 255, 255],
];

const state = (window.__articlesEffects ??= { particle: null, searchShortcut: null });

function teardown() {
    state.particle?.();
    state.particle = null;
    state.searchShortcut?.();
    state.searchShortcut = null;
}

function bindSearchShortcut() {
    const input = document.querySelector('[data-articles-search]');

    if (! (input instanceof HTMLInputElement)) {
        return null;
    }

    const onKeyDown = (event) => {
        const tag = (event.target?.tagName || '').toLowerCase();

        if (event.key !== '/' || tag === 'input' || tag === 'textarea' || tag === 'select' || event.target?.isContentEditable) {
            return;
        }

        if (! window.location.pathname.replace(/\/$/, '').endsWith('/articles')) {
            return;
        }

        event.preventDefault();
        input.focus();
        input.select?.();
    };

    document.addEventListener('keydown', onKeyDown);

    return () => document.removeEventListener('keydown', onKeyDown);
}

function boot() {
    teardown();

    const canvas = document.querySelector('[data-articles-particles]');

    if (canvas instanceof HTMLCanvasElement) {
        state.particle = mountParticleField(canvas, {
            mode: 'sweep',
            colors: COLORS,
            baseAngle: -0.45,
            spread: 0.35,
            density: 7200,
            minCount: 16,
            maxCount: 80,
            radius: [0.6, 2],
            speed: [8, 70],
            sway: [1.5, 5],
            twinkle: 0.18,
            pointer: 1.1,
            opacity: 0.85,
            fadeZone: 0.45,
        });
    }

    state.searchShortcut = bindSearchShortcut();
}

if (typeof document !== 'undefined') {
    if (! window.__articlesParticlesBound) {
        window.__articlesParticlesBound = true;
        document.addEventListener('pjax:navigate', teardown);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
}