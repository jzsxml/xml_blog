const DEFAULT_AUTO_CLOSE_MS = 5000;
const DEFAULT_QR_FALLBACK = '/images/wechat-contact-qr.png';

/**
 * @param {...Record<string, unknown>} sources
 */
export function pickWechatQr(...sources) {
    for (const source of sources) {
        if (! source || typeof source !== 'object') {
            continue;
        }

        const qr = String(source.wechat_qr ?? '').trim();

        if (qr !== '') {
            return qr;
        }
    }

    return DEFAULT_QR_FALLBACK;
}

/**
 * 解析失败 / 成功 / 视频号等：联系博主微信弹窗。
 *
 * @param {HTMLElement|null} panel 弹窗根节点（fixed overlay）
 * @param {{ defaultContact?: object, autoCloseMs?: number }} options
 */
export function bindWechatContactModal(panel, options = {}) {
    const fallbackContact = options.defaultContact ?? {};
    const autoCloseMs = Math.max(0, Number(options.autoCloseMs ?? DEFAULT_AUTO_CLOSE_MS) || DEFAULT_AUTO_CLOSE_MS);

    let autoCloseTimer = null;
    let countdownTimer = null;
    const primaryClose = () => panel?.querySelector('[data-wechat-primary-close]');

    const clearAutoClose = () => {
        if (autoCloseTimer !== null) {
            clearTimeout(autoCloseTimer);
            autoCloseTimer = null;
        }

        if (countdownTimer !== null) {
            clearInterval(countdownTimer);
            countdownTimer = null;
        }
    };

    const hide = () => {
        clearAutoClose();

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

        clearAutoClose();

        const merged = { ...fallbackContact, ...contact };
        merged.wechat_qr = pickWechatQr(contact, fallbackContact, merged);
        const title = panel.querySelector('[data-wechat-title]');
        const message = panel.querySelector('[data-wechat-message]');
        const idRow = panel.querySelector('[data-wechat-id]');
        const qr = panel.querySelector('[data-wechat-qr]');
        const qrMissing = panel.querySelector('[data-wechat-qr-missing]');
        const footer = panel.querySelector('[data-wechat-footer]');
        const closeButton = primaryClose();

        if (title) {
            title.textContent = merged.title || '扫码添加博主微信';
        }

        if (message) {
            const detail = merged.message || '';

            message.textContent = detail;
            message.classList.toggle('hidden', detail === '');
        }

        if (idRow) {
            const wechatId = (merged.wechat_id || '').trim();

            idRow.textContent = wechatId !== '' ? `微信号：${wechatId}` : '';
            idRow.classList.toggle('hidden', wechatId === '');
        }

        const src = (merged.wechat_qr || '').trim();

        if (qr) {
            if (src !== '') {
                qr.src = src;
                qr.alt = merged.title || '博主微信二维码';
                qr.classList.remove('hidden');
            } else {
                qr.removeAttribute('src');
                qr.classList.add('hidden');
            }
        }

        if (qrMissing) {
            qrMissing.classList.toggle('hidden', src !== '');
        }

        if (footer) {
            footer.textContent = merged.footer
                || '请使用微信「扫一扫」识别下方二维码，把视频或分享链接发给博主。';
        }

        panel.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        if (autoCloseMs > 0) {
            let remaining = Math.ceil(autoCloseMs / 1000);

            const tickLabel = () => {
                if (! closeButton) {
                    return;
                }

                closeButton.textContent = remaining > 0
                    ? `我知道了（${remaining}s 后自动关闭）`
                    : '我知道了';
            };

            tickLabel();

            countdownTimer = setInterval(() => {
                remaining -= 1;
                tickLabel();

                if (remaining <= 0 && countdownTimer !== null) {
                    clearInterval(countdownTimer);
                    countdownTimer = null;
                }
            }, 1000);

            autoCloseTimer = setTimeout(() => hide(), autoCloseMs);
        }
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
    const defaultMessage = '解析已完成。如需大批量下载或批量去水印，请使用微信扫描下方二维码添加博主，人工协助处理。';

    return {
        ...base,
        title: base.success_title || '解析成功',
        message: base.success_message || defaultMessage,
        wechat_qr: pickWechatQr(base),
        wechat_id: (base.wechat_id || '').trim(),
        footer: base.footer || '请使用微信「扫一扫」识别下方二维码。',
    };
}

/**
 * 解析失败后的弹窗：二维码 + 大批量人工联系说明。
 */
export function buildErrorContact(base = {}, payloadContact = {}) {
    const defaultMessage = '在线解析未成功。如需大批量下载、批量去水印或人工代处理，请扫描下方微信二维码添加博主并发送链接。';

    return {
        ...base,
        ...payloadContact,
        title: base.error_title || '解析未成功',
        message: base.error_message || defaultMessage,
        wechat_qr: pickWechatQr(base, payloadContact),
        wechat_id: (base.wechat_id || payloadContact.wechat_id || '').trim(),
        footer: base.footer || payloadContact.footer || '请使用微信「扫一扫」识别下方二维码。',
    };
}

export function modalAutoCloseMs(root) {
    const raw = root?.dataset?.wechatAutoClose ?? '';

    if (raw === '') {
        return DEFAULT_AUTO_CLOSE_MS;
    }

    const seconds = Number(raw);

    return Number.isFinite(seconds) && seconds >= 0 ? seconds * 1000 : DEFAULT_AUTO_CLOSE_MS;
}