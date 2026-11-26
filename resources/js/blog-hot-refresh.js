/**
 * 热榜「刷新」：AJAX 采集 + 弹窗提示 + pjax 换页更新列表（不整页跳转，音乐不中断）。
 */

let dialogRoot = null;

function ensureDialog() {
    if (dialogRoot) {
        return dialogRoot;
    }

    const root = document.createElement('div');
    root.id = 'hot-refresh-dialog';
    root.className = 'fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm';
    root.setAttribute('role', 'dialog');
    root.setAttribute('aria-modal', 'true');
    root.innerHTML = `
        <div class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-2xl ring-1 ring-slate-200/80" data-hot-refresh-panel>
            <div class="flex items-start gap-3">
                <span data-hot-refresh-icon class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-600" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 data-hot-refresh-title class="text-base font-semibold text-slate-900">刷新完成</h2>
                    <p data-hot-refresh-message class="mt-1.5 text-sm leading-relaxed text-slate-600"></p>
                </div>
            </div>
            <div class="mt-5 flex justify-end">
                <button type="button" data-hot-refresh-close
                        class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-800">
                    知道了
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(root);
    dialogRoot = root;

    root.addEventListener('click', (event) => {
        if (event.target === root || event.target.closest('[data-hot-refresh-close]')) {
            hideDialog();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && ! root.classList.contains('hidden')) {
            hideDialog();
        }
    });

    return root;
}

function hideDialog() {
    dialogRoot?.classList.add('hidden');
    dialogRoot?.classList.remove('flex');
}

function showDialog(message, type = 'success') {
    const root = ensureDialog();
    const isError = type === 'error';
    const title = root.querySelector('[data-hot-refresh-title]');
    const messageNode = root.querySelector('[data-hot-refresh-message]');
    const iconWrap = root.querySelector('[data-hot-refresh-icon]');

    title.textContent = isError ? '刷新未完成' : '刷新完成';
    messageNode.textContent = message;

    iconWrap.className = isError
        ? 'grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-700'
        : 'grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-600';

    iconWrap.innerHTML = isError
        ? `<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>`
        : `<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>`;

    root.classList.remove('hidden');
    root.classList.add('flex');
    root.querySelector('[data-hot-refresh-close]')?.focus();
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
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        let data;

        try {
            data = await response.json();
        } catch {
            throw new Error('服务返回异常，请稍后重试。');
        }

        const message = typeof data.message === 'string' && data.message !== ''
            ? data.message
            : (data.ok ? '榜单已更新。' : '刷新失败，请稍后再试。');

        showDialog(message, data.ok ? 'success' : 'error');

        if (data.ok && typeof data.reload_url === 'string' && data.reload_url !== '') {
            if (window.Pjax?.navigate) {
                window.Pjax.navigate(data.reload_url);
            } else {
                window.location.assign(data.reload_url);
            }
        }
    } catch (error) {
        const message = error instanceof Error ? error.message : '网络异常，请稍后再试。';

        showDialog(message, 'error');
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