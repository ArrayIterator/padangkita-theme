<?php
/**
 * Editorial homepage.
 */
declare(strict_types=1);

get_header();
\PadangKita\Setup\Widgets::area('homepage-top');
$featureEnabled = (bool) get_theme_mod('padangkita_homepage_feature_enabled', true);
$heroPosts = [];
$featureMode = get_theme_mod('padangkita_homepage_feature_mode', 'latest') === 'slider' ? 'slider' : 'latest';
$featureSource = sanitize_key((string) get_theme_mod('padangkita_homepage_feature_source', 'latest'));
$featureSource = in_array($featureSource, ['latest', 'category'], true) ? $featureSource : 'latest';
$featureCount = min(8, max(2, absint(get_theme_mod('padangkita_homepage_feature_count', 4))));
if ($featureEnabled) {
    $queryArgs = [
        'post_type' => 'post',
        'post_status' => 'publish',
        'numberposts' => $featureCount,
        'ignore_sticky_posts' => true,
    ];
    $categoryIds = $featureSource === 'category'
        ? array_values(
            array_filter(array_map('absint', (array) get_theme_mod('padangkita_homepage_feature_category', [])))
        )
        : [];
    if ($categoryIds !== []) {
        $heroPosts = get_posts($queryArgs + ['category__in' => $categoryIds]);
    }

    // Never leave the area empty: fall back to the latest news.
    if ($heroPosts === []) {
        $postUtil = \TrayDigita\WP\Stack\Source\Libs\Resolver\PostUtil::class;
        $heroPosts = class_exists($postUtil)
            ? $postUtil::find(['post_type' => 'post', 'limit' => $featureCount])
            : get_posts($queryArgs);
    }
}
\PadangKita\Homepage\Dedupe::mark($heroPosts);
if ($featureEnabled && $heroPosts !== []) :
    ?>
    <section class="home-featured-area page-section" aria-label="<?php esc_attr_e('Featured news', 'padangkita'); ?>">
        <div class="home-featured-area__main">
            <?php
            get_template_part(
                'template-parts/home/hero-grid',
                null,
                    ['posts' => $heroPosts, 'mode' => $featureMode]
            );
            ?>
        </div>
        <aside
            class="home-featured-area__sidebar<?php echo get_theme_mod('padangkita_sidebar_position', 'normal') === 'sticky' ? ' is-sticky' : ''; ?>"
            aria-label="<?php esc_attr_e('Featured sidebar', 'padangkita'); ?>"
        >
            <?php if (is_active_sidebar('homepage-featured-sidebar')) : ?>
                <?php dynamic_sidebar('homepage-featured-sidebar'); ?>
            <?php else : ?>
                <?php get_template_part('template-parts/home/featured-sidebar', null, ['offset' => count($heroPosts)]); ?>
            <?php endif; ?>
        </aside>
    </section>
    <?php
endif;

