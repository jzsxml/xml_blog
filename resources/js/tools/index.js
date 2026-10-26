/**
 * 在线工具的公共脚本（工具列表页与各工具页都会加载）：
 *
 * 1. 使用记录：记住最近点开过的工具，保存在浏览器本地（localStorage），
 *    换页、关掉浏览器再回来都还在，隐私模式下写入失败会自动忽略。
 * 2. 工具搜索：列表页按名称、用途、标签实时过滤卡片，并把关键词同步到地址栏（?q=）。
 */

// 反馈弹层：工具页全局可用，事件挂在 document 上，PJAX 换页后依然有效
import './feedback.js';

const STORAGE_KEY = 'tools:recent';
const MAX_RECENT = 8;

/** 读取最近使用记录（容错：损坏的数据直接丢弃）。 */
function readRecent() {
    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        const list = raw ? JSON.parse(raw) : [];

        return Array.isArray(list) ? list.filter((item) => item && item.name && item.url) : [];
    } catch (error) {
        return [];
    }
}

function writeRecent(list) {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
    } catch (error) {
        /* 无痕模式 / 存储被禁用时忽略 */
    }
}

/** 记录一次使用：同一工具去重后置顶。 */
function recordUse({ route, name, url }) {
    if (!route || !name || !url) {
        return;
    }

    const list = readRecent().filter((item) => item.route !== route);
    list.unshift({ route, name, url, time: Date.now() });

    writeRecent(list.slice(0, MAX_RECENT));
}

function formatTime(timestamp) {
    const diff = Date.now() - Number(timestamp || 0);

    if (!Number.isFinite(diff) || diff < 0) {
        return '';
    }

    if (diff < 60 * 1000) {
        return '刚刚';
    }

    if (diff < 60 * 60 * 1000) {
        return `${Math.floor(diff / 60000)} 分钟前`;
    }

    if (diff < 24 * 60 * 60 * 1000) {
        return `${Math.floor(diff / 3600000)} 小时前`;
    }

    const date = new Date(Number(timestamp));

    return `${date.getMonth() + 1}-${String(date.getDate()).padStart(2, '0')}`;
}

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    }[char]));
}

/** 渲染「最近使用」列表（列表页与工具页侧栏共用）。 */
function renderRecent() {
    const containers = document.querySelectorAll('[data-recent-tools]');

    if (containers.length === 0) {
        return;
    }

    const list = readRecent();

    containers.forEach((container) => {
        const target = container.querySelector('[data-recent-list]');

        if (!target) {
            return;
        }

        if (list.length === 0) {
            container.classList.add('hidden');

            return;
        }

        container.classList.remove('hidden');

        target.innerHTML = list.map((item) => `
            <li>
                <a href="${escapeHtml(item.url)}"
                   class="flex items-center justify-between gap-3 rounded-xl px-3 py-2 text-sm text-slate-600 transition hover:bg-slate-100 hover:text-indigo-600">
                    <span class="truncate">${escapeHtml(item.name)}</span>
                    <span class="shrink-0 text-[11px] text-slate-400">${formatTime(item.time)}</span>
                </a>
            </li>
        `).join('');
    });
}

/** 清空使用记录。 */
function bindClear() {
    document.querySelectorAll('[data-recent-clear]').forEach((button) => {
        button.addEventListener('click', () => {
            writeRecent([]);
            renderRecent();
        });
    });
}

/** 点击工具链接时写入记录；直接进入某个工具页也会记录一次。 */
function bindTracking() {
    document.querySelectorAll('[data-tool-link]').forEach((link) => {
        link.addEventListener('click', () => {
            recordUse({
                route: link.dataset.toolRoute,
                name: link.dataset.toolName,
                url: link.getAttribute('href'),
            });
        });
    });

    const active = document.querySelector('[data-tool-link].tool-nav-link-active');

    if (active) {
        recordUse({
            route: active.dataset.toolRoute,
            name: active.dataset.toolName,
            url: active.getAttribute('href'),
        });
    }
}

/**
 * 顶部工具导航：分类下拉面板。
 *
 * 桌面端悬停即展开、移开稍作延迟再收起（避免鼠标划过缝隙时闪断）；触屏没有 hover，
 * 只响应点击；点击面板之外或按 Esc 关闭当前展开项。
 */
