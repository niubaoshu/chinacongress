#!/usr/bin/env bash
# ==============================================================================
# ChinaCongress 全站自动化回归测试脚本 (Localhost Regression Test Suite)
#
# 覆盖 5 大维度：
#   1. PHP / Shell 语法 Lint 与 scripts/tests/ 全部单元测试
#   2. 静态核心资产与精简后的 FontAwesome 字体 HTTP 200 校验
#   3. 全站安全加固回归（REST 用户端点、?author=1 枚举、用户 Sitemap、找回密码双重框、隐藏 wp_generator）
#   4. 自动从本地数据库按特征抽样 15~20 个典型页面（首页、最新文章、视频文章、main.js/oc 文章、
#      自定义区块文章、静态页面、分类归档页、搜索页），逐页验证 HTTP 200、零 PHP 报错、
#      HTML 完整闭合、OG 标签及按需资源精简规则
#   5. 调用 verify_localhost_parity.sh 做本地与线上结构一致性核对
#
# 用法：
#   bash wp-content/themes/avril-child/scripts/run_regression_tests.sh
# ==============================================================================

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "${SCRIPT_DIR}/../../../.." && pwd)"
LOCAL_URL="${LOCAL_URL:-http://localhost}"
LOCAL_WEB_ROOT="${LOCAL_WEB_ROOT:-/srv/http/my_site_name}"

PASS=0
FAIL=0
pass() { PASS=$((PASS + 1)); echo "  ✅ $*"; }
fail() { FAIL=$((FAIL + 1)); echo "  ❌ $*"; }

TMP_DIR="$(mktemp -d /tmp/cc_regression.XXXXXX)"
trap 'rm -rf "${TMP_DIR}"' EXIT

echo "=========================================="
echo "🧪 开始执行 ChinaCongress 全站自动化回归测试"
echo "=========================================="

# ------------------------------------------------------------------------------
# 1. PHP / Shell 语法与单元测试
# ------------------------------------------------------------------------------
echo "[1/5] 语法检查与 PHP 单元测试..."
PHP_ERR=0
while IFS= read -r f; do
    if ! php -l "$f" >/dev/null 2>&1; then
        fail "PHP 语法错误: $f"
        PHP_ERR=1
    fi
done < <(find "${REPO_ROOT}/wp-content/themes/avril-child" "${REPO_ROOT}/wp-content/plugins" -name '*.php' ! -path '*/scripts/tests/*')
[ "${PHP_ERR}" -eq 0 ] && pass "全站自定义 PHP 语法校验通过 (0 Errors)"

