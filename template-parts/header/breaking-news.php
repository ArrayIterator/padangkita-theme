<?php
/**
 * Breaking news ticker.
 */
declare(strict_types=1);

$postUtil = \TrayDigita\WP\Stack\Source\Libs\Resolver\PostUtil::class;
$breakingSource = get_theme_mod('padangkita_breaking_source', 'latest');
$breakingSource = in_array($breakingSource, ['latest', 'category', 'tag'], true) ? $breakingSource : 'latest';
$breakingQuery = [
    'post_type' => 'post',
    'post_status' => 'publish',
    'numberposts' => 3,
    'ignore_sticky_posts' => true,
];
if ($breakingSource === 'category') {
    $categoryIds = array_values(
        array_filter(array_map('absint', (array) get_theme_mod('padangkita_breaking_category_ids', [])))
    );
    if ($categoryIds !== []) {
        $breakingQuery['category__in'] = $categoryIds;
    }
} elseif ($breakingSource === 'tag') {
    $tagIds = array_values(
        array_filter(array_map('absint', (array) get_theme_mod('padangkita_breaking_tag_ids', [])))
    );
    if ($tagIds !== []) {
        $breakingQuery['tag__in'] = $tagIds;
    }
}
$breakingPosts = $breakingSource === 'latest' && class_exists($postUtil)
    ? $postUtil::find(['post_type' => 'post', 'limit' => 3])
    : get_posts($breakingQuery);
if ($breakingPosts === []) {
    $breakingPosts = get_posts(
        ['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 3, 'ignore_sticky_posts' => true]
    );
}
$uniqueBreakingPosts = [];
foreach ($breakingPosts as $breakingPost) {
    if ($breakingPost instanceof WP_Post) {
        $uniqueBreakingPosts[$breakingPost->ID] = $breakingPost;
    }
}
$breakingPosts = array_values($uniqueBreakingPosts);
if ($breakingPosts === []) {
    return;
}
$tickerSpeed = min(120, max(2, absint(get_theme_mod('padangkita_breaking_speed', 5))));
$tickerPaused = isset($_COOKIE['padangkita_ticker_paused']) && $_COOKIE['padangkita_ticker_paused'] === '1';
?>
<section
    class="breaking-news"
    aria-label="<?php esc_attr_e('Breaking news', 'padangkita'); ?>"
    data-breaking-ticker
    data-ticker-duration="<?php echo esc_attr((string) $tickerSpeed); ?>"
    data-ticker-paused="<?php echo $tickerPaused ? 'true' : 'false'; ?>"
    <?php if (!get_theme_mod('padangkita_breaking_news_enabled', true)) : ?>
        hidden
    <?php endif; ?>
>
    <div class="site-shell breaking-news__inner">
        <strong><?php esc_html_e('Breaking', 'padangkita'); ?></strong>
        <div data-ticker-track>
                <ul data-ticker-list>
                <?php foreach ($breakingPosts as $tickerIndex => $breakingPost) : ?>
                    <li<?php echo $tickerIndex > 0 ? ' aria-hidden="true"' : ''; ?>>
                        <a
                            href="<?php echo esc_url(get_permalink($breakingPost)); ?>"
                            title="<?php echo esc_attr(get_the_title($breakingPost)); ?>"
                            <?php echo $tickerIndex > 0 ? 'tabindex="-1"' : ''; ?>
                        >
                            <?php echo esc_html(get_the_title($breakingPost)); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
                </ul>
        </div>
        <button
            type="button"
            data-ticker-pause
            <?php echo count($breakingPosts) < 2 ? 'hidden' : ''; ?>
            aria-pressed="<?php echo $tickerPaused ? 'true' : 'false'; ?>"
            aria-label="<?php echo $tickerPaused ? esc_attr__('Resume breaking news', 'padangkita') : esc_attr__('Pause breaking news', 'padangkita'); ?>"
            data-pause-label="<?php esc_attr_e('Pause breaking news', 'padangkita'); ?>"
            data-resume-label="<?php esc_attr_e('Resume breaking news', 'padangkita'); ?>"
            data-pause-text="<?php esc_attr_e('Pause', 'padangkita'); ?>"
            data-resume-text="<?php esc_attr_e('Resume', 'padangkita'); ?>"
        >
            <?php echo $tickerPaused ? esc_html__('Resume', 'padangkita') : esc_html__('Pause', 'padangkita'); ?>
        </button>
    </div>
</section>
