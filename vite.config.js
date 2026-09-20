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
                'resources/js/tools/json.js',
                'resources/js/tools/qrcode.js',
                'resources/js/tools/code.js',
                'resources/js/tools/crypto.js',
                'resources/js/tools/text.js',
                'resources/js/tools/generate.js',
                'resources/js/tools/video.js',
                'resources/js/tools/short-video.js',
                'resources/js/tools/pinyin.js',
                'resources/js/tools/chinese.js',
                'resources/js/tools/rmb.js',
                'resources/js/tools/case.js',
                'resources/js/tools/markup.js',
                'resources/js/tools/ip.js',
            ],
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
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
