{{--
    浏览器标签图标（favicon）与 PWA 图标。
    后台「网站配置 → LOGO 与图标」里的「浏览器标签图标」优先；
    未配置时回落到 public 下预生成的默认图标（favicon.ico / icon-192 / apple-touch-icon）。
--}}
@php
    $faviconUrl = \App\Services\SiteSettings::faviconUrl();
@endphp
@if ($faviconUrl !== '')
    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
@else
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/icon-192.png" type="image/png" sizes="192x192">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
@endif
<link rel="manifest" href="{{ route('manifest') }}">
