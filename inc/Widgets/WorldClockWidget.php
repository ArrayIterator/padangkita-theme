<?php
/**
 * World clock widget.
 */
declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong -- inline form markup is clearer on single lines.

namespace PadangKita\Widgets;

final class WorldClockWidget extends \WP_Widget
{
    private const DEFAULT_ZONES = "WIB|Asia/Jakarta\nWITA|Asia/Makassar\nWIT|Asia/Jayapura";

    public function __construct()
    {
        parent::__construct(
            'padangkita_world_clock',
            __('Padangkita: World Clock', 'padangkita'),
            ['description' => __('Show the current time in several time zones.', 'padangkita')]
        );
    }

    public static function layout(mixed $value): string
    {
        return in_array($value, ['list', 'grid', 'strip', 'slider'], true) ? (string) $value : 'list';
    }

    /**
     * @return array<int, array{label: string, zone: string}>
     */
    public static function parseZones(string $raw): array
    {
        $valid = timezone_identifiers_list();
        $zones = [];
        foreach (preg_split('/\R/', $raw) ?: [] as $line) {
            $parts = array_map('trim', preg_split('/[|;]/', $line) ?: []);
            if (count($parts) < 2 || $parts[0] === '' || !in_array($parts[1], $valid, true)) {
                continue;
            }
            $zones[] = ['label' => sanitize_text_field($parts[0]), 'zone' => $parts[1]];
            if (count($zones) >= 12) {
                break;
            }
        }

        return $zones;
    }

    /**
     * @param array<string, mixed> $args Widget wrapper arguments.
     * @param array<string, mixed> $instance Widget settings.
     */
    public function widget($args, $instance): void
    {
        $instance = is_array($instance) ? $instance : [];
        $rawZones = (string) ($instance['zones'] ?? self::DEFAULT_ZONES);
        $zones = self::parseZones($rawZones !== '' ? $rawZones : self::DEFAULT_ZONES);
        if ($zones === []) {
            $zones = self::parseZones(self::DEFAULT_ZONES);
        }
        $title = apply_filters(
            'widget_title',
            (string) ($instance['title'] ?? __('World Clock', 'padangkita')),
            $instance,
            $this->id_base
        );
        $seconds = !empty($instance['seconds']);
        $hour24 = !isset($instance['hour24']) || !empty($instance['hour24']);
        $separator = ($instance['separator'] ?? 'colon') === 'dot' ? '.' : ':';
        $showDate = !isset($instance['show_date']) || !empty($instance['show_date']);
        $layout = self::layout($instance['layout'] ?? 'list');
        $allowCustom = !empty($instance['allow_custom']);
        $maxCustom = min(10, max(1, absint($instance['max_custom'] ?? 5)));
        $format = ($hour24 ? 'H' : 'g') . $separator . 'i' . ($seconds ? $separator . 's' : '') . ($hour24 ? '' : ' A');

        if ($allowCustom) {
            PlacePicker::request();
        }
        echo $args['before_widget'] ?? '';
        if (is_string($title) && $title !== '') {
            echo ($args['before_title'] ?? '') . esc_html($title) . ($args['after_title'] ?? '');
        }
        ?>
        <div
            class="world-clock-widget world-clock-widget--<?php echo esc_attr($layout); ?>"
            data-world-clock-widget
            data-layout="<?php echo esc_attr($layout); ?>"
            data-custom="<?php echo $allowCustom ? 'true' : 'false'; ?>"
            data-max-custom="<?php echo esc_attr((string) $maxCustom); ?>"
            data-remove-label="<?php esc_attr_e('Remove', 'padangkita'); ?>"
        >
        <ul
            class="world-clock world-clock--<?php echo esc_attr($layout); ?>"
            data-world-clock
            data-seconds="<?php echo $seconds ? 'true' : 'false'; ?>"
            data-hour12="<?php echo $hour24 ? 'false' : 'true'; ?>"
            data-separator="<?php echo esc_attr($separator); ?>"
            data-show-date="<?php echo $showDate ? 'true' : 'false'; ?>"
        >
            <?php foreach ($zones as $zone) : ?>
                <?php $now = new \DateTimeImmutable('now', new \DateTimeZone($zone['zone'])); ?>
                <li class="world-clock__item" data-zone="<?php echo esc_attr($zone['zone']); ?>" title="<?php echo esc_attr($zone['label'] . ' (' . $zone['zone'] . ')'); ?>">
                    <span class="world-clock__label"><?php echo esc_html($zone['label']); ?></span>
                    <time class="world-clock__time" data-world-clock-time><?php echo esc_html($now->format($format)); ?></time>
                    <?php if ($showDate) : ?>
                        <span class="world-clock__date" data-world-clock-date><?php echo esc_html(wp_date('D, j M', null, new \DateTimeZone($zone['zone']))); ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($layout === 'slider' || $allowCustom) : ?>
            <div class="world-clock-widget__footer">
                <?php if ($layout === 'slider') : ?>
                    <span class="world-clock-widget__arrows">
                        <button type="button" data-world-clock-prev aria-label="<?php esc_attr_e('Previous', 'padangkita'); ?>">&lsaquo;</button>
                        <button type="button" data-world-clock-next aria-label="<?php esc_attr_e('Next', 'padangkita'); ?>">&rsaquo;</button>
                    </span>
                <?php endif; ?>
                <?php if ($allowCustom) : ?>
                    <button type="button" class="world-clock-widget__add" data-world-clock-add>+ <?php esc_html_e('Add a clock', 'padangkita'); ?></button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        </div>
        <?php
        echo $args['after_widget'] ?? '';
    }

