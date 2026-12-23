<?php
/**
 * Author bio box.
 */
declare(strict_types=1);

$authorId = (int) get_the_author_meta('ID');
if ($authorId <= 0) {
    return;
}
$authorName = get_the_author_meta('display_name', $authorId);
$authorBio = trim((string) get_the_author_meta('description', $authorId));
$authorUrl = get_author_posts_url($authorId);
?>
<section
    class="author-box"
    aria-label="<?php esc_attr_e('About the author', 'padangkita'); ?>"
>
    <a
        class="author-box__avatar"
        href="<?php echo esc_url($authorUrl); ?>"
        rel="author"
        tabindex="-1"
        aria-hidden="true"
    >
        <?php echo get_avatar($authorId, 96, '', $authorName, ['class' => 'author-box__image']); ?>
    </a>
    <div class="author-box__body">
        <p class="author-box__label"><?php esc_html_e('About the author', 'padangkita'); ?></p>
        <h2 class="author-box__name">
            <a href="<?php echo esc_url($authorUrl); ?>" rel="author"><?php echo esc_html($authorName); ?></a>
        </h2>
        <?php if ($authorBio !== '') : ?>
            <p class="author-box__bio"><?php echo esc_html($authorBio); ?></p>
        <?php endif; ?>
        <a class="author-box__link" href="<?php echo esc_url($authorUrl); ?>" rel="author">
            <?php
            printf(
                /* translators: %s: author name */
                esc_html__('View all articles by %s', 'padangkita'),
                esc_html($authorName)
            );
            ?>
        </a>
    </div>
</section>
