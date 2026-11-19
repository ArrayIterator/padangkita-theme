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
        if (class_exists(Stack::class)) {
            $records = Stack::getInstance()->getPopularPosts()->getPopularPosts();
            foreach ($records->getData() as $record) {
                if (!$record->valid()) {
                    continue;
                }
                $post = $record->getPost();
                if (!$post instanceof WP_Post || $post->post_status !== 'publish') {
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
