<?php

if ( empty( $args['image_url'] ) ) {
    return;
}

$image_alt = ! empty( $args['image_alt'] ) ? $args['image_alt'] : 'Image';

?>

<section class="image-section">
    <div class="wrapper">
        <figure>
            <img src="<?= esc_url( $args['image_url'] ); ?>" alt="<?= esc_attr( $args['image_alt'] ); ?>" width="1280"
                 height="640" loading="lazy">
        </figure>
    </div>
</section>
