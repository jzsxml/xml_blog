/**
 * 注册 PWA Service Worker（仅 HTTPS 前台，跳过后台）。
 */
export function registerServiceWorker() {
    if (typeof navigator === 'undefined' || ! ('serviceWorker' in navigator)) {
        return;
    }

    if (! window.isSecureContext) {
        return;
    }

    const path = window.location.pathname;

    if (path.startsWith('/admin')) {
        return;
    }

    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {
            // 静默：部分浏览器隐私模式或策略会拒绝注册
        });
    });
}