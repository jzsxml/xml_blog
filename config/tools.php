<?php

/*
|--------------------------------------------------------------------------
| 在线工具分类（前台工具包单一数据源）
|--------------------------------------------------------------------------
|
| 左侧工具包与工具首页都读取这里的配置，调整分类时只需要改 groups，
| 不要在两个视图里各维护一份，避免出现「侧栏有、首页没有」的漂移。
|
| catalog：每个工具的卡片元数据（name 卡片标题 / nav 侧栏短标题 / desc / tags / icon / color）
| groups ：分类 => 该分类下的工具路由，数组顺序即前台展示顺序
|
*/

return [
    'catalog' => [
        'tools.json' => [
            'name' => 'JSON 解析与格式化',
            'nav' => 'JSON 格式化',
            'desc' => '校验语法并定位错误行列，一键格式化、压缩、转义，转换为 JS 对象、TypeScript 接口与 PHP 数组。',
            'tags' => ['格式化', '压缩', '校验', 'TS / PHP'],
            'icon' => '{ }',
            'color' => 'from-amber-500 to-orange-500',
        ],
        'tools.format' => [
            'name' => '格式化与 HTML',
            'nav' => '格式化与 HTML',
            'desc' => 'HTML、XML、JavaScript、CSS、JSON、SQL、YAML 美化与压缩对比；HTML Meta 信息提取与结构统计、标签与属性过滤、文本转 HTML / Markdown 表格、实体转义，以及 Markdown 实时预览与导出。',
            'tags' => ['多语言格式化', 'Meta / 标签过滤', 'Markdown'],
            'icon' => '</>',
            'color' => 'from-emerald-500 to-teal-600',
        ],
        'tools.markup' => [
            'name' => 'HTML 转义转换',
            'nav' => 'HTML 转义',
            'desc' => 'HTML 转义为 JS 字符串、模板字符串或 document.write，也可反向还原并处理 HTML 实体。',
            'tags' => ['转义', 'document.write', '实体'],
            'icon' => '⇄',
            'color' => 'from-slate-500 to-slate-700',
        ],
        'tools.web-codec' => [
            'name' => 'URL 与字符编码',
            'nav' => 'URL 与编码',
            'desc' => '链接结构拆解、查询参数与 JSON 互转、按模板批量生成链接；查询字符的 ASCII、Unicode、UTF-8、UTF-16 与 GBK 编码，并提供 Emoji 表情与特殊符号大全。',
            'tags' => ['URL 参数', '编码表', 'Emoji 符号'],
            'icon' => '🔗',
            'color' => 'from-cyan-500 to-teal-500',
        ],

        'tools.text' => [
            'name' => '文本处理',
            'nav' => '文本处理',
            'desc' => '大小写切换、camelCase / snake_case 等命名风格、全角半角互转，以及去重、排序、去空行、加行号，并统计字符数、词数、行数与 UTF-8 字节数。',
            'tags' => ['大小写 / 命名风格', '全角半角', '去重 / 排序 / 统计'],
            'icon' => '¶',
            'color' => 'from-orange-500 to-amber-500',
        ],
        'tools.text-extra' => [
            'name' => '文本对比与分割',
            'nav' => '文本进阶',
            'desc' => '逐行与逐词对比差异、重复行统计排行、按长度过滤、按字符或分隔符分割、拼接为 SQL / JSON / Markdown、转义反转义、字数统计、中英标点转换、目录树生成、键值对转代码与正则测试。',
            'tags' => ['文本对比', '分割拼接', '正则测试'],
            'icon' => '¶',
            'color' => 'from-orange-500 to-rose-500',
        ],
        'tools.pinyin' => [
            'name' => '汉字转拼音',
            'nav' => '汉字转拼音',
            'desc' => '服务端词库识别多音字，支持整句、词组、姓名、首字母缩写与 URL slug，声调可选符号或数字。',
            'tags' => ['多音字', '首字母', 'slug'],
            'icon' => 'ㄆ',
            'color' => 'from-rose-500 to-pink-500',
        ],
        'tools.chinese' => [
            'name' => '简繁转换',
            'nav' => '简繁转换',
            'desc' => '基于 OpenCC 词典，支持台湾正体、香港繁体与日本新字体，可选择词汇级本地化用词转换。',
            'tags' => ['OpenCC', '台湾 / 香港', '词汇级'],
            'icon' => '简',
            'color' => 'from-emerald-500 to-teal-500',
        ],
        'tools.rmb' => [
            'name' => '金额大写',
            'nav' => '金额大写',
            'desc' => '数字与大写金额双向转换，自动处理零、万、亿进位与元角分规则，支持千分位与四舍五入。',
            'tags' => ['壹贰叁', '元角分', '双向'],
            'icon' => '¥',
            'color' => 'from-red-500 to-rose-500',
        ],

        'tools.crypto' => [
            'name' => '编码与哈希',
            'nav' => '编码与哈希',
            'desc' => 'Base64、URL、十六进制编解码，MD5 与 SHA 系列哈希，MD5(MD5)、加盐、MySQL、Shiro、NTLM 等常见格式速查，AES 对称加密解密。',
            'tags' => ['Base64', 'MD5 / SHA', '嵌套与加盐', 'AES'],
            'icon' => '🔒',
            'color' => 'from-violet-500 to-purple-500',
        ],
        'tools.crypto-extra' => [
            'name' => '进阶加密',
            'nav' => '进阶加密',
            'desc' => 'MD5、SHA 系列、SM3、RIPEMD160 摘要与 HMAC，CRC32 / BCC / LRC 校验与文件哈希；DES、3DES、RC4、Rabbit、SM4、异或对称加密；RSA 与 SM2 加解密与签名验签；摩斯、凯撒、栅栏、维吉尼亚古典密码。',
            'tags' => ['SM3 / SM4', 'RSA / SM2', '校验和'],
            'icon' => '🔐',
            'color' => 'from-violet-500 to-indigo-600',
        ],

        'tools.number' => [
            'name' => '数值与进制',
            'nav' => '数值与进制',
            'desc' => '进制转换（支持负数与超大整数）、IEEE 754 浮点位布局、原码反码补码、chmod 权限互转、屏幕 PPI 与点距、大小端与二进制逆序、模幂计算、数字排序去重统计。',
            'tags' => ['进制 / 补码', 'chmod / PPI', '大小端'],
            'icon' => '01',
            'color' => 'from-slate-600 to-slate-800',
        ],
        'tools.random' => [
            'name' => '随机数与 ID',
            'nav' => '随机与 ID',
            'desc' => '基于加密安全随机源生成随机数（范围、数量、小数位、去重、排序）、随机字符串与密码（自定义字符集、排除易混淆），以及 UUID v4 / v7、ULID、NanoID、ObjectId、短 ID，另有抽签、洗牌与掷骰子。',
            'tags' => ['随机数 / 密码', 'UUID / ULID', '抽签洗牌'],
            'icon' => '🎲',
            'color' => 'from-fuchsia-500 to-purple-500',
        ],
        'tools.generate' => [
            'name' => '生成与转换',
            'nav' => '生成与转换',
            'desc' => 'UUID、随机密码、随机字符串与占位文本生成，Unix 时间戳、颜色、进制之间相互转换。',
            'tags' => ['UUID', '时间戳', '颜色 / 进制'],
            'icon' => '⚙',
            'color' => 'from-cyan-500 to-sky-500',
        ],

        'tools.datetime' => [
            'name' => 'Cron 与时区',
            'nav' => 'Cron 与时区',
            'desc' => 'Cron 表达式解析与下次执行时间预测、20 个城市的世界时间对照与时区换算、在线秒表计时计次、公历闰年判断与农历闰月查询。',
            'tags' => ['Cron 表达式', '世界时间', '秒表 / 闰月'],
            'icon' => '⏱',
            'color' => 'from-sky-500 to-indigo-500',
        ],
        'tools.calendar' => [
            'name' => '万年历',
            'nav' => '万年历',
            'desc' => '公历农历对照日历，查看节气节日、干支生肖、宜忌冲煞与法定节假日，并支持日期相差、日期加减、农历与公历互转。',
            'tags' => ['农历 / 节气', '宜忌黄历', '日期计算'],
            'icon' => '历',
            'color' => 'from-amber-500 to-yellow-600',
        ],

        'tools.image' => [
            'name' => '图片处理',
            'nav' => '图片处理',
            'desc' => '上传图片即可压缩优化、按尺寸裁剪，并添加文字或图片水印；支持转成 JPEG / PNG / WebP，处理结果直接下载。',
            'tags' => ['压缩优化', '裁剪', '水印'],
            'icon' => '🖼',
            'color' => 'from-emerald-500 to-cyan-500',
        ],
        'tools.image-webp' => [
            'name' => '图片转 WebP',
            'nav' => '转 WebP',
            'desc' => '批量把 JPG / PNG / GIF / BMP / AVIF 转成 WebP，逐张对比转换前后的体积，可单张下载或一次性全部下载。',
            'tags' => ['WebP', '批量转换', '体积对比'],
            'icon' => '◐',
            'color' => 'from-teal-500 to-sky-500',
        ],
        'tools.favicon' => [
            'name' => '图片转 ICO',
            'nav' => '转 ICO',
            'desc' => '把 JPG / PNG / GIF / WebP 转成 favicon.ico，可在一个文件里同时打包 16 / 32 / 48 / 64 / 128 / 256 多种尺寸，保留透明通道。',
            'tags' => ['favicon', '多尺寸', '透明保留'],
            'icon' => '★',
            'color' => 'from-amber-500 to-orange-600',
        ],
        'tools.copybook' => [
            'name' => '字帖生成器',
            'nav' => '字帖生成器',
            'desc' => '输入汉字自动排成 A4 字帖：田字格 / 米字格 / 回宫格，可逐字标注拼音、选浅灰描红或空心描边，支持楷体宋体黑体，分页打印或导出 PNG。',
            'tags' => ['田字格 / 米字格', '逐字拼音', 'A4 打印'],
            'icon' => '帖',
            'color' => 'from-rose-500 to-orange-500',
        ],
        'tools.qrcode' => [
            'name' => '二维码',
            'nav' => '二维码',
            'desc' => '把文本或链接生成二维码，可调尺寸、容错级别与配色并下载 PNG；也可上传图片识别内容。',
            'tags' => ['生成', '下载 PNG', '识别'],
            'icon' => '▦',
            'color' => 'from-teal-500 to-emerald-500',
        ],
        'tools.pdf' => [
            'name' => 'PDF 工具',
            'nav' => 'PDF 工具',
            'desc' => '合并多个 PDF、按页拆分打包、添加文字或图片水印、设置打开密码与操作权限，也能把图片与文本文件转成 PDF。',
            'tags' => ['合并 / 拆分', '水印', '加密 / 转 PDF'],
            'icon' => 'PDF',
            'color' => 'from-rose-500 to-orange-500',
        ],

        'tools.video-process' => [
            'name' => '视频处理',
            'nav' => '视频处理',
            'desc' => '视频转码（MP4 H.264 / H.265、WebM VP9）、按时间点截图、多视频合并、图片或文字水印、提取音频（MP3 / M4A / WAV / FLAC）。',
            'tags' => ['转码 / 合并', '截图 / 水印', '提取音频'],
            'icon' => '🎞',
            'color' => 'from-violet-500 to-purple-600',
        ],
        'tools.ncm' => [
            'name' => '网易云 NCM 转 MP3',
            'nav' => 'NCM 转 MP3',
            'desc' => '把网易云音乐的 NCM 加密缓存还原成 MP3 / FLAC，浏览器本地解密、音频不上传，支持批量转换并按「歌手 - 歌名」自动命名。',
            'tags' => ['NCM / MP3', '本地解密', '批量'],
            'icon' => '♫',
            'color' => 'from-red-500 to-rose-500',
        ],
        'tools.music' => [
            'name' => '音乐搜索',
            'nav' => '音乐搜索',
            'desc' => '一次搜索同时查酷狗音乐、QQ 音乐与网易云音乐，按歌名、歌手或专辑找歌，结果按平台分标签页展示；免费曲目可在页面内直接试听，其余可一键跳转原曲页面到官方客户端收听。',
            'tags' => ['酷狗 / QQ / 网易云', '跨平台搜歌', '分平台标签页', '站内试听 / 跳原站'],
            'icon' => '♬',
            'color' => 'from-emerald-500 to-teal-600',
        ],
        'tools.video' => [
            'name' => 'B 站解析',
            'nav' => 'B 站解析',
            'desc' => '粘贴 B 站视频地址即可解析真实播放地址，支持清晰度与格式选择、在线预览、直链复制与下载。',
            'tags' => ['BV / av', '真实地址', '在线预览'],
            'icon' => '▶',
            'color' => 'from-pink-500 to-rose-500',
        ],
        'tools.short-video' => [
            'name' => '短视频去水印',
            'nav' => '短视频去水印',
            'desc' => '粘贴抖音、快手、小红书、微博、今日头条、皮皮虾分享链接，解析无水印视频、封面、作者与背景音乐，支持图集与实况图。',
            'tags' => ['抖音 / 快手', '无水印', '图集'],
            'icon' => '🎬',
            'color' => 'from-fuchsia-500 to-pink-500',
        ],
        'tools.vip-video' => [
            'name' => 'VIP 解析',
            'nav' => 'VIP 解析',
            'desc' => '粘贴腾讯、爱奇艺、优酷、芒果等平台的播放地址，选择解析接口后即可在页面内直接播放；解析接口由站长在后台自定义。',
            'tags' => ['多平台', '在线播放', '接口自定义'],
            'icon' => 'VIP',
            'color' => 'from-orange-500 to-amber-500',
        ],

        'tools.ip' => [
            'name' => 'IP 查询',
            'nav' => 'IP 查询',
            'desc' => '离线库查询 IP 的国家、地区、城市与运营商，并判断地址类型、换算格式、计算 IPv4 网段。',
            'tags' => ['归属地', '私网判断', '网段计算'],
            'icon' => 'IP',
            'color' => 'from-blue-500 to-indigo-500',
        ],
        'tools.punycode' => [
            'name' => '中文域名',
            'nav' => '中文域名',
            'desc' => '把中文域名（IDN）转换成 Punycode 标准编码（xn-- 前缀），支持粘贴整条链接、逐段对照与一键复制。',
            'tags' => ['Punycode', 'IDN', 'xn--'],
            'icon' => '域',
            'color' => 'from-cyan-500 to-blue-500',
        ],

        'tools.web-fetch' => [
            'name' => '网页源码',
            'nav' => '网页源码',
            'desc' => '抓取任意网页查看 HTML 源码、标题与结构统计，也可切换百度蜘蛛、Googlebot、Bingbot 等 User-Agent 并自定义请求头，模拟搜索引擎爬虫的访问效果；同时查看状态码、重定向链、响应头与耗时，服务端代访并禁止内网地址。',
            'tags' => ['源码查看', '爬虫 UA', '响应头'],
            'icon' => '🕸',
            'color' => 'from-slate-600 to-indigo-700',
        ],
        'tools.index-check' => [
            'name' => '收录查询',
            'nav' => '收录查询',
            'desc' => '输入域名，一次拿到百度、必应、搜狗、360 搜索四家给出的收录量：服务端实时抓取各家的「site:域名」结果页并解析数字，同时附上原文片段与自己做同样查询的入口；被反爬拦住或页面没给数字时如实说明原因，不编造数据。',
            'tags' => ['百度 / 必应', '搜狗 / 360', '实时抓取'],
            'icon' => '🔍',
            'color' => 'from-emerald-500 to-teal-600',
        ],
        'tools.games' => [
            'name' => '在线小游戏',
            'nav' => '在线小游戏',
            'desc' => '50 个经典小游戏合集：俄罗斯方块、吃豆人、纸牌接龙、数独、国际象棋、数织、泡泡龙、打字测速等，全部在浏览器本地运行、不联网，每个游戏单独分包加载，最高分保存在浏览器里；玩法移植自开源项目 he-is-talha/html-css-javascript-games（MIT 许可）。',
            'tags' => ['街机 / 方块', '棋类 / 纸牌', '解谜 / 打字'],
            'icon' => '🎮',
            'color' => 'from-fuchsia-500 to-indigo-600',
        ],
        'tools.maze' => [
            'name' => '迷宫生成器',
            'nav' => '迷宫生成器',
            'desc' => '三种算法随机生成无环迷宫：可调宽高、打通死胡同，一键显示最短路径答案，并导出 2 倍分辨率 PNG，全部在浏览器本地完成。',
            'tags' => ['三种算法', '显示答案', '导出 PNG'],
            'icon' => '迷',
            'color' => 'from-indigo-500 to-violet-600',
        ],
        'tools.sudoku' => [
            'name' => '数独生成器',
            'nav' => '数独生成器',
            'desc' => '一键生成标准 9×9 数独，简单 / 中等 / 困难 / 专家四档难度，题目保证唯一解；支持候选数笔记、提示、撤销、检查、计时与 A4 打印，全部在浏览器本地完成。',
            'tags' => ['四档难度', '唯一解', '笔记 / 提示'],
            'icon' => '数',
            'color' => 'from-sky-500 to-indigo-600',
        ],
        'tools.id-card' => [
            'name' => '身份证解析',
            'nav' => '身份证解析',
            'desc' => '输入 18 位（或 15 位）身份证号，离线解析出省 / 市 / 区县归属地、性别、出生日期与周岁，并校验号码是否有效；基于 hejunjie/china-division 全国行政区划数据，已撤销与变更的区划也能追溯到历史名称。',
            'tags' => ['归属地', '性别 / 生日', '校验位'],
            'icon' => '证',
            'color' => 'from-blue-500 to-cyan-600',
        ],
        'tools.phone' => [
            'name' => '手机号归属地',
            'nav' => '手机号归属地',
            'desc' => '输入 11 位手机号码，离线查出省 / 市归属地、邮政编码、电话区号与运营商，支持中国广电与虚拟运营商号段，可带 +86 前缀、空格或连字符；数据来自开源号段库 shitoudev/phone-location。',
            'tags' => ['归属地', '运营商', '邮编 / 区号'],
            'icon' => '📱',
            'color' => 'from-lime-500 to-emerald-600',
        ],
        'tools.weather' => [
            'name' => '天气查询',
            'nav' => '天气查询',
            'desc' => '查全国任意城市的实时天气、未来三天预报、24 小时逐小时走势、生活指数、空气质量与天气预警；数据来自和风天气（QWeather），由服务端请求并缓存，浏览器不直接访问第三方。',
            'tags' => ['实时 / 预报', '生活指数', '和风天气'],
            'icon' => '☀',
            'color' => 'from-sky-500 to-indigo-600',
        ],
        'tools.device' => [
            'name' => '设备与计算',
            'nav' => '设备与计算',
            'desc' => '键盘按键与 KeyCode、鼠标按键与坐标、麦克风电平、摄像头预览、屏幕分辨率与刷新率检测；并提供单位换算（长度到压力共 9 类）、年龄计算、房贷计算与 BMI 评估。',
            'tags' => ['键鼠 / 麦克风', '摄像头 / 屏幕', '单位 / 房贷 / BMI'],
            'icon' => '⌨',
            'color' => 'from-amber-500 to-orange-600',
        ],
    ],

    // 分类顺序即前台展示顺序；每个工具只归属一个分类。
    // 分类名统一 2 字：导航条各分类等宽，不会因名称长短参差而错位，也少占横向空间；
    // 名称长度一致时，顺序按「同类功能相邻、常用在前」排，新增分类请保持 2 字。
    'groups' => [
        '开发' => [
            'tools.json',
            'tools.format',
            'tools.markup',
            'tools.web-codec',
        ],
        '文本' => [
            'tools.text',
            'tools.text-extra',
            'tools.pinyin',
            'tools.chinese',
            'tools.rmb',
        ],
        '编码' => [
            'tools.crypto',
            'tools.crypto-extra',
        ],
        '数字' => [
            'tools.number',
            'tools.random',
            'tools.generate',
        ],
        '时间' => [
            'tools.datetime',
            'tools.calendar',
        ],
        '图片' => [
            'tools.image',
            'tools.image-webp',
            'tools.favicon',
            'tools.copybook',
            'tools.qrcode',
            'tools.pdf',
        ],
        '影音' => [
            'tools.video-process',
            'tools.ncm',
            'tools.music',
            'tools.video',
            'tools.short-video',
            'tools.vip-video',
        ],
        '网络' => [
            'tools.ip',
            'tools.punycode',
            'tools.web-fetch',
            'tools.index-check',
        ],
        '生活' => [
            'tools.device',
            'tools.id-card',
            'tools.phone',
            'tools.weather',
        ],
        '游戏' => [
            'tools.games',
            'tools.maze',
            'tools.sudoku',
        ],
    ],
];
