<?php
/**
 * Not found template.
 */
declare(strict_types=1);

get_header();
\PadangKita\Breadcrumb\Breadcrumb::render('breadcrumb');
?>
<section class="not-found page-section" aria-labelledby="not-found-title">
    <div class="not-found__content">
        <p class="not-found__eyebrow"><?php esc_html_e('Error 404', 'padangkita'); ?></p>
        <h1 id="not-found-title"><?php esc_html_e('Page not found', 'padangkita'); ?></h1>
        <p class="not-found__description">
            <?php
            esc_html_e(
                'The page you requested could not be found. Try a search or return to the homepage.',
                'padangkita'
            );
            ?>
        </p>
        <form class="not-found__search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <label class="screen-reader-text" for="not-found-search">
                <?php esc_html_e('Search for:', 'padangkita'); ?>
            </label>
            <span class="not-found__search-icon" aria-hidden="true">
                <?php echo \PadangKita\Icons\Icon::render('search'); ?>
            </span>
            <input
                id="not-found-search"
                type="search"
                name="s"
                placeholder="<?php esc_attr_e('Search news…', 'padangkita'); ?>"
            >
            <button type="submit"><?php esc_html_e('Search', 'padangkita'); ?></button>
        </form>
        <a class="not-found__home" href="<?php echo esc_url(home_url('/')); ?>">
            <?php echo \PadangKita\Icons\Icon::render('arrow-left'); ?>
            <?php esc_html_e('Back to homepage', 'padangkita'); ?>
        </a>
    </div>
    <div class="not-found__art" aria-hidden="true">
        <span class="not-found__number">404</span>
        <span class="not-found__art-icon"><?php echo \PadangKita\Icons\Icon::render('newspaper'); ?></span>
    </div>
</section>
<?php
get_footer();
