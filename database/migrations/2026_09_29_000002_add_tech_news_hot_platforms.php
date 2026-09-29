<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 继续补齐两个平台：InfoQ 热门、澎湃新闻热榜。
 *
 * 与上一个迁移同样的做法：走迁移保证已上线的站点升级后自动出现，
 * 已存在的同名 slug 跳过，不覆盖后台配置。
 */
return new class extends Migration
{
    /**
     * 平台 slug => 展示信息。
     */
    private const PLATFORMS = [
        'infoq' => [
            'name' => 'InfoQ',
            'icon' => 'IQ',
            'color' => 'from-slate-500 to-slate-700',
            'source_url' => 'https://www.infoq.cn/hotlist',
            'description' => '技术社区热门文章与工程实践。',
            'sort_order' => 13,
        ],
        'thepaper' => [
            'name' => '澎湃新闻',
            'icon' => '澎',
            'color' => 'from-rose-500 to-orange-500',
            'source_url' => 'https://www.thepaper.cn/',
            'description' => '时政、社会与深度报道热点。',
            'sort_order' => 14,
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
