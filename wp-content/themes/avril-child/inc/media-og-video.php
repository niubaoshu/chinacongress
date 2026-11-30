<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ==============================================================================
// 动态智能提取文章第一张图 / 嵌入视频封面 / 规则兜底 & 全网社交分享 OG 卡片自动输出
// ==============================================================================

/**
 * 智能提取文本或链接中的 11 位 YouTube 视频 ID
 */
function chinacongress_extract_youtube_id( $text ) {
	if ( empty( $text ) ) {
		return '';
	}
	if ( preg_match( '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/i', $text, $matches ) ) {
		return $matches[1];
	}
	return '';
}

// 封装统一的纯文本摘要提取工具函数 (带运行期内存缓存，剥离短代码与 HTML 标签、多余换行缩紧、中文截断)
function chinacongress_get_clean_excerpt( $length = 140, $post_id = null ) {
	static $excerpt_cache = array();
	$post_id = $post_id ?: get_the_ID();
	if ( ! $post_id ) {
		return '';
	}
	$cache_key = $post_id . '_' . $length;
	if ( isset( $excerpt_cache[ $cache_key ] ) ) {
		return $excerpt_cache[ $cache_key ];
	}
	$post = get_post( $post_id );
	if ( ! $post || empty( $post->post_content ) ) {
		return '';
	}
	$raw_content = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	$clean_text  = preg_replace( '/\s+/', ' ', $raw_content );
	$excerpt     = mb_strimwidth( trim( $clean_text ), 0, $length, '...' );
	$excerpt_cache[ $cache_key ] = $excerpt;
	return $excerpt;
}

/**
 * 规范化媒体 URL：自动补齐绝对域名，并对中文路径段进行安全编码
 */
function chinacongress_normalize_media_url( $url ) {
	if ( empty( $url ) ) {
		return '';
	}
	if ( ! preg_match( '~^(?:f|ht)tps?://~i', $url ) ) {
		$url = site_url( '/' . ltrim( $url, '/' ) );
	}
	$parts = parse_url( $url );
	if ( ! empty( $parts['path'] ) ) {
		$segments = array_map( function( $seg ) {
			return rawurlencode( rawurldecode( $seg ) );
		}, explode( '/', $parts['path'] ) );
		$parts['path'] = implode( '/', $segments );
		$scheme = isset( $parts['scheme'] ) ? $parts['scheme'] . '://' : '';
		$host   = isset( $parts['host'] ) ? $parts['host'] : '';
		$port   = isset( $parts['port'] ) ? ':' . $parts['port'] : '';
		$query  = isset( $parts['query'] ) ? '?' . $parts['query'] : '';
		$url    = $scheme . $host . $port . $parts['path'] . $query;
	}
	return $url;
}

/**
 * 根据站内视频 URL 自动获取或使用 ffmpeg 截取首帧生成同名 -poster.jpg 封面图
 */
function chinacongress_get_or_generate_video_poster( $video_src ) {
	if ( empty( $video_src ) ) {
		return '';
	}

	$clean_src = strtok( strtok( $video_src, '#' ), '?' );
	if ( preg_match( '#/wp-content/uploads/(.+\.(?:mp4|mov|webm|m4v))$#i', $clean_src, $m ) ) {
		$rel_path = rawurldecode( $m[1] );
	} else {
		return '';
	}

	if ( strpos( $rel_path, '..' ) !== false ) {
		return '';
	}

	$upload_dir = wp_upload_dir();
	$video_file = $upload_dir['basedir'] . '/' . $rel_path;
	if ( ! is_file( $video_file ) ) {
		return '';
	}

	$poster_rel  = preg_replace( '/\.(mp4|mov|webm|m4v)$/i', '-poster.jpg', $rel_path );
	$poster_file = $upload_dir['basedir'] . '/' . $poster_rel;
	$poster_url  = $upload_dir['baseurl'] . '/' . $poster_rel;

	if ( is_file( $poster_file ) && filesize( $poster_file ) > 0 ) {
		return chinacongress_normalize_media_url( $poster_url );
	}

	if ( function_exists( 'exec' ) ) {
		$ffmpeg_bin = '/usr/bin/ffmpeg';
		if ( ! is_executable( $ffmpeg_bin ) ) {
			$ffmpeg_bin = 'ffmpeg';
		}
		$cmd = sprintf(
			'%s -y -ss 0.1 -i %s -frames:v 1 -q:v 2 %s 2>/dev/null',
			escapeshellcmd( $ffmpeg_bin ),
			escapeshellarg( $video_file ),
			escapeshellarg( $poster_file )
		);
		@exec( $cmd );
		if ( is_file( $poster_file ) && filesize( $poster_file ) > 0 ) {
			return chinacongress_normalize_media_url( $poster_url );
		}
	}

	return '';
}

