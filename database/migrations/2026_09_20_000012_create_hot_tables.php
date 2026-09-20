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
        // 热榜平台：百度、知乎、抖音、B 站等
        Schema::create('hot_platforms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('slug', 50)->unique();
            $table->string('icon', 20)->nullable();
            $table->string('color', 60)->nullable();
            // 榜单来源地址与最近同步时间：为后续的采集功能预留
            $table->string('source_url', 500)->nullable();
            $table->string('description', 255)->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['is_enabled', 'sort_order']);
        });

        Schema::create('hot_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('platform_id')->constrained('hot_platforms')->cascadeOnDelete();
            $table->unsignedInteger('rank')->default(0);
            $table->string('title');
            $table->string('url', 500)->nullable();
            $table->string('hot_value', 30)->nullable();
            $table->string('label', 10)->nullable();
            $table->string('description', 500)->nullable();
            // 平台侧唯一标识与抓取时间：为采集去重、增量更新预留
            $table->string('external_id', 100)->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();

            $table->index(['platform_id', 'rank']);
            $table->unique(['platform_id', 'external_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hot_items');
        Schema::dropIfExists('hot_platforms');
    }
};
