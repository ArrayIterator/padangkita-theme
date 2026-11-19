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
        $layout = in_array($settings['layout'] ?? 'list', ['grid', 'slider', 'list'], true) ? (string) $settings['layout'] : 'list';
        $showThumbnail = !array_key_exists('show_thumbnail', $settings) || !empty($settings['show_thumbnail']);
        $listClass = 'story-widget__list story-widget__list--' . $layout;
        if (!$showThumbnail) {
            $listClass .= ' story-widget__list--no-thumbnail';
        }
        $listAttr = isset($settings['track_attr']) && is_string($settings['track_attr']) && $settings['track_attr'] !== ''
            ? ' ' . esc_attr($settings['track_attr'])
            : '';
        ?>
        <ul class="<?php echo esc_attr($listClass); ?>"<?php echo $listAttr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
            <?php foreach ($posts as $post) : ?>
                <?php if (!($post instanceof \WP_Post)) : ?>
                    <?php continue; ?>
                <?php endif; ?>
                <?php $postTitle = (string) get_the_title($post); ?>
                <li class="story-widget__item">
                    <a class="story-widget__link" href="<?php echo esc_url(get_permalink($post)); ?>" title="<?php echo esc_attr($postTitle); ?>">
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
                            <span class="story-widget__title" title="<?php echo esc_attr($postTitle); ?>"><?php echo esc_html($postTitle); ?></span>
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
