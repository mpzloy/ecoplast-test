<?php

$social = [
        [
                "url"  => "https://www.facebook.com/",
                "icon" => "facebook-icon",
        ],
        [
                "url"  => "https://linkedin.com/",
                "icon" => "linkedin-icon",
        ],
        [
                "url"  => "https://youtube.com/",
                "icon" => "youtube-icon",
        ],
        [
                "url"  => "https://www.instagram.com/",
                "icon" => "instagram-icon",
        ]
];

?>

<footer class="footer">
    <div class="footer__wrapper">
        <div class="footer__contact">
            <div class="footer__logo">
                <?php if ( is_front_page() || is_home() )  : ?>
                    <span><?= bloginfo( 'name' ) ?></span>
                <?php else : ?>
                    <a href="<?= home_url() ?>"><?= bloginfo( 'name' ) ?></a>
                <?php endif; ?>
            </div>

            <?php if ( ! empty( $social ) ): ?>
                <div class="footer__social">
                    <?php foreach ( $social as $key => $item ): ?>
                        <a href="<?= $item['url'] ?>">
                            <svg role="img" class="<?= $item['icon'] ?>">
                                <use xlink:href="<?= SVG_SYMBOLS ?>#<?= $item['icon'] ?>"></use>
                            </svg>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php if ( has_nav_menu( 'footer_menu' ) ) : ?>
            <nav class="footer__nav">
                <?php wp_nav_menu( [
                        'theme_location' => 'footer_menu',
                        'container'      => '',
                        'menu_class'     => 'menu-items',
                ] ); ?>
            </nav>
        <?php endif ?>
    </div>
</footer>