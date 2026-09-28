<?php

namespace App\Http\Controllers;

use App\Models\MusicTrack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 输出音乐盒封面图（同样放在私有磁盘，按需输出，无需 storage:link）。
 *
 * 注意：参数名必须与路由参数 {music} 一致，走隐式模型绑定
 * （Route::bind + 自定义参数名在 route:cache 后会失效）。
 */
class MusicCoverController extends Controller
{
    public function __invoke(Request $request, MusicTrack $music): RedirectResponse|StreamedResponse
    {
        abort_unless($music->isPublished() || $request->user() !== null, 404);

        if (! $music->hasLocalCover()) {
            $url = $music->coverUrl();

            abort_if($url === '', 404);

            return new RedirectResponse($url);
        }

        $disk = Storage::disk('local');
        $path = (string) $music->cover;

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
