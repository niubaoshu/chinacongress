<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ==============================================================================
// 核心 API 自动化数据同步与 WP-Cron 后台任务机制
// ==============================================================================

/**
 * 注册自定义 5 分钟 (300 秒) WP-Cron 定时任务时间间隔
 *
 * @param array $schedules 已存在的 Cron 时间间隔数组
 * @return array 增加 5 分钟间隔后的数组
 */
function chinacongress_add_five_minute_cron_interval( $schedules ) {
	$schedules['every_five_minutes'] = array(
		'interval' => 300,
		'display'  => __( 'Every 5 Minutes', 'avril-child' ),
	);
	return $schedules;
}
add_filter( 'cron_schedules', 'chinacongress_add_five_minute_cron_interval' );

/**
 * 远程 JSON 请求通用辅助函数
 */
function chinacongress_fetch_json( $url ) {
	$response = wp_remote_get( $url, array( 'timeout' => 5, 'sslverify' => true ) );
	if ( ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200 ) {
		return json_decode( wp_remote_retrieve_body( $response ), true );
	}
	return null;
}

/**
 * 自动从远程 API 同步大陆院选民登记总人数
 */
function chinacongress_sync_mainland_voter_count() {
	$data = chinacongress_fetch_json( 'https://reg.congresscenter.org/api/public/registration_count.json' );
	if ( is_array( $data ) && ! empty( $data['total'] ) && is_numeric( $data['total'] ) ) {
		set_theme_mod( 'mainland_voter_count', (string) (int) $data['total'] );
	}
}

/**
 * 从远程 API 获取大陆院最新登记选民列表 (返回前 5 位选民，带 1 天 Transient 缓存)
 */
function chinacongress_get_latest_mainland_members( $force = false ) {
	$members = $force ? false : get_transient( 'chinacongress_latest_mainland_members' );
	if ( false === $members ) {
		$data    = chinacongress_fetch_json( 'https://reg.congresscenter.org/api/public/latest_members.json' );
		$members = ( is_array( $data ) && ! empty( $data['members'] ) && is_array( $data['members'] ) )
			? array_slice( $data['members'], 0, 5 )
			: array();
		if ( ! empty( $members ) ) {
			set_transient( 'chinacongress_latest_mainland_members', $members, DAY_IN_SECONDS );
		}
	}
	return is_array( $members ) ? $members : array();
}

/**
 * 从远程 API 自动同步海外院选民登记总人数与最新选民列表 (供 WP-Cron 执行)
 *
 * API token 不再硬编码：改由 wp-config.php 的 CHINACONGRESS_FDC_API_TOKEN 常量提供，
 * 避免密钥出现在公开仓库；未配置时跳过本次同步。
 */
function chinacongress_sync_overseas_voter_data() {
	$api_token = defined( 'CHINACONGRESS_FDC_API_TOKEN' ) ? CHINACONGRESS_FDC_API_TOKEN : '';
	if ( '' === $api_token ) {
		return;
	}
	$data = chinacongress_fetch_json( 'https://api.fdcusa.org/index.php?token=' . $api_token );
	if ( is_array( $data ) && ! empty( $data['success'] ) ) {
		if ( ! empty( $data['total'] ) && is_numeric( $data['total'] ) ) {
			set_theme_mod( 'cta_description', (string) (int) $data['total'] );
		}
		if ( ! empty( $data['data'] ) && is_array( $data['data'] ) ) {
			$members = array_map( function( $item ) {
				return array(
					'residence' => ! empty( $item['residence'] ) ? trim( $item['residence'] ) : '海外',
					'name'      => ! empty( $item['name'] ) ? trim( $item['name'] ) : '***',
				);
			}, array_slice( $data['data'], 0, 5 ) );
			if ( ! empty( $members ) ) {
				set_transient( 'chinacongress_latest_overseas_members', $members, 300 );
			}
		}
	}
}

/**
 * 获取海外院最新注册选民列表 (前台只读，从 Transient 缓存或兜底获取)
 */
function chinacongress_get_latest_overseas_members() {
	$members = get_transient( 'chinacongress_latest_overseas_members' );
	return ( ! empty( $members ) && is_array( $members ) ) ? $members : array();
}

/**
 * 挂载 WP-Cron 定时任务
 */
function chinacongress_schedule_cron_sync() {
	if ( ! wp_next_scheduled( 'chinacongress_cron_sync_api_data_event' ) ) {
		wp_schedule_event( time(), 'daily', 'chinacongress_cron_sync_api_data_event' );
	}
	if ( ! wp_next_scheduled( 'chinacongress_cron_sync_overseas_event' ) ) {
		wp_schedule_event( time(), 'every_five_minutes', 'chinacongress_cron_sync_overseas_event' );
	}
}
add_action( 'init', 'chinacongress_schedule_cron_sync' );

