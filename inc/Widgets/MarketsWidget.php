<?php
/**
 * Market prices (crypto, gold, stocks, forex) with sparklines, loaded in the visitor browser.
 */
declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong -- inline form markup is clearer on single lines.

namespace PadangKita\Widgets;

final class MarketsWidget extends \WP_Widget
{
    private const TYPES = ['crypto', 'gold', 'forex', 'stock'];

    private const MAX_ITEMS = 16;

    private const DEFAULT_ITEMS = "gold|pax-gold|Gold (per gram)\ncrypto|bitcoin|Bitcoin\ncrypto|ethereum|Ethereum\nstock|^JKSE|IHSG\nforex|USD/IDR|USD/IDR";

    private const CURRENCIES = ['idr', 'usd', 'eur', 'sgd', 'myr', 'jpy', 'gbp', 'aud'];

    public function __construct()
    {
        parent::__construct(
            'padangkita_markets',
            __('Padangkita: Markets', 'padangkita'),
            ['description' => __('Gold, stocks, crypto and currency rates with mini charts, loaded in the visitor browser.', 'padangkita')]
        );
    }

    public static function layout(mixed $value): string
    {
        return in_array($value, ['list', 'grid', 'slider', 'strip'], true) ? (string) $value : 'list';
    }

    public static function currency(mixed $value): string
    {
        return is_string($value) && in_array($value, self::CURRENCIES, true) ? $value : 'idr';
    }

    public static function validItem(string $type, string $id): bool
    {
        if (!in_array($type, self::TYPES, true)) {
            return false;
        }

        return $type === 'forex'
            ? preg_match('/^[A-Za-z]{3}\/[A-Za-z]{3}$/', $id) === 1
            : preg_match('/^[A-Za-z0-9.^=\-]{1,20}$/', $id) === 1;
    }

    /**
     * @param array{type: string, id: string, label: string} $item
     * @return array{thumb: string, sub: string}
     */
    public static function present(array $item): array
    {
        $types = [
            'crypto' => __('Crypto', 'padangkita'),
            'gold' => __('Gold', 'padangkita'),
            'stock' => __('Stock / index', 'padangkita'),
            'forex' => __('Currency', 'padangkita'),
        ];
        $sub = $types[$item['type']] ?? '';
        $thumb = '<span class="markets-widget__thumb" aria-hidden="true">'
            . esc_html(strtoupper(substr((string) preg_replace('/[^A-Za-z0-9]/', '', $item['label']), 0, 2))) . '</span>';
        if ($item['type'] === 'crypto') {
            foreach (self::reference()['crypto'] ?? [] as $coin) {
                if (is_array($coin) && ($coin['id'] ?? '') === $item['id']) {
                    $sub .= ' - ' . esc_html((string) $coin['symbol']);
                    $thumb = '<img class="markets-widget__thumb" src="' . esc_url((string) $coin['image'])
                        . '" alt="' . esc_attr($item['label']) . '" width="32" height="32" loading="lazy" decoding="async">';
                    break;
                }
            }
        } elseif ($item['type'] === 'forex') {
            $flag = '';
            $country = substr($item['id'], 0, 3) === 'EUR' ? 'EU' : substr($item['id'], 0, 2);
            foreach (str_split(strtoupper($country)) as $char) {
                $flag .= mb_chr(127397 + ord($char), 'UTF-8');
            }
            $thumb = '<span class="markets-widget__thumb" aria-hidden="true">' . $flag . '</span>';
        } elseif ($item['type'] === 'gold') {
            $thumb = '<span class="markets-widget__thumb is-gold" aria-hidden="true">Au</span>';
        } else {
            $sub .= ' - ' . $item['id'];
        }

        return ['thumb' => $thumb, 'sub' => $sub];
    }

    /**
     * Offline reference list built by `npm run markets:catalog`, so the picker needs no request to open.
     *
     * @return array<string, mixed>
     */
    public static function reference(): array
    {
        static $data = null;
        if ($data === null) {
            $file = get_theme_file_path('assets/data/markets-catalog.json');
            $decoded = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
            $data = is_array($decoded) ? $decoded : ['crypto' => [], 'stocks' => [], 'commodities' => [], 'currencies' => []];
        }

        return $data;
    }

