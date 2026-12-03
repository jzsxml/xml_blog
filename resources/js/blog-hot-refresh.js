/**
 * 热榜「刷新」：AJAX 采集 + 轻提示 + pjax 换页更新列表（不整页跳转，音乐不中断）。
 */

import { pollAsyncTask } from './tools/shared.js';

const TOAST_BASE =
    'pointer-events-none fixed bottom-6 left-1/2 z-[60] max-w-[min(100vw-2rem,24rem)] -translate-x-1/2 rounded-xl px-4 py-2.5 text-center text-sm font-medium text-white shadow-lg transition-opacity duration-200';

let toastTimer = null;
let toastElement = null;

function showToast(message, type = 'success') {
    if (! toastElement) {
        toastElement = document.createElement('div');
        toastElement.id = 'hot-refresh-toast';
        toastElement.setAttribute('role', 'status');
        document.body.appendChild(toastElement);
    }

    toastElement.className = `${TOAST_BASE} ${type === 'error' ? 'bg-rose-600' : 'bg-slate-900'} opacity-0`;
    toastElement.textContent = message;

    requestAnimationFrame(() => {
        toastElement.classList.remove('opacity-0');
        toastElement.classList.add('opacity-100');
    });

    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastElement.classList.add('opacity-0');
        toastElement.classList.remove('opacity-100');
    }, type === 'error' ? 2800 : 2200);
}

function setSubmitting(form, submitting) {
    const button = form.querySelector('button[type="submit"]');

    if (! button) {
        return;
    }

    button.disabled = submitting;
    button.classList.toggle('opacity-60', submitting);
    button.classList.toggle('pointer-events-none', submitting);

    const label = form.dataset.hotRefreshLabel || button.querySelector('span')?.textContent || '刷新';
    const span = button.querySelector('span');

    if (span) {
        span.textContent = submitting ? '刷新中…' : label;
    }
}

async function handleRefreshSubmit(event) {
    const form = event.target.closest('[data-hot-refresh-form]');

    if (! form) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    setSubmitting(form, true);

    try {
        const csrfToken = form.querySelector('input[name="_token"]')?.value;

        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
            },
        });

        if (response.status === 419) {
            showToast('会话已失效，请刷新页面后再试。', 'error');

            return;
        }

        let data;

        try {
            data = await response.json();
        } catch {
            throw new Error('服务返回异常，请稍后重试。');
        }

        if (data.async && typeof data.poll_url === 'string') {
            showToast(data.message || '正在后台刷新…', 'success');
            data = await pollAsyncTask(data.poll_url);
        } else if (! response.ok || data.ok === false) {
            const failMessage = typeof data.message === 'string' && data.message !== ''
                ? data.message
                : '刷新失败，请稍后再试。';

            showToast(failMessage, 'error');

            return;
        }

        const message = typeof data.message === 'string' && data.message !== ''
            ? data.message
            : (data.ok ? '榜单已更新。' : '刷新失败，请稍后再试。');

        showToast(message, data.ok ? 'success' : 'error');

        if (data.ok && typeof data.reload_url === 'string' && data.reload_url !== '') {
            if (window.Pjax?.navigate) {
                const current = new URL(window.location.href);
                const next = new URL(data.reload_url, window.location.href);
                const samePage = next.pathname === current.pathname && next.search === current.search;

                window.Pjax.navigate(data.reload_url, {
                    preserveScroll: true,
                    push: ! samePage,
                });
            } else {
                window.location.assign(data.reload_url);
            }
        }
    } catch (error) {
        const message = error instanceof Error ? error.message : '网络异常，请稍后再试。';

        showToast(message, 'error');
    } finally {
        setSubmitting(form, false);
    }
}

export function initHotRefresh() {
    if (window.__hotRefreshBound) {
        return;
    }

    window.__hotRefreshBound = true;
    document.addEventListener('submit', handleRefreshSubmit);
}