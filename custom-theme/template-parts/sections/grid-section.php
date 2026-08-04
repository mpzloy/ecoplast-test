<?php
if ( empty( $args['items'] ) ) {
    return;
}
?>

<section class="grid-section">
    <div class="wrapper">
        <?php if ( ! empty( $args['heading'] ) ): ?>
            <div class="page-h2"><h2><?= $args['heading'] ?></h2></div>
        <?php endif; ?>
        <?php if ( ! empty( $args['subtitle'] ) ): ?>
            <p class="page-subtitle"><?= $args['subtitle'] ?></p>
        <?php endif; ?>
        <div class="page-grid">
            <?php foreach ( $args['items'] as $item ):
                get_template_part( PARTS . '/card', 'item', $item );
            endforeach; ?>
        </div>
    </div>
</section>
