<?php
/**
 * Top bar: date, clock, navigation and weather.
 */
declare(strict_types=1);

use PadangKita\Icons\Icon;

if (!get_theme_mod('padangkita_top_bar_enabled', true)) {
    return;
}

$showDate = (bool) get_theme_mod('padangkita_top_bar_date', true);
$dateFormat = trim((string) get_theme_mod('padangkita_top_bar_date_format', ''));
$dateFormat = $dateFormat !== '' ? $dateFormat : (string) get_option('date_format');
$showClock = (bool) get_theme_mod('padangkita_clock_enabled', true);
$showWeather = (bool) get_theme_mod('padangkita_weather_enabled', false);
$hasMenu = has_nav_menu('top-bar');
if (!$showDate && !$showClock && !$showWeather && !$hasMenu) {
    return;
}

$clockMode = (string) get_theme_mod('padangkita_clock_timezone', 'site');
$clockMode = in_array($clockMode, ['site', 'device', 'custom'], true) ? $clockMode : 'site';
$clockSeconds = (bool) get_theme_mod('padangkita_clock_seconds', false);
$clock24h = (bool) get_theme_mod('padangkita_clock_24h', true);
$clockZone = wp_timezone();
$clockZoneName = $clockZone->getName();
if ($clockMode === 'custom') {
    $customZone = (string) get_theme_mod('padangkita_clock_custom_timezone', 'Asia/Jakarta');
    if (in_array($customZone, timezone_identifiers_list(), true)) {
        $clockZone = new DateTimeZone($customZone);
        $clockZoneName = $customZone;
    }
}
$clockSeparator = get_theme_mod('padangkita_clock_separator', 'colon') === 'dot' ? '.' : ':';
$clockFormat = ($clock24h ? 'H' : 'g') . $clockSeparator . 'i'
    . ($clockSeconds ? $clockSeparator . 's' : '') . ($clock24h ? '' : ' A');
