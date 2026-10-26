<?php

/*
|--------------------------------------------------------------------------
| Java 安全应急文章种子数据
|--------------------------------------------------------------------------
|
| 素材：掘金《继 PHP 之后，JAVA 也爆出了重大安全漏洞！》(苏三说技术)，
| 并按 NVD / Oracle Security Alert 的公开记录重新核对、重组为两篇：
|   1. 解读篇：这个漏洞到底坏在哪、谁会真的暴露；
|   2. 处置篇：版本台账、升级顺序、无法升级时的收敛与排查。
|
| 供 JavaSecurityPostSeeder 使用：按 slug 幂等写入，重复执行只更新标题、摘要与正文，
| 不会覆盖后台手工改过的发布时间与浏览量。
|
| 正文只用 article-body 已有样式的标签，文本里的「<」必须写成 &lt;。
|
*/

return [
    [
        'title' => 'JDK 全线告急：CVE-2026-91403 到底坏在哪，谁会真的被打到',
        'slug' => 'cve-2026-91403-jsse-jdk-analysis',
        'category' => 'backend',
        'cover' => '/images/posts/cve-2026-91403-jsse-jdk-analysis-cover.webp',
        'tags' => 'Java, 安全, 运维, JDK',
        'excerpt' => '2026 年 10 月 21 日 Oracle 发布紧急安全警报：JSSE 组件存在 CVE-2026-91403，CVSS 3.1 评分 9.1，JDK 8u511 到 27.0.1 全线受影响。它和同一周的 PHP2SHELL 性质完全不同——没有 PoC、没有根因细节，评级却是 CWE-327。这篇文章把官方事实、网络传言和真实暴露面分开讲清楚。',
        'content' => <<<'HTML'
<p>2026 年 10 月 21 日，Oracle 在主 Critical Patch Update 之外单独发布了一个紧急安全警报：<strong>CVE-2026-91403</strong>，组件是 <strong>JSSE</strong>（Java Secure Socket Extension），CVSS 3.1 基础分 <strong>9.1</strong>，影响 Oracle Java SE、Oracle GraalVM for JDK 与 Oracle GraalVM Enterprise Edition。</p>

<p>它和同一周的 PHP2SHELL 撞在一起，容易被讲成「Java 也不安全了」。但两者的处置节奏完全不同：PHP 那次是补丁和 PoC 同天出现，这次是<strong>评分很高、细节极少、暂时没有公开利用</strong>。判断该多急，得先把事实和推测分开。</p>

<h2>一、先看官方口径，别看转述</h2>

<table>
    <thead>
        <tr><th>项目</th><th>官方数据</th></tr>
    </thead>
    <tbody>
        <tr><td>CVE</td><td>CVE-2026-91403</td></tr>
        <tr><td>组件</td><td>JSSE（Java Secure Socket Extension）</td></tr>
        <tr><td>弱点分类</td><td>CWE-327：使用有缺陷或有风险的加密算法</td></tr>
        <tr><td>CVSS 3.1</td><td>9.1（CRITICAL），AV:N / AC:L / PR:N / UI:N / S:U / C:H / I:H / A:N</td></tr>
        <tr><td>NVD 记录时间</td><td>2026-10-21 22:16 UTC 发布，状态仍是 <code>Awaiting Analysis</code></td></tr>
        <tr><td>CISA SSVC</td><td>可自动化利用：是；技术影响：完全；已观测在野利用：<strong>无</strong></td></tr>
    </tbody>
</table>

<p>把向量翻译成人话：<strong>网络可达、不需要账号、不需要用户点任何东西、复杂度低</strong>；一旦成功，可以读取和篡改数据（机密性与完整性都是 High），但<strong>不会造成服务中断</strong>（可用性无影响）。</p>

<p>最后这一条特别关键：<strong>服务不会挂，监控不会响</strong>。这意味着「网站还活着」不能作为「没被打」的证据。</p>

<h2>二、CWE-327 是比「输入没校验」更麻烦的定性</h2>

<p>网上流传的解读里，最常见的说法是「JSSE 对某些输入校验不严」。这个方向听起来合理，但和官方给出的 CWE-327 对不上——CWE-327 说的是<strong>密码学算法/原语层面的问题</strong>，不是业务参数校验。</p>

<p>JSSE 的职责是 TLS：握手协商、套件选择、证书链校验、密钥交换。这些环节一旦用了不该用的算法，或者对算法强度的判断出错，后果不是「某个接口被绕过」，而是<strong>整条加密通道的可信度下降</strong>。</p>

<blockquote>
    <p>必须说清楚：Oracle 没有公布根因，NVD 也没有给出 CPE 配置节点，更没有公开的 PoC。任何具体到「发哪种报文能触发」的描述，目前都属于推测。本文只讨论官方已确认的部分，以及基于组件职责能推断出的暴露面。</p>
</blockquote>

<h2>三、受影响版本：从 8u511 一直排到 27.0.1</h2>

<table>
    <thead>
        <tr><th>产品线</th><th>受影响版本</th></tr>
    </thead>
    <tbody>
        <tr><td>Oracle Java SE</td><td>8u511、8u511-perf、11.0.33、17.0.21、21.0.13、25.0.5、27.0.1</td></tr>
        <tr><td>Oracle GraalVM for JDK</td><td>17.0.21、21.0.13</td></tr>
        <tr><td>Oracle GraalVM Enterprise</td><td>21.3.20</td></tr>
    </tbody>
</table>

<p>注意两点：</p>

<ul>
    <li>这是<strong>季度 CPU 之外的第二个警报</strong>。10 月 20 日的 CPU 已经发布过一轮更新，而这些版本号恰恰就是那轮更新后的版本——也就是说「我上周刚打过补丁」不代表没事。</li>
    <li>OpenJDK 各发行版（Temurin、Corretto、Zulu、Liberica）的版本编号和 Oracle 不一致，跟进通常要 1–3 天。<strong>不要照抄 Oracle 的版本号去核对发行版</strong>，去发行版自己的安全公告页查。</li>
</ul>

<p>自查只需要一条命令，但要多查几处：</p>

<pre><code>java -version
# 容器镜像、CI 构建机、中间件自带的运行时都算
find / -maxdepth 4 -type f -name java 2&gt;/dev/null | head -20</code></pre>

<h2>四、谁真的暴露：三类部署最危险</h2>

<h3>1. Java 进程自己终止 TLS</h3>

<p>Spring Boot 内嵌 Tomcat 开 8443、Netty 直接对外提供 HTTPS、gRPC 走 TLS——这类「TLS 在 JVM 里终结」的部署，攻击面直接落在 JSSE 上。这是最高优先级。</p>

<h3>2. Java 作为 TLS 客户端去连别人</h3>

<p>很多人只盯着「我有没有对外开 HTTPS」，忽略了出方向：连数据库的 SSL、调第三方支付/短信/对象存储的 HTTPS 客户端，走的也是 JSSE。这类链路位于内网，但攻击者一旦在链路上有位置（同网段、被控的中间设备、被劫持的 DNS），效果一样。</p>

<h3>3. 客户端沙箱场景</h3>

<p>官方描述里专门提到：加载并执行不可信代码、依赖 Java 沙箱做隔离的客户端部署（Java Web Start、Applet）同样适用。这类场景在政企内网仍有存量。</p>

<h3>相对安全，但别当护身符</h3>

<p>如果 TLS 由 Nginx / 硬件负载均衡终止，Java 只跑内网 HTTP，那么 JSSE 的直接暴露面确实小很多。但这只是<strong>降低暴露</strong>，不是修复：JSSE 仍在处理内部调用、数据库连接、缓存集群通信。</p>

<h2>五、和 PHP2SHELL 比，这次该多急</h2>

<table>
    <thead>
        <tr><th>维度</th><th>PHP2SHELL（CVE-2026-109618/109619）</th><th>CVE-2026-91403</th></tr>
    </thead>
    <tbody>
        <tr><td>攻击前置条件</td><td>一个 multipart 请求</td><td>网络可达 + 使用受影响 JSSE 功能</td></tr>
        <tr><td>公开利用</td><td>mod_php 已实证，PoC 同日出现</td><td>暂无公开 PoC，CISA 记录为未观测到在野利用</td></tr>
        <tr><td>可见性</td><td>进程崩溃、OOM 报错，日志会响</td><td>可用性无影响，运行期几乎无声</td></tr>
        <tr><td>修复动作</td><td>升级 PHP + 重启 worker</td><td>升级 JDK，需要兼容性回归</td></tr>
        <tr><td>合理窗口</td><td>24 小时内</td><td>公网 TLS 侧 24–72 小时，其余本周内</td></tr>
    </tbody>
</table>

<p>我的判断：<strong>不需要停业务抢修，但不能拖过本周</strong>。理由是没有在野利用，所以不必半夜停机；但 CWE-327 加上「可自动化、完全技术影响」，一旦 PoC 出现，暴露的是一整代 JDK，且现场不会报警。</p>

<h2>六、四个常见误解</h2>

<ul>
    <li><strong>「没有 PoC，先放着」</strong>：漏洞的隐蔽性恰恰是风险——没有可用性影响，你不会有任何现场告警。</li>
    <li><strong>「我们都在内网」</strong>：JSSE 也跑在出方向，横向移动与链路劫持都在射程内。</li>
    <li><strong>「刚打过 10 月 CPU」</strong>：这是 CPU 之外的紧急警报，受影响的正是那批更新后的版本。</li>
    <li><strong>「Spring Boot 是最新版就行」</strong>：JDK 是底座，框架版本再新也换不掉 JSSE。</li>
</ul>

<h2>七、接下来做什么</h2>

<p>具体动作我拆到了另一篇：《CVE-2026-91403 处置手册：版本核对、升级顺序与无法升级时的收敛》，包含版本台账命令、灰度升级步骤、验证清单，以及「今天必须上线、暂时动不了 JDK」时的降暴露方案。</p>

<h2>参考</h2>

<ul>
    <li>Oracle Security Alert for CVE-2026-91403（官方，补丁版本以此为准）</li>
    <li>NVD 记录：<a href="https://nvd.nist.gov/vuln/detail/CVE-2026-91403" target="_blank" rel="noopener">nvd.nist.gov/vuln/detail/CVE-2026-91403</a></li>
    <li>OpenJDK Vulnerability Advisory 2026-10-21</li>
    <li>素材来源：掘金《继 PHP 之后，JAVA 也爆出了重大安全漏洞！》（作者：苏三说技术）</li>
</ul>

<blockquote>
    <p>本文按 NVD 记录与公开报道重新整理，技术结论只覆盖官方已确认的范围。补丁版本号、各发行版跟进情况请以 Oracle 警报页与你实际使用的发行版公告为准。</p>
</blockquote>
HTML,
    ],

    [
        'title' => 'CVE-2026-91403 处置手册：版本核对、升级顺序与无法升级时的收敛',
        'slug' => 'cve-2026-91403-upgrade-playbook',
        'category' => 'backend',
        'cover' => '/images/posts/cve-2026-91403-upgrade-playbook-cover.webp',
        'tags' => 'Java, 安全, 运维, 应急响应',
        'excerpt' => 'JDK 升级不是改个版本号：容器镜像、CI 构建机、中间件自带 JRE 都会漏。这份手册给出 30 分钟建立版本台账的方法、公网优先的升级顺序、六项验证清单，以及今天必须上线又动不了 JDK 时的降暴露做法。',
        'content' => <<<'HTML'
<p>上一篇讲清了 CVE-2026-91403 是什么。这一篇只讲怎么做，按「先摸清、再升级、升不了就收敛」的顺序来。</p>

<h2>一、30 分钟建立版本台账</h2>

<p>这一步做不完，后面全是瞎忙。Java 的版本藏在四个地方，逐个查：</p>

<ol>
    <li><strong>业务进程</strong>：每台机器上的 <code>java -version</code>，注意多版本共存时看的是进程实际使用的那个二进制</li>
    <li><strong>容器镜像</strong>：<code>docker images</code> 里带 <code>jdk</code> / <code>jre</code> / <code>temurin</code> / <code>openjdk</code> 的基础镜像，以及构建阶段的多阶段镜像</li>
    <li><strong>中间件自带运行时</strong>：Tomcat、Elasticsearch、Kafka、Jenkins、Nexus、SonarQube 这些自带 JRE 的产品，系统里的 Java 版本和它没有关系</li>
    <li><strong>构建与调度机器</strong>：CI runner、定时任务机、批处理节点——它们同样跑 JSSE</li>
</ol>

<pre><code># 进程视角：谁在用哪个 java
ps -eo pid,comm,args | grep -E '[j]ava' | head -20

# 文件视角：镜像与产品目录里的运行时
find / -maxdepth 5 -type f -name java 2&gt;/dev/null | head -30

# 容器视角
docker images --format '{{.Repository}}:{{.Tag}}' | grep -Ei 'jdk|jre|temurin|openjdk|tomcat'</code></pre>

<p>对照表（Oracle 版本编号，其他发行版请查各自公告）：</p>

<table>
    <thead>
        <tr><th>产品线</th><th>受影响</th><th>修复版本（以官方警报为准）</th></tr>
    </thead>
    <tbody>
        <tr><td>Java SE 8</td><td>8u511、8u511-perf</td><td>8u512 及以后</td></tr>
        <tr><td>Java SE 11</td><td>11.0.33</td><td>11.0.34 及以后</td></tr>
        <tr><td>Java SE 17</td><td>17.0.21</td><td>17.0.22 及以后</td></tr>
        <tr><td>Java SE 21</td><td>21.0.13</td><td>21.0.14 及以后</td></tr>
        <tr><td>Java SE 25</td><td>25.0.5</td><td>25.0.6 及以后</td></tr>
        <tr><td>Java SE 27</td><td>27.0.1</td><td>27.0.2 及以后</td></tr>
        <tr><td>GraalVM for JDK</td><td>17.0.21、21.0.13</td><td>跟随对应 JDK 修复版本</td></tr>
    </tbody>
</table>

<p>提醒：这些编号来自公开报道的整理，<strong>OpenJDK 发行版（Temurin / Corretto / Zulu / Liberica）有自己的编号节奏</strong>，部署前一定去发行版的安全公告页确认，别拿 Oracle 的号直接对。</p>

<blockquote>
    <p>补丁号存在口径差异：Oracle 警报页给出的版本号与部分发行版公告并不完全一致，个别公告里 8u512 仍被列为受影响版本。本文表格仅用于快速对照，<strong>最终以 Oracle 安全警报页和你所用发行版的公告为准</strong>，照抄版本号去升级是本手册唯一不能接受的操作。</p>
</blockquote>

<h2>二、升级顺序：公网 TLS 优先</h2>

<ol>
    <li><strong>备份当前 JDK 与启动参数</strong>：记下 <code>JAVA_HOME</code>、<code>-Xmx</code> 等参数，保留旧版本目录，方便回滚</li>
    <li><strong>按暴露面排序</strong>：自己终止 TLS 的公网服务 → 内网 TLS 服务 → TLS 客户端 → 构建机与客户端</li>
    <li><strong>灰度一台</strong>：先换一台非核心实例，跑通启动与核心接口</li>
    <li><strong>验证握手</strong>：不要只看 <code>java -version</code>，要真的建立一次 TLS 连接（见下一节）</li>
    <li><strong>回归业务</strong>：HTTPS 出站调用、双向 TLS、数据库 SSL、回调验签、客户端证书</li>
    <li><strong>全量并观察</strong>：重点看证书相关异常、握手失败率、超时率</li>
</ol>

<pre><code># 切换版本（以发行版实际路径为准）
export JAVA_HOME=/usr/lib/jvm/temurin-21-jdk
systemctl restart your-app

# 用 openssl 从外部验证握手与证书链
openssl s_client -connect 127.0.0.1:8443 -servername your.domain -tls1_3 -brief &lt;/dev/null

# 查看生效的 TLS 相关属性
java -XshowSettings:properties -version 2&gt;&amp;1 | grep -Ei 'java.version|jdk.tls'</code></pre>

<h2>三、六项验证清单</h2>

<ul>
    <li><code>java -version</code> 输出的是修复版本，且进程用的就是这个二进制</li>
    <li><code>java -XshowSettings:properties -version</code> 里 <code>java.home</code> 指向新目录</li>
    <li>外部 <code>openssl s_client</code> 能完成握手，证书链完整、无警告</li>
    <li>应用日志里没有新增 <code>SSLHandshakeException</code> / <code>CertPathValidatorException</code></li>
    <li>数据库 SSL、第三方 HTTPS 调用、双向 TLS 全部通畅</li>
    <li>客户端证书 / 自签证书场景未被新版本策略误伤（这类问题通常在此次升级后才暴露）</li>
</ul>

<h2>四、今天就要上线，又动不了 JDK</h2>

<p>先说结论：<strong>官方没有提供缓解措施</strong>。下面三条都是降低暴露面，不是修复，别写进验收结论里。</p>

<table>
    <thead>
        <tr><th>做法</th><th>收益</th><th>代价 / 局限</th></tr>
    </thead>
    <tbody>
        <tr><td>TLS 前移到 Nginx / 负载均衡，Java 只跑内网 HTTP</td><td>直接消掉「JVM 终止 TLS」这条最危险路径</td><td>改动大，需要处理真实 IP、超时、WebSocket</td></tr>
        <tr><td>收紧入站/出站白名单，只放可信网段</td><td>把「网络可达」这个前提打掉</td><td>内网横向仍然存在</td></tr>
        <tr><td>加强数据访问审计与出站流量监控</td><td>这类漏洞无可用性影响，只能靠数据侧发现</td><td>只能发现，不能阻止</td></tr>
    </tbody>
</table>

<p>如果只能做一件事：把公网入口的 TLS 交给反向代理，Java 退回内网 HTTP。这一步能砍掉绝大部分暴露面，而且不依赖 JDK 版本。</p>

<h2>五、怎么判断有没有已经被利用</h2>

<p>因为可用性无影响，传统的「服务是否存活、CPU 是否飙升」监控基本无效。要往数据侧看：</p>

<ul>
    <li>数据库审计日志里的异常查询、批量导出、非工作时间访问</li>
    <li>出站连接中的陌生 IP、异常 SNI、非预期端口</li>
    <li>证书校验相关告警突然增多，或 <code>javax.net.debug=ssl</code> 调试日志里出现异常协商</li>
    <li>同一账号/服务在多地的并发访问</li>
</ul>

<p>怀疑被入侵时，保留现场（日志、内存镜像、镜像版本），再按常规应急流程走，别急着清日志重启。</p>

<h2>六、谁 / 做什么 / 什么时候</h2>

<table>
    <thead>
        <tr><th>角色</th><th>动作</th><th>时限</th></tr>
    </thead>
    <tbody>
        <tr><td>运维</td><td>建立 JDK 版本台账（含容器、中间件、CI）</td><td>今天</td></tr>
        <tr><td>后端</td><td>确认哪些服务自己终止 TLS、哪些走 TLS 出站</td><td>今天</td></tr>
        <tr><td>运维 + 后端</td><td>公网 TLS 服务升级并验证握手</td><td>24–72 小时</td></tr>
        <tr><td>运维</td><td>内网服务、TLS 客户端、构建机升级</td><td>本周</td></tr>
        <tr><td>安全</td><td>数据访问审计与出站监控加固</td><td>本周</td></tr>
    </tbody>
</table>

<h2>参考</h2>

<ul>
    <li>Oracle Security Alert for CVE-2026-91403（补丁版本与受影响范围以此为准）</li>
    <li>NVD 记录：<a href="https://nvd.nist.gov/vuln/detail/CVE-2026-91403" target="_blank" rel="noopener">nvd.nist.gov/vuln/detail/CVE-2026-91403</a></li>
    <li>OpenJDK Vulnerability Advisory 2026-10-21</li>
    <li>各发行版安全公告：Eclipse Temurin、Amazon Corretto、Azul Zulu、BellSoft Liberica</li>
</ul>

<blockquote>
    <p>文中命令仅用于自查与升级验证，执行前请先在测试环境确认；版本号与发行版差异请以官方公告为准。</p>
</blockquote>
HTML,
    ],
];
