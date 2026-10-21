<?php

/*
|--------------------------------------------------------------------------
| 技术文章种子数据
|--------------------------------------------------------------------------
|
| 供 TechPostSeeder 使用：每篇包含 SEO 需要的标题、slug、摘要、正文与标签。
| 正文只使用 article-body 已有样式的标签（h2 / h3 / p / ul / pre / code / blockquote），
| 代码块里不要出现裸的「<」，否则会被浏览器当成标签吞掉。
|
| 链接统一用站内相对路径（/posts/... 与 /tools/...），换域名后不会失效。
|
*/

return [
    [
        'title' => 'Laravel 一次请求经历了什么：路由、中间件与响应的完整链路',
        'slug' => 'laravel-request-lifecycle-routing-middleware',
        'category' => 'laravel',
        'tags' => 'Laravel, 路由, 中间件, 框架原理',
        'excerpt' => '从 public/index.php 到最终响应，Laravel 把一次请求拆成引导、路由匹配、中间件管道与响应发送四段。按执行顺序拆解每一步，并给出一段可复用的耗时日志中间件，帮你判断慢在框架还是慢在业务。',
        'content' => <<<'HTML'
<p>很多人写 Laravel 是从控制器开始的：路由配好、方法写好，能跑通就算完成。但线上出现「接口 800ms」时，如果不知道框架在这一路上做了什么，就很难判断时间花在了哪里。这篇文章按实际执行顺序，把一次请求拆成四段来看。</p>

<h2>第一段：入口文件与容器引导</h2>

<p>所有请求都从 <code>public/index.php</code> 进入。这个文件只做三件事：加载 Composer、创建应用实例、把请求交给 HTTP Kernel。</p>

<ul>
    <li>创建应用实例时会注册基础绑定（容器、配置、异常处理），但不会立即连数据库；</li>
    <li>Kernel 的 <code>bootstrap()</code> 依次执行环境变量、配置、异常、Facade、服务提供者与路由的引导；</li>
    <li>服务提供者的 <code>register()</code> 只做绑定，<code>boot()</code> 才会真正执行逻辑，所以耗时的初始化不要塞进 <code>boot()</code>。</li>
</ul>

<p>如果发现「一个空接口也要 300ms」，先用 <code>php artisan optimize</code> 把配置、路由、视图缓存起来，再看耗时是否回落。多数情况是每次请求都在重复解析配置与服务提供者。</p>

<h2>第二段：路由匹配</h2>

<p>路由文件在引导阶段被加载，请求进入后由 Router 拿 URL 与请求方法去匹配。匹配结果不只是「哪个控制器」，还包含路由参数、中间件列表与参数绑定规则。</p>

<pre><code>Route::middleware(['auth'])->prefix('admin')->group(function () {
    Route::get('/posts/{post}', [PostController::class, 'show'])
        ->name('admin.posts.show');
});</code></pre>

<p>路由参数默认是字符串，隐式模型绑定会在控制器执行前查库：<code>{post}</code> 加上类型提示 <code>Post $post</code> 就会自动 <code>findOrFail</code>。这一步查不到会直接抛 404，所以它发生在中间件之后、控制器之前。</p>

<blockquote><p>路由缓存（<code>route:cache</code>）能明显减少匹配开销，但闭包路由无法被缓存，生产环境尽量用控制器方法。</p></blockquote>

<h2>第三段：中间件管道</h2>

<p>中间件是洋葱模型：先进后出。全局中间件在最外层，路由中间件按声明顺序排列，越靠前的越早进入、越晚退出。</p>

<pre><code>public function handle(Request $request, Closure $next): Response
{
    $start = microtime(true);

    $response = $next($request);

    $cost = round((microtime(true) - $start) * 1000, 1);
    $response->headers->set('X-Cost', $cost.'ms');

    return $response;
}</code></pre>

<p>这段代码放在路由中间件里，就能在响应的 <code>X-Cost</code> 头里看到「从进入该中间件到响应生成」的耗时。想对比「框架开销」与「业务耗时」，可以再在全局中间件里放一份，两个数字一减就清楚了。</p>

<h3>顺序带来的坑</h3>

<ul>
    <li>依赖 Session 的中间件必须排在 <code>StartSession</code> 之后，否则读不到登录态；</li>
    <li><code>auth</code> 放在 <code>throttle</code> 之前更省资源：未登录请求不必计入限流；</li>
    <li>想让响应头在异常时也带上，需要在中间件里用 <code>try / finally</code> 而不是只在成功分支处理。</li>
</ul>

<h2>第四段：控制器与响应</h2>

<p>控制器返回的内容会被统一转换：数组或模型变成 JSON，字符串变成 HTML 响应，<code>View</code> 则交给 Blade 渲染。终止中间件（terminable middleware）与 <code>app()->terminate()</code> 在响应发送给客户端之后才执行，适合写日志、上报监控.</p>

<p>需要抓取真实响应头排查问题时，除了 <code>curl -I</code>，也可以直接用站内的<a href="/tools/web-fetch">网页源码查看工具</a>看状态码、重定向链与响应头，省去本地配置环境。</p>

<h2>把链路用起来</h2>

<p>理解这四段之后，排查性能问题就有了顺序：</p>

<ul>
    <li>空接口也慢 → 看引导与路由缓存；</li>
    <li>只有特定接口慢 → 看中间件与数据库查询，配合 <code>DB::listen</code> 统计 SQL 条数；</li>
    <li>响应生成快但客户端慢 → 看响应体大小、压缩与静态资源，而不是继续优化 PHP。</li>
</ul>

<p>下一篇可以接着看<a href="/posts/laravel-eloquent-n-plus-one">Eloquent 的 N+1 问题</a>，那是列表页最常见的性能来源。</p>
HTML,
    ],
    [
        'title' => 'Laravel Eloquent 性能优化：把 N+1 查询消灭在列表页',
        'slug' => 'laravel-eloquent-n-plus-one',
        'category' => 'laravel',
        'tags' => 'Laravel, Eloquent, 性能优化, 数据库',
        'excerpt' => '列表页一次 20 条数据却产生 41 条 SQL，多数是 N+1 查询造成的。本文用可复现的例子讲清 with、withCount、loadMissing 与字段裁剪的差别，并给出索引与分页的搭配写法。',
        'content' => <<<'HTML'
<p>N+1 是 Eloquent 最常见也最容易被忽视的性能问题：列表里 20 篇文章，每篇都要显示分类名，于是先查 1 次文章、再查 20 次分类，一页 41 条 SQL。开发环境数据少时完全感觉不到，上线后接口就开始变慢。</p>

<h2>问题是怎么发生的</h2>

<pre><code>$posts = Post::published()->latest()->paginate(20);

foreach ($posts as $post) {
    // 每循环一次就查一次分类
    echo $post->category->name;
}</code></pre>

<p>Eloquent 的关联是懒加载：第一次访问 <code>$post->category</code> 时才去查库，而且只查这一条。想确认是否命中，打开查询日志即可。</p>

<pre><code>DB::listen(function ($query) {
    logger($query->sql, $query->bindings);
});</code></pre>

<h2>用 with 预载入</h2>

<pre><code>$posts = Post::with('category:id,name')
    ->published()
    ->latest()
    ->paginate(20);</code></pre>

<p>加上 <code>with</code> 之后，Eloquent 会先查文章，再用一条 <code>where id in (...)</code> 把分类一次性取回，SQL 从 21 条降到 2 条。注意 <code>category:id,name</code> 里必须带上关联键 <code>id</code>，否则匹配不上。</p>

<h3>嵌套预载入与多个关联</h3>

<pre><code>Post::with([
    'category:id,name',
    'author:id,name',
    'tags:id,name',
])->published()->paginate(20);</code></pre>

<p>标签这种多对多关联也能一次预载入。若某个页面只在详情时才需要作者信息，就不要放进列表查询，避免多余开销。</p>

<h2>只统计数量时用 withCount</h2>

<p>列表上显示「3 条评论」并不需要把评论查出来。用 <code>withCount</code> 会生成子查询，比预载入更省内存。</p>

<pre><code>Post::withCount('comments')
    ->published()
    ->orderByDesc('comments_count')
    ->paginate(20);</code></pre>

<p>如果还要在排序或筛选里用到这个计数，可以直接 <code>having('comments_count', '>', 5)</code>，但要清楚它是子查询结果，数据量很大时记得给关联表的外键建索引。</p>

<h2>字段裁剪与索引</h2>

<ul>
    <li>列表页用 <code>select(['id', 'title', 'slug', 'published_at'])</code>，不要 <code>select *</code> 把正文也读出来；</li>
    <li><code>status</code>、<code>published_at</code>、<code>category_id</code> 是常见筛选条件，组合索引比三个单列索引更有效；</li>
    <li>排序字段与筛选字段顺序有关：<code>where status = ? order by published_at desc</code> 适合 <code>(status, published_at)</code> 复合索引；</li>
    <li>用 <code>EXPLAIN</code> 确认是否走索引，而不是凭感觉加索引。</li>
</ul>

<h2>loadMissing 与按需加载</h2>

<p>同一个模型可能在不同分支里被复用时，用 <code>loadMissing</code> 比 <code>load</code> 安全：已经预载入过的关联不会被重复查询。</p>

<pre><code>$post->loadMissing('category', 'tags');</code></pre>

<p>反过来，如果确定某段逻辑不需要关联，不要把 <code>with</code> 写在全局作用域里，按需选择才是最优。</p>

<h2>分页与缓存</h2>

<p>深分页（第 500 页）会越来越慢，因为数据库仍要扫描前面的行。数据量大时改成基于游标的分页（<code>cursorPaginate</code>），或者限定可翻页的最大页数。</p>

<p>首页、分类页这类高频且变化不快的列表，可以配合 <code>Cache::remember</code> 缓存 60 秒，键里带上页码与筛选条件。缓存失效策略比缓存本身更重要，这一点在<a href="/posts/thinkphp-redis-cache-session">ThinkPHP 缓存实践</a>里也适用。</p>

<h2>一个检查清单</h2>

<ul>
    <li>列表页是否用了 <code>with</code> / <code>withCount</code>；</li>
    <li>是否有 <code>select *</code> 读取了不需要的大字段；</li>
    <li>筛选与排序字段是否有对应索引；</li>
    <li>分页是否用了 <code>paginate</code> 而不是 <code>get()</code> 后手动切片；</li>
    <li>查询日志里的 SQL 条数是否随每页条数线性增长。</li>
</ul>

<p>把这些养成习惯，绝大多数「越用越慢」的列表页都能在半小时内定位。想快速验证一段 SQL 的执行计划，也可以先用站内的<a href="/tools/text">文本处理工具</a>整理日志再分析。</p>
HTML,
    ],
    [
        'title' => 'Laravel 队列与任务调度：让耗时任务可靠地异步执行',
        'slug' => 'laravel-queue-scheduler',
        'category' => 'laravel',
        'tags' => 'Laravel, 队列, 调度, 运维',
        'excerpt' => '发邮件、生成报表、调用第三方接口都不该卡在请求里。本文讲清 Laravel 队列的任务定义、重试与失败处理，以及调度任务的 withoutOverlapping、onOneServer 与部署时的 Supervisor 配置。',
        'content' => <<<'HTML'
<p>一个请求里做三件事：存数据、发邮件、调第三方接口。前两件很快，第三件可能超时。把耗时操作放进队列，接口就能立刻返回，失败的任务还能重试。这篇文章讲实际项目里最容易出问题的几个点。</p>

<h2>什么时候该用队列</h2>

<ul>
    <li>耗时超过 200ms 且不要求同步结果的操作；</li>
    <li>可能失败的第三方调用，需要重试与记录；</li>
    <li>批量处理，例如导入 5 万行数据、生成多张图片；</li>
    <li>有明显波峰的任务，例如整点推送。</li>
</ul>

<p>反过来说，用户点击后必须立刻看到结果的操作不适合丢队列，否则只能靠轮询或 WebSocket 补偿。</p>

<h2>任务类怎么写</h2>

<pre><code>class SendOrderMail implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(public int $orderId) {}

    public function handle(Mailer $mailer): void
    {
        $order = Order::find($this->orderId);

        if (! $order) {
            return; // 数据已删除，直接结束，避免无意义重试
        }

        $mailer->send(new OrderShipped($order));
    }

    public function failed(Throwable $e): void
    {
        logger()->error('发送订单邮件失败', [
            'order' => $this->orderId,
            'message' => $e->getMessage(),
        ]);
    }
}</code></pre>

<p>几个细节值得注意：</p>

<ul>
    <li>构造函数里只放标量或可序列化的 ID，不要直接传模型实例，避免序列化后数据过期；</li>
    <li><code>tries</code> 与 <code>backoff</code> 控制重试节奏，第三方接口不稳定时给指数退避更合适；</li>
    <li><code>failed()</code> 只做记录与告警，不要在里面再次抛异常。</li>
</ul>

<h2>失败任务与监控</h2>

<p>先执行 <code>php artisan queue:failed-table</code> 与迁移，失败任务才会落库。常用命令：</p>

<pre><code>php artisan queue:work --tries=3 --timeout=60
php artisan queue:failed
php artisan queue:retry all</code></pre>

<p>真正需要关注的是「失败任务持续增长」而不是单条失败。给失败表加一个定时检查，超过阈值就发告警，比事后翻日志有效得多。</p>

<h2>调度任务的三个开关</h2>

<pre><code>Schedule::command('reports:daily')
    ->dailyAt('02:30')
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground();</code></pre>

<ul>
    <li><code>withoutOverlapping()</code>：上一次没跑完时跳过本次，防止任务堆积；</li>
    <li><code>onOneServer()</code>：多台机器部署时只让一台执行，需要共享缓存锁；</li>
    <li><code>runInBackground()</code>：不阻塞其他调度任务。</li>
</ul>

<p>调度依赖系统的 crontab 每分钟执行 <code>php artisan schedule:run</code>，忘记加这一行是「定时任务不生效」最常见的原因。</p>

<h2>驱动选择与部署</h2>

<p>小项目用 database 驱动最省事，任务表就是数据库表，出问题可直接查询。任务量大时换 Redis，但要注意持久化配置，进程重启可能丢任务（视 <code>retry_after</code> 与持久化策略而定）。</p>

<p>生产环境用 Supervisor 守护 <code>queue:work</code>，并在部署脚本里执行 <code>php artisan queue:restart</code>，否则改了任务代码旧进程仍跑在旧代码上。这是上线后「改了没生效」的经典原因。</p>

<h2>小结</h2>

<p>队列不是「丢进去就完事」，它把同步的错误变成了异步的、需要监控的错误。任务幂等、失败告警、重启策略这三件事做好，队列才算真正可靠。排查接口超时时，可以配合<a href="/posts/laravel-request-lifecycle-routing-middleware">请求生命周期</a>里的耗时中间件，先确认慢在同步阶段还是任务阶段。</p>
HTML,
    ],
    [
        'title' => 'Laravel 表单验证进阶：FormRequest 与自定义规则的正确用法',
        'slug' => 'laravel-form-request-validation',
        'category' => 'laravel',
        'tags' => 'Laravel, 表单验证, FormRequest, 最佳实践',
        'excerpt' => '把验证规则堆在控制器里，很快就会难以维护。本文用 FormRequest 拆分验证逻辑，讲清自定义规则对象、字段名本地化，以及页面与 API 两种错误响应的统一处理方式。',
        'content' => <<<'HTML'
<p>验证规则写在控制器里，起初只有三条，半年后变成三十条，还夹着权限判断与数据准备。把验证搬进 FormRequest，控制器就能回到「只处理业务」的状态。</p>

<h2>用 FormRequest 收拢验证</h2>

<pre><code>class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Post::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:80', 'unique:posts,title'],
            'slug' => ['nullable', 'string', 'max:120', 'alpha_dash'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'content' => ['required', 'string', 'min:20'],
            'tags' => ['array'],
            'tags.*' => ['string', 'max:20'],
        ];
    }
}</code></pre>

