<?php
/**
 * Featured image resolution.
 */
declare(strict_types=1);

namespace PadangKita\Images;

use TrayDigita\WP\Stack\Source\Stack;
use WP_Post;

final class FeaturedImage
{
    private const CDN_HOST = 'i0.wp.com';

    private const DIMENSIONS = [
        'padangkita-hero' => [960, 640],
        'padangkita-card' => [640, 420],
        'padangkita-thumbnail' => [160, 120],
        'large' => [1024, 683],
    ];

    public static function register(): void
    {
        add_filter('wp_resource_hints', [self::class, 'resourceHints'], 10, 2);
        add_filter('wp_get_attachment_image_src', [self::class, 'rewriteImageSource']);
        add_filter('wp_calculate_image_srcset', [self::class, 'rewriteSrcset']);
        add_filter('the_content', [self::class, 'rewriteContent'], 20);
        add_filter('wp_kses_allowed_html', [self::class, 'allowFetchPriority'], 10, 2);
    }

    /**
     * @param array<string, array<string, bool>> $tags
     * @return array<string, array<string, bool>>
     */
    public static function allowFetchPriority(array $tags, string $context): array
    {
        if ($context === 'post' && isset($tags['img'])) {
            $tags['img']['fetchpriority'] = true;
        }

        return $tags;
    }

    /**
     * @param array<int, mixed>|false $image
     * @return array<int, mixed>|false
     */
    public static function rewriteImageSource($image)
    {
        if (is_array($image) && isset($image[0]) && is_string($image[0]) && !is_admin()) {
            $image[0] = self::rewrite($image[0]);
        }

        return $image;
    }

    /**
     * @param array<int, array<string, mixed>>|false $sources
     * @return array<int, array<string, mixed>>|false
     */
    public static function rewriteSrcset($sources)
    {
        if (!is_array($sources) || is_admin()) {
            return $sources;
        }
        foreach ($sources as $width => $source) {
            if (isset($source['url']) && is_string($source['url'])) {
                $sources[$width]['url'] = self::rewrite($source['url']);
            }
        }

        return $sources;
    }

    public static function rewriteContent(string $content): string
    {
        if (is_admin() || is_feed() || !self::isCdnEnabled()) {
            return $content;
        }
        $uploads = wp_get_upload_dir();
        $base = (string) preg_replace('#^https?://#', '', $uploads['baseurl']);
        $pattern = '#https?://' . preg_quote($base, '#') . '/[^\s"\'<>]+?\.(?:jpe?g|png|gif|webp|avif)\b#i';

        return (string) preg_replace_callback(
            $pattern,
            static fn(array $match): string => self::rewrite($match[0]),
            $content
        );
    }

    public static function id(WP_Post $post): int
    {
        if (class_exists(Stack::class)) {
            $image = Stack::getInstance()->getResolver()->featureImage($post);
            return $image?->getThumbnailId() ?? 0;
        }

        return (int) get_post_thumbnail_id($post);
    }

    /**
     * Always returns an image: the featured image, the Customizer default or the bundled placeholder.
     *
     * @param array<string, string> $attributes
     */
    public static function html(WP_Post $post, string $size, array $attributes = []): string
    {
        $id = self::id($post);
        if (!isset($attributes['alt']) || trim((string) $attributes['alt']) === '') {
            $attachmentAlt = $id > 0 ? trim((string) get_post_meta($id, '_wp_attachment_image_alt', true)) : '';
            $attributes['alt'] = $attachmentAlt !== '' ? $attachmentAlt : get_the_title($post);
        }
        if ($id > 0) {
            $full = wp_get_attachment_image_src($id, 'full');
            $imageSize = $size;
            $dimensions = self::DIMENSIONS[$size] ?? null;
            $host = is_array($full) ? strtolower((string) wp_parse_url($full[0], PHP_URL_HOST)) : '';
            if ($dimensions !== null && is_array($full)
                && preg_match('/^i[0-2]\.wp\.com$/', $host) === 1
            ) {
                $crop = $size !== 'large';
                $resized = image_resize_dimensions(
                    (int) $full[1],
                    (int) $full[2],
                    $dimensions[0],
                    $dimensions[1],
                    $crop
                );
                $width = $resized !== false ? (int) $resized[4] : (int) $full[1];
                $height = $resized !== false ? (int) $resized[5] : (int) $full[2];
                if ($width > 0 && $height > 0) {
                    $source = $resized !== false
                        ? add_query_arg($crop ? 'resize' : 'fit', $width . ',' . $height, $full[0])
                        : $full[0];
                    $attributes['src'] = $source;
                    $attributes['width'] = (string) $width;
                    $attributes['height'] = (string) $height;
                    $attributes['srcset'] = $source . ' ' . $width . 'w';
                }
            } else {
                $imageSize = self::availableSize($id, $size);
            }
            $image = wp_get_attachment_image($id, $imageSize, false, $attributes);
            if ($image !== '') {
                return self::rewrite($image);
            }
        }

        return self::fallback($size, $attributes);
    }

