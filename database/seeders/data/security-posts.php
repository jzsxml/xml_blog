<?php

/*
|--------------------------------------------------------------------------
| 安全应急文章种子数据
|--------------------------------------------------------------------------
|
| 供 SecurityPostSeeder 使用：按 slug 幂等写入，重复执行只更新标题、摘要与正文，
| 不会覆盖后台手工改过的发布时间与浏览量。
|
| 正文只用 article-body 已有样式的标签（h2 / h3 / p / ul / ol / table / pre / code / blockquote），
| 文本里的「<」必须写成 &lt;，否则会被浏览器当成标签吞掉。
|
*/

return [
    [
        'title' => 'NGINX HTTP/2 双漏洞应急：CVSS 9.2 未授权 RCE，纯静态站也可能被打穿',
        'slug' => 'nginx-http2-cve-2026-rce-emergency',
        'category' => 'tech-analysis',
        'tags' => 'NGINX, HTTP/2, 安全, 运维, 漏洞修复, CVE',
        'excerpt' => '2026 年 11 月 F5 披露 NGINX 两个严重漏洞 CVE-2026-123633、CVE-2026-123007（CVSS 9.2）：在开启客户端 HTTP/2 的前提下，攻击者无需登录即可造成内存破坏并在部分场景远程执行代码。本文按运维视角梳理影响面（含仅做静态托管的节点）、与 10 月补丁的关系、升级版本与临时关闭 HTTP/2 的取舍。',
        'content' => <<<'HTML'
<p>2026 年 11 月 18 日前后，F5 与多家安全团队集中披露 NGINX 的两个严重漏洞：<strong>CVE-2026-123633</strong> 与 <strong>CVE-2026-123007</strong>，CVSS 4.0 评分均为 <strong>9.2</strong>。在现有验证条件下，攻击者可在<strong>未登录、未经过业务代码</strong>的情况下，对存在漏洞的 NGINX 进程造成内存破坏，并在特定配置下实现远程代码执行（RCE）。</p>

<p>风险落在 <strong>NGINX 本体</strong>，不是「某个 PHP 框架写错了」那种应用层问题。全球大量站点把 HTTPS 终结、反向代理与静态托管交给 NGINX；一旦边缘节点被拿下，后端应用再安全也可能一起沦陷。本文在公开技术信息与 F5 公告基础上整理处置清单，便于搜索与值班交接（关键词：<strong>NGINX 漏洞</strong>、<strong>HTTP/2 RCE</strong>、<strong>CVE-2026-123633</strong>、<strong>CVE-2026-123007</strong>）。</p>

<blockquote><p>与 <a href="/posts/php2shell-php-rce-emergency-response">PHP2SHELL（CVE-2026-109618 / 619）</a> 类似，本次 NGINX 问题同样属于「基础设施先于业务代码被击穿」。两套补丁需要分别推进，不能互相替代。</p></blockquote>

<h2>一分钟结论（给值班与负责人）</h2>

<ul>
    <li><strong>前提</strong>：NGINX 对<strong>客户端</strong>启用了 HTTP/2（常见在 <code>listen 443 ssl http2;</code>）。只检查「NGINX → 后端」的 HTTP/2 不够，客户端侧暴露才是这次的重点。</li>
    <li><strong>危害</strong>：内存破坏 → 工作进程崩溃；在部分场景下 → 未授权 RCE，权限边界为 NGINX worker 用户。</li>
    <li><strong>范围</strong>：反向代理会中；<strong>仅提供静态文件的站点也可能中招</strong>（CVE-2026-123007 已在无后端、无第三方模块的环境被验证）。</li>
    <li><strong>修复</strong>：开源主线 <strong>1.31.9</strong>、稳定分支 <strong>1.30.7</strong> 起（以 F5 双 CVE 公告为准选包）；仅 <code>nginx -s reload</code> 不能换二进制，需按部署方式重启或换容器镜像。</li>
    <li><strong>临时缓解</strong>：在受影响监听端口上关闭面向客户端的 HTTP/2，可降低暴露面，<strong>不能替代打补丁</strong>。</li>
</ul>

<h2>两个 CVE 对照</h2>

<table>
    <thead>
        <tr><th>编号</th><th>类型与场景</th><th>备注</th></tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>CVE-2026-123633</strong></td>
            <td>释放后重用（UAF 类）；客户端 HTTP/2 + 反向代理到后端；工作进程可用连接不足时更易触发</td>
            <td>可导致 worker 崩溃，特定条件下任意代码执行</td>
        </tr>
        <tr>
            <td><strong>CVE-2026-123007</strong></td>
            <td>影响面更广；追溯至 2015 年 1.9.5 之后的版本</td>
            <td>Wiz 等团队已在<strong>仅静态文件</strong>的服务器上验证代码执行</td>
        </tr>
    </tbody>
</table>

<p>Netcraft 2026 年 9 月调查称全球逾 <strong>2.25 亿</strong>站点使用 NGINX。这是部署广度，不等于「2.25 亿台都要今晚打补丁」——真实风险取决于<strong>版本分支</strong>、是否对公网开启 HTTP/2，以及一台机器是否承载多个站点。</p>

<h2>与 10 月、6 月 NGINX 安全更新无关</h2>

<p>F5 在 2026 年 10 月曾发布另一批 NGINX 修复。<strong>已装 10 月补丁不等于覆盖 11 月这两个 CVE</strong>（例如主线 1.31.8 仍列在 CVE-2026-123633 影响范围内）。6 月修复的 HTTP/2 代理 / gRPC 相关问题依赖不同配置路径，排查时不要混成「HTTP/2 已经修过了」。</p>

<h2>为什么「只做静态站」也要排班</h2>

<p>传统认知里，静态站点「没有 PHP、没有 API」就相对安全。CVE-2026-123007 打破了这条经验：在<strong>没有后端应用、没有第三方模块</strong>的 NGINX 上，研究人员仍验证了代码执行。因此资产盘点不能只扫 API 网关和反代，<strong>对象存储 / 静态页 / 下载站</strong>若前面挂了带 HTTP/2 的 NGINX，同样要进清单。</p>

<p>攻击成功后，在 worker 权限内可能：篡改页面、植入挖矿脚本、窃取 TLS 层能看到的流量元数据，或进一步横向移动——具体取决于进程用户与机器角色。</p>

<h2>AI 辅助挖洞：处置节奏要按「小时」而不是「周」</h2>

<p>本次披露前后，Ikotas Labs、Metnir、Rapid7、Xint 等团队使用 <strong>AI Agent</strong> 也参与了同类问题的发现。这不是说「AI 会自动打穿你家」，而是公开细节与 PoC 扎堆出现的概率在上升——与近期 PHP、Node、OpenSSH、Java 等基础组件接连被 AI 辅助披露的趋势一致。<strong>补丁窗口比平时更短</strong>，外网节点建议先升级再写长文复盘。</p>

<h2>升级与验证：四个常见漏点</h2>

<ol>
    <li><strong>只 reload 配置</strong>：未替换 <code>nginx</code> 二进制时，漏洞仍在。容器场景要换镜像 tag 并滚动发布，不是改 ConfigMap 就完事。</li>
    <li><strong>发行版包滞后</strong>：用 apt/yum 或云厂商镜像时，以<strong>供应商安全公告</strong>为准，核对是否同时修了两个 CVE。</li>
    <li><strong>多实例版本不一致</strong>：灰度、蓝绿、边缘节点容易漏一台；用 <code>nginx -v</code> 或编排层镜像摘要做清单比对。</li>
    <li><strong>Plus 与开源分支版本号不同</strong>：NGINX Plus 最低修复版本随 CVE 而异，需同时阅读 CVE-2026-123007 与 CVE-2026-123633 两份 F5 公告再选型。</li>
</ol>

<p>建议优先级：<strong>面向互联网的 443/80</strong> → 内网反代 → 纯静态与下载节点。升级后在客户端用 HTTP/2 探测工具或浏览器开发者工具确认协议栈，并做首页 / 核心 API 冒烟测试。</p>

<h2>临时缓解：关闭客户端 HTTP/2</h2>

<p>若短期内拿不到修复包，且业务能接受 HTTP/1.1 或 HTTP/3 之外的降级，可在受影响 <code>listen</code> 上移除 <code>http2</code> 标记（具体语法以你当前 NGINX 大版本文档为准）。改完后从<strong>客户端</strong>验证该端口不再协商 HTTP/2，同时确认站点与 API 仍可访问。</p>

<p>再次强调：这是<strong>暴露面收敛</strong>，不是修复根因；补丁到位并验证版本后，再按需恢复 HTTP/2。</p>

<h2>自查清单（可贴进工单）</h2>

<ul>
    <li>所有对公网 <code>listen</code> 是否含 <code>http2</code>？列出配置文件与 include 链。</li>
    <li>每台边缘/反代实例实际运行的 <code>nginx -v</code> 与安装来源（源码 / 包管理 / 镜像）。</li>
    <li>10 月 NGINX 安全更新是否已装？<strong>11 月两个 CVE 是否覆盖？</strong></li>
    <li>是否存在「以为只是静态站」但未纳入漏洞管理的节点？</li>
    <li>升级后是否重启/换镜像，而非仅 reload？</li>
    <li>无法立即升级时，是否已评估关闭客户端 HTTP/2 的业务影响？</li>
</ul>

<h2>参考与原文地址</h2>

<ul>
    <li>F5 / NGINX 安全公告（CVE-2026-123633、CVE-2026-123007，以官网最新勘误为准）</li>
    <li>FreeBuf 报道：《NGINX曝「断网级」漏洞，含十年未授权RCE缺陷》（整理背景与行业关注）</li>
    <li>英文聚合：<a href="https://cybersecuritynews.com/nginx-http-2-vulnerabilities/" target="_blank" rel="noopener noreferrer">NGINX HTTP/2 flaws — Cybersecurity News</a></li>
</ul>

<blockquote><p>本文整理自公开报道与厂商公告，版本号、影响范围与修复分支请以 F5 当前发布的 CVE 原文为准。若你司通过 Linux 发行版或云 WAF/负载均衡产品间接使用 NGINX，请同步查阅<strong>供应商</strong>通告，不要只盯着 upstream 版本字符串。</p></blockquote>
HTML,
    ],
    [
        'title' => 'PHP2SHELL 应急复盘：两个 CVSS 9.2 内存漏洞，官方说「升级是唯一安全选择」',
        'slug' => 'php2shell-php-rce-emergency-response',
        'category' => 'tech',
        'cover' => '/images/posts/php2shell-php-rce-emergency-response-cover.webp',
        'tags' => 'PHP, 安全, 运维, 漏洞修复',
        'excerpt' => '2026 年 10 月 21 日 PHP 官方发布 8.5.12 / 8.4.27 / 8.3.36 / 8.2.35，修复两个未认证远程代码执行漏洞（CVE-2026-109618、CVE-2026-109619，合称 PHP2SHELL，CVSS 9.2）。官方明确「没有完整的缓解方案」。这篇按运维视角拆成因、风险分级、升级的四个坑，以及不能立刻升级时的官方缓解细节。',
        'content' => <<<'HTML'
<p>2026 年 10 月 21 日 13:30 UTC（北京时间 21:30 左右），PHP 官方发布 <strong>8.5.12 / 8.4.27 / 8.3.36 / 8.2.35</strong>，修复两个未认证远程代码执行漏洞：<strong>CVE-2026-109618</strong>（GHSA-w8hw-w9fx-j79w）与 <strong>CVE-2026-109619</strong>（GHSA-6wmf-4rv5-p3rp），社区代号 <strong>PHP2SHELL</strong>，CVSS v4.0 均为 9.2。</p>

<p>官方公告里有一句话值得先记住：<strong>「There are no complete mitigations, updating is the only safe choice.」</strong>——没有完整的缓解方案，升级是唯一安全选择。所以下面所有配置类手段，定位都是「降低暴露面」，不是「修好了」。</p>

<h2>时间线：从细节泄露到补丁，不到 24 小时</h2>

<table>
    <thead>
        <tr><th>时间</th><th>事件</th></tr>
    </thead>
    <tbody>
        <tr><td>10 月 20 日</td><td>PHP 项目预告将发布安全版本；漏洞细节在补丁前已在网上流传，部分报道称官方被迫提前发布</td></tr>
        <tr><td>10 月 21 日 13:30 UTC</td><td>8.5.12 / 8.4.27 / 8.3.36 / 8.2.35 发布，同时公开两个 GHSA 技术公告</td></tr>
        <tr><td>10 月 21 日当天下半夜</td><td>补丁发布数小时内出现 PoC 与大规模扫描；CERT-EU、ENISA 等机构陆续发布公告与联合声明</td></tr>
        <tr><td>10 月 22 日</td><td>国内 CNVD 收录为 CNVD-2026-41674、CNVD-2026-41675，多家云厂商与高校信息化部门发布风险通告</td></tr>
    </tbody>
</table>

<p>这个节奏意味着：<strong>不要用「等官方出利用分析再动手」的惯性处理这次事件</strong>。补丁与 PoC 几乎同日出现，暴露窗口以小时计。</p>

<h2>两个漏洞，分别坏在哪一环</h2>

<h3>CVE-2026-109618（GHSA-w8hw-w9fx-j79w）：OOM 中断留下的「半初始化状态」</h3>

<p>PHP 在内存分配失败（OOM）时会用 <code>longjmp()</code> 提前跳出，放弃继续处理当前请求。问题在于：中断发生时，内部请求数据可能<strong>只初始化了一部分</strong>，而这段内存已经可以被引用。随后请求清理阶段会把这批无效数据当成正常数据处理，于是内存被破坏。</p>

<p>触发方式很「便宜」：攻击者构造一个 multipart 请求，用大量头部、深层嵌套的字段名或空文件控件，在看起来没超过 <code>post_max_size</code> 的情况下把 <code>memory_limit</code> 耗光。</p>

<h3>CVE-2026-109619（GHSA-6wmf-4rv5-p3rp）：跨请求残留的「过期状态」</h3>

<p>PHP-FPM、mod_php 这类常驻进程会复用 worker。请求私有的内部状态（错误、会话、对象、扩展状态）在<strong>底层内存释放后仍然存活</strong>；同一个 worker 处理的下一个请求，可能在正常初始化重置之前就读到了这个过期状态，形成释放后使用（use-after-free）。</p>

<p>利用方式是双请求协作：第一个请求当「生产者」，把堆布局摆成特定形状；第二个请求当「消费者」，去访问已经失效的内存。<strong>整个过程不需要登录，也不需要诱导任何人点击链接。</strong></p>

<h3>谁能真的被打穿：mod_php 已被实证，FPM 还没有完整链</h3>

<p>这一点常被二手文章写混，直接影响处置优先级：</p>

<ul>
    <li><strong>Apache + mod_php</strong>：已在 HTTP 场景下实证未认证 RCE，而且<strong>发生在应用代码执行之前</strong>——也就是说，框架、路由、中间件都还没有机会运行；</li>
    <li><strong>PHP-FPM</strong>：源码分析表明同样存在易感性，但公开资料里还没有完整可用的利用链；</li>
    <li>php-cgi、FrankenPHP、LiteSpeed 同属受影响范围，处置上按 FPM 一类对待。</li>
</ul>

<p>所以「FPM 还没被打穿」不等于安全：这只是当前公开研究的进度，不是架构上的免疫。</p>

<h3>为什么业务层防不住</h3>

<ul>
    <li>触发点在解释器内部的错误处理路径，WAF 看到的只是一个格式合法的 multipart 上传；</li>
    <li>不经过任何业务代码判断，<code>if (!isAdmin())</code> 之类的防护完全无效；</li>
    <li>内存破坏发生在请求生命周期里，与应用是 Laravel、ThinkPHP 还是 WordPress 无关。</li>
</ul>

<h2>先判断你在哪一档</h2>

<table>
    <thead>
        <tr><th>分支</th><th>受影响版本</th><th>修复版本</th></tr>
    </thead>
    <tbody>
        <tr><td>PHP 8.5</td><td>&lt; 8.5.12</td><td>8.5.12</td></tr>
        <tr><td>PHP 8.4</td><td>&lt; 8.4.27</td><td>8.4.27</td></tr>
        <tr><td>PHP 8.3</td><td>&lt; 8.3.36</td><td>8.3.36</td></tr>
        <tr><td>PHP 8.2</td><td>&lt; 8.2.35</td><td>8.2.35（该分支 2026-12-31 EOL）</td></tr>
        <tr><td>8.1 及更早</td><td>全部，官方不再维护</td><td>仅有发行版回溯包，或官方为 7.4 / 8.0 / 8.1 提供的最小源码补丁</td></tr>
    </tbody>
</table>

<p>按风险从高到低排，资源有限时按这个顺序推：</p>

<ol>
    <li><strong>最高</strong>：Apache + mod_php 且对外暴露 80/443。能切 PHP-FPM 就先切，切之前优先升级；</li>
    <li><strong>高</strong>：PHP-FPM 且存在匿名上传、评论、投稿、导入等入口的站点——攻击者本来就有合法途径发 multipart；</li>
    <li><strong>中</strong>：FPM 部署、严格限制上传接口、前置有 CDN 或 WAF；</li>
    <li><strong>低但仍需处理</strong>：纯内网或只跑 CLI 的 PHP。CLI 不经过 HTTP 请求生命周期，但不能以此无限期拖延。</li>
</ol>

<p>自查时注意多版本共存的面板环境，别只看 <code>php -v</code> 的输出了事：</p>

<pre><code>php -v

# 面板通常装了多个版本，确认 FPM / Apache 实际加载的是哪一个二进制
ls -l /www/server/php/*/bin/php
ps aux | grep -E 'php-fpm|httpd|apache2' | grep -v grep

# 发行版包：核对包管理器里的实际版本
dpkg -l | grep php | head -20
rpm -qa | grep -E '^php' | head -20</code></pre>

<p>别忘了两类容易漏的资产：<strong>容器镜像里的 PHP</strong>，以及<strong>后台依赖 PHP 的商业软件 / 开源产品</strong>。ENISA 的公告里点名了 NCSC-NL 维护的 <code>php2shell</code> 清单，专门用来比对哪些第三方产品内嵌了受影响版本的 PHP。</p>

<h2>升级：唯一完整修复，但有四个坑</h2>

<ol>
    <li><strong>选对包源</strong>：优先用发行版或面板的安全更新；<code>rpms.remirepo.net</code> 这类志愿者仓库在发布当天不会有更新，官方直接建议改用发行版包或自行编译；</li>
    <li><strong>重启所有 worker</strong>：升级后不重启 FPM / Apache，内存里跑的仍是旧代码。队列 worker、常驻的定时进程、swoole / roadrunner 这类常驻进程也要一并重启；</li>
    <li><strong>验证运行时版本</strong>：看 <code>phpinfo()</code> 或 FPM 实际加载的二进制，而不是看安装包版本号；</li>
    <li><strong>回归业务</strong>：上传、图片处理、数据库连接、缓存、队列消费逐项过一遍，尤其是上传路径——它正是这次漏洞的触发面。</li>
</ol>

<blockquote><p>如果还在 PHP 8.2，注意它 2026-12-31 就该 EOL 了。这次升级顺手挪到 8.3 或 8.4，比两个月后再来一轮要划算。</p></blockquote>

<h2>不能立刻升级时的官方缓解</h2>

<p>官方原文说得很清楚：以下措施只降低特定攻击路径的暴露面，不能使安装变安全。按漏洞分开看。</p>

<h3>针对 CVE-2026-109618（OOM 路径）</h3>

<ul>
    <li><strong>取消可控的内存上限</strong>：设置 <code>memory_limit=-1</code>，并让它<strong>无法被应用覆盖</strong>——用 FPM pool 的 <code>php_admin_value</code> 或 Apache 配置下发，然后确认没有任何 pool、目录或应用级设置把有限值重新写回去。注意这只消除了「可控的 PHP 内存上限失败」，底层分配失败仍可能触达漏洞路径。</li>
    <li><strong>收紧请求体</strong>：不需要上传的站点 <code>post_max_size = 8M</code>，需要上传的 <code>32M</code>，并保持 <code>upload_max_filesize</code> 小于 <code>post_max_size</code>。</li>
    <li><strong>在 Web 服务器或代理层限制</strong>：解码后的请求体大小、输入字段数量、multipart part 数量、header 数量、嵌套深度。关键是这些限制要<strong>覆盖没有 Content-Length 的请求</strong>（chunked 传输），否则攻击者可以绕开。</li>
    <li><strong>用 cgroup 做可用性边界</strong>：策略应尽量只终止受影响的 worker。<strong>不要用 <code>RLIMIT_AS</code> / <code>RLIMIT_DATA</code> 替代</strong>——它们本身就会制造漏洞所依赖的分配失败，等于帮攻击者触发条件。</li>
</ul>

<pre><code>; FPM pool 里下发，应用无法用 ini_set 覆盖
php_admin_value[memory_limit] = -1

; php.ini / pool / Apache 配置均可
post_max_size = 8M
upload_max_filesize = 4M</code></pre>

<h3>针对 CVE-2026-109619（过期状态路径）</h3>

<ul>
    <li><strong>关掉上传进度</strong>：<code>session.upload_progress.enabled = 0</code>，改完<strong>重启所有 worker</strong>。必须在 php.ini、FPM pool 或服务器配置里于<strong>请求解析之前</strong>生效；<strong>不要依赖 <code>ini_set()</code> 或 FPM 的 <code>.user.ini</code></strong>。它只阻断已确认的 session 路径，不覆盖其他变体。</li>
    <li><strong>PHP 8.5 额外一步</strong>：<code>fatal_error_backtraces = 0</code>，同样要重启 worker。</li>
    <li><strong>清理初始化前会产生诊断的配置</strong>：移除无效或已弃用的按请求设置。用 <code>error_reporting</code>、<code>display_errors</code> 或 <code>@</code> 把报错藏起来<strong>是无效的</strong>——诊断信息本身已经在初始化前产生了。</li>
    <li><strong>修复可被触达的致命错误与超时</strong>：回调、上传 / 导入处理、清理阶段的失败都要收敛。</li>
</ul>

<pre><code>session.upload_progress.enabled = 0
fatal_error_backtraces = 0   ; 仅 PHP 8.5 需要</code></pre>

<h3>兜底</h3>

<ul>
    <li>实在升不了的互联网暴露系统，<strong>先从公网隔离</strong>（下线、或收进访问控制之后），这是 ENISA 联合声明里给的保守做法；</li>
    <li>WAF 规则能挡已知变种，挡不住绕过 CDN 直连源站的流量，也挡不住改写后的请求；</li>
    <li><code>session.use_strict_mode = 1</code> 属于常规加固，顺手打开没有坏处，但别把它当成这次漏洞的解法。</li>
</ul>

<h2>升级之外：怎么判断有没有被打</h2>

<p>细节在补丁前就泄露了，所以你看到的异常可能早于你打的补丁。升级不能替代排查：</p>

<ol>
    <li>PHP-FPM / Apache 的 worker 是否出现异常崩溃与频繁重启；</li>
    <li>OOM 类致命错误、warning 与 deprecation 是否突然增多，尤其是伴随上传 / multipart 请求时；</li>
    <li>PHP 进程树里是否冒出 <code>sh</code>、<code>bash</code>、<code>curl</code>、<code>wget</code>、<code>python</code> 等异常子进程；</li>
    <li>Web 目录近期新增 / 修改的 <code>.php</code> 文件、非预期的文件写入；</li>
    <li><code>crontab -l</code>、<code>/etc/cron.d/</code> 与 systemd 里是否有陌生任务；</li>
    <li>访问日志里密集的 multipart POST：头部异常多、字段名超长、带空文件控件、缺失 Content-Length。</li>
</ol>

<p>确认被入侵的机器，优先重装系统并重建服务。只删文件几乎一定复发——webshell 通常是多点布置的。</p>

<h2>几个常见误区</h2>

<ul>
    <li><strong>「框架新就没事」</strong>：漏洞在解释器层，Laravel、Symfony、WordPress、Drupal 一样中招。</li>
    <li><strong>「升级了就等于修好了」</strong>：没重启 worker 等于没升级。</li>
    <li><strong>「改了 php.ini 就生效」</strong>：<code>session.upload_progress</code> 不支持 <code>ini_set</code>，<code>.user.ini</code> 也不算数。</li>
    <li><strong>「把报错关掉就看不见了」</strong>：诊断信息在初始化前已生成，隐藏不解决问题。</li>
    <li><strong>「用 RLIMIT 限内存更安全」</strong>：正好相反，它会制造漏洞需要的分配失败。</li>
    <li><strong>「FPM 还没被打穿，可以等等」</strong>：这是研究进度，不是架构免疫；公网暴露面优先处理。</li>
    <li><strong>「EOL 版本没人打」</strong>：长期未升级的存量站点恰恰是自动化扫描的首选目标。</li>
</ul>

<h2>可以直接抄的落地清单</h2>

<ol>
    <li><strong>定优先级和时限</strong>：互联网暴露系统 24–48 小时内完成升级，内网 7 天内；确实修不了就先隔离（这个时限是我们的内部 SLA，官方只说了「立即」）；</li>
    <li><strong>建 PHP 版本台账</strong>：主机、容器镜像、面板多版本、第三方产品一个都不能漏；</li>
    <li><strong>把「升级 + 重启 + 验版本 + 回归」固化成一个原子流程</strong>，写成脚本或检查单；</li>
    <li><strong>复核四组配置</strong>：<code>memory_limit</code>、<code>post_max_size</code> / <code>upload_max_filesize</code>、<code>session.upload_progress.enabled</code>、<code>fatal_error_backtraces</code>（8.5）；</li>
    <li><strong>把 multipart 入口列成清单</strong>：匿名上传、评论带图、导入接口，逐个确认大小与字段数限制。</li>
</ol>

<h2>参考（官方优先）</h2>

<ul>
    <li>PHP 官方公告与下载：<a href="https://www.php.net/archive/2026.php" target="_blank" rel="noopener">php.net/archive/2026.php</a></li>
    <li>CVE-2026-109618：<a href="https://github.com/php/php-src/security/advisories/GHSA-w8hw-w9fx-j79w" target="_blank" rel="noopener">GHSA-w8hw-w9fx-j79w</a></li>
    <li>CVE-2026-109619：<a href="https://github.com/php/php-src/security/advisories/GHSA-6wmf-4rv5-p3rp" target="_blank" rel="noopener">GHSA-6wmf-4rv5-p3rp</a></li>
    <li>CERT-EU Security Advisory 2026-018（缓解措施细节最全）</li>
    <li>ENISA 等机构关于 PHP 严重漏洞的联合声明（2026-10-21）</li>
    <li>NCSC-NL <code>php2shell</code> 清单：排查内嵌 PHP 的第三方产品</li>
    <li>CNVD-2026-41674 / CNVD-2026-41675</li>
</ul>

<blockquote><p>本文的版本号、触发条件与缓解参数来自 php.net 公告、两个 GHSA 与 CERT-EU 公告整理。实际处置前请再对照一次官方原文与你所用发行版的安全通告——尤其是 EOL 分支，能拿到什么补丁取决于发行版而不是 PHP 项目。</p></blockquote>
HTML,
    ],
    [
        'title' => 'SQL 注入实战复盘：DATE_FORMAT 闭合失灵时，如何用子查询「强行」时间盲注',
        'slug' => 'sql-injection-blind-subquery-waf-bypass-case-study',
        'category' => 'tech-analysis',
        'tags' => 'SQL注入, Web安全, 渗透测试, MySQL, WAF绕过, 安全开发',
        'excerpt' => '三处真实测试场景复盘：date_format 参数闭合与报错被框架吞掉后的时间盲注、WHERE 条件为假时子查询仍触发 delay、严苛 WAF 下 benchmark 与内联注释绕过，以及字段名拼接场景下的报错注入与 LIKE 十六进制绕过。面向授权测试与开发加固，附防御清单。',
        'content' => <<<'HTML'
<p>SQL 注入在二十多年里「老」了，但在业务系统里仍然常见：过滤加深后，往往不再是「单引号 → 直接报错出库名」，而是<strong>闭合位置猜不准</strong>、<strong>报错被框架包装成 200</strong>、<strong>时间条件挂在可能为假的 WHERE 分支上</strong>，乃至<strong>常见函数被 WAF 扫光</strong>。本文整理三处较有代表性的注入链路与思路，供<strong>授权渗透</strong>与<strong>开发自查</strong>对照；未获书面授权的系统请勿模仿文中技术行为。</p>

<blockquote><p>思路与案例结构参考安全社区文章《这个 SQL 注入有点东西》（<a href="https://mp.weixin.qq.com/s/TAAL5RZzN-XuVMVQ1l83ag" target="_blank" rel="noopener noreferrer">微信公众号原文</a>），正文按本站技术分析体例重写， payload 仅作原理说明，不免责误用。</p></blockquote>

<h2>一分钟结论</h2>

<ul>
    <li><strong>报错注入不是万能药</strong>：数据库层有报错，应用层可能统一成「业务异常」，页面无 SQL 字样时先转盲注。</li>
    <li><strong>时间盲注要看「条件是否会执行」</strong>：注入点挂在可能无命中行的日期过滤上时，外层 WHERE 为假会导致 <code>sleep</code> 根本不跑——可用<strong>子查询优先执行</strong>绕过。</li>
    <li><strong>WAF 严时不纠结万能函数</strong>：<code>benchmark</code> + 内联注释、<code>/**/</code> 代替空格、恒真表达式（如 <code>Y(point(...))</code>）组合子查询，仍是常见路子。</li>
    <li><strong>拼接型参数更阴</strong>：把用户输入当「字段名/片段」拼进 SQL 时，闭合形态是 <code>sfzh=1#</code> 这类，逻辑运算可用 <code>||</code>；过滤函数名时反引号分包 <code>extractvalue</code> / <code>concat</code> 仍要配合 502/内容差异判断真假。</li>
</ul>

<h2>案例一：date_format 日期参数——闭合、报错失灵与子查询时间盲注</h2>

<h3>现象</h3>

<p>列表查询接口的<strong>起始/结束时间</strong>进入 SQL 后，经 <code>date_format(用户输入, '%Y-%m-%d %H:%M:%S')</code> 参与比较。单引号触发异常，但回显不像 MySQL 原生错误，更像是<strong>框架自定义异常页</strong>，<code>extractvalue</code> 报错注入难以从页面直接读数。</p>

<h3>闭合：两参数函数比「多打一个括号」更绕</h3>

<p>错误形态类似把 <code>'2025-06-19 00:00:00'</code> 变成 <code>'2025-06-19 00:00:00''</code>。直觉闭合 <code>')#</code> 往往不够——<code>date_format</code> 需要两个参数，典型片段是：</p>

<pre><code>date_format('2025-06-19 00:00:00','%Y-%m-%d %H:%M:%S')</code></pre>

<p>本地缩减调试时，简 SQL 可以验证报错：</p>

<pre><code>SELECT COUNT(1) FROM (
  SELECT username FROM admin AS t JOIN news AS u
  WHERE 1=1 AND extractvalue(0x0a, CONCAT(0x0a, database()))
) TOTAL#</code></pre>

<p>但线上仍无泄露，故转向<strong>时间盲注</strong>。直接拼接 <code>if(ascii(substr(user(),1,1))&gt;1,sleep(6),0)</code> 在本地有效、线上无效——常见原因是：<strong>日期条件所在子句在业务数据为空时为假</strong>，整段 WHERE 不成立，后面的 <code>sleep</code> 不会执行（类似「前面 1=2 后面就不跑了」）。</p>

<h3>子查询：让内层先执行</h3>

<p>在 MySQL 中，<strong>派生表/子查询</strong>中的表达式会按解析顺序先处理。即使外层 WHERE 为假，也可构造「内层必执行的延迟」：</p>

<pre><code>… WHERE 1=2 AND (
  SELECT 0 FROM (
    SELECT IF(ascii(SUBSTR(user(),1,1))&gt;1, sleep(6), 1)
  ) x
)</code></pre>

<p>对应到日期参数的闭合后片段（示意，需按真实 SQL 调整）：</p>

<pre><code>2025-06-19 00:00:00','%Y-%m-%d %H:%M:%S') AND (
  SELECT 0 FROM (
    SELECT IF(ascii(SUBSTR(user(),1,1))&gt;1, sleep(6), 1)
  ) x
) TOTAL#</code></pre>

