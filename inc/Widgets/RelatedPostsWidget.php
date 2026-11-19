<?php
/**
 * Related stories widget.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

final class RelatedPostsWidget extends AbstractStoryWidget
{
    public function __construct()
    {
        parent::__construct(
            'padangkita_related_posts',
            __('Padangkita: Related News', 'padangkita'),
            __('Display news from the current article categories, then tags, then latest.', 'padangkita'),
            __('Related News', 'padangkita')
        );
    }

    protected function getPosts(int $count, array $instance): array
    {
        return RelatedQuery::get(
            get_queried_object_id(),
            $count,
            $this->queryOrderBy($instance['orderby'] ?? 'date'),
            ($instance['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC'
        );
    }
}
