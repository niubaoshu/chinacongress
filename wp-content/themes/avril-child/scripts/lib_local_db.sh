#!/usr/bin/env bash
# ==============================================================================
# 本地 MariaDB 公共辅助函数库 (供各 localhost 恢复与同步脚本复用)
# ==============================================================================

cc_local_db_init() {
    local mode="${1:-create_if_missing}" # create_if_missing | recreate
    local wp_cfg="${LOCAL_WEB_PATH:-/srv/http/my_site_name}/wp-config.php"
    if [ -z "${LOCAL_DB_PASS:-}" ] && [ -r "${wp_cfg}" ] && command -v php >/dev/null 2>&1; then
        LOCAL_DB_NAME="${LOCAL_DB_NAME:-$(php -r 'preg_match("/define\(\s*[\x27\"]DB_NAME[\x27\"]\s*,\s*[\x27\"]([^\x27\"]*)[\x27\"]/", file_get_contents($argv[1]), $m); echo $m[1] ?? "";' "${wp_cfg}")}"
        LOCAL_DB_USER="${LOCAL_DB_USER:-$(php -r 'preg_match("/define\(\s*[\x27\"]DB_USER[\x27\"]\s*,\s*[\x27\"]([^\x27\"]*)[\x27\"]/", file_get_contents($argv[1]), $m); echo $m[1] ?? "";' "${wp_cfg}")}"
        LOCAL_DB_PASS="$(php -r 'preg_match("/define\(\s*[\x27\"]DB_PASSWORD[\x27\"]\s*,\s*[\x27\"]([^\x27\"]*)[\x27\"]/", file_get_contents($argv[1]), $m); echo $m[1] ?? "";' "${wp_cfg}")"
    fi
    LOCAL_DB_NAME="${LOCAL_DB_NAME:-chinacongress}"
    LOCAL_DB_USER="${LOCAL_DB_USER:-chinacongress}"
    LOCAL_DB_PASS="${LOCAL_DB_PASS:-}"

    # create_if_missing 模式下若目标库与本地 wp-config 账号已可直接连通，跳过 root/sudo 建库步骤
    if [ "${mode}" = "create_if_missing" ] \
        && MYSQL_PWD="${LOCAL_DB_PASS}" mariadb -u "${LOCAL_DB_USER}" -e "SELECT 1;" "${LOCAL_DB_NAME}" >/dev/null 2>&1; then
        cc_run_db() { MYSQL_PWD="${LOCAL_DB_PASS}" mariadb -u "${LOCAL_DB_USER}" "${LOCAL_DB_NAME}"; }
        return 0
    fi

    local create_sql
    if [ "${mode}" = "recreate" ]; then
        create_sql="DROP DATABASE IF EXISTS \`${LOCAL_DB_NAME}\`; CREATE DATABASE \`${LOCAL_DB_NAME}\` DEFAULT CHARACTER SET utf8mb4;"
    else
        create_sql="CREATE DATABASE IF NOT EXISTS \`${LOCAL_DB_NAME}\` DEFAULT CHARACTER SET utf8mb4;"
    fi
    create_sql="${create_sql} CREATE USER IF NOT EXISTS '${LOCAL_DB_USER}'@'localhost' IDENTIFIED BY '${LOCAL_DB_PASS}'; GRANT ALL PRIVILEGES ON \`${LOCAL_DB_NAME}\`.* TO '${LOCAL_DB_USER}'@'localhost'; FLUSH PRIVILEGES;"

    mariadb -u root -e "${create_sql}" 2>/dev/null \
        || sudo mariadb -e "${create_sql}" 2>/dev/null \
        || MYSQL_PWD="${LOCAL_DB_PASS}" mariadb -u "${LOCAL_DB_USER}" -e "${create_sql}" 2>/dev/null || true

    if MYSQL_PWD="${LOCAL_DB_PASS}" mariadb -u "${LOCAL_DB_USER}" -e "SELECT 1;" "${LOCAL_DB_NAME}" >/dev/null 2>&1; then
        cc_run_db() { MYSQL_PWD="${LOCAL_DB_PASS}" mariadb -u "${LOCAL_DB_USER}" "${LOCAL_DB_NAME}"; }
    elif mariadb -u root -e "SELECT 1;" "${LOCAL_DB_NAME}" >/dev/null 2>&1; then
        cc_run_db() { mariadb -u root "${LOCAL_DB_NAME}"; }
    elif sudo mariadb -e "SELECT 1;" "${LOCAL_DB_NAME}" >/dev/null 2>&1; then
        cc_run_db() { sudo mariadb "${LOCAL_DB_NAME}"; }
    else
        echo "❌ 无法连接到本地 MariaDB 数据库 (${LOCAL_DB_NAME})！" >&2
        return 1
    fi
}

cc_local_db_apply_localhost_options() {
    local clean_menu_urls="${1:-false}"

    cc_run_db << 'SQL'
SET FOREIGN_KEY_CHECKS = 0;

-- 1. 设置本地站点 URL
UPDATE wp_options SET option_value='http://localhost' WHERE option_name IN ('siteurl', 'home');

-- 2. 确保激活 Avril-child 子主题并保底继承父主题 Customizer 配置
UPDATE wp_options SET option_value='avril' WHERE option_name='template';
UPDATE wp_options SET option_value='avril-child' WHERE option_name='stylesheet';
INSERT IGNORE INTO wp_options (option_name, option_value, autoload)
SELECT 'theme_mods_avril-child', option_value, autoload FROM wp_options WHERE option_name='theme_mods_avril';

-- 3. 本地 localhost 环境不开启 Limit Login Attempts Reloaded 云端 MFA
--    公网 api.limitloginattempts.com 无法反向回调 http://localhost，会导致发验证码报 TypeError: fetch failed
UPDATE wp_options SET option_value='0' WHERE option_name='limit_login_mfa_enabled';

SET FOREIGN_KEY_CHECKS = 1;
SQL

    if [ "${clean_menu_urls}" = "true" ]; then
        cc_run_db << 'SQL'
UPDATE wp_postmeta SET meta_value = REPLACE(meta_value, 'https://chinacongress.net', '') WHERE meta_key = '_menu_item_url';
UPDATE wp_postmeta SET meta_value = REPLACE(meta_value, 'http://chinacongress.net', '') WHERE meta_key = '_menu_item_url';
SQL
    fi
}
