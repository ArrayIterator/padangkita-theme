<?php
/**
 * Theme updates from GitHub releases.
 */
declare(strict_types=1);

namespace PadangKita\Updater;

use stdClass;
use Throwable;

final class Updater
{
    public const STYLESHEET = 'padangkita';

    public const REPO_URL = 'https://github.com/ArrayIterator/padangkita-theme';

    private const RELEASE_URL = 'https://api.github.com/repos/ArrayIterator/padangkita-theme/releases/latest';

    private const TRANSIENT = 'padangkita_theme_update_release';

    private const CACHE_TTL = 900;

    public function register(): void
    {
        add_filter('update_themes_github.com', [$this, 'updateTheme'], 10, 3);
        add_filter('pre_set_site_transient_update_themes', [$this, 'checkForUpdates']);
        add_filter('site_transient_update_themes', [$this, 'pruneStaleUpdate']);
        add_filter('themes_api', [$this, 'themeApi'], 10, 3);
        add_filter('auto_update_theme', [$this, 'autoUpdate'], 10, 2);
        add_action('upgrader_process_complete', [$this, 'afterUpgrade'], 10, 2);
    }

    public static function clearCache(): void
    {
        delete_site_transient(self::TRANSIENT);
    }

    public static function currentVersion(): string
    {
        try {
            $theme = wp_get_theme(self::STYLESHEET);
            $version = $theme->exists() ? (string) $theme->get('Version') : '';
            return self::isVersion($version) ? $version : '0.0.0';
        } catch (Throwable $error) {
            return '0.0.0';
        }
    }

    public static function isVersion(string $version): bool
    {
        return preg_match('/^\d+\.\d+\.\d+$/', $version) === 1;
    }

    public static function isNewer(string $current, string $remote): bool
    {
        return self::isVersion($current) && self::isVersion($remote)
            && version_compare($current, $remote, '<');
    }

    /**
     * @param array<string, mixed> $release
     * @return array{version: string, package: string, url: string, body: string, published_at: string}|null
     */
    public static function parseRelease(array $release): ?array
    {
        try {
            $version = ltrim(trim((string) ($release['tag_name'] ?? '')), 'vV');
            if (!self::isVersion($version) || !empty($release['draft']) || !empty($release['prerelease'])) {
                return null;
            }

            $package = '';
            foreach ((array) ($release['assets'] ?? []) as $asset) {
                if (!is_array($asset)) {
                    continue;
                }
                $name = (string) ($asset['name'] ?? '');
                $url = (string) ($asset['browser_download_url'] ?? '');
                if ($name === 'padangkita-' . $version . '.zip' && self::isPackageUrl($url)) {
                    $package = $url;
                    break;
                }
            }
            if ($package === '') {
                return null;
            }

            $url = (string) ($release['html_url'] ?? '');
            if (!self::isRepoUrl($url)) {
                $url = self::REPO_URL . '/releases/tag/v' . $version;
            }

            return [
                'version' => $version,
                'package' => $package,
                'url' => $url,
                'body' => (string) ($release['body'] ?? ''),
                'published_at' => (string) ($release['published_at'] ?? ''),
            ];
        } catch (Throwable $error) {
            return null;
        }
    }

    private static function isPackageUrl(string $url): bool
    {
        $parts = parse_url($url);
        return is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && ($parts['host'] ?? '') === 'github.com'
            && str_starts_with(
                (string) ($parts['path'] ?? ''),
                '/ArrayIterator/padangkita-theme/releases/download/'
            );
    }

    private static function isRepoUrl(string $url): bool
    {
        $parts = parse_url($url);
        return is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && ($parts['host'] ?? '') === 'github.com'
            && str_starts_with((string) ($parts['path'] ?? ''), '/ArrayIterator/padangkita-theme');
    }

