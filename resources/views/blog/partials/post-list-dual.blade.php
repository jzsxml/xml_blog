@php
    $showCategory = $showCategory ?? true;
    $gridClass = $gridClass ?? 'grid gap-5 sm:grid-cols-2 xl:grid-cols-3';
@endphp

<div data-post-list>
    <div data-post-list-panel="grid" class="{{ $gridClass }}">
        @foreach ($posts as $post)
            @include('blog.partials.post-card', ['post' => $post, 'showCategory' => $showCategory])
        @endforeach
    </div>

    <div data-post-list-panel="list" class="flex flex-col gap-3">
        @foreach ($posts as $post)
            @include('blog.partials.post-row', ['post' => $post, 'showCategory' => $showCategory])
        @endforeach
    </div>
</div>