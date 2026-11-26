// 无刷新页面切换（让按需加载的播放器跨页继续播放）
import './pjax.js';
import { initPostListView } from './blog-post-view.js';
// 跳转加载提示：普通整页跳转与 pjax 无刷新切换都会出现顶部进度条
import './page-loading.js';
import { registerServiceWorker } from './sw-register.js';
// 音乐盒播放器改为「按需加载」：这里不再静态引入，
// 由 initMusicBox() 在用户点播放时 import('./music-player.js')，避免每个页面都带上播放器。

/**
 * 站点通用交互：复制文本（如网盘提取码）。
 */
function initCopyText() {
    document.addEventListener('click', async (event) => {
        const trigger = event.target.closest('[data-copy-text]');

        if (! trigger) {
            return;
        }

        const text = trigger.dataset.copyText ?? '';

        if (text === '') {
            return;
        }

        const original = trigger.textContent;

        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
            } else {
                const helper = document.createElement('textarea');
                helper.value = text;
                helper.setAttribute('readonly', '');
                helper.style.position = 'fixed';
                helper.style.opacity = '0';
                document.body.append(helper);
                helper.select();
                document.execCommand('copy');
                helper.remove();
            }

            trigger.textContent = '已复制';
        } catch {
            trigger.textContent = '复制失败';
        }

        window.setTimeout(() => {
            trigger.textContent = original;
        }, 1500);
    });
}

/**
 * 窄屏导航：点击「菜单」展开全部栏目，点击栏目 / 空白处 / Esc 收起。
 *
 * 事件委托到 document：pjax 切页会替换整个 #page-shell（含导航），
 * 委托绑定一次即可一直有效，无需每次换页重新绑定。
 */
function initMobileNav() {
    const menuOpen = () => ! (document.querySelector('[data-nav-menu]')?.classList.contains('hidden') ?? true);

    function setOpen(open) {
        const menu = document.querySelector('[data-nav-menu]');
        const toggle = document.querySelector('[data-site-nav-toggle]');

        if (! menu || ! toggle) {
            return;
        }

        menu.classList.toggle('hidden', ! open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.querySelector('[data-nav-icon="open"]')?.classList.toggle('hidden', open);
        toggle.querySelector('[data-nav-icon="close"]')?.classList.toggle('hidden', ! open);
    }

    const close = () => setOpen(false);

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-site-nav-toggle]')) {
            setOpen(! menuOpen());

            return;
        }

        // 点击栏目后立刻收起（pjax 换页前先收，避免展开状态闪一下）
        if (event.target.closest('[data-nav-menu] a')) {
            close();

            return;
        }

        // 点击菜单与按钮之外的区域收起
        if (! event.target.closest('[data-nav-menu]')) {
            close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });

    // 视口变宽（回到桌面端）时收起，避免展开状态残留
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024) {
            close();
        }
    });

    // 换页后导航是新的，默认收起
    document.addEventListener('pjax:navigate', close);
}

/**
 * 皮肤切换：白天（默认）/ 黑夜。
 *
 * 主题类加在 <html> 上，pjax 换页只替换 #page-shell，因此切页不会丢；
 * 按钮用事件委托绑定一次，换页后新渲染出来的按钮无需重新绑定。
 */
function initThemeToggle() {
    const STORAGE_KEY = 'theme';
    const root = document.documentElement;

    const current = () => (root.classList.contains('dark') ? 'dark' : 'light');

    /** 同步按钮的图标、提示与无障碍属性：显示的是「点击后会切换到的模式」 */
    function paint(theme) {
        const isDark = theme === 'dark';
        const target = isDark ? '白天模式' : '黑夜模式';

        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            button.setAttribute('aria-label', `切换到${target}`);
            button.setAttribute('title', `切换到${target}`);
            button.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            button.querySelector('[data-theme-icon="dark"]')?.classList.toggle('hidden', isDark);
            button.querySelector('[data-theme-icon="light"]')?.classList.toggle('hidden', ! isDark);
        });
    }

    function apply(theme) {
        root.classList.toggle('dark', theme === 'dark');

        try {
            window.localStorage.setItem(STORAGE_KEY, theme);
        } catch {
            /* 隐私模式 / 存储被禁用时忽略 */
        }

        paint(theme);
    }

    document.addEventListener('click', (event) => {
        if (! event.target.closest('[data-theme-toggle]')) {
            return;
        }

        apply(current() === 'dark' ? 'light' : 'dark');
    });

    // 换页后按钮是新渲染的，重新同步一次图标与提示
    document.addEventListener('pjax:loaded', () => paint(current()));

    paint(current());
}

