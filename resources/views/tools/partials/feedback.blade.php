@php
    // 工具名直接取当前路由：config/tools.php 的 catalog 用的就是路由名，
    // 这样每个工具页只需要 include 这一份，不用逐页传参。
    $feedbackRoute = request()->route()?->getName() ?? '';
    $feedbackCatalog = (array) config('tools.catalog', []);
    $feedbackTool = isset($feedbackCatalog[$feedbackRoute]) ? $feedbackRoute : null;
    $feedbackToolLabel = $feedbackTool === null ? '' : (string) ($feedbackCatalog[$feedbackTool]['name'] ?? $feedbackTool);
    $feedbackCategories = (array) config('tool_feedback.categories', []);
@endphp

@if ($feedbackTool !== null)
    {{-- 属性名不能叫 data-tool：工具页脚本统一用 [data-tool] 选主容器，会先命中这里 --}}
    <div data-feedback
         data-feedback-tool="{{ $feedbackTool }}"
         data-tool-label="{{ $feedbackToolLabel }}"
         data-min="{{ config('tool_feedback.content.min') }}"
         data-max="{{ config('tool_feedback.content.max') }}"
         data-captcha-url="{{ route('api.tools.feedback.captcha') }}"
         data-submit-url="{{ route('api.tools.feedback') }}">

        {{--
            悬浮入口：右下角 bottom-5 已被「返回顶部(h-11) + gap-3 + 打赏」占住（layouts/site.blade.php），
            左下角是音乐盒，所以这里抬到那组按钮上方，right-5 与它们右对齐。
            返回顶部按钮靠 opacity 隐藏、始终占位，整组高度固定（约 118px），
            bottom-34（136px）留出约 18px 间距，滚动时不会和爱心按钮交错。
        --}}
        {{-- 纯图标按钮：悬停 / 键盘聚焦时在左侧浮出提示，避免遮挡右侧的爱心与返回顶部 --}}
        <button type="button" data-feedback-open aria-label="反馈意见"
                class="group fixed bottom-34 right-5 z-40 inline-flex h-11 w-11 items-center justify-center rounded-full bg-slate-900/90 text-white shadow-lg backdrop-blur transition hover:bg-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400">
            <span aria-hidden="true"
                  class="pointer-events-none absolute right-full top-1/2 mr-2.5 -translate-y-1/2 translate-x-1 whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-[11px] font-medium text-white opacity-0 shadow-lg transition duration-150 group-hover:translate-x-0 group-hover:opacity-100 group-focus-visible:translate-x-0 group-focus-visible:opacity-100">
                反馈意见
            </span>

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-[18px] w-[18px]" aria-hidden="true">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8z"/>
            </svg>
        </button>

        <div data-feedback-modal class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="feedback-title">
            <div data-feedback-backdrop class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm"></div>

            <div class="absolute inset-x-3 bottom-3 top-3 mx-auto flex max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-2xl sm:inset-y-auto sm:top-1/2 sm:bottom-auto sm:-translate-y-1/2">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 id="feedback-title" class="text-base font-semibold text-slate-900">反馈问题 · {{ $feedbackToolLabel }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">提交时会自动带上当前工具与页面地址，方便定位。</p>
                    </div>
                    <button type="button" data-feedback-close aria-label="关闭"
                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-5 w-5" aria-hidden="true">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                <form data-feedback-form class="flex min-h-0 flex-1 flex-col" novalidate>
                    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                        <div>
                            <label for="feedback-category" class="text-xs font-medium text-slate-600">问题类型</label>
                            <select id="feedback-category" name="category" data-feedback-category
                                    class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                                @foreach ($feedbackCategories as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <label for="feedback-content" class="text-xs font-medium text-slate-600">问题描述</label>
                                <span class="text-[11px] text-slate-400" data-feedback-counter>
                                    0 / {{ config('tool_feedback.content.max') }}
                                </span>
                            </div>
                            <textarea id="feedback-content" name="content" data-feedback-content rows="4" required
                                      maxlength="{{ config('tool_feedback.content.max') }}"
                                      placeholder="例如：输入 BV 号后点解析没有反应；或解析出来的视频无法播放。"
                                      class="mt-1.5 w-full resize-y rounded-xl border border-slate-200 px-3 py-2 text-sm leading-relaxed outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100"></textarea>
                            <p class="mt-1 text-[11px] text-slate-400">
                                至少 {{ config('tool_feedback.content.min') }} 个字，写清操作步骤和报错提示会更快定位。
                            </p>
                        </div>

                        <div>
                            <label for="feedback-contact" class="text-xs font-medium text-slate-600">联系方式（选填）</label>
                            <input id="feedback-contact" name="contact" data-feedback-contact type="text" maxlength="100"
                                   placeholder="邮箱 / 微信 / QQ，方便我们回复你"
                                   class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        </div>

                        <div>
                            <label for="feedback-captcha" class="text-xs font-medium text-slate-600">验证码</label>
                            <div class="mt-1.5 flex items-center gap-2">
                                <input id="feedback-captcha" name="captcha_answer" data-feedback-answer type="text"
                                       autocomplete="off" maxlength="8" placeholder="输入图中字符"
                                       class="w-40 rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                                <button type="button" data-feedback-refresh
                                        class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50 transition hover:border-indigo-300"
                                        title="点击刷新验证码">
                                    <img data-feedback-captcha alt="验证码" class="h-[42px] w-[118px] object-cover">
                                    <span data-feedback-question class="hidden px-3 py-2 text-xs font-medium text-slate-600"></span>
                                </button>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-400" data-feedback-captcha-hint>点击图片可刷新</p>
                        </div>

                        <p data-feedback-message class="hidden rounded-xl px-3 py-2 text-xs leading-relaxed"></p>

                        <input type="hidden" name="tool" value="{{ $feedbackTool }}">
                        <input type="hidden" name="page_url" data-feedback-page>
                        <input type="hidden" name="captcha_challenge" data-feedback-challenge>
                    </div>

                    <div class="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-3">
                        <p class="text-[11px] leading-relaxed text-slate-400">
                            需要答复请留下联系方式。
                        </p>
                        <div class="flex shrink-0 items-center gap-2">
                            <button type="button" data-feedback-close
                                    class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-medium text-slate-600 transition hover:bg-slate-50">
                                取消
                            </button>
                            <button type="submit" data-feedback-submit
                                    class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60">
                                提交反馈
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
