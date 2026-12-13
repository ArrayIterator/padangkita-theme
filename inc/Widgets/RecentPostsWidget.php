<?php
/**
 * Recent news widget.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

use TrayDigita\WP\Stack\Source\Libs\Resolver\PostUtil;

final class RecentPostsWidget extends AbstractStoryWidget
{
    public function __construct()
    {
        parent::__construct(
            'padangkita_recent_posts',
            __('Padangkita: Recent News', 'padangkita'),
            __('Display the latest published news.', 'padangkita'),
            __('Latest News', 'padangkita')
        );
    }

    protected function getPosts(int $count, array $instance): array
    {
        $orderby = $this->queryOrderBy($instance['orderby'] ?? 'date');
        $order = ($instance['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        $excludeIds = \PadangKita\Homepage\Dedupe::excludeIds();
        if ($excludeIds === [] && class_exists(PostUtil::class) && $orderby === 'date' && $order === 'DESC') {
            return PostUtil::find(['post_type' => 'post', 'limit' => $count]);
        }

        return get_posts(
            [
                'post_type' => 'post',
                'post_status' => 'publish',
                'numberposts' => $count,
                'ignore_sticky_posts' => true,
                'orderby' => $orderby,
                'order' => $order,
                'post__not_in' => $excludeIds,
            ]
        );
    }
}
