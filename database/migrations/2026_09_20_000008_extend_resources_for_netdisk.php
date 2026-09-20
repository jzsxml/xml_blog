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
        Schema::table('resources', function (Blueprint $table) {
            // 来源类型：本地文件上传 / 网盘转存（大文件不必上传到服务器）
            $table->string('source_type', 20)->default('file');
            $table->longText('content')->nullable();
            $table->string('size_label', 50)->nullable();
            $table->string('netdisk_provider', 30)->nullable();
            $table->string('netdisk_url', 500)->nullable();
            $table->string('netdisk_code', 50)->nullable();
            $table->string('netdisk_tip', 255)->nullable();

            $table->index('source_type');
        });

        // 网盘资源没有本地文件，相关字段允许为空
        Schema::table('resources', function (Blueprint $table) {
            $table->string('file_path')->nullable()->change();
            $table->string('original_name')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('resources', function (Blueprint $table) {
            $table->dropIndex(['source_type']);
            $table->dropColumn([
                'source_type',
                'content',
                'size_label',
                'netdisk_provider',
                'netdisk_url',
                'netdisk_code',
                'netdisk_tip',
            ]);
        });

        Schema::table('resources', function (Blueprint $table) {
            $table->string('file_path')->nullable(false)->change();
            $table->string('original_name')->nullable(false)->change();
        });
    }
};
