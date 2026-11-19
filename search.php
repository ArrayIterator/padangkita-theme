<?php
/**
 * Search results template.
 */
declare(strict_types=1);

get_header();
$archiveLayout = \PadangKita\Setup\Preferences::articleLayout('padangkita_archive_layout', 'archive');
$hasSidebar = is_active_sidebar('news-sidebar') || is_active_sidebar('sticky-news-sidebar');
?>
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
        <?php if (have_posts()) : ?>
            <?php get_template_part('template-parts/content/layout-switcher', null, ['layout' => $archiveLayout, 'scope' => 'archive']); ?>
            <div class="news-<?php echo esc_attr($archiveLayout); ?>" data-paginated-feed data-article-layout data-default-layout="<?php echo esc_attr($archiveLayout); ?>">
                <?php while (have_posts()) : ?>
                    <?php the_post(); ?>
                    <?php
                    get_template_part(
                        'template-parts/content/card-news',
                        null,
                        ['variant' => $archiveLayout === 'list' ? 'list' : '']
                    );
                    ?>
                <?php endwhile; ?>
            </div>
            <?php get_template_part('template-parts/content/pagination'); ?>
        <?php else : ?>
            <p><?php esc_html_e('No news matched your search. Try another phrase.', 'padangkita'); ?></p>
            <?php get_search_form(); ?>
        <?php endif; ?>
        <?php \PadangKita\Setup\Widgets::area('search-bottom'); ?>
    </section>
    <?php get_sidebar(); ?>
</div>
<?php \PadangKita\Setup\Widgets::area('archive-bottom-wide'); ?>
<?php
get_footer();
