<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use App\Services\SiteSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * VIP 视频解析（iframe 接口拼接）。
 *
 * POST /api/tools/vip-video
 * { interface, url }
 *
 * 解析接口由后台「网站配置 → VIP 视频解析」维护（接口名称 + 地址前缀）。
 * 这里只负责校验选中的接口、把播放地址拼接到接口前缀后面，并把本次请求写入
 * 工具记录，供后台「工具记录」查看；真正的播放由前台把拼接结果塞进 iframe。
 */
class VipVideoController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            // interface 既可以是配置里的下标（0、1…），也可以直接是接口的地址前缀
            'interface' => ['required'],
            'url' => ['required', 'string', 'max:500'],
        ], [
            'interface.required' => '请选择解析接口。',
            'url.required' => '请输入需要解析的播放地址。',
        ], [
            'interface' => '解析接口',
            'url' => '播放地址',
        ]);

        $interface = $this->resolveInterface($data['interface']);

        if ($interface === null) {
            throw ValidationException::withMessages(['interface' => '所选解析接口不存在，请刷新页面后重试。']);
        }

        $url = $this->normalizeUrl((string) $data['url']);

        if ($url === null) {
            throw ValidationException::withMessages([
                'url' => '播放地址格式不正确，请粘贴完整的视频链接（http:// 或 https:// 开头）。',
            ]);
        }

        // 按需求直接拼接：接口前缀 + 播放地址
        $target = $interface['prefix'].$url;

        ToolRecord::log(
            'vip-video',
            (string) $request->ip(),
            $url,
            [
                'interface' => $interface['name'],
                'prefix' => $interface['prefix'],
                'url' => $url,
                'target' => $target,
                'parsed_at' => now()->toDateTimeString(),
            ],
            $interface['name'],
            null,
            $request->user()?->id,
        );

        return response()->json([
            'interface' => $interface['name'],
            'prefix' => $interface['prefix'],
            'url' => $url,
            'target' => $target,
        ]);
    }

    /**
     * 在已配置的接口列表里定位所选接口。
     *
     * 兼容两种前端传值：配置下标（0、1…）或接口的地址前缀；
     * 无论哪种都会与后台配置比对，避免被伪造出任意地址前缀。
     *
     * @return array{name: string, prefix: string}|null
     */
    protected function resolveInterface(mixed $value): ?array
    {
        $interfaces = SiteSettings::vipVideoInterfaces();

        if (is_numeric($value)) {
            return $interfaces[(int) $value] ?? null;
        }

        $prefix = trim((string) $value);

        foreach ($interfaces as $interface) {
            if ($interface['prefix'] === $prefix) {
                return $interface;
            }
        }

        return null;
    }

    /**
     * 整理播放地址：允许不带协议（自动补 https），补全后必须是可用的 http(s) 地址。
     */
    protected function normalizeUrl(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $value) !== 1) {
            $value = 'https://'.ltrim($value, '/');
        }

        $host = parse_url($value, PHP_URL_HOST);

        if (! is_string($host) || $host === '' || ! str_contains($host, '.')) {
            return null;
        }

        return $value;
    }
}