    /**
     * @return array{version: string, package: string, url: string, body: string, published_at: string}|null
     */
    private static function latestRelease(): ?array
    {
        try {
            $cached = get_site_transient(self::TRANSIENT);
            if (is_array($cached) && isset($cached['time'])
                && time() - (int) $cached['time'] < self::CACHE_TTL
            ) {
                return is_array($cached['release'] ?? null) ? $cached['release'] : null;
            }

            $response = wp_remote_get(
                self::RELEASE_URL,
                [
                    'timeout' => 5,
                    'headers' => [
                        'Accept' => 'application/vnd.github+json',
                        'User-Agent' => 'padangkita-theme/' . self::currentVersion(),
                    ],
                ]
            );
            if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
                set_site_transient(
                    self::TRANSIENT,
                    ['time' => time(), 'release' => null],
                    self::CACHE_TTL
                );
                return null;
            }

            $decoded = json_decode(wp_remote_retrieve_body($response), true);
            $release = is_array($decoded) ? self::parseRelease($decoded) : null;
            set_site_transient(
                self::TRANSIENT,
                ['time' => time(), 'release' => $release],
                self::CACHE_TTL
            );
            return $release;
        } catch (Throwable $error) {
            return null;
        }
    }

    public function checkForUpdates(mixed $transient): mixed
    {
        try {
            if (!is_object($transient) || empty($transient->checked)) {
                return $transient;
            }
            if (is_array($transient->response ?? null)) {
                unset($transient->response[self::STYLESHEET]);
            }

            $release = self::latestRelease();
            if ($release === null || !self::isNewer(self::currentVersion(), $release['version'])) {
                return $transient;
            }

            if (!is_array($transient->response ?? null)) {
                $transient->response = [];
            }
            $transient->response[self::STYLESHEET] = [
                'theme' => self::STYLESHEET,
                'new_version' => $release['version'],
                'url' => $release['url'],
                'package' => $release['package'],
                'requires' => '6.5',
                'requires_php' => '8.3',
            ];
            return $transient;
        } catch (Throwable $error) {
            return $transient;
        }
    }

    public function updateTheme(mixed $update, mixed $themeData = null, mixed $theme = null): mixed
    {
        try {
            if ((string) $theme !== self::STYLESHEET) {
                return $update;
            }
            $release = self::latestRelease();
            if ($release === null || !self::isNewer(self::currentVersion(), $release['version'])) {
                return false;
            }
            return [
                'theme' => self::STYLESHEET,
                'new_version' => $release['version'],
                'url' => $release['url'],
                'package' => $release['package'],
                'requires' => '6.5',
                'requires_php' => '8.3',
            ];
        } catch (Throwable $error) {
            return false;
        }
    }

    public function pruneStaleUpdate(mixed $transient): mixed
    {
        try {
            if (!is_object($transient) || !is_array($transient->response ?? null)) {
                return $transient;
            }
            $entry = $transient->response[self::STYLESHEET] ?? null;
            $offered = is_array($entry) ? (string) ($entry['new_version'] ?? '') : '';
            if ($offered !== '' && !self::isNewer(self::currentVersion(), $offered)) {
                unset($transient->response[self::STYLESHEET]);
                if (is_array($transient->checked ?? null)) {
                    $transient->checked[self::STYLESHEET] = self::currentVersion();
                }
            }
            return $transient;
        } catch (Throwable $error) {
            return $transient;
        }
    }

    public function afterUpgrade(mixed $upgrader = null, mixed $options = null): void
    {
        try {
            if (!is_array($options) || ($options['type'] ?? '') !== 'theme') {
                return;
            }
            $themes = (array) ($options['themes'] ?? []);
            if (isset($options['theme'])) {
                $themes[] = $options['theme'];
            }
            if (in_array(self::STYLESHEET, $themes, true)) {
                self::clearCache();
                delete_site_transient('update_themes');
            }
        } catch (Throwable $error) {
            return;
        }
    }

    public function themeApi(mixed $result, mixed $action = null, mixed $args = null): mixed
    {
        try {
            if ($action !== 'theme_information' || !is_object($args)
                || ($args->slug ?? '') !== self::STYLESHEET
            ) {
                return $result;
            }

            $release = self::latestRelease();
            $info = new stdClass();
            $info->name = 'Padangkita';
            $info->slug = self::STYLESHEET;
            $info->version = $release['version'] ?? self::currentVersion();
            $info->author = '<a href="https://padangkita.com">Padangkita</a>';
            $info->homepage = self::REPO_URL;
            $info->requires = '6.5';
            $info->requires_php = '8.3';
            $info->download_link = $release['package'] ?? '';
            $info->last_updated = $release['published_at'] ?? '';
            $info->sections = [
                'description' => '<p>' . esc_html__(
                    'A responsive editorial news theme with a modern homepage, article layouts, and customizable brand colors.',
                    'padangkita'
                ) . '</p>',
                'changelog' => $release !== null && $release['body'] !== ''
                    ? '<pre>' . esc_html($release['body']) . '</pre>'
                    : '<p>' . esc_html__('See the GitHub release notes.', 'padangkita') . '</p>',
            ];
            return $info;
        } catch (Throwable $error) {
            return $result;
        }
    }

    public function autoUpdate(mixed $update, mixed $item): mixed
    {
        try {
            $theme = '';
            if (is_array($item)) {
                $theme = (string) ($item['theme'] ?? '');
            } elseif (is_object($item)) {
                $theme = (string) ($item->theme ?? '');
            }
            return $theme === self::STYLESHEET ? true : $update;
        } catch (Throwable $error) {
            return $update;
        }
    }

}
