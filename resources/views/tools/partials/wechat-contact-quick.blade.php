@php
    use App\Support\ParseWechatContact;

    $wechatContact = $wechatContact ?? ParseWechatContact::card();
    $qr = trim((string) ($wechatContact['wechat_qr'] ?? ''));
    $qrPreview = $qr !== '' ? $qr : '/images/wechat-contact-qr.png';
@endphp
{{--
    与 layouts/site.blade.php「返回顶部 / 赞赏」、tools/partials/feedback「反馈意见」同一套右下角悬浮规范：
    right-5 对齐；圆形 h-11 w-11、深色玻璃按钮；悬停时左侧浮出 slate-900 提示条。
    反馈意见为 bottom-34，本入口在其上方预留按钮高度 + gap（bottom-48）。
--}}
<div data-wechat-quick
     class="fixed bottom-48 right-5 z-40"
     data-wechat-quick-expanded="false">
    <button type="button"
            data-wechat-quick-toggle
            class="group/toggle relative inline-flex h-11 w-11 items-center justify-center rounded-full bg-slate-900/90 text-white shadow-lg backdrop-blur transition hover:bg-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400"
            aria-expanded="false"
            aria-controls="wechat-quick-panel"
            aria-label="联系微信">
        <span data-wechat-quick-hint
              aria-hidden="true"
              class="pointer-events-none absolute right-full top-1/2 mr-2.5 -translate-y-1/2 translate-x-1 whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-[11px] font-medium text-white opacity-0 shadow-lg transition duration-150 group-hover/toggle:translate-x-0 group-hover/toggle:opacity-100 group-focus-visible/toggle:translate-x-0 group-focus-visible/toggle:opacity-100">
            联系微信
        </span>

        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
             class="h-[18px] w-[18px]" aria-hidden="true">
            <path d="M8 9h8M8 13h5"/>
            <path d="M21 11.5c0 4.14-3.59 7.5-8 7.5-.93 0-1.82-.15-2.63-.42L4 21l1.55-4.65A7.47 7.47 0 0 1 4.5 11.5C4.5 7.36 8.09 4 12.5 4S21 7.36 21 11.5z"/>
        </svg>
    </button>

    <div id="wechat-quick-panel"
         data-wechat-quick-panel
         class="pointer-events-none absolute bottom-0 right-full top-auto mr-3 w-56 max-w-[calc(100vw-5rem)] translate-x-2 scale-[0.98] rounded-2xl border border-slate-200 bg-white p-4 opacity-0 shadow-2xl shadow-slate-900/10 transition duration-200 ease-out"
         hidden
         role="region"
         aria-label="联系微信">
        <div class="mb-3 flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-900">联系博主微信</p>
                <p class="mt-0.5 text-[11px] leading-snug text-slate-500">批量下载 / 去水印协助</p>
            </div>
            <button type="button"
                    data-wechat-quick-collapse
                    class="shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-200"
                    aria-label="收起">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-4 w-4" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <div class="flex justify-center rounded-xl border border-slate-100 bg-slate-50 p-3">
            <img data-wechat-quick-qr src="{{ $qrPreview }}" alt="博主微信二维码" width="128" height="128"
                 class="size-32 rounded-lg bg-white object-contain" loading="lazy">
        </div>

        <p class="mt-3 text-center text-[11px] leading-relaxed text-slate-500">
            微信扫一扫添加博主
        </p>

        <button type="button"
                data-wechat-quick-open
                class="tool-btn mt-3 w-full py-2.5 text-sm">
            查看说明
        </button>
    </div>
</div>