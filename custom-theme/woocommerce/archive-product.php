<?php

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main class="page woocommerce-page woocommerce-product-archive">
    <div class="wrapper">

        <?php do_action( 'woocommerce_before_main_content' ); ?>

        <?php do_action( 'woocommerce_shop_loop_header' ); ?>

        <?php if ( woocommerce_product_loop() ) : ?>

            <?php do_action( 'woocommerce_before_shop_loop' ); ?>

            <?php woocommerce_product_loop_start(); ?>

            <?php while ( have_posts() ) : the_post(); ?>
                <?php do_action( 'woocommerce_shop_loop' ); ?>
                <?php wc_get_template_part( 'content', 'product' ); ?>
            <?php endwhile; ?>

            <?php woocommerce_product_loop_end(); ?>

            <?php do_action( 'woocommerce_after_shop_loop' ); ?>

        <?php else : ?>

            <?php do_action( 'woocommerce_no_products_found' ); ?>

        <?php endif; ?>

        <?php do_action( 'woocommerce_after_main_content' ); ?>

    </div>
</main>

<?php get_footer(); ?>

