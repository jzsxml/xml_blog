@php
    use App\Support\ParseWechatContact;

    $wechatContact = $wechatContact ?? ParseWechatContact::card();
    $qr = trim((string) ($wechatContact['wechat_qr'] ?? ''));
    $qrPreview = $qr !== '' ? $qr : '/images/wechat-contact-qr.png';
@endphp
<div data-wechat-quick
     class="fixed right-0 top-1/2 z-40 -translate-y-1/2"
     data-wechat-quick-expanded="false">
    {{-- 收起态：贴边细条，仅占少量宽度 --}}
    <button type="button"
            data-wechat-quick-toggle
            class="group flex h-11 w-9 flex-col items-center justify-center gap-0.5 rounded-l-xl border border-r-0 border-slate-200/90 bg-white/95 text-emerald-600 shadow-md backdrop-blur transition hover:w-10 hover:border-emerald-300 hover:bg-white hover:shadow-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2"
            aria-expanded="false"
            aria-controls="wechat-quick-panel"
            aria-label="展开联系微信">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
             class="h-[18px] w-[18px]" aria-hidden="true">
            <path d="M7.5 8.5h9M7.5 12h6"/>
            <path d="M21 11.5c0 4.14-3.59 7.5-8 7.5-.93 0-1.82-.15-2.63-.42L4 21l1.55-4.65A7.47 7.47 0 0 1 4.5 11.5C4.5 7.36 8.09 4 12.5 4S21 7.36 21 11.5z"/>
        </svg>
        <span class="text-[9px] font-semibold leading-none text-slate-500 transition group-hover:text-emerald-600">联系</span>
    </button>

    {{-- 展开态：自右侧滑出卡片，再点按钮打开完整弹窗 --}}
    <div id="wechat-quick-panel"
         data-wechat-quick-panel
         class="pointer-events-none absolute right-9 top-1/2 w-56 max-w-[calc(100vw-3.5rem)] -translate-y-1/2 translate-x-3 scale-95 rounded-2xl border border-slate-200/90 bg-white p-4 opacity-0 shadow-xl shadow-slate-900/10 transition duration-200 ease-out"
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
                    class="shrink-0 rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                    aria-label="收起">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-4 w-4" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <div class="flex justify-center rounded-xl bg-slate-50 p-3">
            <img data-wechat-quick-qr src="{{ $qrPreview }}" alt="博主微信二维码" width="132" height="132"
                 class="size-[132px] rounded-lg border border-white bg-white object-contain shadow-sm" loading="lazy">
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