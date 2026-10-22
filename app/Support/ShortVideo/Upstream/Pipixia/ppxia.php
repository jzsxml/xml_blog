<?php

/*
 * 本项目内置（vendored）说明：
 * 源码取自 https://github.com/jiuhunwl/short_videos （MIT License，作者 JH-Ahua），
 * 仅做以下调整：追加独立命名空间、移除独立部署用的 header() 输出、为全局类补 use 语句、
 * 脚本式文件把顶层主体包装为可重复调用的 parse() 函数，其余解析逻辑保持原样，
 * 由 App\Services\ShortVideoService 调用。
 */

namespace App\Support\ShortVideo\Upstream\Pipixia;

use Exception;

/**
 * @Author: JH-Ahua
 *
 * @CreateTime: 2026/2/23 下午11:21
 *
 * @email: admin@bugpk.com
 *
 * @blog: www.jiuhunwl.cn
 *
 * @Api: api.bugpk.com
 *
 * @tip: 皮皮虾去水印解析
 */
// 设置响应头为 JSON 格式

// 定义常量
const MAX_REDIRECTS = 10;
const CURL_TIMEOUT = 5000;

// 初始化 CURL 选项
function initCurlOptions($ch, $url, $header = null, $data = null)
{
    curl_setopt($ch, CURLOPT_URL, (string) $url);
    curl_setopt($ch, CURLOPT_HEADER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_AUTOREFERER, 1);
    curl_setopt($ch, CURLOPT_MAXREDIRS, MAX_REDIRECTS);
    curl_setopt($ch, CURLOPT_TIMEOUT, CURL_TIMEOUT);

    if (isset($header)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
    }

    if (isset($data)) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    }

    return $ch;
}

// 获取重定向后的 URL
function getRedirectUrl($url)
{
    $ch = curl_init();
    $ch = initCurlOptions($ch, $url);
    curl_setopt($ch, CURLOPT_NOBODY, true);

    $result = curl_exec($ch);
    if ($result === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new Exception("Curl error while getting redirect URL: $error");
    }

    $redirectUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);

    return $redirectUrl;
}

// 执行 CURL 请求
function curl($url, $header = null, $data = null)
{
    $ch = curl_init();
    $ch = initCurlOptions($ch, $url, $header, $data);

    $result = curl_exec($ch);
    if ($result === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new Exception("Curl error while making request: $error");
    }

    curl_close($ch);

    return $result;
}

function pipixia($url)
{
    try {
        $url = getRedirectUrl($url);
        $newurl = getRedirectUrl($url);
        preg_match('/item\/(.*)\?/', $url, $id);
        if (! isset($id[1])) {
            return ['code' => 404, 'msg' => '无法从 URL 中提取视频 ID'];
        }

        $apiUrl = "https://h5.pipix.com/bds/cell/cell_h5_comment/?count=5&aid=1319&app_name=super&cell_id={$id[1]}";
        $response = curl($apiUrl);
        $arr = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['code' => 404, 'msg' => 'JSON 解析失败'];
        }

        if (is_array($arr) && isset($arr['data']['cell_comments'][1]['comment_info']['item'])) {
            $video_url = $arr['data']['cell_comments'][1]['comment_info']['item']['video']['video_high']['url_list'][0]['url'] ?? null;
            $imageData = $arr['data']['cell_comments'][1]['comment_info']['item']['note'] ?? null;
            // 1. 先初始化数组，避免后续使用时出现未定义变量警告
            $imgurl = [];

            // 2. 第一层防护：检查 multi_image 是否存在且是数组
            if (isset($imageData['multi_image']) && is_array($imageData['multi_image'])) {
                foreach ($imageData['multi_image'] as $item) {
                    // 3. 第二层防护：检查 url_list 是否存在、是数组且第一个元素存在
                    if (isset($item['url_list']) && is_array($item['url_list']) && ! empty($item['url_list'])) {
                        // 4. 第三层防护：检查第一个元素是否有 url 字段
                        if (isset($item['url_list'][0]['url'])) {
                            $imgurl[] = $item['url_list'][0]['url'];
                        }
                    }
                }
            }
            $result = [
                'code' => 200,
                'msg' => '解析成功',
                'data' => [
                    'author' => $arr['data']['cell_comments'][1]['comment_info']['item']['author']['name'] ?? null,
                    'avatar' => $arr['data']['cell_comments'][1]['comment_info']['item']['author']['avatar']['download_list'][0]['url'] ?? null,
                    //                    'title' => $arr['data']['cell_comments'][1]['comment_info']['text'] ?? null,
                    'title' => $arr['data']['cell_comments'][1]['comment_info']['item']['content'] ?? null,
                    'cover' => $arr['data']['cell_comments'][1]['comment_info']['item']['cover']['url_list'][0]['url'] ?? null,
                    'url' => $video_url,
                    'imgurl' => $imgurl,
                ],
            ];

            return $result;
        } else {
            return ['code' => 404, 'msg' => '解析失败，未找到所需数据'];
        }
    } catch (Exception $e) {
        return ['code' => 404, 'msg' => '解析过程中出现错误: '.$e->getMessage()];
    }
}

// 主程序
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
        $url = isset($_GET['url']) ? $_GET['url'] : '';
        if (empty($url)) {
            $result = ['code' => 201, 'msg' => '链接不能为空！'];
        } else {
            $info = pipixia($url);
            $result = $info;
        }

        echo json_encode($result, 480);
    } finally {
        $output = (string) ob_get_clean();
        unset($_GET['url']);
    }

    return $output;
}
