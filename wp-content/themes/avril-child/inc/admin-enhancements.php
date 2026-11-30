<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 允许管理员上传 SVG 矢量图资源
add_filter( 'upload_mimes', function ( $mimes ) {
    if ( current_user_can( 'manage_options' ) ) {
        $mimes['svg'] = 'image/svg+xml';
    }
    return $mimes;
} );

// 修正 finfo 真實 MIME 比對（SVG 是純文字，finfo 常回報 text/plain）
add_filter( 'wp_check_filetype_and_ext', function ( $data, $file, $filename ) {
    if ( ! empty( $data['ext'] ) && ! empty( $data['type'] ) ) {
        return $data;
    }
    if ( 'svg' === strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) ) {
        $data['ext']  = 'svg';
        $data['type'] = 'image/svg+xml';
    }
    return $data;
}, 10, 3 );

// 媒體庫縮圖顯示
add_filter( 'wp_prepare_attachment_for_js', function ( $response, $attachment ) {
    if ( 'image/svg+xml' === $response['mime'] ) {
        $response['sizes'] = [
            'full' => [
                'url'         => $response['url'],
                'width'       => 150,
                'height'      => 150,
                'orientation' => 'portrait',
            ],
        ];
    }
    return $response;
}, 10, 2 );

/**
 * 允许文章 (Post) 开启原生“排序 (menu_order)”字段支持，并在后台快速编辑、编辑页及文章列表中提供直观设置
 */
// 1. 允许文章 (Post) 启用原生页面属性支持（开启文章编辑页右侧栏“排序”数值框与快速编辑原生的排序框）
add_action( 'init', function() {
	add_post_type_support( 'post', 'page-attributes' );
} );

// 2. 在文章后台列表中增加“排序号”列显示与排序支持
add_filter( 'manage_posts_columns', function( $columns ) {
	$columns['menu_order'] = '排序号';
	return $columns;
} );
add_action( 'manage_posts_custom_column', function( $column, $post_id ) {
	if ( 'menu_order' === $column ) {
		echo (int) get_post_field( 'menu_order', $post_id );
	}
}, 10, 2 );
add_filter( 'manage_edit-post_sortable_columns', function( $columns ) {
	$columns['menu_order'] = 'menu_order';
	return $columns;
} );

// 3. 在后台“快速编辑”的原生“排序”框旁注入说明提示文字 (纯 CSS 方案)
add_action( 'admin_head-edit.php', function() {
	global $current_screen;
	if ( $current_screen && 'post' === $current_screen->post_type ) {
		?>
		<style>
		.inline-edit-row label:has(input[name="menu_order"])::after {
			content: "（数字越小越靠前，支持负数如 -1，默认：0）";
			color: #666;
			font-size: 12px;
			font-weight: normal;
			margin-left: 8px;
			display: inline-block;
			vertical-align: middle;
		}
		</style>
		<?php
	}
} );

/**
 * 允许分类列表页 (Category Archive) 支持文章置顶 (Sticky Posts) 与自定义排序号 (menu_order)
 * 排序优先级：置顶文章优先 -> 排序号小到大 (ASC) -> 发布时间倒序 (DESC)
 *
 * @param string   $orderby 原始 SQL orderby 子句
 * @param WP_Query $query   当前 WP_Query 实例
 * @return string 修改后的 orderby 子句
 */
function chinacongress_sort_category_sticky_posts_first( $orderby, $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_category() ) {
		global $wpdb;
		$sticky = get_option( 'sticky_posts' );
		if ( ! empty( $sticky ) && is_array( $sticky ) ) {
			$sticky_ids = implode( ',', array_map( 'absint', $sticky ) );
			return "CASE WHEN {$wpdb->posts}.ID IN ($sticky_ids) THEN 0 ELSE 1 END, {$wpdb->posts}.menu_order ASC, " . $orderby;
		} else {
			return "{$wpdb->posts}.menu_order ASC, " . $orderby;
		}
	}
	return $orderby;
}
add_filter( 'posts_orderby', 'chinacongress_sort_category_sticky_posts_first', 10, 2 );


/**
 * 配置 WordPress SMTP 邮件外发服务
 * 依赖 wp-config.php 中定义的 SMTP 核心常量，避免在代码仓库中明文硬编码敏感凭据
 */
function chinacongress_configure_smtp( $phpmailer ) {
	if ( defined( 'SMTP_HOST' ) && defined( 'SMTP_USER' ) && defined( 'SMTP_PASS' ) ) {
		$phpmailer->isSMTP();
		$phpmailer->Host       = SMTP_HOST;
		$phpmailer->Port       = defined( 'SMTP_PORT' ) ? (int) SMTP_PORT : 465;
		$phpmailer->SMTPSecure = defined( 'SMTP_SECURE' ) ? SMTP_SECURE : 'ssl';
		$phpmailer->SMTPAuth   = defined( 'SMTP_AUTH' ) ? (bool) SMTP_AUTH : true;
		$phpmailer->Username   = SMTP_USER;
		$phpmailer->Password   = SMTP_PASS;
		$phpmailer->From       = defined( 'SMTP_FROM' ) ? SMTP_FROM : SMTP_USER;
		$phpmailer->FromName   = defined( 'SMTP_NAME' ) ? SMTP_NAME : get_bloginfo( 'name' );
	}
}
add_action( 'phpmailer_init', 'chinacongress_configure_smtp' );

// 统一发件人地址与显示名称，确保与 Gmail 认证账号一致
add_filter( 'wp_mail_from', function( $from_email ) {
	return defined( 'SMTP_FROM' ) ? SMTP_FROM : $from_email;
} );
add_filter( 'wp_mail_from_name', function( $from_name ) {
	return defined( 'SMTP_NAME' ) ? SMTP_NAME : $from_name;
} );