<p>观察响应时间即可逐字符推断 <code>user()</code>，不依赖报错回显。</p>

<h3>给开发的启示</h3>

<ul>
    <li>日期、排序字段一律<strong>绑定参数</strong>或白名单，不要把格式化串与原始输入拼进 <code>date_format</code> 第一个参数。</li>
    <li>统一异常不要抹掉安全日志：数据库错误应在服务端记录，便于发现注入尝试。</li>
</ul>

<h2>案例二：orderType 注入——严苛过滤下的 benchmark 与子查询</h2>

<h3>现象</h3>

<p>查询参数 <code>orderType</code> 单引号报错、双引号正常；常见关键字与函数过滤极严，报错与时间函数（如 <code>sleep</code>）空间很小，最终走 <strong><code>benchmark</code> 耗时盲注</strong>。</p>

<h3>Payload 结构拆解（原理级）</h3>

<p>典型构造包含四层技巧（示意）：</p>

<ol>
    <li><strong>恒真或中性前缀</strong>：<code>1 OR Y(POINT(56.7,53.34))</code> — <code>Y()</code> 取坐标 Y 值，用于构造不易被规则秒杀的表达式。</li>
    <li><strong>空格绕过</strong>：<code>/**/</code> 代替空格。</li>
    <li><strong>内联注释拆关键字</strong>：<code>user/*!55555*/()</code>，版本号极大时注释内代码仍会执行，用于绕过对 <code>user()</code> 的单纯匹配。</li>
    <li><strong>嵌套子查询 + benchmark</strong>：<code>SELECT/**/0/**/FROM/**/(SELECT/**/IF(…,(SELECT/*!…*/BENCHMARK(511111111,1)),1))x)</code>。</li>
