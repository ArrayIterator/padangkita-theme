<?php
/**
 * Breadcrumbs generation and display helper.
 */
declare(strict_types=1);

namespace PadangKita\Breadcrumb;

final class Breadcrumb
{
    public static function isEnabled(): bool
    {
        if (!get_theme_mod('padangkita_breadcrumb_enabled', true)) {
            return false;
        }

        if (is_front_page()) {
            return false;
        }

        if (is_singular('post') && !get_theme_mod('padangkita_breadcrumb_post', true)) {
            return false;
        }

        if (is_page() && !get_theme_mod('padangkita_breadcrumb_page', true)) {
            return false;
        }

        if (is_archive() && !is_search() && !get_theme_mod('padangkita_breadcrumb_archive', true)) {
            return false;
        }

        if (is_search() && !get_theme_mod('padangkita_breadcrumb_search', true)) {
            return false;
        }

        if (is_404() && !get_theme_mod('padangkita_breadcrumb_404', true)) {
            return false;
        }

        return true;
    }

    /**
     * @return list<array{label: string, url: ?string}>
     */
    public static function items(): array
    {
        $items = [
            [
                'label' => __('Home', 'padangkita'),
                'url' => home_url('/'),
            ],
        ];

        if (is_singular('post')) {
            $categories = get_the_category();
            if (!empty($categories) && is_array($categories)) {
                $category = $categories[0];
                $ancestors = get_ancestors($category->term_id, 'category');
                if (!empty($ancestors)) {
                    $ancestors = array_reverse($ancestors);
                    foreach ($ancestors as $ancestorId) {
                        $ancestor = get_category((int) $ancestorId);
                        if ($ancestor instanceof \WP_Term) {
                            $items[] = [
                                'label' => $ancestor->name,
                                'url' => (string) get_category_link($ancestor),
                            ];
                        }
                    }
                }
                $items[] = [
                    'label' => $category->name,
                    'url' => (string) get_category_link($category),
                ];
            }
            $items[] = [
                'label' => get_the_title(),
                'url' => null,
            ];
        } elseif (is_page()) {
            $postId = (int) get_the_ID();
            $ancestors = get_post_ancestors($postId);
            if (!empty($ancestors)) {
                $ancestors = array_reverse($ancestors);
                foreach ($ancestors as $ancestorId) {
                    $items[] = [
                        'label' => get_the_title((int) $ancestorId),
                        'url' => (string) get_permalink((int) $ancestorId),
                    ];
                }
            }
            $items[] = [
                'label' => get_the_title($postId),
                'url' => null,
            ];
        } elseif (is_category()) {
            $cat = get_queried_object();
            if ($cat instanceof \WP_Term) {
                $ancestors = get_ancestors($cat->term_id, 'category');
                if (!empty($ancestors)) {
                    $ancestors = array_reverse($ancestors);
                    foreach ($ancestors as $ancestorId) {
                        $ancestor = get_category((int) $ancestorId);
                        if ($ancestor instanceof \WP_Term) {
                            $items[] = [
                                'label' => $ancestor->name,
                                'url' => (string) get_category_link($ancestor),
                            ];
                        }
                    }
                }
                $items[] = [
                    'label' => $cat->name,
                    'url' => null,
                ];
            }
        } elseif (is_tag()) {
            $items[] = [
                'label' => sprintf(__('Tag: %s', 'padangkita'), single_tag_title('', false)),
                'url' => null,
            ];
        } elseif (is_author()) {
            $author = get_queried_object();
            $name = ($author instanceof \WP_User) ? $author->display_name : '';
            $items[] = [
                'label' => sprintf(__('Author: %s', 'padangkita'), $name),
                'url' => null,
            ];
        } elseif (is_year()) {
            $items[] = [
                'label' => get_the_date('Y'),
                'url' => null,
            ];
        } elseif (is_month()) {
            $items[] = [
                'label' => get_the_date('Y'),
                'url' => (string) get_year_link((int) get_the_date('Y')),
            ];
            $items[] = [
                'label' => get_the_date('F Y'),
                'url' => null,
            ];
        } elseif (is_day()) {
            $items[] = [
                'label' => get_the_date('Y'),
                'url' => (string) get_year_link((int) get_the_date('Y')),
            ];
            $items[] = [
                'label' => get_the_date('F'),
                'url' => (string) get_month_link((int) get_the_date('Y'), (int) get_the_date('m')),
            ];
            $items[] = [
                'label' => get_the_date(),
                'url' => null,
            ];
        } elseif (is_search()) {
            $items[] = [
                'label' => sprintf(__('Search results for: “%s”', 'padangkita'), get_search_query()),
                'url' => null,
            ];
        } elseif (is_404()) {
            $items[] = [
                'label' => __('Page not found', 'padangkita'),
                'url' => null,
            ];
        } elseif (is_post_type_archive()) {
            $items[] = [
                'label' => post_type_archive_title('', false),
                'url' => null,
            ];
        } elseif (is_tax()) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $items[] = [
                    'label' => $term->name,
                    'url' => null,
                ];
            }
        } elseif (is_archive()) {
            $items[] = [
                'label' => wp_strip_all_tags(get_the_archive_title()),
                'url' => null,
            ];
        }

        return $items;
    }

    public static function render(?string $id = null): void
    {
        if (!self::isEnabled()) {
            return;
        }

        $items = self::items();
        if (count($items) < 2) {
            return;
        }
        $args = [
            'items' => $items,
            'id' => $id,
        ];
        get_template_part('template-parts/content/breadcrumb', null, $args);
    }
}