/**
 * 从文章正文的 JS 轮播图 / 照片墙 / 图集数组中提取第一张有效图片路径。
 * 覆盖格式：
 * 1. 模板字符串循环（如 image_wall：`img.src = `/wp-content/uploads/..._${x}-lax.jpg``）
 * 2. 轮播容器静态路径（image_wall / wallIntro / images_wall / carousel / slider / gallery）
 * 3. 图集数组（imagereslibs / addPhotos 中的 `url: "/2026/07/..."`）
 * 自动排除社交/PDF 装饰小图标，防止误抓非正文内容图。
 */
function chinacongress_extract_carousel_first_image( $content ) {
	if ( empty( $content ) ) {
		return '';
	}

	$is_decorative_icon = static function ( $path ) {
		return (bool) preg_match(
			'/(?:logo_128|Social-media-2023|pdf-file-icon|x_logo|tiktok_logo|Youtube_logo|图片-13\.png|congress-250|logo-1024x480)/i',
			$path
		);
	};

	// 1. JS 模板字符串循环（如 for (let x=1; x<=10; x++) { img.src = `/wp-content/uploads/..._${x}-lax.jpg`; }）
	if ( preg_match( '/`([^`]*\/wp-content\/uploads\/[^`]*\$\{[^}]+\}[^`]*\.(?:jpe?g|png|webp))`/i', $content, $tm ) ) {
		$template  = $tm[1];
		$start_idx = '1';
		if ( preg_match( '/for\s*\(\s*(?:let|var|const)\s+[a-zA-Z_$][\w$]*\s*=\s*(\d+)/i', $content, $fm ) ) {
			$start_idx = $fm[1];
		}
		$candidates = array_unique( array( $start_idx, '1', '0' ) );
		$upload_dir = function_exists( 'wp_upload_dir' ) ? wp_upload_dir() : null;
		foreach ( $candidates as $idx ) {
			$resolved = preg_replace( '/\$\{[^}]+\}/', $idx, $template );
			if ( $is_decorative_icon( $resolved ) ) {
				continue;
			}
			// 若可访问本地 uploads 目录，优先返回磁盘上真实存在的首张图
			if ( $upload_dir && ! empty( $upload_dir['basedir'] ) && preg_match( '#/wp-content/uploads/(.+)$#i', $resolved, $rm ) ) {
				$local_file = $upload_dir['basedir'] . '/' . rawurldecode( strtok( $rm[1], '?' ) );
				if ( is_file( $local_file ) ) {
					return $resolved;
				}
			} else {
				return $resolved;
			}
		}
		// 磁盘不存在（如纯单元测试环境）时回退返回按起始下标展开的路径
		$fallback_resolved = preg_replace( '/\$\{[^}]+\}/', $start_idx, $template );
		if ( ! $is_decorative_icon( $fallback_resolved ) ) {
			return $fallback_resolved;
		}
	}

	// 2. 图集数组模式（imagereslibs / addPhotos 中的 url: "/2026/07/xxx.png" 或 /wp-content/uploads/...）
	if ( preg_match( '/\b(?:imagereslibs|addPhotos)\b/i', $content ) ) {
		if ( preg_match_all( '/\burl\s*:\s*[\'"]([^\'"]+\.(?:jpe?g|png|webp))[\'"]/i', $content, $gm ) ) {
			foreach ( $gm[1] as $raw ) {
				if ( $is_decorative_icon( $raw ) ) {
					continue;
				}
				if ( preg_match( '#^/?20\d{2}/\d{2}/#', $raw ) ) {
					return '/wp-content/uploads/' . ltrim( $raw, '/' );
				}
				return $raw;
			}
		}
	}

	// 3. 其他 JS 轮播/照片墙静态路径（img.src = '...' / image: '...' / 数组元素中的 /wp-content/uploads/...）
	if ( preg_match( '/\b(?:image_wall|images_wall|wallIntro|carousel|slider|swiper|gallery)\b/i', $content ) ) {
		if ( preg_match_all( '/[\'"`]((?:https?:\/\/[^\/\'"`]+)?\/wp-content\/uploads\/[^\'"`$\s]+\.(?:jpe?g|png|webp))[\'"`]/i', $content, $sm ) ) {
			foreach ( $sm[1] as $raw ) {
				if ( ! $is_decorative_icon( $raw ) ) {
					return $raw;
				}
			}
		}
	}

	return '';
}