function chinacongress_execute_cron_sync() {
	chinacongress_sync_mainland_voter_count();
	chinacongress_get_latest_mainland_members( true );
}
add_action( 'chinacongress_cron_sync_api_data_event', 'chinacongress_execute_cron_sync' );
add_action( 'chinacongress_cron_sync_overseas_event', 'chinacongress_sync_overseas_voter_data' );

/**
 * 双选民注册卡片板块 (CTA Section)
 */
function avril_lite_cta() {
	if ( get_theme_mod( 'hs_cta', '1' ) != '1' ) {
		return;
	}

	$overseas_title = str_replace( '选民登记人数', '选民注册人数', get_theme_mod( 'cta_title', __( '海外院选民注册人数： ', 'clever-fox' ) ) );
	$overseas_count = (int) trim( get_theme_mod( 'cta_description', '425' ) );
	$mainland_count = (int) trim( get_theme_mod( 'mainland_voter_count', '180' ) );

	$cta_boxes = array(
		array(
			'id'          => 'overseas',
			'title'       => $overseas_title,
			'count'       => $overseas_count,
			'btn_lbl'     => get_theme_mod( 'cta_btn_lbl1', __( '选民登记', 'clever-fox' ) ),
			'btn_link'    => get_theme_mod( 'cta_btn_link1', 'https://reg.chinacongress.net/' ),
			'ticker_lbl'  => '最新注册选民：',
			'members'     => chinacongress_get_latest_overseas_members(),
			'loc_key'     => 'residence',
			'name_key'    => 'name',
		),
		array(
			'id'          => 'mainland',
			'title'       => '大陆院选民注册人数： ',
			'count'       => $mainland_count,
			'btn_lbl'     => '选民登记',
			'btn_link'    => 'https://reg.congresscenter.org/',
			'ticker_lbl'  => '近期新增：',
			'members'     => chinacongress_get_latest_mainland_members(),
			'loc_key'     => 'province',
			'name_key'    => 'display_name',
		),
	);

	foreach ( $cta_boxes as $box ) :
	?>
	<section id="cta-section-<?php echo esc_attr( $box['id'] ); ?>" class="cta-section cta-shadow-one av-mb-default home-cta">
		<div class="av-container">
			<div class="av-columns-area">
				<div class="av-column-12">
					<div class="cta-wrapper">
						<div class="cta-content">
							<h4><?php echo wp_kses_post( $box['title'] ); ?><span id="number_<?php echo esc_attr( $box['id'] ); ?>"><?php echo esc_html( $box['count'] ); ?></span></h4>
						</div>

						<?php if ( ! empty( $box['members'] ) ) : ?>
						<div class="cta-content <?php echo esc_attr( $box['id'] ); ?>-members-container">
							<h4 style="margin: 0; display: flex; align-items: center; gap: 8px;">
								<span style="white-space: nowrap;"><?php echo esc_html( $box['ticker_lbl'] ); ?></span>
								<span class="<?php echo esc_attr( $box['id'] ); ?>-members-ticker" id="<?php echo esc_attr( $box['id'] ); ?>_members_ticker" style="display: inline-block; min-width: 140px; height: 36px; overflow: hidden; position: relative; vertical-align: middle;">
									<ul class="<?php echo esc_attr( $box['id'] ); ?>-members-list" style="list-style: none; margin: 0; padding: 0; position: absolute; top: 0; left: 0; width: 100%; transition: top 0.4s ease-in-out, opacity 0.3s ease, transform 0.3s ease;">
										<?php foreach ( $box['members'] as $m ) : ?>
											<li style="height: 36px; line-height: 36px; font-size: inherit; font-weight: inherit; color: inherit; white-space: nowrap;">
												<span><?php echo esc_html( $m[ $box['loc_key'] ] ); ?></span>
												<span style="margin-left: 6px;"><?php echo esc_html( $m[ $box['name_key'] ] ); ?></span>
											</li>
										<?php endforeach; ?>
									</ul>
								</span>
							</h4>
						</div>
						<?php endif; ?>

						<div class="cta-btn-wrap text-av-right text-center">
							<a href="<?php echo esc_url( $box['btn_link'] ); ?>" class="av-btn av-btn-primary" target="_blank"><?php echo esc_html( $box['btn_lbl'] ); ?></a>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>
	<?php endforeach;

	// 注册并载入走马灯与数字统计守护脚本（静态化可缓存）
	wp_enqueue_script(
		'cc-cta-ticker',
		get_stylesheet_directory_uri() . '/js/cc_cta_ticker.js',
		array(),
		file_exists( get_stylesheet_directory() . '/js/cc_cta_ticker.js' ) ? filemtime( get_stylesheet_directory() . '/js/cc_cta_ticker.js' ) : wp_get_theme()->get( 'Version' ),
		true
	);
	wp_localize_script(
		'cc-cta-ticker',
		'ccCtaData',
		array(
			'overseas' => (int) $overseas_count,
			'mainland' => (int) $mainland_count,
		)
	);
}
