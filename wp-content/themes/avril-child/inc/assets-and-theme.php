<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ==============================================================================
// 1. 样式与脚本加载
// ==============================================================================

/**
 * 判断当前文章详情页是否启用底部互动推广卡片 (#congress_promote)
 * - 支持在正文中加入 <!-- cc:no-promote --> 单篇关闭；
 * - 若文章正文仍手工内联旧版 promote.start(...)，自动避让防止全局 const 重复声明报错。
 */
function chinacongress_get_promote_state( $post_id = null ) {
    if ( ! is_single() ) {
        return array( 'enqueue' => false, 'render_div' => false );
    }
    $post_id = $post_id ?: get_queried_object_id();
    $content = $post_id ? (string) get_post_field( 'post_content', $post_id ) : '';
    if ( preg_match( '/<!--\s*cc:no-promote\s*-->/', $content ) || false !== strpos( $content, 'promote.start(' ) ) {
        return array( 'enqueue' => false, 'render_div' => false );
    }
    $has_div = (bool) preg_match( '/\bid\s*=\s*["\']congress_promote["\']/i', $content );
    return array(
        'enqueue'    => true,
        'render_div' => ! $has_div,
    );
}

/**
 * 1. 加载父主题样式、子主题样式及 FontAwesome 4.6.3 本地矢量图标兜底库
 */
add_action( 'wp_enqueue_scripts', 'avril_child_enqueue_styles', 20 );
function avril_child_enqueue_styles() {
    // 1. 加载父主题主样式表 (确保排在子主题样式之前)
    wp_enqueue_style( 'avril-parent-style', get_template_directory_uri() . '/style.css' );

    // 2. 将父主题已自动注册的子主题 style.css ('avril-style') 关联依赖并赋予动态时间戳版本号，彻底消除重复发起的第二次 HTTP 请求
    $child_css_file = get_stylesheet_directory() . '/style.css';
    $child_css_ver  = file_exists( $child_css_file ) ? filemtime( $child_css_file ) : wp_get_theme()->get( 'Version' );
    if ( isset( wp_styles()->registered['avril-style'] ) ) {
        if ( ! in_array( 'avril-parent-style', wp_styles()->registered['avril-style']->deps, true ) ) {
            wp_styles()->registered['avril-style']->deps[] = 'avril-parent-style';
        }
        wp_styles()->registered['avril-style']->ver = $child_css_ver;
    }

    // 3. 加载子主题自带的永久 FontAwesome 4.6.3 字体图标库（解决 CDN 丢失问题）
    wp_enqueue_style( 'avril-child-fontawesome', get_stylesheet_directory_uri() . '/assets/css/fonts/font-awesome/css/font-awesome.min.css', array(), '4.6.3' );

    // 4. 文章详情页底部互动推广动态脚本（支持 <!-- cc:no-promote --> 单篇关闭，并自动避让旧内联脚本）
    $promote_state = chinacongress_get_promote_state();
    $promote_js    = get_stylesheet_directory() . '/js/congress_promote.js';
    if ( $promote_state['enqueue'] && file_exists( $promote_js ) ) {
        wp_enqueue_script(
            'cc-congress-promote',
            get_stylesheet_directory_uri() . '/js/congress_promote.js',
            array(),
            (string) filemtime( $promote_js ),
            true
        );
    }
}

// 彻底移除父主题加载的外部 Google 字体 (Poppins)
add_action( 'init', function() {
    remove_action( 'wp_enqueue_scripts', 'avril_scripts_styles' );
} );

/**
 * 1b. 前台按需精简冗余样式与脚本
 * - font-awesome (avril/assets/css/all.min.css, 88KB)：全站仅使用子主题 FA 4.6.3，FA5/6 0 处使用
 * - avril-editor-style (editor-style.css, 4KB)：编辑器专用样式不应在前台加载
 * - owl-carousel / owl-carousel-min / owl-theme-default-min：轮播仅首页使用，非首页免加载
 */
add_action( 'wp_enqueue_scripts', function() {
    if ( is_admin() ) {
        return;
    }
    wp_dequeue_style( 'font-awesome' );
    wp_dequeue_style( 'avril-editor-style' );

    if ( ! is_front_page() ) {
        wp_dequeue_style( 'owl-carousel-min' );
        wp_dequeue_style( 'owl-theme-default-min' );
        wp_dequeue_script( 'owl-carousel' );
    }
}, 100 );