function chinacongress_get_first_image_url( $post_id = null, $size = 'medium_large' ) {
	static $image_cache = array();
	$post_id = $post_id ?: get_the_ID();
	if ( ! $post_id ) {
		return '';
	}
	$cache_key = $post_id . '_' . $size;
	if ( isset( $image_cache[ $cache_key ] ) ) {
		return $image_cache[ $cache_key ];
	}
	$url = '';

	// 1. 优先特色图片（列表卡片默认用 medium_large 降流量，OG 卡片传 full）
	if ( has_post_thumbnail( $post_id ) ) {
		$thumb_id = get_post_thumbnail_id( $post_id );
		$img_src  = wp_get_attachment_image_src( $thumb_id, $size ) ?: wp_get_attachment_image_src( $thumb_id, 'full' );
		if ( ! empty( $img_src[0] ) ) {
			$url = $img_src[0];
		}
	}

	// 2. 正文第一张 <img> / 文章轮播图(照片墙/图集) / YouTube 封面 / video poster / 自动截取站内视频首帧封面
	if ( empty( $url ) ) {
		$post = get_post( $post_id );
		if ( $post && ! empty( $post->post_content ) ) {
			if ( preg_match( '/<img.+?src=[\'"]([^\'"]+)[\'"].*?>/i', $post->post_content, $m ) ) {
				$url = $m[1];
			} elseif ( $carousel_img = chinacongress_extract_carousel_first_image( $post->post_content ) ) {
				$url = $carousel_img;
			} elseif ( $yt_id = chinacongress_extract_youtube_id( $post->post_content ) ) {
				$url = 'https://img.youtube.com/vi/' . $yt_id . '/hqdefault.jpg';
			} elseif ( preg_match( '/(?:<video[^>]+poster=|\[cc_video[^\]]+poster=)[\'"]([^\'"]+)[\'"]/i', $post->post_content, $v_m ) ) {
				$url = $v_m[1];
			} elseif ( preg_match( '/(?:<video[^>]+src=|<source[^>]+src=|\[cc_video[^\]]+src=)[\'"]([^\'"]+\.(?:mp4|mov|webm|m4v)[^\'"]*)[\'"]/i', $post->post_content, $vs_m ) ) {
				$url = chinacongress_get_or_generate_video_poster( $vs_m[1] );
			}
		}
	}

	// 3. 兜底官方横版 Banner Logo
	if ( empty( $url ) ) {
		$url = CHINACONGRESS_FALLBACK_IMAGE;
	}

	$normalized = chinacongress_normalize_media_url( $url );
	$image_cache[ $cache_key ] = $normalized;
	return $normalized;
}

// 过滤 post_thumbnail_html，使前台列表无特色图片时自动展示正文第一张图/视频封面
function chinacongress_auto_first_image_html( $html, $post_id, $post_thumbnail_id, $size, $attr ) {
	if ( ! empty( $html ) ) {
		return $html;
	}
	$first_img_url = chinacongress_get_first_image_url( $post_id );
	return $first_img_url ? sprintf(
		'<img src="%s" class="attachment-full size-full wp-post-image auto-first-img" alt="%s" />',
		esc_url( $first_img_url ),
		esc_attr( get_the_title( $post_id ) )
	) : $html;
}
add_filter( 'post_thumbnail_html', 'chinacongress_auto_first_image_html', 10, 5 );

// 注册全站社交分享 1200x628 标准大图尺寸
add_action( 'after_setup_theme', function() {
	add_image_size( 'social-og', 1200, 628, true );
} );

/**
 * 获取符合社交平台 (X/Twitter, Facebook) 比例标准的 OG 图片数据 (包含 URL, Width, Height)
 */
