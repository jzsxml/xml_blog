<?php

namespace App\Http\Controllers;

use App\Models\MusicTrack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 输出音乐盒封面图（同样放在私有磁盘，按需输出，无需 storage:link）。
 */
class MusicCoverController extends Controller
{
    public function __invoke(Request $request, MusicTrack $track): RedirectResponse|StreamedResponse
    {
        abort_unless($track->isPublished() || $request->user() !== null, 404);

        if (! $track->hasLocalCover()) {
            $url = $track->coverUrl();

            abort_if($url === '', 404);

            return new RedirectResponse($url);
        }

        $disk = Storage::disk('local');
        $path = (string) $track->cover;

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
