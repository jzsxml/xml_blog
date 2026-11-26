<?php

namespace App\Http\Controllers;

use App\Services\SiteSettings;
use Illuminate\Http\JsonResponse;

/**
 * PWA Web App Manifest：名称与描述跟随后台「网站配置」，避免静态文件与站名不一致。
 */
class WebManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $name = SiteSettings::siteName();
        $short = mb_strlen($name) > 12 ? mb_substr($name, 0, 12).'…' : $name;

        return response()->json([
            'name' => $name,
            'short_name' => $short,
            'description' => SiteSettings::description(),
            'lang' => 'zh-CN',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#f8fafc',
            'theme_color' => '#4f46e5',
            'icons' => [
                [
                    'src' => asset('icon-192.png'),
                    'sizes' => '192x192',
                    'type' => 'image/png',
                ],
                [
                    'src' => asset('icon-512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                ],
                [
                    'src' => asset('icon-512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
        ], 200, [
            'Content-Type' => 'application/manifest+json; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}