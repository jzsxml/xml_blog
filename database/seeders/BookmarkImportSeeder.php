<?php

namespace Database\Seeders;

use App\Models\Bookmark;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 把浏览器导出的书签 HTML 批量导入「收藏夹」，并按网址重新归类。
 *
 * 归类规则写在下面的 RULES 里：先按域名匹配（最可靠），再退回「域名 + 路径 + 标题」
 * 关键词匹配，命中即停；没命中的落到「未分类」，日志里会列出，方便继续补规则。
 *
 * 用法：
 *   php artisan db:seed --class=BookmarkImportSeeder
 *   BOOKMARK_IMPORT_FILE=/绝对路径/xx.html php artisan db:seed --class=BookmarkImportSeeder
 *   BOOKMARK_IMPORT_ROLLBACK=1 php artisan db:seed --class=BookmarkImportSeeder   # 撤销导入
 *
 * 幂等：按 url 判断，已存在的只补分类标签，不改动标题、简介与已有标签；
 * 重复执行不会产生重复记录，也不会覆盖后台手工维护过的内容。
 */
class BookmarkImportSeeder extends Seeder
{
    /**
     * 分类规则：分类名 => 关键词数组（小写，子串匹配，从上到下先命中先归类）。
     *
     * @var array<string, list<string>>
     */
    protected const RULES = [
        // 微信 / 支付 / 短信 / 风控等开放接口
        '微信开发与支付' => [
            'weixin', 'wechat', 'wxno', 'easywechat', 'alipay', 'geetest',
            'yunpian', 'work.weixin', 'exmail.qq', 'sogou.com/weixin', 'talelin',
        ],

        // AI 对话、绘画与语音
        'AI 工具' => [
            'ai-bot', 'viggle', 'soundviewai', 'doubao', 'hailuo', 'xfyun',
            'zhile.io', 'kaiyi.cool', 'jinshutuan', 'chat2.', 'modelviewer', 'deepseek', 'openai',
        ],

        // 前端框架、UI 库与动效
        '前端与 UI 框架' => [
            'vuejs', 'react', 'nextjs', 'nuxtjs', 'bootcss', 'tailwind', 'element.eleme',
            'iviewui', 'layui', 'amazeui', 'semantic-ui', 'ant.design', 'jiaminghi', 'antv',
            'swiper.com', 'fullpage', 'superslide', 'mui.com', 'dcloud', 'weui', 'wuxui',
            'graceui', 'hippyjs', 'redux', 'gatsbyjs', 'hexo.io', 'gohugo', 'threejs',
            'gsap.com', 'brm.io', 'krpano', 'animista', 'gradienthunt', 'cardinalcss',
            'chokcoco', 'lhammer', 'bqrdh', 'jq22', 'airbnb.io', 'docschina',
            'jeasyui', 'baomitu', 'bootcdn', 'cdn.bytedance', 'datav.aliyun',
        ],

        // PHP / Laravel / ThinkPHP 等后端框架与 CMS
        '后端与 PHP 框架' => [
            'php.cn', 'laravel', 'thinkphp', 'fastadmin', 'yiichina', 'workerman',
            'slimframework', 'codeigniter', 'typecho', 'wordpress', 'grav', 'flarum',
            'dcatadmin', 'ruoyi', 'metinfo', 'wagtail', 'composer', 'packagist',
            'p2hp', 's575.com', 'toyean', 'shopxo', 'easywechat', 'pxmu',
        ],

        // 数据库、Python / Go / Rust 等语言与爬虫
        '数据库与后端语言' => [
            'mysqlzh', 'pandas', 'pydata', 'djangobook', 'django', 'helloflask', 'flask',
            'huangz', 'zerorust', 'cnpython', 'cuiqingcai', 'foofish', 'goobe', 'zxuqian',
            'kuangstudy', 'sqlmap', 'httpbin', 'freeproxy',
        ],

        // 官方文档、教程与速查
        '开发文档与教程' => [
            'mozilla', 'w3school', 'w3cschool', 'biancheng.net', 'runoob', 'caniuse',
            'css-tricks', 'liaoxuefeng', 'ruanyifeng', 'es6.', 'roadmap.sh', 'jspang',
            'nodejs.cn', 'npmjs', 'libraries.io', 'jb51', 'osgeo', 'kancloud', 'bookstack',
            '51yip', 'codeguide', 'meet99', 'phpcomposer', 'jingyan.baidu', 'cs.usfca.edu',
            'lbsyun.baidu', 'baidu.com/s?wd=',
        ],

        // 博客、社区与问答
        '技术社区与博客' => [
            'cnblogs', 'csdn', 'jianshu', 'juejin', 'segmentfault', 'stackoverflow',
            'bbsmax', 'oschina', 'learnku', 'cnodejs', 'freebuf', 'zhangxinxu', 'shanyue',
            'alonesky', 'luckly-mjw', 'dovov', 'shiyit', 'yongsy', 'thosefree', 'zhihu',
            'bbs', 'blog.', 'cpengx', 'tbadc', 'myfpga', 'ngui.cc', '51cto', 'evget',
        ],

        // 代码托管与开源仓库
        '代码托管与开源' => [
            'github', 'gitee', 'gitcode', 'coding.net', 'e.coding', 'code.aliyun',
            'gitclone', 'git.weixin',
        ],

        // 服务器、面板、域名与站点运维
        '服务器与运维' => [
            'bt.cn', 'xp.cn', 'myhostadmin', '69dns', 'whois', 'cloud.tencent',
            'developer.aliyun', 'kaifa.baidu', 'scanner.baidu', '39.97.', '110.40.',
            '192.168.', 'zentao', '400539', 'cip.cc', 'myssl', 'dapanyuntu', 'mirrors.',
            'it8.com', 'lrfc.vip', '73so', 'beesproxy', 'dmz.', 's575', 'iis8',
            'lyseo', 'matomo', 'cz88', 'deepin',
        ],

        // 在线转换、编码、图片与文档处理工具
        '在线工具' => [
            'bejson', 'sojson', 'cmd5', 'somd5', 'wiicha', 'bmcx', 'tool.', 'toolfk',
            '67tool', 'convertio', 'cloudconvert', 'alltoall', 'smallpdf', 'pdfdo',
            'iloveimg', 'tinypng', 'squoosh', 'base64', 'rapidtables', 'codebeautify',
            'dute.org', 'ofmonkey', 'processon', 'mubu', '135editor', 'xbeibeix',
            'bestvideow', 'ttsmaker', 'bitbug', 'iconfont', 'visioncortex', '8688pic',
            'lanhuapp', 'figma', 'jisuapi', 'moxuangenet', 'bfw.wiki', 'u.tools',
            'qwerty.', 'yuque', 'lbs.qq', 'vvhan',
        ],

        // 设计素材、图标与图片库
        '设计素材与图标' => [
            'uihtm', '17sucai', 'lanrentuku', 'lanrenzhijia', '78moban', 'chinaz.com',
            'freepik', 'pexels', 'pixabay', 'alibabafont', 'tuzhidian', 'iconly',
            'undraw', 'madewith', 'zglmzx', 'favopen', 'dytools',
            'jzm', 'fkw.com', 'ysjianzhan', 'zhipaiwu', 'htmlqietu', 'mb5u',
        ],

        // 电子书、学术与教育
        '电子书与学习' => [
            'gutenberg', 'shuge', 'dushupai', 'homeofbook', 'xuebapan', 'bzfxw', 'cnki',
            'ncpssd', 'ixueshu', 'crup', 'tup.com', 'cmpedu', 'ituring', 'pep.', 'bp.pep',
            'book5678',
            'study.163', 'kaoyaaiedu', 'htknow', 'bmpx', 'zxx.edu', 'ywyj', 'zhulu86',
            'shiyit', 'jinyongci', 'bzfxw.com',
        ],

        // 网盘、磁力与资源下载
        '网盘与资源下载' => [
            'pan.', 'pansoso', 'pansoo', 'bt1207', 'skrbt', 'dy23', 'zzb06',
            'banshujiang', 'inpandora', 'caidaome', 'youxuansou',
        ],

        // 资讯、热榜与影音娱乐
        '资讯与娱乐' => [
            '36kr', 'sspai', 'ithome', 'guancha', 'weibo', 'douban', 'tieba', 'bilibili',
            'iesdouyin', 'douyin', 'yikm', 'tvff', 'medium.com', 'feishu', 'yulegeyu',
            'dapanyuntu', 'bdxsh', 'growthman',
        ],

        // 政务、标准与公共服务
        '政务与公共服务' => [
            'gov.cn', '12377', 'cods.org', 'mnr.gov', 'miit.gov', 'nmc.cn', 'weather.com.cn',
            'qweather', 'wttr.in',
        ],

        // 购物与生活服务
        '购物与生活' => [
            'taobao', 'tmall', 'jd.com', 'pinduoduo', 'fhxwvip', 'youzan', 'minew',
            'wps.cn', 'yandex', 'temporary-email', 'email10min', 'pixso',
        ],
    ];

