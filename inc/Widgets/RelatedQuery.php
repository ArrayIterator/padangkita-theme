<?php
/**
 * Related news lookup: categories first, then tags, then latest posts to fill the count.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

final class RelatedQuery
{
    /**
     * @return \WP_Post[]
     */
    public static function get(int $postId, int $count, string $orderBy = 'date', string $order = 'DESC'): array
    {
        $count = max(1, $count);
        $found = [];
        $exclude = [$postId];
        $steps = [
            ['category__in' => wp_get_post_categories($postId)],
            ['tag__in' => wp_get_post_tags($postId, ['fields' => 'ids'])],
            [],
        ];

        foreach ($steps as $step) {
            $missing = $count - count($found);
            if ($missing <= 0) {
                break;
            }
            if ($step !== [] && reset($step) === []) {
                continue;
            }
            $posts = get_posts(
                $step + [
                    'post_type' => 'post',
                    'post_status' => 'publish',
                    'numberposts' => $missing,
                    'post__not_in' => $exclude,
                    'ignore_sticky_posts' => true,
                    'orderby' => $orderBy,
                    'order' => $order,
                ]
            );
            foreach ($posts as $post) {
                $found[] = $post;
                $exclude[] = $post->ID;
            }
        }

        return $found;
    }
}
