<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * 网站配置项：键值对存储，字段定义与默认值见 config/site.php，
 * 读取统一走 App\Services\SiteSettings（带缓存）。
 */
class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * 设置值（null 表示使用默认值）。
     */
    public function scopeOfKey($query, string $key)
    {
        return $query->where('key', $key);
    }
}