    /**
     * @return array<int, array{type: string, id: string, label: string}>
     */
    public static function parseItems(string $raw): array
    {
        $items = [];
        foreach (preg_split('/\R/', $raw) ?: [] as $line) {
            $parts = array_map('trim', explode('|', $line, 3));
            if (count($parts) < 2) {
                continue;
            }
            $id = $parts[1];
            if (!self::validItem($parts[0], $id)) {
                continue;
            }
            $label = sanitize_text_field($parts[2] ?? '');
            $items[] = [
                'type' => $parts[0],
                'id' => $parts[0] === 'forex' ? strtoupper($id) : $id,
                'label' => $label !== '' ? $label : $id,
            ];
            if (count($items) >= self::MAX_ITEMS) {
                break;
            }
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $args Widget wrapper arguments.
     * @param array<string, mixed> $instance Widget settings.
     */
    public function widget($args, $instance): void
    {
        $instance = is_array($instance) ? $instance : [];
        $items = self::parseItems((string) ($instance['items'] ?? self::DEFAULT_ITEMS));
        if ($items === []) {
            return;
        }
        $title = apply_filters(
            'widget_title',
            (string) ($instance['title'] ?? __('Markets', 'padangkita')),
            $instance,
            $this->id_base
        );
        $layout = self::layout($instance['layout'] ?? 'list');
        $currency = self::currency($instance['currency'] ?? 'idr');
        $chart = !isset($instance['chart']) || !empty($instance['chart']);
        $kinds = [];
        foreach ($items as $item) {
            $kinds[$item['type']] = self::present($item)['sub'];
        }
        foreach ($kinds as $kind => $sub) {
            $kinds[$kind] = trim(explode(' - ', $sub)[0]);
        }
        $types = count($kinds);
        $note = trim((string) ($instance['note'] ?? ''));
        $showFilters = !isset($instance['show_filters']) || !empty($instance['show_filters']);
        $scrolls = in_array($layout, ['slider', 'strip'], true);
        $refreshPrefix = trim((string) ($instance['refresh_prefix'] ?? ''));
        $refreshSuffix = trim((string) ($instance['refresh_suffix'] ?? __('Refresh', 'padangkita')));
        $showRefresh = !isset($instance['show_refresh']) || !empty($instance['show_refresh']);
        $i18n = [
            'error' => __('Unavailable', 'padangkita'),
            'up' => __('up', 'padangkita'),
            'down' => __('down', 'padangkita'),
            'more' => __('More', 'padangkita'),
        ];

        echo $args['before_widget'] ?? '';
        if (is_string($title) && $title !== '') {
            echo ($args['before_title'] ?? '') . esc_html($title) . ($args['after_title'] ?? '');
        }
        ?>
        <div
            class="markets-widget markets-widget--<?php echo esc_attr($layout); ?>"
            data-markets-widget
            data-layout="<?php echo esc_attr($layout); ?>"
            data-currency="<?php echo esc_attr($currency); ?>"
            data-chart="<?php echo $chart ? 'true' : 'false'; ?>"
            data-cache="<?php echo esc_attr((string) min(1440, max(1, absint($instance['cache'] ?? 5)))); ?>"
            data-refresh="<?php echo esc_attr((string) min(60, max(0, absint($instance['refresh'] ?? 5)))); ?>"
            data-markets-url="<?php echo esc_url(rest_url('padangkita/v1/markets')); ?>"
            data-items="<?php echo esc_attr((string) wp_json_encode($items)); ?>"
            data-locale="<?php echo esc_attr(str_replace('_', '-', get_locale())); ?>"
            data-i18n="<?php echo esc_attr((string) wp_json_encode($i18n)); ?>"
        >
            <?php if ($types > 1 && $showFilters) : ?>
                <div class="markets-widget__filters" role="group" aria-label="<?php esc_attr_e('Filter instruments', 'padangkita'); ?>">
                    <button type="button" class="is-active" data-markets-filter="all"><?php esc_html_e('All', 'padangkita'); ?></button>
                    <?php foreach ($kinds as $kind => $name) : ?>
                        <button type="button" data-markets-filter="<?php echo esc_attr($kind); ?>"><?php echo esc_html($name); ?></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <ul class="markets-widget__track" data-markets-track>
                <?php foreach ($items as $item) : ?>
                    <?php $view = self::present($item); ?>
                    <li class="markets-widget__item" data-type="<?php echo esc_attr($item['type']); ?>">
                        <?php echo $view['thumb']; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in present(). ?>
                        <span class="markets-widget__name">
                            <span class="markets-widget__label"><?php echo esc_html($item['label']); ?></span>
                            <span class="markets-widget__sub"><?php echo wp_kses_post($view['sub']); ?></span>
                        </span>
                        <span class="markets-widget__price">--</span>
                        <span class="markets-widget__change"></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($note !== '' || $showRefresh || $scrolls) : ?>
                <p class="markets-widget__note">
                    <?php if ($note !== '') : ?>
                        <span class="markets-widget__disclaimer" data-markets-note="<?php echo esc_attr($note); ?>"></span>
                    <?php endif; ?>
                    <?php if ($scrolls) : ?>
                        <span class="markets-widget__arrows">
                            <button type="button" data-markets-prev aria-label="<?php esc_attr_e('Previous', 'padangkita'); ?>">‹</button>
                            <button type="button" data-markets-next aria-label="<?php esc_attr_e('Next', 'padangkita'); ?>">›</button>
                        </span>
                    <?php endif; ?>
                    <?php if ($showRefresh) : ?>
                        <button type="button" class="markets-widget__refresh" data-markets-refresh aria-label="<?php esc_attr_e('Refresh prices', 'padangkita'); ?>" title="<?php esc_attr_e('Refresh prices', 'padangkita'); ?>">
                            <?php if ($refreshPrefix !== '') : ?>
                                <span><?php echo esc_html($refreshPrefix); ?></span>
                            <?php endif; ?>
                            <span class="markets-widget__refresh-icon" aria-hidden="true">↻</span>
                            <?php if ($refreshSuffix !== '') : ?>
                                <span><?php echo esc_html($refreshSuffix); ?></span>
                            <?php endif; ?>
                        </button>
                    <?php endif; ?>
                </p>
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
        $title = (string) ($instance['title'] ?? __('Markets', 'padangkita'));
        $items = (string) ($instance['items'] ?? self::DEFAULT_ITEMS);
        $layout = self::layout($instance['layout'] ?? 'list');
        $currency = self::currency($instance['currency'] ?? 'idr');
        $chart = !isset($instance['chart']) || !empty($instance['chart']);
        $cache = min(1440, max(1, absint($instance['cache'] ?? 5)));
        $refresh = min(60, max(0, absint($instance['refresh'] ?? 5)));
        $note = (string) ($instance['note'] ?? '');
        $showRefresh = !isset($instance['show_refresh']) || !empty($instance['show_refresh']);
        $showFilters = !isset($instance['show_filters']) || !empty($instance['show_filters']);
        $refreshPrefix = (string) ($instance['refresh_prefix'] ?? '');
        $refreshSuffix = (string) ($instance['refresh_suffix'] ?? __('Refresh', 'padangkita'));
        $rows = self::parseItems($items);
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php esc_html_e('Title:', 'padangkita'); ?></label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text" value="<?php echo esc_attr($title); ?>">
        </p>
        <div class="padangkita-markets-picker" data-markets-picker>
            <span class="padangkita-place-picker__label"><?php esc_html_e('Instruments', 'padangkita'); ?></span>
            <input type="hidden" name="<?php echo esc_attr($this->get_field_name('items')); ?>" value="<?php echo esc_attr($items); ?>" data-markets-value>
            <ul class="padangkita-place-picker__list padangkita-items" data-markets-list>
                <?php foreach ($rows as $row) : ?>
                    <li><span class="padangkita-items__text"><strong><?php echo esc_html($row['label']); ?></strong><small><?php echo esc_html($row['id']); ?></small></span></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="button" data-markets-open><?php esc_html_e('+ Add instruments', 'padangkita'); ?></button>
        </div>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('layout')); ?>"><?php esc_html_e('Display:', 'padangkita'); ?></label>
            <select class="widefat" id="<?php echo esc_attr($this->get_field_id('layout')); ?>" name="<?php echo esc_attr($this->get_field_name('layout')); ?>">
                <option value="list" <?php selected($layout, 'list'); ?>><?php esc_html_e('Vertical list', 'padangkita'); ?></option>
                <option value="grid" <?php selected($layout, 'grid'); ?>><?php esc_html_e('Grid', 'padangkita'); ?></option>
                <option value="slider" <?php selected($layout, 'slider'); ?>><?php esc_html_e('Horizontal slider', 'padangkita'); ?></option>
                <option value="strip" <?php selected($layout, 'strip'); ?>><?php esc_html_e('Full-width strip', 'padangkita'); ?></option>
            </select>
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('currency')); ?>"><?php esc_html_e('Currency for crypto and gold:', 'padangkita'); ?></label>
            <select class="widefat" id="<?php echo esc_attr($this->get_field_id('currency')); ?>" name="<?php echo esc_attr($this->get_field_name('currency')); ?>">
                <?php foreach (self::CURRENCIES as $code) : ?>
                    <option value="<?php echo esc_attr($code); ?>" <?php selected($currency, $code); ?>><?php echo esc_html(strtoupper($code)); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <input type="hidden" name="<?php echo esc_attr($this->get_field_name('chart')); ?>" value="0">
            <input type="checkbox" id="<?php echo esc_attr($this->get_field_id('chart')); ?>" name="<?php echo esc_attr($this->get_field_name('chart')); ?>" value="1" <?php checked($chart); ?>>
            <label for="<?php echo esc_attr($this->get_field_id('chart')); ?>"><?php esc_html_e('Show mini charts', 'padangkita'); ?></label>
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('cache')); ?>"><?php esc_html_e('Cache in the visitor browser (minutes):', 'padangkita'); ?></label>
            <input class="tiny-text" id="<?php echo esc_attr($this->get_field_id('cache')); ?>" name="<?php echo esc_attr($this->get_field_name('cache')); ?>" type="number" min="1" max="1440" value="<?php echo esc_attr((string) $cache); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('refresh')); ?>"><?php esc_html_e('Refresh while the page is open (minutes, 0 = off):', 'padangkita'); ?></label>
            <input class="tiny-text" id="<?php echo esc_attr($this->get_field_id('refresh')); ?>" name="<?php echo esc_attr($this->get_field_name('refresh')); ?>" type="number" min="0" max="60" value="<?php echo esc_attr((string) $refresh); ?>">
        </p>
        <p>
            <input type="hidden" name="<?php echo esc_attr($this->get_field_name('show_filters')); ?>" value="0">
            <input type="checkbox" id="<?php echo esc_attr($this->get_field_id('show_filters')); ?>" name="<?php echo esc_attr($this->get_field_name('show_filters')); ?>" value="1" <?php checked($showFilters); ?>>
            <label for="<?php echo esc_attr($this->get_field_id('show_filters')); ?>"><?php esc_html_e('Show instrument filter tabs', 'padangkita'); ?></label>
            <br><small><?php esc_html_e('Only displayed when the selected instruments include more than one type.', 'padangkita'); ?></small>
        </p>
        <p>
            <input type="hidden" name="<?php echo esc_attr($this->get_field_name('show_refresh')); ?>" value="0">
            <input type="checkbox" id="<?php echo esc_attr($this->get_field_id('show_refresh')); ?>" name="<?php echo esc_attr($this->get_field_name('show_refresh')); ?>" value="1" <?php checked($showRefresh); ?>>
            <label for="<?php echo esc_attr($this->get_field_id('show_refresh')); ?>"><?php esc_html_e('Show the refresh button', 'padangkita'); ?></label>
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('refresh_prefix')); ?>"><?php esc_html_e('Text before the refresh icon:', 'padangkita'); ?></label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('refresh_prefix')); ?>" name="<?php echo esc_attr($this->get_field_name('refresh_prefix')); ?>" type="text" value="<?php echo esc_attr($refreshPrefix); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('refresh_suffix')); ?>"><?php esc_html_e('Text after the refresh icon:', 'padangkita'); ?></label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('refresh_suffix')); ?>" name="<?php echo esc_attr($this->get_field_name('refresh_suffix')); ?>" type="text" value="<?php echo esc_attr($refreshSuffix); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('note')); ?>"><?php esc_html_e('Note under the prices (optional):', 'padangkita'); ?></label>
            <textarea class="widefat" rows="2" id="<?php echo esc_attr($this->get_field_id('note')); ?>" name="<?php echo esc_attr($this->get_field_name('note')); ?>"><?php echo esc_textarea($note); ?></textarea>
            <small><?php echo esc_html__('Tokens: {date}, {time}, {hour}, {minute}, {second}, {day}, {date_number}, {month}, {month_number}, {year}.', 'padangkita'); ?></small>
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
            static fn(array $item): string => $item['type'] . '|' . $item['id'] . '|' . $item['label'],
            self::parseItems((string) ($newInstance['items'] ?? self::DEFAULT_ITEMS))
        );

        return [
            'title' => sanitize_text_field((string) ($newInstance['title'] ?? '')),
            'items' => implode("\n", $lines),
            'layout' => self::layout($newInstance['layout'] ?? 'list'),
            'currency' => self::currency($newInstance['currency'] ?? 'idr'),
            'chart' => !isset($newInstance['chart']) || !empty($newInstance['chart']) ? 1 : 0,
            'cache' => min(1440, max(1, absint($newInstance['cache'] ?? 5))),
            'refresh' => min(60, max(0, absint($newInstance['refresh'] ?? 5))),
            'show_refresh' => !isset($newInstance['show_refresh']) || !empty($newInstance['show_refresh']) ? 1 : 0,
            'show_filters' => !isset($newInstance['show_filters']) || !empty($newInstance['show_filters']) ? 1 : 0,
            'refresh_prefix' => sanitize_text_field((string) ($newInstance['refresh_prefix'] ?? '')),
            'refresh_suffix' => sanitize_text_field((string) ($newInstance['refresh_suffix'] ?? __('Refresh', 'padangkita'))),
            'note' => sanitize_textarea_field((string) ($newInstance['note'] ?? '')),
        ];
    }
}