if bash -n "${SCRIPT_DIR}"/*.sh; then
    pass "全部运维与测试脚本 bash -n 语法通过"
else
    fail "Shell 脚本存在语法错误"
fi

for test_file in "${SCRIPT_DIR}"/tests/test-*.php; do
    [ -f "${test_file}" ] || continue
    if php "${test_file}" >/dev/null; then
        pass "单元测试通过: $(basename "${test_file}")"
    else
        fail "单元测试失败: $(basename "${test_file}")"
    fi
done

# ------------------------------------------------------------------------------
# 2. 核心静态资产与字体校验
# ------------------------------------------------------------------------------
echo "[2/5] 核心静态资产与 FontAwesome 字体校验..."
ASSETS=(
    "/wp-content/themes/avril-child/style.css"
    "/wp-content/themes/avril-child/assets/css/fonts/font-awesome/css/font-awesome.min.css"
    "/wp-content/themes/avril-child/assets/css/fonts/font-awesome/fonts/fontawesome-webfont.woff2"
    "/wp-content/themes/avril-child/assets/css/fonts/font-awesome/fonts/fontawesome-webfont.woff"
    "/wp-content/themes/avril-child/js/main.js"
    "/wp-content/themes/avril-child/js/cc_base.js"
    "/wp-content/themes/avril-child/js/cc_video_player.js"
    "/wp-content/themes/avril-child/js/cc_cta_ticker.js"
)
for path in "${ASSETS[@]}"; do
    code="$(curl -s -o /dev/null -w '%{http_code}' "${LOCAL_URL}${path}" || echo '000')"
    if [ "${code}" = "200" ]; then
        pass "静态资产 ${path} -> HTTP 200"
    else
        fail "静态资产异常 ${path} -> HTTP ${code}"
    fi
done

# ------------------------------------------------------------------------------
# 3. 安全加固自动化回归
# ------------------------------------------------------------------------------
echo "[3/5] 站点安全加固回归..."
USERS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${LOCAL_URL}/wp-json/wp/v2/users" || echo '000')"
[ "${USERS_CODE}" != "200" ] && pass "匿名 REST /wp/v2/users 已拦截 (HTTP ${USERS_CODE})" || fail "匿名 REST /wp/v2/users 未拦截 (HTTP 200)"

AUTHOR_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${LOCAL_URL}/?author=1" || echo '000')"
[ "${AUTHOR_CODE}" = "301" ] || [ "${AUTHOR_CODE}" = "302" ] && pass "作者枚举 /?author=1 已重定向 (HTTP ${AUTHOR_CODE})" || fail "作者枚举 /?author=1 未重定向 (HTTP ${AUTHOR_CODE})"

SITEMAP_USERS_CODE="$(curl -s -o /dev/null -w '%{http_code}' "${LOCAL_URL}/wp-sitemap-users-1.xml" || echo '000')"
[ "${SITEMAP_USERS_CODE}" = "404" ] && pass "用户 XML Sitemap 已关闭 (HTTP 404)" || fail "用户 XML Sitemap 未关闭 (HTTP ${SITEMAP_USERS_CODE})"

LOSTPW_HTML="$(curl -s "${LOCAL_URL}/wp-login.php?action=lostpassword")"
if echo "${LOSTPW_HTML}" | grep -q 'name="user_email"' && echo "${LOSTPW_HTML}" | grep -q '请输入您的用户名和邮箱地址'; then
    pass "找回密码页双重校验框与修正文案正常"
else
    fail "找回密码页缺少 user_email 输入框或修正文案"
fi

# ------------------------------------------------------------------------------
# 4. 多类型真实页面批量覆盖测试
# ------------------------------------------------------------------------------
echo "[4/5] 按内容特征自动抽样多类真实页面回归..."
TARGETS="$(php -r '
require $argv[1] . "/wp-load.php";
global $wpdb;
$list = array();
$add = function($tag, $url) use (&$list) {
    $path = parse_url($url, PHP_URL_PATH);
    $query = parse_url($url, PHP_URL_QUERY);
    $full = $path . ($query ? "?" . $query : "");
    if ($full && !isset($list[$full])) { $list[$full] = $tag; }
};
$add("home", home_url("/"));
foreach (get_posts(array("numberposts" => 5, "post_status" => "publish")) as $p) {
    $add("latest_post", get_permalink($p));
}
foreach ($wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_status=\"publish\" AND post_type=\"post\" AND post_content LIKE \"%<video%\" ORDER BY ID DESC LIMIT 2") as $id) {
    $add("video_post", get_permalink((int)$id));
}
foreach ($wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_status=\"publish\" AND post_type=\"post\" AND post_content LIKE \"%main.js%\" AND post_content LIKE \"%<oc%\" ORDER BY ID DESC LIMIT 3") as $id) {
    $add("legacy_js_post", get_permalink((int)$id));
}
foreach ($wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_status=\"publish\" AND post_type=\"post\" AND (post_content LIKE \"%wp:cc/footer-credits%\" OR post_content LIKE \"%wp:cc/contact-link%\") ORDER BY ID DESC LIMIT 3") as $id) {
    $add("custom_block_post", get_permalink((int)$id));
}
foreach (get_pages(array("number" => 3, "post_status" => "publish")) as $pg) {
    $add("static_page", get_permalink($pg));
}
foreach (get_categories(array("number" => 3, "orderby" => "count", "order" => "DESC")) as $cat) {
    $add("category", get_category_link($cat));
}
$add("search", home_url("/?s=" . rawurlencode("中国议会")));

foreach ($list as $path => $tag) {
    echo $tag . "\t" . $path . "\n";
}
' "${LOCAL_WEB_ROOT}")"

PAGE_COUNT=0
while IFS=$'\t' read -r tag path; do
    [ -z "${path}" ] && continue
    PAGE_COUNT=$((PAGE_COUNT + 1))
    out="${TMP_DIR}/page_${PAGE_COUNT}.html"
    code="$(curl -sS -L -o "${out}" -w '%{http_code}' "${LOCAL_URL}${path}" || echo '000')"

    if [ "${code}" != "200" ]; then
        fail "[${tag}] ${path} -> HTTP ${code}"
        continue
    fi
    if grep -qE "Fatal error:|Parse error:|Uncaught Error:|Warning:.*in /srv/http" "${out}"; then
        fail "[${tag}] ${path} 出现 PHP 报错输出！"
        continue
    fi
    if ! grep -qi "</html>" "${out}"; then
        fail "[${tag}] ${path} HTML 未完整闭合（可能中途报错截断）"
        continue
    fi
    if grep -q 'meta name="generator" content="WordPress' "${out}"; then
        fail "[${tag}] ${path} 泄露了 WordPress generator meta 标签"
        continue
    fi
    if grep -q "avril/assets/css/all.min.css\|avril/assets/css/editor-style.css" "${out}"; then
        fail "[${tag}] ${path} 仍加载了已精简的 all.min.css 或 editor-style.css"
        continue
    fi

    if [ "${tag}" = "home" ]; then
        if ! grep -q "owl.carousel.min.js" "${out}"; then
            fail "[home] 首页缺少轮播 owl.carousel.min.js"
            continue
        fi
    else
        if grep -q "owl.carousel.min.js" "${out}"; then
            fail "[${tag}] ${path} 非首页不应加载 owl.carousel.min.js"
            continue
        fi
    fi

    if [[ "${tag}" == *_post ]]; then
        if ! grep -q 'property="og:image"' "${out}"; then
            fail "[${tag}] ${path} 缺少 og:image 社交卡片标签"
            continue
        fi
    fi

    pass "[${tag}] ${path} (HTTP 200，结构/精简/无报错校验通过)"
done <<< "${TARGETS}"

# ------------------------------------------------------------------------------
# 5. 与线上结构一致性比对
# ------------------------------------------------------------------------------
echo "[5/5] 本地 vs 线上结构一致性验收..."
if bash "${SCRIPT_DIR}/verify_localhost_parity.sh" >/dev/null; then
    pass "verify_localhost_parity.sh 全部 11 项一致性检查通过"
else
    fail "verify_localhost_parity.sh 验收未通过"
fi

echo "=========================================="
echo "📊 回归测试汇总：✅ ${PASS} 项通过，❌ ${FAIL} 项失败（共覆盖 ${PAGE_COUNT} 个真实页面）"
echo "=========================================="
[ "${FAIL}" -eq 0 ]
