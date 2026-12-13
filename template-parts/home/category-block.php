<?php
/**
 * Homepage category story block.
 *
 * @var array<string, mixed> $args Template arguments.
 */
declare(strict_types=1);

$categoryId = isset($args['category_id']) ? absint($args['category_id']) : 0;
$categoryName = isset($args['category_name']) ? sanitize_text_field((string) $args['category_name']) : '';
$postsPerPage = isset($args['posts_per_page']) ? min(12, max(1, absint($args['posts_per_page']))) : 4;
$layout = isset($args['layout']) && $args['layout'] === 'list' ? 'list' : 'grid';
$scope = isset($args['scope']) ? sanitize_key((string) $args['scope']) : 'home-category';
if ($categoryId < 1) {
    return;
}

$categoryStories = new WP_Query(
    [
        'post_type' => 'post',
        'posts_per_page' => $postsPerPage,
        'cat' => $categoryId,
        'post_status' => 'publish',
        'no_found_rows' => true,
        'post__not_in' => \PadangKita\Homepage\Dedupe::excludeIds(),
    ]
);
if (!$categoryStories->have_posts()) {
    return;
}
\PadangKita\Homepage\Dedupe::mark($categoryStories->posts);
?>
<section class="category-block page-section">
    <header class="section-heading category-block__heading">
        <h2><?php echo esc_html($categoryName); ?></h2>
        <a href="<?php echo esc_url(get_category_link($categoryId)); ?>">
            <?php esc_html_e('View all', 'padangkita'); ?>
            <?php echo \PadangKita\Icons\Icon::render('chevron-right'); ?>
        </a>
    </header>
    <?php get_template_part('template-parts/content/layout-switcher', null, ['layout' => $layout, 'scope' => $scope]); ?>
    <div class="news-<?php echo esc_attr($layout); ?>" data-article-layout data-default-layout="<?php echo esc_attr($layout); ?>">
        <?php foreach ($categoryStories->posts as $categoryPost) : ?>
            <?php
            get_template_part(
                'template-parts/content/card-news',
                null,
                [
                    'post_id' => $categoryPost->ID,
                    'variant' => $layout === 'list' ? 'list' : '',
                ]
            );
            ?>
        <?php endforeach; ?>
    </div>
</section>
