<?php
/**
 * Popular news widget backed by TrayDigita Stack analytics.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

use TrayDigita\WP\Stack\Source\Stack;
use WP_Post;

final class PopularPostsWidget extends AbstractStoryWidget
{
    public function __construct()
    {
        parent::__construct(
            'padangkita_popular_posts',
            __('Padangkita: Popular News', 'padangkita'),
            __('Display popular news ranked by TrayDigita Stack analytics.', 'padangkita'),
            __('Most Read', 'padangkita')
        );
    }

    protected function getPosts(int $count, array $instance): array
    {
        $posts = [];
        $excludeIds = \PadangKita\Homepage\Dedupe::excludeIds();
        if (class_exists(Stack::class)) {
            $records = Stack::getInstance()->getPopularPosts()->getPopularPosts();
            foreach ($records->getData() as $record) {
                if (!$record->valid()) {
                    continue;
                }
                $post = $record->getPost();
                $excluded = $post instanceof WP_Post && in_array($post->ID, $excludeIds, true);
                if (!$post instanceof WP_Post || $post->post_status !== 'publish' || $excluded) {
                    continue;
                }
                $posts[] = $post;
            }
            if (($instance['order'] ?? 'DESC') === 'ASC') {
                $posts = array_reverse($posts);
            }
        }

        // Fallback: If Stack analytics is not active or has not gathered enough records yet,
        // use popular posts by comment count or recent published posts.
        if ($posts === []) {
            $fallback = get_posts([
                'numberposts' => $count,
                'post_status' => 'publish',
                'orderby' => 'comment_count',
                'order' => 'DESC',
                'post__not_in' => $excludeIds,
            ]);
            if ($fallback !== []) {
                $posts = $fallback;
            }
        }
        if ($posts === []) {
            $posts = get_posts([
                'numberposts' => $count,
                'post_status' => 'publish',
                'orderby' => 'date',
                'order' => 'DESC',
                'post__not_in' => $excludeIds,
            ]);
        }

        return array_slice($posts, 0, $count);
    }

    /**
     * @return array<string, string>
     */
    protected function orderChoices(): array
    {
        return ['date' => __('Popularity (TrayDigita Stack)', 'padangkita')];
    }
}
