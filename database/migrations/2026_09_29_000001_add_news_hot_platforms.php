<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 补齐四个新闻类热榜平台：腾讯新闻 / 网易新闻 / 新浪新闻 / 凤凰网。
 *
 * 这里走迁移而不是 seeder：seeder 只用于灌演示数据，线上部署只执行 migrate，
 * 用迁移才能保证已上线的站点升级后直接出现这四个平台。
 * 已存在的同名 slug 会被跳过，不会覆盖后台里的自定义配置。
 */
return new class extends Migration
{
    /**
     * 平台 slug => 展示信息（sort_order 排在演示平台之后）。
     */
    private const PLATFORMS = [
        'tencent' => [
            'name' => '腾讯新闻',
            'icon' => '腾',
            'color' => 'from-blue-500 to-indigo-500',
            'source_url' => 'https://news.qq.com/',
            'description' => '腾讯新闻热点榜，聚合全网时事热点。',
            'sort_order' => 9,
        ],
        'netease' => [
            'name' => '网易新闻',
            'icon' => '易',
            'color' => 'from-rose-500 to-orange-500',
            'source_url' => 'https://m.163.com/hot',
            'description' => '网易新闻热点榜，聚焦社会与生活。',
            'sort_order' => 10,
        ],
        'sina' => [
            'name' => '新浪新闻',
            'icon' => '浪',
            'color' => 'from-amber-500 to-orange-500',
            'source_url' => 'https://top.news.sina.com.cn/',
            'description' => '新浪新闻每日总排行。',
            'sort_order' => 11,
        ],
        'ifeng' => [
            'name' => '凤凰网',
            'icon' => '凤',
            'color' => 'from-indigo-500 to-violet-500',
            'source_url' => 'http://s.ifeng.com/',
            'description' => '凤凰热榜，汇聚全网热点话题。',
            'sort_order' => 12,
        ],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        foreach (self::PLATFORMS as $slug => $platform) {
            $exists = DB::table('hot_platforms')->where('slug', $slug)->exists();

            if ($exists) {
                continue;
            }

            DB::table('hot_platforms')->insert(array_merge($platform, [
                'slug' => $slug,
                'is_enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('hot_platforms')
            ->whereIn('slug', array_keys(self::PLATFORMS))
            ->delete();
    }
};
