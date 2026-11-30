<?php
/**
 * ==============================================================================
 * Avril Child Theme 模块化入口 (functions.php)
 * ==============================================================================
 * 各业务模块按职责拆分在 inc/ 目录：
 * - inc/assets-and-theme.php  : 样式/脚本加载与前台裁剪、首页板块顺序、Clever Fox 兼容与顶栏定制
 * - inc/api-cta.php           : 海内外选民 API 同步、WP-Cron 任务与双 CTA 卡片板块
 * - inc/media-og-video.php    : 首图提取、OG 社交卡片、相对路径清洗、YouTube 嵌入与视频优化
 * - inc/cloudflare.php        : Cloudflare 边缘缓存头、Early Hints 与 Preconnect
 * - inc/admin-enhancements.php: SVG 上传、文章排序号列、分类置顶排序与 SMTP 发信配置
 * - inc/security.php          : 全站安全加固与找回密码双重校验
 * ==============================================================================
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 全站通用默认兜底封面图片路径
if ( ! defined( 'CHINACONGRESS_FALLBACK_IMAGE' ) ) {
	define( 'CHINACONGRESS_FALLBACK_IMAGE', '/wp-content/uploads/2026/01/logo-1024x480.jpg' );
}

$cc_inc_modules = array(
	'assets-and-theme.php',
	'api-cta.php',
	'media-og-video.php',
	'cloudflare.php',
	'admin-enhancements.php',
	'security.php',
);

foreach ( $cc_inc_modules as $cc_module ) {
	require_once get_stylesheet_directory() . '/inc/' . $cc_module;
}
