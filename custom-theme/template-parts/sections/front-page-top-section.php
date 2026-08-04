<?php

if ( empty( $args['title'] ) ) {
    return;
}

?>

<section class="front-page__top-section">
    <div class="wrapper">
        <div class="page-h1"><h1><?= $args['title'] ?></h1></div>
        <p class="page-subtitle"><?= $args['sub_title'] ?></p>

        <?php if ( ! empty( $args['btn_link'] ) && ! empty( $args['btn_text'] ) ): ?>
            <div class="btn-group">
                <a class="btn" href="<?= $args['btn_link'] ?>"><?= $args['btn_text'] ?></a>
            </div>
        <?php endif; ?>
    </div>
</section>