<p>控制器里只需要类型提示，Laravel 会在进入方法前完成验证与授权：</p>

<pre><code>public function store(StorePostRequest $request)
{
    $post = Post::create($request->validated());

    return redirect()->route('posts.show', $post);
}</code></pre>

<p><code>validated()</code> 只返回规则里声明过的字段，这一点很重要：它能防止用户多提交 <code>status</code>、<code>views</code> 这类不该由前端决定的字段。</p>

<h2>自定义规则对象</h2>

<p>复杂逻辑（例如「日期必须在另一个字段之后」或「编码必须符合内部规范」）写闭包会越来越乱。用规则类可以复用、可以单元测试。</p>

<pre><code>class ValidPostSlug implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (preg_match('/^\d+$/', $value)) {
            $fail('网址别名不能是纯数字，否则会和文章 ID 冲突。');

            return;
        }

        if (in_array($value, ['admin', 'api', 'login'], true)) {
            $fail('这个网址别名是系统保留词，请换一个。');
        }
    }
}</code></pre>

<p>然后在规则数组里写 <code>new ValidPostSlug</code> 即可。规则类的好处是错误信息与判断逻辑放在一起，不会散落在控制器里。</p>

<h2>字段名与错误信息本地化</h2>

<p>默认错误提示里出现的是英文字段名，用户看不懂。用 <code>attributes()</code> 换成中文：</p>

<pre><code>public function attributes(): array
{
    return [
        'title' => '标题',
        'category_id' => '分类',
        'content' => '正文',
    ];
}</code></pre>

<p>需要整站统一时，把映射放到 <code>lang/zh_CN/validation.php</code> 的 <code>attributes</code> 里，不用每个 FormRequest 重复写。</p>

<h2>页面与 API 的错误格式</h2>

<p>同一个 FormRequest 同时服务页面与接口时，错误响应格式应该分开。Laravel 默认会根据请求头判断，但自定义格式更可控：</p>

<pre><code>protected function failedValidation(Validator $validator): void
{
    if ($this->expectsJson()) {
        throw new HttpResponseException(response()->json([
            'message' => '参数校验未通过',
            'errors' => $validator->errors(),
        ], 422));
    }

    parent::failedValidation($validator);
}</code></pre>

<p>这样前端拿到的永远是 <code>{ message, errors }</code> 结构，页面则继续走「回跳 + 闪存错误」的默认流程。</p>

<h2>前后端规则保持一致</h2>

<ul>
    <li>前端只做「即时反馈」，后端规则才是最终约束，不要只依赖前端；</li>
    <li>把长度、格式这类规则同步到前端提示文案里，避免用户提交后才看到错误；</li>
    <li>接口文档里写清必填项与取值范围，比让调用方猜要省很多沟通。</li>
</ul>

<p>处理用户粘贴的长文本时，先用站内的<a href="/tools/text">文本处理工具</a>去掉多余空行与首尾空格，能减少不少「长度超限」的误报。验证规则写好后，也建议为关键的规则类补几个单元测试。</p>

<h2>小结</h2>

<p>FormRequest 的价值不只是「少写几行」，而是把「什么样的输入是合法的」变成一处可读、可测、可复用的定义。规则一旦集中，排查「为什么这个请求被拒绝」就只需要看一个文件。</p>
HTML,
    ],
    [
        'title' => 'ThinkPHP 6 路由与中间件实践：从配置到项目落地',
        'slug' => 'thinkphp6-routing-middleware',
        'category' => 'backend',
        'tags' => 'ThinkPHP, 路由, 中间件, PHP',
        'excerpt' => 'ThinkPHP 6 的路由支持闭包、控制器与资源写法，中间件则分全局、应用与路由三层。本文按项目实际结构讲清三层中间件的注册方式、执行顺序，以及参数绑定与验证的常见坑。',
        'content' => <<<'HTML'
<p>ThinkPHP 6 的结构比 5.x 更接近现代框架：应用目录分离、容器与依赖注入更完整、路由文件独立。但从 5.x 迁过来的人常在「中间件到底注册在哪一层」上绕圈，这篇文章把这件事说清楚。</p>

<h2>先看目录结构</h2>

<ul>
    <li><code>app/</code>：控制器、模型、中间件；</li>
    <li><code>route/app.php</code>：路由定义；</li>
    <li><code>config/</code>：数据库、缓存、Session 等配置；</li>
    <li><code>public/index.php</code>：入口文件，只负责引导。</li>
</ul>

<p>多应用模式下还有 <code>app/admin/</code> 与 <code>app/api/</code> 这样的独立应用目录，各自有控制器与路由文件，互不干扰。</p>

<h2>路由的三种写法</h2>

<pre><code>use think\facade\Route;

// 闭包：只适合调试与极简接口
Route::get('ping', function () {
    return json(['pong' => true]);
});

// 控制器方法：推荐
Route::get('posts/:id', 'Post/read')->pattern(['id' => '\d+']);

// 分组 + 中间件
Route::group('admin', function () {
    Route::get('posts', 'admin.Post/index');
    Route::post('posts', 'admin.Post/save');
})->middleware('adminAuth');</code></pre>

<p>资源路由可以用 <code>Route::resource('posts', 'Post')</code>，它会一次生成七个动作。如果只需要部分动作，用 <code>->only([...])</code> 或 <code>->except([...])</code> 收窄，避免暴露不需要的接口。</p>

<h2>三层中间件</h2>

<p>中间件可以注册在三个位置，优先级从高到低：</p>

<ul>
    <li>全局：<code>app/middleware.php</code>，所有请求都会经过；</li>
    <li>应用：多应用模式下 <code>app/admin/middleware.php</code>，只对该应用生效；</li>
    <li>路由：定义路由时 <code>->middleware(...)</code>，最灵活。</li>
</ul>

<pre><code>namespace app\middleware;

use Closure;
use think\Request;
use think\Response;

class AdminAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! session('admin_id')) {
            return redirect('/admin/login');
        }

        return $next($request);
    }
}</code></pre>

