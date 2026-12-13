<?php
/**
 * Single article content.
 */
declare(strict_types=1);

$showAuthor = (bool) get_theme_mod('padangkita_single_show_author', true);
$defaultFontSize = min(24, max(8, absint(get_theme_mod('padangkita_single_font_size', 16))));
$fontSize = $defaultFontSize;
if (isset($_COOKIE['padangkita_article_font_size'])) {
    $cookieFontSize = absint(wp_unslash($_COOKIE['padangkita_article_font_size']));
    if ($cookieFontSize >= 8 && $cookieFontSize <= 24) {
        $fontSize = $cookieFontSize;
    }
}
$currentPost = get_post();
$imageId = $currentPost instanceof WP_Post ? \PadangKita\Images\FeaturedImage::id($currentPost) : 0;
$postType = sanitize_key((string) get_post_type());
$showFeaturedImage = $imageId > 0 && (bool) get_theme_mod('padangkita_single_featured_image_' . $postType, true);
$featuredImageLink = get_theme_mod('padangkita_featured_image_link', 'post');
$featuredImageLink = in_array($featuredImageLink, ['post', 'image', 'none'], true) ? $featuredImageLink : 'post';
?>
<article
    <?php post_class('single-article'); ?>
    <?php if (is_singular('post') && !current_user_can('edit_posts')) : ?>
        data-traydigita-post-id="<?php echo esc_attr((string) get_the_ID()); ?>"
    <?php endif; ?>
    style="--article-font-size: <?php echo esc_attr((string) $fontSize); ?>px"
