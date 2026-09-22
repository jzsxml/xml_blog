@extends('layouts.site')

@section('title', '摘要与加密增强工具')
@section('description', '在线加密工具：MD5、SHA 系列、SM3、RIPEMD160 摘要与 HMAC，CRC32 / BCC / LRC 校验与文件哈希；DES、3DES、RC4、Rabbit、SM4、异或对称加密；RSA 与 SM2 非对称加密签名验签；摩斯、凯撒、栅栏、维吉尼亚古典密码。')

@push('vite')
    @vite('resources/js/tools/crypto-extra.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">加密与摘要增强</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">加密与摘要增强</h1>
        <p class="mt-1.5 text-sm text-slate-500">摘要校验、对称与非对称加密、古典密码，全部在浏览器本地计算，密钥不会上传。</p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <div data-tabs class="flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="hash">摘要与校验</button>
                <button type="button" class="tool-tab" data-tab="symmetric">对称加密</button>
                <button type="button" class="tool-tab" data-tab="asymmetric">非对称加密</button>
                <button type="button" class="tool-tab" data-tab="classic">古典密码</button>
            </div>

            {{-- 摘要与校验 --}}
            <div data-panel="hash" class="space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="hash-input" class="tool-label mb-0">待计算内容</label>
                        <button type="button" class="tool-chip" data-clear="#hash-input">清空</button>
                    </div>
                    <textarea id="hash-input" class="tool-area mt-2" style="min-height: 7rem" placeholder="输入文本，实时计算全部摘要…"></textarea>

                    <div class="mt-3 flex flex-wrap items-end gap-3 text-sm text-slate-600">
                        <label class="flex items-center gap-2">HMAC 密钥（可留空）
                            <input id="hmac-key" class="tool-input w-56" placeholder="填写后额外给出 HMAC 结果">
                        </label>
                    </div>

                    <div id="hash-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">摘要结果</h2>
                    <div id="hash-table" class="mt-3 overflow-x-auto"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">校验和（CRC32 / BCC / LRC）</h2>
                    <div id="checksum-table" class="mt-3 overflow-x-auto"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">文件哈希</h2>
                    <div class="mt-3 flex flex-wrap items-end gap-3 text-sm text-slate-600">
                        <label class="flex items-center gap-2">选择文件
                            <input id="file-input" type="file" class="text-sm">
                        </label>
                        <div class="flex items-center gap-2">
                            <span>算法</span>
                            <select id="file-algorithm" class="tool-select"></select>
                        </div>
                        <button type="button" id="file-run" class="tool-btn tool-btn-sm">计算</button>
                    </div>
                    <div id="file-result" class="mt-3 space-y-2"></div>
                    <div id="file-status" class="mt-3 hidden"></div>
                </section>
            </div>

            {{-- 对称加密 --}}
            <div data-panel="symmetric" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="sym-algorithm" class="tool-label">算法</label>
                            <select id="sym-algorithm" class="tool-select w-full"></select>
                        </div>
                        <div>
                            <label for="sym-mode" class="tool-label">模式</label>
                            <select id="sym-mode" class="tool-select w-full"></select>
                        </div>
                        <div>
                            <label for="sym-padding" class="tool-label">填充</label>
                            <select id="sym-padding" class="tool-select w-full"></select>
                        </div>
                        <div>
                            <label for="sym-key-format" class="tool-label">密钥格式</label>
                            <select id="sym-key-format" class="tool-select w-full"></select>
                        </div>
                    </div>

                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="sym-key" class="tool-label">密钥</label>
                            <input id="sym-key" class="tool-input font-mono" value="0123456789abcdef">
                        </div>
                        <div>
                            <label for="sym-iv" class="tool-label">IV 向量（ECB 可留空）</label>
                            <input id="sym-iv" class="tool-input font-mono" value="0123456789abcdef">
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-slate-600">
                        <div class="flex items-center gap-2">
                            <span>输出</span>
                            <select id="sym-output" class="tool-select">
                                <option value="hex">十六进制</option>
                                <option value="base64">Base64</option>
                            </select>
                        </div>
                        <span class="text-xs text-slate-400">加解密时输入输出格式保持一致，加密后可直接粘贴到输入框解密。</span>
                    </div>
                </section>

                <section class="tool-card">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div>
                            <label for="sym-input" class="tool-label">明文 / 密文</label>
                            <textarea id="sym-input" class="tool-area" style="min-height: 8rem">这是一段需要加密的测试文本 Hello Crypto</textarea>
                        </div>
                        <div>
                            <label for="sym-result" class="tool-label">结果</label>
                            <textarea id="sym-result" class="tool-area" style="min-height: 8rem" readonly></textarea>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" id="sym-encrypt" class="tool-btn">加密</button>
                        <button type="button" id="sym-decrypt" class="tool-btn-ghost">解密</button>
                        <button type="button" class="tool-chip" data-copy="#sym-result">复制结果</button>
                        <button type="button" class="tool-chip" data-swap="#sym-result,#sym-input">结果用作输入</button>
                    </div>

                    <div id="sym-status" class="mt-3 hidden"></div>
                </section>
            </div>

            {{-- 非对称加密 --}}
            <div data-panel="asymmetric" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label for="rsa-bits" class="tool-label">RSA 密钥长度</label>
                            <select id="rsa-bits" class="tool-select">
                                <option value="1024">1024 位</option>
                                <option value="2048" selected>2048 位</option>
                                <option value="4096">4096 位</option>
                            </select>
                        </div>
                        <button type="button" id="rsa-generate" class="tool-btn">生成密钥对</button>
                        <button type="button" id="sm2-generate" class="tool-btn-ghost">生成 SM2 密钥对</button>
                        <span id="key-status" class="text-xs text-slate-400"></span>
                    </div>

                    <div class="mt-4 grid gap-4 lg:grid-cols-2">
                        <div>
                            <label for="public-key" class="tool-label">公钥</label>
                            <textarea id="public-key" class="tool-area" style="min-height: 7rem" placeholder="粘贴或点击上方生成"></textarea>
                        </div>
                        <div>
                            <label for="private-key" class="tool-label">私钥</label>
                            <textarea id="private-key" class="tool-area" style="min-height: 7rem" placeholder="粘贴或点击上方生成"></textarea>
                        </div>
                    </div>
                </section>

                <section class="tool-card">
                    <label for="asym-input" class="tool-label">明文 / 密文 / 签名原文</label>
                    <textarea id="asym-input" class="tool-area mt-2" style="min-height: 6rem">需要加密或签名的内容</textarea>

                    <div class="mt-3 flex flex-wrap items-end gap-3 text-sm text-slate-600">
                        <div class="flex items-center gap-2">
                            <span>SM2 密文格式</span>
                            <select id="sm2-cipher-mode" class="tool-select">
                                <option value="1">C1C3C2（默认）</option>
                                <option value="0">C1C2C3</option>
                            </select>
                        </div>
                        <label class="flex items-center gap-2">签名值
                            <input id="signature-input" class="tool-input w-64 font-mono" placeholder="验签时粘贴签名">
                        </label>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" id="asym-encrypt" class="tool-btn tool-btn-sm">公钥加密</button>
                        <button type="button" id="asym-decrypt" class="tool-btn-ghost tool-btn-sm">私钥解密</button>
                        <button type="button" id="asym-sign" class="tool-btn-ghost tool-btn-sm">私钥签名</button>
                        <button type="button" id="asym-verify" class="tool-btn-ghost tool-btn-sm">公钥验签</button>
                    </div>

                    <div id="asym-result" class="mt-3 space-y-2"></div>
                    <div id="asym-status" class="mt-3 hidden"></div>
                </section>
            </div>

            {{-- 古典密码 --}}
            <div data-panel="classic" class="hidden space-y-5">
                <section class="tool-card">
                    <label for="classic-input" class="tool-label">原文</label>
                    <textarea id="classic-input" class="tool-area mt-2" style="min-height: 6rem">Hello World 你好</textarea>
                    <div id="classic-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">摩斯密码</h2>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-btn tool-btn-sm" data-classic="morse-encode">编码</button>
                            <button type="button" class="tool-btn-ghost tool-btn-sm" data-classic="morse-decode">解码</button>
                            <button type="button" class="tool-chip" data-copy="#classic-output">复制</button>
                        </div>
                    </div>
                    <p class="tool-hint">字母之间用空格分隔，单词之间用 / 分隔。</p>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">凯撒密码</h2>
                        <div class="flex flex-wrap items-center gap-2">
                            <label class="flex items-center gap-2 text-sm text-slate-600">位移
                                <input id="caesar-shift" type="number" min="1" max="25" value="3" class="tool-input w-20">
                            </label>
                            <button type="button" class="tool-btn tool-btn-sm" data-classic="caesar-encode">加密</button>
                            <button type="button" class="tool-btn-ghost tool-btn-sm" data-classic="caesar-decode">解密</button>
                            <button type="button" class="tool-btn-ghost tool-btn-sm" data-classic="caesar-brute">暴力破解</button>
                        </div>
                    </div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">栅栏密码</h2>
                        <div class="flex flex-wrap items-center gap-2">
                            <label class="flex items-center gap-2 text-sm text-slate-600">栏数
                                <input id="rail-count" type="number" min="2" max="20" value="3" class="tool-input w-20">
                            </label>
                            <button type="button" class="tool-btn tool-btn-sm" data-classic="rail-encode">加密</button>
                            <button type="button" class="tool-btn-ghost tool-btn-sm" data-classic="rail-decode">解密</button>
                        </div>
                    </div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">维吉尼亚密码</h2>
                        <div class="flex flex-wrap items-center gap-2">
                            <label class="flex items-center gap-2 text-sm text-slate-600">密钥
                                <input id="vigenere-key" class="tool-input w-40" value="lemon">
                            </label>
                            <button type="button" class="tool-btn tool-btn-sm" data-classic="vigenere-encode">加密</button>
                            <button type="button" class="tool-btn-ghost tool-btn-sm" data-classic="vigenere-decode">解密</button>
                            <button type="button" class="tool-btn-ghost tool-btn-sm" data-classic="atbash">Atbash 反转</button>
                        </div>
                    </div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">结果</label>
                        <button type="button" class="tool-chip" data-swap="#classic-output,#classic-input">结果用作原文</button>
                    </div>
                    <pre id="classic-output" data-output class="tool-output mt-2" style="min-height: 8rem"></pre>
                    <p class="tool-hint">古典密码仅用于学习与趣味解密，不具备任何实际安全性。</p>
                </section>
            </div>
        </div>
    </div>
@endsection
