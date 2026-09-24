@extends('layouts.admin')

@section('title', '网站配置')
@section('heading', '网站配置')
@section('subheading', '网站状态、SEO、页脚版权等基础信息')

@section('content')
    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data"
          class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf
        @method('PUT')

        <div class="space-y-5">
            @foreach ($groups as $groupKey => $group)
                <section id="group-{{ $groupKey }}"
                         class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <header>
                        <h2 class="text-base font-semibold text-slate-800">{{ $group['label'] ?? $groupKey }}</h2>
                        @if (! empty($group['description']))
                            <p class="mt-1 text-xs leading-relaxed text-slate-400">{{ $group['description'] }}</p>
                        @endif
                    </header>

                    <div class="mt-5 space-y-5">
                        @foreach ($group['fields'] ?? [] as $key => $field)
                            @php
                                $type = $field['type'] ?? 'text';
                                $value = old($key, $values[$key] ?? null);
                                $help = $field['help'] ?? null;
                            @endphp

                            @if ($type === 'image')
                                @php
                                    $preview = \App\Services\SiteSettings::mediaUrl($value);
                                    $allowSvg = ! empty($field['allow_svg']);
                                    $accept = $allowSvg
                                        ? 'image/png,image/jpeg,image/webp,image/gif,image/svg+xml'
                                        : 'image/png,image/jpeg,image/webp,image/gif';
                                    $formatLabel = $allowSvg ? 'jpg / png / webp / gif / svg' : 'jpg / png / webp / gif';
                                @endphp

                                <div>
                                    <label for="{{ $key }}_url" class="mb-1.5 block text-sm font-medium text-slate-600">
                                        {{ $field['label'] }}
                                    </label>

                                    <div class="flex flex-wrap items-start gap-4">
                                        <div class="grid h-24 w-24 shrink-0 place-items-center overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50 p-1.5">
                                            @if ($preview !== '')
                                                <img src="{{ $preview }}" alt="{{ $field['label'] }}"
                                                     class="max-h-full max-w-full object-contain">
                                            @else
                                                <span class="text-xs text-slate-400">未设置</span>
                                            @endif
                                        </div>

                                        <div class="min-w-0 flex-1 space-y-2.5">
                                            <input id="{{ $key }}_file" type="file" name="{{ $key }}_file"
                                                   accept="{{ $accept }}"
                                                   class="block w-full cursor-pointer rounded-xl border border-slate-200 text-xs text-slate-500 file:mr-3 file:cursor-pointer file:rounded-l-xl file:border-0 file:bg-slate-100 file:px-3.5 file:py-2.5 file:text-xs file:font-medium file:text-slate-600 hover:file:bg-slate-200">

                                            <input id="{{ $key }}_url" type="text" name="{{ $key }}_url"
                                                   value="{{ old($key.'_url') }}"
                                                   placeholder="或填写图片外链地址（https://…）"
                                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">

                                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-400">
                                                <span>上传新图会替换原图，支持 {{ $formatLabel }}，{{ $field['max'] ?? 1024 }}KB 以内。{{ $allowSvg ? 'SVG 会先做安全检查再保存。' : '' }}</span>

                                                @if ($preview !== '')
                                                    <label class="flex items-center gap-1.5 text-rose-500">
                                                        <input type="checkbox" name="{{ $key }}_remove" value="1"
                                                               class="h-3.5 w-3.5 rounded border-slate-300 text-rose-500 focus:ring-rose-300">
                                                        移除当前图片
                                                    </label>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    @if ($help)
                                        <p class="mt-1.5 text-xs leading-relaxed text-slate-400">{{ $help }}</p>
                                    @endif
                                </div>
                            @elseif ($type === 'switch')
                                <label class="flex items-start gap-2.5 rounded-xl bg-slate-50 px-3.5 py-3 text-sm text-slate-600">
                                    {{-- 未勾选也要提交，因此额外带一个同名的隐藏域 --}}
                                    <input type="hidden" name="{{ $key }}" value="0">
                                    <input type="checkbox" name="{{ $key }}" value="1"
                                           @checked(filter_var($value, FILTER_VALIDATE_BOOLEAN))
                                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                                    <span>
                                        {{ $field['label'] }}
                                        @if ($help)
                                            <span class="mt-0.5 block text-xs text-slate-400">{{ $help }}</span>
                                        @endif
                                    </span>
                                </label>
                            @else
                                <div>
                                    <label for="{{ $key }}" class="mb-1.5 block text-sm font-medium text-slate-600">
                                        {{ $field['label'] }}
                                    </label>

                                    @if ($type === 'select')
                                        <select id="{{ $key }}" name="{{ $key }}"
                                                class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                                            @foreach ($field['options'] ?? [] as $optionValue => $optionLabel)
                                                <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>
                                                    {{ $optionLabel }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @elseif ($type === 'textarea')
                                        <textarea id="{{ $key }}" name="{{ $key }}" rows="{{ $field['rows'] ?? 4 }}"
                                                  maxlength="{{ $field['max'] ?? 5000 }}"
                                                  placeholder="{{ $field['placeholder'] ?? '' }}"
                                                  class="w-full rounded-xl border border-slate-200 p-3.5 text-sm leading-relaxed outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 {{ ! empty($field['mono']) ? 'font-mono text-[13px]' : '' }}">{{ $value }}</textarea>
                                    @else
                                        <input id="{{ $key }}" type="text" name="{{ $key }}"
                                               value="{{ $value }}"
                                               maxlength="{{ $field['max'] ?? 255 }}"
                                               placeholder="{{ $field['placeholder'] ?? '' }}"
                                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                                    @endif

                                    @if ($help)
                                        <p class="mt-1.5 text-xs leading-relaxed text-slate-400">{{ $help }}</p>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <aside class="space-y-5">
            <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm font-medium text-slate-700">当前状态</span>
                    <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $status === 'open' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-700' }}">
                        {{ $statusLabel }}
                    </span>
                </div>

                <p class="text-xs leading-relaxed text-slate-400">
                    网站状态保存后立即生效：维护中 / 已关闭时前台显示提示页并返回 503，
                    后台与接口不受影响。
                </p>

                <button type="submit"
                        class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                    保存配置
                </button>

                <a href="{{ route('home') }}" target="_blank"
                   class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                    查看前台效果 ↗
                </a>
            </div>

            <div class="space-y-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm text-sm">
                <p class="font-medium text-slate-700">配置分组</p>
                @foreach ($groups as $groupKey => $group)
                    <a href="#group-{{ $groupKey }}"
                       class="block rounded-lg px-2.5 py-1.5 text-slate-500 transition hover:bg-slate-50 hover:text-indigo-600">
                        {{ $group['label'] ?? $groupKey }}
                    </a>
                @endforeach
            </div>

            <div class="space-y-2 rounded-2xl border border-slate-200 bg-white p-5 text-xs leading-relaxed text-slate-500 shadow-sm">
                <p class="text-sm font-medium text-slate-700">说明</p>
                <p>· 清空某项即恢复默认值（默认值定义在 <code class="rounded bg-slate-100 px-1 py-0.5">config/site.php</code>）。</p>
                <p>· 版权文案支持 <code class="rounded bg-slate-100 px-1 py-0.5">{year}</code>、<code class="rounded bg-slate-100 px-1 py-0.5">{site_name}</code>、<code class="rounded bg-slate-100 px-1 py-0.5">{slogan}</code> 占位符。</p>
                <p>· 统计代码会原样输出到页脚，请只填入可信来源的脚本。</p>
                <p>· 图片（LOGO、标签图标、收款码）可直接上传，保存在 <code class="rounded bg-slate-100 px-1 py-0.5">storage/app/private/site</code>，由本站路由输出，无需执行 <code class="rounded bg-slate-100 px-1 py-0.5">storage:link</code>；也可以填写图片外链。</p>
                <p>· 站点 LOGO 与浏览器标签图标支持上传 SVG；SVG 保存前会自动清理脚本、事件等不安全内容。</p>
                <p>· 页面自身设置了标题或描述时，优先使用页面级内容。</p>
            </div>
        </aside>
    </form>
@endsection
