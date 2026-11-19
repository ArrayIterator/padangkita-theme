<?php
/**
 * Page sidebar – shown on static pages that use the default (with sidebar) template.
 */
declare(strict_types=1);

if (is_active_sidebar('page-sidebar') || is_active_sidebar('sticky-page-sidebar')) :
    $sidebarPosition = get_theme_mod('padangkita_sidebar_position', 'normal') === 'sticky' ? ' is-sticky' : '';
    ?>
    <aside class="news-sidebar page-sidebar<?php echo esc_attr($sidebarPosition); ?>" aria-label="<?php esc_attr_e('Page sidebar', 'padangkita'); ?>">
        <?php if (is_active_sidebar('page-sidebar')) : ?>
            <?php dynamic_sidebar('page-sidebar'); ?>
        <?php endif; ?>
        <?php if (is_active_sidebar('sticky-page-sidebar')) : ?>
            <div class="sticky-news-sidebar sticky-page-sidebar"><?php dynamic_sidebar('sticky-page-sidebar'); ?></div>
        <?php endif; ?>
    </aside>
<?php endif; ?>
