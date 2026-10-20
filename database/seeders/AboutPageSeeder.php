<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * 生成「关于本站」单页。
 *
 * 正文里的工具清单直接读取 config/tools.php，工具增删后重新执行一次即可同步：
 * php artisan db:seed --class=AboutPageSeeder
 *
 * 按 slug=about 做 updateOrCreate，重复执行只更新内容，不会产生重复记录。
 */
class AboutPageSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = config('tools.catalog', []);
        $groups = config('tools.groups', []);

        Page::updateOrCreate(
            ['slug' => 'about'],
            [
                'title' => '关于本站',
                'description' => '这个站点放了什么、在线工具怎么分类、图片与视频在本地还是服务器处理，以及内容如何维护。',
                'content' => $this->content($catalog, $groups),
                'status' => 'published',
                'show_in_nav' => true,
                'sort_order' => 1,
            ],
        );

        // 在 DatabaseSeeder 的 WithoutModelEvents 上下文里执行时模型事件不会触发，这里显式清一次导航缓存
        try {
            Cache::forget(AppServiceProvider::NAV_CACHE_KEY);
        } catch (Throwable) {
            // 缓存存储暂不可用时忽略，下次请求会重新写入
        }
    }

    /**
     * 拼出整页 HTML，只用 article-body 已经有样式的标签（标题、段落、列表、引用、代码）。
     */
    protected function content(array $catalog, array $groups): string
    {
        $toolCount = count($catalog);
        $groupCount = count($groups);
        $toolsUrl = $this->path('tools.index');

        $html = '<p>小茉莉知识学习站（apixml.top）是一个把<strong>学习笔记、实用在线工具和常用资源</strong>放在一起的小站。'
            .'平时查资料、做东西时反复用到的功能和顺手记下的笔记，都整理在这里，目标是打开一个页面就能解决一件具体的事，不用在好几个网站之间来回跳。</p>';

        $html .= '<h2>站内有什么</h2>'
            .'<ul>'
            .'<li><strong>文章</strong>：按多级分类归档，支持标签、关键词搜索、相关推荐与阅读量统计，每篇都有独立链接，方便收藏和分享。</li>'
            .'<li><strong><a href="'.$toolsUrl.'">在线工具</a></strong>：'.$toolCount.' 个工具，分成 '.$groupCount.' 个分类，覆盖开发、文本、网络、影音、图片、生活、学习、游戏、编码、数字与时间。</li>'
            .'<li><strong><a href="'.$this->path('resources.index').'">资源下载</a></strong>：小文件直接放在本站，大文件用网盘分享，下载页会写明体积、提取码与注意事项。</li>'
            .'<li><strong><a href="'.$this->path('bookmarks.index').'">收藏夹</a></strong>：常用网站的整理清单，按标签归类，可以按标题或网址搜索。</li>'
            .'<li><strong><a href="'.$this->path('hot.index').'">热榜</a></strong>：把几个常用平台的热门内容汇总到一处，省得一个个打开。</li>'
            .'<li><strong>音乐盒</strong>：做事时随手放点背景音乐的小播放器。</li>'
            .'</ul>';

        $html .= '<h2>在线工具一览</h2>'
            .'<p>工具页按用途分组，同一类里的功能放在一条标签条上切换。下面这份清单是读取站点配置生成的，工具增删后重新执行本种子文件即可同步。</p>'
            .$this->toolSections($catalog, $groups);

        $html .= '<h2>数据是怎么处理的</h2>'
            .'<ul>'
            .'<li><strong>浏览器本地完成</strong>：图片裁剪、证件照、九宫格、转 ICO、EXIF 解析、NCM 解密这类操作直接在你的浏览器里算，文件不会离开本机。</li>'
            .'<li><strong>服务器上完成</strong>：压缩优化、转 WebP、视频转码与截图等依赖 ffmpeg / cwebp 的处理，会临时上传到服务器，结果下载后立即删除，不做长期保存。</li>'
            .'<li><strong>接口限流</strong>：服务端接口有频率限制，用来防止滥用，正常使用一般碰不到。</li>'
            .'<li><strong>统计</strong>：只记录访问量、来源路径这类用于排查问题与了解内容偏好的信息，不涉及账号密码等内容本身。</li>'
            .'</ul>';

        $html .= '<h2>内容是怎么维护的</h2>'
            .'<p>后台可以维护文章、多级分类、标签、单页、区块（广告位）、资源、收藏夹与热榜数据。现在看到的这个页面同样在「单页管理」里，标题、简介和正文都能直接改。</p>'
            .'<blockquote><p>提示：重新执行本种子文件会把本页恢复成初始内容，改过的重要文案建议先在后台留一份备份。</p></blockquote>';

        $html .= '<h2>技术栈</h2>'
            .'<ul>'
            .'<li>后端：Laravel + Blade 模板渲染，没有引入重量级前端框架；</li>'
            .'<li>样式：Tailwind CSS，支持浅色 / 深色主题切换；</li>'
            .'<li>脚本：原生 ES Module，按页面拆成小模块，由 Vite 打包；</li>'
            .'<li>多媒体：能放进浏览器的（Canvas、WebAssembly 解密）就本地做，重活交给服务器上的 ffmpeg 与 cwebp。</li>'
            .'</ul>';

        $html .= '<h2>关于更新与反馈</h2>'
            .'<p>站点还在持续补充，文章与工具都会陆续增加。发现工具有报错、内容有误，或者想要某个新工具，欢迎通过页脚留下的方式告诉我。</p>';

        return $html;
    }

    /**
     * 按分类输出工具清单；链接用相对路径，避免换域名后正文里的地址失效。
     */
    protected function toolSections(array $catalog, array $groups): string
    {
        $html = '';

        foreach ($groups as $group => $keys) {
            $items = '';

            foreach ($keys as $key) {
                $name = e($catalog[$key]['name'] ?? $key);

                $items .= Route::has($key)
                    ? '<li><a href="'.$this->path($key).'">'.$name.'</a></li>'
                    : '<li>'.$name.'</li>';
            }

            $html .= '<h3>'.e($group).'（'.count($keys).' 个）</h3><ul>'.$items.'</ul>';
        }

        return $html;
    }

    /**
     * 路由 → 相对路径（/tools/image 这种），不写入域名。
     */
    protected function path(string $name): string
    {
        return Route::has($name) ? (parse_url(route($name), PHP_URL_PATH) ?: '/') : '/';
    }
}
