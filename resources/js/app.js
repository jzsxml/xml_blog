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

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCopyText);
    } else {
        initCopyText();
    }
}
