<?php
/**
 * Plugin Name: CC Election Hero Buttons
 * Description: 首页选举图为轮播第一张时，在该图上叠加四个入口按钮（位于图上「共同推进中国议会建设。」下方）；轮播可手动切换、不自动轮换。
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'wp_footer', function () {
    if ( ! is_front_page() ) return;
    $buttons = array(
        array( '竞选公告', '/archives/4969' ),
        array( '选举办法', '/archives/4764' ),
        array( '选举细则', '/archives/4934' ),
        array( '竞选申请表', '/archives/4955' ),
    );
    ?>
    <style>
    .main-slider .item.cc-election-item .theme-slider:after { display: none !important; }
    .main-slider .owl-dots { bottom: 124px !important; z-index: 6 !important; }
    .main-slider .owl-nav { z-index: 6 !important; }
    .cc-election-buttons {
        position: absolute; z-index: 5;
        left: max(20px, calc((100% - 1200px) / 2 + 15px));
        bottom: 148px;
        display: flex; flex-wrap: wrap; gap: 12px;
        max-width: min(92vw, 900px);
    }
    .cc-election-buttons a {
        display: inline-block; padding: 10px 22px; border-radius: 999px;
        background: rgba(0, 32, 96, .78); color: #fff !important;
        border: 1px solid rgba(255, 201, 60, .9);
        font-size: 16px; font-weight: 600; text-decoration: none !important;
        transition: background .2s ease, transform .2s ease;
    }
    .cc-election-buttons a:hover { background: rgba(0, 64, 160, .92); transform: translateY(-1px); }
    @media (min-width: 769px) and (max-width: 1200px) {
        .cc-election-buttons { bottom: 72px; gap: 8px; }
        .cc-election-buttons a { padding: 8px 16px; font-size: 14px; }
        .main-slider .owl-dots { bottom: 40px !important; }
    }
    @media (max-width: 768px) {
        .main-slider .item { min-height: 50vw !important; }
        .main-slider .item.cc-election-item {
            background-size: 100% auto !important;
            background-repeat: no-repeat !important;
            background-position: center top !important;
            background-color: #062a6e !important;
        }
        .cc-election-buttons {
            left: 10px; right: 10px; bottom: 28px;
            display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px;
            max-width: none;
        }
        .cc-election-buttons a {
            padding: 7px 2px; font-size: 12.5px; text-align: center;
            white-space: nowrap;
        }
        .main-slider .owl-dots { bottom: 8px !important; }
    }
    </style>
    <script>
    (function () {
        var links = [
            <?php foreach ( $buttons as $b ) : ?>
            ['<?php echo esc_js( $b[0] ); ?>', '<?php echo esc_url( home_url( $b[1] ) ); ?>'],
            <?php endforeach; ?>
        ];
        document.querySelectorAll('.main-slider .item').forEach(function (item) {
            var bg = '';
            try { bg = decodeURIComponent(item.style.backgroundImage || ''); } catch (e) { bg = item.style.backgroundImage || ''; }
            if (bg.indexOf('中国议会选举') === -1) return;
            item.classList.add('cc-election-item');
            if (item.querySelector('.cc-election-buttons')) return;
            var bar = document.createElement('div');
            bar.className = 'cc-election-buttons';
            links.forEach(function (l) {
                var a = document.createElement('a');
                a.href = l[1];
                a.textContent = l[0];
                bar.appendChild(a);
            });
            item.appendChild(bar);
        });
        if (window.jQuery) {
            var killAutoplay = function () {
                var $s = jQuery('.main-slider');
                var owl = $s.data('owl.carousel');
                if (owl && owl.settings) { owl.settings.autoplay = false; }
                $s.trigger('stop.owl.autoplay');
            };
            jQuery('.main-slider').on('initialized.owl.carousel', killAutoplay);
            jQuery(function () { killAutoplay(); setTimeout(killAutoplay, 600); });
        }
    })();
    </script>
    <?php
}, 99 );