    /**
     * 兜底分类。
     */
    protected const FALLBACK = '未分类';

    /**
     * 数据文件默认位置（可用 BOOKMARK_IMPORT_FILE 覆盖）。
     */
    protected const DEFAULT_FILE = 'seeders/data/favorites_2025_11_12.html';

    public function run(): void
    {
        $path = (string) (getenv('BOOKMARK_IMPORT_FILE') ?: database_path(self::DEFAULT_FILE));

        if (! is_file($path)) {
            $this->command?->error("找不到书签文件：{$path}");

            return;
        }

        $html = (string) file_get_contents($path);
        $parsed = $this->parse($html);

        if ($parsed['items'] === []) {
            $this->command?->error('没有从文件里解析到任何书签，请确认是浏览器导出的书签 HTML。');

            return;
        }

        if ($this->shouldRollback()) {
            $this->rollback($parsed['items']);

            return;
        }

        $this->import($parsed['items'], $parsed['stats']);
    }

    /**
     * 解析书签 HTML：逐条取出链接，并记录它所在的原始目录。
     *
     * @return array{items: list<array{title: string, url: string, folder: string}>, stats: array<string, int>}
     */
    protected function parse(string $html): array
    {
        $pattern = '/<DT><H3[^>]*>(?<folder>.*?)<\/H3>'
            .'|<DT><A\s+HREF=(?:"(?<url1>[^"]*)"|\'(?<url2>[^\']*)\'|(?<url3>[^\s>]+))[^>]*>(?<title>.*?)<\/A>'
            .'|<DL[^>]*>|<\/DL>/is';

        $items = [];
        $seen = [];
        $stats = [
            'anchors' => 0,
            'duplicated' => 0,
            'invalid' => 0,
            'truncated' => 0,
        ];

        $stack = [];
        $pending = null;

        preg_match_all($pattern, $html, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $token = $match[0];

            if (($match['folder'] ?? '') !== '') {
                // <DT><H3>标题</H3>：下一个 <DL> 会把该目录压入栈
                $pending = $this->clean($match['folder']);

                continue;
            }

            if (str_starts_with(strtoupper($token), '<DL')) {
                $stack[] = $pending ?? '';
                $pending = null;

                continue;
            }

            if (str_starts_with(strtoupper($token), '</DL')) {
                array_pop($stack);

                continue;
            }

            $url = (string) ($match['url1'] ?? '') ?: ((string) ($match['url2'] ?? '') ?: (string) ($match['url3'] ?? ''));

            if ($url === '') {
                continue;
            }

            $stats['anchors']++;

            // 只收 http(s)：javascript: / place: / 内网协议等一律跳过
            if (! preg_match('#^https?://#i', $url)) {
                $stats['invalid']++;

                continue;
            }

            $key = mb_strtolower($url);

            if (isset($seen[$key])) {
                $stats['duplicated']++;

                continue;
            }

            $seen[$key] = true;

            $title = $this->clean($match['title'] ?? '');

            if ($title === '') {
                $title = (string) parse_url($url, PHP_URL_HOST);
            }

            if (mb_strlen($title) > 100) {
                $title = mb_substr($title, 0, 97).'...';
                $stats['truncated']++;
            }

            if (mb_strlen($url) > 500) {
                $stats['invalid']++;

                continue;
            }

            $items[] = [
                'title' => $title,
                'url' => $url,
                'folder' => implode(' / ', array_filter($stack)),
            ];
        }

        return ['items' => $items, 'stats' => $stats];
    }

