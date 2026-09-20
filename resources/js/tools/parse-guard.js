/**
 * 视频类解析工具共用的防护界面：剩余配额、人机验证、限流倒计时。
 *
 * 页面只需提供以下标记（缺省的元素会被自动忽略）：
 *   data-guard-quota          配额文案
 *   data-guard-captcha        验证码面板
 *   data-guard-captcha-image  验证码图片/题目（可点击刷新）
 *   data-guard-captcha-input  验证码输入框
 *   data-guard-captcha-hint   服务端下发的提示
 *   data-guard-captcha-note   验证状态说明
 *   data-guard-run            提交按钮（倒计时用）
 */

async function getJson(url) {
    const response = await fetch(url, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });

    const data = await response.json().catch(() => null);

    if (! response.ok) {
        throw new Error(data?.message || `请求失败（HTTP ${response.status}）`);
    }

    return data;
}

export function createParseGuard(root, { captchaEndpoint, runLabel = '解析' } = {}) {
    const find = (name) => root.querySelector(`[data-guard-${name}]`);

    const quotaElement = find('quota');
    const card = find('captcha');
    const imageBox = find('captcha-image');
    const input = find('captcha-input');
    const hint = find('captcha-hint');
    const note = find('captcha-note');
    const runButton = find('run');

    let challenge = '';
    let required = false;
    let cooling = false;
    let timer = null;

    const setText = (element, text) => {
        if (element) {
            element.textContent = text;
        }
    };

    /**
     * 渲染验证码内容：优先图片，其次算术题。
     */
    const renderMedia = (captcha) => {
        if (! imageBox) {
            return;
        }

        imageBox.replaceChildren();

        if (captcha.image) {
            const image = document.createElement('img');
            image.src = captcha.image;
            image.alt = '图形验证码';
            image.className = 'h-full w-full object-contain';
            imageBox.append(image);
            imageBox.classList.remove('font-mono', 'text-base');
        } else {
            imageBox.textContent = captcha.question ?? '请输入计算结果';
            imageBox.classList.add('font-mono', 'text-base');
        }

        setText(hint, captcha.hint ?? '');
    };

    const render = (state) => {
        if (! state) {
            return;
        }

        required = Boolean(state.captcha_required) && ! state.verified;

        if (state.captcha) {
            challenge = state.captcha.challenge ?? '';
            renderMedia(state.captcha);
        }

        const quota = state.quota;

        if (quota && quotaElement) {
            const parts = [
                `今日剩余解析 ${quota.day_left}/${quota.day_limit} 次`,
                `每分钟上限 ${quota.minute_limit} 次`,
            ];

            if (quota.verified) {
                parts.push('身份已验证，免验证码');
            } else if (quota.free_left > 0) {
                parts.push(`免验证额度剩余 ${quota.free_left} 次`);
            } else {
                parts.push('免验证额度已用完，需要验证码');
            }

            quotaElement.textContent = parts.join(' · ');
        }

        setText(
            note,
            state.verified
                ? '已通过验证，当前免验证码'
                : (required ? '需要输入验证码' : '免验证额度内，暂不需要验证码'),
        );

        card?.classList.toggle('hidden', ! required);

        if (! required) {
            if (input) {
                input.value = '';
            }

            challenge = '';
        }
    };

    /**
     * 被限流时按钮倒计时，避免用户连续点击。
     */
    const startCooldown = (seconds) => {
        const wait = Math.max(0, Math.min(Number(seconds) || 0, 180));

        if (wait === 0 || ! runButton) {
            return;
        }

        let left = wait;

        clearInterval(timer);
        cooling = true;
        runButton.disabled = true;
        runButton.textContent = `请等待 ${left}s`;

        timer = setInterval(() => {
            left -= 1;

            if (left <= 0) {
                clearInterval(timer);
                timer = null;
                cooling = false;
                runButton.disabled = false;
                runButton.textContent = runLabel;

                return;
            }

            runButton.textContent = `请等待 ${left}s`;
        }, 1000);
    };

    /**
     * 拉取配额状态；需要验证码时会同时带回一张新图片。
     */
    const load = async (focusCaptcha = false) => {
        try {
            render(await getJson(captchaEndpoint));
        } catch {
            // 状态接口失败不影响解析主流程
        }

        if (focusCaptcha && card && ! card.classList.contains('hidden')) {
            input?.focus();
        }
    };

    imageBox?.addEventListener('click', () => load(true));

    return {
        load,

        isCooling: () => cooling,

        captchaRequired: () => required,

        /** 提交时附带的验证码字段 */
        fields: () => ({
            captcha_challenge: challenge,
            captcha_code: input ? input.value.trim() : '',
        }),

        /** 需要验证码但未填写时的提示文案 */
        validate: () => (required && (! input || input.value.trim() === '')
            ? '请先输入图中的验证码。'
            : null),

        revealCaptcha: () => card?.classList.remove('hidden'),

        focusCaptcha: () => input?.focus(),

        afterSuccess: () => {
            if (input) {
                input.value = '';
            }
        },

        /** 验证码输入框回车即提交 */
        onEnter: (callback) => {
            input?.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    callback();
                }
            });
        },

        /** 请求失败后的统一处理：刷新或保留验证码、限流倒计时 */
        handleError: async (error) => {
            const payload = error?.payload;

            if (payload) {
                if (payload.captcha_required) {
                    card?.classList.remove('hidden');
                }

                if (payload.captcha_consumed || ! challenge) {
                    // 验证码已作废或过期，换一张新的
                    await load(true);
                } else {
                    render(payload);
                    input?.select();
                }
            }

            if (error?.status === 429) {
                startCooldown(payload?.retry_after ?? 0);
            }
        },
    };
}