<p>注册时可以用类名，也可以在 <code>app/middleware.php</code> 里起别名，路由中写别名更简洁。</p>

<h3>执行顺序</h3>

<p>请求按注册顺序进入，响应按相反顺序返回，和 Laravel 一样是洋葱模型。若一个中间件依赖 Session，必须排在 Session 初始化之后，否则 <code>session()</code> 永远取不到值。</p>

<h2>参数绑定与验证</h2>

<p>路由参数默认作为方法参数传入，类型会被自动转换。开启 <code>route.php</code> 里的严格模式后，参数类型不匹配会直接报错，比隐式转换更容易发现问题。</p>

<pre><code>public function read(int $id)
{
    $post = PostModel::findOrFail($id);

    return view('post/read', ['post' => $post]);
}</code></pre>

<p>表单验证推荐用验证器类而不是控制器里堆规则：</p>

<pre><code>$validate = Validate::rule([
    'title' => 'require|max:80',
    'content' => 'require|min:20',
])->message([
    'title.require' => '请填写标题',
]);

if (! $validate->check($data)) {
    return json(['message' => $validate->getError()], 422);
}</code></pre>

<h2>几个常见坑</h2>

<ul>
    <li>路由缓存后新增路由不生效：改完路由要重新生成缓存，开发环境直接关掉缓存；</li>
    <li>控制器命名空间写错：<code>'admin.Post/index'</code> 对应 <code>app\admin\controller\Post</code>，多一层目录就要多一层命名空间；</li>
    <li>中间件里直接 <code>return</code> 一个字符串，框架会当成响应体，但状态码是 200，鉴权失败时应显式返回 401 / 403；</li>
    <li>跨域预检请求被自定义中间件拦下，导致 OPTIONS 请求 500。</li>
</ul>

<h2>小结</h2>

<p>ThinkPHP 6 的路由与中间件机制并不复杂，真正容易出错的是「注册层级」与「执行顺序」。把鉴权、日志、跨域分别放到合适的层级，控制器就能保持轻薄。下一篇可以看<a href="/posts/thinkphp-model-relation-with">模型关联与预载入</a>，那是列表页性能的关键。</p>
HTML,
    ],
    [
        'title' => 'ThinkPHP 模型关联与预载入：列表页不再查爆数据库',
        'slug' => 'thinkphp-model-relation-with',
        'category' => 'backend',
        'tags' => 'ThinkPHP, 模型关联, 预载入, 性能优化',
        'excerpt' => 'ThinkPHP 的关联查询写起来很顺手，但循环里访问关联同样会产生 N+1。本文用 hasOne、hasMany、belongsTo 的实际例子，讲清 with 预载入、withCount 统计与嵌套预载入的用法。',
        'content' => <<<'HTML'
<p>列表页显示 30 篇文章，每篇带分类名和作者名，如果你在模板里直接 <code>{$post.category.name}</code>，数据库会收到 1 + 30 + 30 条查询。ThinkPHP 的关联查询同样需要预载入，只是写法和 Laravel 略有不同。</p>

<h2>定义关联</h2>

<pre><code>namespace app\model;

use think\Model;

class Post extends Model
{
    // 文章属于一个分类
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    // 文章属于一个作者
    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // 文章有多条评论
    public function comments()
    {
        return $this->hasMany(Comment::class, 'post_id');
    }
}</code></pre>

<p><code>belongsTo</code> 的外键在当前表（<code>category_id</code>），<code>hasMany</code> 的外键在关联表（<code>post_id</code>），方向弄反是最常见的错误。</p>

<h2>用 with 预载入</h2>

<pre><code>$posts = Post::with(['category', 'author'])
    ->where('status', 'published')
    ->order('published_at', 'desc')
    ->paginate(20);</code></pre>

<p>这样会先查文章，再用 <code>where id in (...)</code> 把分类与作者一次取回，SQL 从 41 条降到 3 条。模板里继续写 <code>{$post.category.name}</code> 即可，不需要改视图。</p>

<h3>只取需要的字段</h3>

<pre><code>Post::with([
    'category' => function ($query) {
        $query->field('id,name');
    },
])->paginate(20);</code></pre>

<p>注意字段里必须包含关联键（这里是 <code>id</code>），否则预载入匹配不上，表现为关联数据全是 <code>null</code>。</p>

<h2>统计数量用 withCount</h2>

<pre><code>$posts = Post::withCount('comments')->paginate(20);

// 模板中
// {$post.comments_count}</code></pre>

<p><code>withCount</code> 生成的是子查询，不会把评论数据全部读进内存。需要按评论数排序时直接用 <code>order('comments_count', 'desc')</code>。</p>

<h2>嵌套预载入</h2>

<pre><code>Post::with([
    'category',
    'comments' => function ($query) {
        $query->with('user')->limit(3);
    },
])->paginate(20);</code></pre>

<p>嵌套预载入适合「列表里显示最新三条评论」这类场景。但要注意 <code>limit</code> 在预载入里是全局限制，不是每个父模型三条；需要按父模型取固定条数时，改用关联查询或单独查询再分组。</p>

<h2>分页与关联的组合</h2>

<p>关联数据不会影响分页总数，<code>paginate</code> 仍然按主表统计。如果列表需要按关联表字段筛选（例如「有评论的文章」），用 <code>has</code> 或 <code>whereHas</code>，而不是取出数据后在 PHP 里过滤：</p>

<pre><code>Post::has('comments', '>=', 1)->paginate(20);</code></pre>

<p><code>whereHas</code> 会生成子查询，数据量大时要确认关联表的外键有索引，否则它会成为新的性能瓶颈。</p>

<h2>缓存与查询次数</h2>

<p>列表页这类高频查询可以在模型层做短缓存，键里带上页码、分类与排序条件。缓存时间不宜太长，否则作者改了文章标题，列表要等缓存过期才更新。</p>

<p>排查时最实用的办法是打开 SQL 日志，看一页请求到底发了几条 SQL。也可以把慢查询日志粘到<a href="/tools/text">文本处理工具</a>里，按耗时排序后再看具体语句。</p>

<h2>小结</h2>

<p>预载入的核心只有一句话：知道要用的关联，就一次性取回来。定义关联时把外键方向写对、字段裁剪时带上关联键、统计用 <code>withCount</code>，就能避免绝大多数列表页的数据库压力。想对比不同写法的执行计划，可以参考<a href="/posts/laravel-eloquent-n-plus-one">Eloquent N+1 优化</a>里的思路，两者本质相同。</p>
HTML,
    ],
    [
        'title' => 'ThinkPHP 缓存与 Session 上 Redis：配置、键设计与失效策略',
        'slug' => 'thinkphp-redis-cache-session',
        'category' => 'backend',
        'tags' => 'ThinkPHP, Redis, 缓存, Session',
        'excerpt' => '把缓存和 Session 放到 Redis 能明显减轻数据库压力，但键名混乱、缓存雪崩、Session 过期时间不一致也会带来新问题。本文给出 ThinkPHP 6 下的配置写法与可落地的键命名规范。',
        'content' => <<<'HTML'
<p>缓存不是「加个 <code>Cache::set</code> 就完事」。键怎么命名、什么时候失效、Redis 挂了业务还能不能跑，这些决定缓存是帮忙还是添乱。</p>

<h2>配置 Redis 连接</h2>

<pre><code>// config/cache.php
return [
    'default' => 'redis',
    'stores'  => [
        'redis' => [
            'type'       => 'redis',
            'host'       => env('REDIS_HOST', '127.0.0.1'),
            'port'       => env('REDIS_PORT', 6379),
            'password'   => env('REDIS_PASSWORD', ''),
            'select'     => 0,
            'prefix'     => 'app:',
            'expire'     => 3600,
            'persistent' => true,
        ],
    ],
];</code></pre>

<p><code>prefix</code> 很重要：同一台 Redis 往往被多个项目共用，没有前缀很容易与别的业务撞键。多环境共用时再加一层环境名，例如 <code>app:prod:</code>。</p>

<h2>常用 API 与 remember</h2>

<pre><code>use think\facade\Cache;

// 手动读写
Cache::set('post:hot', $list, 600);
$list = Cache::get('post:hot', []);

// 读不到时执行闭包并写入，最常用的写法
$list = Cache::remember('post:hot', function () {
    return Post::where('status', 'published')
        ->order('views', 'desc')
        ->limit(10)
        ->select()
        ->toArray();
}, 600);</code></pre>

<p><code>remember</code> 把「查询 + 写入」合成一步，减少忘记写缓存的概率。删除时用 <code>Cache::delete($key)</code>，不要用 <code>set($key, null)</code> —— 后者会让 <code>get</code> 返回 <code>null</code>，与「不存在」难以区分。</p>

<h2>键命名规范</h2>

<p>建议统一成「模块:对象:标识:维度」的形式，例如：</p>

<ul>
    <li><code>post:detail:1024</code>：文章详情；</li>
    <li><code>post:list:category-3:page-2</code>：分类列表第 2 页；</li>
    <li><code>user:profile:88</code>：用户资料；</li>
    <li><code>stat:visit:2026-10-21</code>：按天统计。</li>
</ul>

<p>好处是能用 <code>keys</code> 或扫描定位同模块的键，也方便在后台做「清空某模块缓存」。注意生产环境不要频繁使用 <code>keys *</code>，它会阻塞 Redis，改用固定前缀 + 维护一份键清单。</p>

<h2>穿透、击穿与雪崩</h2>

<ul>
    <li><strong>穿透</strong>：查询不存在的数据，缓存永远不命中。做法是缓存空值（短过期）或在入口做参数校验；</li>
    <li><strong>击穿</strong>：热点键过期瞬间大量请求打到数据库。做法是加互斥锁（<code>Cache::store('redis')->handler()</code> 用 <code>setnx</code>）或逻辑过期；</li>
    <li><strong>雪崩</strong>：大批键在同一时刻过期。做法是过期时间加随机抖动，例如 600 秒 + 0~120 秒随机。</li>
</ul>

<h2>Session 放 Redis</h2>

<pre><code>// config/session.php
return [
    'type'       => 'redis',
    'store'      => 'redis',
    'expire'     => 7200,
    'prefix'     => 'sess:',
];</code></pre>

<p>几个注意点：</p>

<ul>
    <li>Session 的过期时间要和前端登录态一致，否则会出现「页面还显示已登录，接口却返回未登录」；</li>
    <li>多台机器共享 Session 时必须用同一个 Redis 库与前缀；</li>
    <li>Redis 重启若未开启持久化，所有用户会被登出，做运维操作前先评估影响。</li>
</ul>

<h2>Redis 挂了怎么办</h2>

<p>缓存层不应成为单点。读取缓存失败时捕获异常并回退到数据库查询，同时打日志告警；写缓存失败则忽略，不要因为缓存写不进去导致业务失败。</p>

<pre><code>try {
    $data = Cache::get($key);
} catch (Throwable $e) {
    logger()->warning('缓存读取失败', ['key' => $key, 'error' => $e->getMessage()]);
    $data = null;
}</code></pre>

<h2>小结</h2>

<p>把 Redis 引入项目，收益来自「少查数据库」，风险来自「键管理」与「故障兜底」。键名规范、过期抖动、失败降级这三件事做到位，缓存才算可控。想看数据库层面的配套优化，可以接着读<a href="/posts/thinkphp-model-relation-with">模型关联与预载入</a>。</p>
HTML,
    ],
    [
        'title' => '不依赖框架的前端交互层：事件委托与模块化实践',
        'slug' => 'vanilla-js-event-delegation',
        'category' => 'frontend',
        'tags' => 'JavaScript, 事件委托, 模块化, 前端',
        'excerpt' => '没有 Vue 和 React 的项目，同样可以把交互写清楚。本文用事件委托统一处理动态元素、用幂等标记避免重复绑定，并给出小模块之间的自定义事件通信方式。',
        'content' => <<<'HTML'
<p>一个内容站点的交互通常不复杂：切标签、复制、下载、表单校验。为这些引入前端框架反而增加维护成本。用原生模块加上事件委托，几十行代码就能覆盖，还不用担心元素被重新渲染后事件丢失。</p>

<h2>为什么用事件委托</h2>

<p>直接给每个按钮绑事件，有两个问题：元素是动态插入时绑不上，列表很长时绑定次数过多。委托把监听放在父级（通常是 <code>document</code>），靠事件冒泡统一处理。</p>

<pre><code>document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-copy]');

    if (! button) {
        return;
    }

    copyText(button.dataset.copy);
});</code></pre>

