<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 新增「贴吧热议榜」平台。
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
        'tieba' => [
            'name' => '贴吧热议',
            'icon' => '贴',
            'color' => 'from-emerald-500 to-teal-500',
            'source_url' => 'https://tieba.baidu.com/hottopic/browse/topicList?res_type=1',
            'description' => '百度贴吧实时热议话题与吧友讨论。',
            'sort_order' => 15,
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
