<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ==============================================================================
// 8. 站点安全加固：用户凭据与枚举防护
// ==============================================================================

/**
 * 1. 禁止未登录访客访问 REST API 的用户端点 (/wp/v2/users 及单个用户查询)
 * 已登录用户（如后台编辑、管理员）仍可正常使用 Gutenberg 编辑器读取作者信息
 */
add_filter( 'rest_endpoints', function( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		if ( isset( $endpoints['/wp/v2/users'] ) ) {
			unset( $endpoints['/wp/v2/users'] );
		}
		if ( isset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] ) ) {
			unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
	}
	return $endpoints;
} );

/**
 * 2. 禁止通过 ?author=N 参数或访问作者归档页面探测真实用户名
 * 优先级设为 1，确保先于 WordPress 原生 redirect_canonical 触发，直接 301 重定向到网站首页
 */
add_action( 'template_redirect', function() {
	if ( ! is_admin() && ( isset( $_GET['author'] ) || is_author() ) ) {
		wp_safe_redirect( home_url(), 301 );
		exit;
	}
}, 1 );

/**
 * 3. 隐藏登录错误细节，防止通过提示文案猜解有效用户名
 * 注意：找回密码页不涉及密码，文案需改为“用户名或邮箱不对”，避免误导用户
 */
add_filter( 'login_errors', function() {
	$action = isset( $_REQUEST['action'] ) ? $_REQUEST['action'] : '';
	if ( in_array( $action, array( 'lostpassword', 'retrievepassword' ), true ) ) {
		return '用户名或邮箱不对。';
	}
	return '用户名或密码错误。';
} );

/**
 * 3b. 移除前台 generator meta 标签，不向访客暴露精确的 WordPress 版本号
 */
remove_action( 'wp_head', 'wp_generator' );

/**
 * 4. 从 WordPress 原生 XML Sitemap (wp-sitemap.xml) 中移除用户提供商
 * 彻底关闭 /wp-sitemap-users-1.xml，防止泄露全站账号列表
 */
add_filter( 'wp_sitemaps_add_provider', function( $provider, $name ) {
	return ( 'users' === $name ) ? false : $provider;
}, 10, 2 );

/**
 * 5. 净化 oEmbed API 响应数据，剔除 author_url，防止通过文章嵌入接口泄露作者账号别名
 */
add_filter( 'oembed_response_data', function( $data ) {
	if ( isset( $data['author_url'] ) ) {
		unset( $data['author_url'] );
	}
	return $data;
} );

/**
 * 6. 忘记密码找回强制“用户名 + 邮箱”双重校验
 *
 * WordPress 原生找回密码仅需“用户名或邮箱”二选一，本加固改为两者同时必填，
 * 且必须归属同一账号，提高暴力猜解与撞库的门槛。
 *
 * 实现：
 * 1) 通过 lostpassword_form 钩子在找回密码表单追加邮箱输入框；
 * 2) 通过 lostpassword_post 钩子在发送重置邮件前校验两者归属同一用户；
 * 3) 通过 gettext 过滤器把找回密码页原生文案中的“或”修正为“和”。
 * 注意：仅在表单提交（请求携带 user_login）时强制校验，避免误伤其他插件
 * 以编程方式调用 retrieve_password() 的流程；表单提交缺失 user_email 字段
 * 视为校验失败，防止通过省略字段绕过双重校验。
 */

// 6.1 在找回密码表单追加邮箱输入框
add_action( 'lostpassword_form', 'chinacongress_lostpassword_add_email_field' );
function chinacongress_lostpassword_add_email_field() {
	?>
	<p>
		<label for="user_email"><?php esc_html_e( '电子邮箱', 'avril-child' ); ?><br />
		<input type="email" name="user_email" id="user_email" class="input" value="" size="20" autocapitalize="off" autocomplete="email" required="required" /></label>
	</p>
	<p class="description"><?php esc_html_e( '找回密码需同时验证用户名与电子邮箱，两者须归属同一账号。', 'avril-child' ); ?></p>
	<?php
}

// 6.2 找回密码时强制校验“用户名 + 邮箱”归属同一账号
add_action( 'lostpassword_post', 'chinacongress_lostpassword_require_username_and_email', 10, 2 );
function chinacongress_lostpassword_require_username_and_email( $errors, $user_data ) {
	// 纯编程调用（未走表单提交）不介入；表单提交缺失 user_email 字段视为校验失败，
	// 防止攻击者通过省略字段绕过双重校验、退回单字段旧逻辑
	if ( ! isset( $_POST['user_login'] ) ) {
		return;
	}

	$username = trim( wp_unslash( (string) $_POST['user_login'] ) );
	$email    = isset( $_POST['user_email'] ) ? trim( wp_unslash( (string) $_POST['user_email'] ) ) : '';

	// 两者均为必填
	if ( '' === $username || '' === $email ) {
		$errors->add( 'empty_username_email', __( '<strong>错误：</strong>请同时填写用户名和电子邮箱。', 'avril-child' ) );
		return;
	}

	// 用户名栏必须填写真实用户名（不接受邮箱），邮箱栏必须为合法邮箱格式
	if ( false !== strpos( $username, '@' ) || ! is_email( $email ) ) {
		$errors->add( 'invalid_username_email', __( '<strong>错误：</strong>请在用户名栏填写用户名，在邮箱栏填写有效的电子邮箱。', 'avril-child' ) );
		return;
	}

	$user_by_login = get_user_by( 'login', $username );
	$user_by_email = get_user_by( 'email', $email );

	// 两者必须存在且归属同一账号；提示文案保持笼统，避免泄露账号是否存在
	if ( ! $user_by_login || ! $user_by_email || (int) $user_by_login->ID !== (int) $user_by_email->ID ) {
		$errors->add( 'mismatched_username_email', __( '<strong>错误：</strong>用户名与电子邮箱不匹配，请检查后重试。', 'avril-child' ) );
	}
}

// 6.3 修正找回密码页面的原生提示文案（“或”→“和”）
// WordPress 原生文案为“用户名或邮箱地址”，与上面的双重校验矛盾；
// 仅在找回密码页面生效，不影响登录页仍允许“用户名或邮箱”的逻辑。
add_filter( 'gettext', 'chinacongress_fix_lostpassword_text', 10, 3 );
function chinacongress_fix_lostpassword_text( $translated, $text, $domain ) {
	if ( 'default' !== $domain ) {
		return $translated;
	}
	$action = isset( $_REQUEST['action'] ) ? $_REQUEST['action'] : '';
	if ( ! in_array( $action, array( 'lostpassword', 'retrievepassword' ), true ) ) {
		return $translated;
	}
	if ( 'Username or Email Address' === $text ) {
		return '用户名';
	}
	if ( 'Please enter your username or email address. You will receive an email message with instructions on how to reset your password.' === $text ) {
		return '请输入您的用户名和邮箱地址。您会收到一封包含重设密码指引的邮件。';
	}
	return $translated;
}

/**
 * 7. 栏目改名旧链接跳转：《候选人观点》→《候选人宣言》（2026-12-30）
 */
add_action( 'template_redirect', function() {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? urldecode( wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) ) : '';
	if ( '/archives/category/选举专栏/候选人观点' === rtrim( $path, '/' ) ) {
		wp_safe_redirect( home_url( '/archives/category/选举专栏/候选人宣言' ), 301 );
		exit;
	}
}, 1 );
