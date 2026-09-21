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

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initCopyText();
            initMobileNav();
        });
    } else {
        initCopyText();
        initMobileNav();
    }
}
