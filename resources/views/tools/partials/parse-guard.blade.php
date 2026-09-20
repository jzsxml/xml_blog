{{--
    解析类工具共用的人机验证面板：与 resources/js/tools/parse-guard.js 配合，
    页面还需要自己提供 data-guard-quota（配额文案）与 data-guard-run（提交按钮）。
--}}
<section data-guard-captcha class="tool-card hidden">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label for="parse-captcha-input" class="tool-label mb-0">安全验证</label>
        <span data-guard-captcha-note class="text-xs text-slate-400">需要输入验证码</span>
    </div>

    <div class="mt-3 flex flex-wrap items-start gap-3">
        <button type="button" data-guard-captcha-image title="点击刷新验证码"
                class="grid h-[60px] w-[168px] shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-400">
            加载中
        </button>

        <div class="min-w-[12rem] flex-1">
            <input id="parse-captcha-input" data-guard-captcha-input type="text" autocomplete="off" spellcheck="false" maxlength="8"
                   class="tool-input font-mono uppercase tracking-[0.3em]" placeholder="输入图中字符（不区分大小写）">

            <p data-guard-captcha-hint class="tool-hint">
                点击左侧图片可刷新验证码；通过验证后
                {{ round(config('bilibili.limits.verified_ttl') / 60) }} 分钟内免验证，但仍受次数限制。
            </p>
        </div>
    </div>
</section>
