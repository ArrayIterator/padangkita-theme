<?php
/**
 * Theme Customizer settings.
 */
declare(strict_types=1);

namespace PadangKita\Customizer;

final class Customizer
{
    public const FACEBOOK_LOCALES = [
        'id_ID' => 'Bahasa Indonesia',
        'en_US' => 'English (US)',
        'en_GB' => 'English (UK)',
        'ms_MY' => 'Bahasa Melayu',
        'jv_ID' => 'Basa Jawa',
        'ar_AR' => 'العربية',
        'zh_CN' => '中文(简体)',
        'zh_TW' => '中文(台灣)',
        'ja_JP' => '日本語',
        'ko_KR' => '한국어',
        'hi_IN' => 'हिन्दी',
        'th_TH' => 'ไทย',
        'vi_VN' => 'Tiếng Việt',
        'tl_PH' => 'Filipino',
        'es_LA' => 'Español',
        'es_ES' => 'Español (España)',
        'fr_FR' => 'Français',
        'de_DE' => 'Deutsch',
        'it_IT' => 'Italiano',
        'pt_BR' => 'Português (Brasil)',
        'pt_PT' => 'Português (Portugal)',
        'nl_NL' => 'Nederlands',
        'ru_RU' => 'Русский',
        'tr_TR' => 'Türkçe',
        'pl_PL' => 'Polski',
        'sv_SE' => 'Svenska',
    ];

    private const PALETTE = [
        'primary-color' => ['Primary', '#052962'],
        'primary-dark' => ['Primary Dark', '#031D46'],
        'primary-light' => ['Primary Light', '#1B4A88'],
        'secondary-color' => ['Secondary', '#C62828'],
        'accent-color' => ['Accent', '#F4B942'],
        'text-color' => ['Text', '#202B3C'],
        'muted-color' => ['Muted Text', '#5A6577'],
        'background-color' => ['Background', '#FFFFFF'],
        'surface-color' => ['Surface', '#F4F6F9'],
        'border-color' => ['Border', '#DCE2EA'],
        'success-color' => ['Success', '#218739'],
        'warning-color' => ['Warning', '#C77D11'],
        'error-color' => ['Error', '#B42318'],
    ];

    private const FONT_FAMILIES = [
        'system' => 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
        'arial' => 'Arial, Helvetica, sans-serif',
        'georgia' => 'Georgia, "Times New Roman", serif',
        'trebuchet' => '"Trebuchet MS", "Segoe UI", sans-serif',
        'verdana' => 'Verdana, Geneva, sans-serif',
        'palatino' => '"Palatino Linotype", "Book Antiqua", Palatino, serif',
    ];

    /** @var array<string, mixed> */
    private array $defaults = [];

    public function register(): void
    {
        add_action('customize_register', [$this, 'registerSettings']);
        add_action('wp_enqueue_scripts', [$this, 'addPaletteStyles'], 20);
        add_action('customize_controls_enqueue_scripts', [$this, 'addControlData'], 30);
        add_filter('get_custom_logo', [$this, 'filterCustomLogo']);
    }

    public function filterCustomLogo(string $html): string
    {
        if ((bool) get_theme_mod('padangkita_logo_invert_dark', false)) {
            return (string) preg_replace('/(<img.+)\bcustom-logo\b/', '$1is-inverted custom-logo', $html, 1);
        }

        return $html;
    }