</ol>

<p>同样因为无法确认 <code>orderType=1</code> 对应记录是否存在，外层 OR 真假不稳时，仍以<strong>子查询包裹 IF + benchmark</strong>，减少「条件为假就不延迟」的假阴性。</p>

<h3>给开发的启示</h3>

<ul>
    <li><code>orderType</code>、排序方向等应使用<strong>枚举映射到固定列名</strong>，禁止字符串拼进 ORDER BY / WHERE。</li>
    <li>WAF 不能替代参数化；内联注释与注释型空格是规则游戏的长期对手。</li>
</ul>

<h2>案例三：身份证查询——拼接闭合、|| 与反引号分包报错</h2>

<h3>现象</h3>

<p>「身份证号 + 姓名」查询接口中，参数被拼成类似 <code>sfzh='…' AND xm='…'</code>。通过把注入点构造成 <code>tj=sfzh=1#</code>，闭合成 <code>sfzh=1 AND (注入) #</code>。<code>AND</code>/<code>OR</code> 被过滤时，可用 <code>||</code>；<code>|| 1=1#</code> 与 <code>|| 1=2#</code> 对应<strong>502 与有内容</strong> 的差异，用作布尔盲注辅助。</p>

<h3>报错函数被过滤时</h3>

<p><code>extractvalue</code>、<code>floor</code>、<code>updatexml</code>、<code>exp</code> 等常被拦；可对<strong>函数名与 concat 分包加反引号</strong>（例如 <code>`extractvalue`</code>、<code>`concat`</code>）绕过简单关键词匹配。过滤 <code>user()</code> 时可换 <code>current_user</code> 等同类表达式。</p>

