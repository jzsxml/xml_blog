/**
 * 跳转加载提示：顶部进度条 + 延迟出现的遮罩转圈。
 *
 * 目的：点链接 / 提交表单到新页面出现的这段时间，给用户一个「正在加载」的反馈，
 * 避免点了半天页面没动静、以为没点上。
 *
 * 覆盖两种跳转：
 * 1. 站内无刷新切换（pjax，见 pjax.js）——监听 pjax:start / pjax:loaded 事件；
 * 2. 普通整页跳转（pjax 跳过的链接、POST 表单、后台页面）——这里自己判断。
 *
 * 两个细节：
 * - 进度条立刻出现，遮罩（转圈）要等超过 SLOW_DELAY 才浮现，快速跳转不会闪一下；
 * - 被脚本 AJAX 接管、不换页的链接 / 表单（会 preventDefault）不提示，否则遮罩会一直挂着。
 *
 * 元素挂在 #page-shell 之外，因此 pjax 换页不会把它替换掉。
 * 需要临时关闭某条链接 / 某个表单的提示时，给它加 data-no-loading 属性即可。
 */

// 等待多久后才浮现遮罩（毫秒）
const SLOW_DELAY = 200;

// 兜底：超过这个时间强制收起，避免异常情况下进度条一直转
const SAFETY_TIMEOUT = 12000;

// 文件 / 媒体 / 下载类地址：点了当前页不切换，不需要加载提示
const NO_LOADING_PATTERNS = [
    /^\/download(\/|$)/i,
    /^\/build(\/|$)/i,
    /^\/storage(\/|$)/i,
    /^\/site-media(\/|$)/i,
    /^\/music\/\d+\/(?:audio|cover)(\/|$)/i,
    /^\/up(\/|$)/i,
    /\/go(\/|$)/i,
];

// 以文件后缀结尾的地址（下载、图片直出等）
const FILE_EXTENSION = /\.(?:zip|rar|7z|tar|gz|bz2|pdf|docx?|xlsx?|pptx?|txt|csv|json|xml|mp3|flac|wav|m4a|aac|ogg|mp4|mkv|avi|mov|webm|apk|exe|dmg|iso|png|jpe?g|gif|webp|svg|ico)$/i;

let active = false;
let slowTimer = null;
let safetyTimer = null;

/**
 * 懒创建进度条与遮罩，只创建一次。
 */
function ensureElements() {
    if (document.querySelector('[data-page-progress]')) {
        return;
    }

    const progress = document.createElement('div');
    progress.className = 'page-progress';
    progress.setAttribute('data-page-progress', '');
    progress.setAttribute('aria-hidden', 'true');
    progress.append(document.createElement('span'));

    const veil = document.createElement('div');
    veil.className = 'page-loading-veil';
    veil.setAttribute('data-page-loading-veil', '');
    veil.setAttribute('aria-hidden', 'true');

    const spinner = document.createElement('div');
    spinner.className = 'page-loading-spinner';

    const text = document.createElement('p');
    text.className = 'page-loading-text';
    text.textContent = '加载中…';

    veil.append(spinner, text);

    document.body.append(progress, veil);
}

function start() {
    if (active) {
        return;
    }

    active = true;
    ensureElements();

    const root = document.documentElement;
    root.dataset.pageLoading = '';

    slowTimer = window.setTimeout(() => root.classList.add('is-page-loading-slow'), SLOW_DELAY);
    safetyTimer = window.setTimeout(stop, SAFETY_TIMEOUT);
}

function stop() {
    window.clearTimeout(slowTimer);
    window.clearTimeout(safetyTimer);
    slowTimer = null;
    safetyTimer = null;
    active = false;

    const root = document.documentElement;
    root.classList.remove('is-page-loading-slow');
    delete root.dataset.pageLoading;
}

/**
 * 等本轮事件处理结束后再判断：AJAX 表单 / 被脚本拦截的链接都会 preventDefault，
 * 这类「不换页」的操作不该出现加载提示。
 */
function afterEvent(event, callback) {
    window.setTimeout(() => {
        if (! event.defaultPrevented) {
            callback();
        }
    }, 0);
}

function isFileLike(url) {
    return NO_LOADING_PATTERNS.some((pattern) => pattern.test(url.pathname))
        || FILE_EXTENSION.test(url.pathname);
}

// 同页锚点（仅 hash 变化）：不换页，交给浏览器 / pjax 滚动
function isSamePageAnchor(url) {
    return url.pathname === window.location.pathname
        && url.search === window.location.search
        && url.hash !== '';
}

function handleLink(event) {
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    const anchor = event.target.closest?.('a[href]');

    // 新窗口 / 下载 / 显式声明不加提示的链接不处理
    if (! anchor || anchor.target || anchor.hasAttribute('download') || anchor.hasAttribute('data-no-loading')) {
        return;
    }

    if ((anchor.getAttribute('rel') || '').split(/\s+/).includes('external')) {
        return;
    }

    const href = anchor.getAttribute('href') || '';

    if (href === '' || href.startsWith('#') || /^(?:mailto:|tel:|javascript:|data:)/i.test(href)) {
        return;
    }

    const url = new URL(anchor.href, window.location.href);

    // 站外链接由浏览器接管；同页锚点与文件类地址不提示
    if (url.origin !== window.location.origin || isSamePageAnchor(url) || isFileLike(url)) {
        return;
    }

    afterEvent(event, start);
}

function handleSubmit(event) {
    const form = event.target;

    if (! form || form.hasAttribute('data-no-loading')) {
        return;
    }

    const action = new URL(form.getAttribute('action') || window.location.href, window.location.href);

    if (action.origin !== window.location.origin || isFileLike(action)) {
        return;
    }

    afterEvent(event, start);
}

function initPageLoading() {
    ensureElements();

    document.addEventListener('click', handleLink);
    document.addEventListener('submit', handleSubmit);

    // 站内无刷新切换：由 pjax.js 广播
    document.addEventListener('pjax:start', start);
    document.addEventListener('pjax:loaded', () => {
        // 等新内容真正上屏再收起，避免旧页面「闪一下」
        window.requestAnimationFrame(() => window.requestAnimationFrame(stop));
    });

    // 后退 / 前进（含 bfcache 恢复）时清掉可能残留的加载态；
    // 注意不要监听 pagehide —— 那样整页跳转刚显示的进度条会立刻被收掉。
    window.addEventListener('pageshow', stop);
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPageLoading);
    } else {
        initPageLoading();
    }
}