    public function registerSettings(\WP_Customize_Manager $customize): void
    {
        $customize->add_panel(
            'padangkita_theme_options',
            [
                'title' => __('Padangkita Theme Options', 'padangkita'),
                'priority' => 30,
            ]
        );

        $sections = [
            'padangkita_colors' => __('Color Palette', 'padangkita'),
            'padangkita_typography' => __('Typography', 'padangkita'),
            'padangkita_header' => __('Header & Breaking News', 'padangkita'),
            'padangkita_homepage' => __('Homepage Layout', 'padangkita'),
            'padangkita_single' => __('Single Post', 'padangkita'),
            'padangkita_comments' => __('Comments', 'padangkita'),
            'padangkita_accessibility' => __('Appearance & Accessibility', 'padangkita'),
            'padangkita_media' => __('Images & Performance', 'padangkita'),
            'padangkita_advanced' => __('Advanced Performance & Cleanup', 'padangkita'),
            'padangkita_breadcrumb' => __('Breadcrumbs', 'padangkita'),
            'padangkita_footer' => __('Footer', 'padangkita'),
            'padangkita_pwa' => __('Progressive Web App', 'padangkita'),
        ];
        foreach ($sections as $id => $title) {
            $customize->add_section(
                $id,
                ['title' => $title, 'panel' => 'padangkita_theme_options']
            );
        }

        $this->addSetting(
            $customize,
            'padangkita_logo_invert_dark',
            __('Invert logo colors in dark mode', 'padangkita'),
            'checkbox',
            false,
            'title_tagline',
            'wp_validate_boolean',
            ['description' => __('Applies a CSS invert filter to the site logo when dark mode is active.', 'padangkita')],
            'postMessage'
        );

        $this->addSetting(
            $customize,
            'padangkita_show_site_description',
            __('Show site description', 'padangkita'),
            'checkbox',
            true,
            'title_tagline',
            'wp_validate_boolean',
            ['description' => __('Shows the tagline under the site logo or title in the header.', 'padangkita')],
            'postMessage'
        );

        $this->addSetting(
            $customize,
            'padangkita_typo_single_title',
            __('Post and page title size (pixels)', 'padangkita'),
            'number',
            40,
            'padangkita_typography',
            [$this, 'sanitizeTitleSize'],
            ['input_attrs' => ['min' => 24, 'max' => 72, 'step' => 1]]
        );
        $this->addSetting(
            $customize,
            'padangkita_typo_card_title',
            __('Article title size in lists (pixels)', 'padangkita'),
            'number',
            20,
            'padangkita_typography',
            [$this, 'sanitizeCardTitleSize'],
            ['input_attrs' => ['min' => 14, 'max' => 32, 'step' => 1]]
        );
        $this->addSetting(
            $customize,
            'padangkita_typo_excerpt',
            __('Excerpt size in archives and search (pixels)', 'padangkita'),
            'number',
            14,
            'padangkita_typography',
            [$this, 'sanitizeExcerptSize'],
            ['input_attrs' => ['min' => 12, 'max' => 20, 'step' => 1]]
        );
        $this->addPartials($customize);
        $this->addSetting(
            $customize,
            'padangkita_font_family',
            __('Site font family', 'padangkita'),
            'select',
            'system',
            'padangkita_typography',
            [$this, 'sanitizeFontFamily'],
            [
                'choices' => [
                    'system' => __('System UI (recommended)', 'padangkita'),
                    'arial' => __('Arial', 'padangkita'),
                    'georgia' => __('Georgia (editorial serif)', 'padangkita'),
                    'trebuchet' => __('Trebuchet MS', 'padangkita'),
                    'verdana' => __('Verdana', 'padangkita'),
                    'palatino' => __('Palatino (editorial serif)', 'padangkita'),
                ],
            ],
            'postMessage'
        );

        foreach (self::PALETTE as $key => [$label, $default]) {
            $setting = 'padangkita_palette_' . $key;
            $this->defaults[$setting] = $default;
            $customize->add_setting(
                $setting,
                [
                    'default' => $default,
                    'transport' => 'postMessage',
                    'sanitize_callback' => 'sanitize_hex_color',
                ]
            );
            $customize->add_control(
                new \WP_Customize_Color_Control(
                    $customize,
                    $setting,
                    [
                        'label' => $label,
                        'section' => 'padangkita_colors',
                    ]
                )
            );
        }

        $this->addSetting(
            $customize,
            'padangkita_breaking_news_enabled',
            __('Show breaking news ticker', 'padangkita'),
            'checkbox',
            true,
            'padangkita_header',
            'wp_validate_boolean',
            [],
            'postMessage'
        );
        $this->addSetting(
            $customize,
            'padangkita_breaking_source',
            __('Breaking news posts', 'padangkita'),
            'select',
            'latest',
            'padangkita_header',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'latest' => __('Latest posts', 'padangkita'),
                    'category' => __('Selected categories', 'padangkita'),
                    'tag' => __('Selected tags', 'padangkita'),
                ],
            ]
        );
        $this->addTermSetting(
            $customize,
            'padangkita_breaking_category_ids',
            __('Ticker categories', 'padangkita'),
            'category',
            'padangkita_header'
        );
        $this->addTermSetting(
            $customize,
            'padangkita_breaking_tag_ids',
            __('Ticker tags', 'padangkita'),
            'post_tag',
            'padangkita_header'
        );
        $this->addSetting(
            $customize,
            'padangkita_breaking_speed',
            __('Seconds between breaking news headlines', 'padangkita'),
            'number',
            5,
            'padangkita_header',
            [$this, 'sanitizeTickerSpeed'],
            ['input_attrs' => ['min' => 2, 'max' => 120, 'step' => 1]]
        );
        $this->addSetting(
            $customize,
            'padangkita_top_bar_enabled',
            __('Show the top bar', 'padangkita'),
            'checkbox',
            true,
            'padangkita_header',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_top_bar_date',
            __('Show today\'s date in the top bar', 'padangkita'),
            'checkbox',
            true,
            'padangkita_header',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_top_bar_date_format',
            __('Date format (PHP format, empty uses the site format)', 'padangkita'),
            'text',
            '',
            'padangkita_header',
            'sanitize_text_field',
            ['input_attrs' => ['placeholder' => 'l, j F Y']]
        );
        $this->addSetting(
            $customize,
            'padangkita_clock_enabled',
            __('Show a live clock in the top bar', 'padangkita'),
            'checkbox',
            true,
            'padangkita_header',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_clock_timezone',
            __('Clock time zone', 'padangkita'),
            'select',
            'site',
            'padangkita_header',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'site' => __('Site time zone (Settings > General)', 'padangkita'),
                    'device' => __('Visitor device time', 'padangkita'),
                    'custom' => __('Custom time zone', 'padangkita'),
                ],
            ]
        );
        $this->addSearchSelect(
            $customize,
            'padangkita_clock_custom_timezone',
            __('Custom time zone', 'padangkita'),
            'Asia/Jakarta',
            'padangkita_header',
            $this->timezoneChoices(),
            static fn($value): string => in_array((string) $value, timezone_identifiers_list(), true)
                ? (string) $value
                : 'Asia/Jakarta'
        );
        $this->addSetting(
            $customize,
            'padangkita_clock_seconds',
            __('Show seconds and tick every second', 'padangkita'),
            'checkbox',
            false,
            'padangkita_header',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_clock_separator',
            __('Time separator', 'padangkita'),
            'select',
            'colon',
            'padangkita_header',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'colon' => __('Colon (14:05:30)', 'padangkita'),
                    'dot' => __('Dot (14.05.30)', 'padangkita'),
                ],
            ]
        );
        $this->addSetting(
            $customize,
            'padangkita_clock_24h',
            __('Use the 24-hour format', 'padangkita'),
            'checkbox',
            true,
            'padangkita_header',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_weather_enabled',
            __('Show weather in the top bar', 'padangkita'),
            'checkbox',
            false,
            'padangkita_header',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_weather_label',
            __('Default location name', 'padangkita'),
            'text',
            'Padang',
            'padangkita_header',
            'sanitize_text_field'
        );
        $this->addSetting(
            $customize,
            'padangkita_weather_lat',
            __('Default latitude', 'padangkita'),
            'text',
            '-0.9471',
            'padangkita_header',
            static fn($value): string => (string) min(90, max(-90, round((float) $value, 4)))
        );
        $this->addSetting(
            $customize,
            'padangkita_weather_lon',
            __('Default longitude', 'padangkita'),
            'text',
            '100.4172',
            'padangkita_header',
            static fn($value): string => (string) min(180, max(-180, round((float) $value, 4)))
        );
        $customize->add_control(
            new WeatherLocationPickerControl(
                $customize,
                'padangkita_weather_location_picker',
                [
                    'label' => __('Pick location', 'padangkita'),
                    'description' => __('Search for a city or use coordinates instead of entering them manually.', 'padangkita'),
                    'section' => 'padangkita_header',
                    'settings' => [],
                    'lat_setting' => 'padangkita_weather_lat',
                    'lon_setting' => 'padangkita_weather_lon',
                    'label_setting' => 'padangkita_weather_label',
                ]
            )
        );
        $this->addSetting(
            $customize,
            'padangkita_weather_unit',
            __('Temperature unit', 'padangkita'),
            'select',
            'celsius',
            'padangkita_header',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'celsius' => __('Celsius (°C)', 'padangkita'),
                    'fahrenheit' => __('Fahrenheit (°F)', 'padangkita'),
                ],
            ]
        );
        $this->addSetting(
            $customize,
            'padangkita_weather_condition',
            __('Show the condition (clear, cloudy, drizzle, rain...)', 'padangkita'),
            'checkbox',
            true,
            'padangkita_header',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_weather_locate',
            __('Let visitors change the weather location (search, coordinates, my location)', 'padangkita'),
            'checkbox',
            true,
            'padangkita_header',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_weather_cache',
            __('Weather cache in minutes (per location, in the visitor browser)', 'padangkita'),
            'number',
            30,
            'padangkita_header',
            static fn($value): int => min(1440, max(5, absint($value))),
            ['input_attrs' => ['min' => 5, 'max' => 1440, 'step' => 5]]
        );
        $this->addSetting(
            $customize,
            'padangkita_sticky_header',
            __('Enable sticky header', 'padangkita'),
            'checkbox',
            true,
            'padangkita_header',
            'wp_validate_boolean',
            [],
            'postMessage'
        );
        /* Section: Homepage Settings */

        // 1. Featured News Area (Top stories, Slider & Grid)
        $this->addSetting(
            $customize,
            'padangkita_homepage_feature_enabled',
            __('Show the featured top news area', 'padangkita'),
            'checkbox',
            true,
            'padangkita_homepage',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_dedupe_latest',
            __('Dedupe Latest News on the homepage', 'padangkita'),
            'checkbox',
            true,
            'padangkita_homepage',
            'wp_validate_boolean',
            [
                'description' => __(
                    'Keeps homepage sections from repeating the featured lead and latest-news stories.',
                    'padangkita'
                ),
            ]
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_feature_title',
            __('Featured area title', 'padangkita'),
            'text',
            __('Top News', 'padangkita'),
            'padangkita_homepage',
            'sanitize_text_field'
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_feature_eyebrow',
            __('Featured area subtitle', 'padangkita'),
            'text',
            __('The latest from Padangkita', 'padangkita'),
            'padangkita_homepage',
            'sanitize_text_field'
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_feature_mode',
            __('Featured news presentation', 'padangkita'),
            'select',
            'latest',
            'padangkita_homepage',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'latest' => __('Latest news grid', 'padangkita'),
                    'slider' => __('Featured news slider', 'padangkita'),
                ],
            ]
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_feature_title_clamp',
            __('Top stories title max lines (clamp)', 'padangkita'),
            'number',
            3,
            'padangkita_homepage',
            static fn($value): int => min(6, max(1, absint($value))),
            ['input_attrs' => ['min' => 1, 'max' => 6, 'step' => 1]]
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_feature_count',
            __('Number of featured news', 'padangkita'),
            'number',
            4,
            'padangkita_homepage',
            'absint',
            ['input_attrs' => ['min' => 2, 'max' => 8]]
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_feature_source',
            __('Featured news source', 'padangkita'),
            'select',
            'latest',
            'padangkita_homepage',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'latest' => __('Latest posts', 'padangkita'),
                    'category' => __('Selected categories', 'padangkita'),
                ],
            ]
        );
        $this->addTermSetting(
            $customize,
            'padangkita_homepage_feature_category',
            __('Featured categories', 'padangkita'),
            'category',
            'padangkita_homepage'
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_feature_sidebar_title',
            __('Featured sidebar title', 'padangkita'),
            'text',
            __('More to read', 'padangkita'),
            'padangkita_homepage',
            'sanitize_text_field'
        );

        // 2. Homepage Highlights (Editors' Picks)
        $this->addSetting(
            $customize,
            'padangkita_homepage_highlights_enabled',
            __('Show homepage highlights (Editors\' Picks)', 'padangkita'),
            'checkbox',
            true,
            'padangkita_homepage',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_highlights_title',
            __('Homepage highlights title', 'padangkita'),
            'text',
            __('Editors\' Picks', 'padangkita'),
            'padangkita_homepage',
            'sanitize_text_field'
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_highlights_layout',
            __('Highlights display style', 'padangkita'),
            'select',
            'grid',
            'padangkita_homepage',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'grid' => __('Grid (Cards)', 'padangkita'),
                    'slider' => __('Horizontal Slider', 'padangkita'),
                ],
            ]
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_highlights_count',
            __('Number of highlight stories', 'padangkita'),
            'number',
            3,
            'padangkita_homepage',
            'absint',
            ['input_attrs' => ['min' => 1, 'max' => 9]]
        );
        $this->addTermSetting(
            $customize,
            'padangkita_homepage_highlights_categories',
            __('Highlights categories', 'padangkita'),
            'category',
            'padangkita_homepage',
            __('Select one or more categories for homepage highlights.', 'padangkita')
        );
        $this->addTermSetting(
            $customize,
            'padangkita_homepage_highlights_tags',
            __('Highlights tags', 'padangkita'),
            'post_tag',
            'padangkita_homepage',
            __('Select one or more tags for homepage highlights.', 'padangkita')
        );

        // 3. Latest News & Article Layouts
        $this->addSetting(
            $customize,
            'padangkita_homepage_latest_title',
            __('Latest news section title', 'padangkita'),
            'text',
            __('Latest News', 'padangkita'),
            'padangkita_homepage',
            'sanitize_text_field'
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_latest_eyebrow',
            __('Latest news subtitle', 'padangkita'),
            'text',
            __('More from the newsroom', 'padangkita'),
            'padangkita_homepage',
            'sanitize_text_field'
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_layout',
            __('Homepage article layout', 'padangkita'),
            'select',
            'grid',
            'padangkita_homepage',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'grid' => __('Cards', 'padangkita'),
                    'list' => __('List', 'padangkita'),
                ],
            ]
        );
        $this->addSetting(
            $customize,
            'padangkita_archive_layout',
            __('Archive and search article layout', 'padangkita'),
            'select',
            'grid',
            'padangkita_homepage',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'grid' => __('Cards', 'padangkita'),
                    'list' => __('List', 'padangkita'),
                ],
            ]
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_category_blocks_enabled',
            __('Show homepage category sections', 'padangkita'),
            'checkbox',
            true,
            'padangkita_homepage',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_homepage_category_count',
            __('Homepage news items per category', 'padangkita'),
            'number',
            4,
            'padangkita_homepage',
            'absint',
            ['input_attrs' => ['min' => 1, 'max' => 6]]
        );
        $this->addSetting(
            $customize,
            'padangkita_enable_layout_switcher',
            __('Let readers switch between card and list layouts', 'padangkita'),
            'checkbox',
            true,
            'padangkita_accessibility',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_sidebar_position',
            __('Article sidebar position', 'padangkita'),
            'select',
            'normal',
            'padangkita_accessibility',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'normal' => __('Normal', 'padangkita'),
                    'sticky' => __('Sticky while scrolling', 'padangkita'),
                ],
            ]
        );
        $this->addSetting(
            $customize,
            'padangkita_single_show_author',
            __('Show author on articles', 'padangkita'),
            'checkbox',
            true,
            'padangkita_single',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_single_show_author_bio',
            __('Show author bio box on articles', 'padangkita'),
            'checkbox',
            true,
            'padangkita_single',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_single_font_size',
            __('Article text size (pixels)', 'padangkita'),
            'number',
            16,
            'padangkita_single',
            [$this, 'sanitizeFontSize'],
            ['input_attrs' => ['min' => 8, 'max' => 24, 'step' => 1]]
        );
        $this->addSetting(
            $customize,
            'padangkita_single_show_related',
            __('Show related news', 'padangkita'),
            'checkbox',
            true,
            'padangkita_single',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_single_related_count',
            __('Number of related news items', 'padangkita'),
            'number',
            4,
            'padangkita_single',
            'absint',
            ['input_attrs' => ['min' => 1, 'max' => 6]]
        );
        $this->addSetting(
            $customize,
            'padangkita_content_padding_top',
            __('Space above the main content (rem)', 'padangkita'),
            'number',
            1,
            'padangkita_homepage',
            [$this, 'sanitizeContentPadding'],
            ['input_attrs' => ['min' => 0, 'max' => 6, 'step' => 0.25]]
        );
        $this->addSetting(
            $customize,
            'padangkita_mobile_menu_side',
            __('Mobile menu slides from', 'padangkita'),
            'select',
            'start',
            'padangkita_header',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'start' => __('Start (left in LTR, right in RTL)', 'padangkita'),
                    'end' => __('End (right in LTR, left in RTL)', 'padangkita'),
                ],
            ]
        );
        $this->addSetting(
            $customize,
            'padangkita_comments_disabled',
            __('Totally disable comments', 'padangkita'),
            'checkbox',
            false,
            'padangkita_comments',
            'wp_validate_boolean',
            ['description' => __('Removes the comment form and hides all comment sections site-wide.', 'padangkita')]
        );
        $this->addSetting(
            $customize,
            'padangkita_comments_hide_existing',
            __('Hide existing comments', 'padangkita'),
            'checkbox',
            true,
            'padangkita_comments',
            'wp_validate_boolean',
            ['description' => __('When comments are totally disabled, hide previously submitted comments as well.', 'padangkita')]
        );
        $this->addSetting(
            $customize,
            'padangkita_comments_provider',
            __('Comment system', 'padangkita'),
            'select',
            'wordpress',
            'padangkita_comments',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'wordpress' => __('WordPress comments', 'padangkita'),
                    'facebook' => __('Facebook comments', 'padangkita'),
                    'both' => __('Facebook and WordPress comments', 'padangkita'),
                ],
            ]
        );
        $this->addSetting(
            $customize,
            'padangkita_facebook_app_id',
            __('Facebook App ID', 'padangkita'),
            'text',
            '',
            'padangkita_comments',
            [$this, 'sanitizeFacebookAppId'],
            ['description' => __('Optional. Needed for comment moderation in Facebook.', 'padangkita')]
        );
        $this->addSetting(
            $customize,
            'padangkita_facebook_comments_count',
            __('Facebook comments shown', 'padangkita'),
            'number',
            10,
            'padangkita_comments',
            'absint',
            ['input_attrs' => ['min' => 1, 'max' => 50]]
        );
        $this->addSetting(
            $customize,
            'padangkita_facebook_comments_order',
            __('Facebook comments order', 'padangkita'),
            'select',
            'social',
            'padangkita_comments',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'social' => __('Most relevant', 'padangkita'),
                    'reverse_time' => __('Newest first', 'padangkita'),
                    'time' => __('Oldest first', 'padangkita'),
                ],
            ]
        );
        $this->addSearchSelect(
            $customize,
            'padangkita_facebook_language',
            __('Facebook comments language', 'padangkita'),
            'auto',
            'padangkita_comments',
            ['auto' => __('Automatic (site language)', 'padangkita')]
                 + [__('Languages', 'padangkita') => self::FACEBOOK_LOCALES],
            [$this, 'sanitizeFacebookLocale']
        );
        $this->addSetting(
            $customize,
            'padangkita_facebook_colorscheme',
            __('Facebook comments colors', 'padangkita'),
            'select',
            'auto',
            'padangkita_comments',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'auto' => __('Follow the site light/dark theme', 'padangkita'),
                    'light' => __('Always light', 'padangkita'),
                    'dark' => __('Always dark', 'padangkita'),
                ],
            ]
        );
        $this->addSetting(
            $customize,
            'padangkita_facebook_load',
            __('When to load Facebook comments', 'padangkita'),
            'select',
            'lazy',
            'padangkita_comments',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'lazy' => __('When scrolled near (recommended)', 'padangkita'),
                    'click' => __('Only after a click', 'padangkita'),
                    'immediate' => __('Immediately', 'padangkita'),
                ],
                'description' => __('Facebook scripts are heavy; loading on demand keeps pages fast.', 'padangkita'),
            ]
        );
        $this->addSetting(
            $customize,
            'padangkita_pagination_mode',
            __('News pagination', 'padangkita'),
            'select',
            'pagination',
            'padangkita_homepage',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'pagination' => __('Page numbers', 'padangkita'),
                    'load-more' => __('Load more', 'padangkita'),
                    'infinite' => __('Infinite scroll', 'padangkita'),
                ],
            ]
        );
        foreach (\PadangKita\Performance\Performance::options() as $key => [$label, $default]) {
            $this->addSetting(
                $customize,
                \PadangKita\Performance\Performance::SETTING_PREFIX . $key,
                $label,
                'checkbox',
                $default,
                'padangkita_advanced',
                'wp_validate_boolean'
            );
        }
        $this->addSetting(
            $customize,
            'padangkita_image_cdn',
            __('Serve images through the WordPress.com static CDN (i0.wp.com)', 'padangkita'),
            'checkbox',
            false,
            'padangkita_media',
            'wp_validate_boolean',
            [
                'description' => __(
                    'Rewrites uploaded image URLs to i0.wp.com and adds a DNS prefetch hint. '
                    . 'The site must be publicly reachable.',
                    'padangkita'
                ),
            ]
        );
        $customize->add_setting(
            'padangkita_default_thumbnail',
            [
                'default' => '',
                'sanitize_callback' => 'esc_url_raw',
            ]
        );
        $customize->add_control(
            new \WP_Customize_Image_Control(
                $customize,
                'padangkita_default_thumbnail',
                [
                    'label' => __('Default thumbnail', 'padangkita'),
                    'description' => __(
                        'Shown when a post has no featured image. Recommended size: 1200 x 675 pixels (16:9). '
                        . 'The built-in placeholder is used when empty.',
                        'padangkita'
                    ),
                    'section' => 'padangkita_media',
                ]
            )
        );
        for ($slot = 1; $slot <= 3; $slot++) {
            $this->addSetting(
                $customize,
                'padangkita_homepage_category_' . $slot . '_enabled',
                sprintf(
                    /* translators: %d: category section number */
                    __('Show homepage category section %d', 'padangkita'),
                    $slot
                ),
                'checkbox',
                true,
                'padangkita_homepage',
                'wp_validate_boolean'
            );
            $this->addTermSetting(
                $customize,
                'padangkita_homepage_category_' . $slot . '_term',
                sprintf(
                    /* translators: %d: category section number */
                    __('Category for section %d', 'padangkita'),
                    $slot
                ),
                'category',
                'padangkita_homepage',
                __('Optional. Leave empty to use the most active categories in order.', 'padangkita')
            );
            $this->addSetting(
                $customize,
                'padangkita_homepage_category_' . $slot . '_layout',
                sprintf(
                    /* translators: %d: category section number */
                    __('Default layout for section %d', 'padangkita'),
                    $slot
                ),
                'select',
                'grid',
                'padangkita_homepage',
                [$this, 'sanitizeChoice'],
                [
                    'choices' => [
                        'grid' => __('Grid (Cards)', 'padangkita'),
                        'list' => __('List', 'padangkita'),
                    ],
                ]
            );
        }
        $this->addSetting(
            $customize,
            'padangkita_color_scheme',
            __('Default color scheme', 'padangkita'),
            'select',
            'system',
            'padangkita_accessibility',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'system' => __('Use device setting', 'padangkita'),
                    'light' => __('Light', 'padangkita'),
                    'dark' => __('Dark', 'padangkita'),
                ],
            ],
            'postMessage'
        );
        $this->addSetting(
            $customize,
            'padangkita_dark_mode_toggle_enabled',
            __('Show the dark-mode switch in the header', 'padangkita'),
            'checkbox',
            true,
            'padangkita_accessibility',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_featured_image_link',
            __('Featured image link on articles', 'padangkita'),
            'select',
            'post',
            'padangkita_single',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'post' => __('Link to the article', 'padangkita'),
                    'image' => __('Link to the full-size image', 'padangkita'),
                    'none' => __('Do not link', 'padangkita'),
                ],
            ]
        );
        foreach (get_post_types(['public' => true], 'objects') as $postType => $postTypeObject) {
            if ($postType === 'attachment' || !post_type_supports($postType, 'thumbnail')) {
                continue;
            }
            $this->addSetting(
                $customize,
                'padangkita_single_featured_image_' . sanitize_key($postType),
                sprintf(
                    /* translators: %s: post type label */
                    __('Show featured image on %s', 'padangkita'),
                    $postTypeObject->labels->name
                ),
                'checkbox',
                true,
                'padangkita_single',
                'wp_validate_boolean'
            );
        }
        $this->addSetting(
            $customize,
            'padangkita_pwa_enabled',
            __('Enable installable app support', 'padangkita'),
            'checkbox',
            false,
            'padangkita_pwa',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_pwa_name',
            __('App name', 'padangkita'),
            'text',
            get_bloginfo('name'),
            'padangkita_pwa',
            'sanitize_text_field'
        );
        $this->addSetting(
            $customize,
            'padangkita_pwa_short_name',
            __('Short app name', 'padangkita'),
            'text',
            get_bloginfo('name'),
            'padangkita_pwa',
            'sanitize_text_field'
        );
        $this->addSetting(
            $customize,
            'padangkita_pwa_description',
            __('App description', 'padangkita'),
            'textarea',
            get_bloginfo('description'),
            'padangkita_pwa',
            'sanitize_textarea_field'
        );
        foreach ([
            'padangkita_pwa_theme_color' => [__('App theme color', 'padangkita'), '#052962'],
            'padangkita_pwa_background_color' => [__('App background color', 'padangkita'), '#FFFFFF'],
        ] as $setting => [$label, $default]) {
            $customize->add_setting(
                $setting,
                [
                    'default' => $default,
                    'sanitize_callback' => 'sanitize_hex_color',
                ]
            );
            $customize->add_control(
                new \WP_Customize_Color_Control(
                    $customize,
                    $setting,
                    ['label' => $label, 'section' => 'padangkita_pwa']
                )
            );
        }
        $customize->add_setting(
            'padangkita_pwa_icon',
            [
                'default' => get_theme_file_uri('assets/icons/icon.png'),
                'sanitize_callback' => 'esc_url_raw',
            ]
        );
        $customize->add_control(
            new \WP_Customize_Image_Control(
                $customize,
                'padangkita_pwa_icon',
                [
                    'label' => __('App icon', 'padangkita'),
                    'section' => 'padangkita_pwa',
                ]
            )
        );
        $this->addSetting(
            $customize,
            'padangkita_pwa_install_prompt',
            __('Show install app popup', 'padangkita'),
            'checkbox',
            true,
            'padangkita_pwa',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_pwa_install_delay',
            __('Show popup after (seconds)', 'padangkita'),
            'number',
            8,
            'padangkita_pwa',
            static fn($value): int => min(120, max(0, absint($value))),
            ['input_attrs' => ['min' => 0, 'max' => 120, 'step' => 1]]
        );
        $this->addSetting(
            $customize,
            'padangkita_pwa_button_enabled',
            __('Show install app button', 'padangkita'),
            'checkbox',
            true,
            'padangkita_pwa',
            'wp_validate_boolean',
            ['description' => __('Shows an install button/banner on the site when PWA is available.', 'padangkita')]
        );
        $this->addSetting(
            $customize,
            'padangkita_pwa_button_style',
            __('Install button position & style', 'padangkita'),
            'select',
            'float-bottom-right',
            'padangkita_pwa',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'float-bottom' => __('Bottom Float', 'padangkita'),
                    'float-bottom-right' => __('Float Bottom Right', 'padangkita'),
                    'float-bottom-left' => __('Float Bottom Left', 'padangkita'),
                    'float-bottom-center' => __('Float Bottom Center', 'padangkita'),
                    'beside-weather' => __('Beside Weather (Right)', 'padangkita'),
                    'beside-clock' => __('Beside Clock (Left)', 'padangkita'),
                    'above-header' => __('Above Top Header (Slide Animation)', 'padangkita'),
                ],
                'description' => __('Select where and how the install app prompt button is displayed: floating at the bottom corners/center, full bottom bar, inline in the top bar header, or sliding down as a banner above the top header.', 'padangkita'),
            ]
        );
        $this->addSetting(
            $customize,
            'padangkita_pwa_button_text',
            __('Install button text', 'padangkita'),
            'text',
            __('Install App', 'padangkita'),
            'padangkita_pwa',
            'sanitize_text_field',
            ['description' => __('Label displayed on the install button or action button.', 'padangkita')],
            'postMessage'
        );
        $this->addSetting(
            $customize,
            'padangkita_pwa_button_desc',
            __('Banner & floating description', 'padangkita'),
            'text',
            __('Install {app_name} on your device for a faster and smoother experience.', 'padangkita'),
            'padangkita_pwa',
            'sanitize_text_field',
            ['description' => __('Description shown on the above-header banner and full bottom float bar. Use {app_name} as placeholder for the site/app name.', 'padangkita')],
            'postMessage'
        );
        for ($position = 1; $position <= 4; $position++) {
            $customize->add_setting(
                'padangkita_pwa_screenshot_' . $position,
                ['default' => 0, 'sanitize_callback' => 'absint']
            );
            $customize->add_control(
                new \WP_Customize_Media_Control(
                    $customize,
                    'padangkita_pwa_screenshot_' . $position,
                    [
                        /* translators: %d: screenshot number. */
                        'label' => sprintf(__('App screenshot %d', 'padangkita'), $position),
                        'section' => 'padangkita_pwa',
                        'mime_type' => 'image',
                        'description' => $position === 1
                            ? __('Shown in the install popup and the browser install dialog.', 'padangkita')
                            : '',
                    ]
                )
            );
        }
        // Breadcrumb options
        $this->addSetting(
            $customize,
            'padangkita_breadcrumb_enabled',
            __('Enable breadcrumbs', 'padangkita'),
            'checkbox',
            true,
            'padangkita_breadcrumb',
            'wp_validate_boolean',
            ['description' => __('Display hierarchical breadcrumb navigation on your site.', 'padangkita')]
        );
        $this->addSetting(
            $customize,
            'padangkita_breadcrumb_post',
            __('Enable in single posts', 'padangkita'),
            'checkbox',
            true,
            'padangkita_breadcrumb',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_breadcrumb_page',
            __('Enable in static pages', 'padangkita'),
            'checkbox',
            true,
            'padangkita_breadcrumb',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_breadcrumb_archive',
            __('Enable in archives', 'padangkita'),
            'checkbox',
            true,
            'padangkita_breadcrumb',
            'wp_validate_boolean',
            ['description' => __('Category, tag, author, date, and taxonomy archives.', 'padangkita')]
        );
        $this->addSetting(
            $customize,
            'padangkita_breadcrumb_search',
            __('Enable in search results', 'padangkita'),
            'checkbox',
            true,
            'padangkita_breadcrumb',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_breadcrumb_404',
            __('Enable in 404 page', 'padangkita'),
            'checkbox',
            true,
            'padangkita_breadcrumb',
            'wp_validate_boolean'
        );

        $this->addSetting(
            $customize,
            'padangkita_single_show_share',
            __('Show share links on articles', 'padangkita'),
            'checkbox',
            true,
            'padangkita_single',
            'wp_validate_boolean'
        );
        $this->addSetting(
            $customize,
            'padangkita_footer_text',
            __('Footer copyright text', 'padangkita'),
            'text',
            '',
            'padangkita_footer',
            'sanitize_text_field',
            [
                'description' => __(
                    'Tokens: {year}, {month}, {month_number}, {day}, {date}, {site_name}, {site_url}, {home_url}.',
                    'padangkita'
                ),
            ],
            'postMessage'
        );
        $this->addSetting(
            $customize,
            'padangkita_footer_alignment',
            __('Footer alignment', 'padangkita'),
            'select',
            'left',
            'padangkita_footer',
            [$this, 'sanitizeChoice'],
            [
                'choices' => [
                    'left' => __('Left', 'padangkita'),
                    'center' => __('Center', 'padangkita'),
                    'right' => __('Right', 'padangkita'),
                ],
            ],
            'postMessage'
        );
        foreach ([
            'facebook' => __('Facebook URL', 'padangkita'),
            'instagram' => __('Instagram URL', 'padangkita'),
            'x' => __('X URL', 'padangkita'),
            'youtube' => __('YouTube URL', 'padangkita'),
            'tiktok' => __('TikTok URL', 'padangkita'),
            'whatsapp' => __('WhatsApp URL', 'padangkita'),
        ] as $network => $label) {
            $this->addSetting(
                $customize,
                'padangkita_footer_social_' . $network,
                $label,
                'url',
                '',
                'padangkita_footer',
                'esc_url_raw'
            );
        }
    }

    private function addPartials(\WP_Customize_Manager $customize): void
    {
        if (!isset($customize->selective_refresh)) {
            return;
        }
        $partials = [
            'branding' => [
                '.site-branding',
                [
                    'blogname',
                    'blogdescription',
                    'custom_logo',
                    'padangkita_mobile_menu_side',
                    'padangkita_logo_invert_dark',
                    'padangkita_show_site_description',
                ],
            ],
            'breaking' => [
                '.breaking-news',
                [
                    'padangkita_breaking_news_enabled',
                    'padangkita_breaking_source',
                    'padangkita_breaking_category_ids',
                    'padangkita_breaking_tag_ids',
                    'padangkita_breaking_speed',
                ],
            ],
            'featured' => [
                '.home-featured-area',
                [
                    'padangkita_homepage_feature_enabled',
                    'padangkita_homepage_feature_title',
                    'padangkita_homepage_feature_eyebrow',
                    'padangkita_homepage_feature_mode',
                    'padangkita_homepage_feature_source',
                    'padangkita_homepage_feature_category',
                    'padangkita_homepage_feature_count',
                    'padangkita_homepage_feature_title_clamp',
                ],
            ],
            'highlights' => [
                '.homepage-highlights',
                [
                    'padangkita_homepage_highlights_enabled',
                    'padangkita_homepage_highlights_title',
                    'padangkita_homepage_highlights_layout',
                    'padangkita_homepage_highlights_categories',
                    'padangkita_homepage_highlights_tags',
                    'padangkita_homepage_highlights_count',
                ],
            ],
            'latest' => [
                '.home-latest',
                [
                    'padangkita_homepage_latest_title',
                    'padangkita_homepage_latest_eyebrow',
                    'padangkita_homepage_layout',
                ],
            ],
            'categories' => [
                '.category-block',
                [
                    'padangkita_homepage_category_blocks_enabled',
                    'padangkita_homepage_category_count',
                    'padangkita_homepage_category_1_enabled',
                    'padangkita_homepage_category_1_term',
                    'padangkita_homepage_category_1_layout',
                    'padangkita_homepage_category_2_enabled',
                    'padangkita_homepage_category_2_term',
                    'padangkita_homepage_category_2_layout',
                    'padangkita_homepage_category_3_enabled',
                    'padangkita_homepage_category_3_term',
                    'padangkita_homepage_category_3_layout',
                ],
            ],
            'article' => [
                '.single-article',
                [
                    'padangkita_single_show_author',
                    'padangkita_single_show_author_bio',
                    'padangkita_single_show_share',
                    'padangkita_single_font_size',
                ],
            ],
            'related' => ['.article-related', ['padangkita_single_show_related', 'padangkita_single_related_count']],
            'comments' => [
                '.comments-area',
                [
                    'padangkita_comments_disabled',
                    'padangkita_comments_hide_existing',
                    'padangkita_comments_provider',
                    'padangkita_facebook_app_id',
                    'padangkita_facebook_comments_count',
                    'padangkita_facebook_comments_order',
                    'padangkita_facebook_language',
                    'padangkita_facebook_colorscheme',
                    'padangkita_facebook_load',
                ],
            ],
            'sidebar' => ['.news-sidebar', ['padangkita_sidebar_position']],
            'footer' => [
                '.site-footer',
                ['padangkita_footer_text', 'padangkita_footer_alignment'],
            ],
        ];
        foreach ($partials as $id => [$selector, $settings]) {
            $customize->selective_refresh->add_partial(
                'padangkita_partial_' . $id,
                [
                    'selector' => $selector,
                    'settings' => $settings,
                    'fallback_refresh' => true,
                ]
            );
        }
    }

    public function addControlData(): void
    {
        $settings = [];
        foreach (get_post_types(['public' => true]) as $postType) {
            if ($postType !== 'attachment' && post_type_supports($postType, 'thumbnail')) {
                $settings[] = 'padangkita_single_featured_image_' . sanitize_key($postType);
            }
        }
        wp_add_inline_script(
            'padangkita-admin',
            'window.padangkitaCustomizer=' . wp_json_encode(
                [
                    'featuredImageSettings' => $settings,
                    'defaults' => $this->defaults,
                    'resetLabel' => __('Reset to default', 'padangkita'),
                ]
            ) . ';',
            'before'
        );
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function timezoneChoices(): array
    {
        $groups = [];
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        foreach (timezone_identifiers_list() as $identifier) {
            $region = str_contains($identifier, '/') ? strstr($identifier, '/', true) : 'UTC';
            $offset = (new \DateTimeZone($identifier))->getOffset($now);
            $sign = $offset < 0 ? '-' : '+';
            $hours = intdiv(abs($offset), 3600);
            $minutes = intdiv(abs($offset) % 3600, 60);
            $label = sprintf(
                '%s (UTC%s%d%s)',
                str_replace('_', ' ', $identifier),
                $sign,
                $hours,
                $minutes > 0 ? sprintf(':%02d', $minutes) : ''
            );
            $groups[(string) $region][$identifier] = $label;
        }

        return $groups;
    }

    /**
     * @param array<string, string|array<string, string>> $choices
     */
    private function addSearchSelect(
        \WP_Customize_Manager $customize,
        string $id,
        string $label,
        string $default,
        string $section,
        array $choices,
        callable $sanitize
    ): void {
        $this->defaults[$id] = $default;
        $customize->add_setting($id, ['default' => $default, 'sanitize_callback' => $sanitize]);
        $customize->add_control(
            new SearchSelectControl(
                $customize,
                $id,
                ['label' => $label, 'section' => $section, 'choices' => $choices]
            )
        );
    }

    public function sanitizeFacebookLocale(mixed $value): string
    {
        $value = is_string($value) ? $value : 'auto';

        return $value === 'auto' || isset(self::FACEBOOK_LOCALES[$value]) ? $value : 'auto';
    }

    public function sanitizeContentPadding(mixed $value): float
    {
        return round(min(6.0, max(0.0, is_numeric($value) ? (float) $value : 1.0)), 2);
    }

    public function addPaletteStyles(): void
    {
        $rules = [];
        foreach (self::PALETTE as $key => [, $default]) {
            $setting = get_theme_mod('padangkita_palette_' . $key, $default);
            $color = sanitize_hex_color(is_string($setting) ? $setting : $default);
            if ($color !== null) {
                $rules[] = '--palette-' . $key . ':' . $color;
            }
        }
        $rules[] = '--content-padding-top:'
            . $this->sanitizeContentPadding(get_theme_mod('padangkita_content_padding_top', 1)) . 'rem';
        $fontFamily = get_theme_mod('padangkita_font_family', 'system');
        $fontFamily = is_string($fontFamily) && isset(self::FONT_FAMILIES[$fontFamily])
            ? self::FONT_FAMILIES[$fontFamily]
            : self::FONT_FAMILIES['system'];
        $rules[] = '--theme-font-family:' . $fontFamily;
        $typography = [
            'padangkita_typo_single_title' => ['--single-title-size', 'sanitizeTitleSize'],
            'padangkita_typo_card_title' => ['--card-title-size', 'sanitizeCardTitleSize'],
            'padangkita_typo_excerpt' => ['--excerpt-size', 'sanitizeExcerptSize'],
        ];
        foreach ($typography as $settingId => [$variable, $sanitizer]) {
            $value = get_theme_mod($settingId, null);
            if ($value !== null) {
                $rules[] = $variable . ':' . $this->{$sanitizer}($value) . 'px';
            }
        }
        $featureClamp = absint(get_theme_mod('padangkita_homepage_feature_title_clamp', 3));
        $rules[] = '--feature-title-clamp:' . max(1, min(6, $featureClamp > 0 ? $featureClamp : 3));

        if ($rules !== []) {
            wp_add_inline_style('padangkita-style', ':root{' . implode(';', $rules) . '}');
        }
    }

    public function sanitizeFacebookAppId($value): string
    {
        return preg_replace('/\D+/', '', is_scalar($value) ? (string) $value : '') ?? '';
    }

    public function sanitizeChoice($value): string
    {
        $choices = [
            'latest',
            'slider',
            'category',
            'tag',
            'grid',
            'list',
            'normal',
            'sticky',
            'system',
            'light',
            'dark',
            'post',
            'image',
            'none',
            'left',
            'center',
            'right',
            'pagination',
            'load-more',
            'infinite',
            'wordpress',
            'facebook',
            'both',
            'start',
            'end',
            'social',
            'reverse_time',
            'time',
            'celsius',
            'fahrenheit',
            'device',
            'custom',
            'site',
            'colon',
            'dot',
            'float-bottom',
            'float-bottom-right',
            'float-bottom-left',
            'float-bottom-center',
            'beside-weather',
            'beside-clock',
            'above-header',
        ];

        return in_array($value, $choices, true)
            ? (string) $value
            : 'latest';
    }

    public function sanitizeFontSize($value): int
    {
        return min(24, max(8, absint($value)));
    }

    public function sanitizeTitleSize($value): int
    {
        return min(72, max(24, absint($value)));
    }

    public function sanitizeCardTitleSize($value): int
    {
        return min(32, max(14, absint($value)));
    }

    public function sanitizeExcerptSize($value): int
    {
        return min(20, max(12, absint($value)));
    }

    public function sanitizeFontFamily($value): string
    {
        return is_string($value) && isset(self::FONT_FAMILIES[$value]) ? $value : 'system';
    }

    public function sanitizeTickerSpeed($value): int
    {
        return min(120, max(2, absint($value)));
    }

    /**
     * @param mixed $value
     * @return int[]
     */
    public function sanitizeTermIds($value): array
    {
        if (!is_array($value)) {
            $value = [$value];
        }

        return array_values(array_unique(array_filter(array_map('absint', $value))));
    }

    private function addTermSetting(
        \WP_Customize_Manager $customize,
        string $id,
        string $label,
        string $taxonomy,
        string $section,
        string $description = ''
    ): void {
        $customize->add_setting(
            $id,
            [
                'default' => [],
                'sanitize_callback' => [$this, 'sanitizeTermIds'],
            ]
        );
        $customize->add_control(
            new TermSelectControl(
                $customize,
                $id,
                [
                    'label' => $label,
                    'section' => $section,
                    'taxonomy' => $taxonomy,
                    'description' => $description,
                ]
            )
        );
    }

    /**
     * @param array<string, mixed> $controlArgs
     */
    private function addSetting(
        \WP_Customize_Manager $customize,
        string $id,
        string $label,
        string $type,
        $default,
        string $section,
        callable|string $sanitizeCallback,
        array $controlArgs = [],
        string $transport = 'refresh'
    ): void {
        $this->defaults[$id] = $default;
        $customize->add_setting(
            $id,
            [
                'default' => $default,
                'transport' => $transport,
                'sanitize_callback' => $sanitizeCallback,
            ]
        );
        $customize->add_control(
            $id,
            array_merge(
                [
                    'label' => $label,
                    'section' => $section,
                    'type' => $type,
                ],
                $controlArgs
            )
        );
    }
}
