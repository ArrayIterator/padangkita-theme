<?php
/**
 * Page links widget.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

final class PagesWidget extends \WP_Widget
{
    public function __construct()
    {
        parent::__construct(
            'padangkita_pages',
            __('Padangkita: Pages', 'padangkita'),
            ['description' => __('Display a list of published site pages.', 'padangkita')]
        );
    }

    /**
     * @param array<string, mixed> $args Widget wrapper arguments.
     * @param array<string, mixed> $instance Widget settings.
     */
    public function widget($args, $instance): void
    {
        $instance = is_array($instance) ? $instance : [];
        $title = isset($instance['title']) && is_string($instance['title'])
            ? $instance['title']
            : __('Pages', 'padangkita');
        $title = apply_filters('widget_title', $title, $instance, $this->id_base);
        $pages = wp_list_pages(
            [
                'title_li' => '',
                'number' => min(20, max(1, absint($instance['count'] ?? 8))),
                'echo' => false,
            ]
        );
        if (!is_string($pages) || trim($pages) === '') {
            return;
        }
        echo $args['before_widget'] ?? '';
        if (is_string($title) && $title !== '') {
            echo ($args['before_title'] ?? '') . esc_html($title) . ($args['after_title'] ?? '');
        }
        echo '<ul class="page-widget__list">' . $pages . '</ul>';
        echo $args['after_widget'] ?? '';
    }

    /**
     * @param array<string, mixed> $instance Widget settings.
     */
    public function form($instance): void
    {
        $instance = is_array($instance) ? $instance : [];
        $title = isset($instance['title']) && is_string($instance['title'])
            ? $instance['title']
            : __('Pages', 'padangkita');
        $count = min(20, max(1, absint($instance['count'] ?? 8)));
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>">
                <?php esc_html_e('Title:', 'padangkita'); ?>
            </label>
            <input
                class="widefat"
                id="<?php echo esc_attr($this->get_field_id('title')); ?>"
                name="<?php echo esc_attr($this->get_field_name('title')); ?>"
                type="text"
                value="<?php echo esc_attr($title); ?>"
            >
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('count')); ?>">
                <?php esc_html_e('Number of pages:', 'padangkita'); ?>
            </label>
            <input
                class="tiny-text"
                id="<?php echo esc_attr($this->get_field_id('count')); ?>"
                name="<?php echo esc_attr($this->get_field_name('count')); ?>"
                type="number"
                min="1"
                max="20"
                value="<?php echo esc_attr((string) $count); ?>"
            >
        </p>
        <?php
    }

    /**
     * @param array<string, mixed> $newInstance New settings.
     * @param array<string, mixed> $oldInstance Existing settings.
     * @return array{title: string, count: int}
     */
    public function update($newInstance, $oldInstance): array
    {
        $newInstance = is_array($newInstance) ? $newInstance : [];

        return [
            'title' => sanitize_text_field((string) ($newInstance['title'] ?? __('Pages', 'padangkita'))),
            'count' => min(20, max(1, absint($newInstance['count'] ?? 8))),
        ];
    }
}
