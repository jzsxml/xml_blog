@php
    use App\Support\ParseWechatContact;

    $wechatContact = ParseWechatContact::card();
    $modalId = $modalId ?? 'wechat-contact-modal';
    $titleId = $titleId ?? $modalId.'-title';
@endphp
<div id="{{ $modalId }}" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="{{ $titleId }}">
    <div data-wechat-backdrop class="absolute inset-0 bg-slate-900/55 backdrop-blur-sm"></div>

    <div data-wechat-dialog
         class="absolute inset-x-4 top-1/2 mx-auto w-full max-w-sm -translate-y-1/2 rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-3">
            <h2 id="{{ $titleId }}" class="text-base font-semibold text-slate-900" data-wechat-title>{{ $wechatContact['title'] }}</h2>
            <button type="button" data-wechat-close aria-label="关闭"
                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-5 w-5" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <p class="mt-2 text-sm leading-relaxed text-slate-600" data-wechat-message>{{ $wechatContact['message'] }}</p>
        <p class="mt-2 hidden text-sm font-medium text-emerald-700" data-wechat-id>
            @if (($wechatContact['wechat_id'] ?? '') !== '')
                微信号：{{ $wechatContact['wechat_id'] }}
            @endif
        </p>

        <div class="mt-5 flex flex-col items-center gap-3 rounded-xl border border-slate-100 bg-slate-50/80 px-4 py-4" data-wechat-qr-block>
            <p class="text-sm font-semibold text-slate-800">请扫描下方微信二维码</p>
            @if (($wechatContact['wechat_qr'] ?? '') !== '')
                <img data-wechat-qr src="{{ $wechatContact['wechat_qr'] }}" alt="博主微信二维码" width="200" height="200"
                     class="size-[200px] rounded-xl border border-slate-100 bg-slate-50 object-contain shadow-sm">
            @else
                <img data-wechat-qr src="" alt="博主微信二维码" width="200" height="200"
                     class="hidden size-[200px] rounded-xl border border-slate-100 bg-slate-50 object-contain shadow-sm">
            @endif
            <p data-wechat-qr-missing class="{{ ($wechatContact['wechat_qr'] ?? '') !== '' ? 'hidden' : '' }} text-center text-xs text-amber-600">
                暂未配置微信二维码，请到后台「网站配置 → 视频解析联系」上传联系微信二维码。
            </p>
            <p class="text-center text-xs leading-relaxed text-slate-500" data-wechat-footer>
                {{ $wechatContact['footer'] }}
            </p>
        </div>

        <button type="button" data-wechat-close data-wechat-primary-close class="tool-btn mt-5 w-full">
            我知道了
        </button>
    </div>
</div>