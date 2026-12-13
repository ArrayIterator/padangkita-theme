<?php
/**
 * Base widget for lists of editorial stories.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

abstract class AbstractStoryWidget extends \WP_Widget
{
    private string $defaultTitle;

    public function __construct(string $id, string $name, string $description, string $defaultTitle)
    {
        $this->defaultTitle = $defaultTitle;
        parent::__construct($id, $name, ['description' => $description]);
    }

    /**
     * @param array<string, mixed> $args Widget wrapper arguments.
     * @param array<string, mixed> $instance Widget settings.
     */
    public function widget($args, $instance): void
    {
        $instance = is_array($instance) ? $instance : [];
        $instance['show_thumbnail'] = isset($instance['show_thumbnail']) ? !empty($instance['show_thumbnail']) : true;
        $count = min(10, max(1, absint($instance['count'] ?? 5)));
        $posts = $this->getPosts($count, $instance);
        \PadangKita\Homepage\Dedupe::mark($posts);
        if ($posts === []) {
            if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
                echo ($args['before_widget'] ?? '');
                $title = isset($instance['title']) && is_string($instance['title'])
                    ? $instance['title']
                    : $this->defaultTitle;
                if (is_string($title) && $title !== '') {
                    echo ($args['before_title'] ?? '') . esc_html($title) . ($args['after_title'] ?? '');
                }
                echo '<p class="story-widget__empty" style="padding:1rem;color:#687386;text-align:center;font-size:0.85rem;">'
                    . esc_html__('No published news found.', 'padangkita')
                    . '</p>';
                echo ($args['after_widget'] ?? '');
            }
            return;
        }

        $title = isset($instance['title']) && is_string($instance['title'])
            ? $instance['title']
            : $this->defaultTitle;
        $title = apply_filters('widget_title', $title, $instance, $this->id_base);
        echo $args['before_widget'] ?? '';
        if (is_string($title) && $title !== '') {
            echo ($args['before_title'] ?? '') . esc_html($title) . ($args['after_title'] ?? '');
        }
        StoryList::render($posts, $instance);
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
            : $this->defaultTitle;
        $count = min(10, max(1, absint($instance['count'] ?? 5)));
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
                <?php esc_html_e('Number of news items:', 'padangkita'); ?>
            </label>
            <input
                class="tiny-text"
                id="<?php echo esc_attr($this->get_field_id('count')); ?>"
                name="<?php echo esc_attr($this->get_field_name('count')); ?>"
                type="number"
                min="1"
                max="10"
                value="<?php echo esc_attr((string) $count); ?>"
            >
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('orderby')); ?>">
                <?php esc_html_e('Order news by:', 'padangkita'); ?>
            </label>
            <select
                class="widefat"
                id="<?php echo esc_attr($this->get_field_id('orderby')); ?>"
                name="<?php echo esc_attr($this->get_field_name('orderby')); ?>"
            >
                <?php foreach ($this->orderChoices() as $value => $label) : ?>
                    <option
                        value="<?php echo esc_attr($value); ?>"
                        <?php selected($instance['orderby'] ?? 'date', $value); ?>
                    >
                        <?php echo esc_html($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('order')); ?>">
                <?php esc_html_e('Direction:', 'padangkita'); ?>
            </label>
            <select
                class="widefat"
                id="<?php echo esc_attr($this->get_field_id('order')); ?>"
                name="<?php echo esc_attr($this->get_field_name('order')); ?>"
            >
                <option value="DESC" <?php selected($instance['order'] ?? 'DESC', 'DESC'); ?>>
                    <?php esc_html_e('Descending', 'padangkita'); ?>
                </option>
                <option value="ASC" <?php selected($instance['order'] ?? 'DESC', 'ASC'); ?>>
                    <?php esc_html_e('Ascending', 'padangkita'); ?>
                </option>
            </select>
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('layout')); ?>">
                <?php esc_html_e('Display style:', 'padangkita'); ?>
            </label>
            <select
                class="widefat"
                id="<?php echo esc_attr($this->get_field_id('layout')); ?>"
                name="<?php echo esc_attr($this->get_field_name('layout')); ?>"
            >
                <option value="list" <?php selected($instance['layout'] ?? 'list', 'list'); ?>>
                    <?php esc_html_e('List', 'padangkita'); ?>
                </option>
                <option value="grid" <?php selected($instance['layout'] ?? 'list', 'grid'); ?>>
                    <?php esc_html_e('Cards', 'padangkita'); ?>
                </option>
            </select>
        </p>
        <p>
            <input
                id="<?php echo esc_attr($this->get_field_id('show_thumbnail')); ?>"
                name="<?php echo esc_attr($this->get_field_name('show_thumbnail')); ?>"
                type="checkbox"
                value="1"
                <?php checked($instance['show_thumbnail'] ?? true); ?>
            >
            <label for="<?php echo esc_attr($this->get_field_id('show_thumbnail')); ?>">
                <?php esc_html_e('Display featured images', 'padangkita'); ?>
            </label>
        </p>
        <?php $this->renderSpecificForm($instance); ?>
        <?php
    }

    /**
     * @param array<string, mixed> $newInstance New settings.
     * @param array<string, mixed> $oldInstance Existing settings.
     * @return array<string, mixed>
     */
    public function update($newInstance, $oldInstance): array
    {
        $newInstance = is_array($newInstance) ? $newInstance : [];

        return array_merge(
            [
                'title' => sanitize_text_field((string) ($newInstance['title'] ?? $this->defaultTitle)),
                'count' => min(10, max(1, absint($newInstance['count'] ?? 5))),
                'orderby' => $this->sanitizeOrderBy($newInstance['orderby'] ?? 'date'),
                'order' => strtoupper((string) ($newInstance['order'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC',
                'layout' => ($newInstance['layout'] ?? 'list') === 'grid' ? 'grid' : 'list',
                'show_thumbnail' => isset($newInstance['show_thumbnail']) ? !empty($newInstance['show_thumbnail']) : true,
            ],
            $this->sanitizeSpecificInstance($newInstance)
        );
    }

    /**
     * @return array<string, string>
     */
    protected function orderChoices(): array
    {
        return [
            'date' => __('Published date', 'padangkita'),
            'modified' => __('Last modified', 'padangkita'),
            'id' => __('Post ID', 'padangkita'),
            'rand' => __('Random', 'padangkita'),
        ];
    }

    protected function sanitizeOrderBy($value): string
    {
        $value = sanitize_key((string) $value);

        return array_key_exists($value, $this->orderChoices()) ? $value : 'date';
    }

    protected function queryOrderBy($value): string
    {
        $orderby = $this->sanitizeOrderBy($value);

        return $orderby === 'id' ? 'ID' : $orderby;
    }

    /**
     * @param \WP_Post[] $posts
     * @param array<string, mixed> $instance
     * @return \WP_Post[]
     */
    protected function sortPosts(array $posts, array $instance): array
    {
        $orderby = $this->sanitizeOrderBy($instance['orderby'] ?? 'date');
        if ($orderby === 'rand') {
            shuffle($posts);
            return $posts;
        }

        $property = match ($orderby) {
            'id' => 'ID',
            'modified' => 'post_modified',
            default => 'post_date',
        };
        $ascending = strtoupper((string) ($instance['order'] ?? 'DESC')) === 'ASC';
        usort(
            $posts,
            static function (\WP_Post $first, \WP_Post $second) use ($property, $ascending): int {
                $comparison = $property === 'ID'
                    ? $first->ID <=> $second->ID
                    : strcmp((string) $first->{$property}, (string) $second->{$property});

                return $ascending ? $comparison : -$comparison;
            }
        );

        return $posts;
    }

    /**
     * @param array<string, mixed> $instance Widget settings.
     */
    protected function renderSpecificForm(array $instance): void
    {
    }

    /**
     * @param array<string, mixed> $newInstance New settings.
     * @return array<string, mixed>
     */
    protected function sanitizeSpecificInstance(array $newInstance): array
    {
        return [];
    }

    /**
     * @return \WP_Post[]
     */
    abstract protected function getPosts(int $count, array $instance): array;
}
