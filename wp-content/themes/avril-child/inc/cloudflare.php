<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ==============================================================================
// Cloudflare CDN 深度协同优化模块 (Edge Cache, Early Hints & Preconnect)
// ==============================================================================

/**
 * 提取首页首张轮播大图 (Hero Banner Image) URL
 */
function chinacongress_get_hero_image_url() {
	static $hero_url = null;
	if ( null !== $hero_url ) {
		return $hero_url;
	}
	$hero_url = '';
	if ( ! is_front_page() && ! is_home() ) {
		return $hero_url;
	}
	$slider_mod = get_theme_mod( 'slider' );
	if ( empty( $slider_mod ) ) {
		return $hero_url;
	}
	$slider_items = json_decode( $slider_mod );
	if ( ! empty( $slider_items ) && is_array( $slider_items ) && ! empty( $slider_items[0]->image_url ) ) {
		$hero_url = $slider_items[0]->image_url;
	}
	return $hero_url;
}

/**
 * 1. 智能注入 Cloudflare CDN 边缘缓存响应头 (Edge Cache-Control) 与 Early Hints Link 头
 * 仅对未登录的普通访客在公开前台 GET 页面输出 s-maxage，解放源站 PHP & MySQL 算力
 */
function chinacongress_cloudflare_edge_cache_headers() {
	if ( headers_sent() ) {
		return;
	}

	// 安全防御检查：排除后台、登录页、XML-RPC、REST 请求、搜索页、预览页面及非 GET 请求
	if ( is_admin() || is_user_logged_in() || is_search() || is_preview() || is_customize_preview() ) {
		return;
	}
	if ( isset( $_SERVER['REQUEST_METHOD'] ) && ! in_array( $_SERVER['REQUEST_METHOD'], array( 'GET', 'HEAD' ), true ) ) {
		return;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return;
	}

	// 检查是否有 WordPress 用户认证 Cookie 或评论者 Cookie
	if ( ! empty( $_COOKIE ) ) {
		foreach ( $_COOKIE as $cookie_key => $cookie_val ) {
			if ( strpos( $cookie_key, 'wordpress_logged_in_' ) === 0 || strpos( $cookie_key, 'comment_author_' ) === 0 ) {
				return;
			}
		}
	}

	// 仅对普通访客在纯静态展示内容页面发出 Cloudflare 边缘缓存指令
	// s-maxage=3600: Cloudflare 边缘节点缓存该页面 1 小时 (源站 1 小时内 0 负载)
	// max-age=60: 访客本地浏览器仅缓存 1 分钟 (确保前台近实时感知更新)
	// stale-while-revalidate=600: 缓存过期时，Cloudflare 秒出旧副本并在后台静默异步刷新
	header( 'Cache-Control: public, max-age=60, s-maxage=3600, stale-while-revalidate=600' );

	// 2. HTTP 103 Early Hints 支持：提前向 Cloudflare 推送关键静态资产 Link 响应头 (与 wp_enqueue 版本参数对齐)
	$child_css_file = get_stylesheet_directory() . '/style.css';
	$child_css_ver  = file_exists( $child_css_file ) ? filemtime( $child_css_file ) : wp_get_theme()->get( 'Version' );
	$style_url      = add_query_arg( 'ver', $child_css_ver, get_stylesheet_directory_uri() . '/style.css' );
	$fa_url         = add_query_arg( 'ver', '4.6.3', get_stylesheet_directory_uri() . '/assets/css/fonts/font-awesome/css/font-awesome.min.css' );
	header( 'Link: <' . esc_url_raw( $style_url ) . '>; rel=preload; as=style', false );
	header( 'Link: <' . esc_url_raw( $fa_url ) . '>; rel=preload; as=style', false );

	// 首页首屏首张轮播大图 (Hero Banner Image) 注入 Early Link 响应头
	$hero_img = chinacongress_get_hero_image_url();
	if ( ! empty( $hero_img ) ) {
		header( 'Link: <' . esc_url_raw( $hero_img ) . '>; rel=preload; as=image', false );
	}
}
add_action( 'template_redirect', 'chinacongress_cloudflare_edge_cache_headers', 999 );

/**
 * 3. 页面头部注入核心外部资源 DNS 预解析与预连接 (DNS-Prefetch & Preconnect)
 * 加快 YouTube 视频封面/播放器以及静态字体的 TLS 握手速度，并预加载首屏大图
 */
function chinacongress_cloudflare_preconnect_tags() {
	echo "\n<!-- ChinaCongress Cloudflare Preconnect & DNS-Prefetch -->\n";
	echo '<link rel="dns-prefetch" href="//img.youtube.com">' . "\n";
	echo '<link rel="preconnect" href="https://img.youtube.com" crossorigin>' . "\n";
	echo '<link rel="dns-prefetch" href="//www.youtube.com">' . "\n";
	echo '<link rel="preconnect" href="https://www.youtube.com" crossorigin>' . "\n";

	// 首页首屏首张轮播大图 HTML 高优先级预加载
	$hero_img = chinacongress_get_hero_image_url();
	if ( ! empty( $hero_img ) ) {
		echo '<link rel="preload" as="image" href="' . esc_url( $hero_img ) . '" fetchpriority="high">' . "\n";
	}
	echo "<!-- End Cloudflare Preconnect -->\n";
}
add_action( 'wp_head', 'chinacongress_cloudflare_preconnect_tags', 1 );
