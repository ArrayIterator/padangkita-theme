<?php
/**
 * Breadcrumb template part.
 *
 * @var array{items: list<array{label: string, url: ?string}>} $args
 */
declare(strict_types=1);

$items = is_array($args['items'] ?? null) ? $args['items'] : [];
if ($items === []) {
    return;
}
$id = is_string($args['id'] ?? null) ? $args['id'] : '';
$id_attr = $id !== '' ? 'id="' . esc_attr($id) . '"' : '';
?>
<nav class="breadcrumb" <?= $id_attr ?> aria-label="<?php esc_attr_e('Breadcrumbs', 'padangkita'); ?>">
    <ol class="breadcrumb__list" itemscope itemtype="https://schema.org/BreadcrumbList">
        <?php foreach ($items as $index => $item) : ?>
            <li class="breadcrumb__item" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                <?php if (!empty($item['url']) && $index < count($items) - 1) : ?>
                    <a class="breadcrumb__link" href="<?php echo esc_url($item['url']); ?>" itemprop="item">
                        <span itemprop="name"><?php echo esc_html($item['label']); ?></span>
                    </a>
                <?php else : ?>
                    <span class="breadcrumb__current" aria-current="page" itemprop="name">
                        <?php echo esc_html($item['label']); ?>
                    </span>
                <?php endif; ?>
                <meta itemprop="position" content="<?php echo esc_attr((string) ($index + 1)); ?>">
            </li>
            <?php if ($index < count($items) - 1) : ?>
                <li class="breadcrumb__separator" aria-hidden="true">›</li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
