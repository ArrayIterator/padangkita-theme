<?php
/**
 * Shared markup for compact story lists.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

final class StoryList
{
    /**
     * @param \WP_Post[] $posts
     */
    public static function render(array $posts, array $settings = []): void
    {
        if ($posts === []) {
            return;
        }
        $layout = ($settings['layout'] ?? 'list') === 'grid' ? 'grid' : 'list';
        $showThumbnail = !array_key_exists('show_thumbnail', $settings) || !empty($settings['show_thumbnail']);
        $listClass = 'story-widget__list story-widget__list--' . $layout;
        if (!$showThumbnail) {
            $listClass .= ' story-widget__list--no-thumbnail';
        }
        ?>
        <ul class="<?php echo esc_attr($listClass); ?>">
            <?php foreach ($posts as $post) : ?>
                <?php if (!($post instanceof \WP_Post)) : ?>
                    <?php continue; ?>
                <?php endif; ?>
                <li class="story-widget__item">
                    <a class="story-widget__link" href="<?php echo esc_url(get_permalink($post)); ?>">
                        <?php if ($showThumbnail) : ?>
                            <span class="story-widget__image">
                                <?php
                                echo wp_kses_post(
                                    \PadangKita\Images\FeaturedImage::html(
                                        $post,
                                        'padangkita-thumbnail',
                                        ['loading' => 'lazy']
                                    )
                                );
                                ?>
                            </span>
                        <?php endif; ?>
                        <span class="story-widget__content">
                            <span class="story-widget__title"><?php echo esc_html(get_the_title($post)); ?></span>
                            <time datetime="<?php echo esc_attr(get_the_date(DATE_W3C, $post)); ?>">
                                <?php echo esc_html(get_the_date('', $post)); ?>
                            </time>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php
    }
}