<p><code>closest</code> 会从点击目标向上找最近的匹配元素，所以按钮内部的图标、文字被点到也能正确识别。这种写法对「后来才插入的节点」天然有效。</p>

<h2>幂等初始化</h2>

<p>模块可能被多次加载（例如页面局部刷新后重新执行脚本），重复绑定会让一次点击触发两次。用一个标记位解决：</p>

<pre><code>let bound = false;

export function initTabs() {
    if (bound) {
        return;
    }

    bound = true;

    document.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-tab]');

        if (! tab) {
            return;
        }

        switchTab(tab);
    });
}</code></pre>

<p>这类守卫在「一个页面加载多个模块」时尤其重要：每个模块只管自己的选择器，互不干扰。</p>

<h2>作用域要收窄</h2>

<p>委托在 <code>document</code> 上，最容易出的问题是「A 模块的点击影响了 B 模块的界面」。解决办法是给面板容器加标记，切换时只处理自己作用域内的元素：</p>

<pre><code>const container = tab.closest('[data-tool]') ?? document;

container.querySelectorAll('[data-panel]').forEach((panel) => {
    panel.classList.toggle('hidden', panel.dataset.panel !== tab.dataset.tab);
});</code></pre>

<p>先找最近的容器，找不到才退回 <code>document</code>。这样即使一个页面里有多个同类组件，也不会互相误伤。</p>

<h2>模块之间用自定义事件通信</h2>

<p>模块直接互相调用会形成依赖网。让模块只发事件、不关心谁在听，耦合成都会低很多：</p>

<pre><code>// 发送方
document.dispatchEvent(new CustomEvent('image:loaded', {
    detail: { width, height },
}));

// 接收方
document.addEventListener('image:loaded', (event) => {
    console.log(event.detail.width);
});</code></pre>

<p>事件名建议带命名空间（<code>模块:动作</code>），方便搜索与排查。传数据统一放在 <code>detail</code> 里，不要往事件对象上挂自定义属性。</p>

<h2>性能与可访问性</h2>

<ul>
    <li>滚动、<code>touchmove</code> 这类高频事件加 <code>{ passive: true }</code>，避免阻塞滚动；</li>
    <li>需要读取布局的计算放在 <code>requestAnimationFrame</code> 里，减少重复回流；</li>
    <li>用 <code>button</code> 而不是给 <code>div</code> 加点击事件，键盘与读屏才能正常使用；</li>
    <li>动态生成的内容补上 <code>aria-label</code>，图标按钮尤其需要。</li>
</ul>

<h2>小结</h2>

<p>原生交互层的核心是三条：委托统一入口、标记保证幂等、容器限定作用域。掌握之后，即使项目后来引入框架，这部分逻辑也能平移过去。想验证复制、编码这类小工具的行为，可以直接用站内的<a href="/tools/crypto">编码与哈希工具</a>对照结果。</p>
HTML,
    ],
    [
        'title' => 'CSS Grid 还是 Flexbox：按场景选对布局方案',
        'slug' => 'css-grid-vs-flexbox',
        'category' => 'frontend',
        'tags' => 'CSS, Grid, Flexbox, 响应式布局',
        'excerpt' => 'Flexbox 管一维排列，Grid 管二维网格，但真实页面常常两者混用。本文用卡片列表、左右分栏、粘性侧栏三个例子，说明怎么选、怎么组合，以及 auto-fit 与 minmax 的实用写法。',
        'content' => <<<'HTML'
<p>「Grid 还是 Flexbox」这个问题没有标准答案，但有判断依据：看你要控制的是一个方向，还是行列同时对齐。下面用三个最常见的布局场景说明。</p>

<h2>先分清一维与二维</h2>

<ul>
    <li><strong>一维</strong>：一行按钮、一个导航条、卡片内部的图标加文字。用 Flexbox；</li>
    <li><strong>二维</strong>：行列都要对齐，例如「左侧设置 + 右侧预览」「三列卡片、间距统一」。用 Grid；</li>
    <li>页面级骨架用 Grid，组件内部用 Flexbox，是最省心的组合。</li>
</ul>

<h2>Flexbox：一行之内怎么排</h2>

<p>导航、按钮组、列表项这类「沿一个方向排列」的场景，Flexbox 的 <code>justify-content</code> 与 <code>align-items</code> 已经够用。</p>

<pre><code>.toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
}

.toolbar .spacer {
    margin-left: auto; /* 把右侧操作推到最右 */
}</code></pre>

<p>用 <code>gap</code> 而不是给子元素加 <code>margin-right</code>，换行时不会多出多余的间距。<code>flex: 1</code> 让搜索框占满剩余空间，比写死宽度更适应窄屏。</p>

<h2>Grid：行列同时对齐</h2>

<p>卡片列表最典型。用 <code>auto-fit</code> 加 <code>minmax</code> 可以写出「不写媒体查询也能自适应」的网格：</p>

<pre><code>.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr));
    gap: 1.25rem;
}</code></pre>

<p><code>minmax(16rem, 1fr)</code> 表示每列最窄 16rem、剩余空间平均分配；容器放得下几列就排几列，放不下自动减少列数。相比固定 <code>grid-template-columns: 1fr 1fr 1fr</code> 再写三个断点，维护成本低很多。</p>

<h3>左右分栏与粘性侧栏</h3>

<pre><code>.layout {
    display: grid;
    gap: 2rem;
    grid-template-columns: minmax(0, 1fr);
}

@media (min-width: 1024px) {
    .layout {
        grid-template-columns: minmax(0, 1fr) 18rem;
    }
}</code></pre>

<p><code>minmax(0, 1fr)</code> 里的 <code>0</code> 很关键：默认的 <code>1fr</code> 会被内容撑开，长代码块或长链接会把右侧栏挤走。加上 <code>minmax(0, 1fr)</code> 才能让内容在自己的列里滚动或换行。</p>

<h2>两个常见误区</h2>

<ul>
    <li>用 Grid 做「一行三个等宽按钮」，然后在每个按钮内部又用 Grid 居中 —— 内部其实用 <code>display: flex; align-items: center; justify-content: center</code> 更直观；</li>
    <li>用 Flexbox 硬做二维网格，靠 <code>width: 33.33%</code> 加负边距凑间距。换成 Grid 加 <code>gap</code> 一行就够。</li>
</ul>

<h2>响应式的两种思路</h2>

<p>一种是「容器宽度决定列数」，用 <code>auto-fit</code>；另一种是「断点决定布局」，用媒体查询切换 <code>grid-template-areas</code>。前者适合卡片流，后者适合页面骨架。</p>

<pre><code>.page {
    display: grid;
    grid-template-areas:
        "header"
        "main"
        "aside";
}

@media (min-width: 1024px) {
    .page {
        grid-template-areas:
            "header header"
            "main aside";
        grid-template-columns: minmax(0, 1fr) 18rem;
    }
}</code></pre>

<p>用 <code>grid-template-areas</code> 的好处是布局在 CSS 里一眼能看懂，改顺序不用动 HTML。</p>

<h2>小结</h2>