function chinacongress_get_og_image_data( $post_id = null ) {
	$post_id = $post_id ?: get_the_ID();
	if ( ! $post_id ) {
		return array( 'url' => '', 'width' => 0, 'height' => 0 );
	}

	// 1. 优先读取 post_meta 缓存（若缓存的是默认兜底 Logo，则允许重新检测是否已生成视频封面）
	$cached = get_post_meta( $post_id, '_chinacongress_og_image_data', true );
	if ( is_array( $cached ) && ! empty( $cached['url'] ) && false === strpos( $cached['url'], 'logo-1024x480.jpg' ) ) {
		return $cached;
	}

	$img_url = '';
	$width   = 0;
	$height  = 0;

	if ( has_post_thumbnail( $post_id ) ) {
		$thumb_id = get_post_thumbnail_id( $post_id );
		$img_src  = wp_get_attachment_image_src( $thumb_id, 'social-og' ) ?: wp_get_attachment_image_src( $thumb_id, 'full' );
		if ( ! empty( $img_src[0] ) ) {
			$img_url = $img_src[0];
			$width   = ! empty( $img_src[1] ) ? (int) $img_src[1] : 0;
			$height  = ! empty( $img_src[2] ) ? (int) $img_src[2] : 0;
		}
	}
	if ( empty( $img_url ) ) {
		$img_url = chinacongress_get_first_image_url( $post_id, 'full' );
	}

	// 仅当未从媒体库获取到宽高时，才尝试读取本地文件尺寸兜底
	if ( ( $width === 0 || $height === 0 ) && ! empty( $img_url ) ) {
		$upload_dir = wp_upload_dir();
		if ( false !== strpos( $img_url, $upload_dir['baseurl'] ) ) {
			$rel_path  = ltrim( str_replace( $upload_dir['baseurl'], '', $img_url ), '/' );
			$file_path = $upload_dir['basedir'] . '/' . rawurldecode( strtok( $rel_path, '?' ) );
			if ( file_exists( $file_path ) ) {
				$sz = @getimagesize( $file_path );
				if ( $sz && ! empty( $sz[0] ) && ! empty( $sz[1] ) ) {
					$width  = (int) $sz[0];
					$height = (int) $sz[1];
				}
			}
		}
	}

	$og_data = array(
		'url'    => $img_url,
		'width'  => $width,
		'height' => $height,
	);

	if ( ! empty( $img_url ) ) {
		update_post_meta( $post_id, '_chinacongress_og_image_data', $og_data );
	}

	return $og_data;
}

/**
 * 文章保存或更新时，后台预计算/预生成社交分享大图及缓存
 *
 * @param int     $post_id
 * @param WP_Post $post
 */
function chinacongress_pregenerate_og_image( $post_id, $post ) {
    if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
        return;
    }
    if ( ! is_object( $post ) || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
        return;
    }

    delete_post_meta( $post_id, '_chinacongress_og_image_data' );
    chinacongress_get_og_image_data( $post_id );
}
add_action( 'save_post', 'chinacongress_pregenerate_og_image', 10, 2 );

// 自动在 <head> 输出符合全网社交平台标准的 Open Graph & Twitter Cards 宽屏大图元数据
function chinacongress_add_social_og_tags() {
    if ( is_single() || is_page() ) {
        global $post;
        $title       = esc_attr( get_the_title() );
        $url         = esc_url( get_permalink() );
        $og_data     = chinacongress_get_og_image_data( $post->ID );
        $image_url   = esc_url( $og_data['url'] );
        $description = esc_attr( chinacongress_get_clean_excerpt( 120, $post->ID ) );

        echo "\n<!-- ChinaCongress Social Open Graph & Twitter Cards -->\n";
        echo '<meta property="og:type" content="article" />' . "\n";
        echo '<meta property="og:title" content="' . $title . '" />' . "\n";
        echo '<meta property="og:description" content="' . $description . '" />' . "\n";
        echo '<meta property="og:url" content="' . $url . '" />' . "\n";
        echo '<meta property="og:image" content="' . $image_url . '" />' . "\n";
        echo '<meta property="og:image:secure_url" content="' . $image_url . '" />' . "\n";
        if ( ! empty( $og_data['width'] ) && ! empty( $og_data['height'] ) ) {
            echo '<meta property="og:image:width" content="' . intval( $og_data['width'] ) . '" />' . "\n";
            echo '<meta property="og:image:height" content="' . intval( $og_data['height'] ) . '" />' . "\n";
        }
        echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
        echo '<meta name="twitter:title" content="' . $title . '" />' . "\n";
        echo '<meta name="twitter:description" content="' . $description . '" />' . "\n";
        echo '<meta name="twitter:image" content="' . $image_url . '" />' . "\n";
        echo "<!-- End Social Meta Tags -->\n\n";
    }
}
add_action( 'wp_head', 'chinacongress_add_social_og_tags', 5 );

