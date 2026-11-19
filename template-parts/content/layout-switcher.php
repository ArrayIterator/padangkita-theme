<?php
/**
 * Optional cards/list display controls.
 *
 * @var array<string, mixed> $args Template arguments.
 */
declare(strict_types=1);

if (!get_theme_mod('padangkita_enable_layout_switcher', true)) {
    return;
}

$layout = isset($args['layout']) && $args['layout'] === 'list' ? 'list' : 'grid';
$scope = isset($args['scope']) ? sanitize_key((string) $args['scope']) : 'archive';
?>
<div class="article-layout-switcher" role="group" aria-label="<?php esc_attr_e('Article layout', 'padangkita'); ?>" data-layout-switcher data-layout-scope="<?php echo esc_attr($scope); ?>">
    <span><?php esc_html_e('View as', 'padangkita'); ?></span>
    <button type="button" data-layout-choice="grid" aria-pressed="<?php echo $layout === 'grid' ? 'true' : 'false'; ?>">
        <?php echo \PadangKita\Icons\Icon::render('material:grid_view'); ?>
        <?php esc_html_e('Cards', 'padangkita'); ?>
    </button>
    <button type="button" data-layout-choice="list" aria-pressed="<?php echo $layout === 'list' ? 'true' : 'false'; ?>">
        <?php echo \PadangKita\Icons\Icon::render('material:view_list'); ?>
        <?php esc_html_e('List', 'padangkita'); ?>
    </button>
</div>
