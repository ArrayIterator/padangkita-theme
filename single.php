<?php
/**
 * Single article template.
 */
declare(strict_types=1);

get_header();
$hasSidebar = is_active_sidebar('news-sidebar') || is_active_sidebar('sticky-news-sidebar');
?>
<div class="content-layout content-layout--article<?php echo $hasSidebar ? '' : ' content-layout--no-sidebar'; ?>">
    <div class="single-content">
        <?php
if (have_posts()) :
    while (have_posts()) :
        the_post();
        \PadangKita\Setup\Widgets::area('single-before-article');
        get_template_part('template-parts/content/single-article');
        if (comments_open() || get_comments_number() > 0) {
            comments_template();
        }
    endwhile;
endif;
        ?>
    </div>
    <?php get_sidebar(); ?>
</div>
<?php \PadangKita\Setup\Widgets::area('single-bottom-wide'); ?>
<?php
get_footer();