// 过滤清理分类与归档标题，移除系统多余的前缀（如“分类：”、“Category Archives:”）
function chinacongress_clean_archive_title( $title ) {
    if ( is_category() ) {
        $title = single_cat_title( '', false );
    } elseif ( is_tag() ) {
        $title = single_tag_title( '', false );
    } elseif ( is_author() ) {
        $title = get_the_author();
    } elseif ( is_post_type_archive() ) {
        $title = post_type_archive_title( '', false );
    } elseif ( is_tax() ) {
        $title = single_term_title( '', false );
    }
    return $title;
}
add_filter( 'get_the_archive_title', 'chinacongress_clean_archive_title' );


// ==============================================================================
// 自动全站正文路径相对化：入库自动清洗 & 快速通道字符串替换
// ==============================================================================

// 1. 全站正文路径相对化：入库清洗与前台展示统一通过快速通道执行，避免无谓正则引擎开销
function chinacongress_make_content_relative( $content ) {
    if ( empty( $content ) || false === strpos( $content, 'chinacongress.net' ) ) {
        return $content;
    }
    return str_ireplace(
        array( 'https://chinacongress.net/', 'http://chinacongress.net/', 'https://www.chinacongress.net/', 'http://www.chinacongress.net/' ),
        '/',
        $content
    );
}
add_filter( 'content_save_pre', 'chinacongress_make_content_relative', 99 );
add_filter( 'the_content', 'chinacongress_make_content_relative', 99 );

// 2. 自动清洗文末脚本加载标签后误加的孤立 </div>，防止闭合主题双栏容器导致右侧边栏下移
function chinacongress_sanitize_scriptloader_closing_div( $content ) {
    if ( empty( $content ) || false === strpos( $content, 'main.js' ) ) {
        return $content;
    }
    return preg_replace( '/(<script[^>]*\/wp-content\/themes\/avril-child\/js\/main\.js[^>]*><\/script>)\s*<\/div>/i', '$1', $content );
}
add_filter( 'content_save_pre', 'chinacongress_sanitize_scriptloader_closing_div', 98 );
add_filter( 'the_content', 'chinacongress_sanitize_scriptloader_closing_div', 98 );



/**
 * 自动在文章中智能插入可直接播放的 YouTube 高清视频窗口
 * 规则：
 * 1. 100% 保留原本正文中的 <a type="youtube"> 文本超链接不变；
 * 2. 若文章正文中没有其他视频框，则将视频播放框插入到【文章正文最头部】；
 * 3. 若文章正文中已有视频框（<iframe> 或 <video>），则将视频播放框插入到【现有视频框正下方】。
 */
