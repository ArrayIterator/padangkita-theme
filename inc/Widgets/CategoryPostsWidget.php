<?php
/**
 * Category stories widget.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

final class CategoryPostsWidget extends TaxonomyPostsWidget
{
    public function __construct()
    {
        parent::__construct(
            'padangkita_category_posts',
            __('Padangkita: Posts by Category or Tag', 'padangkita'),
            __('Filter news by one or more categories and tags.', 'padangkita'),
            __('Category and Tag News', 'padangkita')
        );
    }

    protected function taxonomy(): string
    {
        return 'category';
    }
}
