{{-- 文章列表：列表 / 网格切换（状态由 blog-post-view.js + html[data-post-list-view] 控制） --}}
<div class="post-list-view-toggle inline-flex shrink-0 rounded-xl border border-slate-200 bg-slate-50 p-0.5 text-sm shadow-sm"
     role="group"
     aria-label="文章列表展示方式">
    <button type="button"
            data-post-list-mode="list"
            class="post-list-mode-btn inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 font-medium text-slate-600 transition sm:px-3"
            aria-pressed="false">
        <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
        </svg>
        <span>列表</span>
    </button>
    <button type="button"
            data-post-list-mode="grid"
            class="post-list-mode-btn inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 font-medium text-slate-600 transition sm:px-3"
            aria-pressed="false">
        <svg class="h-4 w-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
            <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
        </svg>
        <span>网格</span>
    </button>
</div>