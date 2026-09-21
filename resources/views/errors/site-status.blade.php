<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }} · {{ $siteName }}</title>
    <meta name="robots" content="noindex,nofollow">
    {{-- 独立提示页：不依赖前端资源，避免维护期间样式资源不可用 --}}
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f8fafc;
            color: #334155;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", sans-serif;
            line-height: 1.7;
        }
        .card {
            width: 100%;
            max-width: 30rem;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 36px 32px;
            box-shadow: 0 18px 40px -28px rgba(15, 23, 42, .35);
            text-align: center;
        }
        .badge {
            display: inline-block;
            border-radius: 9999px;
            padding: 4px 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-maintenance { background: #fffbeb; color: #b45309; }
        .badge-closed { background: #fef2f2; color: #b91c1c; }
        h1 { margin: 18px 0 0; font-size: 22px; color: #0f172a; }
        p { margin: 12px 0 0; font-size: 14px; white-space: pre-line; }
        .meta { margin-top: 22px; padding-top: 18px; border-top: 1px solid #f1f5f9; font-size: 12px; color: #94a3b8; }
        a { color: #4f46e5; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="card">
        @if (($logo ?? '') !== '')
            <img src="{{ $logo }}" alt="{{ $siteName }}" style="max-height:48px;margin:0 auto 16px;display:block">
        @endif

        <span class="badge {{ $isMaintenance ? 'badge-maintenance' : 'badge-closed' }}">
            {{ $isMaintenance ? '维护中' : '已关闭' }}
        </span>

        <h1>{{ $heading }}</h1>

        @if ($message !== '')
            <p>{{ $message }}</p>
        @endif

        <div class="meta">
            <p style="margin:0">{{ $siteName }}</p>
            @if ($contact !== '')
                <p style="margin:6px 0 0">联系方式：{{ $contact }}</p>
            @endif
        </div>
    </div>
</body>
</html>
