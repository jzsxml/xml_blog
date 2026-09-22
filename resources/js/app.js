// 无刷新页面切换（让音乐盒播放器跨页继续播放）与音乐盒播放器
import './pjax.js';
import './music-player.js';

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
        const toggle = document.querySelector('[data-nav-toggle]');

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
        if (event.target.closest('[data-nav-toggle]')) {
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

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initCopyText();
            initMobileNav();
            initBackToTop();
        });
    } else {
        initCopyText();
        initMobileNav();
        initBackToTop();
    }
}
