import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/admin.js',
                'resources/js/editor.js',
                'resources/js/tools/index.js',
                'resources/js/tools/json.js',
                'resources/js/tools/qrcode.js',
                'resources/js/tools/crypto.js',
                'resources/js/tools/text.js',
                'resources/js/tools/generate.js',
                'resources/js/tools/video.js',
                'resources/js/tools/short-video.js',
                'resources/js/tools/m3u8.js',
                'resources/js/tools/vip-video.js',
                'resources/js/tools/image.js',
                'resources/js/tools/image-webp.js',
                'resources/js/tools/favicon.js',
                'resources/js/tools/pdf.js',
                'resources/js/tools/wechat.js',
                'resources/js/tools/video-process.js',
                'resources/js/tools/ncm.js',
                'resources/js/tools/music.js',
                'resources/js/tools/calendar.js',
                'resources/js/tools/pinyin.js',
                'resources/js/tools/chinese.js',
                'resources/js/tools/punycode.js',
                'resources/js/tools/rmb.js',
                'resources/js/tools/markup.js',
                'resources/js/tools/ip.js',
                'resources/js/tools/id-card.js',
                'resources/js/tools/phone.js',
                'resources/js/tools/weather.js',
                'resources/js/tools/number.js',
                'resources/js/tools/random.js',
                'resources/js/tools/text-extra.js',
                'resources/js/tools/web-codec.js',
                'resources/js/tools/datetime.js',
                'resources/js/tools/crypto-extra.js',
                'resources/js/tools/format.js',
                'resources/js/tools/device.js',
                'resources/js/tools/web-fetch.js',
        'resources/js/tools/index-check.js',
                'resources/js/tools/games.js',
                'resources/js/tools/maze.js',
                'resources/js/tools/sudoku.js',
                'resources/js/tools/copybook.js',
                'resources/js/tools/periodic-table.js',
                'resources/js/tools/math-drill.js',
                'resources/js/tools/color.js',
                'resources/js/tools/image-extract.js',
                'resources/js/tools/exif.js',
                'resources/js/tools/photo.js',
                'resources/js/tools/jwt.js',
                'resources/js/tools/scoreboard.js',
                'resources/js/tools/cheer-text.js',
                'resources/js/blog-hot.js',
                'resources/js/blog-bookmarks.js',
                'resources/js/blog-resources.js',
                'resources/js/blog-tools.js',
                'resources/js/blog-home.js',
                'resources/js/blog-articles.js',
                'resources/js/blog-music.js',
            ],
            // 开发服务器的标记文件默认写在 public/hot，会被当作静态文件直接返回，
            // 从而「劫持」同名的 /hot 路由（见 AppServiceProvider 中的说明）。这里改个不会与路由冲突的名字。
            hotFile: 'public/vite.hot',
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        // 默认监听 [::1]（IPv6 回环）时，页面里的资源地址会写成 http://[::1]:5173，
        // 部分浏览器 / 代理环境访问不到，样式与脚本会加载失败，这里显式改用 IPv4 回环。
        // 需要在局域网 / 手机上调试时，设置 VITE_DEV_HOST=0.0.0.0 启动即可。
        host: process.env.VITE_DEV_HOST ?? '127.0.0.1',
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
