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
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 45);
            // 地址类型：公网地址 / 回环地址 / 私网地址等（离线库无归属地时用于兜底展示）
            $table->string('scope', 30)->nullable();
            $table->string('country', 64)->nullable();
            $table->string('province', 64)->nullable();
            $table->string('city', 64)->nullable();
            $table->string('isp', 64)->nullable();
            $table->string('path', 255);
            $table->string('referer', 500)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->boolean('is_bot')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('visited_at');
            $table->timestamps();

            $table->index('visited_at');
            $table->index('ip');
            $table->index(['is_bot', 'visited_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
