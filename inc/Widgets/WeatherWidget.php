<?php
/**
 * Multi-location weather widget rendered on the client side.
 */
declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong -- inline form markup is clearer on single lines.

namespace PadangKita\Widgets;

use PadangKita\Icons\Icon;

final class WeatherWidget extends \WP_Widget
{
    private const DEFAULT_LOCATIONS = "Padang|-0.9471|100.4172\nJakarta|-6.2088|106.8456\nMedan|3.5952|98.6722";

    public function __construct()
    {
        parent::__construct(
            'padangkita_weather',
            __('Padangkita: Weather', 'padangkita'),
            ['description' => __('Current weather for one or more places, loaded in the visitor browser.', 'padangkita')]
        );
    }

    /**
     * @return array<int, array{name: string, lat: float, lon: float}>
     */
    public static function parseLocations(string $raw): array
    {
        $locations = [];
        foreach (preg_split('/\R/', $raw) ?: [] as $line) {
            $parts = array_map('trim', preg_split('/[|;]/', $line) ?: []);
            if (count($parts) < 3 || $parts[0] === '' || !is_numeric($parts[1]) || !is_numeric($parts[2])) {
                continue;
            }
            $lat = (float) $parts[1];
            $lon = (float) $parts[2];
            if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
                continue;
            }
            $locations[] = ['name' => sanitize_text_field($parts[0]), 'lat' => round($lat, 4), 'lon' => round($lon, 4)];
            if (count($locations) >= 12) {
                break;
            }
        }