/**
 * 2. 引入子主题安全覆盖模板片段 (Section Blog & Section Features) 并调换首页板块顺序
 */
require_once get_stylesheet_directory() . '/template-parts/sections/section-blog.php';
require_once get_stylesheet_directory() . '/template-parts/sections/section-features.php';

/**
 * 调换首页“最新发布”与“推荐内容”板块渲染优先级
 *
 * 默认优先级：Features(14) -> Blog(15)
 * 调换后优先级：Blog(14) -> Features(15)
 */
add_filter( 'avril_section_priority', 'chinacongress_swap_home_sections_priority', 10, 2 );
function chinacongress_swap_home_sections_priority( $priority, $section ) {
	if ( 'avril_home_blog' === $section ) {
		return 14;
	}
	// Clever Fox 插件在 section-features.php 中误将标识设为 'avril_lite_service'，此处通过默认优先级 14 精确匹配
	if ( 'avril_lite_service' === $section && 14 === (int) $priority ) {
		return 15;
	}
	return $priority;
}

/**
 * 3. 强制全站主搜索结果按照发布时间倒序 (Date DESC) 排列
 *
 * @param WP_Query $query 当前查询对象
 */
function chinacongress_sort_search_by_date( $query ) {
    if ( ! is_admin() && $query->is_main_query() && $query->is_search() ) {
        $query->set( 'orderby', 'date' );
        $query->set( 'order', 'DESC' );
    }
}
add_action( 'pre_get_posts', 'chinacongress_sort_search_by_date' );

/**
 * 4. 替换 Customizer 控件 JS 脚本，解除父主题限制，允许设置最多 50 个轮播图/推荐项
 */
function avril_child_customizer_control_scripts() {
    wp_dequeue_script( 'avril_customizer-repeater-script' );
    $repeater_js_file = get_stylesheet_directory() . '/js/customizer_repeater.js';
    $repeater_js_ver  = file_exists( $repeater_js_file ) ? filemtime( $repeater_js_file ) : wp_get_theme()->get( 'Version' );
    wp_enqueue_script(
        'avril-child-customizer-repeater-script',
        get_stylesheet_directory_uri() . '/js/customizer_repeater.js',
        array( 'jquery', 'jquery-ui-draggable', 'wp-color-picker' ),
        $repeater_js_ver,
        true
    );
}
add_action( 'customize_controls_enqueue_scripts', 'avril_child_customizer_control_scripts', 99 );

/**
 * 5. 在后台 Customizer (外观 - 自定义) 的 CTA 板块注册“大陆院选民登记人数”独立设置项
 *
 * @param WP_Customize_Manager $wp_customize 自定义管理器对象
 */
function avril_child_customize_register( $wp_customize ) {
    $wp_customize->add_setting( 'mainland_voter_count', array(
        'default'           => '180',
        'capability'        => 'edit_theme_options',
        'sanitize_callback' => 'sanitize_text_field',
    ) );

    $wp_customize->add_control( 'mainland_voter_count', array(
        'label'       => __( '大陆院选民登记人数', 'avril-child' ),
        'description' => __( '请在此处输入最新的大陆院选民登记数字', 'avril-child' ),
        'section'     => 'cta_setting',
        'type'        => 'text',
        'priority'    => 15,
    ) );
}
add_action( 'customize_register', 'avril_child_customize_register' );


/**
 * 首页轮播图原生热拦截：在 Clever Fox 初始化前自动注入 dots: true 与 4.5 秒播放速度
 * 彻底消除先销毁后重建的暴力闪烁，同时完美呈现底部圆点指示器 (dots)
 */
function chinacongress_optimize_slider_init() {
    if ( is_front_page() || is_home() ) {
        $slider_patch = "
        (function($) {
            if (typeof $.fn.owlCarousel === 'function') {
                var _origOwl = $.fn.owlCarousel;
                $.fn.owlCarousel = function(options) {
                    if (this.hasClass('main-slider') && typeof options === 'object') {
                        options.dots = true;
                        options.autoplay = true;
                        options.autoplayTimeout = 4500;
                        options.smartSpeed = 500;
                    }
                    return _origOwl.apply(this, arguments);
                };
            }
        })(jQuery);";
        wp_add_inline_script( 'owl-carousel', $slider_patch, 'after' );
    }
}
add_action( 'wp_enqueue_scripts', 'chinacongress_optimize_slider_init', 999 );


