import { postJson, toast } from './shared.js';

/**
 * 在线工具「反馈问题」弹层。
 *
 * 事件全部挂在 document 上：站点用 PJAX 替换 #page-shell，
 * 直接绑在按钮上的监听在换页后就失效了。
 */

const MESSAGE_CLASS = 'rounded-xl px-3 py-2 text-xs leading-relaxed';

function setMessage(root, text, type = 'error') {
    const box = root.querySelector('[data-feedback-message]');

    if (! box) {
        return;
    }

    const tone = {
        error: 'bg-rose-50 text-rose-600',
        success: 'bg-emerald-50 text-emerald-600',
        info: 'bg-slate-50 text-slate-600',
    }[type] ?? 'bg-rose-50 text-rose-600';

    box.className = `${MESSAGE_CLASS} ${tone}`;
    box.textContent = text;
}

function clearMessage(root) {
    const box = root.querySelector('[data-feedback-message]');

    if (box) {
        box.className = `${MESSAGE_CLASS} hidden`;
        box.textContent = '';
    }
}

async function loadCaptcha(root) {
    const image = root.querySelector('[data-feedback-captcha]');
    const question = root.querySelector('[data-feedback-question]');

    try {
        const response = await fetch(root.dataset.captchaUrl, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (! response.ok) {
            throw new Error('captcha');
        }

        const data = await response.json();
        const captcha = data.captcha ?? {};

        root.querySelector('[data-feedback-challenge]').value = captcha.challenge ?? '';

        if (captcha.type === 'image' && captcha.image) {
            image.src = captcha.image;
            image.classList.remove('hidden');
            question.classList.add('hidden');
            question.textContent = '';
        } else {
            image.classList.add('hidden');
            image.removeAttribute('src');
            question.textContent = captcha.question ?? '算术题';
            question.classList.remove('hidden');
        }

        const hint = root.querySelector('[data-feedback-captcha-hint]');

        if (hint) {
            hint.textContent = captcha.hint ?? '点击可刷新';
        }

        return true;
    } catch {
        setMessage(root, '验证码加载失败，点一下验证码区域可以重试。');

        return false;
    }
}

function openModal(root) {
    const modal = root.querySelector('[data-feedback-modal]');

    if (! modal) {
        return;
    }

    modal.classList.remove('hidden');
    document.documentElement.style.overflow = 'hidden';

    const page = root.querySelector('[data-feedback-page]');

    if (page) {
        page.value = window.location.pathname + window.location.search;
    }

    clearMessage(root);
    loadCaptcha(root);

    window.setTimeout(() => root.querySelector('[data-feedback-content]')?.focus(), 40);
}

function closeModal(root) {
    root.querySelector('[data-feedback-modal]')?.classList.add('hidden');
    document.documentElement.style.overflow = '';
}

function resetForm(root) {
    const form = root.querySelector('[data-feedback-form]');

    form?.reset();

    const counter = root.querySelector('[data-feedback-counter]');

    if (counter) {
        counter.textContent = `0 / ${root.dataset.max}`;
    }

    const challenge = root.querySelector('[data-feedback-challenge]');

    if (challenge) {
        challenge.value = '';
    }
}

document.addEventListener('click', (event) => {
    const opener = event.target.closest?.('[data-feedback-open]');

    if (opener) {
        const root = opener.closest('[data-feedback]');

        if (root) {
            openModal(root);
        }

        return;
    }

    const closer = event.target.closest?.('[data-feedback-close], [data-feedback-backdrop]');

    if (closer) {
        const root = closer.closest('[data-feedback]');

        if (root) {
            closeModal(root);
        }

        return;
    }

    const refresh = event.target.closest?.('[data-feedback-refresh]');

    if (refresh) {
        const root = refresh.closest('[data-feedback]');

        if (root) {
            clearMessage(root);
            loadCaptcha(root);
        }
    }
});

document.addEventListener('input', (event) => {
    const content = event.target.closest?.('[data-feedback-content]');

    if (! content) {
        return;
    }

    const root = content.closest('[data-feedback]');
    const counter = root?.querySelector('[data-feedback-counter]');

    if (counter) {
        counter.textContent = `${content.value.length} / ${root.dataset.max}`;
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    document.querySelectorAll('[data-feedback] [data-feedback-modal]:not(.hidden)').forEach((modal) => {
        const root = modal.closest('[data-feedback]');

        if (root) {
            closeModal(root);
        }
    });
});

document.addEventListener('submit', async (event) => {
    const form = event.target;

    if (! (form instanceof HTMLFormElement) || ! form.matches('[data-feedback-form]')) {
        return;
    }

    event.preventDefault();

    const root = form.closest('[data-feedback]');
    const button = form.querySelector('[data-feedback-submit]');
    const content = form.querySelector('[data-feedback-content]');
    const answer = form.querySelector('[data-feedback-answer]');

    if (! root || ! content || ! answer) {
        return;
    }

    const min = Number.parseInt(root.dataset.min ?? '10', 10);
    const text = content.value.trim();

    if (text.length < min) {
        setMessage(root, `问题描述至少 ${min} 个字，写清操作步骤更容易定位。`);
        content.focus();

        return;
    }

    if (root.querySelector('[data-feedback-challenge]')?.value === '') {
        setMessage(root, '验证码已失效，正在重新获取…', 'info');
        await loadCaptcha(root);

        return;
    }

    if (answer.value.trim() === '') {
        setMessage(root, '请输入验证码。');
        answer.focus();

        return;
    }

    if (button) {
        button.disabled = true;
        button.textContent = '提交中…';
    }

    clearMessage(root);

    try {
        const data = await postJson(root.dataset.submitUrl, {
            tool: root.dataset.feedbackTool,
            category: form.querySelector('[data-feedback-category]')?.value,
            content: text,
            contact: form.querySelector('[data-feedback-contact]')?.value ?? '',
            page_url: root.querySelector('[data-feedback-page]')?.value ?? '',
            captcha_challenge: root.querySelector('[data-feedback-challenge]')?.value ?? '',
            captcha_answer: answer.value.trim(),
        });

        toast(data.message ?? '已收到，感谢反馈！');
        resetForm(root);
        closeModal(root);
    } catch (error) {
        const payload = error.payload ?? {};

        setMessage(root, error.message || '提交失败，请稍后重试。', 'error');

        // 验证码过期或错误次数超限：换一张；普通填错则保留原图
        if (payload.captcha_consumed) {
            await loadCaptcha(root);
        }
    } finally {
        if (button) {
            button.disabled = false;
            button.textContent = '提交反馈';
        }
    }
});
