<?php
/**
 * Plugin Name: CC Election Hero Buttons
 * Description: 首页选举图为轮播第一张（无字背景图+主题飘入文字）时，在文字下方叠加四个入口按钮，随原机制飘入；轮播可手动切换、不自动轮换。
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
    .cc-election-buttons {
        display: grid; grid-template-columns: repeat(4, max-content); justify-content: start;
        gap: 12px; margin-top: 22px; width: max-content; max-width: 92vw;
    }
    .cc-election-buttons a { white-space: nowrap; }
    @media (max-width: 820px) {
        .cc-election-buttons { grid-template-columns: repeat(2, max-content); }
    }
    .main-slider .item.cc-election-item .theme-content h1,
    .main-slider .item.cc-election-item .theme-content h1 span {
        color: #fff !important;
    }
    .main-slider .item.cc-election-item .theme-content h1 {
        text-shadow: 1px 0 0 rgba(0,30,90,.65), -1px 0 0 rgba(0,30,90,.65),
                     0 1px 0 rgba(0,30,90,.65), 0 -1px 0 rgba(0,30,90,.65),
                     0 2px 12px rgba(0,20,80,.45);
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
            var content = item.querySelector('.theme-content');
            if (!content || content.querySelector('.cc-election-buttons')) return;
            var bar = document.createElement('div');
            bar.className = 'cc-election-buttons';
            bar.setAttribute('data-animation', 'fadeInUp');
            bar.setAttribute('data-delay', '800ms');
            links.forEach(function (l) {
                var a = document.createElement('a');
                a.href = l[1];
                a.className = 'av-btn av-btn-primary';
                a.textContent = l[0];
                bar.appendChild(a);
            });
            content.appendChild(bar);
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
