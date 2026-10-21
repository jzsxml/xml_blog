#!/usr/bin/env bash
# 自动部署脚本：配合宝塔 Webhook 插件或 post-receive 钩子使用
# 用法：bash deploy.sh   （在服务器上执行）

set -euo pipefail

APP_DIR="/www/wwwroot/xml_blog"   # 按实际站点目录调整
BRANCH="main"
PHP_BIN="$(command -v php || echo /www/server/php/83/bin/php)"

cd "$APP_DIR"

echo "==> $(date '+%F %T') 开始部署（分支：$BRANCH）"

echo "==> 备份 SQLite（保留最近 5 份）"
if [ -f database/database.sqlite ]; then
    cp database/database.sqlite "database/backup-$(date +%Y%m%d%H%M%S).sqlite"
    ls -1t database/backup-*.sqlite 2>/dev/null | tail -n +6 | xargs -r rm -f
fi

echo "==> 拉取最新代码"
git fetch origin "$BRANCH"
git reset --hard "origin/$BRANCH"   # 注意：会覆盖服务器上手改的文件

echo "==> 安装 Composer 依赖"
# 无 HOME（Webhook 环境）或 root 运行时 composer 会报错，这里显式补齐
export HOME="${HOME:-/root}"
export COMPOSER_HOME="${COMPOSER_HOME:-$HOME/.composer}"
export COMPOSER_ALLOW_SUPERUSER=1
export COMPOSER_NO_INTERACTION=1
composer install --no-dev --optimize-autoloader --no-interaction

echo "==> 构建前端资源"
if command -v node >/dev/null 2>&1; then
    npm ci --no-audit --no-fund
    npm run build
else
    if [ -d public/build ]; then
        echo "    未检测到 Node，使用仓库中已提交的 public/build"
    else
        echo "!! 未检测到 Node 且无 public/build，前端样式将不可用" >&2
        exit 1
    fi
fi

echo "==> 执行数据库迁移"
$PHP_BIN artisan migrate --force

# 线上库不在仓库里：新服务器 migrate 后是空站，这里只在「文章表为空」时补 20 篇文章。
# 已有内容会自动跳过，不会覆盖后台改过的文章。
echo "==> 首次部署补文章内容"
$PHP_BIN artisan blog:seed || echo "!! 内容初始化失败，可稍后手动执行：$PHP_BIN artisan blog:seed"

echo "==> 重建缓存"
$PHP_BIN artisan config:cache
$PHP_BIN artisan route:cache
$PHP_BIN artisan view:cache

echo "==> 修正目录权限"
chown -R www:www storage bootstrap/cache database 2>/dev/null || true

echo "✔ 部署完成 $(date '+%F %T')"