<h3>敏感字段与 LIKE</h3>

<p>在已进入业务表语境时，可用 <code>sfzh LIKE '1%'</code> 做前缀枚举。若单引号被转义，可对模式串做<strong>十六进制字面量</strong>（如 <code>'2%'</code> → <code>0x3225</code>）参与 LIKE。此类接口一旦注入成功，往往直达 PII——必须<strong>参数化 + 最小权限库账号 + 审计</strong>。</p>

<h3>给开发的启示</h3>

<ul>
    <li>绝不要把用户输入当作「列名=值」左侧；查询条件只用预编译绑定。</li>
    <li>身份证、姓名等字段走独立 DTO 校验与速率限制；异常 502 与正常 200 的差异也会泄露布尔信息，错误页应统一。</li>
</ul>

<h2>三类手法对照表</h2>

<table>
    <thead>
        <tr><th>场景</th><th>难点</th><th>常见转向</th></tr>
    </thead>
    <tbody>
        <tr>
            <td>date_format 日期</td>
            <td>双参数闭合；报错被框架吃掉；日期条件可能无行</td>
            <td>子查询 + 时间盲注（sleep / benchmark）</td>
        </tr>
        <tr>
            <td>orderType 等排序参数</td>
            <td>函数与 sleep 过滤严</td>
            <td>内联注释 + benchmark + 派生表子查询</td>
        </tr>
        <tr>
            <td>身份证拼接查询</td>
            <td>列名型闭合；AND/OR 过滤</td>
            <td><code>||</code> 布尔差异、反引号报错、HEX LIKE</td>
        </tr>
    </tbody>
