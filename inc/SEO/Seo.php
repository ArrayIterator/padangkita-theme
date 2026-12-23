<?php
/**
 * Meta description, Open Graph, Twitter cards and JSON-LD structured data.
 */
declare(strict_types=1);

namespace PadangKita\SEO;

use PadangKita\Images\FeaturedImage;
use WP_Post;
use WP_Query;

final class Seo
{
    private const SEO_PLUGIN_CONSTANTS = [
        'WPSEO_VERSION',
        'RANK_MATH_VERSION',
        'AIOSEO_VERSION',
        'SEOPRESS_VERSION',
        'THE_SEO_FRAMEWORK_VERSION',
    ];

    public function register(): void
    {
        add_action('pre_get_posts', [$this, 'sortBySeoScore']);
        add_action('wp_head', [$this, 'render'], 5);
        add_filter('document_title_separator', static fn(): string => '|');
    }

    public function sortBySeoScore(WP_Query $query): void
    {
        if (!is_admin() || !$query->is_main_query()
            || $query->get('orderby') !== 'rank_math_seo_score') {
            return;
        }
        $order = strtoupper((string) $query->get('order')) === 'DESC' ? 'DESC' : 'ASC';
        $query->set('meta_query', [
            'relation' => 'OR',
            'seo_score' => [
                'key' => 'rank_math_seo_score',
                'compare' => 'EXISTS',
                'type' => 'NUMERIC',
            ],
            'seo_score_missing' => [
                'key' => 'rank_math_seo_score',
                'compare' => 'NOT EXISTS',
            ],
        ]);
        $query->set('orderby', ['seo_score' => $order]);
    }

    public function render(): void
    {
        if (is_admin() || is_feed() || is_robots() || $this->hasSeoPlugin()) {
            return;
        }

        $meta = $this->meta();
        if ($meta['description'] !== '') {
            printf('<meta name="description" content="%s">' . "\n", esc_attr($meta['description']));
        }
        $og = [
            'og:locale' => get_locale(),
            'og:type' => $meta['type'],
            'og:title' => $meta['title'],
            'og:description' => $meta['description'],
            'og:url' => $meta['url'],
            'og:site_name' => get_bloginfo('name'),
            'og:image' => $meta['image'],
            'article:published_time' => $meta['published'],
            'article:modified_time' => $meta['modified'],
        ];
        foreach ($og as $property => $content) {
            if ($content !== '') {
                printf('<meta property="%s" content="%s">' . "\n", esc_attr($property), esc_attr($content));
            }
        }
        printf(
            '<meta name="twitter:card" content="%s">' . "\n",
            $meta['image'] !== '' ? 'summary_large_image' : 'summary'
        );
        foreach ($this->structuredData($meta) as $graph) {
            printf(
                '<script type="application/ld+json">%s</script>' . "\n",
                wp_json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
            );
        }
    }

    private function hasSeoPlugin(): bool
    {
        foreach (self::SEO_PLUGIN_CONSTANTS as $constant) {
            if (defined($constant)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, string>
     */
    private function meta(): array
    {
        $meta = [
            'title' => wp_get_document_title(),
            'description' => '',
            'url' => $this->currentUrl(),
            'type' => 'website',
            'image' => '',
            'published' => '',
            'modified' => '',
        ];

        $post = get_queried_object();
        if (is_singular() && $post instanceof WP_Post) {
            $meta['description'] = $this->clean(
                $post->post_excerpt !== '' ? $post->post_excerpt : strip_shortcodes($post->post_content)
            );
            $meta['type'] = $post->post_type === 'post' ? 'article' : 'website';
            $meta['image'] = $this->postImage($post);
            $meta['url'] = (string) get_permalink($post);
            if ($post->post_type === 'post') {
                $meta['published'] = (string) get_post_time(DATE_W3C, true, $post);
                $meta['modified'] = (string) get_post_modified_time(DATE_W3C, true, $post);
            }
        } elseif (is_category() || is_tag() || is_tax()) {
            $meta['description'] = $this->clean((string) term_description());
        } elseif (is_author()) {
            $meta['description'] = $this->clean((string) get_the_author_meta('description', get_queried_object_id()));
        }
        if ($meta['description'] === '' && !is_search()) {
            $meta['description'] = $this->clean((string) get_bloginfo('description'));
        }
        if ($meta['image'] === '') {
            $meta['image'] = $this->defaultImage();
        }

        return $meta;
    }

    private function currentUrl(): string
    {
        if (is_front_page() && !is_paged()) {
            return home_url('/');
        }
        $paged = max(1, (int) get_query_var('paged'));

        return (string) get_pagenum_link($paged, false);
    }

    private function clean(string $text): string
    {
        $text = html_entity_decode(wp_strip_all_tags($text, true), ENT_QUOTES, 'UTF-8');

        return trim(wp_trim_words($text, 30, '…'));
    }

    private function postImage(WP_Post $post): string
    {
        $id = FeaturedImage::id($post);
        $source = $id > 0 ? wp_get_attachment_image_url($id, 'large') : '';

        return is_string($source) ? $source : '';
    }

    private function defaultImage(): string
    {
        $custom = get_theme_mod('padangkita_default_thumbnail', '');
        if (is_string($custom) && $custom !== '') {
            return $custom;
        }

        return get_site_icon_url(512);
    }

    /**
     * @param array<string, string> $meta
     * @return list<array<string, mixed>>
     */
    private function structuredData(array $meta): array
    {
        $publisher = ['@type' => 'Organization', 'name' => get_bloginfo('name'), 'url' => home_url('/')];
        $logoId = (int) get_theme_mod('custom_logo');
        $logo = $logoId > 0 ? wp_get_attachment_image_url($logoId, 'full') : get_site_icon_url(512);
        if (is_string($logo) && $logo !== '') {
            $publisher['logo'] = ['@type' => 'ImageObject', 'url' => $logo];
        }
        $graphs = [];

        if (is_front_page()) {
            $graphs[] = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => get_bloginfo('name'),
                'url' => home_url('/'),
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => home_url('/?s={search_term_string}'),
                    'query-input' => 'required name=search_term_string',
                ],
            ];
            $graphs[] = ['@context' => 'https://schema.org'] + $publisher;
        }

        $post = get_queried_object();
        if (is_singular('post') && $post instanceof WP_Post) {
            $title = wp_strip_all_tags(get_the_title($post));
            $article = [
                '@context' => 'https://schema.org',
                '@type' => 'NewsArticle',
                'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $meta['url']],
                'headline' => mb_substr($title, 0, 110),
                'description' => $meta['description'],
                'datePublished' => $meta['published'],
                'dateModified' => $meta['modified'],
                'author' => [
                    '@type' => 'Person',
                    'name' => get_the_author_meta('display_name', (int) $post->post_author),
                    'url' => get_author_posts_url((int) $post->post_author),
                ],
                'publisher' => $publisher,
                'inLanguage' => get_bloginfo('language'),
            ];
            if ($meta['image'] !== '') {
                $article['image'] = [$meta['image']];
            }
            $graphs[] = $article;

            $items = [
                ['@type' => 'ListItem', 'position' => 1, 'name' => get_bloginfo('name'), 'item' => home_url('/')],
            ];
            $categories = get_the_category($post->ID);
            if ($categories !== []) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $categories[0]->name,
                    'item' => get_category_link($categories[0]),
                ];
            }
            $items[] = [
                '@type' => 'ListItem',
                'position' => count($items) + 1,
                'name' => $title,
                'item' => $meta['url'],
            ];
            $graphs[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
        }

        return $graphs;
    }
}
