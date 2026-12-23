<?php
/**
 * Theme setup and module bootstrap.
 */
declare(strict_types=1);

namespace PadangKita;

use PadangKita\Assets\ViteLoader;
use PadangKita\Content\CodePreview;
use PadangKita\Customizer\Customizer;
use PadangKita\Homepage\Dedupe;
use PadangKita\Performance\Performance;
use PadangKita\PWA\PWA;
use PadangKita\SEO\Seo;
use PadangKita\Setup\MenuItemOptions;
use PadangKita\Setup\Menus;
use PadangKita\Setup\Widgets;
use PadangKita\Updater\Updater;
use PadangKita\Widgets\Blocks;
use TrayDigita\WP\Stack\Source\Stack;

final class Theme
{
    private static ?self $instance = null;

    private function __construct()
    {
        add_action('after_setup_theme', [$this, 'setup']);
        add_action('after_setup_theme', [Menus::class, 'register'], 20);
        add_action('after_setup_theme', [$this, 'setupStackIntegration'], 30);
        add_action('widgets_init', [Widgets::class, 'register']);
        (new Blocks())->register();
        (new \PadangKita\Widgets\MarketsApi())->register();
        add_filter('pre_handle_404', [$this, 'handleHomepagePagination'], 10, 2);

        \PadangKita\Images\FeaturedImage::register();
        (new ViteLoader())->register();
        (new Customizer())->register();
        (new Dedupe())->register();
        (new MenuItemOptions())->register();
        (new PWA())->register();
        (new Seo())->register();
        (new Performance())->register();
        (new CodePreview())->register();
        (new Updater())->register();
    }

    public static function boot(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function setup(): void
    {
        load_theme_textdomain('padangkita', get_template_directory() . '/languages');

        add_theme_support('title-tag');
        add_theme_support('post-thumbnails');
        add_theme_support('automatic-feed-links');
        add_theme_support('responsive-embeds');
        add_theme_support('align-wide');
        add_theme_support('editor-styles');
        $editorStyles = ['style.css', 'assets/css/editor.css'];
        $manifestPath = get_theme_file_path('dist/.vite/manifest.json');
        if (is_readable($manifestPath)) {
            $manifest = json_decode((string) file_get_contents($manifestPath), true);
            if (is_array($manifest) && isset($manifest['src/css/app.css']['file']) && is_string($manifest['src/css/app.css']['file'])) {
                $editorStyles[] = 'dist/' . $manifest['src/css/app.css']['file'];
            }
        }
        add_editor_style($editorStyles);
        add_theme_support('customize-selective-refresh-widgets');
        add_theme_support('custom-logo', [
            'height' => 80,
            'width' => 260,
            'flex-height' => true,
            'flex-width' => true,
        ]);
        add_theme_support(
            'html5',
            ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']
        );

        add_image_size('padangkita-hero', 960, 640, true);
        add_image_size('padangkita-card', 640, 420, true);
        add_image_size('padangkita-thumbnail', 160, 120, true);

        $GLOBALS['content_width'] = 1280;
    }

    public function setupStackIntegration(): void
    {
        if (!class_exists(Stack::class)) {
            return;
        }

        Stack::getInstance()->getPopularPosts()->setup();
    }

    public function handleHomepagePagination($preempt, \WP_Query $query)
    {
        if ($preempt !== false || !$query->is_front_page() || !$query->is_page()) {
            return $preempt;
        }

        $page = max((int) $query->get('page'), (int) $query->get('paged'));
        if ($page < 2) {
            return $preempt;
        }
        $news = new \WP_Query([
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => (int) get_option('posts_per_page'),
            'paged' => $page,
        ]);
        if (!$news->have_posts() || $page > $news->max_num_pages) {
            return $preempt;
        }

        status_header(200);
        return true;
    }
}