        return $locations;
    }

    public static function layout(mixed $value): string
    {
        return in_array($value, ['slider', 'carousel', 'grid', 'strip', 'list'], true) ? (string) $value : 'slider';
    }

    /**
     * @return array<string, string>
     */
    public static function conditionLabels(): array
    {
        return [
            'clear' => __('Clear', 'padangkita'),
            'night' => __('Clear night', 'padangkita'),
            'partly' => __('Partly cloudy', 'padangkita'),
            'cloudy' => __('Cloudy', 'padangkita'),
            'fog' => __('Fog', 'padangkita'),
            'drizzle' => __('Drizzle', 'padangkita'),
            'rain' => __('Rain', 'padangkita'),
            'showers' => __('Showers', 'padangkita'),
            'snow' => __('Snow', 'padangkita'),
            'storm' => __('Thunderstorm', 'padangkita'),
        ];
    }

    /**
     * @param array<string, mixed> $args Widget wrapper arguments.
     * @param array<string, mixed> $instance Widget settings.
     */
    public function widget($args, $instance): void
    {
        $instance = is_array($instance) ? $instance : [];
        $locations = self::parseLocations((string) ($instance['locations'] ?? self::DEFAULT_LOCATIONS));
        if ($locations === []) {
            return;
        }
        $title = apply_filters(
            'widget_title',
            (string) ($instance['title'] ?? __('Weather', 'padangkita')),
            $instance,
            $this->id_base
        );
        $layout = self::layout($instance['layout'] ?? 'slider');
        $preload = !isset($instance['preload']) || !empty($instance['preload']);
        $i18n = [
            'add' => __('Add a place', 'padangkita'),
            'remove' => __('Remove', 'padangkita'),
            'edit' => __('Change place', 'padangkita'),
            'error' => __('Weather is unavailable right now.', 'padangkita'),
            'loading' => __('Loading weather…', 'padangkita'),
            'previous' => __('Previous place', 'padangkita'),
            'next' => __('Next place', 'padangkita'),
        ];

        if (!empty($instance['allow_custom'])) {
            PlacePicker::request();
        }
        echo $args['before_widget'] ?? '';
        if (is_string($title) && $title !== '') {
            echo ($args['before_title'] ?? '') . esc_html($title) . ($args['after_title'] ?? '');
        }
        ?>
        <div
            class="weather-widget weather-widget--<?php echo esc_attr($layout); ?><?php echo $preload && !is_admin() ? ' is-preloading' : ''; ?>"
            data-weather-widget
            data-layout="<?php echo esc_attr($layout); ?>"
            data-unit="<?php echo ($instance['unit'] ?? 'celsius') === 'fahrenheit' ? 'fahrenheit' : 'celsius'; ?>"
            data-cache="<?php echo esc_attr((string) min(1440, max(5, absint($instance['cache'] ?? 30)))); ?>"
            data-preload="<?php echo $preload ? 'true' : 'false'; ?>"
            aria-busy="<?php echo $preload && !is_admin() ? 'true' : 'false'; ?>"
            data-interval="<?php echo esc_attr((string) min(30, max(3, absint($instance['interval'] ?? 6)))); ?>"
            data-show-condition="<?php echo !empty($instance['show_condition']) ? 'true' : 'false'; ?>"
            data-custom="<?php echo !empty($instance['allow_custom']) ? 'true' : 'false'; ?>"
            data-max-custom="<?php echo esc_attr((string) min(10, max(1, absint($instance['max_custom'] ?? 5)))); ?>"
            data-locations="<?php echo esc_attr((string) wp_json_encode($locations)); ?>"
            data-conditions="<?php echo esc_attr((string) wp_json_encode(self::conditionLabels())); ?>"
            data-i18n="<?php echo esc_attr((string) wp_json_encode($i18n)); ?>"
        >
            <div class="weather-widget__preloader" role="status" aria-live="polite">
                <span class="weather-widget__spinner" aria-hidden="true"></span>
                <span><?php esc_html_e('Loading weather…', 'padangkita'); ?></span>
            </div>
            <div class="weather-widget__track" data-weather-widget-track>
                <?php foreach ($locations as $location) : ?>
                    <article class="weather-widget__item">
                        <span class="weather-widget__icon" data-weather-widget-icon aria-hidden="true">
                            <?php echo Icon::render('material:cloud'); ?>
                        </span>
                        <span class="weather-widget__place"><?php echo esc_html($location['name']); ?></span>
                        <span class="weather-widget__temp">--°</span>
                    </article>
                <?php endforeach; ?>
            </div>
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
        $title = (string) ($instance['title'] ?? __('Weather', 'padangkita'));
        $locations = (string) ($instance['locations'] ?? self::DEFAULT_LOCATIONS);
        $unit = ($instance['unit'] ?? 'celsius') === 'fahrenheit' ? 'fahrenheit' : 'celsius';
        $layout = self::layout($instance['layout'] ?? 'slider');
        $maxCustom = min(10, max(1, absint($instance['max_custom'] ?? 5)));
        $interval = min(30, max(3, absint($instance['interval'] ?? 6)));
        $cache = min(1440, max(5, absint($instance['cache'] ?? 30)));
        $preload = !isset($instance['preload']) || !empty($instance['preload']);
        $showCondition = !isset($instance['show_condition']) || !empty($instance['show_condition']);
        $allowCustom = !isset($instance['allow_custom']) || !empty($instance['allow_custom']);
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php esc_html_e('Title:', 'padangkita'); ?></label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text" value="<?php echo esc_attr($title); ?>">
        </p>
        <?php PlacePicker::field($this, 'locations', $locations, 'weather', __('Places', 'padangkita')); ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('layout')); ?>"><?php esc_html_e('Display:', 'padangkita'); ?></label>
            <select class="widefat" id="<?php echo esc_attr($this->get_field_id('layout')); ?>" name="<?php echo esc_attr($this->get_field_name('layout')); ?>">
                <option value="slider" <?php selected($layout, 'slider'); ?>><?php esc_html_e('Slider (one place at a time)', 'padangkita'); ?></option>
                <option value="carousel" <?php selected($layout, 'carousel'); ?>><?php esc_html_e('Carousel (several cards, scrolls)', 'padangkita'); ?></option>
                <option value="grid" <?php selected($layout, 'grid'); ?>><?php esc_html_e('Grid of cards', 'padangkita'); ?></option>
                <option value="strip" <?php selected($layout, 'strip'); ?>><?php esc_html_e('Full-width strip', 'padangkita'); ?></option>
                <option value="list" <?php selected($layout, 'list'); ?>><?php esc_html_e('List (all places)', 'padangkita'); ?></option>
            </select>
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('unit')); ?>"><?php esc_html_e('Temperature unit:', 'padangkita'); ?></label>
            <select class="widefat" id="<?php echo esc_attr($this->get_field_id('unit')); ?>" name="<?php echo esc_attr($this->get_field_name('unit')); ?>">
                <option value="celsius" <?php selected($unit, 'celsius'); ?>><?php esc_html_e('Celsius (°C)', 'padangkita'); ?></option>
                <option value="fahrenheit" <?php selected($unit, 'fahrenheit'); ?>><?php esc_html_e('Fahrenheit (°F)', 'padangkita'); ?></option>
            </select>
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('interval')); ?>"><?php esc_html_e('Seconds between slides:', 'padangkita'); ?></label>
            <input class="tiny-text" id="<?php echo esc_attr($this->get_field_id('interval')); ?>" name="<?php echo esc_attr($this->get_field_name('interval')); ?>" type="number" min="3" max="30" value="<?php echo esc_attr((string) $interval); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('cache')); ?>"><?php esc_html_e('Cache in minutes (visitor browser):', 'padangkita'); ?></label>
            <input class="tiny-text" id="<?php echo esc_attr($this->get_field_id('cache')); ?>" name="<?php echo esc_attr($this->get_field_name('cache')); ?>" type="number" min="5" max="1440" value="<?php echo esc_attr((string) $cache); ?>">
        </p>
        <p>
            <input type="hidden" name="<?php echo esc_attr($this->get_field_name('preload')); ?>" value="0">
            <input type="checkbox" id="<?php echo esc_attr($this->get_field_id('preload')); ?>" name="<?php echo esc_attr($this->get_field_name('preload')); ?>" value="1" <?php checked($preload); ?>>
            <label for="<?php echo esc_attr($this->get_field_id('preload')); ?>"><?php esc_html_e('Preload weather before showing the widget', 'padangkita'); ?></label>
            <br><small><?php esc_html_e('When enabled, the widget stays hidden and shows a loader until weather for all places is ready.', 'padangkita'); ?></small>
        </p>
        <p>
            <input type="checkbox" id="<?php echo esc_attr($this->get_field_id('show_condition')); ?>" name="<?php echo esc_attr($this->get_field_name('show_condition')); ?>" value="1" <?php checked($showCondition); ?>>
            <label for="<?php echo esc_attr($this->get_field_id('show_condition')); ?>"><?php esc_html_e('Show the condition (rain, cloudy...)', 'padangkita'); ?></label>
        </p>
        <p>
            <input type="checkbox" id="<?php echo esc_attr($this->get_field_id('allow_custom')); ?>" name="<?php echo esc_attr($this->get_field_name('allow_custom')); ?>" value="1" <?php checked($allowCustom); ?>>
            <label for="<?php echo esc_attr($this->get_field_id('allow_custom')); ?>"><?php esc_html_e('Let visitors add their own places', 'padangkita'); ?></label>
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('max_custom')); ?>"><?php esc_html_e('Most places a visitor can add:', 'padangkita'); ?></label>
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
            static fn(array $place): string => $place['name'] . '|' . $place['lat'] . '|' . $place['lon'],
            self::parseLocations((string) ($newInstance['locations'] ?? ''))
        );

        return [
            'title' => sanitize_text_field((string) ($newInstance['title'] ?? '')),
            'locations' => implode("\n", $lines),
            'layout' => self::layout($newInstance['layout'] ?? 'slider'),
            'max_custom' => min(10, max(1, absint($newInstance['max_custom'] ?? 5))),
            'unit' => ($newInstance['unit'] ?? 'celsius') === 'fahrenheit' ? 'fahrenheit' : 'celsius',
            'interval' => min(30, max(3, absint($newInstance['interval'] ?? 6))),
            'cache' => min(1440, max(5, absint($newInstance['cache'] ?? 30))),
            'preload' => !isset($newInstance['preload']) || !empty($newInstance['preload']) ? 1 : 0,
            'show_condition' => !empty($newInstance['show_condition']) ? 1 : 0,
            'allow_custom' => !empty($newInstance['allow_custom']) ? 1 : 0,
        ];
    }
}
