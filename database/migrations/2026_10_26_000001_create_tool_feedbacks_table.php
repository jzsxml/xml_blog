<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tool_feedbacks', function (Blueprint $table) {
            $table->id();
            // 工具路由名（如 tools.video），后台按它分组统计
            $table->string('tool', 60);
            // 提交时的工具中文名快照：工具改名或下线后，旧反馈仍能看懂是哪个工具
            $table->string('tool_label', 80);
            $table->string('category', 20)->default('broken');
            $table->text('content');
            $table->string('contact', 100)->nullable();
            $table->string('page_url', 255)->nullable();
            $table->string('ip', 45);
            $table->string('user_agent', 255)->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();

            $table->index(['tool', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tool_feedbacks');
    }
};