$clockNow = new DateTimeImmutable('now', $clockZone);
// Offset-only site zones (for example +07:00) are not valid Intl time zones, so the offset is passed instead.
$clockIsNamedZone = str_contains($clockZoneName, '/') || $clockZoneName === 'UTC';
$weatherLabel = (string) get_theme_mod('padangkita_weather_label', 'Padang');
$conditions = [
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
?>
<div class="top-bar">
    <div class="site-shell top-bar__inner">
        <div class="top-bar__info">
            <?php if ($showDate) : ?>
                <p class="top-bar__date"><?php echo esc_html(wp_date($dateFormat, null, $clockMode === 'device' ? null : $clockZone)); ?></p>
            <?php endif; ?>
            <?php if ($showClock) : ?>
                <p
                    class="top-bar__clock"
                    data-clock
                    data-mode="<?php echo esc_attr($clockMode); ?>"
                    data-zone="<?php echo esc_attr($clockIsNamedZone || $clockMode === 'custom' ? $clockZoneName : ''); ?>"
                    data-offset="<?php echo esc_attr((string) ($clockZone->getOffset($clockNow) / 60)); ?>"
                    data-seconds="<?php echo $clockSeconds ? 'true' : 'false'; ?>"
                    data-hour12="<?php echo $clock24h ? 'false' : 'true'; ?>"
                    data-separator="<?php echo esc_attr($clockSeparator); ?>"
                >
                    <?php echo Icon::render('material:schedule'); ?>
                    <time data-clock-time><?php echo esc_html($clockNow->format($clockFormat)); ?></time>
                </p>
            <?php endif; ?>
            <?php if (\PadangKita\PWA\PWA::isButtonPosition('beside-clock')) : ?>
                <?php get_template_part('template-parts/pwa/install-button', null, ['style' => 'beside-clock']); ?>
            <?php endif; ?>
        </div>
        <div class="top-bar__end">
            <?php if ($hasMenu) : ?>
                <nav aria-label="<?php esc_attr_e('Top bar navigation', 'padangkita'); ?>">
                    <?php
                    wp_nav_menu(
                        [
                            'theme_location' => 'top-bar',
                            'container' => false,
                            'fallback_cb' => false,
                            'menu_class' => 'top-bar-menu',
                        ]
                    );
                    ?>
                </nav>
            <?php endif; ?>
            <?php if ($showWeather) : ?>
                <div
                    class="top-bar__weather"
                    data-weather
                    data-lat="<?php echo esc_attr((string) get_theme_mod('padangkita_weather_lat', '-0.9471')); ?>"
                    data-lon="<?php echo esc_attr((string) get_theme_mod('padangkita_weather_lon', '100.4172')); ?>"
                    data-label="<?php echo esc_attr($weatherLabel); ?>"
                    data-unit="<?php echo esc_attr((string) get_theme_mod('padangkita_weather_unit', 'celsius')); ?>"
                    data-cache="<?php echo esc_attr((string) absint(get_theme_mod('padangkita_weather_cache', 30))); ?>"
                    data-show-condition="<?php echo get_theme_mod('padangkita_weather_condition', true) ? 'true' : 'false'; ?>"
                    data-my-label="<?php esc_attr_e('My location', 'padangkita'); ?>"
                    data-conditions="<?php echo esc_attr((string) wp_json_encode($conditions)); ?>"
                >
                    <span class="top-bar__weather-icon" data-weather-icon aria-hidden="true">
                        <?php echo Icon::render('material:wb_sunny'); ?>
                    </span>
                    <span class="top-bar__weather-text" data-weather-text aria-live="polite" title="<?php echo esc_attr($weatherLabel); ?>">
                        <?php echo esc_html($weatherLabel); ?>
                    </span>
                    <?php if (get_theme_mod('padangkita_weather_locate', true)) : ?>
                        <button
                            type="button"
                            class="top-bar__locate"
                            data-weather-open
                            aria-haspopup="dialog"
                            aria-label="<?php esc_attr_e('Change weather location', 'padangkita'); ?>"
                            title="<?php esc_attr_e('Change weather location', 'padangkita'); ?>"
                        >
                            <?php echo Icon::render('material:edit_location_alt'); ?>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if (\PadangKita\PWA\PWA::isButtonPosition('beside-weather')) : ?>
                <?php get_template_part('template-parts/pwa/install-button', null, ['style' => 'beside-weather']); ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php if ($showWeather && get_theme_mod('padangkita_weather_locate', true)) : ?>
    <dialog class="search-dialog weather-dialog" aria-label="<?php esc_attr_e('Weather location', 'padangkita'); ?>" data-weather-dialog
        data-no-results="<?php esc_attr_e('No places found.', 'padangkita'); ?>"
        data-searching="<?php esc_attr_e('Searching…', 'padangkita'); ?>"
        data-error-message="<?php esc_attr_e('Something went wrong. Please try again.', 'padangkita'); ?>"
    >
        <button class="search-dialog__backdrop" type="button" data-weather-close aria-hidden="true" tabindex="-1"></button>
        <div class="search-dialog__content weather-dialog__content">
            <button type="button" data-weather-close aria-label="<?php esc_attr_e('Close', 'padangkita'); ?>">
                <?php echo Icon::render('close'); ?>
            </button>
            <header class="weather-dialog__head">
                <span class="weather-dialog__badge" aria-hidden="true"><?php echo Icon::render('material:edit_location_alt'); ?></span>
                <div>
                    <h2 class="weather-dialog__title"><?php esc_html_e('Weather location', 'padangkita'); ?></h2>
                    <p class="weather-dialog__intro"><?php esc_html_e('Pick a place to see its current weather.', 'padangkita'); ?></p>
                </div>
            </header>
            <form class="weather-dialog__search" data-weather-search role="search">
                <?php echo Icon::render('search'); ?>
                <label class="screen-reader-text" for="weather-search-input"><?php esc_html_e('Search for a city', 'padangkita'); ?></label>
                <input id="weather-search-input" type="search" name="q" autocomplete="off" placeholder="<?php esc_attr_e('Search for a city or district', 'padangkita'); ?>">
                <button type="submit" class="weather-dialog__btn weather-dialog__btn--primary"><?php esc_html_e('Search', 'padangkita'); ?></button>
            </form>
            <ul class="weather-dialog__results" data-weather-results aria-live="polite"></ul>
            <p class="weather-dialog__divider"><?php esc_html_e('or use coordinates', 'padangkita'); ?></p>
            <form class="weather-dialog__coords" data-weather-coords>
                <label>
                    <span><?php esc_html_e('Latitude', 'padangkita'); ?></span>
                    <input type="number" name="lat" step="0.0001" min="-90" max="90" placeholder="-0.9471" required>
                </label>
                <label>
                    <span><?php esc_html_e('Longitude', 'padangkita'); ?></span>
                    <input type="number" name="lon" step="0.0001" min="-180" max="180" placeholder="100.4172" required>
                </label>
                <button type="submit" class="weather-dialog__btn"><?php esc_html_e('Apply', 'padangkita'); ?></button>
            </form>
            <div class="weather-dialog__actions">
                <button type="button" class="weather-dialog__btn" data-weather-locate>
                    <?php echo Icon::render('material:my_location'); ?>
                    <?php esc_html_e('Use my location', 'padangkita'); ?>
                </button>
                <button type="button" class="weather-dialog__btn" data-weather-reset><?php esc_html_e('Reset to default', 'padangkita'); ?></button>
            </div>
            <p class="weather-dialog__status" data-weather-status role="status"></p>
        </div>
    </dialog>
<?php endif; ?>