// ==============================================================================
// 兼容性修补、Customizer 配置继承与 Hook 替代逻辑
// ==============================================================================

// 1. 极重要修补：修复 Clever Fox 插件因判断 $theme->name === 'Avril' 导致子主题 (Avril Child) 下轮播图与核心组件丢失的 Bug
function chinacongress_ensure_cleverfox_avril_loaded() {
    if ( defined( 'CLEVERFOX_PLUGIN_DIR' ) ) {
        if ( ! function_exists( 'cleverfox_avril_frontpage_sections' ) ) {
            $avril_file = CLEVERFOX_PLUGIN_DIR . 'inc/avril/avril.php';
            if ( file_exists( $avril_file ) ) {
                require_once $avril_file;
            }
        }
    }
}
add_action( 'init', 'chinacongress_ensure_cleverfox_avril_loaded', 1 );

// 2. Customizer 配置继承保底：解决 Clever Fox 升级后校验子主题配置导致轮播图/组件丢失的问题
function chinacongress_theme_mods_fallback( $mods ) {
    $parent_mods = get_option( 'theme_mods_avril' );
    if ( is_array( $parent_mods ) ) {
        if ( ! is_array( $mods ) ) {
            $mods = array();
        }
        foreach ( $parent_mods as $key => $val ) {
            if ( ! isset( $mods[ $key ] ) ) {
                $mods[ $key ] = $val;
            }
        }
    }
    return $mods;
}
add_filter( 'option_theme_mods_avril-child', 'chinacongress_theme_mods_fallback', 99 );

// 3. 重写顶栏 (Above Header) 逻辑：在子主题中强行将“法律顾问 / Counsel”绑定跳转至创世律师事务所
function chinacongress_above_header_override() {
    remove_action( 'avril_above_header', 'avril_above_header' );
    add_action( 'avril_above_header', 'chinacongress_above_header_custom' );
}
add_action( 'wp_head', 'chinacongress_above_header_override', 1 );

function chinacongress_above_header_custom() {
    $avril_hide_show_social_icon = get_theme_mod( 'hide_show_social_icon', '1' ); 
    $avril_social_icons          = get_theme_mod( 'social_icons', function_exists( 'avril_get_social_icon_default' ) ? avril_get_social_icon_default() : '' );

    $contacts = array(
        array(
            'show'    => get_theme_mod( 'hide_show_cntct_details', '1' ),
            'class'   => 'wgt-1',
            'icon'    => get_theme_mod( 'tlh_contct_icon', 'fa-book' ),
            'title'   => get_theme_mod( 'tlh_contact_title', '法律顾问' ),
            'sub'     => get_theme_mod( 'tlh_contact_sbtitle', 'Counsel' ),
            'url'     => 'https://chuangshilaw.com/',
            'target'  => '_blank',
        ),
        array(
            'show'    => get_theme_mod( 'hide_show_email_details', '1' ),
            'class'   => 'wgt-2',
            'icon'    => get_theme_mod( 'tlh_email_icon', 'fa-envelope-o' ),
            'title'   => get_theme_mod( 'tlh_email_title', __( 'Email Us', 'clever-fox' ) ),
            'sub'     => get_theme_mod( 'tlh_email_sbtitle', 'info@chinacongress.net' ),
            'url'     => 'mailto:' . get_theme_mod( 'tlh_email_sbtitle', 'info@chinacongress.net' ),
            'target'  => '',
        ),
        array(
            'show'    => get_theme_mod( 'hide_show_mbl_details', '1' ),
            'class'   => 'wgt-3',
            'icon'    => get_theme_mod( 'tlh_mobile_icon', 'fa-usd' ),
            'title'   => get_theme_mod( 'tlh_mobile_title', 'Zelle 捐助' ),
            'sub'     => get_theme_mod( 'tlh_mobile_sbtitle', 'chinacongress' ),
            'url'     => '#',
            'target'  => '',
        ),
    );
    ?>
    <!--===// Start: Header Above ===-->
    <div id="above-header" class="header-above-info d-av-block d-none wow fadeInDown">
        <div class="header-widget">
            <div class="av-container">
                <div class="av-columns-area">
                    <div class="av-column-5">
                        <div class="widget-left text-av-left text-center">
                            <?php if ( $avril_hide_show_social_icon == '1' ) : ?>
                                <aside class="widget widget_social_widget">
                                    <ul>
                                        <?php
                                        $icons_data = json_decode( $avril_social_icons );
                                        if ( ! empty( $icons_data ) && is_array( $icons_data ) ) {
                                             foreach ( $icons_data as $item ) {    
                                                $icon = ! empty( $item->icon_value ) ? apply_filters( 'avril_translate_single_string', $item->icon_value, 'Header section' ) : ''; 
                                                $link = ! empty( $item->link ) ? apply_filters( 'avril_translate_single_string', $item->link, 'Header section' ) : '';
                                                ?>
                                                <li><a href="<?php echo esc_url( $link ); ?>"><i class="fa <?php echo esc_attr( $icon ); ?>"></i></a></li>
                                            <?php }
                                        } ?>
                                    </ul>
                                </aside>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="av-column-7">
                        <div class="widget-right text-av-right text-center"> 
                            <?php foreach ( $contacts as $c ) : if ( $c['show'] == '1' ) : ?>
                                <aside class="widget widget-contact <?php echo esc_attr( $c['class'] ); ?>">
                                    <div class="contact-area">
                                        <div class="contact-icon"><i class="fa <?php echo esc_attr( $c['icon'] ); ?>"></i></div>
                                        <a href="<?php echo esc_url( $c['url'] ); ?>" <?php echo ( '#' === $c['url'] ) ? 'onclick="return false;"' : ''; ?> <?php echo $c['target'] ? 'target="' . esc_attr( $c['target'] ) . '"' : ''; ?> class="contact-info">
                                            <span class="text"><?php echo esc_html( $c['title'] ); ?></span>
                                            <span class="title"><?php echo esc_html( $c['sub'] ); ?></span>
                                        </a>
                                    </div>
                                </aside>
                            <?php endif; endforeach; ?>
                        </div>  
                    </div>
                </div>
            </div>
        </div>
    </div>  
    <!--===// End: Header Top ===-->
    <?php
}


