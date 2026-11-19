<?php
/**
 * Same-origin quote proxy for market data sources that do not allow browser (CORS) requests.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

final class MarketsApi
{
    private const CACHE_SECONDS = 300;

    private const POINTS = 40;

    private const GRAMS_PER_OUNCE = 31.1035;

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'routes']);
    }

    public function routes(): void
    {
        register_rest_route('padangkita/v1', '/quote', [
            'methods' => 'GET',
            'callback' => [$this, 'quote'],
            'permission_callback' => '__return_true',
            'args' => [
                'symbol' => [
                    'required' => true,
                    'type' => 'string',
                    'validate_callback' => static fn(mixed $value): bool => is_string($value)
                        && preg_match('/^[A-Za-z0-9.^=\-]{1,20}$/', $value) === 1,
                ],
            ],
        ]);
        register_rest_route('padangkita/v1', '/markets', [
            'methods' => 'GET',
            'callback' => [$this, 'markets'],
            'permission_callback' => '__return_true',
            'args' => [
                'items' => ['required' => true, 'type' => 'string'],
                'currency' => ['type' => 'string', 'default' => 'idr'],
            ],
        ]);
        register_rest_route('padangkita/v1', '/market-search', [
            'methods' => 'GET',
            'callback' => [$this, 'search'],
            'permission_callback' => static fn(): bool => current_user_can('edit_theme_options')
                || current_user_can('edit_posts'),
            'args' => ['q' => ['required' => true, 'type' => 'string']],
        ]);
    }

    public function quote(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $quote = $this->cached('stock', (string) $request->get_param('symbol'), '');

        return $quote === null ? $this->unavailable() : $this->respond($quote);
    }

    /**
     * Returns every requested quote in one response, each cached in a transient.
     */
    public function markets(\WP_REST_Request $request): \WP_REST_Response
    {
        $currency = MarketsWidget::currency(strtolower((string) $request->get_param('currency')));
        $wanted = [];
        foreach (array_slice(explode(',', (string) $request->get_param('items')), 0, 16) as $entry) {
            [$type, $id] = array_pad(explode(':', trim($entry), 2), 2, '');
            if (MarketsWidget::validItem($type, $id)) {
                $wanted[$type . ':' . $id] = [$type, $id];
            }
        }

        $found = [];
        $missingCoins = [];
        foreach ($wanted as $key => [$type, $id]) {
            $scope = in_array($type, ['crypto', 'gold'], true) ? $currency : '';
            $cacheKey = $this->key($type, $id, $scope);
            $hit = get_transient($cacheKey);
            if (is_array($hit)) {
                $stale = get_option($cacheKey . '_last');
                $found[$key] = empty($hit['error']) ? $hit : (is_array($stale) ? $stale : null);
            } elseif (in_array($type, ['crypto', 'gold'], true)) {
                $missingCoins[$key] = $id;
            }
        }
        if ($missingCoins !== []) {
            $coins = $this->fetchCoins(array_values(array_unique($missingCoins)), $currency);
            foreach ($missingCoins as $key => $id) {
                [$type] = $wanted[$key];
                $variant = $type === 'gold' ? 'gold' : 'raw';
                $found[$key] = $this->store($type, $id, $currency, $coins[$id][$variant] ?? null);
            }
        }
        foreach ($wanted as $key => [$type, $id]) {
            if (!array_key_exists($key, $found)) {
                $found[$key] = $this->cached($type, $id, '');
            }
        }

        $response = new \WP_REST_Response((object) $found);
        $response->header('Cache-Control', 'public, max-age=60');

        return $response;
    }

    public function search(\WP_REST_Request $request): \WP_REST_Response
    {
        $term = trim(sanitize_text_field((string) $request->get_param('q')));
        if (strlen($term) < 2) {
            return new \WP_REST_Response([]);
        }
        $key = 'pk_msearch_' . md5(strtolower($term));
        $hit = get_transient($key);
        if (is_array($hit)) {
            return new \WP_REST_Response($hit);
        }

        $results = [];
        $stocks = $this->remoteJson(
            'https://query2.finance.yahoo.com/v1/finance/search?quotesCount=10&newsCount=0&q=' . rawurlencode($term)
        );
        foreach (is_array($stocks['quotes'] ?? null) ? $stocks['quotes'] : [] as $quote) {
            $symbol = is_array($quote) ? ($quote['symbol'] ?? null) : null;
            if (!is_string($symbol) || !MarketsWidget::validItem('stock', $symbol)) {
                continue;
            }
            $results[] = [
                'type' => 'stock',
                'id' => $symbol,
                'label' => sanitize_text_field((string) ($quote['shortname'] ?? $quote['longname'] ?? $symbol)),
                'note' => sanitize_text_field((string) ($quote['exchDisp'] ?? '')),
            ];
        }
        $coins = $this->remoteJson('https://api.coingecko.com/api/v3/search?query=' . rawurlencode($term));
        foreach (array_slice(is_array($coins['coins'] ?? null) ? $coins['coins'] : [], 0, 8) as $coin) {
            if (is_array($coin) && is_string($coin['id'] ?? null) && MarketsWidget::validItem('crypto', $coin['id'])) {
                $results[] = [
                    'type' => 'crypto',
                    'id' => $coin['id'],
                    'label' => sanitize_text_field((string) ($coin['name'] ?? $coin['id'])),
                    'note' => strtoupper(sanitize_text_field((string) ($coin['symbol'] ?? ''))),
                    'image' => esc_url_raw((string) ($coin['thumb'] ?? '')),
                ];
            }
        }
        set_transient($key, $results, HOUR_IN_SECONDS);

        return new \WP_REST_Response($results);
    }

    private function key(string $type, string $id, string $scope): string
    {
        return 'pk_mkt_' . md5($type . '|' . $id . '|' . $scope);
    }

    private function ttl(): int
    {
        return max(60, (int) apply_filters('padangkita_quote_cache_seconds', self::CACHE_SECONDS));
    }

    /**
     * Fresh transient first, then the upstream API, then the last known good value.
     *
     * @return array<string, mixed>|null
     */
    private function cached(string $type, string $id, string $currency): ?array
    {
        $hit = get_transient($this->key($type, $id, $currency));
        if (is_array($hit)) {
            return empty($hit['error']) ? $hit : null;
        }
        $quote = match ($type) {
            'stock' => $this->fetchStock($id),
            'forex' => $this->fetchForex($id),
            default => null,
        };

        return $this->store($type, $id, $currency, $quote);
    }

    /**
     * @param array<string, mixed>|null $quote
     * @return array<string, mixed>|null
     */
    private function store(string $type, string $id, string $currency, ?array $quote): ?array
    {
        $scope = in_array($type, ['crypto', 'gold'], true) ? $currency : '';
        $key = $this->key($type, $id, $scope);
        if ($quote === null) {
            $stale = get_option($key . '_last');
            set_transient($key, ['error' => true], 60);

            return is_array($stale) ? $stale : null;
        }
        set_transient($key, $quote, $this->ttl());
        update_option($key . '_last', $quote, false);

        return $quote;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function remoteJson(string $url): ?array
    {
        $response = wp_remote_get($url, [
            'timeout' => 8,
            'user-agent' => 'Mozilla/5.0 (compatible; Padangkita)',
            'headers' => ['Accept' => 'application/json'],
        ]);
        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return null;
        }
        $body = json_decode(wp_remote_retrieve_body($response), true);

        return is_array($body) ? $body : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchStock(string $symbol): ?array
    {
        $body = $this->remoteJson(
            'https://query1.finance.yahoo.com/v8/finance/chart/' . rawurlencode($symbol) . '?range=5d&interval=1h'
        );
        $result = $body['chart']['result'][0] ?? null;

        return is_array($result) ? $this->normalize($result) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchForex(string $pair): ?array
    {
        [$base, $quote] = array_pad(explode('/', $pair, 2), 2, '');
        $start = gmdate('Y-m-d', time() - 21 * DAY_IN_SECONDS);
        $body = $this->remoteJson(sprintf(
            'https://api.frankfurter.dev/v1/%s..?from=%s&to=%s',
            $start,
            rawurlencode($base),
            rawurlencode($quote)
        ));
        $rates = is_array($body['rates'] ?? null) ? $body['rates'] : [];
        ksort($rates);
        $points = [];
        foreach ($rates as $day) {
            if (is_array($day) && is_numeric($day[$quote] ?? null)) {
                $points[] = (float) $day[$quote];
            }
        }
        if ($points === []) {
            return null;
        }

        return [
            'price' => end($points),
            'previous' => count($points) > 1 ? $points[count($points) - 2] : null,
            'currency' => '',
            'points' => $points,
        ];
    }

    /**
     * @param array<int, string> $ids
     * @return array<string, array{raw: array<string, mixed>, gold: array<string, mixed>}>
     */
    private function fetchCoins(array $ids, string $currency): array
    {
        $rows = $this->remoteJson(
            'https://api.coingecko.com/api/v3/coins/markets?sparkline=true&price_change_percentage=24h'
            . '&vs_currency=' . rawurlencode($currency) . '&ids=' . rawurlencode(implode(',', $ids))
        );
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!is_array($row) || !is_string($row['id'] ?? null) || !is_numeric($row['current_price'] ?? null)) {
                continue;
            }
            $change = is_numeric($row['price_change_percentage_24h'] ?? null)
                ? (float) $row['price_change_percentage_24h']
                : 0.0;
            $points = array_map('floatval', is_array($row['sparkline_in_7d']['price'] ?? null)
                ? $row['sparkline_in_7d']['price']
                : []);
            $build = function (float $divisor) use ($row, $change, $points, $currency): array {
                $price = (float) $row['current_price'] / $divisor;
                $sampled = [];
                $count = count($points);
                $step = max(1, $count / self::POINTS);
                for ($i = 0; $i < $count; $i += $step) {
                    $sampled[] = round($points[(int) $i] / $divisor, 6);
                }

                return [
                    'price' => $price,
                    'previous' => $price / (1 + $change / 100),
                    'currency' => strtoupper($currency),
                    'points' => $sampled,
                ];
            };
            $out[$row['id']] = ['raw' => $build(1.0), 'gold' => $build(self::GRAMS_PER_OUNCE)];
        }

        return $out;
    }

    private function unavailable(): \WP_Error
    {
        return new \WP_Error('padangkita_quote_unavailable', __('Quote unavailable.', 'padangkita'), ['status' => 502]);
    }

    /**
     * @param array<string, mixed> $quote
     */
    private function respond(array $quote): \WP_REST_Response
    {
        $response = new \WP_REST_Response($quote);
        $response->header('Cache-Control', 'public, max-age=120');

        return $response;
    }

    /**
     * @param array<string, mixed> $result
     * @return array<string, mixed>|null
     */
    private function normalize(array $result): ?array
    {
        $meta = is_array($result['meta'] ?? null) ? $result['meta'] : [];
        $closes = $result['indicators']['quote'][0]['close'] ?? [];
        $stamps = is_array($result['timestamp'] ?? null) ? $result['timestamp'] : [];
        $offset = (int) ($meta['gmtoffset'] ?? 0);
        $points = [];
        $previous = null;
        $lastDay = null;
        foreach (is_array($closes) ? $closes : [] as $index => $close) {
            if (!is_numeric($close)) {
                continue;
            }
            $day = isset($stamps[$index]) ? intdiv((int) $stamps[$index] + $offset, 86400) : null;
            if ($lastDay !== null && $day !== $lastDay && $points !== []) {
                $previous = end($points);
            }
            $lastDay = $day;
            $points[] = (float) $close;
        }
        $price = $meta['regularMarketPrice'] ?? (end($points) ?: null);
        if (!is_numeric($price)) {
            return null;
        }
        if ($points !== [] && count($points) > self::POINTS) {
            $step = count($points) / self::POINTS;
            $sampled = [];
            for ($i = 0; $i < self::POINTS; $i++) {
                $sampled[] = $points[(int) floor($i * $step)];
            }
            $sampled[] = end($points);
            $points = $sampled;
        }

        return [
            'price' => (float) $price,
            'previous' => is_numeric($previous) ? (float) $previous : null,
            'currency' => is_string($meta['currency'] ?? null) ? $meta['currency'] : '',
            'points' => array_map(static fn(mixed $point): float => round((float) $point, 4), $points),
        ];
    }
}
