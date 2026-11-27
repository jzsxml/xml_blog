<?php

namespace App\Support;

use App\Services\SiteSettings;

/**
 * B 站解析 / 短视频去水印失败、视频号链接等场景：引导访客扫码加微信。
 */
final class ParseWechatContact
{
    public const CODE = 'wechat_channels';

    /**
     * @return array{title: string, message: string, wechat_qr: string, wechat_id: string, footer: string, success_title: string, success_message: string, error_title: string, error_message: string}
     */
    public static function card(): array
    {
        $qr = trim((string) config('short_video.wechat_channels.qr', ''));

        if ($qr === '') {
            $qr = SiteSettings::mediaUrl((string) SiteSettings::get('donate_wechat_qr'));
        }

        if ($qr !== '' && ! preg_match('#^https?://#i', $qr)) {
            $qr = '/'.ltrim($qr, '/');
        }

        return [
            'title' => trim((string) config('short_video.wechat_channels.title', '扫码添加博主微信')),
            'message' => trim((string) config('short_video.wechat_channels.detail', '')),
            'wechat_qr' => $qr,
            'wechat_id' => trim((string) config('short_video.wechat_channels.wechat_id', '')),
            'footer' => trim((string) config(
                'short_video.wechat_channels.modal_footer',
                '请使用微信「扫一扫」识别二维码，把视频或分享链接发给博主，人工协助处理。',
            )),
            'success_title' => trim((string) config('short_video.wechat_channels.success_title', '解析成功')),
            'success_message' => trim((string) config(
                'short_video.wechat_channels.success_message',
                '如需大批量下载或批量去水印，请扫码添加博主微信，人工协助处理。',
            )),
            'error_title' => trim((string) config('short_video.wechat_channels.error_title', '解析未成功')),
            'error_message' => trim((string) config(
                'short_video.wechat_channels.error_message',
                '在线解析失败。如需大批量下载、批量去水印或人工代处理，请扫码添加博主微信并发送链接。',
            )),
        ];
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public static function apiError(string $message, array $extra = []): array
    {
        return array_merge([
            'message' => $message,
            'code' => self::CODE,
            'contact' => self::card(),
        ], $extra);
    }

    /**
     * 异步任务失败时写入 result 的附加字段。
     *
     * @return array{code: string, contact: array<string, mixed>}
     */
    public static function asyncMeta(): array
    {
        return [
            'code' => self::CODE,
            'contact' => self::card(),
        ];
    }
}