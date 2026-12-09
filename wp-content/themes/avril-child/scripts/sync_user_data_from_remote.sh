#!/usr/bin/env bash
# ==============================================================================
# 从线上拉取【纯用户数据】至 localhost 脚本
# 说明：仅拉取数据库内容（文章、配置、数据表）和 wp-content/uploads/ 媒体库文件
# 绝对不拉取或覆盖任何第三方的 Theme/Plugin 代码，也绝对不改动二次开发 Git 代码。
# ==============================================================================

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REMOTE_HOST="Chinacongress"
REMOTE_PATH="/var/www/chinacongress"
LOCAL_WEB_PATH="${LOCAL_WEB_PATH:-/srv/http/my_site_name}"
if [ ! -d "${LOCAL_WEB_PATH}" ] && [ -d "$(cd "${SCRIPT_DIR}/../../../.." && pwd)" ]; then
    LOCAL_WEB_PATH="$(cd "${SCRIPT_DIR}/../../../.." && pwd)"
fi

echo "=========================================="
echo "🔄 开始从线上拉取【纯用户数据】同步到 localhost..."
echo "=========================================="

# 1. 增量同步线上媒体资源文件 wp-content/uploads/
echo "1. 正在增量同步线上媒体资源库 (wp-content/uploads/) ..."
mkdir -p "${LOCAL_WEB_PATH}/wp-content/uploads"
rsync -avz --no-o --no-g --no-p --omit-dir-times \
  "${REMOTE_HOST}:${REMOTE_PATH}/wp-content/uploads/" \
  "${LOCAL_WEB_PATH}/wp-content/uploads/"
echo "✅ 媒体文件增量同步完成。"

# 2. 导出线上 MySQL 数据库并一键导入本地 DB
REMOTE_DB_USER="${REMOTE_DB_USER:-}"
REMOTE_DB_PASS="${REMOTE_DB_PASS:-}"
REMOTE_DB_NAME="${REMOTE_DB_NAME:-chinacongress}"

echo "2. 正在通过 SSH 导出线上数据库并一键导入本地 localhost 数据库..."
TEMP_DUMP="/tmp/remote_dump_$$.sql"
trap 'rm -f "${TEMP_DUMP}"' EXIT

if [ -n "${REMOTE_DB_PASS}" ] && [ -n "${REMOTE_DB_USER}" ]; then
    ssh "${REMOTE_HOST}" "MYSQL_PWD='${REMOTE_DB_PASS}' mysqldump -u'${REMOTE_DB_USER}' '${REMOTE_DB_NAME}'" > "${TEMP_DUMP}"
elif [ -n "${REMOTE_DB_USER}" ]; then
    ssh "${REMOTE_HOST}" "mysqldump -u'${REMOTE_DB_USER}' '${REMOTE_DB_NAME}'" > "${TEMP_DUMP}"
else
    # 默认通过 root 权限以 Unix Socket 免密导出
    ssh "${REMOTE_HOST}" "mysqldump '${REMOTE_DB_NAME}'" > "${TEMP_DUMP}"
fi

if [ -s "${TEMP_DUMP}" ]; then
    source "${SCRIPT_DIR}/lib_local_db.sh"
    cc_local_db_init create_if_missing

    echo "正在导入本地 MariaDB 数据库..."
    cc_run_db < "${TEMP_DUMP}"
    rm -f "${TEMP_DUMP}"

    echo "正在配置本地站点域名、导航菜单与主题配置..."
    cc_local_db_apply_localhost_options true

    echo "✅ 线上数据库导入及本地域名/配置同步完成。"
else
    rm -f "${TEMP_DUMP}"
    echo "❌ 线上数据库导出失败，请检查连接或环境变量配置。"
    exit 1
fi

echo "------------------------------------------"
echo "🎉 线上【纯用户数据】成功同步至 localhost！"
echo "=========================================="
