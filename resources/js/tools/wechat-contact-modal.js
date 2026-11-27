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
    let autoCloseRemainingMs = 0;
    let autoClosePaused = false;
    const primaryClose = () => panel?.querySelector('[data-wechat-primary-close]');
    const dialog = panel?.querySelector('[data-wechat-dialog]');

    const stopAutoCloseTimers = () => {
        if (autoCloseTimer !== null) {
            clearTimeout(autoCloseTimer);
            autoCloseTimer = null;
        }

        if (countdownTimer !== null) {
            clearInterval(countdownTimer);
            countdownTimer = null;
        }
    };

    const clearAutoClose = () => {
        stopAutoCloseTimers();
        autoCloseRemainingMs = 0;
        autoClosePaused = false;
    };

    const updateAutoCloseLabel = () => {
        const closeButton = primaryClose();

        if (! closeButton || autoCloseMs <= 0) {
            return;
        }

        if (autoClosePaused) {
            closeButton.textContent = '我知道了（鼠标在弹窗内，暂不自动关闭）';

            return;
        }

        const remaining = Math.ceil(autoCloseRemainingMs / 1000);

        closeButton.textContent = remaining > 0
            ? `我知道了（${remaining}s 后自动关闭）`
            : '我知道了';
    };

    const scheduleAutoClose = () => {
        stopAutoCloseTimers();

        if (autoCloseMs <= 0 || autoCloseRemainingMs <= 0 || autoClosePaused) {
            updateAutoCloseLabel();

            return;
        }

        updateAutoCloseLabel();

        countdownTimer = setInterval(() => {
            if (autoClosePaused) {
                return;
            }

            autoCloseRemainingMs = Math.max(0, autoCloseRemainingMs - 1000);
            updateAutoCloseLabel();

            if (autoCloseRemainingMs <= 0 && countdownTimer !== null) {
                clearInterval(countdownTimer);
                countdownTimer = null;
            }
        }, 1000);

        autoCloseTimer = setTimeout(() => {
            if (! autoClosePaused && panel && ! panel.classList.contains('hidden')) {
                hide();
            }
        }, autoCloseRemainingMs);
    };

    const pauseAutoClose = () => {
        if (autoCloseMs <= 0 || autoClosePaused) {
            return;
        }

        autoClosePaused = true;
        stopAutoCloseTimers();
        updateAutoCloseLabel();
    };

    const resumeAutoClose = () => {
        if (autoCloseMs <= 0 || ! autoClosePaused) {
            return;
        }

        autoClosePaused = false;

        if (autoCloseRemainingMs <= 0) {
            hide();

            return;
        }

        scheduleAutoClose();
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
            autoCloseRemainingMs = autoCloseMs;
            autoClosePaused = false;
            scheduleAutoClose();
        } else if (closeButton) {
            closeButton.textContent = '我知道了';
        }
    };

    panel?.querySelectorAll('[data-wechat-close]').forEach((button) => {
        button.addEventListener('click', hide);
    });

    panel?.querySelector('[data-wechat-backdrop]')?.addEventListener('click', hide);

    dialog?.addEventListener('mouseenter', pauseAutoClose);
    dialog?.addEventListener('mouseleave', resumeAutoClose);
    dialog?.addEventListener('focusin', pauseAutoClose);
    dialog?.addEventListener('focusout', (event) => {
        if (dialog.contains(event.relatedTarget)) {
            return;
        }

        resumeAutoClose();
    });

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

/**
 * 右侧快捷入口：打开联系微信弹窗（含二维码）。
 */
export function buildQuickViewContact(base = {}) {
    const defaultMessage = '批量下载、批量去水印或解析异常时，请扫描下方微信二维码添加博主。';

    return {
        ...base,
        title: base.title || '扫码添加博主微信',
        message: (base.message || base.success_message || defaultMessage).trim() || defaultMessage,
        wechat_qr: pickWechatQr(base),
        wechat_id: (base.wechat_id || '').trim(),
        footer: base.footer || '请使用微信「扫一扫」识别下方二维码。',
    };
}

export function bindWechatQrQuickEntry(root, show) {
    const quick = root?.querySelector('[data-wechat-quick]');

    if (! quick || typeof show !== 'function') {
        return;
    }

    const base = parseDefaultContact(root);
    const toggle = quick.querySelector('[data-wechat-quick-toggle]');
    const panel = quick.querySelector('[data-wechat-quick-panel]');
    const hint = quick.querySelector('[data-wechat-quick-hint]');
    const collapse = quick.querySelector('[data-wechat-quick-collapse]');
    const openModal = quick.querySelector('[data-wechat-quick-open]');
    const qr = quick.querySelector('[data-wechat-quick-qr]');

    const qrSrc = pickWechatQr(base);

    if (qr && qrSrc) {
        qr.src = qrSrc;
    }

    let expanded = false;

    const setExpanded = (next) => {
        expanded = next;
        quick.dataset.wechatQuickExpanded = next ? 'true' : 'false';

        if (! panel || ! toggle) {
            return;
        }

        toggle.setAttribute('aria-expanded', next ? 'true' : 'false');
        toggle.setAttribute('aria-label', next ? '收起联系微信' : '联系微信');
        toggle.classList.toggle('ring-2', next);
        toggle.classList.toggle('ring-indigo-400', next);
        toggle.classList.toggle('ring-offset-2', next);
        hint?.classList.toggle('opacity-0', next);
        hint?.classList.toggle('pointer-events-none', next);

        if (next) {
            panel.hidden = false;
            requestAnimationFrame(() => {
                panel.classList.remove('pointer-events-none', 'translate-x-2', 'scale-[0.98]', 'opacity-0');
                panel.classList.add('pointer-events-auto', 'translate-x-0', 'scale-100', 'opacity-100');
            });
        } else {
            panel.classList.remove('pointer-events-auto', 'translate-x-0', 'scale-100', 'opacity-100');
            panel.classList.add('pointer-events-none', 'translate-x-2', 'scale-[0.98]', 'opacity-0');
            const onEnd = (event) => {
                if (event.propertyName !== 'opacity' || expanded) {
                    return;
                }

                panel.hidden = true;
                panel.removeEventListener('transitionend', onEnd);
            };

            panel.addEventListener('transitionend', onEnd);
        }
    };

    const collapsePanel = () => setExpanded(false);

    toggle?.addEventListener('click', () => {
        setExpanded(! expanded);
    });

    collapse?.addEventListener('click', collapsePanel);

    openModal?.addEventListener('click', () => {
        show(buildQuickViewContact(base));
        collapsePanel();
    });

    document.addEventListener('pointerdown', (event) => {
        if (! expanded || quick.contains(event.target)) {
            return;
        }

        collapsePanel();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && expanded) {
            const modal = root.querySelector('[id$="-wechat-channels"]');

            if (modal && ! modal.classList.contains('hidden')) {
                return;
            }

            collapsePanel();
        }
    });
}

export function modalAutoCloseMs(root) {
    const raw = root?.dataset?.wechatAutoClose ?? '';

    if (raw === '') {
        return DEFAULT_AUTO_CLOSE_MS;
    }

    const seconds = Number(raw);

    return Number.isFinite(seconds) && seconds >= 0 ? seconds * 1000 : DEFAULT_AUTO_CLOSE_MS;
}