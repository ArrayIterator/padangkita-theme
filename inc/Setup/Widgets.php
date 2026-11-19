<?php
/**
 * Theme widget areas.
 */
declare(strict_types=1);

namespace PadangKita\Setup;

use PadangKita\Widgets\HomepageHighlightsWidget;
use PadangKita\Widgets\CategoryPostsWidget;
use PadangKita\Widgets\PagesWidget;
use PadangKita\Widgets\PopularPostsWidget;
use PadangKita\Widgets\RecentPostsWidget;
use PadangKita\Widgets\RelatedPostsWidget;
use PadangKita\Widgets\TagPostsWidget;
use PadangKita\Widgets\WeatherWidget;
use PadangKita\Widgets\MarketsWidget;
use PadangKita\Widgets\WorldClockWidget;

final class Widgets
{
    /**
     * Prints a widget area wrapped for ad or promo placement. Nothing is printed when the area is empty.
     */
    public static function area(string $id, string $class = ''): void
    {
        if (!is_active_sidebar($id)) {
            return;
        }
        printf(
            '<aside class="widget-area-slot widget-area-slot--%1$s %2$s" aria-label="%3$s">',
            esc_attr($id),
            esc_attr($class),
            esc_attr__('Sponsored content and widgets', 'padangkita')
        );
        dynamic_sidebar($id);
        echo '</aside>';
    }

    /**
     * The page-specific area printed right under the header for the current view.
     */
    public static function contextTopArea(): string
    {
        return match (true) {
            is_front_page() => 'homepage-top',
            is_single() => 'single-before-article',
            is_search() => 'search-top',
            is_archive(), is_home() => 'archive-top',
            default => '',
        };
    }

    public static function register(): void
    {
        $areas = [
            'homepage-top' => __('Homepage: Below Header (replaces the global below-header area)', 'padangkita'),
            'homepage-highlights' => __('Homepage Highlights', 'padangkita'),
            'homepage-featured-sidebar' => __('Homepage Featured Sidebar', 'padangkita'),
            'homepage-sidebar' => __('Homepage Sidebar', 'padangkita'),
            'homepage-latest' => __('Homepage Latest News', 'padangkita'),
            'single-before-article' => __('Single Post: Below Header (replaces the global area)', 'padangkita'),
            'single-after-article' => __('Single Post: After Article (replaces related news when used)', 'padangkita'),
            'homepage-after-latest' => __('Homepage: After Latest News', 'padangkita'),
            'single-bottom-wide' => __('Single Post: Full Width Below Content and Sidebar', 'padangkita'),
            'archive-bottom-wide' => __('Archive, Blog & Search: Full Width Below List and Sidebar', 'padangkita'),
            'archive-top' => __('Archive & Blog: Above List (replaces the global below-header area)', 'padangkita'),
            'archive-bottom' => __('Archive & Blog: Below List', 'padangkita'),
            'search-top' => __('Search: Above Results (replaces the global below-header area)', 'padangkita'),
            'search-bottom' => __('Search: Below Results', 'padangkita'),
            'header-below' => __('Global: Below Header (Leaderboard)', 'padangkita'),
            'content-bottom' => __('Global: Above Footer', 'padangkita'),
            'news-sidebar' => __('News Sidebar (posts, archives, search and blog; not pages)', 'padangkita'),
            'sticky-news-sidebar' => __('Sticky News Sidebar', 'padangkita'),
            'page-sidebar' => __('Page Sidebar (static pages with sidebar template)', 'padangkita'),
            'sticky-page-sidebar' => __('Sticky Page Sidebar', 'padangkita'),
            'footer-one' => __('Footer Column One', 'padangkita'),
            'footer-two' => __('Footer Column Two', 'padangkita'),
        ];

        foreach ($areas as $id => $name) {
            register_sidebar(
                [
                    'name' => $name,
                    'id' => $id,
                    'description' => __('Widgets displayed in this theme area.', 'padangkita'),
                    'before_widget' => '<section id="%1$s" class="widget %2$s">',
                    'after_widget' => '</section>',
                    'before_title' => '<h2 class="widget-title">',
                    'after_title' => '</h2>',
                ]
            );
        }

        register_widget(RecentPostsWidget::class);
        register_widget(PagesWidget::class);
        register_widget(HomepageHighlightsWidget::class);
        register_widget(PopularPostsWidget::class);
        register_widget(RelatedPostsWidget::class);
        register_widget(CategoryPostsWidget::class);
        register_widget(TagPostsWidget::class);
        register_widget(WeatherWidget::class);
        register_widget(WorldClockWidget::class);
        register_widget(MarketsWidget::class);
    }
}
