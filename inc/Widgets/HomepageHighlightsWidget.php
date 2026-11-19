<?php
/**
 * Homepage editor picks widget.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

use TrayDigita\WP\Stack\Source\Libs\Resolver\PostUtil;

final class HomepageHighlightsWidget extends AbstractStoryWidget
{
    public function __construct()
    {
        parent::__construct(
            'padangkita_homepage_highlights',
            __('Padangkita: Homepage Highlights', 'padangkita'),
            __('Display sticky news as homepage editor picks.', 'padangkita'),
            __('Editors\' Picks', 'padangkita')
        );
    }

    protected function getPosts(int $count, array $instance): array
    {
        $stickyPosts = array_values(
            array_filter(
                array_map('absint', (array) get_option('sticky_posts', []))
            )
        );
        if ($stickyPosts !== []) {
            if (class_exists(PostUtil::class)) {
                $posts = PostUtil::find(
                    [
                        'post_type' => 'post',
                        'include' => array_slice($stickyPosts, 0, $count),
                        'limit' => $count,
                    ]
                );
            } else {
                $posts = get_posts(
                    [
                        'post_type' => 'post',
                        'post_status' => 'publish',
                        'include' => array_slice($stickyPosts, 0, $count),
                        'numberposts' => $count,
                    ]
                );
            }

            return array_slice($this->sortPosts($posts, $instance), 0, $count);
        }

        if (class_exists(PostUtil::class)) {
            $posts = PostUtil::find(['post_type' => 'post', 'limit' => $count]);
        } else {
            $posts = get_posts(
                [
                    'post_type' => 'post',
                    'post_status' => 'publish',
                    'numberposts' => $count,
                ]
            );
        }

        return array_slice($this->sortPosts($posts, $instance), 0, $count);
    }
}
