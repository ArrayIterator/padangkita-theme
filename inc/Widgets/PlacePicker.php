<?php
/**
 * Place search dialog for the front end and the visual place picker used in widget forms.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

use PadangKita\Icons\Icon;

// phpcs:disable Generic.Files.LineLength.TooLong -- inline markup is clearer on single lines.
final class PlacePicker
{
    private static bool $requested = false;

    /**
     * Prints the shared visitor dialog once in the footer when a widget asks for it.
     */
    public static function request(): void
    {
        if (self::$requested) {
            return;
        }
        self::$requested = true;
        add_action('wp_footer', [self::class, 'printDialog']);
    }

    public static function printDialog(): void
    {
        ?>
        <dialog
            class="search-dialog weather-dialog"
            aria-label="<?php esc_attr_e('Add a place', 'padangkita'); ?>"
            data-place-dialog
            data-title-weather="<?php esc_attr_e('Add a weather location', 'padangkita'); ?>"
            data-title-clock="<?php esc_attr_e('Add a clock', 'padangkita'); ?>"
            data-intro-weather="<?php esc_attr_e('Search for a city, district or village.', 'padangkita'); ?>"
            data-intro-clock="<?php esc_attr_e('Search for a place to show its local time.', 'padangkita'); ?>"
            data-no-results="<?php esc_attr_e('No places found.', 'padangkita'); ?>"
            data-error-message="<?php esc_attr_e('Something went wrong. Please try again.', 'padangkita'); ?>"
            data-searching="<?php esc_attr_e('Searching…', 'padangkita'); ?>"
        >
            <button class="search-dialog__backdrop" type="button" data-place-close aria-hidden="true" tabindex="-1"></button>
            <div class="search-dialog__content weather-dialog__content">
                <button type="button" data-weather-close data-place-close aria-label="<?php esc_attr_e('Close', 'padangkita'); ?>">
                    <?php echo Icon::render('close'); ?>
                </button>
                <header class="weather-dialog__head">
                    <span class="weather-dialog__badge" aria-hidden="true"><?php echo Icon::render('material:edit_location_alt'); ?></span>
                    <div>
                        <h2 class="weather-dialog__title" data-place-title></h2>
                        <p class="weather-dialog__intro" data-place-intro></p>
                    </div>
                </header>
                <form class="weather-dialog__search" data-place-search role="search">
                    <?php echo Icon::render('search'); ?>
                    <label class="screen-reader-text" for="place-search-input"><?php esc_html_e('Search for a place', 'padangkita'); ?></label>
                    <input id="place-search-input" type="search" name="q" autocomplete="off" placeholder="<?php esc_attr_e('Search for a city or district', 'padangkita'); ?>">
                    <button type="submit" class="weather-dialog__btn weather-dialog__btn--primary"><?php esc_html_e('Search', 'padangkita'); ?></button>
                </form>
                <ul class="weather-dialog__results" data-place-results aria-live="polite"></ul>
                <p class="weather-dialog__status" data-place-status role="status"></p>
            </div>
        </dialog>
        <?php
    }

    /**
     * Visual place list for widget forms. The value is stored as one "label|meta" line per place.
     *
     * @param string $mode Either "weather" (label|lat|lon) or "clock" (label|time zone).
     */
    public static function field(\WP_Widget $widget, string $field, string $value, string $mode, string $label): void
    {
        $rows = array_values(array_filter(array_map('trim', preg_split('/\R/', $value) ?: [])));
        ?>
        <div class="padangkita-place-picker" data-place-picker data-mode="<?php echo esc_attr($mode); ?>">
            <span class="padangkita-place-picker__label"><?php echo esc_html($label); ?></span>
            <input type="hidden" name="<?php echo esc_attr($widget->get_field_name($field)); ?>" value="<?php echo esc_attr($value); ?>" data-place-value>
            <ul class="padangkita-place-picker__list padangkita-items" data-place-list>
                <?php foreach ($rows as $row) : ?>
                    <li><span class="padangkita-items__text"><strong><?php echo esc_html(explode('|', $row, 2)[0]); ?></strong></span></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="button" data-place-open>
                <?php echo esc_html($mode === 'clock' ? __('+ Add clock', 'padangkita') : __('+ Add location', 'padangkita')); ?>
            </button>
        </div>
        <?php
    }
}
