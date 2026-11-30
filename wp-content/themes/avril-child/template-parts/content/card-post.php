<?php
/**
 * 通用文章卡片模板组件 (Unified Post Card Component)
 *
 * 场景模式 ($args['mode'])：
 * - 'archive' (默认): 分类列表、标签、归档、搜索结果（横向响应式图文卡片）
 * - 'home': 首页“最新发布”网格卡片
 * - 'side': 侧边栏“最新发布”紧凑卡片
 */

$mode          = ! empty( $args['mode'] ) ? $args['mode'] : 'archive';
$is_home       = ( 'home' === $mode );
$is_side       = ( 'side' === $mode );
$prefix        = $is_home ? 'home-blog' : ( $is_side ? 'sidebar-blog' : 'category-post' );
$excerpt_len   = ! empty( $args['excerpt_length'] ) ? (int) $args['excerpt_length'] : ( $is_side ? 60 : ( $is_home ? 110 : 140 ) );
$post_id       = get_the_ID();
$permalink     = esc_url( get_permalink() );
$title         = get_the_title();
$categories    = get_the_category();
$category_name = ! empty( $categories[0] ) ? esc_html( $categories[0]->name ) : '';
$thumb_url     = esc_url( chinacongress_get_first_image_url( $post_id, 'medium_large' ) );
$date_str      = esc_html( get_the_date() );
$excerpt       = esc_html( chinacongress_get_clean_excerpt( $excerpt_len, $post_id ) );
$title_tag     = $is_home ? 'h4' : ( $is_side ? 'h6' : 'h5' );
$content_class = ( 'category-post' === $prefix ) ? 'category-post-content-wrap' : $prefix . '-content';
$card_classes  = array( 'cc-post-card', 'cc-post-card--' . $mode, $prefix . '-card' );
?>

<article id="post-<?php the_ID(); ?>" class="<?php echo esc_attr( implode( ' ', $card_classes ) ); ?>">
	<!-- 缩略图与分类徽章 -->
	<div class="cc-card-thumb-wrap <?php echo esc_attr( $prefix . '-thumb-wrap' ); ?>">
		<?php if ( ! empty( $category_name ) ) : ?>
			<span class="category-badge"><?php echo $category_name; ?></span>
		<?php endif; ?>
		<a href="<?php echo $permalink; ?>" class="cc-card-thumb-link <?php echo esc_attr( $prefix . '-thumb-link' ); ?>" aria-label="<?php echo esc_attr( $title ); ?>">
			<img src="<?php echo $thumb_url; ?>" alt="<?php echo esc_attr( $title ); ?>" class="cc-card-thumb-img <?php echo esc_attr( $prefix . '-thumb-img' ); ?>" loading="lazy" />
		</a>
	</div>

	<!-- 标题、发布日期、摘要及阅读全文按钮 -->
	<div class="cc-card-content <?php echo esc_attr( $content_class ); ?>">
		<div>
			<div class="cc-card-meta <?php echo esc_attr( $prefix . '-meta' ); ?>">
				<span><i class="fa fa-calendar"></i> <?php echo $date_str; ?></span>
			</div>

			<<?php echo $title_tag; ?> class="cc-card-title <?php echo esc_attr( $prefix . '-title' ); ?>">
				<a href="<?php echo $permalink; ?>" rel="bookmark"><?php echo esc_html( $title ); ?></a>
			</<?php echo $title_tag; ?>>

			<?php if ( ! empty( $excerpt ) ) : ?>
				<div class="cc-card-excerpt <?php echo esc_attr( $prefix . '-excerpt' ); ?>">
					<?php echo $excerpt; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="<?php echo $is_side ? 'sidebar-blog-action' : ''; ?>">
			<a href="<?php echo $permalink; ?>" class="<?php echo $is_side ? 'sidebar-blog-read-more' : 'category-read-more-btn'; ?>">
				<?php esc_html_e( '阅读全文', 'avril-child' ); ?> <i class="fa fa-angle-right"></i>
			</a>
		</div>
	</div>
</article>
