<?php
/**
 * News card.
 *
 * @var array<string, mixed> $args Template arguments.
 */
declare(strict_types=1);

$postObject = isset($args['post_id']) ? get_post(absint($args['post_id'])) : get_post();
if (!($postObject instanceof WP_Post)) {
    return;
}
$categories = get_the_category($postObject->ID);
$variant = isset($args['variant']) ? sanitize_key((string) $args['variant']) : '';
$priority = isset($args['priority']) ? (bool) $args['priority'] : $variant === 'lead';
$eager = $priority || !empty($args['eager']);
$cardClass = 'news-card';
if (in_array($variant, ['lead', 'supporting', 'list'], true)) {
    $cardClass .= ' news-card--' . $variant;
}
?>
<article <?php post_class($cardClass, $postObject); ?>>
    <a class="news-card__image" href="<?php echo esc_url(get_permalink($postObject)); ?>" title="<?php echo esc_attr(get_the_title($postObject)); ?>" tabindex="-1" aria-hidden="true">
        <?php
        echo wp_kses_post(
            \PadangKita\Images\FeaturedImage::html(
                $postObject,
                $variant === 'lead' ? 'padangkita-hero' : 'padangkita-card',
                $priority
                    ? ['loading' => 'eager', 'fetchpriority' => 'high']
                    : ['loading' => $eager ? 'eager' : 'lazy']
            )
        );
        ?>
    </a>
    <div class="news-card__body">
        <?php if ($categories !== []) : ?>
            <a class="eyebrow" href="<?php echo esc_url(get_category_link($categories[0]->term_id)); ?>">
                <?php echo esc_html($categories[0]->name); ?>
            </a>
        <?php endif; ?>
        <h2 class="news-card__title">
            <a href="<?php echo esc_url(get_permalink($postObject)); ?>" title="<?php echo esc_attr(get_the_title($postObject)); ?>">
                <?php echo esc_html(get_the_title($postObject)); ?>
            </a>
        </h2>
        <p class="article-meta">
            <?php echo \PadangKita\Icons\Icon::render('clock'); ?>
            <time datetime="<?php echo esc_attr(get_the_date(DATE_W3C, $postObject)); ?>">
                <?php echo esc_html(get_the_date('', $postObject)); ?>
            </time>
        </p>
        <p><?php echo esc_html(wp_trim_words(get_the_excerpt($postObject), 24)); ?></p>
    </div>
</article>
