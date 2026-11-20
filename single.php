<?php
/**
 * Single article template.
 */
declare(strict_types=1);

get_header();
\PadangKita\Breadcrumb\Breadcrumb::render('breadcrumb');
?>
<div class="content-layout content-layout--article">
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
    <?php get_sidebar('single'); ?>
</div>
<?php \PadangKita\Setup\Widgets::area('single-bottom-wide'); ?>
<?php
get_footer();
