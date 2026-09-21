<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('music_tracks', function (Blueprint $table) {
            // 标签：JSON 数组，供前台筛选
            $table->json('tags')->nullable()->after('description');
            // 播放量：每开始播放一次 +1
            $table->unsignedInteger('play_count')->default(0)->after('tags');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('music_tracks', function (Blueprint $table) {
            $table->dropColumn(['tags', 'play_count']);
        });
    }
};