add_filter( 'the_content', 'chinacongress_auto_embed_youtube_players', 20 );
function chinacongress_auto_embed_youtube_players( $content ) {
	if ( is_admin() || empty( $content ) || ! is_singular( 'post' ) || false === stripos( $content, 'youtube' ) ) {
		return $content;
	}

	// 1. 搜寻正文中是否有 type="youtube" 的 <a> 链接标签
	if ( ! preg_match_all( '/<a\s+[^>]*?type=[\'"]?youtube[\'"]?[^>]*?>.*?<\/a>/i', $content, $matches, PREG_SET_ORDER ) ) {
		return $content;
	}

	// 2. 提取所有匹配到的 YouTube 视频 ID 并生成 16:9 响应式播放器 HTML 块
	$video_boxes = array();
	foreach ( $matches as $item ) {
		$full_a_tag = $item[0];
		if ( preg_match( '/href=[\'"]([^\'"]+)[\'"]/i', $full_a_tag, $href_match ) ) {
			$video_id = chinacongress_extract_youtube_id( $href_match[1] );
			if ( $video_id ) {
				$video_boxes[] = '<div class="cc-video-embed-wrap" style="position:relative; padding-bottom:56.25%; height:0; overflow:hidden; border-radius:10px; margin:20px 0; box-shadow:0 4px 15px rgba(0,0,0,0.1);">'
							   . '<iframe src="https://www.youtube.com/embed/' . esc_attr( $video_id ) . '" style="position:absolute; top:0; left:0; width:100%; height:100%; border:0;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>'
							   . '</div>';
			}
		}
	}

	if ( empty( $video_boxes ) ) {
		return $content;
	}

	$combined_boxes = implode( "\n", $video_boxes );

	// 3. 判断文章正文中是否已经存在视频框 (<iframe> 标签或 <figure class="...embed..."> 容器)
	if ( preg_match( '/(<figure[^>]*class="[^"]*wp-block-embed[^"]*"[^>]*>.*?<\/figure>|<iframe[^>]*>.*?<\/iframe>|<video[^>]*>.*?<\/video>)/is', $content, $embed_match, PREG_OFFSET_CAPTURE ) ) {
		// 情况 A：已有视频框，插入到第一个/现有视频框的正下方
		$matched_str = $embed_match[0][0];
		$matched_pos = $embed_match[0][1];
		$insert_pos  = $matched_pos + strlen( $matched_str );

		return substr_replace( $content, "\n" . $combined_boxes . "\n", $insert_pos, 0 );
	}

	// 4. 通用智能检测全站所有文章最头部是否存在“副标题 / 大字号标题 / 导语 / 阶段章节标题”
	// 通用匹配规则：HTML 标题 (h1-h6)、各类副标题 div 块 (cc_title/head_title/cc_colon/chapter/section 等)、大字号段落及 style="font-size:..." 放大样式
	$subtitle_pattern = '/(<h[1-6][^>]*?>.*?<\/h[1-6]>|<div[^>]*class=[\'"][^\'"]*(?:cc_title|cc_colon|cc_author|head_title|cc_strong|subtitle|post-subtitle|sub-title|title|heading|chapter|section)[^\'"]*[\'"][^>]*?>.*?<\/div>|<p[^>]*class=[\'"][^\'"]*(?:has-large-font-size|has-huge-font-size|has-medium-font-size|subtitle|lead)[^\'"]*[\'"][^>]*?>.*?<\/p>|<p[^>]*style=[\'"][^\'"]*font-size[^\'"]*[\'"][^>]*?>.*?<\/p>|<div[^>]*style=[\'"][^\'"]*font-size[^\'"]*[\'"][^>]*?>.*?<\/div>)/is';

	if ( preg_match( $subtitle_pattern, $content, $sub_match, PREG_OFFSET_CAPTURE ) ) {
		$matched_str = $sub_match[0][0];
		$matched_pos = $sub_match[0][1];

		// 只有当副标题元素位于文章前半部分 (前 3000 字符内) 时才认定为文章头部的副标题
		if ( $matched_pos < 3000 ) {
			$insert_pos = $matched_pos + strlen( $matched_str );
			return substr_replace( $content, "\n" . $combined_boxes . "\n", $insert_pos, 0 );
		}
	}

	// 情况 C：无其他视频也无头部副标题，插入到【文章正文最头部】
	return $combined_boxes . "\n" . $content;
}


/**
 * 4. 站内活动短视频支持 (Video Player for Activity Short Videos <15MB/<3min)
 * -----------------------------------------------------------------------------
 * 注册极简短代码 [cc_video src="..." caption="..."]，支持文章中插入短视频并可选显示说明文字。
 */
function chinacongress_shortcode_cc_video( $atts ) {
	$a = shortcode_atts( array(
		'src'     => '',
		'poster'  => '',
		'caption' => '',
	), $atts, 'cc_video' );

	if ( empty( $a['src'] ) ) {
		return '';
	}

	$poster_url  = ! empty( $a['poster'] ) ? $a['poster'] : chinacongress_get_or_generate_video_poster( $a['src'] );
	$poster_attr = ! empty( $poster_url ) ? ' poster="' . esc_url( $poster_url ) . '"' : '';

	$src = esc_url( $a['src'] );
	if ( empty( $poster_url ) && strpos( $src, '#' ) === false ) {
		$src .= '#t=0.001';
	}
	$caption_html = '';
	if ( ! empty( $a['caption'] ) ) {
		$caption_html = '<div class="cc_video_caption">' . esc_html( $a['caption'] ) . '</div>';
	}

	return '<div class="cc_video_container"><video src="' . $src . '"' . $poster_attr . ' controls playsinline webkit-playsinline preload="metadata"></video>' . $caption_html . '</div>';
}
add_shortcode( 'cc_video', 'chinacongress_shortcode_cc_video' );

