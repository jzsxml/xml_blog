# 小茉莉知识学习站（apixml.top）

基于 **Laravel 13** 的个人知识站（域名 `apixml.top`，备案名「小茉莉知识学习站」）：**博客内容** + **在线工具箱** + **资源 / 收藏 / 热榜** 等模块，后台统一管理。

| 模块 | 说明 |
| --- | --- |
| 前台 | 首页门户、文章栏目、分类 / 标签、单页、资源下载、收藏夹、热榜、音乐盒、在线工具（数量以 `config/tools.php` 的 `catalog` 为准，当前六十余个） |
| 后台 | 文章 / 分类 / 标签 / 单页 / 区块 / 资源 / 收藏 / 热榜 / 访客与工具记录等 |
| 接口 | `/api/tools/*` 供部分工具与第三方复用，JSON 响应，带限流与人机验证 |

**文档速览**： [环境要求](#环境要求) · [快速开始](#快速开始) · [功能一览](#功能一览) · [目录结构](#目录结构) · [可选配置](#可选配置env) · [常用命令](#常用命令) · [上线部署](#上线部署apixmltop) · [工程与体验](#工程与体验) · [常见问题](#常见问题)

## 技术栈

| 层次 | 说明 |
| --- | --- |
| 后端框架 | Laravel 13（PHP >= 8.3） |
| 数据库 | 默认 SQLite，可切换 MySQL |
| 前端 | Blade 模板 + Tailwind CSS 4 + Vite 8 |
| 富文本 | Quill（后台文章 / 单页编辑） |
| 服务端工具包 | `overtrue/pinyin`（拼音）、`overtrue/php-opencc`（简繁）、`zoujingli/ip2region`（离线 IP 库）、`hejunjie/china-division`（全国行政区划数据，身份证归属地解析）、`shitoudev/phone-location`（手机号段库，号段归属地查询） |
| 前端工具库 | `qrcode`、`jsqr`、`crypto-js`、`sql-formatter`、`csso`、`terser` |

## 环境要求

- PHP >= 8.3，扩展：`mbstring`、`pdo_sqlite`（或 `pdo_mysql`）、`zip`、`fileinfo`、`gd`（验证码图片生成，缺失时自动降级为算术题）、`curl` / `openssl`
- Composer 2.x（建议使用最新版）
- Node.js >= 20 + npm
- 网络可访问 B 站 / 短视频平台（仅视频解析类工具需要）

## 快速开始

在项目根目录依次执行（Windows PowerShell）：

```powershell
# 1. 安装后端依赖
composer install

# 2. 初始化环境文件并生成 APP_KEY
Copy-Item .env.example .env
php artisan key:generate

# 3. 创建 SQLite 数据库文件（仓库中不包含该文件）
New-Item -ItemType File -Force database/database.sqlite

# 4. 建表并写入演示数据（文章 / 分类 / 标签 / 单页 / 区块 / 资源）
php artisan migrate --seed

# 5. 安装并构建前端资源
npm install
npm run build

# 6. 可选：为文章封面图建立软链接（public/storage -> storage/app/public）
php artisan storage:link
```

macOS / Linux 只需替换两条命令：

```bash
cp .env.example .env
touch database/database.sqlite
```

也可以直接用项目内置的一键脚本（不包含演示数据，执行后需再手动 `php artisan db:seed`）：

```powershell
composer run setup
```

## 启动项目

### 开发模式（推荐，一条命令）

```powershell
composer run dev
```

它等价于 `php artisan dev`（Laravel 13.16+ 内置），会**同时启动**：

- HTTP 开发服务器（默认 `http://127.0.0.1:8000`）
- 队列监听 `queue:listen`
- 实时日志面板 `pail`
- Vite 前端热更新

### 分别启动

如果不想用内置的开发命令，可以开两个终端：

```powershell
# 终端 1：Web 服务
php artisan serve            # 可用 --host=0.0.0.0 --port=8080 自定义

# 终端 2：前端热更新
npm run dev
```

### 生产环境

```powershell
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize        # 缓存配置与路由，可选
```

## 访问地址与演示账号

| 入口 | 地址 |
| --- | --- |
| 前台首页 | http://127.0.0.1:8000/ |
| 文章栏目 | http://127.0.0.1:8000/articles |
| 关于本站 | http://127.0.0.1:8000/about（同 `/p/about`） |
| 在线工具 | http://127.0.0.1:8000/tools |
| 资源下载 | http://127.0.0.1:8000/resources |
| 后台管理 | http://127.0.0.1:8000/admin（生产可在 `.env` 设置 `ADMIN_PATH` 改前缀） |
| 健康检查 | http://127.0.0.1:8000/up |

演示账号（由 `DatabaseSeeder` 创建）：**admin@example.com** / **password**

## 功能一览

### 前台

| 功能 | 地址 | 说明 |
| --- | --- | --- |
| 首页 | `/` | **门户**：Hero（头像 / 昵称 / 打字机文案 / 站点统计 / 快捷入口）、站长精选一篇、最新文章预览 6 条、右侧栏（含 **热榜 Top3** 预览）；搜索框提交到文章栏目。旧链接 `/?q=`、`/?page=` 会重定向到 `/articles` |
| 文章栏目 | `/articles` | 全站文章归档：搜索、分类 Chip（进入各分类页）、分页（默认每页 10 篇）、右侧阅读榜与标签；**列表 / 网格**切换（偏好存在浏览器 `localStorage`，全站共用） |
| 博主资料 | 后台配置 | 「网站配置 → 博主资料」：头像、昵称、签名、社交链接（每行 `图标\|名称\|地址`）。首页顶栏与关于页、侧栏资料卡读取同一份数据 |
| 文章订阅 | `/feed` | Atom Feed，最近 30 篇已发布文章；全站 `<head>` 与文章栏目提供订阅入口 |
| 文章详情 | `/posts/{slug}` | 阅读统计、相关文章、标签、分类树、区块插槽；面包屑含「文章栏目」 |
| 分类页 | `/categories/{slug}` | 渐变顶栏 + **卡片网格**（可与列表切换），含子分类与子树文章；每页 9 篇 |
| 标签页 | `/tags/{slug}` | 标签下文章，支持列表 / 网格切换 |
| 单页 | `/p/{slug}` | 通用单页模板；可勾选加入导航 |
| 关于本站 | `/about`、`/p/about` | **专用模板**（`slug=about`）：站务说明、栏目入口、隐私处理、技术与维护；后台单页正文显示在「站长补充」。执行 `AboutPageSeeder` 可重置简介与补充段 |
| 资源下载 | `/resources` | 搜索、按类型 / 标签筛选、分页 |
| 资源详情 | `/resources/{slug}` | 本地下载或网盘 **签名确认中转**（同收藏夹）后跳转，获取计数 |
| 收藏夹 | `/bookmarks` | 外链卡片墙，标签筛选 |
| 热榜 | `/hot`、`/hot/{slug}` | 多平台榜单聚合，定时采集（见「热榜自动采集」） |
| 音乐盒 | `/music` | 曲目列表；播放器按需加载，跨页不中断播放 |
| 在线工具 | `/tools` | 全部分组与工具见 `config/tools.php`；支持 `?q=` 搜索与浏览器内「最近使用」（最多 8 条） |

### 后台（`/admin`，需登录）

| 模块 | 说明 |
| --- | --- |
| 仪表盘 | 内容统计卡片 + **运营报表**（14 日访客/工具趋势、热门入口页、工具用量排行、热榜采集/待处理反馈提醒）+「最近更新」「阅读排行」 |
| 文章管理 | 增删改查、草稿与发布、发布时间、封面图上传（自动替换与清理旧图）、标签、slug 自动生成并保证唯一、搜索与状态筛选 |
| 分类管理 | 支持多级分类（`parent_id` + 后代 ID 聚合查询） |
| 标签管理 | 可在文章表单中用逗号 / 空格批量输入，自动创建不存在的标签 |
| 单页管理 | 富文本编辑、状态、排序、是否加入前台导航 |
| 区块管理 | 广告代码 / 统计脚本 / 公告等片段，9 个插槽位置（全站顶部、页脚、首页底部、首页侧栏、文章顶部 / 底部 / 侧栏、单页底部、工具页顶部），支持 html 与纯文本两种类型、启用停用、排序 |
| 资源管理 | 本地文件上传（单文件上限 8 MB，禁止上传 php / sh / py 等脚本后缀）或网盘链接（百度、阿里云、夸克、天翼、迅雷、蓝奏等），可为资源打标签（前台据此筛选），含下载计数与后台预览下载 |
| 收藏夹管理 | 添加 / 编辑外部网址（名称、URL、简介、自定义图标），标签归类、状态（已发布 / 已隐藏）、排序，前台按标签筛选并统计访问次数 |
| 访客记录 | 自动记录前台页面访问；支持趋势图、热门路径、地区排行；**按当前筛选导出 CSV**（最多 5000 条）；可一键清空 |
| 热榜管理 | 维护热榜平台（名称、标识、图标 / 配色、来源地址、启用、排序、同步时间）与榜单条目（排名、标题、链接、热度值、热度标签、摘要），条目可按平台筛选与搜索；支持定时自动采集（见「热榜自动采集」一节） |
| 工具记录 | 各工具接口调用记录（含失败原因）；**趋势与用量排行**；按筛选 **导出 CSV**；前台「最近解析」与后台列表同源（每 IP 每工具最多保留 20 条） |

区块在前台通过 `<x-blocks position="post_bottom" />` 组件或 `@block('post-bottom-ad')` 指令渲染，渲染结果缓存 10 分钟，后台保存时自动清理缓存。

### 文章列表视图

首页「最新文章」、文章栏目、分类页、标签页标题旁提供 **列表 / 网格** 切换：

- 逻辑：`resources/js/blog-post-view.js`，挂载于全局 `app.js`
- 偏好键：`blog.postListView`（`list` | `grid`）
- 首屏：`layouts/site.blade.php` 内联脚本读取偏好，减轻闪烁
- 模板：`post-list-dual` 同时输出 `post-row` 与 `post-card`

### 前台本地化

默认语言 `zh_CN`（`.env` 的 `APP_LOCALE`，分页等文案见 `lang/zh_CN.json` 与 `lang/zh_CN/pagination.php`）。

### 在线工具（节选，完整清单以 `/tools` 与 `config/tools.php` 为准）

| 分组 | 工具 | 地址 | 运行位置 |
| --- | --- | --- | --- |
| 图片与文档 | 图片转 WebP（批量转换、转换前后体积对比、逐张或全部下载） | `/tools/image-webp` | 服务端接口 |
| 开发工具 | JSON 解析 / 格式化（校验、压缩、转义、转 JS / TS / PHP） | `/tools/json` | 浏览器本地 |
| 开发工具 | 代码压缩 / 格式化（JS、CSS、HTML、JSON、SQL，显示压缩比） | `/tools/code` | 浏览器本地 |
| 开发工具 | 加密 / 编码（Base64、URL、Hex、MD5 / SHA、AES） | `/tools/crypto` | 浏览器本地 |
| 开发工具 | JS / HTML 转换（转义、模板字符串、document.write、实体还原） | `/tools/markup` | 浏览器本地 |
| 中文处理 | 汉字转拼音（多音字、首字母、slug、声调符号 / 数字） | `/tools/pinyin` | 服务端接口 |
| 中文处理 | 简体 / 繁体转换（OpenCC，支持台湾正体、香港繁体、日本新字体） | `/tools/chinese` | 服务端接口 |
| 中文处理 | 人民币金额大写（双向转换，元角分与万亿进位） | `/tools/rmb` | 服务端接口 |
| 中文处理 | 大小写 / 全角半角（命名风格转换、空白清理） | `/tools/case` | 浏览器本地 |
| 中文处理 | 文本处理（去重、排序、去空行、加行号、字数统计） | `/tools/text` | 浏览器本地 |
| 实用工具 | 二维码生成 / 解析（可调尺寸、容错、配色，下载 PNG） | `/tools/qrcode` | 浏览器本地 |
| 实用工具 | 生成 / 转换（UUID、随机密码、时间戳、颜色、进制） | `/tools/generate` | 浏览器本地 |
| 实用工具 | IP 地址查询（离线库归属地、私网判断、网段计算） | `/tools/ip` | 服务端接口 |
| 实用工具 | 身份证归属地解析（省市区、性别、生日、校验位，记录只存脱敏号码） | `/tools/id-card` | 服务端接口 |
| 实用工具 | 手机号码归属地查询（省 / 市、邮编、区号、运营商，含广电与虚拟运营商号段） | `/tools/phone` | 服务端接口 |
| 实用工具 | 天气查询（实时、未来三天、24 小时走势、生活指数、空气质量与预警，数据来自和风天气） | `/tools/weather` | 服务端接口 |
| 实用工具 | B 站视频解析（BV / av 号，清晰度与格式选择、在线预览） | `/tools/video` | 服务端接口 |
| 实用工具 | 短视频去水印（抖音、快手、小红书、微博、今日头条、皮皮虾） | `/tools/short-video` | 服务端接口 |
| 音视频 | 网易云 NCM 转 MP3（还原缓存为 MP3 / FLAC，本地解密、批量、自动命名） | `/tools/ncm` | 浏览器本地 |
| 音视频 | 音乐搜索（酷狗 / QQ 音乐 / 网易云跨平台搜歌，免费曲目站内试听） | `/tools/music` | 服务端接口 + 本机 Node 边车 |

新增工具的做法：在 `resources/js/tools/` 添加入口脚本，注册到 `vite.config.js` 的 `input`，再新增对应的 Blade 页面与路由（`routes/web.php` 的 `tools` 分组）。

> IP 地址查询、身份证解析、手机号归属地、天气查询、网站收录查询、B 站视频解析、短视频去水印的每次调用都会写入「工具记录」（含完整返回结果，每个 IP 每工具保留最近 20 条）：前台对应页面提供「最近查询 / 最近解析」，点击即可回放当时的结果，无需重新请求平台；后台可在「工具记录」中查看与清理。

### 开放接口（`/api/tools/*`）

统一使用 `POST` + JSON，普通接口限流 60 次 / 分钟。

| 方法 | 地址 | 参数 | 说明 |
| --- | --- | --- | --- |
| POST | `/api/tools/pinyin` | `text`、`mode`、`tone`、`separator`、`uppercase`、`capitalize` | 汉字转拼音 |
| POST | `/api/tools/chinese-convert` | `text`、`strategy`（如 `S2T`） | 简繁转换 |
| POST | `/api/tools/rmb` | `text`、`direction`（`to-upper` / `to-number`） | 金额大小写 |
| POST | `/api/tools/ip` | `ip`（留空则查询访问者自身 IP） | IP 归属地与格式信息 |
| POST | `/api/tools/id-card` | `id`（15 / 18 位身份证号，可带空格与连字符） | 身份证归属地解析（省市区、性别、生日、周岁、校验位；返回与记录均为脱敏号码） |
| POST | `/api/tools/phone` | `phone`（11 位手机号，可带 `+86` 前缀、空格与连字符） | 手机号归属地查询（省 / 市、邮编、区号、运营商；号段未收录时 `found=false`，不报错） |
| POST | `/api/tools/weather` | `location`（城市名称或 LocationID，留空用后台默认城市） | 天气查询（实时、逐天、逐小时、生活指数、空气质量、预警；城市不存在 422，未配置或上游异常 502） |
| POST | `/api/tools/index-check` | `domain`（域名或整条网址，也接受 `site:` 写法）、`force`（跳过缓存） | 网站收录查询：并发抓百度 / 必应 / 搜狗 / 360 的 `site:` 结果页解析收录量，取不到时以 `blocked` / `no_count` / `error` 返回原因（限流 10 次/分钟） |
| GET | `/api/tools/video/captcha` | — | 获取人机验证挑战（含配额状态） |
| POST | `/api/tools/video` | `url`、`quality`、`format`、`captcha_challenge`、`captcha_code` | B 站视频解析 |
| POST | `/api/tools/short-video` | `url`、`platform`、`captcha_challenge`、`captcha_code` | 短视频去水印解析 |
| GET | `/api/tools/short-video/stream` | `t` / `e` / `sig`（兼容旧版 `url` + `e` + `sig`） | 视频预览代理（短 token 避免超长直链截断 query；透传 Range） |
| POST | `/api/tools/music/search` | `keyword`、`sites[]`（`kugou` / `tencent` / `netease`）、`page` | 跨平台搜歌：一次并行查多个平台，单平台失败不影响整体，原因在 `errors` 里返回 |
| POST | `/api/tools/music/play` | `site`、`id` | 解析试听地址，返回站内签名代理链接（不暴露平台直链） |
| GET | `/api/tools/music/stream` | 签名参数 | 试听代理（透传 Range，供浏览器拖动进度条） |
| GET | `/api/tools/records` | `tool`（`ip` / `id-card` / `phone` / `weather` / `video` / `short-video` 等，见 `ToolRecord::TOOLS`）、`limit` | 工具使用记录：只返回请求方 IP 自己的记录，含完整返回结果，供「最近查询 / 最近解析」回放 |
| DELETE | `/api/tools/records` | `tool` | 清空请求方 IP 在该工具下的记录 |

示例：

```bash
curl -X POST http://127.0.0.1:8000/api/tools/pinyin \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"text":"重庆火锅","mode":"sentence","tone":"symbol"}'
```

视频解析类接口额外有防护（配置见 `config/bilibili.php` 的 `limits`）：冷却 2 秒、每 IP 每分钟 10 次、每天 300 次请求、每天 100 次解析，前 5 次解析免验证码，通过验证码后 30 分钟内免验证（次数限制依然生效）。

## 目录结构

```
app/
├── Http/Controllers/
│   ├── Admin/       后台：文章、分类、标签、单页、区块、资源、收藏夹、热榜、访客记录、登录、仪表盘
│   ├── Blog/        前台：文章、分类、标签、单页、资源、收藏夹、热榜
│   └── Api/Tools/   在线工具接口
├── Http/Middleware/ RecordVisit：前台访客记录（去重、排除后台与接口）
├── Models/          Post、Category、Tag、Page、Block、Resource、Bookmark、HotPlatform、HotItem、ToolRecord、Visit、User
├── Services/        拼音、简繁、金额、IP 查询、B 站解析、短视频解析、音乐搜索、验证码、解析防护
├── Services/Music/  音乐边车服务的客户端与异常（平台签名由边车负责，这里只做聚合与错误收敛）
└── Support/         Bilibili / ShortVideo 解析实现（短视频解析源自开源项目 jiuhunwl/short_videos，MIT）
config/              bilibili.php、short_video.php、tool_music.php 为工具相关配置
music-service/       音乐搜索边车服务（Node + @meting/core，可选组件，见「音乐搜索（可选组件）」）
database/migrations/ 用户 / 缓存 / 队列 + 分类、文章、单页、区块、标签、资源、收藏夹、访客、热榜、工具记录、新闻 / 技术热榜平台共 18 个迁移
database/seeders/    演示数据（含生成的示例资源文件）
resources/js/tools/  各在线工具的前端脚本
resources/views/     Blade（`blog/home`、`blog/articles`、`blog/about` 等前台页；admin / tools）
lang/                前台翻译（如 `zh_CN.json` 分页文案）
routes/              web.php 前台与后台、api.php 工具接口、console.php 定时任务
scripts/             `check-vite-input.mjs`（构建前校验 `@vite` 是否登记）
```

## 可选配置（`.env`）

| 变量 | 说明 |
| --- | --- |
| `APP_NAME` | 站点名称，显示在前台页头、页脚与后台侧栏 |
| `APP_URL` | 站点地址，影响生成的链接与 sitemap |
| `APP_LOCALE` | 前台默认语言，推荐 `zh_CN` |
| `APP_TIMEZONE` | 默认 `Asia/Shanghai` |
| `ADMIN_PATH` | 后台 URL 前缀（默认 `admin`），上线建议改为随机串；`robots.txt` 会 `Disallow` 该路径 |
| `ADMIN_EMAIL` | 与管理员账号邮箱一致时，**仅该用户可登录后台**（留空则不额外限制） |
| `ADMIN_INITIAL_PASSWORD` | `db:seed` / `blog:seed` 创建管理员时的初始密码（留空则随机打印到终端） |
| `DB_CONNECTION` / `DB_*` | 默认 `sqlite`；改为 `mysql` 并填写主机、库名、账号即可切换 |
| `VISIT_RECORDING` / `VISIT_MAX_PER_MINUTE` | 访客写库开关与每分钟上限 |
| `BILIBILI_SESSDATA` | B 站登录 Cookie 中的 `SESSDATA`，填写后可解析 1080P 及以上清晰度（不填仅约 360P） |
| `BILIBILI_TIMEOUT` | B 站接口超时秒数，默认 15 |
| `SHORT_VIDEO_DOUYIN_COOKIE` / `SHORT_VIDEO_KUAISHOU_COOKIE` / `SHORT_VIDEO_XIAOHONGSHU_COOKIE` | 对应平台登录后的完整 Cookie，显著提高解析成功率 |
| `SHORT_VIDEO_TIMEOUT` / `SHORT_VIDEO_CACHE_TTL` / `SHORT_VIDEO_STREAM_TTL` | 请求超时、结果缓存、预览代理签名有效期 |
| `TOOL_MUSIC_ENABLED` / `TOOL_MUSIC_ENDPOINT` / `TOOL_MUSIC_TOKEN` | 音乐搜索：是否启用、边车服务地址（默认 `http://127.0.0.1:18765`）与访问令牌；令牌需与 `music-service/.env` 的 `METING_TOKEN` 一致，留空则音乐搜索不可用 |
| `TOOL_MUSIC_TIMEOUT` / `TOOL_MUSIC_CACHE_TTL` / `TOOL_MUSIC_LIMIT` / `TOOL_MUSIC_BITRATE` / `TOOL_MUSIC_STREAM_TTL` | 音乐搜索：请求超时、搜索结果缓存、单平台返回条数、期望码率、试听代理签名有效期 |
| `QWEATHER_KEY` / `QWEATHER_HOST` | 天气查询：和风天气 API Key 与 API Host；**后台「网站配置 → 天气服务」优先**。`QWEATHER_HOST` **必填**，填控制台「设置 → API Host」分配的专属域名（形如 `abcdefg.xy.qweatherapi.com`）；公共地址 `devapi.qweather.com` / `api.qweather.com` 对新账号会返回 403 Invalid Host，只有早期账号还能用 |
| `QWEATHER_DEFAULT_LOCATION` / `QWEATHER_ENABLED` / `QWEATHER_TIMEOUT` / `QWEATHER_CACHE_TTL` | 天气查询：默认城市（名称或 LocationID；国内访客优先按其 IP 归属地定位，境外 IP 不自动查询，定位不到时才用它）、是否启用、超时秒数、同城结果缓存秒数（默认 600，和风数据约 10 分钟一更） |
| `QWEATHER_PER_DAY` / `QWEATHER_PER_MINUTE` / `QWEATHER_COOLDOWN` | 天气查询限流（按 IP）：每天真正请求和风的次数（默认 20）、每分钟次数（默认 12）、两次查询最小间隔秒数（默认 1）；命中缓存（`QWEATHER_CACHE_TTL` 内查同一城市）的重复查询不占每日次数，配置见 `config/qweather.php` 的 `limits` |
| `TOOL_SITE_INDEX_ENABLED` / `TOOL_SITE_INDEX_CACHE_TTL` | 网站收录查询：是否启用、同一域名同一引擎的结果复用秒数（默认 300，前台可勾选「跳过缓存」强制重抓），配置见 `config/tool_site_index.php` |
| `TOOL_SITE_INDEX_TIMEOUT` / `TOOL_SITE_INDEX_CONNECT_TIMEOUT` | 网站收录查询：单个搜索引擎的超时与连接超时秒数（默认 12 / 5），四家并发发出 |

> 抖音必须使用带登录态的 Cookie（如 `sessionid`、`ttwid` 等），只填设备标识会按游客处理并解析失败。

> 和风天气需要先到[控制台](https://console.qweather.com/)创建项目与 API Key，并把接口权限勾上（实时天气、3 天预报、24 小时预报、生活指数、空气质量、预警）。
> 还要到控制台**「设置 → API Host」**复制你自己账号的专属域名填进 `QWEATHER_HOST`——现在公共地址对新账号一律返回 `403 Invalid Host`，这一步不能省。
> 只支持 **API Key** 认证，不需要 JWT 私钥；天气数据由服务端请求后缓存，浏览器不会拿到 Key。工具页在缺 Key 或 Host 写错时会直接给出对应提示，不会只抛一句「连接失败」。

## 常用命令

| 命令 | 说明 |
| --- | --- |
| `composer run dev` | 一键启动开发环境（服务、队列、日志、Vite） |
| `php artisan dev` | 同上，等价写法 |
| `php artisan serve` | 仅启动 Web 服务 |
| `npm run dev` / `npm run build` | 前端热更新 / 生产构建（`build` 会先跑 `check:vite` 校验 Blade 的 `@vite` 引用是否都登记进 `vite.config.js` 的 input 清单，漏登记直接中止构建） |
| `php artisan migrate --seed` | 迁移并写入演示数据 |
| `php artisan db:seed` | 仅写入演示数据（可重复执行） |
| `php artisan blog:seed` | 首次部署补 20 篇技术文章（只在文章表为空时写入，`--force` 才覆盖已有文章） |
| `php artisan db:seed --class=AboutPageSeeder` | 更新「关于本站」单页的 SEO 简介与站长补充正文（`slug=about`） |
| `php artisan hot:fetch` | 采集各平台热榜（可加平台 slug 只采一个，`--dry-run` 只试运行不写库） |
| `php artisan migrate:fresh --seed` | 重建数据库并填充数据（会清空现有数据） |
| `composer run test` | 运行测试（`php artisan test`） |
| `./vendor/bin/pint` | 代码风格格式化（Laravel Pint） |
| `php artisan storage:link` | 建立封面图访问软链接 |
| `php artisan optimize:clear` | 清理配置 / 路由 / 视图缓存 |
| `php artisan site:check` | 上线前工程自检（`manifest.json`、调试模式、队列、残留 `vite.hot` 等） |
| `composer run preflight` | `site:check` + `npm run check:vite` 一键预检 |

## 上线部署（apixml.top）

站点域名 `apixml.top`，备案名称「小茉莉知识学习站」。品牌资源：

| 资源 | 位置 |
| --- | --- |
| LOGO（矢量 SVG） | `storage/app/private/site/logo.svg`，经 `/site-media/site/logo.svg` 输出，后台「网站配置 → LOGO 与图标」可随时替换 |
| 浏览器标签图标 | 同 LOGO（现代浏览器支持 SVG favicon），未配置时回落 `public/favicon.ico` / `icon-192.png` / `apple-touch-icon.png` |
| 分享图 og:image | `public/images/og.jpg`（1200×630，约 50KB），前台 head 已输出 OG / Twitter Card meta |
| 收录入口 | `/sitemap.xml`、`/feed`（Atom）、`/robots.txt` 由路由动态输出，域名变更无需改文件 |
| PWA | `/site.webmanifest` 由应用输出（站名跟随后台配置）；`public/sw.js` 仅缓存 `/build/` 静态资源 |

### 部署步骤（Linux + Nginx 为例）

1. 上传代码到服务器（不含 `vendor/`、`node_modules/`），PHP 8.3+ 并启用 `mbstring`、`pdo_sqlite`（或 `pdo_mysql`）、`zip`、`fileinfo`、`gd`、`curl`；视频处理工具另需 `ffmpeg`
2. `cp .env.production.example .env`，按需修改（数据库 / SMTP / 各工具 Cookie），执行 `php artisan key:generate`
3. `composer install --optimize-autoloader --no-dev`
4. `php artisan migrate --force`；演示数据（`db:seed`）仅在全新库且需要时执行，上线后务必修改演示账号 `admin@example.com` 的密码
5. `npm install && npm run build`（或部署前本地 `composer run preflight` 预检）
6. **缓存加速（必做）**：`php artisan optimize`（等价于 `config:cache` + `route:cache` + `view:cache`，仓库也提供 `composer run optimize`）。**每次更新代码后都要重新执行**，否则可能继续读旧的配置 / 路由 / 视图缓存
7. Nginx 站点根目录指向 `public/`，配置 `try_files $uri $uri/ /index.php?$query_string`；全站 HTTPS，并在 `.env` 开启 `SESSION_SECURE_COOKIE=true`
8. 常驻进程与调度：
   - 队列：`php artisan queue:work --sleep=1 --tries=3`（用 supervisor 常驻）
   - 定时任务：cron 增加 `* * * * * php /path/to/artisan schedule:run`（热榜采集已注册在 `routes/console.php`，每 20 分钟自动跑一次 `hot:fetch`）
9. 目录权限：`storage/`、`bootstrap/cache/` 与 `database/`（SQLite 时含数据库文件）对 PHP 进程可写
10. （可选）音乐搜索需要额外常驻一个 Node 边车服务，见下节；不部署它不影响站点其它功能

### 负载与并发（MySQL 部署）

测速工具从多个节点同时抓首页就 502/卡死，通常是三件事叠加：PHP-FPM worker 太少、MySQL 连接数不够、每个请求还在写库。按下面顺序调，先看日志再改参数：

```bash
dmesg -T | grep -i -E "out of memory|killed process"          # 内存被打爆
tail -50 /www/server/php/82/var/log/php-fpm.log               # pool exhausted
grep -i -E "502|504|upstream timed out" /www/wwwlogs/*.error.log
mysql -e "show variables like 'max_connections'; show status like 'Threads_connected';"
```

| 配置 | 1.6G 内存 | 2 核 2G | 4 核 4G |
|---|---|---|---|
| `pm.max_children`（每 worker 约 40–60MB） | 6 | 20 | 40 |
| MySQL `max_connections`（≥ worker 数 + 20） | 30 | 80 | 150 |
| MySQL `innodb_buffer_pool_size` | 128M | 512M | 1G |
| MySQL `performance_schema` | OFF | OFF | OFF |
| `innodb_flush_log_at_trx_commit` | 2 | 2 | 2 |

这几个 FPM 参数**不在 php.ini 里**，而在 PHP-FPM 的池配置文件：

```bash
# 路径随 PHP 版本变化，先确认站点用的是哪个版本
ls /www/server/php/
grep -E "^(pm|pm\.|request_terminate_timeout|;request_terminate_timeout)" \
     /www/server/php/84/etc/php-fpm.d/www.conf
```

宝塔界面路径：软件商店 → PHP-8.x → 设置 → 「性能调整」（可视化改 `pm.max_children`），
或「配置修改 → 切换到 www.conf」；直接改文件后必须重载：

```bash
systemctl restart php-fpm-84    # 服务名同样带版本号
ps aux | grep -c "[p]hp-fpm: pool"   # 应约等于 max_children
```

`request_terminate_timeout` 在宝塔默认是注释掉的（`;request_terminate_timeout = 0`），所以搜不到。
本站有视频转码 / PDF 处理（单个任务可能跑几分钟），**不要设成 30 秒**，否则长任务会被直接杀掉：

```ini
request_terminate_timeout = 300   ; 5 分钟，配合 Nginx fastcgi_read_timeout 300
pm.max_requests = 300
```

#### 2 核 1.6G 的内存预算

按这张表分配，常态占用约 60%，不会再被 OOM：

| 进程 | 目标 RSS | 设置 |
|---|---|---|
| 系统 + 宝塔面板 + cron | 220–280M | 停掉不用的面板插件 |
| MySQL 8.4 | 280–330M | `buffer_pool=128M`、`performance_schema=OFF` |
| PHP-FPM（6 worker） | 240–300M | `pm=static`、`max_children=6` |
| Nginx（2 worker） | 20–30M | 默认即可 |
| Node 音乐边车 | 0（不用就关） | `TOOL_MUSIC_ENABLED=false` |

MySQL 里还有几项**按连接分配**的缓冲，默认值对 1.6G 偏高，可以一起降：

```ini
read_buffer_size = 128K
read_rnd_buffer_size = 256K
sort_buffer_size = 256K
join_buffer_size = 256K
tmp_table_size = 16M
max_heap_table_size = 16M
table_open_cache = 256
innodb_redo_log_capacity = 48M
```

PHP 侧（php.ini，宝塔「配置修改」）：

```ini
memory_limit = 128M              ; 工具页会在运行时临时调高到 256M
opcache.memory_consumption = 64  ; 够用，128 反而白占
opcache.interned_strings_buffer = 8
opcache.jit = off                ; JIT 额外占 30–100M，小机器关掉
```

另外：卸载不用的 PHP 扩展（xdebug 最占内存，imagick 用不上就删）、`worker_processes 2;`（Nginx）、加 2G swap 并设 `vm.swappiness=10`。

其他要点：

- **会话 / 缓存不要用 `database` 驱动**：实测首页 23 条 SQL 里有 9 条是缓存读取、3 条是会话读写；换 `file` 或 `redis` 后首页降到约 12 条，也不再在 `sessions` 表上互相等锁。
- **开启慢查询**：`SET GLOBAL slow_query_log=ON; SET GLOBAL long_query_time=1;`，再用 `SHOW FULL PROCESSLIST` 看是否有长时间 `Sending data` 的语句。
- **Nginx 加 60 秒微缓存**（前台无 POST 表单，匿名访客内容一致）：`fastcgi_cache` + `fastcgi_cache_valid 200 60s`，`/admin`、POST、带查询参数的请求设 `skip_cache`。命中后请求不进 PHP。
- **访客统计可一键关闭**：`VISIT_RECORDING=false` + `php artisan optimize`，页面功能不受影响。

### 线上没有文章？

数据库文件（`database/database.sqlite`）不进仓库，`migrate --force` 只建表不写内容，所以新服务器打开首页会是空的。两种处理方式：

```bash
# 方式一：跑初始化命令（文章表为空才写入，已有内容会跳过）
php artisan blog:seed

# 方式二：只重建内容，明确覆盖
php artisan blog:seed --force
```

`blog:seed` 会一并创建分类、标签，并把封面 / 正文图指向 `public/images/posts/{slug}-cover.webp`、`{slug}-body.webp`。**这个目录必须跟着代码一起发布**，否则文章能打开但图片 404（命令结束时也会提示）。

空库首次执行时还会：创建管理员 `admin@example.com`（随机初始密码直接打印在终端，登录后请立即修改）、补上「关于本站」单页（`/about` 在 sitemap 里，缺页会变 404）。第二次执行会检测到已有文章并跳过。

`deploy.sh` 与 `deploy-remote.sh` 已在 `migrate --force` 之后自动执行这一步，首次部署无需手工干预。

### 音乐搜索（可选组件）

`/tools/music` 的搜索与试听地址要计算各音乐平台的加密 / 签名参数，这类逻辑版本变动频繁，因此没有在 PHP 里重复实现，而是交给一个只监听本机的 Node 边车服务（`music-service/`，基于 MIT 协议的 `@meting/core`，零外部依赖）。

**不部署这个边车，站点其它功能完全不受影响**，只会在打开 `/tools/music` 时提示服务未启动。

1. 服务器安装 Node 18+（建议 20 / 22），进入目录装依赖（只有 1 个包、无子依赖）：

   ```bash
   cd music-service
   npm install --omit=dev
   ```

2. 生成访问令牌并写入两处，两边必须一致：

   ```bash
   cp .env.example .env
   openssl rand -hex 16
   # 写入 music-service/.env 的 METING_TOKEN
   # 写入站点 .env 的 TOOL_MUSIC_TOKEN
   ```

   两边都没填时边车会自己随机生成一把并打印在启动日志里，把它抄到站点 `.env` 即可。

3. 常驻运行（只监听 127.0.0.1，端口不必对外开放）：

   ```bash
   # supervisor / pm2 均可，pm2 示例
   pm2 start server.mjs --name xml-blog-music
   pm2 save
   ```

   宝塔面板可用「Node 项目」添加：启动文件 `server.mjs`、运行目录 `music-service`、端口 `18765`、绑定 `127.0.0.1`。

4. 确认服务正常，再回站点执行 `php artisan optimize` 让新令牌生效：

   ```bash
   curl http://127.0.0.1:18765/health
   # {"ok":true,"platforms":["netease","tencent","kugou","kuwo","baidu"],...}
   ```

**平台能力（实测结论，不是配置问题）**

| 平台 | 搜索 | 试听 |
| --- | --- | --- |
| 酷狗音乐 | 可用 | 免费曲目可用；付费 / 版权受限会返回「需要付费」。库内置的取址网关已失效，边车改用移动端明文接口补上 |
| QQ 音乐 | 可用 | 同上，只有免费曲目 |
| 网易云音乐 | 可用 | **当前不开放**：匿名请求实测能拿到完整直链，但为避免合规风险只做搜索展示。确认要放开，把 `config/tool_music.php` 里 `netease` 的 `playable` 改成 `true` 即可，后端已完整支持 |
| 酷我 / 百度 | 已失效 | 未接入（搜索接口不再返回数据） |

平台接口随时会变，排查先看边车日志（`pm2 logs xml-blog-music`）。`@meting/core` 仍在活跃维护，平台改版后升级依赖通常就能跟上：

```bash
cd music-service && npm update @meting/core && pm2 restart xml-blog-music
```

> 该工具只做检索与在线试听，音频经服务端转发、不落盘。请仅用于个人试听，不要用于下载或传播受版权保护的内容。

### 页面加载慢，按这个顺序排查

本站每页只有十几次查询、前端资源也做了哈希与缓存，正常情况下 TTFB 在几十毫秒。线上明显偏慢时，越靠前的项收益越大：

1. **PHP OPcache 必须开启**（最常见的原因）。`php.ini`：

   ```ini
   opcache.enable=1
   opcache.memory_consumption=128
   opcache.max_accelerated_files=20000
   opcache.validate_timestamps=0   ; 生产建议关闭，改代码后重启 php-fpm
   ```

2. **生产缓存**：`php artisan optimize`（更新代码后重跑）。可用 `php artisan about` 确认已生效。
3. **会话 / 缓存别用数据库驱动**：`.env` 用 `SESSION_DRIVER=file`、`CACHE_STORE=file`（生产示例已默认如此）。数据库驱动每个请求都要多读写一次库，用 SQLite 时还会和其他写入抢锁；内存富余就上 redis（`CACHE_STORE=redis`、`SESSION_DRIVER=redis`，需 phpredis 扩展）。
4. **Nginx 开压缩与静态资源强缓存**（Vite 产物带内容哈希，可放心长缓存）：

   ```nginx
   gzip on;
   gzip_comp_level 5;
   gzip_min_length 1024;
   gzip_types text/plain text/css application/javascript application/json image/svg+xml;

   location /build/ {
       expires 1y;
       add_header Cache-Control "public, immutable";
       access_log off;
   }
   ```

   有条件再启用 brotli，并把 HTTP/2 打开（`listen 443 ssl http2;`）。
5. **确认不是调试模式**：`APP_ENV=production`、`APP_DEBUG=false`。开着 debug 会禁用部分缓存、并写入大量日志。
6. **确认 `public/vite.hot` 不存在**：它是本地 `npm run dev` 的开发标记；线上一旦残留，页面会去连不存在的 Vite 开发服务器，资源一直转圈。删掉它，并确保执行过 `npm run build`。
7. **访客记录已在响应之后写库**（中间件走 `terminate()`），不占用页面响应时间；不需要访客统计时，可在 `bootstrap/app.php` 里去掉 `RecordVisit`。
8. **SQLite 写入争用**：内容量不大时 SQLite 完全够用；但并发写多（大量采集、访客记录、后台操作）会互相等锁，建议换 MySQL / MariaDB，并给 `posts`、`hot_items` 等表加好索引。
9. **定位慢在哪**：`php artisan about` 看驱动与版本；`storage/logs/laravel.log` 看异常与慢请求；数据库侧开慢查询日志。

> 顺带一提：热榜聚合页原先每个平台各查一次榜单（平台多时十几次查询），现已合并为一次查询后在内存里分组；前台导航用到的单页 / 热榜平台也做了缓存（后台改动会立即失效，10 分钟只是兜底）。
>
> 音乐盒播放器已改为**按需加载**：首屏不再输出播放器 DOM 与歌单数据，也不再打进播放器脚本，只保留右下角一个入口按钮；用户点该入口、或在音乐盒页点「播放全部 / 某首播放」时，才由 `resources/js/app.js` 的 `initMusicBox()` 去 `/music/player` 取播放器片段插入 DOM，再 `import('./music-player.js')`。播放器仍挂在 `#page-shell` 之外，加载后站内切页不中断播放。

### 热榜自动采集

站点「热榜」页支持定时采集真实榜单，无需第三方服务：

- **开箱可用**：百度热榜（解析页面内嵌数据块）、抖音热榜（公开榜单接口）、腾讯新闻 / 网易新闻 / 新浪新闻 / 凤凰网 / InfoQ / 澎湃新闻（各自公开的热点榜接口）、贴吧热议 / 豆瓣小组精选（解析页面服务端渲染的榜单），都不需要任何配置
- **需要 Cookie**：微博、知乎、B 站接口有风控，登录后在浏览器复制对应站点的整段 Cookie，填到 `.env` 的 `HOT_COOKIE_WEIBO` / `HOT_COOKIE_ZHIHU` / `HOT_COOKIE_BILIBILI` 即自动启用；未配置时跳过该平台，不影响已有榜单
- **平台覆盖**：目前支持百度、抖音、知乎、微博、B 站、腾讯新闻、网易新闻、新浪新闻、凤凰网、InfoQ、澎湃新闻、贴吧热议、豆瓣小组精选等平台，单个平台一次可采 20~50 条
- **新闻 / 技术热榜说明**：腾讯取 `r.inews.qq.com` 热点榜接口（首条为榜单说明，已自动跳过）；网易取 `m.163.com` 热点流（接口本身不含热度值）；新浪取 `top.news.sina.com.cn` 每日总排行（当日榜单未生成时自动回退前一天）；凤凰解析 `s.ifeng.com` 页面内嵌的 `allData` 数据块（页面字符串里含 `</script>`，按花括号配对提取）；InfoQ 用 `public/v1/my/recommond` 站内接口（该接口按时间倒序返回，已按阅读量重排为热门次序）；澎湃用 `cache.thepaper.cn/contentapi/wwwIndex/rightSidebar` 首页右栏热榜（官方按点赞数排序，一次 20 条）
- **社区热榜说明**：贴吧热议解析 `tieba.baidu.com/hottopic/browse/topicList` 页面里的 `<li class="topic-top-item">`（取 `topic_id` 作为条目 ID，热度用页面上的「xx W 实时讨论」）；豆瓣小组精选解析 `douban.com/group/explore` 页面里的 `<div class="channel-item">`（取帖子 `topic_id`，热度用「喜欢」数；豆瓣的 `<p>` 不闭合，摘要按 block→source 区间提取）
- **手动执行**：`php artisan hot:fetch`（`php artisan hot:fetch douyin` 只采一个平台；`--dry-run` 只试运行不写库），输出会逐平台列出结果与条数
- **写库策略**：按「平台 + 平台条目 ID」幂等更新排名、热度与标签，重复采集不会产生重复行；抓取成功后删除本轮未出现的旧条目（`HOT_REMOVE_MISSING=false` 可关闭）；抓取失败只记日志并**保留原榜单**，不会把页面清空
- **扩展新平台**：在 `app/Services/Hot/Sources/` 下实现 `App\Services\Hot\Contracts\HotSource` 接口（`slug()` / `fetch()`，需要登录态时再实现 `ready()` 与 `reason()`），然后把「平台 slug => 驱动类」加进 `config/hot.php` 的 `drivers` 即可；后台「热榜管理」里平台的 slug 与之一致就会自动采集
- **热榜采集与刷新**：定时 `hot:fetch` 默认**入队**（`HOT_FETCH_QUEUE`），由 queue worker 执行，cron 只负责投递；前台点「刷新」默认**同步**等待结果（`HOT_MANUAL_REFRESH_QUEUE=false`）。B 站 / 短视频解析在队列可用时先入队再轮询（`BILIBILI_PARSE_QUEUE` / `SHORT_VIDEO_PARSE_QUEUE`）。

### 上线前检查清单

- [ ] `.env`：`APP_ENV=production`、`APP_DEBUG=false`、`APP_URL=https://apixml.top`、`APP_LOCALE=zh_CN`
- [ ] 后台：`ADMIN_PATH` 已改为非常规路径；`ADMIN_EMAIL` 已限制登录；演示账号已改密或删除
- [ ] 后台「网站配置」已填**备案号**（页脚自动展示并可跳转工信部备案系统）
- [ ] 「SEO 设置」关键词与描述确认；「允许搜索引擎收录」保持开启
- [ ] `php artisan site:check` 无错误项；`composer run preflight` 通过
- [ ] 动态 `robots.txt` 已屏蔽 `/admin`、`/api`（`routes/web.php`，非静态文件）
- [ ] 工具类接口限流 / 验证码配置符合预期（见 README「功能一览 → 接口」与 `config/app.php`）
- [ ] 备份策略：SQLite 数据库文件（或 MySQL）+ `storage/app/private`（LOGO、收款码等上传图片）定期备份
- [ ] 自检：`php artisan about` 无异常；`/`、`/feed`、`/tools`、`/resources`、`/admin` 均可访问；页脚备案号与 LOGO 显示正常
- [ ] PWA：`/site.webmanifest` 返回 JSON 且站名正确；HTTPS 下前台可注册 Service Worker（仅缓存 `public/build`）
- [ ] 热榜采集：`php artisan hot:fetch --dry-run` 能看到各平台（含腾讯 / 网易 / 新浪 / 凤凰）的条数；cron 已配 `schedule:run`，`/hot` 页面的「更新于」时间会随之刷新
- [ ] 队列：`QUEUE_CONNECTION=database`（或 redis）且线上有常驻 `php artisan queue:work --sleep=1 --tries=1`（宝塔 Supervisor）；否则热榜手动刷新与 B 站解析会退回同步模式
- [ ] 性能：已执行 `php artisan optimize`；OPcache 已开启（`php -i | grep opcache`）；`public/vite.hot` 不存在；Nginx 已开 gzip 与 `/build/` 强缓存；`SESSION_DRIVER` / `CACHE_STORE` 不是 `database`
- [ ] 本次新增过页面 / 工具的话：新的 JS 模块已登记进 `vite.config.js` 的 `input` 列表并重新执行过 `npm run build`（否则该页会报 `Unable to resolve asset resource`，见下）
- [ ] 音乐搜索（可选组件）：`music-service` 已执行 `npm install --omit=dev` 并常驻，`TOOL_MUSIC_TOKEN` 与 `music-service/.env` 的 `METING_TOKEN` 一致；`curl http://127.0.0.1:18765/health` 返回 `"ok":true`，`/tools/music` 搜索能出结果且免费曲目可试听

## 工程与体验

### PWA（渐进式 Web 应用）

- **Manifest**：`GET /site.webmanifest` 读取后台「网站配置」中的站名与描述，不再维护静态 JSON；前台 `<link rel="manifest">` 指向该路由。
- **Service Worker**：`public/sw.js` 仅在 HTTPS 前台注册，**只缓存同源 `/build/` 产物**（工具页二次打开更快）；不缓存 HTML 与 API，避免脏数据。更新 SW 时递增 `sw.js` 内 `CACHE_VERSION`。
- **添加到主屏幕**：依赖 `icon-192.png` / `icon-512.png`；自定义 favicon 不影响安装图标。

### 前端构建守卫

- `npm run build` 与 `npm run check:vite` 会校验 Blade 中所有 `@vite(...)` 是否登记在 `vite.config.js` 的 `input` 清单，漏登记时构建失败，避免线上 `Unable to locate file in Vite manifest`。
- 新增工具 / 页面的标准流程见上文「功能一览 → 在线工具」与 [常见问题](#新加的页面--工具在本地正常部署到服务器就-500unable-to-locate-file-in-vite-manifest)。

### 多语言

- 前台默认 `zh_CN`（`.env` 的 `APP_LOCALE`），分页等文案在 `lang/zh_CN.json`。
- 英文 UI 需另开内容 + 翻译项，当前未启用第二语言路由。

### 文档与路由注释

- 热榜、队列、采集健康等实现以 `README` 本节与 `routes/web.php`、`routes/console.php` 顶部注释为准；后台热榜页有「最近一轮采集」摘要（`HotFetchTelemetry`）。
- 部署清单见 [上线前检查清单](#上线前检查清单)。

## 常见问题

**迁移时报错 `Database file at path ... does not exist`**
先手动创建数据库文件：`New-Item -ItemType File -Force database/database.sqlite`，然后重新执行 `php artisan migrate --seed`。

**迁移时报错 `could not find driver`**
PHP 未启用 SQLite 扩展。执行 `php --ini` 查看实际加载的 `php.ini`，把其中 `;extension=pdo_sqlite` 与 `;extension=sqlite3` 行首的分号去掉后重试，可用 `php -m | findstr sqlite` 验证（phpstudy 等多版本环境需对当前 CLI 使用的那个版本逐一开启）。

**访客记录里看不到某次访问 / 想关掉记录**
访客记录由 `App\Http\Middleware\RecordVisit` 中间件写入（注册在 `bootstrap/app.php` 的 web 组）：只记录返回 HTML 的 GET 请求，`admin` / `api` / `download` / `up` 等路径跳过，同一 IP 访问同一路径在 `DEDUPE_SECONDS`（默认 600 秒）内只记一次，因此连续刷新不会产生重复数据。若不需要该功能，从 web 组移除该中间件即可；`php artisan db:seed` 在表为空时会写入一批演示访客，可随时在后台「访客记录」页清空。

**访问 `/hot` 打不开，或页面只显示 `http://127.0.0.1:5173`**
这是 Vite 开发服务器的标记文件与路由同名导致的：`php artisan serve` 会优先返回 `public/` 下的真实文件，早期标记文件叫 `public/hot`，会把 `/hot`（热榜）路由「劫持」成这个文本文件，请求根本进不到 Laravel。项目已把标记文件改为 `public/vite.hot`（`vite.config.js` 的 `hotFile` 配合 `AppServiceProvider` 的 `Vite::useHotFile`），遇到该现象时删除残留的 `public/hot` 并重启 `npm run dev` 即可；`.gitignore` 已同时忽略这两个文件。

**新加的页面 / 工具在本地正常，部署到服务器就 500（`Unable to locate file in Vite manifest`）**
`vite.config.js` 的 `input` 是**显式清单**：新增 `resources/js/xxx.js` 后若忘了登记，`npm run build` 生成的 `public/build/manifest.json` 里就没有这个文件，模板里对应的 `@vite('resources/js/xxx.js')` 会直接抛异常（本地开发不依赖该清单，所以本地看不出问题）。处理：① 按提示把脚本补进 `input`；② 重新 `npm run build`；③ **上传 `public/build`**（只传代码不传产物就会出现本行报错）；④ 执行 `php artisan optimize` 刷新路由 / 视图 / 配置缓存。若是新加的**路由**没生效导致 404，同样需要第 ④ 步（服务器上跑着 `route:cache`）。

项目已内置守卫：`npm run build` 会先跑 `scripts/check-vite-input.mjs`（也可单独执行 `npm run check:vite`），扫出所有 Blade 里的 `@vite(...)` 引用与 input 清单比对，漏登记时打印对应页面路径并以非零码中止构建，避免这类问题再次漏到线上。

**页面没有样式，HTML 里的资源地址是 `http://[::1]:5173`**
说明 Vite 开发服务器正在运行（`public/hot` 标记文件存在），此时页面引用的是 dev server 的资源。不想用热更新时，删掉 `public/hot` 并刷新，页面即改用 `public/build` 的构建产物（需要先执行过 `npm run build`）；想继续用热更新，保持 `npm run dev` 运行即可。本项目已在 `vite.config.js` 中把 `server.host` 固定为 `127.0.0.1`，避免生成浏览器访问不到的 `[::1]` 地址（需要局域网 / 手机调试时用 `VITE_DEV_HOST=0.0.0.0` 启动）。

**文章封面图不显示**
本地磁盘上的封面通过 `public/storage` 软链接访问，执行 `php artisan storage:link`；Windows 上若提示失败，请以管理员身份运行终端或开启「开发者模式」。

**视频解析提示「需要验证码」或频繁失败**
连续解析 5 次后会要求填写验证码；同时受冷却、每分钟与每日配额限制。填写对应的 Cookie（见上文 `.env` 配置）可明显提高成功率；小红书需使用 App 分享出来带 `xsec_token` 的链接。

**上传资源失败**
单个文件上限由 `Admin\ResourceController::MAX_SIZE_KB`（8 MB）与 `php.ini` 的 `upload_max_filesize`、`post_max_size` 共同决定。更大的文件建议在后台把资源来源切换为「网盘链接」。

**Composer 版本过旧导致依赖安装报错**
升级 Composer 后重试：`composer self-update`。

## 许可

演示项目代码可自由参考使用；`app/Support/ShortVideo/Upstream` 下的解析实现源自开源项目 [jiuhunwl/short_videos](https://github.com/jiuhunwl/short_videos)（MIT）。
