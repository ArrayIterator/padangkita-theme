<?php
/**
 * Front-end performance and clean-up switches controlled from the Customizer.
 */
declare(strict_types=1);

namespace PadangKita\Performance;

final class Performance
{
    public const SETTING_PREFIX = 'padangkita_perf_';

    /**
     * Option key => [label, default].
     *
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function options(): array
    {
        return [
            'disable_texturize_content' => [__('Disable texturize on content and excerpts', 'padangkita'), false],
            'disable_texturize_title' => [__('Disable texturize on titles', 'padangkita'), false],
            'disable_texturize_all' => [
                __('Disable texturize everywhere (comments, widgets, site name)', 'padangkita'),
                false,
            ],
            'remove_jquery_migrate' => [__('Remove jQuery Migrate on the front end', 'padangkita'), true],
            'remove_query_strings' => [__('Remove version query strings from CSS and JS', 'padangkita'), false],
            'remove_generator' => [__('Remove the WordPress generator tag', 'padangkita'), true],
            'disable_emoji' => [__('Disable emoji scripts and styles', 'padangkita'), true],
            'remove_head_links' => [
                __('Remove RSD, WLW, shortlink and REST discovery links from the head', 'padangkita'),
                true,
            ],
            'disable_embeds' => [__('Disable oEmbed discovery and the embed script', 'padangkita'), true],
            'remove_block_styles' => [
                __('Remove block library and global styles CSS (classic widgets only)', 'padangkita'),
                false,
            ],
            'disable_dashicons' => [__('Remove Dashicons for visitors', 'padangkita'), false],
            'disable_heartbeat' => [__('Disable the Heartbeat script on the front end', 'padangkita'), false],
            'disable_xmlrpc' => [__('Disable XML-RPC', 'padangkita'), false],
            'disable_self_pingbacks' => [__('Disable self pingbacks', 'padangkita'), false],
            'disable_category_feed' => [__('Disable category feeds', 'padangkita'), false],
            'disable_tag_feed' => [__('Disable tag feeds', 'padangkita'), false],
            'disable_comment_feed' => [__('Disable comment feeds', 'padangkita'), false],
        ];
    }

    public static function enabled(string $key): bool
    {
        $options = self::options();
        $default = $options[$key][1] ?? false;

        return (bool) get_theme_mod(self::SETTING_PREFIX . $key, $default);
    }

    public function register(): void
    {
        add_action('init', [$this, 'apply'], 1);
        add_filter('wp_default_scripts', [$this, 'removeJqueryMigrate']);
        add_filter('wp_resource_hints', [$this, 'removeEmojiHint'], 10, 2);
        add_filter('script_loader_src', [$this, 'removeQueryString'], 15);
        add_filter('style_loader_src', [$this, 'removeQueryString'], 15);
        add_action('wp_enqueue_scripts', [$this, 'dequeueAssets'], 100);
        add_action('wp_print_styles', [$this, 'dequeueAssets'], 100);
        add_action('pre_ping', [$this, 'removeSelfPings']);
        add_action('template_redirect', [$this, 'blockDisabledFeed'], 1);
        add_filter('feed_links_extra_show_category_feed', [$this, 'showCategoryFeedLink']);
        add_filter('feed_links_extra_show_tag_feed', [$this, 'showTagFeedLink']);
        add_filter('feed_links_show_comments_feed', [$this, 'showCommentsFeedLink']);
    }

    public function blockDisabledFeed(): void
    {
        if (!is_feed() || !$this->isDisabledFeed()) {
            return;
        }
        status_header(410);
        nocache_headers();
        header('Content-Type: text/plain; charset=utf-8');
        echo esc_html__('This feed is no longer available.', 'padangkita');
        exit;
    }

    public function showCategoryFeedLink(bool $show): bool
    {
        return $show && !self::enabled('disable_category_feed');
    }

    public function showTagFeedLink(bool $show): bool
    {
        return $show && !self::enabled('disable_tag_feed');
    }

    public function showCommentsFeedLink(bool $show): bool
    {
        return $show && !self::enabled('disable_comment_feed');
    }

    private function isDisabledFeed(): bool
    {
        return (self::enabled('disable_comment_feed') && is_comment_feed())
            || (self::enabled('disable_category_feed') && is_category())
            || (self::enabled('disable_tag_feed') && is_tag());
    }

    public function apply(): void
    {
        if (self::enabled('remove_generator')) {
            remove_action('wp_head', 'wp_generator');
            add_filter('the_generator', '__return_empty_string');
        }
        if (self::enabled('disable_emoji')) {
            remove_action('wp_head', 'print_emoji_detection_script', 7);
            remove_action('wp_print_styles', 'print_emoji_styles');
            remove_filter('the_content_feed', 'wp_staticize_emoji');
            remove_filter('comment_text_rss', 'wp_staticize_emoji');
            remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
        }
        if (self::enabled('remove_head_links')) {
            remove_action('wp_head', 'wlwmanifest_link');
            remove_action('wp_head', 'rsd_link');
            remove_action('wp_head', 'wp_shortlink_wp_head');
            remove_action('wp_head', 'rest_output_link_wp_head');
            remove_action('template_redirect', 'rest_output_link_header', 11);
        }
        if (self::enabled('disable_embeds')) {
            remove_action('wp_head', 'wp_oembed_add_discovery_links');
            remove_action('wp_head', 'wp_oembed_add_host_js');
        }
        if (self::enabled('disable_xmlrpc')) {
            add_filter('xmlrpc_enabled', '__return_false');
            add_filter('wp_headers', static function (array $headers): array {
                unset($headers['X-Pingback']);

                return $headers;
            });
        }
        $this->applyTexturize();
    }

    private function applyTexturize(): void
    {
        if (self::enabled('disable_texturize_all')) {
            add_filter('run_wptexturize', '__return_false');

            return;
        }
        if (self::enabled('disable_texturize_content')) {
            foreach (['the_content', 'the_excerpt', 'widget_text_content', 'widget_block_content'] as $hook) {
                remove_filter($hook, 'wptexturize');
            }
        }
        if (self::enabled('disable_texturize_title')) {
            foreach (['the_title', 'single_post_title', 'wp_title', 'document_title_parts'] as $hook) {
                remove_filter($hook, 'wptexturize');
            }
            add_filter('document_title_parts', static function (array $parts): array {
                return array_map(
                    static fn($part) => is_string($part) ? html_entity_decode($part, ENT_QUOTES, 'UTF-8') : $part,
                    $parts
                );
            }, 20);
        }
    }

    public function removeJqueryMigrate(\WP_Scripts $scripts): void
    {
        if (is_admin() || !self::enabled('remove_jquery_migrate') || !isset($scripts->registered['jquery'])) {
            return;
        }
        $jquery = $scripts->registered['jquery'];
        if (is_array($jquery->deps)) {
            $jquery->deps = array_values(array_diff($jquery->deps, ['jquery-migrate']));
        }
    }

    public function removeQueryString(string $source): string
    {
        if (is_admin() || !self::enabled('remove_query_strings') || !str_contains($source, 'ver=')) {
            return $source;
        }

        return (string) remove_query_arg('ver', $source);
    }

    public function dequeueAssets(): void
    {
        if (is_admin()) {
            return;
        }
        if (self::enabled('remove_block_styles')) {
            $handles = ['wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles'];
            foreach ($handles as $handle) {
                wp_dequeue_style($handle);
            }
        }
        if (self::enabled('disable_dashicons') && !is_user_logged_in()) {
            wp_dequeue_style('dashicons');
        }
        if (self::enabled('disable_heartbeat')) {
            wp_deregister_script('heartbeat');
        }
        if (self::enabled('disable_embeds')) {
            wp_dequeue_script('wp-embed');
        }
    }

    /**
     * @param string[] $links
     */
    public function removeSelfPings(array &$links): void
    {
        if (!self::enabled('disable_self_pingbacks')) {
            return;
        }
        $home = home_url();
        foreach ($links as $index => $link) {
            if (str_starts_with($link, $home)) {
                unset($links[$index]);
            }
        }
    }

    /**
     * @param array<int, mixed> $urls
     * @return array<int, mixed>
     */
    public function removeEmojiHint(array $urls, string $relationType): array
    {
        if ($relationType !== 'dns-prefetch' || !self::enabled('disable_emoji')) {
            return $urls;
        }

        return array_filter(
            $urls,
            static fn($url): bool => !is_string($url) || !str_contains($url, 's.w.org')
        );
    }
}
