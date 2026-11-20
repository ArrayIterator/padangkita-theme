<?php
/**
 * News sidebar (posts list, archives, search, and blog).
 */
declare(strict_types=1);

if (is_active_sidebar('news-sidebar') || is_active_sidebar('sticky-news-sidebar')) :
    $sidebarPosition = get_theme_mod('padangkita_sidebar_position', 'normal') === 'sticky' ? ' is-sticky' : '';
    ?>
    <aside class="news-sidebar<?php echo esc_attr($sidebarPosition); ?>" aria-label="<?php esc_attr_e('News sidebar', 'padangkita'); ?>">
        <?php if (is_active_sidebar('news-sidebar')) : ?>
            <?php dynamic_sidebar('news-sidebar'); ?>
        <?php endif; ?>
        <?php if (is_active_sidebar('sticky-news-sidebar')) : ?>
            <div class="sticky-news-sidebar"><?php dynamic_sidebar('sticky-news-sidebar'); ?></div>
        <?php endif; ?>
    </aside>
<?php endif; ?>
