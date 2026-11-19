<?php
/**
 * Pagination with a usable next-page link without JavaScript.
 */
declare(strict_types=1);

global $wp_query;
$query = isset($args['query']) && $args['query'] instanceof WP_Query ? $args['query'] : $wp_query;
$page = isset($args['page']) ? max(1, absint($args['page'])) : max(1, (int) get_query_var('paged'));
$total = (int) $query->max_num_pages;
if ($total <= 1) {
    return;
}
$mode = get_theme_mod('padangkita_pagination_mode', 'pagination');
if (!in_array($mode, ['load-more', 'infinite'], true)) {
    echo '<nav class="pagination" aria-label="' . esc_attr__('News pages', 'padangkita') . '">';
    echo wp_kses_post(paginate_links(['current' => $page, 'total' => $total]));
    echo '</nav>';
    return;
}
if ($page < $total) :
    ?>
    <nav class="pagination" data-pagination-mode="<?php echo esc_attr($mode); ?>">
        <a class="page-numbers" data-load-more href="<?php echo esc_url(get_pagenum_link($page + 1)); ?>" data-next-text="<?php esc_attr_e('Lihat Halaman Berikutnya ›', 'padangkita'); ?>">
            <?php esc_html_e('Load more news', 'padangkita'); ?>
        </a>
        <span class="screen-reader-text" data-load-status data-loaded-text="<?php esc_attr_e('More news loaded.', 'padangkita'); ?>" aria-live="polite"></span>
    </nav>
<?php endif; ?>
