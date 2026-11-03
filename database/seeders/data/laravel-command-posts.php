<?php

/*
|--------------------------------------------------------------------------
| Laravel 命令速查文章
|--------------------------------------------------------------------------
|
| 供 LaravelCommandPostSeeder 使用，按 slug 幂等写入：
| php artisan db:seed --class=LaravelCommandPostSeeder
|
| 正文只使用 article-body 已有样式的标签（h2 / h3 / p / ul / ol / pre / code / table / blockquote），
| 代码块里不要出现裸的「<」，否则会被浏览器当成标签吞掉。
|
*/

return [
    [
        'title' => 'Laravel Artisan 命令全解：按用途整理的 124 条命令手册',
        'slug' => 'laravel-artisan-commands-guide',
        'category' => 'laravel',
        'tags' => 'Laravel, Artisan, 命令行, 速查',
        'excerpt' => '以 Laravel 13 为例，把 php artisan list 输出的全部命令按「生成、迁移、缓存、队列、调度、路由视图、发布与维护」分组整理，附常用参数、组合用法和生产环境该避开的危险命令。',
        'content' => <<<'HTML'
<p>Artisan 是 Laravel 自带的命令行入口，执行 <code>php artisan list</code> 能看到当前项目里所有可用命令。这份清单不是固定的：安装的扩展包会追加命令，项目自己写的命令也会出现在里面。本文以 Laravel 13.32 为例，把本项目的 124 条命令按用途分组，顺手记下常用参数和踩过的坑。</p>

<h2>先学会查，再谈背</h2>

<p>命令数量每升级一次大版本都会变，与其背清单，不如记住下面四条：</p>

<pre><code>php artisan list                 # 按命名空间分组列出全部命令
php artisan list --raw           # 一行一条，方便配合 grep / findstr 过滤
php artisan help make:model      # 查看某个命令的参数与选项（等价于 --help）
php artisan about                # 一次性看到环境、缓存、驱动、数据库连接</code></pre>

<p>排查线上问题时，<code>php artisan about</code> 往往比翻 <code>.env</code> 更快：它会明确告诉你配置、路由、视图、事件是否已缓存，以及当前生效的缓存驱动和队列驱动。</p>

<h3>全局选项</h3>

<table>
    <thead>
    <tr><th>选项</th><th>作用</th></tr>
    </thead>
    <tbody>
    <tr><td><code>-v / -vv / -vvv</code></td><td>提高输出详细程度，<code>-vvv</code> 会打印异常堆栈</td></tr>
    <tr><td><code>-q</code></td><td>静默模式，只输出错误</td></tr>
    <tr><td><code>-n</code> / <code>--no-interaction</code></td><td>不询问，全部使用默认值，适合脚本与 CI</td></tr>
    <tr><td><code>--ansi</code> / <code>--no-ansi</code></td><td>强制开启或关闭彩色输出，写日志时很有用</td></tr>
    <tr><td><code>--env=testing</code></td><td>临时切换环境，读取对应的 <code>.env.testing</code></td></tr>
    <tr><td><code>--version</code></td><td>输出框架版本号</td></tr>
    </tbody>
</table>

<h2>项目、配置与运行</h2>

<table>
    <thead>
    <tr><th>命令</th><th>说明</th></tr>
    </thead>
    <tbody>
    <tr><td><code>about</code></td><td>环境概览：PHP 版本、缓存状态、数据库、驱动</td></tr>
    <tr><td><code>env</code></td><td>只打印当前环境名称，适合写进部署脚本做判断</td></tr>
    <tr><td><code>key:generate</code></td><td>生成 <code>APP_KEY</code>，新项目初始化必做；<code>--show</code> 只显示不写入</td></tr>
    <tr><td><code>config:show</code></td><td>查看某个配置文件的最终值，如 <code>config:show database</code></td></tr>
    <tr><td><code>config:cache</code> / <code>config:clear</code></td><td>生成 / 删除配置缓存，生产环境启动时的第一步</td></tr>
    <tr><td><code>config:publish</code></td><td>把框架默认配置发布到 <code>config/</code> 目录</td></tr>
    <tr><td><code>optimize</code> / <code>optimize:clear</code></td><td>一次性缓存配置、路由、事件、视图；反向清理</td></tr>
    <tr><td><code>clear-compiled</code></td><td>删除编译后的服务文件，类重命名后找不到时用</td></tr>
    <tr><td><code>serve</code></td><td>启动开发服务器，<code>--host=0.0.0.0 --port=8001</code> 可指定监听地址</td></tr>
    <tr><td><code>dev</code> / <code>dev:list</code></td><td>并行启动开发所需的多个进程；列出已注册的进程</td></tr>
    <tr><td><code>reload</code></td><td>平滑重载正在运行的服务（配合 <code>dev</code> 使用）</td></tr>
    <tr><td><code>down</code> / <code>up</code></td><td>进入 / 退出维护模式</td></tr>
    <tr><td><code>docs</code></td><td>在终端里打开对应版本文档</td></tr>
    <tr><td><code>inspire</code></td><td>输出一句鸡汤，纯娱乐</td></tr>
    <tr><td><code>completion</code></td><td>生成 shell 补全脚本，命令多的时候很省事</td></tr>
    </tbody>
</table>

<p>维护模式有几个实用参数：</p>

<pre><code>php artisan down --secret="molly2026" --retry=60 --render="errors::503"
php artisan up</code></pre>

<p><code>--secret</code> 会生成一个带令牌的访问地址，自己可以用它绕过维护页；<code>--retry</code> 告诉浏览器 60 秒后再试，避免用户反复刷新。</p>

<h2>代码生成：make 家族</h2>

<table>
    <thead>
    <tr><th>分组</th><th>命令</th></tr>
    </thead>
    <tbody>
    <tr><td>HTTP 层</td><td><code>make:controller</code>、<code>make:request</code>、<code>make:middleware</code>、<code>make:resource</code></td></tr>
    <tr><td>模型层</td><td><code>make:model</code>、<code>make:migration</code>、<code>make:seeder</code>、<code>make:factory</code>、<code>make:observer</code>、<code>make:scope</code>、<code>make:cast</code>、<code>make:policy</code>、<code>make:rule</code></td></tr>
    <tr><td>异步与事件</td><td><code>make:job</code>、<code>make:job-middleware</code>、<code>make:event</code>、<code>make:listener</code>、<code>make:mail</code>、<code>make:notification</code>、<code>make:channel</code>、<code>make:command</code></td></tr>
    <tr><td>结构类</td><td><code>make:class</code>、<code>make:interface</code>、<code>make:trait</code>、<code>make:enum</code>、<code>make:exception</code>、<code>make:provider</code>、<code>make:config</code></td></tr>
    <tr><td>视图与测试</td><td><code>make:view</code>、<code>make:component</code>、<code>make:test</code></td></tr>
    <tr><td>建表迁移</td><td><code>make:cache-table</code>、<code>make:queue-table</code>、<code>make:queue-batches-table</code>、<code>make:queue-failed-table</code>、<code>make:notifications-table</code>、<code>make:session-table</code></td></tr>
    </tbody>
</table>

<p><code>make:model</code> 的短选项最值得记，一次能带出四五个文件：</p>

<pre><code>php artisan make:model Article -mfsc
# -m 迁移  -f 工厂  -s 填充器  -c 控制器
# 需要资源控制器再加 -r，需要软删除加 -R</code></pre>

<p>几个容易忽略的细节：<code>make:controller --resource</code> 生成七个方法骨架；<code>--api</code> 只保留增删改查接口需要的五个；<code>make:test --pest</code> 生成 Pest 风格测试；同名文件已存在时默认会提示，脚本里加 <code>--force</code> 才覆盖，慎用。</p>

<h2>数据库与迁移</h2>

<table>
    <thead>
    <tr><th>命令</th><th>说明</th></tr>
    </thead>
    <tbody>
    <tr><td><code>migrate</code></td><td>执行未运行过的迁移，<code>--seed</code> 顺带填充数据</td></tr>
    <tr><td><code>migrate:status</code></td><td>列出每个迁移是否已执行，排错第一步</td></tr>
    <tr><td><code>migrate:install</code></td><td>创建迁移记录表，通常不需要手动执行</td></tr>
    <tr><td><code>migrate:rollback</code></td><td>回滚最近一批，<code>--step=1</code> 只回滚一条</td></tr>
    <tr><td><code>migrate:reset</code></td><td>回滚全部迁移（表结构消失，数据仍在表里的一并受影响）</td></tr>
    <tr><td><code>migrate:refresh</code></td><td>回滚全部再重新执行，<code>--seed</code> 顺带填充</td></tr>
    <tr><td><code>migrate:fresh</code></td><td>直接删掉所有表再执行迁移，比 refresh 更快，也更危险</td></tr>
    <tr><td><code>db:seed</code></td><td>执行填充器，<code>--class=TechPostSeeder</code> 指定单个</td></tr>
    <tr><td><code>db:wipe</code></td><td>删除所有表、视图与类型，<code>--drop-views</code> 一并处理视图</td></tr>
    <tr><td><code>db</code></td><td>直接进入数据库命令行，省去手敲连接参数</td></tr>
    <tr><td><code>db:show</code> / <code>db:table</code></td><td>查看数据库与单表的大小、索引、行数</td></tr>
    <tr><td><code>db:monitor</code></td><td>监控连接数，超过阈值时触发事件</td></tr>
    <tr><td><code>schema:dump</code></td><td>把当前结构导出为 SQL，之后的迁移会先加载它</td></tr>
    <tr><td><code>model:show</code></td><td>查看模型对应的表、字段、关系、访问器</td></tr>
    <tr><td><code>model:prune</code></td><td>按 <code>prunable()</code> 规则清理过期数据</td></tr>
    </tbody>
</table>

<pre><code>php artisan migrate --pretend      # 只打印将要执行的 SQL
php artisan migrate --force        # 生产环境必须显式加，防止误操作
php artisan migrate:rollback --step=1
php artisan db:seed --class=TechPostSeeder --force</code></pre>

<p><code>--pretend</code> 是上线前最该养成的习惯：把 SQL 看一遍再执行，比回滚数据库便宜得多。另外 <code>schema:dump</code> 之后，<code>migrate</code> 会先导入导出的结构与数据快照，只执行快照之后的迁移，冷启动测试会快很多。</p>

<h2>路由、视图、事件与缓存</h2>

<table>
    <thead>
    <tr><th>命令</th><th>说明</th></tr>
    </thead>
    <tbody>
    <tr><td><code>route:list</code></td><td>列出全部路由，<code>--path=admin</code>、<code>--method=POST</code>、<code>-v</code> 缩小范围</td></tr>
    <tr><td><code>route:cache</code> / <code>route:clear</code></td><td>生成 / 删除路由缓存</td></tr>
    <tr><td><code>view:cache</code> / <code>view:clear</code></td><td>预编译全部 Blade 模板 / 清理编译产物</td></tr>
    <tr><td><code>event:list</code></td><td>列出事件与监听器的对应关系，排查「监听没触发」很有效</td></tr>
    <tr><td><code>event:cache</code> / <code>event:clear</code></td><td>缓存事件自动发现结果 / 清理</td></tr>
    <tr><td><code>cache:clear</code></td><td>清空应用缓存（按缓存前缀，不会清掉别人的键）</td></tr>
    <tr><td><code>cache:forget</code></td><td>删除指定键，如 <code>cache:forget home.stats</code></td></tr>
    <tr><td><code>cache:prune-stale-tags</code></td><td>仅 Redis：清理失效的标签索引</td></tr>
    </tbody>
</table>

<p>这里有两个经典问题。第一，<code>config:cache</code> 之后 <code>env()</code> 在 <code>config</code> 目录之外会返回 <code>null</code>，所有环境变量都应该经过配置文件再取。第二，<code>route:cache</code> 不接受闭包路由，执行时直接报错，路由统一写成控制器方法就没有这个约束。</p>

<h2>队列</h2>

<table>
    <thead>
    <tr><th>命令</th><th>说明</th></tr>
    </thead>
    <tbody>
    <tr><td><code>queue:work</code></td><td>常驻进程消费任务，生产环境的主力</td></tr>
    <tr><td><code>queue:listen</code></td><td>每次任务重新加载代码，开发时方便，性能低于 work</td></tr>
    <tr><td><code>queue:restart</code></td><td>通知 worker 处理完当前任务后退出重启，改代码后必须执行</td></tr>
    <tr><td><code>queue:failed</code> / <code>queue:retry</code></td><td>查看失败任务 / 重试，<code>queue:retry all</code> 全部重试</td></tr>
    <tr><td><code>queue:forget</code> / <code>queue:flush</code></td><td>删除单条失败任务 / 清空失败任务表</td></tr>
    <tr><td><code>queue:clear</code></td><td>清空指定队列里尚未处理的任务</td></tr>
    <tr><td><code>queue:monitor</code></td><td>监控队列堆积数量，超出阈值报警</td></tr>
    <tr><td><code>queue:pause</code> / <code>queue:resume</code></td><td>暂停 / 恢复某条队列的消费</td></tr>
    <tr><td><code>queue:prune-batches</code> / <code>queue:prune-failed</code></td><td>清理过期的批处理记录与失败记录</td></tr>
    <tr><td><code>queue:retry-batch</code></td><td>重试整批任务里失败的作业</td></tr>
    </tbody>
</table>

<pre><code>php artisan queue:work redis --queue=high,default --tries=3 --timeout=60 --sleep=3
php artisan queue:work --stop-when-empty --max-jobs=500
php artisan queue:restart</code></pre>

<p>参数里最容易出错的是 <code>--timeout</code>：它必须小于队列配置的 <code>retry_after</code>，否则任务执行超时后会被重新投递，同一个任务跑两遍。生产环境用 Supervisor 或 systemd 托管 worker，不要挂在 <code>nohup</code> 里。</p>

<h2>任务调度</h2>

<table>
    <thead>
    <tr><th>命令</th><th>说明</th></tr>
    </thead>
    <tbody>
    <tr><td><code>schedule:list</code></td><td>列出所有计划任务与下次执行时间</td></tr>
    <tr><td><code>schedule:test</code></td><td>立即执行某一条任务，验证业务逻辑</td></tr>
    <tr><td><code>schedule:run</code></td><td>执行当前到期的任务，由 cron 每分钟调用一次</td></tr>
    <tr><td><code>schedule:work</code></td><td>本地常驻调度进程，不用配 cron</td></tr>
    <tr><td><code>schedule:interrupt</code></td><td>中断正在执行的调度</td></tr>
    <tr><td><code>schedule:clear-cache</code></td><td>清理互斥锁缓存，任务卡住不跑时用</td></tr>
    <tr><td><code>schedule:pause</code> / <code>schedule:resume</code></td><td>暂停 / 恢复整个调度器</td></tr>
    </tbody>
</table>

<p>线上只配一条 cron：</p>

<pre><code>* * * * * cd /var/www/xml_blog &amp;&amp; php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</code></pre>

<p>本地开发不要配 cron，直接 <code>php artisan schedule:work</code> 常驻即可。任务「该跑却没跑」时，先 <code>schedule:list</code> 确认时间表达式，再 <code>schedule:clear-cache</code> 清掉可能残留的互斥锁。</p>

<h2>存储、发布与语言文件</h2>

<table>
    <thead>
    <tr><th>命令</th><th>说明</th></tr>
    </thead>
    <tbody>
    <tr><td><code>storage:link</code></td><td>创建 <code>public/storage</code> 软链接，上传文件对外访问的前提</td></tr>
    <tr><td><code>storage:unlink</code></td><td>删除上一步创建的软链接</td></tr>
    <tr><td><code>vendor:publish</code></td><td>发布扩展包的配置、迁移、视图；用 <code>--tag=</code> 或 <code>--provider=</code> 精确指定</td></tr>
    <tr><td><code>package:discover</code></td><td>重建包清单，安装新扩展后自动执行，一般不用手动跑</td></tr>
    <tr><td><code>lang:publish</code></td><td>把语言文件复制到 <code>lang/</code> 目录，方便改成中文</td></tr>
    <tr><td><code>stub:publish</code></td><td>发布会话里被 <code>make</code> 使用的模板，自定义生成的代码骨架</td></tr>
    <tr><td><code>install:api</code></td><td>生成 API 路由文件并安装 Sanctum</td></tr>
    <tr><td><code>install:broadcasting</code></td><td>创建广播频道路由文件</td></tr>
    <tr><td><code>auth:clear-resets</code></td><td>清理过期的密码重置令牌</td></tr>
    <tr><td><code>channel:list</code></td><td>列出已注册的私有广播频道</td></tr>
    </tbody>
</table>

<h2>调试、测试与运维</h2>

<table>
    <thead>
    <tr><th>命令</th><th>说明</th></tr>
    </thead>
    <tbody>
    <tr><td><code>tinker</code></td><td>交互式控制台，<code>tinker --execute="..."</code> 可以单行执行</td></tr>
    <tr><td><code>test</code></td><td>运行测试，<code>--filter=</code> 过滤、<code>--parallel</code> 并行、<code>--coverage</code> 覆盖率</td></tr>
    <tr><td><code>pail</code></td><td>实时跟踪日志，<code>pail --filter=error</code> 只看错误</td></tr>
    <tr><td><code>env:encrypt</code> / <code>env:decrypt</code></td><td>加密 / 解密环境文件，密钥不入库时使用</td></tr>
    </tbody>
</table>

<h2>项目自己的命令</h2>

<p>本站在框架命令之外还有两条自定义命令：<code>blog:seed</code> 写入内置文章，<code>hot:fetch</code> 采集各平台热榜。写一条自己的命令只要三步：</p>

<pre><code>php artisan make:command HotFetch

# 生成的类里填上签名与说明
protected $signature = 'hot:fetch {platform?} {--limit=20}';
protected $description = '采集各平台热榜并写入数据库';

public function handle(): int
{
    $this->info('开始采集');

    return self::SUCCESS;
}</code></pre>

<p>签名中的花括号是参数：<code>{platform?}</code> 为可选参数，<code>{--limit=20}</code> 为带默认值的选项。命令类放在 <code>app/Console/Commands</code> 会被自动注册，不需要改 <code>Kernel</code>。</p>

<h2>生产环境别乱敲的命令</h2>

<table>
    <thead>
    <tr><th>命令</th><th>风险</th></tr>
    </thead>
    <tbody>
    <tr><td><code>migrate:fresh</code> / <code>db:wipe</code></td><td>直接删表，没有备份就没有回头路</td></tr>
    <tr><td><code>migrate:reset</code></td><td>回滚全部迁移，等同结构清空</td></tr>
    <tr><td><code>cache:clear</code></td><td>大站清空缓存会让数据库瞬间承压，建议低峰执行</td></tr>
    <tr><td><code>queue:flush</code></td><td>失败任务一并消失，排错线索全丢</td></tr>
    <tr><td><code>tinker</code></td><td>在生产直接改数据无法审计，尽量写成命令或脚本</td></tr>
    <tr><td><code>config:cache</code> 前的 <code>env()</code></td><td>缓存后 <code>env()</code> 失效，上线前先全量搜一遍</td></tr>
    </tbody>
</table>

<p>一个稳妥的上线顺序：拉代码 → <code>composer install --no-dev</code> → <code>php artisan migrate --force</code> → <code>php artisan optimize</code> → <code>php artisan queue:restart</code> → 检查 <code>php artisan about</code> 的缓存状态。</p>

<h2>日常最常用的十条</h2>

<ol>
    <li><code>php artisan list</code>：找命令，永远从这条开始</li>
    <li><code>php artisan make:model X -mfsc</code>：一次生成模型、迁移、工厂、填充器、控制器</li>
    <li><code>php artisan migrate --pretend</code>：执行前先看 SQL</li>
    <li><code>php artisan migrate:status</code>：确认哪条迁移没跑</li>
    <li><code>php artisan db:seed --class=XxxSeeder</code>：按需补数据</li>
    <li><code>php artisan route:list --path=admin</code>：路由对不上时先列出来</li>
    <li><code>php artisan tinker --execute="..."</code>：快速验证一段逻辑</li>
    <li><code>php artisan queue:work</code> + <code>queue:restart</code>：队列改动后的固定动作</li>
    <li><code>php artisan schedule:list</code>：确认计划任务到底有没有注册上</li>
    <li><code>php artisan optimize</code> / <code>optimize:clear</code>：性能异常时的第一反应</li>
</ol>

<blockquote><p>命令会随版本变化，本文清单来自 Laravel 13.32。升级框架后重新跑一次 <code>php artisan list</code>，比对着旧文章找不存在的命令更靠谱。</p></blockquote>
HTML
    ],
];