    /**
     * 写入收藏夹：新链接入库并打分类标签；已存在的只补标签。
     *
     * @param  list<array{title: string, url: string, folder: string}>  $items
     * @param  array<string, int>  $stats
     */
    protected function import(array $items, array $stats): void
    {
        $created = 0;
        $tagged = 0;
        $counts = [];
        $managed = $this->managedTagIds();

        DB::transaction(function () use ($items, $managed, &$created, &$tagged, &$counts) {
            foreach ($items as $index => $item) {
                $category = $this->categorize($item['url'], $item['title']);
                $counts[$category] = ($counts[$category] ?? 0) + 1;

                $bookmark = Bookmark::firstOrNew(['url' => $item['url']]);

                if (! $bookmark->exists) {
                    $bookmark->fill([
                        'title' => $item['title'],
                        'description' => $this->describe($item, $category),
                        'status' => 'published',
                        // 按文件里的原始顺序排，前台列表就不会因为 id 倒序而打乱
                        'sort_order' => $index + 1,
                    ])->save();

                    $created++;
                } else {
                    $tagged++;
                }

                $ids = Tag::resolveIds($category);

                // 规则调整后重跑：先摘掉上一次自动打上的分类标签，避免一条链接挂两个分类；
                // 后台手工添加的标签不在分类清单里，不会被摘掉。
                $stale = array_diff($managed, $ids);

                if ($stale !== []) {
                    $bookmark->tags()->detach($stale);
                }

                $bookmark->tags()->syncWithoutDetaching($ids);
            }
        });

        ksort($counts);

        $this->command?->info("读取 {$stats['anchors']} 条链接：新增 {$created}，已存在仅补标签 {$tagged}，"
            ."重复 {$stats['duplicated']}，跳过 {$stats['invalid']}。");

        $rows = [];

        foreach ($counts as $category => $count) {
            $rows[] = [$category, $count];
        }

        $this->command?->table(['分类（标签）', '数量'], $rows);

        if (isset($counts[self::FALLBACK])) {
            $this->command?->warn('「'.self::FALLBACK.'」里的站点建议补进 RULES：');

            foreach ($items as $item) {
                if ($this->categorize($item['url'], $item['title']) === self::FALLBACK) {
                    $this->command?->line('  · '.$item['url']);
                }
            }
        }
    }

