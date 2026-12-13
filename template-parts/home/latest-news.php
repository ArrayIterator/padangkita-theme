<?php
/**
 * Balanced homepage latest-news feed and widget rail.
 *
 * @var array<string, mixed> $args Template arguments.
 */
declare(strict_types=1);

$layout = isset($args['layout']) && $args['layout'] === 'list' ? 'list' : 'grid';
$scope = isset($args['scope']) ? sanitize_key((string) $args['scope']) : 'home-latest';
$sectionTitle = sanitize_text_field((string) get_theme_mod('padangkita_homepage_latest_title', __('Latest News', 'padangkita')));
$sectionEyebrow = sanitize_text_field(
    (string) get_theme_mod('padangkita_homepage_latest_eyebrow', __('More from the newsroom', 'padangkita'))
);
global $wp_query;
$currentPage = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
$latestQuery = is_home() ? $wp_query : new WP_Query(
    [
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => (int) get_option('posts_per_page'),
        'paged' => $currentPage,
    ]
);
$latestPosts = $latestQuery->posts;
?>
<section class="home-latest page-section" aria-labelledby="home-latest-heading">
    <div class="home-latest__feed">
        <header class="section-heading">
            <div>
                <p class="eyebrow"><?php echo esc_html($sectionEyebrow); ?></p>
                <h2 id="home-latest-heading"><?php echo esc_html($sectionTitle); ?></h2>
            </div>
        </header>
        <?php if ($latestPosts !== []) : ?>
            <?php get_template_part('template-parts/content/layout-switcher', null, ['layout' => $layout, 'scope' => $scope]); ?>
            <div class="news-<?php echo esc_attr($layout); ?>" data-paginated-feed data-article-layout data-default-layout="<?php echo esc_attr($layout); ?>">
                <?php foreach ($latestPosts as $latestPost) : ?>
                    <?php
                    get_template_part(
                        'template-parts/content/card-news',
                        null,
                        [
                            'post_id' => $latestPost->ID,
                            'variant' => $layout === 'list' ? 'list' : '',
                        ]
                    );
                    ?>
                <?php endforeach; ?>
            </div>
            <?php get_template_part('template-parts/content/pagination', null, ['query' => $latestQuery, 'page' => $currentPage]); ?>
        <?php else : ?>
            <p><?php esc_html_e('More news will appear here as they are published.', 'padangkita'); ?></p>
        <?php endif; ?>
    </div>
    <aside
        class="home-latest__sidebar<?php echo get_theme_mod('padangkita_sidebar_position', 'normal') === 'sticky' ? ' is-sticky' : ''; ?>"
        aria-label="<?php esc_attr_e('More news and resources', 'padangkita'); ?>"
    >
        <?php if (is_active_sidebar('homepage-sidebar')) : ?>
            <?php dynamic_sidebar('homepage-sidebar'); ?>
        <?php elseif (is_active_sidebar('news-sidebar')) : ?>
            <?php dynamic_sidebar('news-sidebar'); ?>
        <?php else : ?>
            <section class="widget">
                <h2 class="widget-title">
                    <?php echo esc_html(sanitize_text_field((string) get_theme_mod('padangkita_homepage_feature_sidebar_title', __('More to read', 'padangkita')))); ?>
                </h2>
                <?php
                $excludeIds = \PadangKita\Homepage\Dedupe::excludeIds();
                $moreQuery = [
                    'post_type' => 'post',
                    'post_status' => 'publish',
                    'numberposts' => 4,
                    'offset' => $excludeIds !== [] ? 0 : 10,
                    'ignore_sticky_posts' => true,
                    'post__not_in' => $excludeIds,
                ];
                $morePosts = get_posts($moreQuery);
                if ($morePosts === [] && $excludeIds === []) {
                    $moreQuery['offset'] = 0;
                    $morePosts = get_posts($moreQuery);
                }
                \PadangKita\Widgets\StoryList::render(
                    $morePosts,
                    ['layout' => 'list', 'show_thumbnail' => true]
                );
                ?>
            </section>
        <?php endif; ?>
    </aside>
</section>
