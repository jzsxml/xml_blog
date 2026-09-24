{{--
    浏览器标签图标（favicon）。
    后台「网站配置 → LOGO 与图标」中的「浏览器标签图标」未设置时不输出，
    由浏览器回落到 public/favicon.ico。
--}}
@php
    $faviconUrl = \App\Services\SiteSettings::faviconUrl();
@endphp
@if ($faviconUrl !== '')
    <link rel="icon" href="{{ $faviconUrl }}">
@endif
