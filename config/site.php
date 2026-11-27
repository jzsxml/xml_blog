<?php

/*
|--------------------------------------------------------------------------
| 网站配置字段定义
|--------------------------------------------------------------------------
|
| 后台「网站配置」页面按这里的定义自动渲染表单，前台则通过
| App\Services\SiteSettings 读取对应的值（保存在 settings 表）。
|
| 字段类型：
|  - text     单行文本
|  - textarea 多行文本
|  - select   下拉选择（需提供 options）
|  - switch   开关（保存为 1 / 0）
|  - image    图片：可直接上传（存到 storage/app/private/site），也可填写外链地址；
|             上传的文件通过路由 site.media 输出，无需执行 storage:link。
|             max 表示上传体积上限（KB）；
|             allow_svg 为 true 时额外允许上传 SVG（保存前会清理脚本等不安全内容）。
|
| 说明：值留空时不会报错，前台会回落到 default；清空某项即可恢复默认值。
|
*/

return [

    'groups' => [

        'basic' => [
            'label' => '基础信息',
            'description' => '站点名称、标语与备案信息，会显示在前台页头与页脚。',
            'fields' => [
                'site_name' => [
                    'label' => '站点名称',
                    'type' => 'text',
                    'default' => null,
                    'max' => 60,
                    'help' => '显示在页头、页脚与浏览器标题，留空则使用 APP_NAME。',
                ],
                'site_slogan' => [
                    'label' => '站点标语',
                    'type' => 'text',
                    'default' => '用心记录每一段值得留下的想法',
                    'max' => 120,
                    'help' => '显示在页脚；SEO 描述留空时也会用它。',
                ],
                'site_icp' => [
                    'label' => '备案号',
                    'type' => 'text',
                    'default' => null,
                    'max' => 60,
                    'placeholder' => '例如：京ICP备00000000号',
                    'help' => '留空则不显示。',
                ],
                'site_icp_link' => [
                    'label' => '备案链接',
                    'type' => 'text',
                    'default' => 'https://beian.miit.gov.cn/',
                    'max' => 255,
                    'help' => '备案号跳转地址，留空则备案号只显示文字。',
                ],
            ],
        ],

        'brand' => [
            'label' => 'LOGO 与图标',
            'description' => '站点 LOGO 用于页头、后台与登录页；标签图标显示在浏览器标签上。两者均可上传 SVG。',
            'fields' => [
                'site_logo' => [
                    'label' => '站点 LOGO',
                    'type' => 'image',
                    'default' => null,
                    'max' => 1024,
                    'allow_svg' => true,
                    'help' => '显示在页头、后台与登录页；建议透明背景的 SVG 或 PNG，高度 40px 左右；留空则显示站点名称首字。',
                ],
                'site_favicon' => [
                    'label' => '浏览器标签图标',
                    'type' => 'image',
                    'default' => null,
                    'max' => 512,
                    'allow_svg' => true,
                    'help' => '显示在浏览器标签上；建议 32×32 或 64×64 的 PNG / ICO / SVG；留空则使用 public/favicon.ico。',
                ],
            ],
        ],

        'profile' => [
            'label' => '博主资料',
            'description' => '首页右侧栏顶部的资料卡：头像、昵称、签名与社交图标；统计数字（文章 / 分类 / 标签）由系统自动统计，无需填写。',
            'fields' => [
                'profile_avatar' => [
                    'label' => '头像',
                    'type' => 'image',
                    'default' => null,
                    'max' => 512,
                    'help' => '建议 1:1 正方形图片（如 400×400）；留空则显示昵称首字。',
                ],
                'profile_name' => [
                    'label' => '昵称',
                    'type' => 'text',
                    'default' => null,
                    'max' => 40,
                    'placeholder' => '例如：小茉莉',
                    'help' => '显示在头像下方，留空则使用站点名称。',
                ],
                'profile_bio' => [
                    'label' => '一句话签名',
                    'type' => 'text',
                    'default' => null,
                    'max' => 80,
                    'placeholder' => '例如：造句是计划之外的东西',
                    'help' => '显示在昵称下方，留空则不显示这一行。',
                ],
                'profile_links' => [
                    'label' => '社交链接',
                    'type' => 'textarea',
                    'default' => null,
                    'max' => 1000,
                    'rows' => 5,
                    'mono' => true,
                    'placeholder' => "每行一个，格式：图标|名称|地址\ngithub|GitHub|https://github.com/xxx\napi|API 文档|https://example.com/api",
                    'help' => '每行一个，用竖线「|」隔开图标、名称与地址；图标可填 code、mail、rss、music、image、chart、chat、globe、link（填其它值或不填都按 link 显示）。'
                        .'地址可以是 http(s) 外链、mailto: 邮箱或站内路径（如 /music）；只填地址时，站内路径用路径本身作名称、外链用域名；以 # 开头的行会被忽略。',
                ],
            ],
        ],

        'status' => [
            'label' => '网站状态',
            'description' => '维护期间前台显示提示页；后台、接口与已登录用户不受影响。',
            'fields' => [
                'site_status' => [
                    'label' => '运行状态',
                    'type' => 'select',
                    'default' => 'open',
                    'options' => [
                        'open' => '正常开放',
                        'maintenance' => '维护中（前台显示提示页）',
                        'closed' => '已关闭（前台显示提示页）',
                    ],
                    'help' => '提示页返回 503，搜索引擎不会收录；后台 /admin 与接口 /api 始终可用。',
                ],
                'site_status_title' => [
                    'label' => '提示页标题',
                    'type' => 'text',
                    'default' => '站点维护中',
                    'max' => 60,
                ],
                'site_status_message' => [
                    'label' => '提示页说明',
                    'type' => 'textarea',
                    'default' => '我们正在进行维护升级，请稍后再来。',
                    'max' => 500,
                    'rows' => 4,
                    'help' => '显示给访客的说明文字。',
                ],
                'site_status_contact' => [
                    'label' => '提示页联系方式',
                    'type' => 'text',
                    'default' => null,
                    'max' => 120,
                    'placeholder' => '例如：admin@example.com',
                    'help' => '留空则不显示。',
                ],
            ],
        ],

        'seo' => [
            'label' => 'SEO 设置',
            'description' => '站点级 SEO 默认值；页面自身设置了标题或描述时以页面为准。',
            'fields' => [
                'seo_title_suffix' => [
                    'label' => '标题后缀',
                    'type' => 'text',
                    'default' => null,
                    'max' => 60,
                    'placeholder' => '例如： · 我的博客',
                    'help' => '追加到每个页面标题末尾，留空则使用「 · 站点名称」。',
                ],
                'seo_description' => [
                    'label' => '默认描述',
                    'type' => 'textarea',
                    'default' => null,
                    'max' => 300,
                    'rows' => 3,
                    'help' => '页面没有单独描述时使用的 meta description。',
                ],
                'seo_keywords' => [
                    'label' => '关键词',
                    'type' => 'text',
                    'default' => null,
                    'max' => 200,
                    'placeholder' => '用英文逗号分隔，例如：Laravel,博客,在线工具',
                ],
                'seo_robots_index' => [
                    'label' => '允许搜索引擎收录',
                    'type' => 'switch',
                    'default' => true,
                    'help' => '关闭后全站输出 noindex,nofollow；站点未开放时建议关闭。',
                ],
                'seo_verification_google' => [
                    'label' => 'Google 站长验证',
                    'type' => 'text',
                    'default' => null,
                    'max' => 200,
                    'placeholder' => 'HTML 标记里的 content 值',
                    'help' => '填 Search Console「HTML 标记」方式给出的 content 值，前台输出 google-site-verification。',
                ],
                'seo_verification_baidu' => [
                    'label' => '百度站长验证',
                    'type' => 'text',
                    'default' => null,
                    'max' => 200,
                    'placeholder' => '例如 codeva-xxxxxx',
                    'help' => '填百度搜索资源平台的验证码，前台输出 baidu-site-verification。',
                ],
            ],
        ],

        'footer' => [
            'label' => '页脚与版权',
            'description' => '页脚版权、标语与统计代码；支持 {year}、{site_name} 占位符。',
            'fields' => [
                'footer_copyright' => [
                    'label' => '版权文案',
                    'type' => 'text',
                    'default' => '© {year} {site_name}. All rights reserved.',
                    'max' => 200,
                    'help' => '支持 {year}（当前年份）与 {site_name}（站点名称）。',
                ],
                'footer_slogan' => [
                    'label' => '页脚标语',
                    'type' => 'text',
                    'default' => null,
                    'max' => 120,
                    'help' => '留空则使用「站点标语」。',
                ],
                'footer_scripts' => [
                    'label' => '统计代码',
                    'type' => 'textarea',
                    'default' => null,
                    'max' => 20000,
                    'rows' => 6,
                    'mono' => true,
                    'placeholder' => '粘贴站长统计、Google Analytics 等脚本，会原样输出到页脚。',
                    'help' => 'HTML 会原样输出，请只填入可信代码。',
                ],
            ],
        ],

        'donate' => [
            'label' => '打赏二维码',
            'description' => '开启后前台右下角显示「赞赏支持」入口，点击弹出收款码；两个码都留空时前台不显示入口。',
            'fields' => [
                'donate_enabled' => [
                    'label' => '显示打赏入口',
                    'type' => 'switch',
                    'default' => false,
                    'help' => '关闭后前台完全不输出相关按钮与弹窗。',
                ],
                'donate_title' => [
                    'label' => '打赏标题',
                    'type' => 'text',
                    'default' => '赞赏支持',
                    'max' => 40,
                    'help' => '按钮与弹窗标题，例如「赞赏支持」「请我喝杯咖啡」。',
                ],
                'donate_description' => [
                    'label' => '打赏说明',
                    'type' => 'textarea',
                    'default' => '如果这些内容对你有帮助，可以请我喝杯咖啡，感谢支持。',
                    'max' => 300,
                    'rows' => 3,
                ],
                'donate_wechat_qr' => [
                    'label' => '微信收款码',
                    'type' => 'image',
                    'default' => null,
                    'max' => 1024,
                    'help' => '建议正方形图片（如 500×500 的收款码截图）。',
                ],
                'donate_alipay_qr' => [
                    'label' => '支付宝收款码',
                    'type' => 'image',
                    'default' => null,
                    'max' => 1024,
                ],
                'donate_note' => [
                    'label' => '打赏备注',
                    'type' => 'text',
                    'default' => null,
                    'max' => 120,
                    'placeholder' => '例如：打赏请备注来意，谢谢',
                    'help' => '显示在弹窗底部，留空则不显示。',
                ],
            ],
        ],

        'weather' => [
            'label' => '天气服务',
            'description' => '前台「天气查询」工具使用和风天气（QWeather）的数据，需要先在和风天气控制台创建项目与 API Key。'
                .'这两项留空时会回落到 .env 里的 QWEATHER_KEY / QWEATHER_HOST，方便随部署一次配好。',
            'fields' => [
                'weather_enabled' => [
                    'label' => '启用天气查询',
                    'type' => 'switch',
                    'default' => true,
                    'help' => '关闭后天气工具页会提示「暂不可用」，接口也直接拒绝，可用于临时下线。',
                ],
                'weather_key' => [
                    'label' => 'API Key',
                    'type' => 'text',
                    'default' => null,
                    'max' => 200,
                    'placeholder' => '在和风天气控制台「项目管理」中创建的 Key',
                    'help' => '本项目使用 API Key 认证（请求头 X-QW-Api-Key），不需要 JWT 私钥；留空时使用 .env 的 QWEATHER_KEY。',
                ],
                'weather_host' => [
                    'label' => 'API Host',
                    'type' => 'text',
                    'default' => null,
                    'max' => 200,
                    'placeholder' => '例如 abcdefg.xy.qweatherapi.com',
                    'help' => '必填。到和风控制台「设置 → API Host」复制你自己的专属域名填这里（形如 abcdefg.xy.qweatherapi.com，'
                        .'不要带 https:// 或路径）。公共地址 devapi.qweather.com / api.qweather.com 对新账号会返回 403 Invalid Host，'
                        .'只有早期账号还能用；留空则回落到 .env 的 QWEATHER_HOST。',
                ],
                'weather_default_location' => [
                    'label' => '默认城市',
                    'type' => 'text',
                    'default' => '临沂',
                    'max' => 60,
                    'help' => '定位不到城市时，天气工具页自动查询的城市，可填城市名（如「临沂」「深圳」）或 LocationID（如 101010100）。'
                        .'国内访客会优先按其 IP 归属地定位城市，境外 IP 不做自动查询；本机 / 内网 / 查不到归属地时才用这里。',
                ],
            ],
        ],

        'vip' => [
            'label' => 'VIP 视频解析',
            'description' => '前台「VIP 视频解析」工具可选的解析接口与页面提示语；解析时把播放地址拼接到所选接口的地址前缀后面。',
            'fields' => [
                'vip_video_interfaces' => [
                    'label' => '解析接口列表',
                    'type' => 'textarea',
                    'default' => '默认接口|https://jx.xmflv.com/?url=',
                    'max' => 2000,
                    'rows' => 6,
                    'mono' => true,
                    'placeholder' => "每行一个接口，格式：接口名称|地址前缀\n例如：默认接口|https://jx.xmflv.com/?url=",
                    'help' => '每行一个接口，用竖线「|」隔开接口名称与地址前缀；解析时会把播放地址拼接到地址前缀后面。'
                        .'以 # 开头的行会被忽略；只填地址时会自动用域名作为接口名称。',
                ],
                'vip_video_tip' => [
                    'label' => '页面提示语',
                    'type' => 'text',
                    'default' => null,
                    'max' => 200,
                    'placeholder' => '例如：接口均为第三方提供，仅供学习交流，请勿用于商业用途',
                    'help' => '显示在前台工具页顶部，留空则不显示。',
                ],
            ],
        ],

        'video_parse' => [
            'label' => '视频解析联系',
            'description' => 'B 站视频解析、短视频去水印在「解析成功 / 解析失败」弹窗中展示的微信联系方式；保存后立即同步到前台。',
            'fields' => [
                'parse_wechat_qr' => [
                    'label' => '联系微信二维码',
                    'type' => 'image',
                    'default' => null,
                    'max' => 1024,
                    'help' => '解析成功、解析失败及视频号引导弹窗共用此图。留空时依次回落：.env 的 SHORT_VIDEO_CHANNELS_QR → 打赏「微信收款码」。',
                ],
                'parse_wechat_id' => [
                    'label' => '微信号（选填）',
                    'type' => 'text',
                    'default' => null,
                    'max' => 40,
                    'placeholder' => '例如：my_wechat_id',
                    'help' => '显示在弹窗内；留空时使用 .env 的 SHORT_VIDEO_CHANNELS_WECHAT_ID。',
                ],
            ],
        ],

    ],

];
