{{--
    503：数据库不可用（MySQL 挂掉 / 连接被拒 / 连接数打满）。
    这一页不继承站点布局、不查库、不依赖前端构建产物——数据库挂了它也必须能渲染出来。
    响应头带 Retry-After: 60，搜索引擎会当作「临时不可用」，稍后再来。
--}}
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>服务正在恢复，请稍后重试</title>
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
            max-width: 32rem;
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
        a { display: inline-block; margin: 22px 12px 0; padding: 9px 20px; border-radius: 12px; background: #4f46e5; color: #fff; font-size: 14px; text-decoration: none; }
        a:hover { background: #4338ca; }
        a.plain { background: #fff; color: #475569; border: 1px solid #e2e8f0; }
        a.plain:hover { color: #4f46e5; border-color: #c7d2fe; }
    </style>
</head>
<body>
    <div class="card">
        <p class="code">503</p>
        <h1>服务正在恢复，请稍后重试</h1>
        <p>数据库连接暂时不可用，页面暂时打不开。约 60 秒后刷新一般即可恢复，也可以先往别处逛逛。</p>
        <a href="/">刷新首页</a>
        <a class="plain" href="javascript:location.reload()">重新加载</a>
    </div>
</body>
</html>
