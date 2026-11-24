<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * 生成「关于本站」单页。
 *
 * 前台 /about 与 /p/about 使用专用模板展示站务说明；此处仅维护 SEO 简介与「站长补充」正文。
 * 重新执行：php artisan db:seed --class=AboutPageSeeder
 *
 * 按 slug=about 做 updateOrCreate，重复执行只更新内容，不会产生重复记录。
 */
class AboutPageSeeder extends Seeder
{
    public function run(): void
    {
        Page::updateOrCreate(
            ['slug' => 'about'],
            [
                'title' => '关于本站',
                'description' => '了解本站定位、主要栏目、数据处理原则与个人维护说明。',
                'content' => $this->content(),
                'status' => 'published',
                'show_in_nav' => true,
                'sort_order' => 1,
            ],
        );

        try {
            Cache::forget(AppServiceProvider::NAV_CACHE_KEY);
        } catch (Throwable) {
            // 缓存存储暂不可用时忽略
        }
    }

    protected function content(): string
    {
        return '<p>欢迎来信交流：如果你在工具有 bug、发现内容错误，或者希望上线某个小功能，可以通过页脚留下的方式告诉我。站点还在陆续补充文章与工具，有想法就尽管提。</p>'
            .'<p><em>提示：页面上的栏目介绍、隐私说明等框架由主题模板固定呈现；此处正文可在后台「单页管理 → 关于本站」里自由修改，适合写近况声明、友链或合作说明。重新执行本种子文件会覆盖这里的文字，改之前请先备份。</em></p>';
    }
}
