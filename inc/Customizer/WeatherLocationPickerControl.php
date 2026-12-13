<?php
/**
 * Customizer control: Weather location picker button.
 *
 * Opens a geocoding search dialog so the admin can pick a weather
 * location without leaving the customizer or going to Google Maps.
 */
declare(strict_types=1);

namespace PadangKita\Customizer;

final class WeatherLocationPickerControl extends \WP_Customize_Control
{
    public string $lat_setting = 'padangkita_weather_lat';

    public string $lon_setting = 'padangkita_weather_lon';

    public string $label_setting = 'padangkita_weather_label';

    public function __construct($manager, $id, array $args = [])
    {
        parent::__construct($manager, $id, $args);
        $this->type = 'weather_location_picker';
        if (isset($args['lat_setting'])) {
            $this->lat_setting = (string) $args['lat_setting'];
        }
        if (isset($args['lon_setting'])) {
            $this->lon_setting = (string) $args['lon_setting'];
        }
        if (isset($args['label_setting'])) {
            $this->label_setting = (string) $args['label_setting'];
        }
    }
 
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- WordPress core method name.
    protected function render_content(): void
    {
        ?>
        <div class="padangkita-location-picker-control"
             data-customizer-location-picker
             data-lat-setting="<?php echo esc_attr($this->lat_setting); ?>"
             data-lon-setting="<?php echo esc_attr($this->lon_setting); ?>"
             data-label-setting="<?php echo esc_attr($this->label_setting); ?>"
             data-search-placeholder="<?php esc_attr_e('Search for a city or district', 'padangkita'); ?>"
             data-search-label="<?php esc_attr_e('Search', 'padangkita'); ?>"
             data-no-results="<?php esc_attr_e('No places found.', 'padangkita'); ?>"
             data-searching="<?php esc_attr_e('Searching…', 'padangkita'); ?>"
             data-error="<?php esc_attr_e('Request failed. Please try again.', 'padangkita'); ?>"
             data-or-coords="<?php esc_attr_e('or use coordinates', 'padangkita'); ?>"
             data-latitude-label="<?php esc_attr_e('Latitude', 'padangkita'); ?>"
             data-longitude-label="<?php esc_attr_e('Longitude', 'padangkita'); ?>"
             data-apply-label="<?php esc_attr_e('Apply', 'padangkita'); ?>"
             data-use-my-location="<?php esc_attr_e('Use my location', 'padangkita'); ?>"
             data-close-label="<?php esc_attr_e('Close', 'padangkita'); ?>"
             data-dialog-title="<?php esc_attr_e('Pick weather location', 'padangkita'); ?>"
             data-dialog-intro="<?php esc_attr_e('Search for a city, district or village to set the default weather location.', 'padangkita'); ?>"
        >
            <?php if ($this->description) : ?>
                <span class="description customize-control-description"><?php echo esc_html($this->description); ?></span>
            <?php endif; ?>
            <button type="button" class="button padangkita-location-picker-btn" data-location-picker-open>
                📍 <?php esc_html_e('Pick location', 'padangkita'); ?>
            </button>
            <span class="padangkita-location-picker-current" data-location-picker-current></span>
        </div>
        <?php
    }
}
