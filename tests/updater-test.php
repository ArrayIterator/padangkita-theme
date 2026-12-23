<?php
declare(strict_types=1);

$GLOBALS['transients'] = [];
$GLOBALS['remote'] = null;
$GLOBALS['remote_calls'] = 0;

function get_site_transient(string $key): mixed
{
    return $GLOBALS['transients'][$key] ?? false;
}

function set_site_transient(string $key, mixed $value, int $ttl = 0): bool
{
    $GLOBALS['transients'][$key] = $value;
    return true;
}

function delete_site_transient(string $key): bool
{
    unset($GLOBALS['transients'][$key]);
    return true;
}

function wp_remote_get(string $url, array $args = []): mixed
{
    $GLOBALS['remote_calls']++;
    $GLOBALS['remote_url'] = $url;
    $GLOBALS['remote_args'] = $args;
    return $GLOBALS['remote'];
}

function is_wp_error(mixed $value): bool
{
    return $value instanceof WP_Error;
}

function wp_remote_retrieve_response_code(mixed $response): int
{
    return (int) ($response['code'] ?? 0);
}

function wp_remote_retrieve_body(mixed $response): string
{
    return (string) ($response['body'] ?? '');
}

function wp_get_theme(string $stylesheet): object
{
    return new class {
        public function exists(): bool
        {
            return true;
        }

        public function get(string $header): string
        {
            return $header === 'Version' ? '1.0.6' : '';
        }
    };
}

function esc_html(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_html__(string $text, string $domain = 'default'): string
{
    return esc_html($text);
}

class WP_Error
{
}

require dirname(__DIR__) . '/inc/Updater/Updater.php';

use PadangKita\Updater\Updater;

$failures = 0;
$check = static function (bool $ok, string $label) use (&$failures): void {
    echo ($ok ? 'PASS' : 'FAIL') . ' ' . $label . PHP_EOL;
    if (!$ok) {
        $failures++;
    }
};

$release = [
    'tag_name' => 'v1.0.7',
    'html_url' => 'https://github.com/ArrayIterator/padangkita-theme/releases/tag/v1.0.7',
    'body' => 'Notes <b>here</b>',
    'published_at' => '2026-12-14T00:00:00Z',
    'assets' => [
        [
            'name' => 'padangkita-1.0.7.zip',
            'browser_download_url' => 'https://github.com/ArrayIterator/padangkita-theme/releases/download/v1.0.7/padangkita-1.0.7.zip',
        ],
    ],
];

$parsed = Updater::parseRelease($release);
$check($parsed !== null && $parsed['version'] === '1.0.7', 'parse release version');
$check(Updater::isNewer('1.0.6', '1.0.7'), 'newer version detected');
$check(!Updater::isNewer('1.0.6', '1.0.6'), 'same version not newer');
$check(!Updater::isNewer('1.0.6', '1.0'), 'non-semver rejected');

$bad = $release;
$bad['assets'][0]['browser_download_url'] = 'https://evil.example/padangkita-1.0.7.zip';
$check(Updater::parseRelease($bad) === null, 'foreign asset host rejected');

$bad = $release;
$bad['tag_name'] = 'nightly';
$check(Updater::parseRelease($bad) === null, 'non-semver tag rejected');

$bad = $release;
$bad['prerelease'] = true;
$check(Updater::parseRelease($bad) === null, 'prerelease rejected');

$GLOBALS['remote'] = ['code' => 200, 'body' => json_encode($release)];
$updater = new Updater();
$transient = new stdClass();
$transient->checked = ['padangkita' => '1.0.6'];
$transient->response = [];
$result = $updater->checkForUpdates($transient);
$check(
    ($result->response['padangkita']['new_version'] ?? '') === '1.0.7',
    'update transient injected for padangkita stylesheet'
);
$check(
    ($result->response['padangkita']['package'] ?? '') === $release['assets'][0]['browser_download_url'],
    'package is the release zip asset'
);
$check($GLOBALS['remote_calls'] === 1, 'one GitHub request');
$check(($GLOBALS['remote_args']['timeout'] ?? 0) === 5, 'short timeout');

$transient2 = new stdClass();
$transient2->checked = ['padangkita' => '1.0.6'];
$transient2->response = [];
$updater->checkForUpdates($transient2);
$check($GLOBALS['remote_calls'] === 1, 'second check served from 15 minute cache');

$info = $updater->themeApi(false, 'theme_information', (object) ['slug' => 'padangkita']);
$check(is_object($info) && $info->version === '1.0.7', 'theme info version');
$check(
    is_object($info) && str_contains($info->sections['changelog'], '&lt;b&gt;'),
    'changelog escaped'
);
$check(
    $updater->themeApi('keep', 'theme_information', (object) ['slug' => 'other']) === 'keep',
    'other theme info untouched'
);

$check($updater->autoUpdate(false, ['theme' => 'padangkita']) === true, 'auto-update on for padangkita');
$check($updater->autoUpdate(false, ['theme' => 'other']) === false, 'auto-update untouched for other themes');
$check(
    $updater->autoUpdate(null, (object) ['theme' => 'padangkita']) === true,
    'auto-update object item handled'
);

Updater::clearCache();
$GLOBALS['remote'] = new WP_Error();
$transient3 = new stdClass();
$transient3->checked = ['padangkita' => '1.0.6'];
$transient3->response = ['padangkita' => ['new_version' => '9.9.9']];
$result3 = $updater->checkForUpdates($transient3);
$check(!isset($result3->response['padangkita']), 'failed check injects nothing');

$stale = new stdClass();
$stale->checked = ['padangkita' => '1.0.6'];
$stale->response = ['padangkita' => ['new_version' => '1.0.6']];
$pruned = $updater->pruneStaleUpdate($stale);
$check(!isset($pruned->response['padangkita']), 'stale same-version update pruned on transient read');
$source = file_get_contents(dirname(__DIR__) . '/inc/Updater/Updater.php');
$check(!str_contains($source, 'admin_notices'), 'no custom admin notice, standard theme update screens only');

echo $failures === 0 ? 'ALL PASS' . PHP_EOL : $failures . ' FAILURES' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
