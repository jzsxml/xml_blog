<?php

/*
 * 本项目内置（vendored）说明：
 * 源码取自 https://github.com/jiuhunwl/short_videos （MIT License，作者 JH-Ahua），
 * 仅做以下调整：追加独立命名空间、移除独立部署用的 header() 输出、为全局类补 use 语句、
 * 脚本式文件把顶层主体包装为可重复调用的 parse() 函数，其余解析逻辑保持原样，
 * 由 App\Services\ShortVideoService 调用。
 */

namespace App\Support\ShortVideo\Upstream\Weibo;

/**
 *@Author: JH-Ahua
 *
 *@CreateTime: 2025/6/13 下午3:31
 *
 *@email: admin@bugpk.com
 *
 *@blog: www.jiuhunwl.cn
 *
 *@Api: api.bugpk.com
 *
 *@tip: 微博短视频解析爬虫版
 */
function weibo($url)
{
    $proxyurl = 'https://api.bugpk.com/api/weibo?proxyurl=';
    if (strpos($url, 'show?fid=') != false) {
        preg_match('/fid=(.*)/', $url, $id);
        $arr = json_decode(weibo_curl($id[1]), true);
    } else {
        preg_match('/\d+\:\d+/', $url, $id);
        $arr = json_decode(weibo_curl($id[0]), true);
    }
    if ($arr) {
        $one = key($arr['data']['Component_Play_Playinfo']['urls']);
        $video_url = $arr['data']['Component_Play_Playinfo']['urls'][$one];
        $arr = [
            'code' => 200,
            'msg' => '解析成功',
            'data' => [
                'author' => $arr['data']['Component_Play_Playinfo']['author'],
                'avatar' => $proxyurl.base64_encode('https:'.$arr['data']['Component_Play_Playinfo']['avatar']),
                'time' => $arr['data']['Component_Play_Playinfo']['real_date'],
                'title' => $arr['data']['Component_Play_Playinfo']['title'],
                'cover' => $proxyurl.base64_encode('https:'.$arr['data']['Component_Play_Playinfo']['cover_image']),
                'url' => $proxyurl.base64_encode('https:'.$video_url),
            ],
        ];

        return $arr;
    }
}

function weibo_curl($id)
{
    // Cookie 从配置读取，避免把第三方账号凭据硬编码在源码里
    $cookie = (string) config('short_video.cookies.weibo');
    $post_data = "data={\"Component_Play_Playinfo\":{\"oid\":\"$id\"}}";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://weibo.com/tv/api/component?page=/tv/show/'.$id);
    curl_setopt($ch, CURLOPT_COOKIE, $cookie);
    curl_setopt($ch, CURLOPT_REFERER, 'https://weibo.com/tv/show/'.$id);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_ENCODING, 'gzip,deflate');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
    $output = curl_exec($ch);
    curl_close($ch);

    return $output;
}
/**
 * 内置适配：把上游脚本主体包装成可重复调用的函数。
 * 上游是「一个请求一个进程」的部署方式，直接 include 时同一进程只能执行一次，
 * 包装成函数后可以在同一个进程（如 php-fpm 常驻进程）中反复解析。
 */
function parse(string $url): string
{
    $_GET['url'] = $url;

    ob_start();

    try {
        $result = [];
        $url = $_GET['url'];
        if (empty($url)) {
            $result = ['code' => 201, 'msg' => '链接不能为空！'];
        } else {
            $info = weibo($url);
            // 检查 $info 是否为数组
            if (is_array($info) && $info['code'] == 200) {
                $result = $info;
            } else {
                $result = ['code' => 404, 'msg' => '解析失败！'];
            }
        }
        echo json_encode($result, 480);
    } finally {
        $output = (string) ob_get_clean();
        unset($_GET['url']);
    }

    return $output;
}
