<?php
/**
 * Tag stories widget.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

final class TagPostsWidget extends TaxonomyPostsWidget
{
    public function __construct()
    {
        parent::__construct(
            'padangkita_tag_posts',
            __('Padangkita: Posts by Tag or Category', 'padangkita'),
            __('Filter news by one or more tags and categories.', 'padangkita'),
            __('Tagged News', 'padangkita')
        );
    }

    protected function taxonomy(): string
    {
        return 'post_tag';
    }
}
