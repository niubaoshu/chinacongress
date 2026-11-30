<?php
/**
 * 回归测试：文章轮播图 / 照片墙 / 图集首图提取（chinacongress_extract_carousel_first_image）
 */

require_once __DIR__ . '/bootstrap.php';

$src  = cc_test_functions_php();
$code = cc_test_extract_function( $src, 'chinacongress_extract_carousel_first_image' );
if ( false === $code ) {
	fwrite( STDERR, "未找到 chinacongress_extract_carousel_first_image\n" );
	exit( 2 );
}
cc_test_load_code( $code );

$pass = 0;
$fail = 0;

// 1. 模板字符串循环（文章 4589 模式）
$c1 = <<<'HTML'
<div id="image_wall"></div>
<script>
for (let x=1; x<=10; x++) {
    const img = new Image();
    img.src = `/wp-content/uploads/2026/11/cc-api-29112026100431_374_${x}-lax.jpg`;
}
</script>
HTML;
cc_check(
	$pass,
	$fail,
	'模板字符串轮播循环正确提取首图 (_1-lax.jpg)',
	'/wp-content/uploads/2026/11/cc-api-29112026100431_374_1-lax.jpg' === chinacongress_extract_carousel_first_image( $c1 )
);

// 2. imagereslibs 图集数组（文章 1687 / 1567 模式）
$c2 = <<<'HTML'
<script>
var imagereslibs = [
    { url: "/2026/07/图片-3-1024x683.png", title: "image 1" },
    { url: "/2026/07/图片-4-1024x768.png", title: "image 2" }
];
addPhotos(document.getElementById("photo_ext"), uploadsContent, imagereslibs);
</script>
HTML;
cc_check(
	$pass,
	$fail,
	'imagereslibs 图集数组自动补全 /wp-content/uploads/ 前缀',
	'/wp-content/uploads/2026/07/图片-3-1024x683.png' === chinacongress_extract_carousel_first_image( $c2 )
);

// 3. 静态数组轮播模式
$c3 = <<<'HTML'
<div id="image_wall"></div>
<script>
const wallIntro = { items: [ { image: '/wp-content/uploads/2026/12/event-a.webp' } ] };
</script>
HTML;
cc_check(
	$pass,
	$fail,
	'静态轮播数组正确提取首图',
	'/wp-content/uploads/2026/12/event-a.webp' === chinacongress_extract_carousel_first_image( $c3 )
);

// 4. 仅含社交/PDF 装饰小图标的旧文章不应误抓
$c4 = <<<'HTML'
<script>
const icons = {
    pdf: "/2026/03/—Pngtree—pdf-file-icon-png-vector_7965915-1024x1024.png",
    logo_128: "/2026/07/logo_128.png",
    img: '/wp-content/uploads/2026/07/x_logo.jpg'
};
</script>
HTML;
cc_check(
	$pass,
	$fail,
	'不含轮播图且仅有装饰小图标的文章返回空串（不误抓小图标）',
	'' === chinacongress_extract_carousel_first_image( $c4 )
);

echo "== {$pass} passed, {$fail} failed ==\n";
exit( $fail > 0 ? 1 : 0 );
