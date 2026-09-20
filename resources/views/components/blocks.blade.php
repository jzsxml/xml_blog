@props(['position' => null, 'class' => 'space-y-4'])

@php
    $rendered = \App\Models\Block::renderPosition($position);
@endphp

@if ($rendered !== '')
    <div class="{{ $class }}" data-block-position="{{ $position }}">
        {!! $rendered !!}
    </div>
@endif
