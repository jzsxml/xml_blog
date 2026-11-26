/**
 * 站内页面切换（无刷新）。
 *
 * 目的：让音乐盒播放器在「切换到其他页面」时不被销毁 —— 播放器位于 #page-shell 之外，
 * 这里只替换页面容器，因此 <audio> 元素与播放进度都会原样保留。
 * 脚本执行：页面级的 Vite 资源会重新插入（带时间戳，避免被浏览器模块缓存跳过），
 * 内联脚本会重新创建并立即执行；播放器则通过 pjax:navigate 事件自动收成迷你条。
 */

// 这些路径不做无刷新切换（后台、接口、下载、跳转、图片/音频输出等）
const SKIP_PATTERNS = [
    /^\/admin(\/|$)/i,
    /^\/api(\/|$)/i,
    /^\/download(\/|$)/i,
    /^\/build(\/|$)/i,
    /^\/storage(\/|$)/i,
    /^\/site-media(\/|$)/i,
    /^\/music\/\d+\/(audio|cover)(\/|$)/i,
    /\/go(\/|$)/i,
    /^\/up(\/|$)/i,
    /^\/login(\/|$)/i,
    /^\/logout(\/|$)/i,
];

// 布局级资源（app.js）：不能重复执行，否则播放器会被初始化两次
const BASE_SCRIPT = /(?:^|\/)app-[A-Za-z0-9_-]+\.js$|resources\/js\/app\.js/;

let baseScripts = new Set();
let injected = [];
let navigating = false;

// 当前 #page-shell 对应的地址，用于区分「真正的换页」与「仅锚点变化」
let loadedUrl = window.location.href;

/**
 * 同页锚点跳转：由脚本自己滚动。
 *
 * 部分浏览器在 hash 变化时也会触发 popstate，pjax 若把它当成换页会重新拉取页面
 * 并 scrollTo(0)，表现就是「点了分类却没跳」。这里统一接管，滚动 + 同步 hash。
 */
function scrollToAnchor(element) {
    const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

    element.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
    window.history.replaceState(window.history.state, '', `#${element.id}`);
}

function normalize(url) {
    return new URL(url, window.location.href).href;
}

function shouldSkip(url) {
    const { pathname } = new URL(url, window.location.href);

    return SKIP_PATTERNS.some((pattern) => pattern.test(pathname));
}

/**
 * 是否是「同页锚点」链接（如 href="#tool-group-1"）。
 * 只认纯片段写法：href="#" 的空占位链接与 target="_blank" 不在此列，保持原行为。
 */
function isSamePageAnchor(anchor) {
    if (!anchor || anchor.hasAttribute('download') || anchor.hasAttribute('target')) {
        return false;
    }

    if ((anchor.getAttribute('rel') || '').split(/\s+/).includes('external')) {
        return false;
    }

    const href = anchor.getAttribute('href') ?? '';

    return href.startsWith('#') && href.length > 1;
}

function isInternalLink(anchor) {
    if (!anchor || !anchor.getAttribute('href')) {
        return false;
    }

    if (anchor.dataset.pjax === 'false' || anchor.hasAttribute('download') || anchor.hasAttribute('target')) {
        return false;
    }

    if ((anchor.getAttribute('rel') || '').split(/\s+/).includes('external')) {
        return false;
    }

    const href = anchor.href;

    if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) {
        return false;
    }

    if (new URL(href, window.location.href).origin !== window.location.origin) {
        return false;
    }

    return !shouldSkip(href);
}

function syncAssets(doc) {
    // 移除上一次注入的页面级脚本，避免 head 里越堆越多
    injected.forEach((element) => element.remove());
    injected = [];

    // 样式：缺什么补什么（不移除，避免布局闪动）
    doc.head.querySelectorAll('link[rel="stylesheet"]').forEach((link) => {
        // DOMParser 生成的文档没有基准地址，这里取原始属性再按当前站点解析
        const href = normalize(link.getAttribute('href'));

        if (!document.head.querySelector(`link[rel="stylesheet"][href="${href}"]`)) {
            const element = document.createElement('link');

            element.rel = 'stylesheet';
            element.href = href;
            document.head.appendChild(element);
        }
    });

    // 脚本：布局级资源跳过，页面级资源重新执行
    doc.head.querySelectorAll('script[src]').forEach((script) => {
        const src = normalize(script.getAttribute('src'));

        if (baseScripts.has(src) || BASE_SCRIPT.test(new URL(src).pathname)) {
            return;
        }

        const element = document.createElement('script');

        element.src = `${src}${src.includes('?') ? '&' : '?'}pjax=${Date.now()}`;

        if (script.type) {
            element.type = script.type;
        }

        document.head.appendChild(element);
        injected.push(element);
    });
}

const EXECUTABLE_SCRIPT_TYPES = new Set([
    '',
    'text/javascript',
    'application/javascript',
    'module',
    'text/ecmascript',
    'application/ecmascript',
]);

