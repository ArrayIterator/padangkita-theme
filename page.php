<?php
/**
 * Static page template - with sidebar.
 */
declare(strict_types=1);

get_header();
\PadangKita\Breadcrumb\Breadcrumb::render('breadcrumb');
?>
<div class="content-layout content-layout--article">
    <div class="single-content">
        <?php if (have_posts()) : ?>
            <?php while (have_posts()) : ?>
                <?php the_post(); ?>
                <?php get_template_part('template-parts/content/single-article'); ?>
                <?php if (comments_open() || get_comments_number() > 0) : ?>
                    <?php comments_template(); ?>
                <?php endif; ?>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>
    <?php get_sidebar('page'); ?>
</div>
<?php
get_footer();
