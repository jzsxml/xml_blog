{{--
    500：服务端出错时连数据库都可能不可用，所以这一页不继承站点布局、不查库、不依赖前端构建产物，
    只输出一段内联样式，保证「无论如何都能打开」。
--}}
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>服务暂时不可用</title>
    <meta name="robots" content="noindex,nofollow">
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
        .code { font-size: 40px; font-weight: 800; letter-spacing: -.03em; color: #4f46e5; }
        h1 { margin: 10px 0 0; font-size: 20px; color: #0f172a; }
        p { margin: 12px 0 0; font-size: 14px; color: #64748b; }
        a { display: inline-block; margin-top: 22px; padding: 9px 20px; border-radius: 12px; background: #4f46e5; color: #fff; font-size: 14px; text-decoration: none; }
        a:hover { background: #4338ca; }
    </style>
</head>
<body>
    <div class="card">
        <p class="code">500</p>
        <h1>服务暂时不可用</h1>
        <p>页面出了点问题，已经记录到日志。请稍后刷新重试。</p>
        <a href="/">返回首页</a>
    </div>
</body>
</html>
