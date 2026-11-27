@php
    use App\Support\ParseWechatContact;

    $wechatContact = $wechatContact ?? ParseWechatContact::card();
    $qr = trim((string) ($wechatContact['wechat_qr'] ?? ''));
    $qrPreview = $qr !== '' ? $qr : '/images/wechat-contact-qr.png';
@endphp
<button type="button" data-wechat-quick-open
        class="group fixed right-0 top-[38%] z-40 flex w-14 flex-col items-center gap-1.5 rounded-l-2xl border border-r-0 border-emerald-200/80 bg-white/95 py-3 pl-2 pr-2.5 shadow-lg backdrop-blur transition hover:border-emerald-300 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2"
        aria-label="查看联系微信二维码" title="查看联系微信二维码">
    <span aria-hidden="true"
          class="pointer-events-none absolute right-full top-1/2 mr-2 hidden -translate-y-1/2 whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-[11px] font-medium text-white opacity-0 shadow-lg transition duration-150 group-hover:opacity-100 md:block">
        联系微信 · 批量协助
    </span>
    <img src="{{ $qrPreview }}" alt="" width="44" height="44"
         class="size-11 rounded-lg border border-slate-100 bg-slate-50 object-contain" loading="lazy">
    <span class="text-[10px] font-semibold leading-tight text-emerald-700 [writing-mode:vertical-rl]">微信二维码</span>
</button>