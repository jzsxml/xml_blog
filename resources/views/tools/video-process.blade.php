@extends('layouts.site')

@section('title', '视频处理 - 转码、截图、合并、水印、提取音频与 NCM 转 MP3')
@section('description', '在线视频转码、截图、合并、添加水印与提取音频，基于 ffmpeg 在服务端完成；另可把网易云 NCM 缓存还原成 MP3 / FLAC，解密在浏览器本地完成。')

@push('vite')
    @vite('resources/js/tools/video-process.js')
    @vite('resources/js/tools/ncm.js')
@endpush

@section('content')
    @php
        $maxMb = (int) round((int) config('video_tools.max_kb') / 1024);
        $chunkMb = max(1, (int) round((int) config('video_tools.chunk_kb') / 1024));
        $maxDuration = (int) round(config('video_tools.max_duration') / 60);
    @endphp

    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">视频处理</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">视频处理</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            转码 / 截图 / 合并 / 水印 / 提取音频，由服务端 ffmpeg 完成；处理结果下载后立即从服务器删除。
        </p>
    </header>

    <div class="space-y-5">

        <div data-tool="video" data-endpoint="{{ route('api.tools.video-process') }}" class="space-y-5">
            <div data-tabs class="flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="transcode">转码</button>
                <button type="button" class="tool-tab" data-tab="screenshot">截图</button>
                <button type="button" class="tool-tab" data-tab="merge">合并</button>
                <button type="button" class="tool-tab" data-tab="watermark">水印</button>
                <button type="button" class="tool-tab" data-tab="audio">提取音频</button>
                <button type="button" class="tool-tab" data-tab="ncm">NCM 转 MP3</button>
            </div>

            <div data-video-area class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <div class="space-y-5">
                    {{-- 转码 --}}
                    <div data-panel="transcode" class="space-y-5">
                        <section class="tool-card space-y-4">
                            <div>
                                <label for="vt-file" class="tool-label">选择视频文件</label>
                                <input id="vt-file" data-video-file type="file" accept="video/*,.mkv,.flv,.ts,.rmvb"
                                       class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="vt-format" class="tool-label">输出格式</label>
                                    <select id="vt-format" class="tool-select w-full">
                                        @foreach (\App\Services\VideoToolService::VIDEO_FORMATS as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="vt-resolution" class="tool-label">分辨率</label>
                                    <select id="vt-resolution" class="tool-select w-full">
                                        @foreach (\App\Services\VideoToolService::RESOLUTIONS as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="vt-quality" class="tool-label">画质档位</label>
                                    <select id="vt-quality" class="tool-select w-full">
                                        <option value="high">高清（码率更高、体积更大）</option>
                                        <option value="medium" selected>标准（推荐）</option>
                                        <option value="low">流畅（体积最小）</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="vt-name" class="tool-label">输出文件名（可留空）</label>
                                    <input id="vt-name" type="text" maxlength="80" placeholder="例如：课程第一节"
                                           class="tool-input">
                                </div>

                                <div>
                                    <label for="vt-start" class="tool-label">开始时间（秒，可留空）</label>
                                    <input id="vt-start" type="number" min="0" step="0.1" placeholder="例如 10"
                                           class="tool-input">
                                </div>

                                <div>
                                    <label for="vt-duration" class="tool-label">截取时长（秒，可留空）</label>
                                    <input id="vt-duration" type="number" min="0" step="0.1" placeholder="例如 60"
                                           class="tool-input">
                                </div>
                            </div>

                            <p class="tool-hint">分辨率只缩小不放大；H.265 体积更小但部分播放器不支持，网页播放建议 WebM 或 MP4。</p>

                            <div class="flex flex-wrap gap-2">
                                <button type="button" class="tool-btn" data-video-run="transcode">开始转码</button>
                                <button type="button" class="tool-chip" data-video-reset>清空选择</button>
                            </div>

                            <p data-video-feedback class="hidden"></p>
                        </section>
                    </div>

                    {{-- 截图 --}}
                    <div data-panel="screenshot" class="hidden space-y-5">
                        <section class="tool-card space-y-4">
                            <div>
                                <label for="vs-file" data-video-file-label class="tool-label">选择视频文件</label>
                                <input id="vs-file" data-video-file type="file" accept="video/*,.mkv,.flv,.ts,.rmvb"
                                       class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="vs-mode" class="tool-label">截图方式</label>
                                    <select id="vs-mode" class="tool-select w-full">
                                        <option value="single" selected>指定时间点单张</option>
                                        <option value="interval">按间隔批量（打包 ZIP）</option>
                                    </select>
                                </div>

                                <div data-shot-field="single">
                                    <label for="vs-time" class="tool-label">截图时间（秒）</label>
                                    <input id="vs-time" type="number" min="0" step="0.1" value="1" class="tool-input">
                                </div>

                                <div data-shot-field="interval" class="hidden">
                                    <label for="vs-interval" class="tool-label">截图间隔（秒）</label>
                                    <input id="vs-interval" type="number" min="0.5" max="600" step="0.5" value="5"
                                           class="tool-input">
                                </div>

                                <div>
                                    <label for="vs-width" class="tool-label">输出宽度（px，0 表示原图）</label>
                                    <input id="vs-width" type="number" min="0" max="4096" value="0" class="tool-input">
                                </div>

                                <div>
                                    <label for="vs-image-format" class="tool-label">图片格式</label>
                                    <select id="vs-image-format" class="tool-select w-full">
                                        <option value="jpg" selected>JPG（体积小）</option>
                                        <option value="png">PNG（无损）</option>
                                    </select>
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="vs-name" class="tool-label">输出文件名（可留空）</label>
                                    <input id="vs-name" type="text" maxlength="80" placeholder="例如：封面"
                                           class="tool-input">
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button type="button" class="tool-btn" data-video-run="screenshot">开始截图</button>
                                <button type="button" class="tool-chip" data-video-reset>清空选择</button>
                            </div>

                            <p data-video-feedback class="hidden"></p>
                        </section>
                    </div>

                    {{-- 合并 --}}
                    <div data-panel="merge" class="hidden space-y-5">
                        <section class="tool-card space-y-4">
                            <div>
                                <label for="vm-files" class="tool-label">选择视频（至少 2 个）</label>
                                <input id="vm-files" type="file" multiple accept="video/*,.mkv,.flv,.ts,.rmvb"
                                       class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                                <p class="tool-hint">按住 Ctrl / ⌘ 多选，拼接顺序即文件选择的先后顺序。</p>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="vm-mode" class="tool-label">合并方式</label>
                                    <select id="vm-mode" class="tool-select w-full">
                                        <option value="copy" selected>直接拼接（快，要求编码参数一致）</option>
                                        <option value="unify">统一参数后拼接（兼容不同分辨率 / 编码）</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="vm-name" class="tool-label">输出文件名（可留空）</label>
                                    <input id="vm-name" type="text" maxlength="80" placeholder="例如：合集"
                                           class="tool-input">
                                </div>
                            </div>

                            <p class="tool-hint">直接拼接失败时（提示参数不一致），改用「统一参数后拼接」即可。</p>

                            <div class="flex flex-wrap gap-2">
                                <button type="button" class="tool-btn" data-video-run="merge">开始合并</button>
                                <button type="button" class="tool-chip" data-video-reset>清空选择</button>
                            </div>

                            <p data-video-feedback class="hidden"></p>
                        </section>
                    </div>

                    {{-- 水印 --}}
                    <div data-panel="watermark" class="hidden space-y-5">
                        <section class="tool-card space-y-4">
                            <div>
                                <label for="vw-file" data-video-file-label class="tool-label">选择视频文件</label>
                                <input id="vw-file" data-video-file type="file" accept="video/*,.mkv,.flv,.ts,.rmvb"
                                       class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="vw-type" class="tool-label">水印类型</label>
                                    <select id="vw-type" class="tool-select w-full">
                                        <option value="image" selected>图片水印</option>
                                        <option value="text">文字水印</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="vw-position" class="tool-label">水印位置</label>
                                    <select id="vw-position" class="tool-select w-full">
                                        <option value="bottom-right" selected>右下角</option>
                                        <option value="bottom-left">左下角</option>
                                        <option value="top-left">左上角</option>
                                        <option value="top-right">右上角</option>
                                        <option value="bottom">底部居中</option>
                                        <option value="top">顶部居中</option>
                                        <option value="left">左侧居中</option>
                                        <option value="right">右侧居中</option>
                                        <option value="center">正中间</option>
                                    </select>
                                </div>

                                {{-- 图片水印 --}}
                                <div data-wm-panel="image" class="space-y-4 sm:col-span-2">
                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div class="sm:col-span-2">
                                            <label for="vw-image" class="tool-label">水印图片（建议透明 PNG）</label>
                                            <input id="vw-image" type="file" accept="image/*"
                                                   class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-4 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                                        </div>

                                        <div>
                                            <label for="vw-scale" class="tool-label">水印宽度（占视频宽度 %）</label>
                                            <input id="vw-scale" type="number" min="1" max="100" value="20"
                                                   class="tool-input">
                                        </div>
                                    </div>
                                </div>

                                {{-- 文字水印 --}}
                                <div data-wm-panel="text" class="hidden space-y-4 sm:col-span-2">
                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div class="sm:col-span-2">
                                            <label for="vw-text" class="tool-label">水印文字</label>
                                            <input id="vw-text" type="text" maxlength="100" value="内部资料 请勿外传"
                                                   class="tool-input">
                                        </div>

                                        <div>
                                            <label for="vw-size" class="tool-label">字号（px，0 表示按视频高度自动）</label>
                                            <input id="vw-size" type="number" min="0" max="400" value="0"
                                                   class="tool-input">
                                        </div>

                                        <div>
                                            <label for="vw-color" class="tool-label">文字颜色</label>
                                            <input id="vw-color" type="color" value="#ffffff"
                                                   class="h-11 w-full cursor-pointer rounded-xl border border-slate-200 bg-white p-1">
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label for="vw-margin" class="tool-label">边距（px）</label>
                                    <input id="vw-margin" type="number" min="0" max="400" value="20" class="tool-input">
                                </div>

                                <div>
                                    <label for="vw-quality" class="tool-label">输出画质</label>
                                    <select id="vw-quality" class="tool-select w-full">
                                        <option value="high">高清</option>
                                        <option value="medium" selected>标准（推荐）</option>
                                        <option value="low">流畅</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="vw-opacity" class="tool-label">不透明度：<span id="vw-opacity-label">70</span>%</label>
                                    <input id="vw-opacity" type="range" min="5" max="100" step="5" value="70"
                                           class="w-full accent-indigo-600">
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="vw-name" class="tool-label">输出文件名（可留空）</label>
                                    <input id="vw-name" type="text" maxlength="80" placeholder="例如：带水印"
                                           class="tool-input">
                                </div>
                            </div>

                            <p class="tool-hint">水印视频统一输出为 MP4（H.264 + AAC），保持原分辨率。</p>

                            <div class="flex flex-wrap gap-2">
                                <button type="button" class="tool-btn" data-video-run="watermark">添加水印</button>
                                <button type="button" class="tool-chip" data-video-reset>清空选择</button>
                            </div>

                            <p data-video-feedback class="hidden"></p>
                        </section>
                    </div>

                    {{-- 提取音频 --}}
                    <div data-panel="audio" class="hidden space-y-5">
                        <section class="tool-card space-y-4">
                            <div>
                                <label for="va-file" data-video-file-label class="tool-label">选择视频文件</label>
                                <input id="va-file" data-video-file type="file" accept="video/*,audio/*,.mkv,.flv,.ts"
                                       class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="va-format" class="tool-label">音频格式</label>
                                    <select id="va-format" class="tool-select w-full">
                                        @foreach (\App\Services\VideoToolService::AUDIO_FORMATS as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="va-bitrate" class="tool-label">码率（kbps，无损格式忽略）</label>
                                    <input id="va-bitrate" type="number" min="32" max="320" value="192" class="tool-input">
                                </div>

                                <div>
                                    <label for="va-start" class="tool-label">开始时间（秒，可留空）</label>
                                    <input id="va-start" type="number" min="0" step="0.1" placeholder="例如 10"
                                           class="tool-input">
                                </div>

                                <div>
                                    <label for="va-duration" class="tool-label">截取时长（秒，可留空）</label>
                                    <input id="va-duration" type="number" min="0" step="0.1" placeholder="例如 60"
                                           class="tool-input">
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="va-name" class="tool-label">输出文件名（可留空）</label>
                                    <input id="va-name" type="text" maxlength="80" placeholder="例如：背景音乐"
                                           class="tool-input">
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button type="button" class="tool-btn" data-video-run="audio">提取音频</button>
                                <button type="button" class="tool-chip" data-video-reset>清空选择</button>
                            </div>

                            <p data-video-feedback class="hidden"></p>
                        </section>
                    </div>
                </div>

                {{-- 右侧：视频信息 + 处理结果 --}}
                <div class="space-y-5">
                    <section class="tool-card">
                        <div class="flex items-baseline justify-between gap-2">
                            <h2 class="text-sm font-semibold text-slate-800">视频信息</h2>
                            <span data-video-info-state class="text-[11px] text-slate-400">选择文件后自动读取</span>
                        </div>

                        <dl data-video-info class="mt-3 hidden space-y-1.5 text-xs text-slate-500">
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">文件</dt><dd data-info="name" class="truncate text-right text-slate-600"></dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">时长</dt><dd data-info="duration" class="text-right text-slate-600"></dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">分辨率</dt><dd data-info="resolution" class="text-right text-slate-600"></dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">帧率</dt><dd data-info="fps" class="text-right text-slate-600"></dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">视频编码</dt><dd data-info="video" class="text-right text-slate-600"></dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">音频编码</dt><dd data-info="audio" class="text-right text-slate-600"></dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">体积</dt><dd data-info="size" class="text-right text-slate-600"></dd></div>
                        </dl>

                        <p data-video-info-empty class="mt-2 text-xs text-slate-400">
                            支持 MP4 / MOV / MKV / AVI / WebM / FLV / WMV / TS 等常见格式。
                        </p>
                    </section>

                    <section class="tool-card">
                        <div class="flex items-baseline justify-between gap-2">
                            <h2 class="text-sm font-semibold text-slate-800">处理结果</h2>
                            <span data-video-state class="text-[11px] text-slate-400">尚未处理</span>
                        </div>

                        <div data-video-result class="mt-3 hidden flex-wrap items-center gap-3">
                            <button type="button" class="tool-btn" data-video-download>下载文件</button>
                        </div>

                        <p data-video-summary class="tool-hint"></p>
                        <p data-video-empty class="text-xs text-slate-400">处理完成后会自动开始下载。</p>
                    </section>
                </div>
            </div>

            <section data-video-area class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">说明</h2>
                <p>· 上传的视频与处理结果仅用于本次操作，结果下载完成后立即从服务器删除，不做长期保存。</p>
                <p>· 单个视频上限 {{ $maxMb }} MB：选择文件后会按 {{ $chunkMb }} MB 分片上传，上传进度实时显示，不再受 php.ini 上传限制影响。</p>
                <p>· 单个视频时长上限约 {{ $maxDuration }} 分钟，超出请先用「转码」里的时间段截取；大文件转码耗时较长，请耐心等待。</p>
            </section>

            {{-- NCM 转 MP3：原「网易云 NCM 转 MP3」工具整体合并进来，解密全程在浏览器本地完成 --}}
            <div data-tool="ncm" data-panel="ncm" class="hidden space-y-5">
                {{-- 选择文件 --}}
                <section class="tool-card">
                    <label for="ncm-file" id="ncm-drop"
                           class="flex cursor-pointer flex-col items-center justify-center gap-2.5 rounded-2xl border-2 border-dashed border-slate-300 px-6 py-12 text-center transition hover:border-indigo-400 hover:bg-indigo-50/40">
                        <svg class="h-8 w-8 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                        <span class="text-sm font-medium text-slate-700">点击选择 .ncm 文件，或拖拽到这里</span>
                        <span class="text-xs text-slate-400">支持一次选择多个文件</span>
                        <input type="file" id="ncm-file" accept=".ncm" multiple class="hidden">
                    </label>
                </section>

                {{-- 转换结果 --}}
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="tool-label mb-0">转换结果</h2>
                        <div id="ncm-actions" class="hidden flex-wrap items-center gap-2">
                            <button type="button" id="ncm-download-all" class="tool-btn tool-btn-sm">全部下载</button>
                            <button type="button" id="ncm-clear" class="tool-chip">清空</button>
                        </div>
                    </div>

                    <p id="ncm-empty"
                       class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-400">
                        还没有转换记录，先选择几个 .ncm 文件吧
                    </p>

                    <ul id="ncm-list" class="mt-4 space-y-2"></ul>
                    <p id="ncm-summary" class="mt-3 text-xs text-slate-400"></p>
                </section>

                {{-- 说明 --}}
                <section class="tool-card">
                    <h2 class="tool-label">使用说明</h2>
                    <ul class="mt-3 space-y-1.5 text-sm leading-relaxed text-slate-500">
                        <li>· 解密在浏览器本地完成，音频不会上传到服务器，断网也能用。</li>
                        <li>· 缓存文件位置：手机端在网易云音乐设置里可查看缓存目录，电脑端同理；文件名以 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">.ncm</code> 结尾。</li>
                        <li>· 原文件若是无损音质，还原出来的是 FLAC，会按实际格式自动识别并标注。</li>
                        <li>· 转换后的文件名按「歌手 - 歌名」自动命名，可直接保存。</li>
                        <li>· 请仅用于转换自己已购买或已开通会员下载的歌曲，不要用于传播分享。</li>
                    </ul>
                </section>
            </div>
        </div>
    </div>
@endsection
