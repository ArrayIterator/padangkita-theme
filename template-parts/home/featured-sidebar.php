<?php
/**
 * Default sidebar for the homepage featured area.
 */
declare(strict_types=1);

$featureOffset = isset($args['offset']) ? absint($args['offset']) : 0;
$excludeIds = \PadangKita\Homepage\Dedupe::excludeIds();
$featuredSidebarPosts = get_posts(
    [
        'post_type' => 'post',
        'post_status' => 'publish',
        'numberposts' => 5,
        'offset' => $excludeIds !== [] ? 0 : $featureOffset,
        'ignore_sticky_posts' => true,
        'post__not_in' => $excludeIds,
    ]
);
if ($featuredSidebarPosts === [] && $featureOffset > 0 && $excludeIds === []) {
    $featuredSidebarPosts = get_posts(
        [
            'post_type' => 'post',
            'post_status' => 'publish',
            'numberposts' => 5,
            'ignore_sticky_posts' => true,
        ]
    );
}
\PadangKita\Homepage\Dedupe::mark($featuredSidebarPosts);
?>
<section class="widget home-featured-list">
    <h2 class="widget-title">
        <?php echo esc_html(sanitize_text_field((string) get_theme_mod('padangkita_homepage_feature_sidebar_title', __('More to read', 'padangkita')))); ?>
    </h2>
    <?php
    \PadangKita\Widgets\StoryList::render(
        $featuredSidebarPosts,
        ['layout' => 'list', 'show_thumbnail' => true]
    );
    ?>
    <?php if ($featuredSidebarPosts === []) : ?>
        <p><?php esc_html_e('More news will appear here as they are published.', 'padangkita'); ?></p>
    <?php endif; ?>
</section>
