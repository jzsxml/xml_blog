<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 新增「头条热榜」平台。
 *
 * 与其它热榜平台一致：走迁移保证已上线的站点升级后自动出现，
 * 已存在的同名 slug 会被跳过，不覆盖后台里的自定义配置。
 */
return new class extends Migration
{
    /**
     * 平台 slug => 展示信息（sort_order 排在已有平台之后）。
     */
    private const PLATFORMS = [
        'toutiao' => [
            'name' => '头条热榜',
            'icon' => 'TT',
            'color' => 'from-rose-500 to-orange-500',
            'source_url' => 'https://www.toutiao.com/',
            'description' => '今日头条站内热榜，匿名接口，20 分钟更新一次。',
            'sort_order' => 19,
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
