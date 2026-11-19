<?php
/**
 * Exposes the Padangkita widgets as blocks in their own inserter category.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

// phpcs:disable Generic.Files.LineLength.TooLong
final class Blocks
{
    /**
     * @return array<string, array{class: class-string<\WP_Widget>, icon: string, fields: array<int, array<string, mixed>>}>
     */
    private function definitions(): array
    {
        $story = static fn (): array => [
            ['key' => 'title', 'type' => 'text', 'label' => __('Title', 'padangkita'), 'default' => ''],
            ['key' => 'count', 'type' => 'number', 'label' => __('Number of items', 'padangkita'), 'min' => 1, 'max' => 10, 'default' => 5],
            [
                'key' => 'layout',
                'type' => 'select',
                'label' => __('Layout', 'padangkita'),
                'options' => [
                    ['value' => 'list', 'label' => __('List', 'padangkita')],
                    ['value' => 'grid', 'label' => __('Grid', 'padangkita')],
                ],
                'default' => 'list',
            ],
            ['key' => 'show_thumbnail', 'type' => 'toggle', 'label' => __('Show thumbnails', 'padangkita'), 'default' => true],
        ];

        return [
            'recent-news' => ['class' => RecentPostsWidget::class, 'icon' => 'megaphone', 'fields' => $story()],
            'popular-news' => ['class' => PopularPostsWidget::class, 'icon' => 'chart-line', 'fields' => $story()],
            'related-news' => ['class' => RelatedPostsWidget::class, 'icon' => 'networking', 'fields' => $story()],
            'taxonomy-posts' => [
                'class' => TaxonomyPostsWidget::class,
                'icon' => 'tag',
                'fields' => [
                    ['key' => 'title', 'type' => 'text', 'label' => __('Title', 'padangkita'), 'default' => ''],
                    ['key' => 'count', 'type' => 'number', 'label' => __('Number of items', 'padangkita'), 'min' => 1, 'max' => 10, 'default' => 5],
                    [
                        'key' => 'layout',
                        'type' => 'select',
                        'label' => __('Layout', 'padangkita'),
                        'options' => [
                            ['value' => 'list', 'label' => __('List', 'padangkita')],
                            ['value' => 'grid', 'label' => __('Grid', 'padangkita')],
                        ],
                        'default' => 'list',
                    ],
                    ['key' => 'show_thumbnail', 'type' => 'toggle', 'label' => __('Show thumbnails', 'padangkita'), 'default' => true],
                    [
                        'key' => 'category_ids',
                        'type' => 'terms',
                        'taxonomy' => 'category',
                        'label' => __('Categories', 'padangkita'),
                        'help' => __('Select categories to filter by, or leave unchecked for all.', 'padangkita'),
                    ],
                    [
                        'key' => 'tag_ids',
                        'type' => 'terms',
                        'taxonomy' => 'post_tag',
                        'label' => __('Tags', 'padangkita'),
                        'help' => __('Select tags to filter by, or leave unchecked for all.', 'padangkita'),
                    ],
                ],
            ],
            'weather' => [
                'class' => WeatherWidget::class,
                'icon' => 'cloud',
                'fields' => [
                    ['key' => 'title', 'type' => 'text', 'label' => __('Title', 'padangkita'), 'default' => ''],
                    [
                        'key' => 'layout',
                        'type' => 'select',
                        'label' => __('Layout', 'padangkita'),
                        'options' => [
                            ['value' => 'slider', 'label' => __('Slider', 'padangkita')],
                            ['value' => 'carousel', 'label' => __('Carousel', 'padangkita')],
                            ['value' => 'grid', 'label' => __('Grid', 'padangkita')],
                            ['value' => 'strip', 'label' => __('Full-width strip', 'padangkita')],
                            ['value' => 'list', 'label' => __('List', 'padangkita')],
                        ],
                        'default' => 'slider',
                    ],
                    [
                        'key' => 'locations',
                        'type' => 'places',
                        'mode' => 'weather',
                        'label' => __('Locations', 'padangkita'),
                        'default' => "Padang|-0.9471|100.4172\nSingapura|1.3521|103.8198\nJakarta|-6.2088|106.8456\nSurabaya|-7.2575|112.7521",
                    ],
                    ['key' => 'allow_custom', 'type' => 'toggle', 'label' => __('Let visitors add places', 'padangkita'), 'default' => true, 'advanced' => true],
                    ['key' => 'show_condition', 'type' => 'toggle', 'label' => __('Show the condition (rain, cloudy...)', 'padangkita'), 'default' => true, 'advanced' => true],
                    [
                        'key' => 'preload',
                        'type' => 'toggle',
                        'label' => __('Preload weather before showing the widget', 'padangkita'),
                        'help' => __('When enabled, the widget stays hidden and shows a loader until weather for all places is ready.', 'padangkita'),
                        'default' => true,
                        'advanced' => true,
                    ],
                    [
                        'key' => 'unit',
                        'type' => 'select',
                        'label' => __('Temperature unit', 'padangkita'),
                        'advanced' => true,
                        'options' => [
                            ['value' => 'celsius', 'label' => __('Celsius', 'padangkita')],
                            ['value' => 'fahrenheit', 'label' => __('Fahrenheit', 'padangkita')],
                        ],
                        'default' => 'celsius',
                    ],
                    ['key' => 'interval', 'type' => 'number', 'label' => __('Seconds per slide', 'padangkita'), 'min' => 3, 'max' => 30, 'default' => 6, 'advanced' => true],
                    ['key' => 'cache', 'type' => 'number', 'label' => __('Cache in the visitor browser (minutes)', 'padangkita'), 'min' => 5, 'max' => 1440, 'default' => 30, 'advanced' => true],
                ],
            ],
            'markets' => [
                'class' => MarketsWidget::class,
                'icon' => 'chart-line',
                'fields' => [
                    ['key' => 'title', 'type' => 'text', 'label' => __('Title', 'padangkita')],
                    [
                        'key' => 'layout',
                        'type' => 'select',
                        'label' => __('Layout', 'padangkita'),
                        'options' => [
                            ['value' => 'list', 'label' => __('Vertical list', 'padangkita')],
                            ['value' => 'grid', 'label' => __('Grid', 'padangkita')],
                            ['value' => 'slider', 'label' => __('Horizontal slider', 'padangkita')],
                            ['value' => 'strip', 'label' => __('Full-width strip', 'padangkita')],
                        ],
                    ],
                    ['key' => 'items', 'type' => 'markets', 'label' => __('Instruments', 'padangkita'), 'default' => "gold|pax-gold|Gold\ncrypto|bitcoin|Bitcoin\ncrypto|ethereum|Ethereum\nstock|^JKSE|IHSG\nforex|USD/IDR|USD/IDR"],
                    ['key' => 'currency', 'type' => 'text', 'label' => '', 'default' => 'idr', 'hidden' => true, 'advanced' => true],
                    [
                        'key' => 'show_filters',
                        'type' => 'toggle',
                        'label' => __('Show instrument filter tabs', 'padangkita'),
                        'help' => __('Only displayed when the selected instruments include more than one type.', 'padangkita'),
                        'default' => true,
                    ],
                    ['key' => 'show_refresh', 'type' => 'toggle', 'label' => __('Show the refresh button', 'padangkita'), 'default' => true, 'advanced' => true],
                    ['key' => 'refresh_prefix', 'type' => 'text', 'label' => __('Text before the refresh icon', 'padangkita'), 'advanced' => true],
                    ['key' => 'refresh_suffix', 'type' => 'text', 'label' => __('Text after the refresh icon', 'padangkita'), 'default' => __('Refresh', 'padangkita'), 'advanced' => true],
                    ['key' => 'note', 'type' => 'text', 'label' => __('Note under the prices', 'padangkita'), 'help' => __('Tokens: {date}, {time}, {hour}, {minute}, {second}, {day}, {date_number}, {month}, {month_number}, {year}.', 'padangkita'), 'advanced' => true],
                    ['key' => 'chart', 'type' => 'toggle', 'label' => __('Show mini charts', 'padangkita'), 'default' => true, 'advanced' => true],
                    ['key' => 'cache', 'type' => 'number', 'label' => __('Cache in the visitor browser (minutes)', 'padangkita'), 'min' => 1, 'max' => 1440, 'advanced' => true],
                    ['key' => 'refresh', 'type' => 'number', 'label' => __('Refresh while the page is open (minutes, 0 = off)', 'padangkita'), 'min' => 0, 'max' => 60, 'advanced' => true],
                ],
            ],
            'world-clock' => [
                'class' => WorldClockWidget::class,
                'icon' => 'clock',
                'fields' => [
                    ['key' => 'title', 'type' => 'text', 'label' => __('Title', 'padangkita'), 'default' => ''],
                    [
                        'key' => 'layout',
                        'type' => 'select',
                        'label' => __('Layout', 'padangkita'),
                        'options' => [
                            ['value' => 'list', 'label' => __('Vertical list', 'padangkita')],
                            ['value' => 'grid', 'label' => __('Grid', 'padangkita')],
                            ['value' => 'strip', 'label' => __('Horizontal strip', 'padangkita')],
                            ['value' => 'slider', 'label' => __('Horizontal slider', 'padangkita')],
                        ],
                        'default' => 'list',
                    ],
                    [
                        'key' => 'zones',
                        'type' => 'places',
                        'mode' => 'clock',
                        'label' => __('Clocks', 'padangkita'),
                        'default' => "WIB|Asia/Jakarta\nWITA|Asia/Makassar\nWIT|Asia/Jayapura",
                    ],
                    ['key' => 'allow_custom', 'type' => 'toggle', 'label' => __('Let visitors add clocks', 'padangkita'), 'default' => true, 'advanced' => true],
                    ['key' => 'seconds', 'type' => 'toggle', 'label' => __('Show seconds (ticking)', 'padangkita'), 'advanced' => true],
                    ['key' => 'hour24', 'type' => 'toggle', 'label' => __('24-hour format', 'padangkita'), 'default' => true, 'advanced' => true],
                    ['key' => 'show_date', 'type' => 'toggle', 'label' => __('Show the date', 'padangkita'), 'default' => true, 'advanced' => true],
                    [
                        'key' => 'separator',
                        'type' => 'select',
                        'label' => __('Separator', 'padangkita'),
                        'advanced' => true,
                        'options' => [
                            ['value' => 'colon', 'label' => __('Colon (12:30:45)', 'padangkita')],
                            ['value' => 'dot', 'label' => __('Dot (12.30.45)', 'padangkita')],
                        ],
                        'default' => 'colon',
                    ],
                ],
            ],
        ];
    }

    public function register(): void
    {
        add_filter('block_categories_all', [$this, 'categories']);
        add_action('init', [$this, 'registerBlocks']);
        add_action('enqueue_block_editor_assets', [$this, 'editorAssets']);
        add_filter('widget_types_to_hide_from_legacy_widget_block', [$this, 'hideLegacyWidgets']);
        add_action('admin_enqueue_scripts', [$this, 'classicAssets'], 20);
        add_action('customize_controls_enqueue_scripts', [$this, 'classicAssets'], 20);
    }

    /**
     * @param array<int, array<string, string>> $categories
     * @return array<int, array<string, string>>
     */
    public function categories(array $categories): array
    {
        array_unshift($categories, [
            'slug' => 'padangkita',
            'title' => __('Padangkita', 'padangkita'),
            'icon' => '',
        ]);

        return $categories;
    }

    public function registerBlocks(): void
    {
        $cssFile = get_theme_file_path('assets/css/editor.css');
        wp_register_style(
            'padangkita-editor-widgets',
            get_theme_file_uri('assets/css/editor.css'),
            [],
            is_readable($cssFile) ? (string) filemtime($cssFile) : null
        );

        foreach ($this->definitions() as $slug => $definition) {
            $attributes = [];
            foreach ($definition['fields'] as $field) {
                $type = match ($field['type']) {
                    'number' => 'number',
                    'toggle' => 'boolean',
                    'terms' => 'array',
                    default => 'string',
                };
                $attributes[(string) $field['key']] = ['type' => $type]
                    + (isset($field['default']) ? ['default' => $field['default']] : []);
            }
            register_block_type('padangkita/' . $slug, [
                'api_version' => 3,
                'attributes' => $attributes,
                'category' => 'padangkita',
                'editor_style' => 'padangkita-editor-widgets',
                'render_callback' => fn (array $attrs): string => $this->render($definition['class'], $attrs),
            ]);
        }
    }

    /**
     * @param class-string<\WP_Widget> $class
     * @param array<string, mixed> $attrs
     */
    private function render(string $class, array $attrs): string
    {
        $widget = new $class();
        $instance = $widget->update($attrs, []);
        ob_start();
        the_widget($class, is_array($instance) ? $instance : [], [
            'before_widget' => '<section class="widget ' . esc_attr($widget->widget_options['classname'] ?? '') . '">',
            'after_widget' => '</section>',
            'before_title' => '<h2 class="widget-title">',
            'after_title' => '</h2>',
        ]);

        return (string) ob_get_clean();
    }

    public function editorAssets(): void
    {
        $blocks = [];
        foreach ($this->definitions() as $slug => $definition) {
            $widget = new $definition['class']();
            $blocks[] = [
                'name' => 'padangkita/' . $slug,
                'title' => (string) $widget->name,
                'description' => (string) ($widget->widget_options['description'] ?? ''),
                'icon' => $definition['icon'],
                'fields' => $definition['fields'],
            ];
        }
        $cssFile = get_theme_file_path('assets/css/editor.css');
        wp_enqueue_style(
            'padangkita-editor-widgets',
            get_theme_file_uri('assets/css/editor.css'),
            [],
            is_readable($cssFile) ? (string) filemtime($cssFile) : null
        );
        wp_enqueue_script(
            'padangkita-blocks',
            get_theme_file_uri('assets/js/blocks.js'),
            ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n', 'wp-api-fetch'],
            (string) filemtime(get_theme_file_path('assets/js/blocks.js')),
            true
        );
        wp_add_inline_script(
            'padangkita-blocks',
            'window.padangkitaBlocks = ' . wp_json_encode($blocks) . ';'
            . 'window.padangkitaBlocksI18n = ' . wp_json_encode($this->strings()) . ';'
            . 'window.padangkitaMarkets = ' . wp_json_encode(MarketsWidget::reference()) . ';',
            'before'
        );
    }

    /**
     * Gives the classic widget forms (and the Customizer) the same popup data and styles as the blocks.
     */
    public function classicAssets(): void
    {
        $file = get_theme_file_path('assets/css/editor.css');
        wp_enqueue_style(
            'padangkita-editor-widgets',
            get_theme_file_uri('assets/css/editor.css'),
            [],
            is_readable($file) ? (string) filemtime($file) : null
        );
        if (!wp_script_is('padangkita-admin', 'enqueued')) {
            return;
        }
        wp_add_inline_script(
            'padangkita-admin',
            'window.padangkitaBlocksI18n = ' . wp_json_encode($this->strings()) . ';'
            . 'window.padangkitaMarkets = ' . wp_json_encode(MarketsWidget::reference()) . ';',
            'before'
        );
        wp_enqueue_script('wp-api-fetch');
    }

    /**
     * The blocks replace the legacy widgets in the inserter; widgets that are already placed keep working.
     *
     * @param array<int, string> $hidden
     * @return array<int, string>
     */
    public function hideLegacyWidgets(array $hidden): array
    {
        foreach ($this->definitions() as $definition) {
            $hidden[] = (new $definition['class']())->id_base;
        }

        return array_values(array_unique($hidden));
    }

    /**
     * @return array<string, mixed>
     */
    public function strings(): array
    {
        return [
            'remove' => __('Remove', 'padangkita'),
            'search' => __('Search', 'padangkita'),
            'done' => __('Done', 'padangkita'),
            'close' => __('Close', 'padangkita'),
            'searching' => __('Searching…', 'padangkita'),
            'noResults' => __('No places found.', 'padangkita'),
            'error' => __('Search failed. Please try again.', 'padangkita'),
            'limit' => __('You can add up to 12 places.', 'padangkita'),
            'limitMarkets' => __('You can add up to 16 instruments.', 'padangkita'),
            'moreSettings' => __('More settings', 'padangkita'),
            'emptyPlaces' => __('No places yet. Use the button below to add one.', 'padangkita'),
            'addLocation' => __('+ Add location', 'padangkita'),
            'addClock' => __('+ Add clock', 'padangkita'),
            'dialogWeather' => __('Add a weather location', 'padangkita'),
            'dialogClock' => __('Add a clock', 'padangkita'),
            'introWeather' => __('Search for a city, district or village.', 'padangkita'),
            'introClock' => __('Search for a place to show its local time.', 'padangkita'),
            'searchPlace' => __('Search for a city or district', 'padangkita'),
            'emptyMarkets' => __('Nothing selected yet.', 'padangkita'),
            'addInstruments' => __('+ Add instruments', 'padangkita'),
            'filterInstruments' => __('Filter instruments', 'padangkita'),
            'dialogMarkets' => __('Choose instruments', 'padangkita'),
            'introMarkets' => __('Pick gold, stocks, crypto or currency pairs and rename them if you like.', 'padangkita'),
            'searchMarkets' => __('Search instruments…', 'padangkita'),
            'noMatch' => __('No instruments match.', 'padangkita'),
            'online' => __('Online results', 'padangkita'),
            'selected' => __('Selected', 'padangkita'),
            'titleLabel' => __('Display title', 'padangkita'),
            'currency' => __('Currency for crypto and gold', 'padangkita'),
            'currencies' => ['idr', 'usd', 'eur', 'sgd', 'myr', 'jpy', 'gbp', 'aud'],
            'goldGram' => __('Gold (per gram)', 'padangkita'),
            'pair' => __('Currency pair', 'padangkita'),
            'from' => __('From currency', 'padangkita'),
            'to' => __('To currency', 'padangkita'),
            'addPair' => __('Add pair', 'padangkita'),
            'tabAll' => __('All', 'padangkita'),
            'tabCommodities' => __('Gold & commodities', 'padangkita'),
            'tabStocks' => __('Stocks & indices', 'padangkita'),
            'tabCrypto' => __('Crypto', 'padangkita'),
            'tabCurrencies' => __('Currencies', 'padangkita'),
            'types' => [
                'crypto' => __('Crypto', 'padangkita'),
                'gold' => __('Gold', 'padangkita'),
                'stock' => __('Stock / index', 'padangkita'),
                'forex' => __('Currency', 'padangkita'),
            ],
        ];
    }
}
