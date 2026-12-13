<?php
/**
 * Homepage story deduplication.
 */
declare(strict_types=1);

namespace PadangKita\Homepage;

final class Dedupe
{
    /** @var int[]|null */
    private static ?array $leadIds = null;

    /** @var array<int, true> */
    private static array $shownIds = [];

    public function register(): void
    {
        add_action('pre_get_posts', [$this, 'excludeLeadFromLatest']);
    }

    public static function enabled(): bool
    {
        return (bool) get_theme_mod('padangkita_homepage_dedupe_latest', true);
    }

    public function excludeLeadFromLatest(\WP_Query $query): void
    {
        if (!self::enabled() || is_admin() || !$query->is_main_query() || !$query->is_home()) {
            return;
        }
        $leadIds = self::leadIds();
        if ($leadIds !== []) {
            $query->set('post__not_in', $leadIds);
        }
    }

    /** @return int[] */
    public static function leadIds(): array
    {
        if (self::$leadIds !== null) {
            return self::$leadIds;
        }
        self::$leadIds = [];
        if (!get_theme_mod('padangkita_homepage_feature_enabled', true)) {
            return self::$leadIds;
        }
        $count = min(8, max(2, absint(get_theme_mod('padangkita_homepage_feature_count', 4))));
        $args = [
            'post_type' => 'post',
            'post_status' => 'publish',
            'numberposts' => $count,
            'ignore_sticky_posts' => true,
            'fields' => 'ids',
        ];
        $source = sanitize_key((string) get_theme_mod('padangkita_homepage_feature_source', 'latest'));
        $categoryIds = $source === 'category'
            ? array_values(
                array_filter(array_map('absint', (array) get_theme_mod('padangkita_homepage_feature_category', [])))
            )
            : [];
        if ($categoryIds !== []) {
            self::$leadIds = array_map('absint', get_posts($args + ['category__in' => $categoryIds]));
        }
        if (self::$leadIds === []) {
            self::$leadIds = array_map('absint', get_posts($args));
        }

        return self::$leadIds;
    }

    /** @param array<int, mixed> $posts */
    public static function mark(array $posts): void
    {
        foreach ($posts as $post) {
            $id = $post instanceof \WP_Post ? $post->ID : absint($post);
            if ($id > 0) {
                self::$shownIds[$id] = true;
            }
        }
    }

    /** @return int[] */
    public static function excludeIds(): array
    {
        if (!self::enabled() || !(is_front_page() || is_home())) {
            return [];
        }
        $ids = array_merge(self::leadIds(), array_keys(self::$shownIds));
        global $wp_query;
        if ($wp_query instanceof \WP_Query && $wp_query->is_home()) {
            foreach ($wp_query->posts as $post) {
                if ($post instanceof \WP_Post) {
                    $ids[] = $post->ID;
                }
            }
        }

        return array_values(array_unique(array_map('absint', $ids)));
    }
}
