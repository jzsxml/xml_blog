@extends('layouts.site')

@section('title', '加密 / 编码工具')
@section('description', 'Base64、URL、十六进制编解码，MD5 / SHA / HMAC 哈希计算，MD5(MD5)、加盐、MySQL、Shiro、NTLM 等常见哈希格式速查，AES 对称加密解密，全部在浏览器本地完成。')

@push('vite')
    @vite('resources/js/tools/crypto.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">加密与编码</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">加密 / 编码工具</h1>
        <p class="mt-1.5 text-sm text-slate-500">编码格式互转、哈希摘要计算、MD5(MD5) 等常见加密格式速查与 AES 加解密，敏感数据不会离开浏览器。</p>
    </header>

    <div class="space-y-5">

        <div data-tool class="space-y-5">
            <div data-tabs class="inline-flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="codec">编码 / 解码</button>
                <button type="button" class="tool-tab" data-tab="hash">哈希摘要</button>
                <button type="button" class="tool-tab" data-tab="aes">AES 加解密</button>
            </div>

            {{-- 编码 / 解码 --}}
            <div data-panel="codec" class="space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <label for="codec-mode" class="tool-label mb-0">转换方式</label>
                            <select id="codec-mode" class="tool-select"></select>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="codec-run" class="tool-btn tool-btn-sm">开始转换</button>
                            <button type="button" class="tool-chip" data-clear="#codec-input">清空</button>
                        </div>
                    </div>

                    <label for="codec-input" class="tool-label mt-4">输入内容</label>
                    <textarea id="codec-input" class="tool-area" style="min-height: 11rem" spellcheck="false"
                              placeholder="输入需要编码或解码的内容…"></textarea>
                    <p id="codec-status" class="mt-3 hidden"></p>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">转换结果</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-copy="#codec-output">复制</button>
                            <button type="button" class="tool-chip" data-download="#codec-output" data-filename="encoded.txt">下载</button>
                            <button type="button" class="tool-chip" data-swap="#codec-output,#codec-input">用作输入</button>
                        </div>
                    </div>
                    <pre id="codec-output" data-output class="tool-output mt-2" style="min-height: 11rem"></pre>
                </section>
            </div>

            {{-- 哈希 --}}
            <div data-panel="hash" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <label for="hash-algorithm" class="tool-label mb-0">算法</label>
                            <select id="hash-algorithm" class="tool-select"></select>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <label for="hash-key" class="tool-label mb-0">HMAC 密钥（可选）</label>
                            <input id="hash-key" type="text" class="tool-input sm:w-56" placeholder="留空则普通哈希">
                        </div>
                    </div>

                    <label for="hash-input" class="tool-label mt-4">待计算内容</label>
                    <textarea id="hash-input" class="tool-area" style="min-height: 9rem" spellcheck="false"
                              placeholder="输入文本，输入后自动计算摘要…"></textarea>
                    <p id="hash-status" class="mt-3 hidden"></p>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">摘要（十六进制）</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-copy="#hash-output">复制</button>
                        </div>
                    </div>
                    <pre id="hash-output" data-output class="tool-output mt-2 break-all" style="min-height: 5rem"></pre>
                    <p class="tool-hint">哈希用于校验数据一致性，不可逆；填入密钥则计算 HMAC 摘要。</p>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">常见格式速查</h2>
                            <p class="tool-hint">与上方共用同一份输入，一次列出 MD5(MD5)、多层嵌套、加盐、MySQL、Shiro、NTLM 等常见写法。</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <label for="hash-salt" class="tool-label mb-0">盐值（可选）</label>
                            <input id="hash-salt" type="text" class="tool-input sm:w-44" placeholder="供 $salt 组合使用">
                            <button type="button" id="hash-variants-copy" class="tool-chip">复制全部</button>
                        </div>
                    </div>

                    <div id="hash-variants" class="mt-3"></div>
                    <p id="hash-variants-empty" class="py-6 text-center text-xs text-slate-400">输入内容后自动列出常见加密格式</p>
                    <p class="tool-hint">
                        标记「需填写盐值」的写法要配合上面输入；16 位 MD5 取的是 32 位结果的第 9–24 个字符，
                        与部分老系统「截断」的用法一致（并非另一种算法）。
                    </p>
                </section>
            </div>

            {{-- AES --}}
            <div data-panel="aes" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <label for="aes-mode" class="tool-label mb-0">模式</label>
                            <select id="aes-mode" class="tool-select">
                                <option value="encrypt">加密（明文 → 密文）</option>
                                <option value="decrypt">解密（密文 → 明文）</option>
                            </select>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <label for="aes-password" class="tool-label mb-0">密码</label>
                            <input id="aes-password" type="text" class="tool-input sm:w-56" placeholder="加解密使用同一密码">
                        </div>
                    </div>

                    <label for="aes-input" class="tool-label mt-4">内容</label>
                    <textarea id="aes-input" class="tool-area" style="min-height: 9rem" spellcheck="false"
                              placeholder="加密时填写明文，解密时粘贴上一段密文…"></textarea>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" id="aes-run" class="tool-btn">执行</button>
                        <button type="button" class="tool-chip" data-clear="#aes-input">清空</button>
                    </div>

                    <p id="aes-status" class="mt-3 hidden"></p>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">结果</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-copy="#aes-output">复制</button>
                            <button type="button" class="tool-chip" data-swap="#aes-output,#aes-input">用作输入</button>
                        </div>
                    </div>
                    <pre id="aes-output" data-output class="tool-output mt-2 break-all" style="min-height: 8rem"></pre>
                    <p class="tool-hint">采用 OpenSSL 兼容格式（随机 Salt + AES-CBC + 加盐派生密钥），同一明文每次加密结果不同。</p>
                </section>
            </div>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">安全提示</h2>
                <p>· 所有运算都在浏览器内完成，但仍建议不要在公共电脑上处理账号口令等敏感信息。</p>
                <p>· MD5、SHA1 已被证明不适合用于密码存储，仅建议用于文件校验等非安全场景。</p>
                <p>· AES 密码一旦丢失将无法解密，请妥善保管。</p>
            </section>
        </div>
    </div>
@endsection