$highlightsEnabled = (bool) get_theme_mod('padangkita_homepage_highlights_enabled', true);
if ($highlightsEnabled) :
    $categoryIds = array_values(array_filter(array_map('absint', (array) get_theme_mod('padangkita_homepage_highlights_categories', []))));
    $tagIds = array_values(array_filter(array_map('absint', (array) get_theme_mod('padangkita_homepage_highlights_tags', []))));
    $highlightsCount = min(12, max(1, absint(get_theme_mod('padangkita_homepage_highlights_count', 3))));
    $highlightsTitle = (string) get_theme_mod('padangkita_homepage_highlights_title', __('Editors\' Picks', 'padangkita'));

    $queryArgs = [
        'post_type' => 'post',
        'post_status' => 'publish',
        'numberposts' => $highlightsCount,
        'ignore_sticky_posts' => true,
    ];

    $taxQuery = [];
    if ($categoryIds !== [] && $tagIds !== []) {
        $taxQuery = [
            'relation' => 'OR',
            [
                'taxonomy' => 'category',
                'field' => 'term_id',
                'terms' => $categoryIds,
                'operator' => 'IN',
            ],
            [
                'taxonomy' => 'post_tag',
                'field' => 'term_id',
                'terms' => $tagIds,
                'operator' => 'IN',
            ],
        ];
    } elseif ($categoryIds !== []) {
        $taxQuery = [
            [
                'taxonomy' => 'category',
                'field' => 'term_id',
                'terms' => $categoryIds,
                'operator' => 'IN',
            ],
        ];
    } elseif ($tagIds !== []) {
        $taxQuery = [
            [
                'taxonomy' => 'post_tag',
                'field' => 'term_id',
                'terms' => $tagIds,
                'operator' => 'IN',
            ],
        ];
    }

    if ($taxQuery !== []) {
        $queryArgs['tax_query'] = $taxQuery;
    }

    $excludeIds = \PadangKita\Homepage\Dedupe::excludeIds();
    if ($excludeIds !== []) {
        $queryArgs['post__not_in'] = $excludeIds;
    }
    $highlightPosts = get_posts($queryArgs);
    \PadangKita\Homepage\Dedupe::mark($highlightPosts);
    if ($highlightPosts !== []) :
        $highlightsLayout = get_theme_mod('padangkita_homepage_highlights_layout', 'grid') === 'slider' ? 'slider' : 'grid';
        ?>
        <aside
            class="homepage-highlights homepage-highlights--<?php echo esc_attr($highlightsLayout); ?>"
            aria-label="<?php esc_attr_e('Homepage highlights', 'padangkita'); ?>"
            data-highlights-widget
            data-layout="<?php echo esc_attr($highlightsLayout); ?>"
        >
            <section class="widget">
                <div class="homepage-highlights__heading">
                    <?php if ($highlightsTitle !== '') : ?>
                        <h2 class="widget-title"><?php echo esc_html($highlightsTitle); ?></h2>
                    <?php endif; ?>
                    <?php if ($highlightsLayout === 'slider') : ?>
                        <div class="homepage-highlights__arrows">
                            <button type="button" class="homepage-highlights__arrow" data-highlights-prev aria-label="<?php esc_attr_e('Previous highlights', 'padangkita'); ?>">&lsaquo;</button>
                            <button type="button" class="homepage-highlights__arrow" data-highlights-next aria-label="<?php esc_attr_e('Next highlights', 'padangkita'); ?>">&rsaquo;</button>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="homepage-highlights__slider-track">
                    <?php
                    \PadangKita\Widgets\StoryList::render(
                        $highlightPosts,
                        [
                            'layout' => $highlightsLayout,
                            'show_thumbnail' => true,
                            'track_attr' => 'data-highlights-track',
                        ]
                    );
                    ?>
                </div>
            </section>
        </aside>
        <?php
    endif;
endif;

$homepageLayout = \PadangKita\Setup\Preferences::articleLayout('padangkita_homepage_layout', 'home-latest');
if (is_active_sidebar('homepage-latest')) {
    ?>
    <div class="homepage-latest-widgets">
        <?php dynamic_sidebar('homepage-latest'); ?>
    </div>
    <?php
}
get_template_part('template-parts/home/latest-news', null, ['layout' => $homepageLayout, 'scope' => 'home-latest']);
\PadangKita\Setup\Widgets::area('homepage-after-latest');

if (get_theme_mod('padangkita_homepage_category_blocks_enabled', true)) {
    $categoryLimit = min(12, max(1, absint(get_theme_mod('padangkita_homepage_category_count', 4))));
    $automaticCategories = get_categories(
        ['hide_empty' => true, 'number' => 6, 'orderby' => 'count', 'order' => 'DESC']
    );
    $usedCategories = [];
    for ($slot = 1; $slot <= 3; $slot++) {
        $chosen = array_values(
            array_filter(array_map('absint', (array) get_theme_mod('padangkita_homepage_category_' . $slot . '_term', [])))
        );
        $category = $chosen !== [] ? get_category($chosen[0]) : null;
        if (!($category instanceof WP_Term)) {
            $category = null;
            foreach ($automaticCategories as $candidate) {
                if (!in_array($candidate->term_id, $usedCategories, true)) {
                    $category = $candidate;
                    break;
                }
            }
        }
        if ($category === null) {
            continue;
        }
        $usedCategories[] = $category->term_id;
        if (!get_theme_mod('padangkita_homepage_category_' . $slot . '_enabled', true)) {
            continue;
        }
        get_template_part(
            'template-parts/home/category-block',
            null,
            [
                'category_id' => (int) $category->term_id,
                'category_name' => $category->name,
                'posts_per_page' => $categoryLimit,
                'layout' => \PadangKita\Setup\Preferences::articleLayout(
                    'padangkita_homepage_category_' . $slot . '_layout',
                    'home-category-' . $slot
                ),
                'scope' => 'home-category-' . $slot,
            ]
        );
    }
}
get_footer();
