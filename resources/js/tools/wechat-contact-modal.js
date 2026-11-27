/**
 * 解析失败 / 视频号等场景：联系博主微信弹窗。
 *
 * @param {HTMLElement|null} panel 弹窗根节点（fixed overlay）
 */
export function bindWechatContactModal(panel) {
    const hide = () => {
        if (! panel) {
            return;
        }

        panel.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    const show = (contact = {}) => {
        if (! panel) {
            return;
        }

        const title = panel.querySelector('[data-wechat-title]');
        const message = panel.querySelector('[data-wechat-message]');
        const idRow = panel.querySelector('[data-wechat-id]');
        const qr = panel.querySelector('[data-wechat-qr]');
        const footer = panel.querySelector('[data-wechat-footer]');

        if (title) {
            title.textContent = contact.title || '扫码添加博主微信';
        }

        if (message) {
            const detail = contact.message || '';

            message.textContent = detail;
            message.classList.toggle('hidden', detail === '');
        }

        if (idRow) {
            const wechatId = (contact.wechat_id || '').trim();

            idRow.textContent = wechatId !== '' ? `微信号：${wechatId}` : '';
            idRow.classList.toggle('hidden', wechatId === '');
        }

        if (qr) {
            const src = (contact.wechat_qr || '').trim();

            if (src !== '') {
                qr.src = src;
                qr.alt = contact.title || '博主微信二维码';
                qr.classList.remove('hidden');
            } else {
                qr.removeAttribute('src');
                qr.classList.add('hidden');
            }
        }

        if (footer && contact.footer) {
            footer.textContent = contact.footer;
        }

        panel.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    panel?.querySelectorAll('[data-wechat-close]').forEach((button) => {
        button.addEventListener('click', hide);
    });

    panel?.querySelector('[data-wechat-backdrop]')?.addEventListener('click', hide);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && panel && ! panel.classList.contains('hidden')) {
            hide();
        }
    });

    return { show, hide };
}

/**
 * 限流 / 验证码等不应弹出微信引导。
 */
export function shouldOfferWechatOnParseError(error) {
    if (! error || typeof error !== 'object') {
        return true;
    }

    if (error.status === 429) {
        return false;
    }

    const payload = error.payload;

    if (payload?.captcha_required) {
        return false;
    }

    if (payload?.retry_after) {
        return false;
    }

    return true;
}

export function parseDefaultContact(root) {
    const raw = root?.dataset?.wechatContact ?? '';

    if (raw === '') {
        return {};
    }

    try {
        return JSON.parse(raw);
    } catch {
        return {};
    }
}

/**
 * 解析成功后的弹窗文案（大批量下载引导）。
 */
export function buildSuccessContact(base = {}) {
    return {
        ...base,
        title: base.success_title || '解析成功',
        message: base.success_message
            || '如需大批量下载或批量去水印，请扫码添加博主微信，人工协助处理。',
    };
}