/**
 * 返回顶部：向下滚动一屏后出现在右下角，点击平滑回到页面顶部。
 *
 * 按钮位于 #page-shell 之外（pjax 切页不会重建），只需绑定一次；
 * 切页时 pjax 会把滚动位置重置到顶部，这里在换页后再重算一次可见状态。
 */
function initBackToTop() {
    const button = document.querySelector('[data-back-to-top]');

    if (! button) {
        return;
    }

    const THRESHOLD = 320;
    let frame = null;

    function paint() {
        frame = null;

        const visible = window.scrollY > THRESHOLD;

        button.classList.toggle('opacity-0', ! visible);
        button.classList.toggle('translate-y-2', ! visible);
        button.classList.toggle('pointer-events-none', ! visible);
        button.setAttribute('aria-hidden', visible ? 'false' : 'true');
        button.tabIndex = visible ? 0 : -1;
    }

    function schedule() {
        if (frame === null) {
            frame = window.requestAnimationFrame(paint);
        }
    }

    button.addEventListener('click', () => {
        const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

        window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
    });

    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule);
    document.addEventListener('pjax:navigate', schedule);
    document.addEventListener('pjax:loaded', schedule);

    paint();
}

/**
 * 顶部导航的二级下拉（桌面端浮层）。
 *
 * 事件都绑在 document 上（委托）：pjax 换页会替换整个 #page-shell（含导航），
 * 委托绑定一次即可一直有效，换页后新渲染出来的下拉不用重新绑定。
 *
 * 交互约定：
 * - 支持悬停的设备：鼠标移入即展开，移开延迟 200ms 收起（鼠标落到面板上时不收起），
 *   点击栏目名仍正常跳转到该栏目首页；
 * - 触屏设备：点击栏目名展开 / 收起、不跳转，否则一碰就跳走、看不到子项；
 * - 点击面板之外、按 Esc、窗口尺寸变化、切页后都会收起。
 */