function initToolNav() {
    const groups = Array.from(document.querySelectorAll('[data-nav-group]'));

    if (groups.length === 0) {
        return;
    }

    const canHover = window.matchMedia('(hover: hover)').matches;
    let closeTimer = null;

    const close = (group) => {
        group.classList.remove('is-open');
        group.querySelector('[data-nav-toggle]')?.setAttribute('aria-expanded', 'false');
    };

    const closeAll = (except) => {
        groups.forEach((group) => {
            if (group !== except) {
                close(group);
            }
        });
    };

    /**
     * 展开时给面板定位：垂直方向由 CSS 的 lg:top-full 紧贴按钮，这里只处理水平方向。
     */
    const positionPanel = (group) => {
        const panel = group.querySelector('.tool-nav-panel');

        if (!panel) {
            return;
        }

        // 移动端面板在导航条内静态展开，不参与浮层定位
        if (!window.matchMedia('(min-width: 1024px)').matches) {
            panel.style.left = '';

            return;
        }

        // 靠右的分类面板可能超出视口，向左回收
        const overflow = group.getBoundingClientRect().left + panel.offsetWidth - window.innerWidth + 16;

        panel.style.left = overflow > 0 ? `${-overflow}px` : '';
    };

    const open = (group) => {
        window.clearTimeout(closeTimer);
        closeAll(group);
        group.classList.add('is-open');
        group.querySelector('[data-nav-toggle]')?.setAttribute('aria-expanded', 'true');
        // 先展开（display 变为 block）再测量宽度，否则量到的是 0
        positionPanel(group);
    };

    groups.forEach((group) => {
        const toggle = group.querySelector('[data-nav-toggle]');

        if (!toggle) {
            return;
        }

        toggle.addEventListener('click', (event) => {
            event.preventDefault();

            if (group.classList.contains('is-open')) {
                close(group);
            } else {
                open(group);
            }
        });

        if (canHover) {
            group.addEventListener('mouseenter', () => open(group));
            group.addEventListener('mouseleave', () => {
                // 延迟收起，并在真正关闭前复核一次 :hover：面板是 group 的后代，
                // 鼠标落到面板上时 group 会重新处于 :hover，避免斜向移入时被误判为离开
                closeTimer = window.setTimeout(() => {
                    if (!group.matches(':hover')) {
                        close(group);
                    }
                }, 200);
            });
        }
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-nav-group]')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAll();
        }
    });

    // 面板位置按展开瞬间的布局算好，窗口尺寸变化后就失效了，直接收起
    window.addEventListener('resize', () => closeAll());
}

/** 列表页搜索：按 data-tool-keywords 过滤卡片，分组标题随结果显隐。 */
function initSearch() {
    const input = document.querySelector('[data-tool-search]');

    if (!input) {
        return;
    }

    const items = Array.from(document.querySelectorAll('[data-tool-item]'));
    const sections = Array.from(document.querySelectorAll('[data-tool-section]'));
    const counter = document.querySelector('[data-tool-search-count]');
    const empty = document.querySelector('[data-tool-search-empty]');
    const clearButton = document.querySelector('[data-tool-search-clear]');
    const params = new URLSearchParams(window.location.search);

    if (params.get('q')) {
        input.value = params.get('q');
    }

    const apply = (syncUrl = true) => {
        const keyword = input.value.trim();
        const needle = keyword.toLowerCase();
        let matched = 0;

        items.forEach((item) => {
            const haystack = (item.dataset.toolKeywords || '').toLowerCase();
            const visible = needle === '' || haystack.includes(needle);

            item.classList.toggle('hidden', !visible);

            if (visible) {
                matched += 1;
            }
        });

        sections.forEach((section) => {
            const visible = section.querySelectorAll('[data-tool-item]:not(.hidden)').length;

            section.classList.toggle('hidden', needle !== '' && visible === 0);
        });

        if (counter) {
            counter.textContent = needle === '' ? `共 ${items.length} 个工具` : `找到 ${matched} 个工具`;
        }

        if (empty) {
            empty.classList.toggle('hidden', matched !== 0);
        }

        if (clearButton) {
            clearButton.classList.toggle('hidden', keyword === '');
        }

        if (syncUrl) {
            const url = new URL(window.location.href);

            if (keyword === '') {
                url.searchParams.delete('q');
            } else {
                url.searchParams.set('q', keyword);
            }

            window.history.replaceState({}, '', url);
        }
    };

    input.addEventListener('input', () => apply());

    // 快捷键：按 / 或 Ctrl（⌘）+ K 直接聚焦搜索框，省掉"先点输入框"这一步
    document.addEventListener('keydown', (event) => {
        const target = event.target;
        const typing = target instanceof HTMLElement
            && (target.closest('input, textarea, select') !== null || target.isContentEditable);
        const slash = event.key === '/' && !typing && !event.ctrlKey && !event.metaKey && !event.altKey;
        const combo = (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k';

        if (! slash && ! combo) {
            return;
        }

        event.preventDefault();
        input.focus();
        input.select();
    });

    if (clearButton) {
        clearButton.addEventListener('click', () => {
            input.value = '';
            apply();
            input.focus();
        });
    }

    apply(false);
}

function init() {
    bindTracking();
    renderRecent();
    bindClear();
    initToolNav();
    initSearch();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
