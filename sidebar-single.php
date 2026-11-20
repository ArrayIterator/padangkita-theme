<?php
/**
 * Single post sidebar.
 */
declare(strict_types=1);

if (is_active_sidebar('single-sidebar') || is_active_sidebar('sticky-single-sidebar')) :
    $sidebarPosition = get_theme_mod('padangkita_sidebar_position', 'normal') === 'sticky' ? ' is-sticky' : '';
    ?>
    <aside class="news-sidebar single-sidebar<?php echo esc_attr($sidebarPosition); ?>" aria-label="<?php esc_attr_e('Single post sidebar', 'padangkita'); ?>">
        <?php if (is_active_sidebar('single-sidebar')) : ?>
            <?php dynamic_sidebar('single-sidebar'); ?>
        <?php endif; ?>
        <?php if (is_active_sidebar('sticky-single-sidebar')) : ?>
            <div class="sticky-news-sidebar sticky-single-sidebar"><?php dynamic_sidebar('sticky-single-sidebar'); ?></div>
        <?php endif; ?>
    </aside>
<?php endif; ?>