    /**
     * @param array<string, mixed> $instance Widget settings.
     */
    public function form($instance): void
    {
        $instance = is_array($instance) ? $instance : [];
        $title = (string) ($instance['title'] ?? __('World Clock', 'padangkita'));
        $zones = (string) ($instance['zones'] ?? self::DEFAULT_ZONES);
        $layout = self::layout($instance['layout'] ?? 'list');
        $maxCustom = min(10, max(1, absint($instance['max_custom'] ?? 5)));
        $allowCustom = !empty($instance['allow_custom']);
        $separator = ($instance['separator'] ?? 'colon') === 'dot' ? 'dot' : 'colon';
        $seconds = !empty($instance['seconds']);
        $hour24 = !isset($instance['hour24']) || !empty($instance['hour24']);
        $showDate = !isset($instance['show_date']) || !empty($instance['show_date']);
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php esc_html_e('Title:', 'padangkita'); ?></label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text" value="<?php echo esc_attr($title); ?>">
        </p>
        <?php PlacePicker::field($this, 'zones', $zones, 'clock', __('Clocks', 'padangkita')); ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('layout')); ?>"><?php esc_html_e('Display:', 'padangkita'); ?></label>
            <select class="widefat" id="<?php echo esc_attr($this->get_field_id('layout')); ?>" name="<?php echo esc_attr($this->get_field_name('layout')); ?>">
                <option value="list" <?php selected($layout, 'list'); ?>><?php esc_html_e('Vertical list', 'padangkita'); ?></option>
                <option value="grid" <?php selected($layout, 'grid'); ?>><?php esc_html_e('Grid', 'padangkita'); ?></option>
                <option value="strip" <?php selected($layout, 'strip'); ?>><?php esc_html_e('Horizontal strip (full width)', 'padangkita'); ?></option>
                <option value="slider" <?php selected($layout, 'slider'); ?>><?php esc_html_e('Horizontal slider', 'padangkita'); ?></option>
            </select>
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('separator')); ?>"><?php esc_html_e('Time separator:', 'padangkita'); ?></label>
            <select class="widefat" id="<?php echo esc_attr($this->get_field_id('separator')); ?>" name="<?php echo esc_attr($this->get_field_name('separator')); ?>">
                <option value="colon" <?php selected($separator, 'colon'); ?>><?php esc_html_e('Colon (14:05)', 'padangkita'); ?></option>
                <option value="dot" <?php selected($separator, 'dot'); ?>><?php esc_html_e('Dot (14.05)', 'padangkita'); ?></option>
            </select>
        </p>
        <p>
            <input type="checkbox" id="<?php echo esc_attr($this->get_field_id('seconds')); ?>" name="<?php echo esc_attr($this->get_field_name('seconds')); ?>" value="1" <?php checked($seconds); ?>>
            <label for="<?php echo esc_attr($this->get_field_id('seconds')); ?>"><?php esc_html_e('Show seconds (ticks every second)', 'padangkita'); ?></label>
        </p>
        <p>
            <input type="checkbox" id="<?php echo esc_attr($this->get_field_id('hour24')); ?>" name="<?php echo esc_attr($this->get_field_name('hour24')); ?>" value="1" <?php checked($hour24); ?>>
            <label for="<?php echo esc_attr($this->get_field_id('hour24')); ?>"><?php esc_html_e('Use the 24-hour format', 'padangkita'); ?></label>
        </p>
        <p>
            <input type="checkbox" id="<?php echo esc_attr($this->get_field_id('show_date')); ?>" name="<?php echo esc_attr($this->get_field_name('show_date')); ?>" value="1" <?php checked($showDate); ?>>
            <label for="<?php echo esc_attr($this->get_field_id('show_date')); ?>"><?php esc_html_e('Show the day and date', 'padangkita'); ?></label>
        </p>
        <p>
            <input type="checkbox" id="<?php echo esc_attr($this->get_field_id('allow_custom')); ?>" name="<?php echo esc_attr($this->get_field_name('allow_custom')); ?>" value="1" <?php checked($allowCustom); ?>>
            <label for="<?php echo esc_attr($this->get_field_id('allow_custom')); ?>"><?php esc_html_e('Let visitors add their own clocks', 'padangkita'); ?></label>
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('max_custom')); ?>"><?php esc_html_e('Most clocks a visitor can add:', 'padangkita'); ?></label>
            <input class="tiny-text" id="<?php echo esc_attr($this->get_field_id('max_custom')); ?>" name="<?php echo esc_attr($this->get_field_name('max_custom')); ?>" type="number" min="1" max="10" value="<?php echo esc_attr((string) $maxCustom); ?>">
        </p>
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
        $lines = array_map(
            static fn(array $zone): string => $zone['label'] . '|' . $zone['zone'],
            self::parseZones((string) ($newInstance['zones'] ?? ''))
        );

        return [
            'title' => sanitize_text_field((string) ($newInstance['title'] ?? '')),
            'zones' => implode("\n", $lines),
            'layout' => self::layout($newInstance['layout'] ?? 'list'),
            'allow_custom' => !empty($newInstance['allow_custom']) ? 1 : 0,
            'max_custom' => min(10, max(1, absint($newInstance['max_custom'] ?? 5))),
            'separator' => ($newInstance['separator'] ?? 'colon') === 'dot' ? 'dot' : 'colon',
            'seconds' => !empty($newInstance['seconds']) ? 1 : 0,
            'hour24' => !empty($newInstance['hour24']) ? 1 : 0,
            'show_date' => !empty($newInstance['show_date']) ? 1 : 0,
        ];
    }
}