/**
 * 修正「推荐内容」版位在 Customizer 儲存時遺失連結與封面圖的問題。（2026-07-31）
 *
 * 根因：clever-fox 註冊 features_contents 控制項時只開了 icon / title / text 三個旗標，
 * link 與 image 兩個旗標為 false，控制項不 render 對應的輸入框（實測渲染 HTML：
 * customizer-repeater-link-control 出現 0 次、custom-media-url 出現 0 次）。
 * 但 customizer_repeater.js:149,154 仍無條件讀取這兩個欄位，取到 undefined，
 * 而 JSON.stringify 會直接省略值為 undefined 的屬性 —— 於是只要有人在 Customizer
 * 存一次「推荐内容」，六張卡的 link 與 image_url 就全部從 theme_mods 消失，
 * 首頁卡片連結一律變成 #、縮圖全部掉到 logo 兜底。
 *
 * 修法：在 clever-fox 註冊之後（priority 100）移除該控制項並以相同 setting
 * 重新註冊，補開 link 與 image 兩個旗標。不動外掛與父主題檔案。
 */
function chinacongress_fix_features_repeater_controls( $wp_customize ) {

	if ( ! class_exists( 'AVRIL_Repeater' ) ) {
		return;
	}

	// 控制項必須已由 clever-fox 註冊過，否則不介入。
	if ( ! $wp_customize->get_control( 'features_contents' ) ) {
		return;
	}

	$wp_customize->remove_control( 'features_contents' );

	$wp_customize->add_control(
		new AVRIL_Repeater(
			$wp_customize,
			'features_contents',
			array(
				'label'                             => esc_html__( 'Features', 'clever-fox' ),
				'section'                           => 'feature_setting',
				'add_field_label'                   => esc_html__( 'Add New Feature', 'clever-fox' ),
				'item_name'                         => esc_html__( 'Feature', 'clever-fox' ),
				'customizer_repeater_icon_control'  => true,
				'customizer_repeater_title_control' => true,
				'customizer_repeater_text_control'  => true,
				'customizer_repeater_link_control'  => true,
				'customizer_repeater_image_control' => true,
			)
		)
	);
}
add_action( 'customize_register', 'chinacongress_fix_features_repeater_controls', 100 );
