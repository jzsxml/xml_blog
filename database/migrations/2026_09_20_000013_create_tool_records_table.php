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
        Schema::create('tool_records', function (Blueprint $table) {
            $table->id();
            // 工具标识：ip / video / short-video
            $table->string('tool', 30);
            // 发起查询的访客 IP：前台只允许查看与自己同一 IP 的记录
            $table->string('ip', 45);
            $table->string('input', 500);
            $table->string('title', 255)->nullable();
            $table->string('status', 20)->default('success');
            $table->string('message', 500)->nullable();
            // 接口返回结果（JSON），用于历史回放与问题排查
            $table->longText('result')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['tool', 'ip', 'id']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tool_records');
    }
};
