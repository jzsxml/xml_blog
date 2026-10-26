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
        Schema::table('visits', function (Blueprint $table) {
            // 访问来源：front 前台访客 / admin 后台登录与操作
            $table->string('area', 16)->default('front')->after('isp');
            // 请求方法：GET 浏览，POST/PUT/PATCH/DELETE 视为后台操作
            $table->string('method', 10)->default('GET')->after('area');

            $table->index(['area', 'visited_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropIndex(['area', 'visited_at']);
            $table->dropColumn(['area', 'method']);
        });
    }
};
