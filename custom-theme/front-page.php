<?php
$top_section = [
        'title'     => 'Landing page title',
        'sub_title' => 'And a subheading describing your site, too',
        'btn_link'  => '/contact-us',
        'btn_text'  => 'Send form',
];

$image_section = [
        'image_url' => IMAGES_DIR . '/front-page-image.webp',
        'image_alt' => 'Landing page image',
];

$grid_section = [
        'heading'  => 'Heading',
        'subtitle' => 'Subheading to introduce testimonials',
        'items'    => [
                [
                        'card_description'   => 'A terrific piece of praise',
                        'person_name'        => 'Name',
                        'person_description' => 'Description',
                        'person_image_url'   => IMAGES_DIR . '/avatar_01.webp',
                ],
                [
                        'card_description'   => 'A fantastic bit of feedback',
                        'person_name'        => 'Name',
                        'person_description' => 'Description',
                        'person_image_url'   => IMAGES_DIR . '/avatar_02.webp',
                ],
                [
                        'card_description'   => 'A genuinely glowing review',
                        'person_name'        => 'Name',
                        'person_description' => 'Description',
                        'person_image_url'   => IMAGES_DIR . '/avatar_03.webp',
                ]
        ]
];

get_header();
?>

    <main class="front-page">
        <?php get_template_part( SECTIONS . '/front-page', 'top-section', $top_section ); ?>
        <?php get_template_part( SECTIONS . '/image', 'section', $image_section ); ?>
        <?php get_template_part( SECTIONS . '/grid', 'section', $grid_section ); ?>
    </main>

<?php
get_footer();
?>