    private static function availableSize(int $id, string $size): string
    {
        $dimensions = self::DIMENSIONS[$size] ?? null;
        $metadata = wp_get_attachment_metadata($id);
        if ($dimensions === null || !is_array($metadata)
            || !isset($metadata['sizes']) || !is_array($metadata['sizes'])
        ) {
            return $size;
        }
        if (isset($metadata['sizes'][$size])) {
            return $size;
        }

        $best = $size;
        $bestWidth = 0;
        foreach ($metadata['sizes'] as $name => $image) {
            if (!is_string($name) || !is_array($image) || empty($image['file'])) {
                continue;
            }
            $width = (int) ($image['width'] ?? 0);
            if ($width <= 0) {
                continue;
            }
            if ($bestWidth === 0
                || ($bestWidth < $dimensions[0] && $width > $bestWidth)
                || ($width >= $dimensions[0] && $bestWidth >= $dimensions[0] && $width < $bestWidth)
            ) {
                $best = $name;
                $bestWidth = $width;
            }
        }

        return $best;
    }

    /**
     * @param array<string, string> $attributes
     */
    public static function fallback(string $size, array $attributes = []): string
    {
        [$width, $height] = self::DIMENSIONS[$size] ?? self::DIMENSIONS['padangkita-card'];
        $custom = get_theme_mod('padangkita_default_thumbnail', '');
        $source = is_string($custom) && $custom !== ''
            ? self::rewrite($custom)
            : get_theme_file_uri('assets/images/placeholder.svg');
        $attributes = array_merge(
            ['alt' => get_bloginfo('name'), 'class' => 'is-placeholder', 'loading' => 'lazy', 'decoding' => 'async'],
            $attributes
        );
        $html = sprintf('<img src="%s" width="%d" height="%d"', esc_url($source), $width, $height);
        foreach ($attributes as $name => $value) {
            $html .= sprintf(' %s="%s"', esc_attr($name), esc_attr($value));
        }

        return $html . '>';
    }

    public static function isCdnEnabled(): bool
    {
        if (!get_theme_mod('padangkita_image_cdn', false)) {
            return false;
        }
        $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);

        return str_contains($host, '.')
            && filter_var($host, FILTER_VALIDATE_IP) === false
            && preg_match('/\.(local|test|localhost|invalid|example)$/', $host) !== 1;
    }

    /**
     * Rewrites upload URLs found in a URL or HTML fragment to the image CDN.
     */
    public static function rewrite(string $subject): string
    {
        if (!self::isCdnEnabled()) {
            return $subject;
        }
        $uploads = wp_get_upload_dir();
        $base = (string) preg_replace('#^https?://#', '', $uploads['baseurl']);
        $pattern = '#https?://' . preg_quote($base, '#') . '#';

        return (string) preg_replace($pattern, 'https://' . self::CDN_HOST . '/' . $base, $subject);
    }

    /**
     * @param array<int, mixed> $urls
     * @return array<int, mixed>
     */
    public static function resourceHints(array $urls, string $relationType): array
    {
        if ($relationType === 'dns-prefetch' && self::isCdnEnabled()) {
            $urls[] = '//' . self::CDN_HOST;
        }
        if ($relationType === 'preconnect' && self::isCdnEnabled()) {
            $urls[] = ['href' => 'https://' . self::CDN_HOST, 'crossorigin'];
        }

        return $urls;
    }
}
