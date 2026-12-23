<?php
/**
 * Archive template.
 */
declare(strict_types=1);

get_header();
\PadangKita\Breadcrumb\Breadcrumb::render('breadcrumb');
$archiveLayout = \PadangKita\Setup\Preferences::articleLayout('padangkita_archive_layout', 'archive');
$hasSidebar = is_active_sidebar('news-sidebar') || is_active_sidebar('sticky-news-sidebar');
?>
<div class="content-layout<?php echo $hasSidebar ? '' : ' content-layout--no-sidebar'; ?>">
    <section class="page-section">
        <header class="section-heading section-heading--stacked archive-header">
            <div class="archive-header__content">
                <p class="eyebrow"><?php esc_html_e('Browse the archive', 'padangkita'); ?></p>
                <?php the_archive_title('<h1 class="archive-title">', '</h1>'); ?>
                <?php the_archive_description('<div class="archive-description">', '</div>'); ?>
            </div>
        </header>
        <?php \PadangKita\Setup\Widgets::area('archive-top'); ?>
        <?php if (have_posts()) : ?>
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
        <?php else : ?>
            <p><?php esc_html_e('No news was found in this archive.', 'padangkita'); ?></p>
        <?php endif; ?>
        <?php \PadangKita\Setup\Widgets::area('archive-bottom'); ?>
    </section>
    <?php get_sidebar('news'); ?>
</div>
<?php \PadangKita\Setup\Widgets::area('archive-bottom-wide'); ?>
<?php
get_footer();
