<header class="header">
    <div class="header__wrapper">
        <div class="header__logo">
            <?php if ( is_front_page() || is_home() )  : ?>
                <span><?= bloginfo( 'name' ) ?></span>
            <?php else : ?>
                <a href="<?= home_url() ?>"><?= bloginfo( 'name' ) ?></a>
            <?php endif; ?>
        </div>
        <nav class="header__nav">
            <?php if ( has_nav_menu( 'header_menu' ) ) :
                wp_nav_menu( [
                        'theme_location' => 'header_menu',
                        'container'      => '',
                        'menu_class'     => 'header__menu',
                        'items_wrap'     => '<ul class="%2$s">%3$s</ul>',
                ] );
            endif; ?>
            <div class="header__button">
                <a href="/contact-us" class="btn">Send form</a>
            </div>
        </nav>

        <div class="header__burger">
            <button class="burger" aria-label="Toggle menu" type="button">
                <span class="burger-item"></span>
                <span class="burger-item"></span>
                <span class="burger-item"></span>
            </button>
        </div>
    </div>
</header>