/**
 * 自动为正文中所有 <video> 标签补齐移动端首帧预览参数 (poster、preload="metadata"、playsinline 及 #t=0.001)
 * 若已设置 poster 则优先显示原有的 poster 图片；若未设置 poster 则自动提取视频首帧作为 poster。
 */
function chinacongress_optimize_content_videos( $content ) {
	if ( empty( $content ) || stripos( $content, '<video' ) === false ) {
		return $content;
	}

	return preg_replace_callback( '/<video\b([^>]*)>(.*?)<\/video>/is', function( $matches ) {
		$attrs = $matches[1];
		$inner = $matches[2];

		if ( ! preg_match( '/\bplaysinline\b/i', $attrs ) ) {
			$attrs .= ' playsinline webkit-playsinline';
		}

		if ( ! preg_match( '/\bpreload\s*=/i', $attrs ) ) {
			$attrs .= ' preload="metadata"';
		} else {
			$attrs = preg_replace( '/\bpreload\s*=\s*([\'"])none\1/i', 'preload="metadata"', $attrs );
		}

		// 仅当 <video> 未设置 poster 属性时，才自动截取视频首帧生成 -poster.jpg（若无法生成则用 #t=0.001 兜底）
		if ( ! preg_match( '/\bposter\s*=/i', $attrs ) ) {
			$video_src = '';
			if ( preg_match( '/\bsrc\s*=\s*([\'"])([^\'"]+)\1/i', $attrs, $sm ) ) {
				$video_src = $sm[2];
			} elseif ( preg_match( '/<source\b[^>]*?\bsrc\s*=\s*([\'"])([^\'"]+)\1/i', $inner, $sm ) ) {
				$video_src = $sm[2];
			}

			$auto_poster = ! empty( $video_src ) ? chinacongress_get_or_generate_video_poster( $video_src ) : '';
			if ( ! empty( $auto_poster ) ) {
				$attrs .= ' poster="' . esc_url( $auto_poster ) . '"';
			} else {
				if ( preg_match( '/\bsrc\s*=\s*([\'"])([^\'"]+)\1/i', $attrs ) ) {
					$attrs = preg_replace_callback( '/(\bsrc\s*=\s*([\'"]))([^\'"#]+)(\2)/i', function( $m ) {
						return $m[1] . $m[3] . '#t=0.001' . $m[4];
					}, $attrs, 1 );
				} elseif ( stripos( $inner, '<source' ) !== false ) {
					$inner = preg_replace_callback( '/(<source\b[^>]*?\bsrc\s*=\s*([\'"]))([^\'"#]+)(\2)/i', function( $m ) {
						return $m[1] . $m[3] . '#t=0.001' . $m[4];
					}, $inner, 1 );
				}
			}
		}

		return '<video' . $attrs . '>' . $inner . '</video>';
	}, $content );
}
add_filter( 'the_content', 'chinacongress_optimize_content_videos', 100 );

/**
 * 全站短视频自动包装与互斥播放守护脚本
 * 无论使用短代码、自定义 HTML 还是原生视频区块，自动实现：
 * 1. 站内相对链接自动补齐为绝对路径；
 * 2. 多视频互斥播放（播放一个时自动暂停其他视频）；
 * 3. 自动识别 caption 属性渲染说明文字。
 */
function chinacongress_video_player_footer_script() {
	if ( is_admin() ) {
		return;
	}
	$video_js_file = get_stylesheet_directory() . '/js/cc_video_player.js';
	$video_js_ver  = file_exists( $video_js_file ) ? filemtime( $video_js_file ) : wp_get_theme()->get( 'Version' );
	wp_enqueue_script(
		'cc-video-player',
		get_stylesheet_directory_uri() . '/js/cc_video_player.js',
		array(),
		$video_js_ver,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'chinacongress_video_player_footer_script', 30 );
