<?php

get_header();

?>

    <main class="page">

        <?php if ( have_posts() ) :
            while ( have_posts() ) : the_post(); ?>
                <div class="page-section">
                    <div class="wrapper">
                        <div class="page-content">
                            <?php the_content(); ?>
                        </div>
                    </div>
                </div>
            <?php endwhile;
        endif; ?>
    </main>

<?php get_footer();