>
    <header class="article-header page-section">
        <?php
        $articleCategories = get_the_category();
        $visibleCategories = array_slice($articleCategories, 0, 4);
        $extraCategories = array_slice($articleCategories, 4);
        ?>
        <?php if ($articleCategories !== []) : ?>
            <div class="article-categories">
                <?php foreach ($visibleCategories as $articleCategory) : ?>
                    <a href="<?php echo esc_url(get_category_link($articleCategory)); ?>" rel="category tag">
                        <?php echo esc_html($articleCategory->name); ?>
                    </a>
                <?php endforeach; ?>
                <?php if ($extraCategories !== []) : ?>
                    <details class="article-categories__more">
                        <summary aria-label="<?php esc_attr_e('Show more categories', 'padangkita'); ?>">
                            +<?php echo esc_html((string) count($extraCategories)); ?>
                        </summary>
                        <div class="article-categories__menu">
                            <?php foreach ($extraCategories as $articleCategory) : ?>
                                <a href="<?php echo esc_url(get_category_link($articleCategory)); ?>" rel="category tag">
                                    <?php echo esc_html($articleCategory->name); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <h1><?php the_title(); ?></h1>
        <?php if (has_excerpt()) : ?>
            <p class="article-deck"><?php echo esc_html(get_the_excerpt()); ?></p>
        <?php endif; ?>
        <div class="article-meta">
            <?php if ($showAuthor) : ?>
                <span>
                    <?php echo \PadangKita\Icons\Icon::render('user'); ?>
                    <?php the_author_posts_link(); ?>
                </span>
            <?php endif; ?>
            <time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>">
                <?php echo esc_html(get_the_date()); ?>
            </time>
            <span><?php echo esc_html(get_the_time()); ?></span>
        </div>
        <?php if ($showFeaturedImage && $currentPost instanceof WP_Post) : ?>
            <figure class="article-featured-image">
                <?php
                $image = \PadangKita\Images\FeaturedImage::html($currentPost, 'large', ['loading' => 'eager', 'fetchpriority' => 'high']);
                $imageUrl = wp_get_attachment_image_url($imageId, 'full');
                if ($featuredImageLink === 'post') :
                    ?>
                    <a href="<?php the_permalink(); ?>" title="<?php echo esc_attr(get_the_title()); ?>"><?php echo wp_kses_post($image); ?></a>
                <?php elseif ($featuredImageLink === 'image' && is_string($imageUrl) && $imageUrl !== '') : ?>
                    <a href="<?php echo esc_url($imageUrl); ?>" title="<?php echo esc_attr(get_the_title()); ?>"><?php echo wp_kses_post($image); ?></a>
                <?php else : ?>
                    <?php echo wp_kses_post($image); ?>
                <?php endif; ?>
                <?php if (wp_get_attachment_caption($imageId)) : ?>
                    <figcaption><?php echo esc_html(wp_get_attachment_caption($imageId)); ?></figcaption>
                <?php endif; ?>
            </figure>
        <?php endif; ?>
    </header>
    <div class="article-reading-tools" data-reading-tools data-default-size="<?php echo esc_attr((string) $defaultFontSize); ?>" data-font-size="<?php echo esc_attr((string) $fontSize); ?>">
        <span><?php esc_html_e('Text size', 'padangkita'); ?></span>
        <button type="button" data-font-size-decrease aria-label="<?php esc_attr_e('Decrease text size', 'padangkita'); ?>">
            A-
        </button>
        <output data-font-size-label aria-live="polite"><?php echo esc_html((string) $fontSize); ?>px</output>
        <button type="button" data-font-size-increase aria-label="<?php esc_attr_e('Increase text size', 'padangkita'); ?>">
            A+
        </button>
        <button type="button" data-font-size-reset><?php esc_html_e('Reset', 'padangkita'); ?></button>
    </div>
    <div class="article-content">
        <?php the_content(); ?>
        <?php
        wp_link_pages(
            [
                'before' => '<nav class="page-links">' . esc_html__('Pages:', 'padangkita'),
                'after' => '</nav>',
            ]
        );
        ?>
    </div>
    <footer class="article-footer">
        <?php the_tags('<div class="article-tags">' . \PadangKita\Icons\Icon::render('tag'), ' ', '</div>'); ?>
        <?php if (get_theme_mod('padangkita_single_show_share', true)) : ?>
            <?php
            $shareUrl = get_permalink();
            $shareTitle = get_the_title();
            ?>
            <div class="article-sharing" data-article-sharing>
                <div class="article-sharing__label">
                    <?php esc_html_e('Share this news', 'padangkita'); ?>
                </div>
                <div class="article-sharing__buttons">
                    <a
                        href="<?php echo esc_url('https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($shareUrl)); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="<?php esc_attr_e('Share on Facebook', 'padangkita'); ?>"
                    ><?php echo \PadangKita\Icons\Icon::render('facebook'); ?></a>
                    <a
                        href="<?php echo esc_url('https://twitter.com/intent/tweet?url=' . rawurlencode($shareUrl) . '&text=' . rawurlencode($shareTitle)); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="<?php esc_attr_e('Share on X', 'padangkita'); ?>"
                    ><?php echo \PadangKita\Icons\Icon::render('x'); ?></a>
                    <a
                        href="<?php echo esc_url('https://api.whatsapp.com/send?text=' . rawurlencode($shareTitle . ' ' . $shareUrl)); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="<?php esc_attr_e('Share on WhatsApp', 'padangkita'); ?>"
                    ><?php echo \PadangKita\Icons\Icon::render('whatsapp'); ?></a>
                    <a
                        href="<?php echo esc_url('mailto:?subject=' . rawurlencode($shareTitle) . '&body=' . rawurlencode($shareUrl)); ?>"
                        aria-label="<?php esc_attr_e('Share by email', 'padangkita'); ?>"
                    ><?php echo \PadangKita\Icons\Icon::render('mail'); ?></a>
                    <div class="article-sharing__copy">
                        <button
                            type="button"
                            data-share-copy
                            data-share-url="<?php echo esc_url($shareUrl); ?>"
                            data-copy-success="<?php echo esc_attr__('Link copied to clipboard.', 'padangkita'); ?>"
                            data-copy-error="<?php echo esc_attr__('The link could not be copied.', 'padangkita'); ?>"
                        >
                            <?php echo \PadangKita\Icons\Icon::render('copy'); ?>
                            <?php esc_html_e('Copy link', 'padangkita'); ?>
                        </button>
                        <span data-share-status aria-live="polite"></span>
                    </div>
                    <button type="button" data-share-native>
                        <?php echo \PadangKita\Icons\Icon::render('share'); ?>
                        <?php esc_html_e('More options', 'padangkita'); ?>
                    </button>
                    <button type="button" data-share-print>
                        <?php echo \PadangKita\Icons\Icon::render('print'); ?>
                        <?php esc_html_e('Print', 'padangkita'); ?>
                    </button>
                </div>
            </div>
        <?php endif; ?>
        <?php if (get_post_type() === 'post' && get_theme_mod('padangkita_single_show_author_bio', true)) : ?>
            <?php get_template_part('template-parts/content/author-box'); ?>
        <?php endif; ?>
    </footer>
</article>
<?php if (get_post_type() === 'post' && is_active_sidebar('single-after-article')) : ?>
    <aside class="article-after-widgets" aria-label="<?php esc_attr_e('More news', 'padangkita'); ?>">
        <?php dynamic_sidebar('single-after-article'); ?>
    </aside>
<?php elseif (get_theme_mod('padangkita_single_show_related', true) && get_post_type() === 'post') : ?>
    <?php
    $relatedPosts = \PadangKita\Widgets\RelatedQuery::get(
        get_the_ID(),
        min(6, max(1, absint(get_theme_mod('padangkita_single_related_count', 4))))
    );
    if ($relatedPosts !== []) :
        ?>
        <section class="article-related" aria-labelledby="related-news-heading">
            <h2 id="related-news-heading"><?php esc_html_e('Related news', 'padangkita'); ?></h2>
            <?php \PadangKita\Widgets\StoryList::render($relatedPosts, ['layout' => 'list', 'show_thumbnail' => true]); ?>
        </section>
    <?php endif; ?>
<?php endif; ?>
