@extends('layouts.site')

@section('title', 'EXIF 信息查看器')
@section('description', '在线查看图片 EXIF 信息：相机型号、镜头、快门、光圈、ISO、焦距、拍摄时间与 GPS 位置；图片只在浏览器本地解析，不会上传。')

@push('vite')
    @vite('resources/js/tools/exif.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">EXIF 信息查看</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">EXIF 信息查看器</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            上传或拖入照片，查看相机、镜头、拍摄参数与 GPS 位置。解析在浏览器本地完成，图片不会上传到服务器。
        </p>
    </header>

    <div data-tool class="grid gap-5 xl:grid-cols-[22rem_minmax(0,1fr)]">
        <section class="tool-card space-y-4">
            <div>
                <label for="ex-file" class="tool-label">选择图片</label>
                <input id="ex-file" type="file" accept="image/*"
                       class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
            </div>

            <div id="ex-drop" class="ex-drop flex min-h-64 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
                <img id="ex-preview" alt="待解析图片预览" class="hidden max-h-80 max-w-full rounded-lg">
                <p id="ex-empty" class="py-8 text-center text-xs leading-relaxed text-slate-400">
                    把图片拖到这里<br>或按 Ctrl / ⌘ + V 粘贴截图
                </p>
            </div>

            <p id="ex-meta" class="text-xs text-slate-400"></p>

            <div class="flex flex-wrap gap-2">
                <button type="button" id="ex-copy" class="tool-btn-ghost" disabled>复制 EXIF JSON</button>
                <button type="button" id="ex-reset" class="tool-btn-ghost">清空</button>
            </div>

            <p id="ex-status" class="hidden" role="status"></p>

            <p class="tool-hint">微信、微博等平台通常会清除 EXIF；相机直出或未压缩的原图才有完整参数。</p>
        </section>

        <section id="ex-results" class="space-y-5"></section>
    </div>
@endsection
