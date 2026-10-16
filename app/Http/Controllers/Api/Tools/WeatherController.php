<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use App\Services\IpLookupService;
use App\Services\QWeatherService;
use App\Services\WeatherGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class WeatherController extends Controller
{
    /**
     * 天气查询（和风天气）。
     *
     * POST /api/tools/weather
     * { location?: string }
     *
     * 处理顺序：配置检查 → 按 IP 限流 → 参数校验 → 取数据 → 计数。
     * 未配置或限流都不会去打上游，也不消耗每日配额。
     *
     * 不传 location 时：国内访客按其 IP 归属地定位城市，境外 IP 与定位不到的情况用后台配置的默认城市。
     * 城市名或 LocationID 都可以。
     * 城市不存在等输入问题返回 422，上游 / 配置问题返回 502，限流返回 429。
     */
    public function __invoke(
        Request $request,
        QWeatherService $weather,
        WeatherGuard $guard,
        IpLookupService $ipLookup,
    ): JsonResponse {
        $ip = (string) $request->ip();

        // 没配好就直说，不占用任何配额
        if (! $weather->configured()) {
            return response()->json([
                'message' => '天气查询还没有配置完成（需要和风天气的 API Key 与专属 API Host），请联系站长。',
                'status' => $weather->status(),
            ], 502);
        }

        $state = $guard->inspect($ip);

        if (! $state['allowed']) {
            return response()->json([
                'message' => $state['message'],
                'retry_after' => $state['retry_after'],
                'quota' => $state['quota'],
            ], 429);
        }

        $data = $request->validate([
            'location' => ['nullable', 'string', 'max:'.QWeatherService::MAX_KEYWORD_LENGTH],
        ], [], ['location' => '城市名称']);

        $keyword = trim((string) ($data['location'] ?? ''));

        if ($keyword === '') {
            // 只有国内 IP 用归属地城市；境外 IP 与查不到归属地的（本机、内网）用后台默认城市
            $keyword = $ipLookup->origin($ip)['place'] ?? $weather->defaultLocation();
        }

        try {
            $result = $weather->weather($keyword);
        } catch (InvalidArgumentException $exception) {
            ToolRecord::log('weather', $ip, $keyword, null, null, $exception->getMessage(), $request->user()?->id);

            throw ValidationException::withMessages(['location' => $exception->getMessage()]);
        } catch (RuntimeException $exception) {
            ToolRecord::log('weather', $ip, $keyword, null, null, $exception->getMessage(), $request->user()?->id);

            // 上游或配置问题：不是用户的输入错误，用 502 让前端原样展示提示
            return response()->json(['message' => $exception->getMessage()], 502);
        }

        // 只有真正请求了上游才计入每日配额；命中缓存的重复查询不扣
        if (! $result['cached']) {
            $guard->record($ip);
        }

        $payload = [
            'status' => $weather->status(),
            'quota' => $guard->quota($ip),
            ...$result,
        ];

        ToolRecord::log(
            'weather',
            $ip,
            $keyword,
            $payload,
            $result['location']['name'] ?: $keyword,
            null,
            $request->user()?->id,
        );

        return response()->json($payload);
    }
}
