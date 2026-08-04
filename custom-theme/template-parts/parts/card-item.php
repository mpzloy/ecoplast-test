<?php
if ( empty( $args['person_name'] ) ) {
    return;
}

$name_first_later = $args['person_name'][0];

?>

<div class="card">
    <?php if ( ! empty( $args['card_description'] ) ): ?>
        <p class="card-description">“<?= $args['card_description'] ?>”</p>
    <?php endif; ?>
    <div class="person">
        <?php if ( ! empty( $args['person_image_url'] ) ): ?>
            <figure class="person-avatar">
                <img src="<?= $args['person_image_url'] ?>" alt="<?= $args['person_name'] ?>" loading="lazy" width="45"
                     height="45">
            </figure>
        <?php else : ?>
            <span class="person-avatar"><?= $name_first_later ?></span>
        <?php endif; ?>
        <div class="persone-bio">
            <div class="person-name"><?= $args['person_name'] ?></div>
            <?php if ( ! empty( $args['person_description'] ) ): ?>
                <span class="person-description"><?= $args['person_description'] ?></span>
            <?php endif; ?>
        </div>
    </div>
</div>
