<?php

$contact_us = [
        'title'          => 'Contact us',
        'subtitle'       => 'Subheading for description or instructions',
        'form_shortcode' => '[contact-form-7 title="Contact us"]',
        'image_url'      => IMAGES_DIR . '/contact-us-image.webp',
        'image_alt'      => 'Contact us image',
];

get_header();
?>


    <main class="page-contact-us">
        <section class="contact-us__section">
            <div class="wrapper">
                <div class="contact-us__container">
                    <div class="contact-us__content">
                        <div class="page-h1"><h1><?= $contact_us['title'] ?></h1></div>
                        <p class="page-subtitle"><?= $contact_us['subtitle'] ?></p>
                        <div class="page-form">
                            <?= do_shortcode( $contact_us['form_shortcode'] ) ?>
                        </div>
                    </div>

                    <figure class="contact-us__image">
                        <img src="<?= $contact_us['image_url'] ?>" alt="<?= $contact_us['image_alt'] ?>" width="508"
                             height="657" loading="lazy"/>
                    </figure>
                </div>
            </div>
        </section>
    </main>

<?php get_footer(); ?>