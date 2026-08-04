<?php

get_header();

?>

    <main class="page-404">
        <div class="page-404__section">
            <div class="wrapper">
                <div class="page-404__code">404</div>
                <div class="page-h1"><h1>Page <span>Not Found</span></h1></div>
                <p class="page-subtitle">The page you are looking for does not exist or has been moved. Please check the
                    URL or return to the homepage</p>
                <div class="btn-group">
                    <a class="btn" href="<?= home_url( '/' ) ?>">Back to Home</a>
                </div>
            </div>
        </div>
    </main>

<?php get_footer();
