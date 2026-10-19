@extends('layouts.site')

@section('title', 'JWT 解析与校验')
@section('description', '在线 JWT 解析与签名校验：本地解码 Header、Payload，支持 HS256/384/512、RS256/384/512、PS256/384/512、ES256/384/512，密钥不上传。')

@push('vite')
    @vite('resources/js/tools/jwt.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">JWT 解析与校验</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">JWT 解析与校验</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            解码 JWT 的 Header 与 Payload，查看签发 / 过期时间，并用 HMAC 密钥或 RSA / EC 公钥校验签名。
            所有计算都在浏览器本地完成，令牌与密钥不会上传。
        </p>
    </header>

    <div data-tool class="space-y-5">
        <div class="grid gap-5 xl:grid-cols-2">
            <section class="tool-card space-y-4">
                <div>
                    <label for="jwt-token" class="tool-label">JWT 令牌</label>
                    <textarea id="jwt-token" rows="6" class="tool-area font-mono text-xs"
                              placeholder="粘贴 eyJhbGciOi... 开头、由两个点分成三段的 JWT"></textarea>
                    <p class="tool-hint">只做解码和本地校验，不会发送到服务器。</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" id="jwt-parse" class="tool-btn">解析</button>
                    <button type="button" id="jwt-sample" class="tool-btn-ghost">填入示例</button>
                    <button type="button" id="jwt-clear" class="tool-btn-ghost">清空</button>
                </div>

                <p id="jwt-status" class="hidden" role="status"></p>

                <div id="jwt-secret-wrap" class="space-y-2">
                    <label for="jwt-secret" class="tool-label">HMAC 密钥（HS256 / HS384 / HS512）</label>
                    <input id="jwt-secret" type="password" class="tool-input font-mono"
                           placeholder="用于校验签名的 secret" autocomplete="off">
                    <p class="tool-hint">示例令牌的密钥是 <code class="rounded bg-slate-100 px-1">secret</code>。</p>
                </div>

                <div id="jwt-key-wrap" class="hidden space-y-2">
                    <label for="jwt-key" class="tool-label">公钥（PEM，RS / PS / ES）</label>
                    <textarea id="jwt-key" rows="5" class="tool-area font-mono text-xs"
                              placeholder="-----BEGIN PUBLIC KEY-----&#10;...&#10;-----END PUBLIC KEY-----"></textarea>
                    <p class="tool-hint">支持 SPKI 格式的 PEM 公钥；EC 公钥请使用 P-256 / P-384 / P-521 曲线。</p>
                </div>

                <div>
                    <button type="button" id="jwt-verify" class="tool-btn-ghost" disabled>校验签名</button>
                    <p id="jwt-verify-status" class="mt-2 hidden"></p>
                </div>
            </section>

            <section class="tool-card space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-slate-900">解码结果</h2>
                    <span class="tool-chip">算法 <strong id="jwt-alg" class="text-slate-700">—</strong></span>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="tool-label mb-0">Header</span>
                        <button type="button" class="tool-chip tool-btn-sm" data-copy="#jwt-header">复制</button>
                    </div>
                    <pre id="jwt-header" class="tool-output mt-1.5" style="min-height: 5rem"></pre>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="tool-label mb-0">Payload</span>
                        <button type="button" class="tool-chip tool-btn-sm" data-copy="#jwt-payload">复制</button>
                    </div>
                    <pre id="jwt-payload" class="tool-output mt-1.5" style="min-height: 7rem"></pre>
                </div>

                <div>
                    <span class="tool-label">时间字段</span>
                    <div id="jwt-claims" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2"></div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="tool-label mb-0">Signature（Base64URL）</span>
                        <button type="button" class="tool-chip tool-btn-sm" data-copy="#jwt-signature">复制</button>
                    </div>
                    <pre id="jwt-signature" class="tool-output mt-1.5 whitespace-pre-wrap break-all" style="min-height: 3.5rem"></pre>
                </div>
            </section>
        </div>

        <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
            <h2 class="text-base font-semibold text-slate-900">说明</h2>
            <p>· 「解析」只做 Base64URL 解码，不代表令牌可信；要确认签名，请填写密钥或公钥后点「校验签名」。</p>
            <p>· HS 系列使用 HMAC 密钥，RS / PS / ES 系列使用 PEM 公钥；私钥只用于签发，不应填在这里。</p>
            <p>· 过期时间按浏览器本地时间判断，只用于提示，不替代服务端的鉴权与过期校验。</p>
            <p>· 若页面提示不支持 WebCrypto，请通过 HTTPS 或 localhost 访问；HTTP 页面无法调用浏览器加密接口。</p>
        </section>
    </div>
@endsection