    /**
     * 撤销导入：删除书签文件里出现过的链接（含标签关联）。
     *
     * @param  list<array{title: string, url: string, folder: string}>  $items
     */
    protected function rollback(array $items): void
    {
        $urls = array_column($items, 'url');
        $deleted = 0;

        DB::transaction(function () use ($urls, &$deleted) {
            Bookmark::query()->whereIn('url', $urls)->get()->each(function (Bookmark $bookmark) use (&$deleted) {
                $bookmark->tags()->detach();
                $bookmark->delete();
                $deleted++;
            });
        });

        $this->command?->warn("已按书签文件删除 {$deleted} 条收藏（其中可能包含手工添加的同网址条目）。");
    }

    /**
     * 已被本 seeder 用作分类的标签 ID（只查已存在的标签，不会凭空创建）。
     *
     * @return list<int>
     */
    protected function managedTagIds(): array
    {
        $names = array_merge(array_keys(self::RULES), [self::FALLBACK]);

        return Tag::query()->whereIn('name', $names)->pluck('id')->all();
    }

    /**
     * 按网址归类：先匹配域名，再退回「域名 + 路径 + 标题」的宽松匹配。
     */
    protected function categorize(string $url, string $title): string
    {
        $parts = parse_url($url);
        $host = mb_strtolower((string) ($parts['host'] ?? ''));
        // 第二遍匹配带上完整地址：像 baidu.com/s?wd=… 这类特征只出现在查询串里
        $full = mb_strtolower($url.' '.$title);

        foreach (self::RULES as $category => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($host, $keyword)) {
                    return $category;
                }
            }
        }

        foreach (self::RULES as $category => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($full, $keyword)) {
                    return $category;
                }
            }
        }

        return self::FALLBACK;
    }

    /**
     * 生成简介：记录原始书签目录，便于回溯（前台卡片会展示）。
     *
     * @param  array{title: string, url: string, folder: string}  $item
     */
    protected function describe(array $item, string $category): string
    {
        $host = (string) parse_url($item['url'], PHP_URL_HOST);
        $folder = $item['folder'] !== '' ? $item['folder'] : '根目录';

        return mb_substr("原书签目录：{$folder}｜{$category}｜{$host}", 0, 500);
    }

    /**
     * 是否处于撤销模式。
     */
    protected function shouldRollback(): bool
    {
        return in_array(mb_strtolower((string) getenv('BOOKMARK_IMPORT_ROLLBACK')), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * 去掉 HTML 标签与实体，压平空白。
     */
    protected function clean(string $value): string
    {
        $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
