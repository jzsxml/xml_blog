{{--
    分页的 rel=prev/next：告诉搜索引擎「第 2 页不是第 1 页的重复内容」。
    必须在子视图里 include（子视图先于 layout 渲染），这样 @push('head') 才赶得上 head 输出。
--}}
@push('head')
    @if ($paginator->onFirstPage() === false && $paginator->previousPageUrl())
        <link rel="prev" href="{{ $paginator->previousPageUrl() }}">
    @endif
    @if ($paginator->hasMorePages())
        <link rel="next" href="{{ $paginator->nextPageUrl() }}">
    @endif
@endpush