<p>一句话选择法：只控制一个方向的间距与对齐，用 Flexbox；要同时控制行列，用 Grid；页面骨架用 Grid、局部组件用 Flexbox。真正决定可维护性的不是选哪个，而是统一 <code>gap</code> 与容器宽度，避免每个组件各写一套边距。布局改完记得在窄屏实测，图片与字体的加载优化可以接着看<a href="/posts/frontend-performance-crp">前端性能清单</a>。</p>
HTML,
    ],
    [
        'title' => '前端性能优化清单：图片、字体与关键渲染路径',
        'slug' => 'frontend-performance-crp',
        'category' => 'frontend',
        'tags' => '前端性能, 图片优化, 字体, Core Web Vitals',
        'excerpt' => '首屏慢往往不是 JS 太重，而是图片太大、字体阻塞渲染。本文按「先测量、再优化」的顺序，给出图片格式与尺寸、font-display、关键 CSS 与布局稳定性的具体做法。',
        'content' => <<<'HTML'
<p>性能优化最容易犯的错是先改代码再看效果。正确顺序是：先量出 LCP、CLS、INP，再针对最大的那项动手。多数内容站点的瓶颈在图片与字体，而不是框架。</p>

<h2>先量化</h2>

<p>Chrome DevTools 的 Performance 面板能看主线程与渲染时间，Lighthouse 给出评分与建议。线上更推荐用 <code>PerformanceObserver</code> 采集真实用户数据：</p>

<pre><code>new PerformanceObserver((list) => {
    for (const entry of list.getEntries()) {
        // 上报最大的内容绘制时间
        report('lcp', entry.startTime);
    }
}).observe({ type: 'largest-contentful-paint', buffered: true });</code></pre>

<p>没有真实数据的优化都是猜。先确认是「首屏图太大」还是「字体阻塞」，再决定改哪里。</p>

<h2>图片：格式、尺寸与优先级</h2>

<ul>
    <li>照片用 WebP 或 AVIF，体积通常比 JPEG 小 25%～50%；</li>
    <li>按实际展示尺寸输出，不要用 3000px 原图缩到 300px；</li>
    <li>首屏图加 <code>fetchpriority="high"</code>，折叠以下的图加 <code>loading="lazy"</code>；</li>
    <li>给图片写死 <code>width</code> / <code>height</code> 或 <code>aspect-ratio</code>，避免加载后跳版。</li>
</ul>

<pre><code>&lt;img src="/img/cover.webp" alt="封面"
     width="1200" height="630"
     fetchpriority="high" decoding="async"&gt;</code></pre>

<p>需要批量转换格式或压缩时，用站内的<a href="/tools/image">图片处理工具</a>可以一次完成压缩、裁剪与转 WebP，不必为几张图单独装环境。</p>

<h2>字体：别让文字等字体</h2>

<pre><code>@font-face {
    font-family: "Site Sans";
    src: url("/fonts/site-sans.woff2") format("woff2");
    font-display: swap;
    unicode-range: U+4E00-9FFF;
}</code></pre>

<ul>
    <li>用 <code>woff2</code>，不要同时加载多个格式；</li>
    <li><code>font-display: swap</code> 让文字先用系统字体显示，避免白屏；</li>
    <li>中文字体体积大，做子集化（只保留常用字）或直接使用系统字体；</li>
    <li>关键字体可 <code>preload</code>，但只限一个文件，多了反而抢占带宽。</li>
</ul>

<h2>关键渲染路径</h2>

<p>浏览器要先拿到 HTML、解析出 CSS，才能绘制首屏。阻塞渲染的资源越少，首屏越快。</p>

<ul>
    <li>首屏必需的 CSS 内联到 <code>head</code>，其余样式异步加载；</li>
    <li>脚本加 <code>defer</code>，不要放在 <code>head</code> 里同步执行；</li>
    <li>减少第三方脚本，统计与客服组件的加载时机放到首屏之后；</li>
    <li>用 <code>preconnect</code> 提前建立关键域名连接，例如字体或 CDN 域名。</li>
</ul>

<h2>布局稳定性（CLS）</h2>

<p>图片没写尺寸、广告位动态插入、字体切换导致行高变化，都会让内容「跳一下」。做法很直接：给所有媒体元素预留空间，动态内容用固定高度的占位容器。</p>

<pre><code>.media {
    aspect-ratio: 16 / 9;
    background: #f1f5f9;
}</code></pre>

<h2>一份可执行的检查清单</h2>

<ul>
    <li>首屏最大的图是否已压缩并转 WebP；</li>
    <li>是否只加载了首屏需要的字体与图标；</li>
    <li>JS 是否都用了 <code>defer</code> 或 <code>type="module"</code>；</li>
    <li>图片、iframe 是否都有尺寸或占位；</li>
    <li>是否清理了未使用的 CSS 与依赖；</li>
    <li>是否在 4G 网络下实测过一次首屏。</li>
</ul>

<h2>小结</h2>

<p>性能优化是「测量 → 改一项 → 再测量」的循环，不是一次性把所有手段堆上去。内容站点优先解决图片与字体，通常就能拿到大部分收益。布局层面的调整可以参考<a href="/posts/css-grid-vs-flexbox">Grid 与 Flexbox 的选型</a>，两者一起看，页面会又快又稳。</p>
HTML,
    ],
    [
        'title' => 'Git 分支策略：Git Flow 与 GitHub Flow 怎么选',
        'slug' => 'git-branch-strategy-trunk-based',
        'category' => 'git',
        'tags' => 'Git, 分支策略, 团队协作, 发布管理',
        'excerpt' => '分支模型没有绝对优劣，它只是把团队的发布节奏写进了版本库。本文对比 Git Flow、GitHub Flow 与主干开发在发布频率、并行版本与回滚成本上的差异，并给出分支命名、保护规则与合并方式的具体配置。',
        'content' => <<<'HTML'
<p>团队里关于分支的讨论通常停在「Git Flow 更正规」和「GitHub Flow 更快」这两句话上，但分支模型并不存在通用最优解，它只是把团队的发布节奏写进了版本库。先看三个决定因素，再谈选型。</p>

<h2>先看三个决定因素</h2>

<ul>
    <li><strong>发布频率</strong>：一天多次上线，和一季度一次大版本，需要的分支结构完全不同；</li>
    <li><strong>并行版本数</strong>：是否需要同时维护 1.x 与 2.x，甚至给客户单独出补丁；</li>
    <li><strong>回滚要求</strong>：出问题时要能整包回退到上一个 tag，还是关掉一个开关就行。</li>
</ul>

<h2>Git Flow：为多版本并行而生</h2>

<p>它把分支生命周期拆成五类：main 常驻生产、develop 集成日常提交、feature 承载单个需求、release 冻结待发布内容、hotfix 用于线上急救。分支名带上需求号，方便和看板互相追溯：</p>

<pre><code>git switch -c feature/1024-order-export develop
git switch -c release/2.3.0 develop
git switch -c hotfix/login-timeout main</code></pre>

<p>代价是分支数量多、合并路径长。release 冻结期间在 main 上修的 bug，必须再合回 develop，一旦纪律松散就会出现「develop 与 main 内容不一致」的经典问题。它适合有明确版本号、需要长期维护多个版本的产品。</p>

<h2>GitHub Flow：一条 main 加短分支</h2>

<p>规则只有两条：main 始终可发布；所有改动走短分支加 Pull Request，合并即部署。分支存活时间以小时计，冲突面积小。代价是对自动化测试要求高——没有 CI 与灰度，合并就等于上线。</p>

<pre><code>git switch -c fix/cart-total main
git fetch origin
git rebase origin/main
git push -u origin fix/cart-total</code></pre>

<h2>主干开发：把分支压到最短</h2>

<p>主干开发（Trunk Based Development）进一步要求所有人直接向 main 提交小颗粒改动，未完成的功能用特性开关（feature flag）隐藏，而不是长期留在分支上。它对工程能力要求最高，但也是持续交付团队常见的最终形态。</p>

<blockquote><p>判断分支模型是否合适，只看一个指标：一个改动从提交到上线平均需要多久。超过两天的，多半是流程而不是代码在拖后腿。</p></blockquote>

<h2>绕不开的保护规则</h2>

<ul>
    <li>main 与 release 设为保护分支，禁止直接 push；</li>
    <li>合并前必须通过 CI、至少一个 review，并要求分支与目标分支已同步；</li>
    <li>发布用 tag 标记，不要依赖「记住某个 commit」，回滚时才有明确锚点；</li>
    <li>合入长期分支时用 <code>--no-ff</code> 或 squash，避免历史被切成碎片。</li>
</ul>

<h2>小结</h2>

<p>小团队、单版本、每日发布，直接用 GitHub Flow；多版本并行、有客户定制分支，才值得引入 Git Flow；等 CI 足够稳、回滚靠开关而不是靠 revert 时，再迁移到主干开发。合并方式本身的细节，可以接着看<a href="/posts/git-rebase-vs-merge">rebase 与 merge 的区别</a>。</p>
HTML,
    ],
    [
        'title' => 'git rebase 还是 merge：提交历史、冲突处理与误操作救援',
        'slug' => 'git-rebase-vs-merge',
        'category' => 'git',
        'tags' => 'Git, rebase, 合并冲突, 版本管理',
        'excerpt' => '两种合并方式的差别不在于历史好不好看，而在于冲突在什么时候解决、分叉要不要保留。本文用具体命令说明 squash、交互式 rebase 与 force-with-lease 的安全用法，并给出用 reflog 救回误删提交的完整流程。',
        'content' => <<<'HTML'
<p>「rebase 让历史更干净」只说对了一半。真正需要判断的是：这次合并要不要保留「这些提交是并行开发的」这一事实。答案不同，命令就不同。</p>

<h2>merge 保留分叉，rebase 重写线性</h2>

<pre><code>git switch main
git merge --no-ff feature/cart</code></pre>

<p><code>--no-ff</code> 强制生成合并提交，即使可以快进。长期分支通常这样合并，因为合并点本身就是「这个需求何时进入 main」的记录。</p>

<pre><code>git switch feature/cart
git rebase main</code></pre>

<p>rebase 的做法是把 feature 上的提交逐个「摘下来」，在 main 的新位置重新提交一遍。内容相同，但 commit hash 全部改变——这一点是所有事故的根源。</p>

<h2>冲突处理：merge 一次，rebase 可能多次</h2>

<p>merge 的冲突只在合并那一次解决；rebase 因为逐个重放提交，同一个文件的冲突可能在多个提交里反复出现。处理流程固定为三步：</p>

<pre><code>git add src/Cart.php
git rebase --continue

git rebase --abort</code></pre>

<p>如果只是想把分支压成一个提交再合并，交互式 rebase 更省事：<code>git rebase -i main</code>，把除第一条外的 <code>pick</code> 改成 <code>squash</code>，在编辑器里重写提交信息即可。</p>

<h2>唯一不能违反的规则</h2>

<blockquote><p>已经被别人拉取过的提交不要 rebase。重写公共历史会让所有人的本地分支与远端分叉，随后的 push 会互相覆盖。</p></blockquote>

<p>只在自己的功能分支上 rebase 是安全的。判断标准很简单：这条分支只有你在用，就随便改；只要有人基于它开发，就改用 merge。</p>

<h2>push 被拒绝时不要用 -f</h2>

<pre><code>git push --force
git push --force-with-lease</code></pre>

<p>前者可能覆盖别人刚推上来的提交；后者会检查远端分支是否仍指向上次 fetch 到的提交，别人推过新内容就直接拒绝。养成只用 <code>--force-with-lease</code> 的习惯，能避免绝大多数「同事的代码不见了」。</p>

<h2>误操作救援：reflog</h2>

<p>rebase 做错、分支被 reset 掉，几乎都能救回来，因为 Git 不会立刻删除提交对象：</p>

<pre><code>git reflog
git switch -c rescue HEAD@{6}</code></pre>

<p>先拉一个新分支再检查内容，确认无误后再决定是否移动原分支，比直接 reset 上去安全得多。默认 90 天后记录才会被清理，短时间内的误操作都还有救。</p>

<h2>小结</h2>

<p>日常开发用 rebase 同步主干、保持功能分支线性；合并进长期分支时用 merge 留下记录；已经推送过的分支只用 force-with-lease。分支怎么划分，可以配合<a href="/posts/git-branch-strategy-trunk-based">分支策略选型</a>一起看。</p>
HTML,
    ],
    [
        'title' => 'Vue 3 Composition API：ref、reactive 与副作用',
        'slug' => 'vue3-composition-api-boundary',
        'category' => 'vue',
        'tags' => 'Vue, Composition API, 组合函数, 前端工程',
        'excerpt' => 'Composition API 让逻辑可以按功能抽成组合函数，但 ref 与 reactive 混用、watch 清理不彻底、跨组件共享状态随意放置，都会带来隐性 bug。本文用一个轮询组合函数说明状态该放哪一层、副作用何时必须清理。',
        'content' => <<<'HTML'
<p>Options API 的问题是「一个功能的代码散落在 data、computed、watch、methods 四个地方」；Composition API 把同一功能的代码收进一个函数。收益是真的，但前提是状态与副作用的边界划清楚，否则只是把分散变成了混乱。</p>

<h2>ref 与 reactive 怎么选</h2>

<p>结论先给：默认用 <code>ref</code>。它能装任意类型，解构不丢响应性，传递时也不会因为「换了个对象」而断开追踪。</p>

<pre><code>import { ref, reactive } from 'vue';

const keyword = ref('');
const filter = reactive({ status: 'paid', page: 1 });

Object.assign(filter, { status: 'refunded', page: 1 });</code></pre>

<p><code>reactive</code> 适合字段固定、成组使用的表单对象；一旦需要整体替换（例如从接口拉回一份新配置），就该用 <code>ref</code>。注意 <code>reactive</code> 对象解构出来的字段会失去响应性，必须配合 <code>toRefs</code>。</p>

<h2>组合函数：只暴露必要的状态</h2>

<pre><code>import { ref, onScopeDispose } from 'vue';

export function usePolling(fetcher, interval = 5000) {
    const data = ref(null);
    const loading = ref(false);
    let timer = null;

    async function tick() {
        loading.value = true;
        try {
            data.value = await fetcher();
        } finally {
            loading.value = false;
        }
    }

    tick();
    timer = setInterval(tick, interval);
    onScopeDispose(() => clearInterval(timer));

    return { data, loading, refresh: tick };
}</code></pre>

<p>三点值得注意：返回值用对象而不是数组，调用方按需解构；定时器句柄用普通 <code>let</code> 保存，它不需要被追踪；清理逻辑挂在 <code>onScopeDispose</code> 上，组件卸载或 effect scope 销毁时都会执行，比 <code>onUnmounted</code> 的适用范围更广。</p>

<h2>watch 与 watchEffect 的取舍</h2>

<ul>
    <li>需要旧值、需要控制触发时机（<code>flush: 'post'</code>）、需要精确指定来源时，用 <code>watch</code>；</li>
    <li>依赖是动态收集的、只是「跟着跑一次」，用 <code>watchEffect</code> 更短；</li>
    <li>由用户操作触发的一次性请求，不要放进 watch，写在事件处理函数里。</li>
</ul>

<pre><code>watch(keyword, async (value, oldValue, onCleanup) => {
    const controller = new AbortController();
    onCleanup(() => controller.abort());

    results.value = await search(value, { signal: controller.signal });
});</code></pre>

<p>上面的 <code>onCleanup</code> 是关键：输入变化很快时，上一次请求会被中止，避免旧结果覆盖新结果。分页参数这种「两个状态都变化才请求」的场景，写成 <code>watch([page, size], ...)</code> 更直观。</p>

<h2>跨组件共享状态</h2>

<p>不需要为了一个主题开关装 Pinia。把状态放在模块作用域，导出一个组合函数就够了：</p>

<pre><code>import { ref, readonly } from 'vue';

const dark = ref(false);

export function useTheme() {
    const toggle = () => { dark.value = !dark.value; };

    return { dark: readonly(dark), toggle };
}</code></pre>

<p>模块级 <code>ref</code> 天然是单例，<code>readonly</code> 防止外部直接改值。涉及服务端数据缓存、跨页面持久化时再引入 Pinia，别让简单问题变复杂。</p>

<h2>小结</h2>

<p>状态尽量靠近使用它的组件，组合函数只做「把同一件事的代码收在一起」，不承担全局状态职责。渲染层面的性能问题属于另一类，见<a href="/posts/vue3-render-performance">Vue 3 渲染卡顿排查</a>。</p>
HTML,
    ],
    [
        'title' => 'Vue 3 渲染卡顿排查：key 的使用、大列表与响应式开销',
        'slug' => 'vue3-render-performance',
        'category' => 'vue',
        'tags' => 'Vue, 性能优化, 虚拟列表, 渲染',
        'excerpt' => '页面卡不一定是 Vue 慢，多数是列表 key 写错、把大对象塞进响应式、或者在一个 computed 里做了太多计算。本文按「先定位再优化」的顺序，给出 DevTools 排查步骤与四个高频改法。',
        'content' => <<<'HTML'
<p>「Vue 3 比 Vue 2 快」是框架层面的结论，业务代码里的卡顿通常另有原因。排查顺序应该是：先确认是渲染、计算还是网络，再动手改。</p>

<h2>第一步：确认卡在哪个阶段</h2>

<ul>
    <li>Performance 面板录制一次交互，看主线程是长任务（JS 执行）还是大面积 Recalculate Style；</li>
    <li>Vue DevTools 的 Performance 页看组件渲染耗时，找出最贵的那一个；</li>
    <li>卡顿与滚动强相关时，问题多在列表项数量与图片解码，而不是响应式系统。</li>
</ul>

<h2>key 用 index，等于让 diff 失效</h2>

<pre><code>&lt;li v-for="(item, index) in list" :key="index"&gt;{{ item.name }}&lt;/li&gt;</code></pre>

<p>在列表头部插入或删除元素时，index 会整体错位，Vue 只能复用「错误的节点」再逐个更新内容，输入框光标、复选框状态都会串到相邻行。换成业务唯一 id，diff 才能精确复用：</p>

<pre><code>&lt;li v-for="item in list" :key="item.id"&gt;{{ item.name }}&lt;/li&gt;</code></pre>

<h2>不要把大对象变成响应式</h2>

<p>响应式的成本与对象规模成正比：每个属性都要递归代理，读取时还要收集依赖。接口返回的几千行表格数据、地图坐标、图表配置，如果只需要整体替换，用 <code>shallowRef</code>：</p>

<pre><code>import { shallowRef, triggerRef } from 'vue';

const rows = shallowRef([]);

rows.value = await fetchRows();

rows.value.push(row);
triggerRef(rows);</code></pre>

<p>同理，只关心第一层字段的对象用 <code>shallowReactive</code>。原则是：只有会驱动视图变化的字段才值得响应式。</p>

<h2>计算属性别做重活</h2>

<p><code>computed</code> 有缓存，但依赖一变就整体重算。把「过滤 + 排序 + 统计」塞进一个 computed，用户每输入一个字都会全量跑一遍：</p>

<pre><code>const filtered = computed(() => rows.value.filter(match));
const sorted = computed(() => [...filtered.value].sort(byDate));
const total = computed(() => sorted.value.reduce(sum, 0));</code></pre>

<p>拆成多个小的 computed 按需组合，或者把重活移出渲染路径（防抖后再算、交给 Web Worker）。另外不要在模板里调用方法做计算：模板每次重渲染都会重新执行，而 computed 只在依赖变化时执行。</p>

<h2>v-if 与 v-show：按切换频率选</h2>

<ul>
    <li>切换频繁、结构简单：用 <code>v-show</code>，只改 display；</li>
    <li>初始不需要渲染、切换不频繁：用 <code>v-if</code>，省掉创建与销毁的成本；</li>
    <li>列表里同时用 <code>v-for</code> 与 <code>v-if</code>，先把数据过滤好再循环，而不是在模板里逐项判断。</li>
</ul>

<h2>长列表：分页或虚拟滚动</h2>

<p>一次渲染两千行 DOM，无论框架多快都会卡。优先分页或「加载更多」；确实需要无限滚动时用虚拟列表，只渲染可视区域内的若干行。再配合图片 <code>loading="lazy"</code> 与固定高度占位，滚动会稳定很多。</p>

<h2>小结</h2>

<p>先用工具定位，再按「key 是否正确 → 数据是否过度响应式 → 计算是否重复 → DOM 是否过多」的顺序逐项排查，通常改一两处就能看到明显差别。数据侧的列表优化（避免一条条查库）见<a href="/posts/laravel-eloquent-n-plus-one">Eloquent 的 N+1 问题</a>。</p>
HTML,
    ],
    [
        'title' => 'React useEffect 依赖数组与闭包陷阱',
        'slug' => 'react-hooks-dependency-array',
        'category' => 'react',
        'tags' => 'React, Hooks, useEffect, 闭包',
        'excerpt' => 'useEffect 的 bug 大多来自「回调捕获了旧值」，而不是依赖数组写少了。本文用定时器、请求竞态与函数依赖三个例子说明依赖数组的判定方法，并给出清理函数与 useCallback 的稳定写法。',
        'content' => <<<'HTML'
<p>依赖数组不是「想让 effect 什么时候跑」的开关，而是「这个 effect 用到了哪些外部值」的声明。理解这一点，大部分 useEffect 的坑会自己消失。</p>

<h2>闭包捕获的是渲染时的值</h2>

<pre><code>function Counter() {
    const [count, setCount] = useState(0);

    useEffect(() => {
        const timer = setInterval(() => {
            setCount(count + 1);
        }, 1000);

        return () => clearInterval(timer);
    }, []);
}</code></pre>

<p>空依赖让 effect 只在挂载时执行一次，回调里读到的 <code>count</code> 就永远是首次渲染的值。修法有两种，取决于语义：</p>

<pre><code>setCount(c => c + 1);

useEffect(() => {
    const timer = setInterval(() => setCount(count + 1), 1000);

    return () => clearInterval(timer);
}, [count]);</code></pre>

<p>第一种用函数式更新，直接从源头消除依赖；第二种补全依赖，代价是每秒重建一次定时器，通常不是想要的效果。优先选能消除依赖的写法，而不是把依赖补全了事。</p>

<h2>请求竞态：清理函数比依赖更重要</h2>

<pre><code>useEffect(() => {
    let cancelled = false;

    fetch(`/api/posts?q=${keyword}`)
        .then(res => res.json())
        .then(data => {
            if (!cancelled) setPosts(data);
        });

    return () => { cancelled = true; };
}, [keyword]);</code></pre>

<p>输入变化很快时，先发出的请求可能后返回，把旧结果盖在新结果上。<code>cancelled</code> 标记或 <code>AbortController</code> 都能解决，清理函数就是 React 为此提供的钩子。</p>

<h2>依赖里的函数与对象</h2>

<p>每次渲染都会创建新的函数与对象，直接放进依赖会让 effect 每次都执行。两种处理：把函数移到组件外，或用 <code>useCallback</code> 固定引用。</p>

<pre><code>const load = useCallback(() => {
    return fetch(`/api/posts/${id}`).then(res => res.json());
}, [id]);

useEffect(() => {
    load().then(setPost);
}, [load]);</code></pre>

<blockquote><p>依赖数组里出现「不是 state 也不是 props 的值」，通常说明这个值应该在渲染时算出来，而不是在 effect 里读。</p></blockquote>

<h2>不需要 effect 的场景</h2>

<ul>
    <li>由用户点击触发的请求：写在事件处理函数里；</li>
    <li>根据 props 计算的派生数据：直接在渲染时算，或用 <code>useMemo</code>；</li>
    <li>props 变化时重置组件状态：给组件加 <code>key</code>，让 React 直接重建。</li>
</ul>

<h2>开发模式下 effect 执行两次</h2>

<p>StrictMode 会刻意「挂载 → 卸载 → 再挂载」，用来暴露清理不干净的问题。看到接口被请求两次不要急着关 StrictMode，先确认清理函数是否真的撤销了订阅与请求；生产构建不会双执行。</p>

<h2>小结</h2>

<p>写法优先级：能消除依赖就消除 → 必须依赖就用函数式更新或 useCallback 固定引用 → 一定要清理。重渲染本身的优化思路见<a href="/posts/react-rerender-optimization">React 重渲染优化</a>。</p>
HTML,
    ],
    [
        'title' => 'React 重渲染优化：memo、useMemo 与「状态下放」的优先级',
        'slug' => 'react-rerender-optimization',
        'category' => 'react',
        'tags' => 'React, 性能优化, 重渲染, 组件设计',
        'excerpt' => '重渲染本身不是问题，被无关状态反复带动重渲染才是。本文给出用 Profiler 定位高开销组件的方法，并按收益从高到低排列状态下放、children 传递、memo 与 useMemo 的使用条件。',
        'content' => <<<'HTML'
<p>React 的默认行为是「状态变化 → 组件及其子树重渲染」。重渲染本身很便宜，贵的是渲染过程中做的计算与 DOM 操作。所以优化的第一步不是加 memo，而是找出真正贵的地方。</p>

<h2>先定位，再优化</h2>

<ul>
    <li>打开 React DevTools 的 Profiler，录制一次交互；</li>
    <li>在 flamegraph 里找耗时最高的组件，看「为什么渲染」一栏的触发源；</li>
    <li>只有确认某个组件被无关状态反复带动，才值得做隔离。</li>
</ul>

<p>没有测量就加 memo，最常见的结局是依赖数组写了一堆，界面依旧卡。</p>

<h2>收益最高：把状态放到真正需要它的地方</h2>

<pre><code>function Page() {
    const [keyword, setKeyword] = useState('');

    return (
        &lt;&gt;
            &lt;SearchInput value={keyword} onChange={setKeyword} /&gt;
            &lt;ExpensiveTable /&gt;
        &lt;/&gt;
    );
}</code></pre>

<p>输入框的每次按键都会让 <code>Page</code> 重渲染，连带整张表格。把 <code>keyword</code> 移进 <code>SearchInput</code> 内部，只在提交时回调出去，父组件状态不变，表格就不会被带动。这类「状态下放」几乎不需要额外 API，收益却最大。</p>

<h2>次高：把子树作为 children 传入</h2>

<pre><code>function Layout({ children }) {
    const [collapsed, setCollapsed] = useState(false);

    return (
        &lt;div className={collapsed ? 'w-16' : 'w-64'}&gt;
            &lt;Sidebar onToggle={() =&gt; setCollapsed(c =&gt; !c)} /&gt;
            {children}
        &lt;/div&gt;
    );
}</code></pre>

<p><code>children</code> 是父组件渲染时创建好的元素对象，<code>Layout</code> 自身状态变化不会重新创建它，React 会直接复用。侧边栏这类「只切换自己 UI」的容器组件特别适合这种写法。</p>

<h2>再考虑 memo</h2>

<pre><code>const Row = memo(function Row({ item, onSelect }) {
    return &lt;tr onClick={() =&gt; onSelect(item.id)}&gt;{item.name}&lt;/tr&gt;;
});</code></pre>

<p><code>memo</code> 做的是浅比较，两个前提必须满足：props 真的没变，且比较成本低于渲染成本。最常见的失效原因是父组件每次都传新对象或新函数，此时要么用 <code>useCallback</code> / <code>useMemo</code> 固定引用，要么把回调改到子组件内部处理。</p>

<pre><code>const handleSelect = useCallback((id) =&gt; setSelected(id), []);
const options = useMemo(() =&gt; buildOptions(raw), [raw]);</code></pre>

<h2>useMemo 不是默认选项</h2>

<p>它自身要保存依赖、做比较，对简单计算反而是负担。判断标准：计算量明显（大数组排序、复杂格式化、递归）或结果作为依赖被别的 Hook 使用，才值得包。<code>useMemo</code> 也不保证一定缓存，只能当性能提示，不要用它承担正确性。</p>

<h2>列表：key 与组件粒度</h2>

<p>用稳定 id 作 key；列表项组件尽量小，把「只有某一项会变」的状态留在项内部。整表重排时 key 变化会让 React 重建 DOM，代价远高于一次重渲染。</p>

<h2>小结</h2>

<p>优化顺序：状态下放 → children 组合 → memo 隔离 → useMemo 缓存计算。反过来做，往往得到一堆依赖数组却看不到提升。Hooks 依赖本身的问题见<a href="/posts/react-hooks-dependency-array">依赖数组与闭包陷阱</a>。</p>
HTML,
    ],
    [
        'title' => 'MySQL 索引设计：最左前缀、覆盖索引与 EXPLAIN 的正确读法',
        'slug' => 'mysql-index-leftmost-covering',
        'category' => 'database',
        'tags' => 'MySQL, 索引, EXPLAIN, SQL 优化',
        'excerpt' => '索引不是「加得越多越快」。本文从联合索引的排序结构讲清最左前缀与范围条件中断，用 EXPLAIN 的 type、key、rows、Extra 四列判断索引是否真的生效，并列出索引失效的常见写法。',
        'content' => <<<'HTML'
<p>大部分「加了索引还是慢」的问题，都能用 <code>EXPLAIN</code> 在十秒内判断出来：要么索引没用上，要么用上了但回表次数太多。</p>

<h2>联合索引的顺序就是筛选顺序</h2>

<pre><code>ALTER TABLE orders
    ADD INDEX idx_user_status_created (user_id, status, created_at);</code></pre>

<p>B+ 树先按 <code>user_id</code> 排序，相同再按 <code>status</code>，最后按 <code>created_at</code>。所以查询条件必须从最左列开始连续匹配，这就是最左前缀原则：</p>

<ul>
    <li><code>where user_id = 1</code>：能用；</li>
    <li><code>where user_id = 1 and status = 'paid'</code>：能用，走两列；</li>
    <li><code>where status = 'paid'</code>：用不上，跳过第一列等于放弃排序；</li>
    <li><code>where user_id = 1 and created_at &gt; '2026-01-01'</code>：只有 user_id 参与定位，created_at 无法继续用于缩小范围。</li>
</ul>

<p>范围条件之后的列会失去定位能力（仍可用于覆盖索引取值），所以设计时等值条件放前面，范围条件放最后。</p>

<h2>EXPLAIN 只看四列就够</h2>

<pre><code>EXPLAIN SELECT id, total
FROM orders
WHERE user_id = 42 AND status = 'paid'
ORDER BY created_at DESC
LIMIT 20;</code></pre>

<ul>
    <li><code>type</code>：<code>const</code>、<code>eq_ref</code>、<code>ref</code>、<code>range</code> 可接受，出现 <code>ALL</code> 就是全表扫描；</li>
    <li><code>key</code>：实际使用的索引，为空说明没走索引；</li>
    <li><code>rows</code>：预估扫描行数，与结果集相差很大说明选择性差；</li>
    <li><code>Extra</code>：出现 <code>Using filesort</code> 或 <code>Using temporary</code> 要重点看，<code>Using index</code> 表示用上了覆盖索引。</li>
</ul>

<h2>覆盖索引：不回表才是真的快</h2>

<p>二级索引的叶子节点存的是主键，查其他列必须回主键索引再取一次，这叫回表。如果查询需要的列都在索引里，就能直接从索引返回：</p>

<pre><code>SELECT user_id, status, created_at
FROM orders
WHERE user_id = 42;</code></pre>

<p>列表页常见的「先用索引查 id，再用主键批量取详情」也是同一思路：一次索引扫描拿到 20 个主键，再按主键范围查询，避免逐条回表。</p>

<h2>索引失效的几种典型写法</h2>

<ul>
    <li>在索引列上做函数或运算：<code>where date(created_at) = '2026-10-01'</code>，改成范围比较；</li>
    <li>隐式类型转换：字符串列与数字比较，索引直接失效；</li>
    <li>前导模糊匹配：<code>like '%keyword'</code>，考虑全文索引或搜索引擎；</li>
    <li><code>or</code> 连接了未建索引的列，优化器可能直接放弃索引。</li>
</ul>

<h2>索引不是越多越好</h2>

<p>每个索引都要在写入时维护，还要占用缓冲池。实践判断：单表索引控制在 5 个以内，联合索引优先于大量单列索引，低选择性字段（性别、状态）不要单独建索引。上线前用接近真实的数据量跑一次 <code>EXPLAIN</code>，比在开发库上凭数据量猜可靠得多。</p>

<h2>小结</h2>

<p>索引设计服务于具体查询：确定 where 与 order by 的列 → 等值在前、范围在后 → 用 EXPLAIN 验证 type 与 Extra。查询条数层面的问题（N+1）见<a href="/posts/laravel-eloquent-n-plus-one">Eloquent 的 N+1 优化</a>，锁相关排查见<a href="/posts/mysql-slow-query-lock-wait">慢查询与锁等待</a>。</p>
HTML,
    ],
    [
        'title' => 'MySQL 慢查询与锁等待：从慢日志定位到行锁排查',
        'slug' => 'mysql-slow-query-lock-wait',
        'category' => 'database',
        'tags' => 'MySQL, 慢查询, 事务, 锁',
        'excerpt' => '接口变慢有两种完全不同的原因：SQL 本身扫了太多行，或者事务在等锁。本文给出慢日志的开启方式、EXPLAIN ANALYZE 的读法，以及用 information_schema 定位阻塞源与死锁的完整步骤。',
        'content' => <<<'HTML'
<p>线上「偶发变慢」的报告里，SQL 扫太多行和锁等待各占一半。两者排查路径完全不同，先分清再动手。</p>

<h2>先把慢查询记下来</h2>

<pre><code>SET GLOBAL slow_query_log = ON;
SET GLOBAL long_query_time = 1;
SET GLOBAL log_queries_not_using_indexes = ON;</code></pre>

<p>这些是运行时参数，重启失效；要长期生效写进配置文件。日志量大时用 <code>pt-query-digest</code> 聚合，按总耗时排序，比逐条看有效得多：</p>

<pre><code>pt-query-digest /var/log/mysql/slow.log | head -50</code></pre>

<p>关注三类 SQL：总耗时占比最高的、执行次数异常多的、扫描行数远大于返回行数的。</p>

<h2>EXPLAIN 之后再 EXPLAIN ANALYZE</h2>

<pre><code>EXPLAIN ANALYZE
SELECT id, title FROM posts
WHERE category_id = 3 AND status = 'published'
ORDER BY published_at DESC
LIMIT 20;</code></pre>

<p><code>EXPLAIN</code> 给的是优化器预估，<code>EXPLAIN ANALYZE</code> 会真正执行并输出每一步的实际耗时与实际行数。预估行数与实际行数差一个数量级，通常意味着统计信息过期，可以 <code>ANALYZE TABLE</code> 刷新后重看。</p>

<h2>锁等待：先找阻塞者</h2>

<pre><code>SELECT trx_id, trx_state, trx_started, trx_mysql_thread_id,
       trx_query, trx_rows_locked
FROM information_schema.innodb_trx
ORDER BY trx_started;</code></pre>

<p><code>trx_started</code> 很早但 <code>trx_query</code> 为空，说明事务开着却没提交，是典型的「代码里忘了 commit」。再看具体哪把锁在等：</p>

<pre><code>SELECT * FROM performance_schema.data_locks;
SELECT * FROM performance_schema.data_lock_waits;</code></pre>

<p>MySQL 8 的 <code>data_lock_waits</code> 直接给出「谁等谁」，拿到 <code>BLOCKING_THREAD_ID</code> 后可以决定是杀掉阻塞会话还是催业务方提交。5.7 及更早版本查 <code>information_schema.innodb_lock_waits</code>。</p>

<h2>死锁：读最后一次日志</h2>

<pre><code>SHOW ENGINE INNODB STATUS;</code></pre>

<p>输出里 <code>LATEST DETECTED DEADLOCK</code> 段落会列出两个事务各自持有什么锁、等待什么锁。多数死锁来自「不同顺序更新同一批行」：事务 A 先更 id 1 再更 id 2，事务 B 反过来。统一加锁顺序（例如按主键排序后批量更新）能消除大部分死锁。</p>

<h2>三个常见根因</h2>

<ul>
    <li>长事务：把 HTTP 请求、RPC 调用包在事务里，锁持有时间被外部依赖拉长；</li>
    <li>缺索引导致锁范围扩大：没有索引时 <code>UPDATE ... WHERE status = 'paid'</code> 会锁住扫描到的所有行；</li>
    <li>大事务批量更新：拆成小批次、每批提交，减少锁持有时间与回滚成本。</li>
</ul>

<h2>小结</h2>

<p>排查顺序固定为：慢日志找出高频 SQL → EXPLAIN ANALYZE 看实际行数 → innodb_trx 与 data_locks 找阻塞源 → 回到业务代码检查事务边界。索引本身的写法见<a href="/posts/mysql-index-leftmost-covering">索引设计与 EXPLAIN 读法</a>。</p>
HTML,
    ],
    [
        'title' => 'Redis 缓存穿透、击穿与雪崩：三种故障的区别与应对',
        'slug' => 'redis-cache-penetration-avalanche',
        'category' => 'redis',
        'tags' => 'Redis, 缓存, 高并发, 架构设计',
        'excerpt' => '穿透是查根本不存在的数据，击穿是一个热点 key 失效，雪崩是大量 key 同时失效。三者表现相似、解法完全不同。本文逐个给出识别方式与代码级方案，并说明缓存与数据库的一致性处理顺序。',
        'content' => <<<'HTML'
<p>面试里这三者经常被混着答，线上排查却必须分清：穿透的压力落在「不存在查询」，击穿集中在单个热点 key，雪崩是大面积同时失效。搞错类型，方案就完全跑偏。</p>

<h2>穿透：查询根本不存在的数据</h2>

<p>请求用随机 id 打接口，缓存永远不命中，压力全部落到数据库。两种解法，先看成本最低的空值缓存：</p>

<pre><code>$value = $cache->get($key);

if ($value === null) {
    $row = $db->find($id);

    $cache->set($key, $row ?: '__NULL__', $row ? 600 : 60);
    $value = $row;
}

if ($value === '__NULL__') {
    return null;
}</code></pre>

<p>空值缓存实现简单，缺点是会占用键空间，适合 id 空间有限的场景。id 随机、量大的场景用布隆过滤器：把存在的 id 预先放进去，不存在的直接拦截，误判率通常可控制在 1% 以内。</p>

<h2>击穿：热点 key 过期的那一瞬间</h2>

<p>一个 QPS 上万的 key 到期，所有请求同时回源，数据库瞬间被打穿。两条思路：互斥重建，只放一个请求去查库，其余等待或返回旧值；逻辑过期，value 里带过期时间，物理上不设 TTL，发现过期时异步重建。</p>

<pre><code>$lockKey = "lock:{$key}";

if ($cache->add($lockKey, 1, 10)) {
    try {
        $data = $db->find($id);
        $cache->set($key, $data, 600);
    } finally {
        $cache->del($lockKey);
    }
} else {
    usleep(50000);
    $data = $cache->get($key) ?: $db->find($id);
}</code></pre>

<p>互斥锁的代价是部分请求多等几十毫秒，换来数据库不被打穿；逻辑过期完全不阻塞，但要容忍短暂脏数据。按业务对一致性的要求选。</p>

<h2>雪崩：大量 key 同时失效</h2>

<p>最常见的成因是「统一在凌晨预热，TTL 都设成一小时」。解法分三层：</p>

<ul>
    <li>过期时间加随机抖动，把失效时刻打散；</li>
    <li>热点数据逻辑上永不过期，后台定时刷新；</li>
    <li>多级缓存（本地 + Redis）与限流降级作为兜底。</li>
</ul>

<pre><code>$ttl = 3600 + random_int(-300, 300);

$cache->set($key, $value, $ttl);</code></pre>

<h2>一致性：先更新库，再删缓存</h2>

<p>「先删缓存再更新库」在并发下会让旧值被重新写回。常用顺序是：更新数据库 → 删除缓存，删除失败加重试或订阅 binlog 补偿。读多写少、要求更高的场景可以再补一次延迟删除，覆盖并发读回填的窗口。</p>

<blockquote><p>缓存只保证最终一致。余额、库存扣减这类要求强一致的逻辑，不要走「缓存 + 异步回写」，直接在数据库事务里做。</p></blockquote>

<h2>小结</h2>

<p>穿透靠「拦住不存在的请求」，击穿靠「只让一个请求回源」，雪崩靠「打散失效时间 + 兜底降级」。数据结构与键设计见<a href="/posts/redis-data-structure-selection">Redis 数据结构选型</a>，框架层的缓存配置见<a href="/posts/thinkphp-redis-cache-session">ThinkPHP 缓存与 Session 上 Redis</a>。</p>
HTML,
    ],
    [
        'title' => 'Redis 数据结构选型：计数、排行、去重与分布式锁',
        'slug' => 'redis-data-structure-selection',
        'category' => 'redis',
        'tags' => 'Redis, 数据结构, 排行榜, 分布式锁',
        'excerpt' => '同一个需求用错结构，内存与性能会差一个数量级。本文按业务场景给出 string、hash、list、set、zset 与 bitmap、HyperLogLog 的选型依据，并附分布式锁与底层编码的注意事项。',
        'content' => <<<'HTML'
<p>「五种数据类型」只是入门结论。真实项目里更关键的是：这个场景该用哪一层结构，以及它在内存里实际怎么存。</p>

<h2>计数与单值：string</h2>

<pre><code>INCR page:view:1024
EXPIRE page:view:1024 86400
SET user:42:token "abc" EX 7200 NX</code></pre>

<p>单值计数、锁标记、序列化后的小对象都放 string。<code>INCR</code> 是原子操作，比「读出来加一再写回」安全。计数器要配合过期或定时归档，否则长期累积会挤压内存。</p>

<h2>对象字段：hash</h2>

<pre><code>HSET user:42 name "张三" city "杭州" level 3
HINCRBY user:42 level 1
HMGET user:42 name level</code></pre>

<p>用户资料这类字段多、整体读取的对象用 hash，可以单独更新某个字段，也省掉整体序列化的开销。字段特别多时不要一次 <code>HGETALL</code>，用 <code>HMGET</code> 只取需要的字段，避免长时间占用单线程。</p>

<h2>队列与时间线：list</h2>

<pre><code>LPUSH queue:mail 1024
BRPOP queue:mail 5</code></pre>

<p><code>BRPOP</code> 阻塞式取任务，比轮询省资源。但 list 没有确认机制，进程崩溃会丢任务；要求可靠投递时用 Stream（消费组 + ACK）或专业消息队列。时间线场景则控制在固定长度（<code>LTRIM</code>），防止单个 key 无限增长。</p>

<h2>去重与集合运算：set</h2>

<pre><code>SADD article:1024:liked 42
SCARD article:1024:liked
SINTER user:1:follow user:2:follow</code></pre>

<p>点赞去重、标签集合、共同关注这类需求用 set，交并差直接在服务端算完返回。成员数量很大时注意单次运算的耗时，避免在大 key 上做全量差集。</p>

<h2>排行榜：zset</h2>

<pre><code>ZINCRBY rank:daily 1 user:42
ZREVRANGE rank:daily 0 9 WITHSCORES
ZRANK rank:daily user:42</code></pre>

<p>zset 按 score 有序，取 Top N、查排名都是 O(log N)。同分时按成员字典序排列，需要「先到先得」就把时间戳编进 score。日榜、周榜用不同的 key，再配一个定时归并任务。</p>

<h2>签到与布尔标记：bitmap</h2>

<pre><code>SETBIT sign:2026:10:42 20 1
BITCOUNT sign:2026:10:42</code></pre>

<p>一年 365 天只占 46 字节，比每天一个 key 省得多。统计「大致多少人访问过」这类基数问题换成 HyperLogLog，固定 12KB 换 0.81% 误差，适合 UV，不适合需要精确对账的金额统计。</p>

<h2>分布式锁：加锁用 SET，释放用 Lua</h2>

<pre><code>SET lock:order:1024 &lt;token&gt; NX PX 10000</code></pre>

<p>释放时必须比对 token 再删除，避免删掉别人已经重新加上的锁：</p>

<pre><code>if redis.call('get', KEYS[1]) == ARGV[1] then
    return redis.call('del', KEYS[1])
end

return 0</code></pre>

<p>三点必须做到：加锁带过期时间防止死锁、value 用唯一 token、释放走 Lua 保证比对与删除的原子性。业务执行时间可能超过 TTL 时，需要看门狗续期，或者改用支持租约的组件。</p>

<h2>内存与编码</h2>

<p>数据量小时 hash、list、zset 使用紧凑编码（listpack、intset），超过阈值会转成哈希表或跳表，内存明显上涨。理解 <code>hash-max-listpack-entries</code> 这类参数，能解释「同样数据、两个实例内存差一倍」。用 <code>MEMORY USAGE key</code> 看单个 key 的真实占用，比按字段数估算可靠。</p>

<h2>小结</h2>

<p>选型口诀：单值 string、对象 hash、队列 list 或 stream、去重 set、排行 zset、布尔位图 bitmap、基数 HyperLogLog。缓存故障的三种形态见<a href="/posts/redis-cache-penetration-avalanche">穿透、击穿与雪崩</a>。</p>
HTML,
    ],
];
