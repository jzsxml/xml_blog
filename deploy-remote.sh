#!/usr/bin/env bash
# 服务器端自动部署脚本：从 Gitee 拉取代码（国内直连快）并完成部署。
# 可由宝塔 Webhook 插件触发，也可手动执行。首次部署会自动 clone。
#
# 前置条件（只需做一次）：
#   1. 服务器上生成部署密钥：ssh-keygen -t ed25519 -f ~/.ssh/gitee_deploy -N ""
#   2. 公钥 ~/.ssh/gitee_deploy.pub 添加到 Gitee 仓库「管理 → 部署密钥」（只读即可）
#   3. ~/.ssh/config 加入：
#        Host gitee.com
#            IdentityFile ~/.ssh/gitee_deploy
#   4. ssh -T git@gitee.com 验证通过

set -euo pipefail

APP_DIR="/www/wwwroot/xml_blog"
REPO="git@gitee.com:jiang_xiao_jin/xml_blog.git"
BRANCH="main"

# PHP 选择：逐个探测宝塔安装的 PHP（新版本优先），只选「关键函数未被禁用 + pdo_sqlite 可用」的健康版本
PHP_BIN=""
for candidate in $(ls -1v /www/server/php/*/bin/php 2>/dev/null | tac); do
    if "$candidate" -r 'exit((int) !(function_exists("putenv") && function_exists("proc_open") && extension_loaded("pdo_sqlite")));' 2>/dev/null; then
        PHP_BIN="$candidate"
        break
    fi
done

# 宝塔的都不可用时，再退回 PATH 里的 php
if [ -z "$PHP_BIN" ] && command -v php >/dev/null 2>&1; then
    if php -r 'exit((int) !(function_exists("putenv") && function_exists("proc_open") && extension_loaded("pdo_sqlite")));' 2>/dev/null; then
        PHP_BIN="$(command -v php)"
    fi
fi

if [ -z "$PHP_BIN" ]; then
    echo "!! 没有找到可用的 PHP：所有候选都缺 pdo_sqlite 扩展，或 disable_functions 禁用了 putenv/proc_open" >&2
    echo "   处理办法：宝塔面板 → 软件商店 → PHP 设置 → 禁用函数，删除 putenv / proc_open / proc_get_status；" >&2
    echo "   或在宝塔重装对应版本的 PHP（扩展目录缺失说明安装损坏）" >&2
    exit 1
fi

# composer 一律用同一个 PHP 执行，避免环境错乱
COMPOSER_BIN="$(command -v composer || echo /usr/bin/composer)"

# 宝塔 Webhook 触发的环境变量很干净：没有 HOME，composer 会直接报
# “The HOME or COMPOSER_HOME environment variable must be set” 并中断部署，
# 且以 root 运行时插件会被禁用，这里显式补齐。
export HOME="${HOME:-/root}"
export COMPOSER_HOME="${COMPOSER_HOME:-$HOME/.composer}"
export COMPOSER_ALLOW_SUPERUSER=1
export COMPOSER_NO_INTERACTION=1

echo "==> $(date '+%F %T') 开始部署（$REPO · $BRANCH）"

# 首次部署：目录不存在时直接 clone；存在但不是 git 仓库则中止（避免误删已有 .env / storage）
if [ ! -d "$APP_DIR" ]; then
    echo "==> 首次部署：clone 代码到 $APP_DIR"
    git clone --branch "$BRANCH" "$REPO" "$APP_DIR"
elif [ ! -d "$APP_DIR/.git" ]; then
    echo "!! $APP_DIR 已存在但不是 git 仓库，请手动处理（备份后清空目录或自行 clone）" >&2
    exit 1
fi

cd "$APP_DIR"

# 确认远端指向 Gitee（防止旧克隆还指向 GitHub 拉不动）
CURRENT_REMOTE="$(git remote get-url origin 2>/dev/null || echo '')"
if [ "$CURRENT_REMOTE" != "$REPO" ]; then
    echo "==> 修正 origin 远端为 Gitee"
    git remote set-url origin "$REPO"
fi

echo "==> 备份数据库（保留最近 5 份）"
if grep -q '^DB_CONNECTION=mysql' .env; then
    # MySQL：按 .env 里的凭证用 mysqldump 导出
    DB_NAME="$(grep '^DB_DATABASE=' .env | cut -d= -f2 | tr -d '[:space:]')"
    DB_USER="$(grep '^DB_USERNAME=' .env | cut -d= -f2 | tr -d '[:space:]')"
    DB_PASS="$(grep '^DB_PASSWORD=' .env | cut -d= -f2- | tr -d '[:space:]')"
    mkdir -p database/backup
    if [ -n "$DB_NAME" ] && command -v mysqldump >/dev/null 2>&1; then
        # 密码走临时配置文件，避免命令行明文密码警告与进程列表泄露
        MYSQL_CNF="$(mktemp)"
        chmod 600 "$MYSQL_CNF"
        printf '[client]\nuser=%s\npassword=%s\nhost=127.0.0.1\n' "$DB_USER" "$DB_PASS" > "$MYSQL_CNF"

        BACKUP_FILE="database/backup/db-$(date +%Y%m%d%H%M%S).sql.gz"
        TMP_SQL="$(mktemp)"

        # --no-tablespaces：MySQL 8 导出表空间需要 PROCESS 权限，缺权限会报 Access denied；
        # 先导出到临时文件，确认成功再压缩归档，避免留下打不开的半截备份。
        if mysqldump --defaults-extra-file="$MYSQL_CNF" --no-tablespaces --single-transaction --quick \
            "$DB_NAME" > "$TMP_SQL"; then
            gzip -c "$TMP_SQL" > "$BACKUP_FILE"
            echo "    已备份：$BACKUP_FILE"
        else
            echo "!! 数据库备份失败，请检查 .env 里的数据库账号是否有 mysqldump 所需权限（部署继续）" >&2
        fi

        rm -f "$TMP_SQL" "$MYSQL_CNF"
        ls -1t database/backup/db-*.sql.gz 2>/dev/null | tail -n +6 | xargs -r rm -f
    else
        echo "    跳过（未找到 mysqldump 或 DB_DATABASE 未配置）"
    fi
elif [ -f database/database.sqlite ]; then
    cp database/database.sqlite "database/backup-$(date +%Y%m%d%H%M%S).sqlite"
    ls -1t database/backup-*.sqlite 2>/dev/null | tail -n +6 | xargs -r rm -f
fi

echo "==> 拉取最新代码"
git fetch origin "$BRANCH"
git reset --hard "origin/$BRANCH"   # 注意：会覆盖服务器上手改的文件；.env / storage / database 不在 git 里，不受影响

# 拉完代码先清掉旧缓存：config 缓存是旧的话，新加的配置项（如 config/site.php 的字段定义）
# 不会生效，而且万一后面某一步失败，站点也不会继续用着旧配置跑。
echo "==> 清理旧缓存（避免代码更新后仍使用旧配置）"
$PHP_BIN artisan optimize:clear >/dev/null 2>&1 || true

echo "==> 安装 Composer 依赖（composer.lock 未变时自动跳过）"
# 用 lock 文件指纹判断，避免每次部署都重装依赖
LOCK_STAMP="vendor/.composer-lock.sha1"
LOCK_HASH="$(sha1sum composer.lock | awk '{print $1}')"
if [ ! -d vendor ] || [ ! -f "$LOCK_STAMP" ] || [ "$(cat "$LOCK_STAMP" 2>/dev/null)" != "$LOCK_HASH" ]; then
    "$PHP_BIN" "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction
    printf '%s' "$LOCK_HASH" > "$LOCK_STAMP"
else
    echo "    依赖无变化，跳过"
fi

echo "==> 前端资源使用仓库中已提交的 public/build（无需 Node）"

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

echo "==> 确保上传目录存在（后台上传的 LOGO / 收款码落在 storage/app/private/site）"
mkdir -p storage/app/private/site

echo "==> 修正目录权限"
chown -R www:www storage bootstrap/cache database 2>/dev/null || true

echo "✔ 部署完成 $(date '+%F %T')"