</table>

<h2>防御清单（开发 / 运维可直接用）</h2>

<ol>
    <li>全站 SQL 使用<strong>预编译参数</strong>；动态列名/表名仅限白名单映射。</li>
    <li>ORM 的 <code>whereRaw</code>、报表拼接 SQL 做代码评审与静态扫描。</li>
    <li>数据库账号<strong>最小权限</strong>，业务库禁用 FILE、SUPER 等高危能力。</li>
    <li>WAF 作为深度防御一层，规则要随误报迭代，不能替代安全编码。</li>
    <li>对列表、导出、身份查询类接口做<strong>访问频率与异常耗时</strong>监控（盲注往往拉高 P99）。</li>
</ol>

<h2>参考</h2>

<ul>
    <li>案例思路来源：<a href="https://mp.weixin.qq.com/s/TAAL5RZzN-XuVMVQ1l83ag" target="_blank" rel="noopener noreferrer">这个 SQL 注入有点东西（微信公众号）</a></li>
    <li>OWASP SQL Injection Prevention Cheat Sheet（预编译与防御总览）</li>
</ul>

<blockquote><p>渗透测试与漏洞验证应在<strong>合法授权</strong>范围内进行。本文目的是帮助防守方理解攻击面形态；任何未授权访问数据的行为可能违反法律与平台规则。</p></blockquote>
HTML,
    ],
    [
        'title' => 'CVE-2026-114952 应急：MySQL 未认证数据篡改（CVSS 9.1）——11 月 CSPU 补丁与暴露面收敛',
        'slug' => 'mysql-cve-2026-114952-unauthenticated-tamper',
        'category' => 'tech-analysis',
        'status' => 'scheduled',
        'published_at' => '2026-12-01 08:00:00',
        'tags' => 'MySQL, CVE, 数据库安全, 运维, 漏洞修复, Oracle CSPU',
        'excerpt' => 'Oracle 2026 年 11 月关键补丁更新披露 CVE-2026-114952：MySQL「客户端程序」组件在未认证、网络可达条件下可越权篡改与读取数据（CVSS 9.1）。8.4 已发布安全小版本 8.4.13.1（2026-11-24），9.7 分支修复包尚未齐全；MySQL 8.0 已无安全补丁。本文整理官方进展、同批高危项与 0–24h 自查加固清单。',
        'content' => <<<'HTML'
<p>2026 年 11 月 24 日，Oracle 随<strong>2026 年 11 月关键补丁更新（Critical Patch Update, CSPU）</strong>发布 MySQL Community Server 安全修复，其中 <strong>CVE-2026-114952</strong> 被评为 <strong>CVSS 3.1 9.1（Critical）</strong>：攻击者在<strong>无需凭据</strong>、<strong>网络可达</strong>的前提下，可经多种协议在受影响组件上<strong>越权创建、删除、修改关键数据</strong>，并读取其可访问范围内的数据（机密性、完整性高；可用性无影响）。</p>

<p>与常见「3306 协议解析 RCE」叙事不同，Oracle 将该缺陷归类在随 Server 分发的<strong>「客户端程序（Client programs）」</strong>组件——命令行工具与相关连接路径也需纳入资产清单。当前公开情报显示：<strong>尚无在野利用与公开 EXP</strong>，但 11 月补丁矩阵显示<strong>8.4 LTS 已有修复线（含 8.4.13.1 安全更新）</strong>，而<strong>9.7 等分支部分环境仍可能「想升升不上」</strong>，需先靠网络侧收敛。正文在<a href="https://mp.weixin.qq.com/s/TdR0o69G0cF2JRAMPlKK5Q" target="_blank" rel="noopener noreferrer">社区预警稿</a>与 Oracle / MySQL 官方公告基础上重写，便于本站搜索与值班交接。</p>

<blockquote><p><strong>2026-11-29 核对要点：</strong>MySQL <a href="https://dev.mysql.com/doc/relnotes/mysql/8.4/en/news-8-4-13-1.html" target="_blank" rel="noopener noreferrer">8.4.13.1（2026-11-24）</a> 标注为 <em>Critical Security Patch Update</em>，与本月 CSPU 同步。发行版用户（如 Ubuntu <code>mysql-server-8.4</code> 安全通告）应以<strong>自己渠道</strong>的修复版本为准，勿只对照大版本号。</p></blockquote>

<h2>一分钟结论（给负责人）</h2>

<ul>
    <li><strong>漏洞点</strong>：客户端程序组件；未认证 + 网络可达 → 数据完整性 / 机密性高危。</li>
    <li><strong>评分</strong>：CVSS 3.1 <strong>9.1</strong>；暂无公开 POC / 在野利用报道（仍以官方矩阵与本地暴露面为准）。</li>
    <li><strong>版本</strong>：8.4.0–8.4.13、9.7.0–9.7.4、26.x 等在官方影响表内——<strong>请以</strong> <a href="https://dev.mysql.com/community/security/advisories/" target="_blank" rel="noopener noreferrer">MySQL Security Advisories</a> 与 <a href="https://www.oracle.com/security-alerts/cpunov2026.html" target="_blank" rel="noopener noreferrer">Oracle November 2026 CPU</a> 最新勘误为准。</li>
    <li><strong>8.0 用户</strong>：2026 年 4 月起仅 Sustaining Support，<strong>不再提供安全补丁</strong>——处置是迁移到 8.4 LTS，而不是等下一版 8.0。</li>
    <li><strong>同批别漏</strong>：MySQL Shell <strong>CVE-2026-115557（9.8）</strong>、打包组件 <strong>CVE-2026-92392（8.1）</strong> 与本次 CSPU 一并规划升级。</li>
    <li><strong>0–24h 首选</strong>：<strong>收敛 3306 暴露</strong>（禁止公网、收紧 <code>bind-address</code>、清理 <code>host='%'</code> 高权限账号），再谈滚动补丁。</li>
</ul>

<h2>官方修复进展（相对社区稿的补充）</h2>

<table>
    <thead>
        <tr><th>分支 / 产品</th><th>处置要点</th></tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>MySQL 8.4 LTS</strong></td>
            <td>已发布 <strong>8.4.13.1（2026-11-24）</strong> 安全更新，Release Notes 标明本月 <strong>Critical Security Patch Update</strong>，升级前确认复制拓扑与停机窗口。</td>
        </tr>
        <tr>
            <td><strong>MySQL 9.7</strong></td>
            <td>社区预警指出：部分 9.7 修复包在预警时尚未齐套——升级前在官方矩阵核对<strong>你方确切小版本</strong>是否已有对应修复 build。</td>
        </tr>
        <tr>
            <td><strong>MySQL Cluster</strong></td>
            <td>与 Server 共用版本线，按 Cluster 矩阵逐项清点，勿只升 SQL 节点漏管理节点。</td>
        </tr>
        <tr>
            <td><strong>MySQL 8.0</strong></td>
            <td><strong>无新安全补丁</strong>；留在 8.0 等于结构性风险，应列入迁移项目而非「等下个月 CPU」。</td>
        </tr>
        <tr>
            <td><strong>Linux 发行版包</strong></td>
            <td>使用 <code>apt</code> / <code>yum</code> 安装时，以发行版 <code>USN</code> / <code>RHSA</code> 为准，核对是否同时覆盖 Shell 与 Server。</td>
        </tr>
    </tbody>
</table>

<h2>受影响前提与误区</h2>

<ul>
    <li><strong>网络可达</strong>：能从不可信网段连上 MySQL 监听端口（含误暴露到公网的 3306）。</li>
    <li><strong>不只盯 mysqld</strong>：仅安装 <code>mysql-client</code>、批处理机、备份跳板机上的 Client 工具链亦在「客户端程序」评估范围内。</li>
    <li><strong>无凭据不等于无风险</strong>：CVE 描述为未认证场景；宽松 ACL、隧道误配会把「内网库」变成可达目标。</li>
    <li><strong>没有文件落盘 IOC</strong>：监测重点在<strong>异常来源的连接</strong> + 随后出现的 DDL / 授权变更 / 大批量 DML。</li>
</ul>

<h2>自查清单（授权范围内）</h2>

<h3>1. 版本与分支</h3>

<pre><code>mysql --version
mysql -e "SELECT VERSION();" 2>/dev/null
ps -ef | grep -i '[m]ysqld'
docker ps --format '{{.Names}}\t{{.Image}}' 2>/dev/null | grep -iE 'mysql|mariadb'
dpkg -l 2>/dev/null | grep -iE 'mysql-server|mysql-client|mysql-shell'
rpm -qa 2>/dev/null | grep -iE 'mysql-community|mysql-server'</code></pre>

<h3>2. 暴露面</h3>

<pre><code>ss -lntp | grep 3306
grep -rE '^\s*(bind-address|skip-networking)' /etc/mysql/ 2>/dev/null</code></pre>

<p>在库内检查宽泛授权：</p>

<pre><code>SELECT user, host FROM mysql.user WHERE host IN ('%', '0.0.0.0');</code></pre>

<h3>3. 日志侧信号</h3>

<pre><code>grep -aiE 'access denied|aborted connection' /var/log/mysql/error.log 2>/dev/null | tail -30
grep -aiE 'drop |truncate |alter |grant ' /var/log/mysql/*.log 2>/dev/null | tail -30</code></pre>

<p>优先级建议：<strong>公网可达 + 版本在影响区间</strong> → 最高；<strong>仍跑 8.0</strong> → 高（迁移项）；<strong>仅应用子网访问</strong> → 按常规划窗口升级。</p>

<h2>处置时间轴</h2>

<h3>0–24 小时：先断暴露</h3>

<ul>
    <li>安全组 / 防火墙 / 云厂商 ACL：<strong>3306 不对互联网开放</strong>，仅允许应用与安全运维网段。</li>
    <li>能升到 <strong>8.4.13.1</strong>（或发行版等价安全包）的实例先纳入变更单；9.7 未出齐包的实例以阻断为主。</li>
    <li>收紧 <code>root@'%'</code> 及不必要的 DDL 权限；与漏洞无关，但会放大被利用后的破坏面。</li>
</ul>

<h3>1–7 天：补丁与同源 CVE</h3>

<ul>
    <li>对照官方矩阵逐实例确认「当前 build → 目标 build」。</li>
    <li>同批升级 <strong>mysql-shell</strong>（CVE-2026-115557）与打包依赖（CVE-2026-92392）。</li>
    <li>开启审计 / 通用日志，记录 DDL、<code>GRANT</code>、跨库大批量 DML。</li>
</ul>

<h3>30 天：版本与架构治理</h3>

<ul>
    <li>数据库选型硬指标：<strong>必须在 Oracle 支持窗口内的 LTS（8.4+）</strong>。</li>
    <li>运维访问走跳板与审计；开发禁止直连生产。</li>
    <li>将「清点 → 停机升级 → 复制校验 → 回滚演练」固化为季度演练。</li>
</ul>

<h2>参考链接（以官网最新为准）</h2>

<ul>
    <li>Oracle Critical Patch Update（2026 年 11 月）：<a href="https://www.oracle.com/security-alerts/cpunov2026.html" target="_blank" rel="noopener noreferrer">cpunov2026.html</a></li>
    <li>MySQL Community 安全公告索引：<a href="https://dev.mysql.com/community/security/advisories/" target="_blank" rel="noopener noreferrer">Security Advisories</a></li>
    <li>MySQL 8.4.13.1 发行说明：<a href="https://dev.mysql.com/doc/relnotes/mysql/8.4/en/news-8-4-13-1.html" target="_blank" rel="noopener noreferrer">news-8-4-13-1.html</a></li>
    <li>CVE 记录：<a href="https://www.cve.org/CVERecord?id=CVE-2026-114952" target="_blank" rel="noopener noreferrer">CVE-2026-114952</a></li>
    <li>Percona 对 11 月 CSPU 的解读：<a href="https://www.percona.com/blog/oracle-november-2026-cspu-mysql/" target="_blank" rel="noopener noreferrer">November 2026 CSPU – MySQL</a></li>
    <li>社区预警原文：<a href="https://mp.weixin.qq.com/s/TdR0o69G0cF2JRAMPlKK5Q" target="_blank" rel="noopener noreferrer">微信公众号</a></li>
</ul>

<blockquote><p>本文仅供企业<strong>授权</strong>安全自查与变更规划。漏洞编号、影响版本与修复 build 随 Oracle 勘误可能更新，实施补丁前请再次打开上述官方链接核对。CNVD 等国内编号若尚未收录，可在总局平台用 CVE 号检索补录情况。</p></blockquote>
HTML,
    ],
];