function isExecutableInlineScript(script) {
    const type = (script.getAttribute('type') || '').trim().toLowerCase();

    return EXECUTABLE_SCRIPT_TYPES.has(type);
}

// 用 innerHTML 替换节点时内联脚本不会执行，这里重建一次（仅 JavaScript；JSON-LD 等保留原节点）
function runInlineScripts(shell) {
    shell.querySelectorAll('script:not([src])').forEach((old) => {
        if (! isExecutableInlineScript(old)) {
            return;
        }

        const element = document.createElement('script');
        const type = old.getAttribute('type');

        if (type) {
            element.type = type;
        }

        element.textContent = old.textContent;
        old.replaceWith(element);
    });
}

async function navigate(url, { push = true, preserveScroll = false } = {}) {
    if (navigating) {
        return;
    }

    const savedScrollY = preserveScroll ? window.scrollY : null;

    navigating = true;
    document.documentElement.dataset.pjaxLoading = '1';

    // 广播给加载提示（resources/js/page-loading.js）
    document.dispatchEvent(new CustomEvent('pjax:start', { detail: { url } }));

    try {
        const response = await fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });

        const type = response.headers.get('content-type') || '';

        // 非 HTML（下载、重定向到文件等）或出错时退回整页跳转
        if (!response.ok || !type.includes('text/html')) {
            window.location.assign(url);

            return;
        }

        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        const next = doc.getElementById('page-shell');
        const current = document.getElementById('page-shell');

        if (!next || !current) {
            window.location.assign(url);

            return;
        }

        current.replaceWith(document.importNode(next, true));

        const shell = document.getElementById('page-shell');

        runInlineScripts(shell);
        syncAssets(doc);
        document.title = doc.title || document.title;

        if (push) {
            window.history.pushState({ pjax: true }, '', url);
        }

        loadedUrl = window.location.href;

        if (preserveScroll && savedScrollY !== null) {
            window.scrollTo({ top: savedScrollY, behavior: 'auto' });
        } else {
            window.scrollTo({ top: 0, behavior: 'auto' });

            // 跨页锚点（如 /tools#tool-group-3）：新内容上屏后滚到对应位置
            const hash = new URL(url, window.location.href).hash;

            if (hash !== '') {
                document.getElementById(decodeURIComponent(hash.slice(1)))?.scrollIntoView({ block: 'start' });
            }
        }

        document.dispatchEvent(new CustomEvent('pjax:navigate', { detail: { url } }));
        document.dispatchEvent(new CustomEvent('pjax:loaded', { detail: { url } }));
    } catch {
        window.location.assign(url);
    } finally {
        navigating = false;
        delete document.documentElement.dataset.pjaxLoading;
    }
}

function initPjax() {
    baseScripts = new Set(
        Array.from(document.head.querySelectorAll('script[src]'))
            .map((script) => normalize(script.getAttribute('src')))
            .filter((src) => BASE_SCRIPT.test(new URL(src).pathname)),
    );

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const anchor = event.target.closest('a');

        // 同页锚点：自己平滑滚动，不重新加载页面（后台这类链接同样适用）
        if (isSamePageAnchor(anchor)) {
            const element = document.getElementById(decodeURIComponent(anchor.getAttribute('href').slice(1)));

            if (element) {
                event.preventDefault();
                scrollToAnchor(element);
            }

            return;
        }

        if (!isInternalLink(anchor)) {
            return;
        }

        // 兜底：写成完整地址的同页锚点（如 /tools#tool-group-1）也不走无刷新换页
        const target = new URL(anchor.href, window.location.href);

        if (target.pathname === window.location.pathname && target.search === window.location.search && target.hash !== '') {
            return;
        }

        event.preventDefault();
        navigate(target.href);
    });

    // GET 表单（搜索等）同样走无刷新切换
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!form || form.dataset.pjax === 'false' || (form.method || 'get').toLowerCase() !== 'get') {
            return;
        }

        const action = new URL(form.getAttribute('action') || window.location.href, window.location.href);
        const params = new URLSearchParams(new FormData(form));

        params.forEach((value, key) => action.searchParams.set(key, value));

        if (action.origin !== window.location.origin || shouldSkip(action.href)) {
            return;
        }

        event.preventDefault();
        navigate(action.href);
    });

    window.addEventListener('popstate', () => {
        const next = new URL(window.location.href);
        const current = new URL(loadedUrl);

        // 只是锚点变化（部分浏览器会在这里触发 popstate）：交给浏览器滚动，不重新加载页面
        if (next.pathname === current.pathname && next.search === current.search && next.hash !== current.hash) {
            document.getElementById(decodeURIComponent(next.hash.slice(1)))?.scrollIntoView({ block: 'start' });

            return;
        }

        navigate(window.location.href, { push: false });
    });

    window.Pjax = { navigate };
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPjax);
    } else {
        initPjax();
    }
}