function initSiteNav() {
    const canHover = window.matchMedia('(hover: hover)').matches;
    let closeTimer = null;

    const dropdowns = () => Array.from(document.querySelectorAll('[data-nav-dropdown]'));

    function close(dropdown) {
        dropdown.classList.remove('is-open');
        dropdown.querySelector('[data-nav-dropdown-toggle]')?.setAttribute('aria-expanded', 'false');
    }

    function closeAll() {
        dropdowns().forEach(close);
    }

    /** 面板靠右时会超出视口，向左回收（需在展开、量到宽度之后再调用）。 */
    function position(dropdown) {
        const panel = dropdown.querySelector('.site-nav-panel');

        if (!panel) {
            return;
        }

        panel.style.left = '';

        const overflow = dropdown.getBoundingClientRect().left + panel.offsetWidth - window.innerWidth + 16;

        if (overflow > 0) {
            panel.style.left = `${-overflow}px`;
        }
    }

    function open(dropdown) {
        window.clearTimeout(closeTimer);
        closeAll();
        dropdown.classList.add('is-open');
        dropdown.querySelector('[data-nav-dropdown-toggle]')?.setAttribute('aria-expanded', 'true');
        position(dropdown);
    }

    document.addEventListener('click', (event) => {
        const toggle = event.target.closest?.('[data-nav-dropdown-toggle]');

        if (toggle) {
            if (! canHover) {
                event.preventDefault();

                const dropdown = toggle.closest('[data-nav-dropdown]');

                if (dropdown.classList.contains('is-open')) {
                    close(dropdown);
                } else {
                    open(dropdown);
                }
            }

            return;
        }

        if (! event.target.closest?.('[data-nav-dropdown]')) {
            closeAll();
        }
    });

    if (canHover) {
        document.addEventListener('mouseover', (event) => {
            const dropdown = event.target.closest?.('[data-nav-dropdown]');

            if (dropdown && ! dropdown.classList.contains('is-open')) {
                open(dropdown);
            }
        });

        document.addEventListener('mouseout', (event) => {
            const dropdown = event.target.closest?.('[data-nav-dropdown]');

            if (! dropdown) {
                return;
            }

            const next = event.relatedTarget;

            // 移到下拉内部（含面板）不算离开
            if (next && dropdown.contains(next)) {
                return;
            }

            // 延迟收起，并在关闭前复核 :hover：鼠标斜向移入面板时不会被误判为离开
            closeTimer = window.setTimeout(() => {
                if (! dropdown.matches(':hover')) {
                    close(dropdown);
                }
            }, 200);
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAll();
        }
    });

    window.addEventListener('resize', closeAll);
    document.addEventListener('pjax:navigate', closeAll);
}

/**
 * 音乐盒按需加载。
 *
 * 页面里只放一个入口按钮：播放器 HTML、歌单数据与播放器脚本都不进首屏。
 * 用户点右下角入口、或在音乐盒页点「播放全部 / 某首播放」时，才去
 * /music/player 取播放器片段插入 DOM，再 import 播放器脚本。
 * 播放器始终挂在 #page-shell 之外，加载之后站内切页不会中断播放。
 */
let musicPlayerUrl = '/music/player';
let musicBoxLoading = null;

function loadMusicBox() {
    if (musicBoxLoading) {
        return musicBoxLoading;
    }

    musicBoxLoading = (async () => {
        try {
            const response = await fetch(musicPlayerUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (! response.ok) {
                return false;
            }

            const html = await response.text();

            // 没有歌时后端返回空片段，这里直接跳过
            if (! html.includes('data-mb')) {
                return false;
            }

            document.body.insertAdjacentHTML('beforeend', html);

            // 入口按钮让位给播放器自己的按钮
            document.querySelector('[data-mb-launcher]')?.remove();

            await import('./music-player.js');

            return true;
        } catch (error) {
            return false;
        } finally {
            musicBoxLoading = null;
        }
    })();

    return musicBoxLoading;
}

function initMusicBox() {
    const launcher = document.querySelector('[data-mb-launcher]');

    // 没有可播放的曲目时布局不会渲染入口按钮，这里也就无需按需加载
    if (! launcher) {
        return;
    }

    musicPlayerUrl = launcher.dataset.url || musicPlayerUrl;

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest?.('[data-mb-launcher], [data-music-play-all], [data-music-play]');

        if (! trigger) {
            return;
        }

        // 播放器已经在页面里：交给 music-player.js 自己的处理，避免重复触发
        if (document.querySelector('[data-mb]')) {
            return;
        }

        event.preventDefault();

        loadMusicBox().then((loaded) => {
            if (! loaded) {
                return;
            }

            // 把这一次点击补交给刚初始化的播放器，避免「点了没反应」
            if (trigger.isConnected) {
                trigger.click();
            } else {
                document.querySelector('[data-mb-open]')?.click();
            }
        });
    });
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initCopyText();
            initMobileNav();
            initSiteNav();
            initMusicBox();
            initBackToTop();
            initThemeToggle();
            initPostListView();
            registerServiceWorker();
        });
    } else {
        initCopyText();
        initMobileNav();
        initSiteNav();
        initMusicBox();
        initBackToTop();
        initThemeToggle();
        initPostListView();
        registerServiceWorker();
    }
}
