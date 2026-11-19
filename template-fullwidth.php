<?php
/**
 * Template Name: Full Width
 * Template Post Type: page
 *
 * A page template without a sidebar – the content spans the entire width.
 */
declare(strict_types=1);

get_header();
?>
<div class="content-layout content-layout--article content-layout--no-sidebar">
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
</div>
<?php
get_footer();
