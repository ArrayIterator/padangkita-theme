<?php
/**
 * Search results template.
 */
declare(strict_types=1);

get_header();
\PadangKita\Breadcrumb\Breadcrumb::render('breadcrumb');
$archiveLayout = \PadangKita\Setup\Preferences::articleLayout('padangkita_archive_layout', 'archive');
$hasSidebar = is_active_sidebar('news-sidebar') || is_active_sidebar('sticky-news-sidebar');
?>
<?php if (have_posts()) : ?>
<div class="content-layout<?php echo $hasSidebar ? '' : ' content-layout--no-sidebar'; ?>">
    <section class="page-section">
        <header class="section-heading">
            <div>
                <p class="eyebrow"><?php esc_html_e('Search the newsroom', 'padangkita'); ?></p>
                <h1>
                    <?php
                    printf(
                        /* translators: %s: search query */
                        esc_html__('Results for: %s', 'padangkita'),
                        '<span>' . esc_html(get_search_query()) . '</span>'
                    );
                    ?>
                </h1>
            </div>
        </header>
        <?php \PadangKita\Setup\Widgets::area('search-top'); ?>
        <?php get_template_part('template-parts/content/layout-switcher', null, ['layout' => $archiveLayout, 'scope' => 'archive']); ?>
        <?php $cardIndex = 0; ?>
        <div class="news-<?php echo esc_attr($archiveLayout); ?>" data-paginated-feed data-article-layout data-default-layout="<?php echo esc_attr($archiveLayout); ?>">
            <?php while (have_posts()) : ?>
                <?php the_post(); ?>
                <?php
                get_template_part(
                    'template-parts/content/card-news',
                    null,
                    [
                        'variant' => $archiveLayout === 'list' ? 'list' : '',
                        'priority' => $cardIndex === 0 && !is_paged(),
                        'eager' => $cardIndex < 3 && !is_paged(),
                    ]
                );
                $cardIndex++; ?>
            <?php endwhile; $cardIndex++; ?>
        </div>
        <?php get_template_part('template-parts/content/pagination'); ?>
        <?php \PadangKita\Setup\Widgets::area('search-bottom'); ?>
    </section>
    <?php get_sidebar('news'); ?>
</div>
<?php \PadangKita\Setup\Widgets::area('archive-bottom-wide'); ?>
<?php else : ?>
<section class="not-found page-section" aria-labelledby="search-empty-title">
    <div class="not-found__content">
        <p class="not-found__eyebrow"><?php esc_html_e('No Results', 'padangkita'); ?></p>
        <h1 id="search-empty-title">
            <?php
            printf(
                /* translators: %s: search query */
                esc_html__('No results for "%s"', 'padangkita'),
                esc_html(get_search_query())
            );
            ?>
        </h1>
        <p class="not-found__description">
            <?php
            esc_html_e(
                'No news matched your search. Try a different keyword or return to the homepage.',
                'padangkita'
            );
            ?>
        </p>
        <form class="not-found__search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <label class="screen-reader-text" for="search-empty-input">
                <?php esc_html_e('Search for:', 'padangkita'); ?>
            </label>
            <span class="not-found__search-icon" aria-hidden="true">
                <?php echo \PadangKita\Icons\Icon::render('search'); ?>
            </span>
            <input
                id="search-empty-input"
                type="search"
                name="s"
                value="<?php echo esc_attr(get_search_query()); ?>"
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
        <span class="not-found__number"><?php echo esc_html(get_search_query()); ?></span>
        <span class="not-found__art-icon"><?php echo \PadangKita\Icons\Icon::render('search'); ?></span>
    </div>
</section>
<?php endif; ?>
<?php
get_footer();
