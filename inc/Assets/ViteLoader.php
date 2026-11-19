<?php
/**
 * Vite development and production asset loader.
 */
declare(strict_types=1);

namespace PadangKita\Assets;

use TrayDigita\WP\Stack\Source\Libs\Resolver\ThemeDirUrl;

final class ViteLoader
{
    private const DEV_SERVER = 'http://localhost:5173';

    private const MANIFEST = 'dist/.vite/manifest.json';

    private ?bool $developmentServerAvailable = null;

    public function register(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueue']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminAssets']);
        add_action('customize_controls_enqueue_scripts', [$this, 'enqueueAdminAssets']);
        add_action('enqueue_block_editor_assets', [$this, 'enqueueBlockEditorAssets']);
        add_action('admin_init', [$this, 'handleLegacyWidgetPreviewAssets'], 5);
        add_filter('script_loader_tag', [$this, 'filterModuleScript'], 10, 3);
    }

    public function handleLegacyWidgetPreviewAssets(): void
    {
        if (empty($_GET['legacy-widget-preview'])) {
            return;
        }

        add_action('wp_head', function (): void {
            $this->enqueue();
            $editorCss = 'assets/css/editor.css';
            if (is_file($this->themeFilePath($editorCss))) {
                wp_enqueue_style(
                    'padangkita-editor-widgets',
                    $this->themeFileUri($editorCss),
                    ['padangkita-app'],
                    $this->assetVersion($editorCss)
                );
            }
        }, 1);
    }

    public function enqueue(): void
    {
        if (is_singular() && comments_open() && get_option('thread_comments')) {
            wp_enqueue_script('comment-reply');
            wp_script_add_data('comment-reply', 'strategy', 'defer');
        }
        wp_enqueue_style(
            'padangkita-style',
            $this->stylesheetUri(),
            [],
            $this->assetVersion('style.css')
        );

        if ($this->isDevelopmentServerAvailable()) {
            $this->enqueueDevelopmentAssets();
        } else {
            $this->enqueueProductionAssets();
        }
    }

    public function enqueueAdminAssets(string $hookSuffix = ''): void
    {
        $isCustomizer = current_action() === 'customize_controls_enqueue_scripts';
        $screen = $isCustomizer ? null : get_current_screen();
        $adminScreens = ['customize', 'widgets', 'nav-menus'];
        $isLegacyPreview = !empty($_GET['legacy-widget-preview']);
        if (!$isCustomizer && !$isLegacyPreview && ($screen === null || !in_array($screen->base, $adminScreens, true))) {
            return;
        }

        $adminDependencies = ['padangkita-select2', 'jquery'];
        if ($isCustomizer) {
            $adminDependencies[] = 'customize-controls';
        }
        if ($screen !== null && $screen->base === 'nav-menus') {
            $adminDependencies[] = 'wp-color-picker';
        }

        if ($this->isDevelopmentServerAvailable()) {
            wp_enqueue_script(
                'padangkita-select2',
                self::DEV_SERVER . '/node_modules/select2/dist/js/select2.full.min.js',
                ['jquery'],
                null,
                ['in_footer' => true]
            );
            wp_enqueue_script(
                'padangkita-vite-client',
                self::DEV_SERVER . '/@vite/client',
                [],
                null,
                ['in_footer' => true]
            );
            wp_enqueue_script(
                'padangkita-admin',
                self::DEV_SERVER . '/src/ts/admin.ts',
                array_merge(['padangkita-vite-client'], $adminDependencies),
                null,
                ['in_footer' => true]
            );

            return;
        }

        $manifestPath = $this->themeFilePath(self::MANIFEST);
        if (!is_readable($manifestPath)) {
            $this->reportAssetError(
                __(
                    'The Padangkita production asset manifest is missing. Run npm run build in the theme directory.',
                    'padangkita'
                )
            );
            return;
        }

        try {
            $manifest = json_decode(
                (string) file_get_contents($manifestPath),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $exception) {
            $this->reportAssetError(
                sprintf(
                    __('The Padangkita asset manifest is invalid: %s', 'padangkita'),
                    $exception->getMessage()
                )
            );
            return;
        }

        if (!is_array($manifest)) {
            $this->reportAssetError(__('The Padangkita asset manifest has an unexpected format.', 'padangkita'));
            return;
        }

        $select2Path = 'dist/vendor/select2.full.min.js';
        if (!is_file($this->themeFilePath($select2Path))) {
            $this->reportAssetError(
                __(
                    'The bundled Select2 library is missing. Run npm run build in the theme directory.',
                    'padangkita'
                )
            );
            return;
        }
        wp_enqueue_script(
            'padangkita-select2',
            $this->themeFileUri($select2Path),
            ['jquery'],
            $this->assetVersion($select2Path),
            ['in_footer' => true, 'strategy' => 'defer']
        );

        $this->enqueueManifestEntry($manifest, 'src/ts/admin.ts', 'admin', $adminDependencies);

        if ($isCustomizer || $isLegacyPreview || ($screen !== null && in_array($screen->base, ['widgets', 'customize'], true))) {
            wp_enqueue_style(
                'padangkita-style',
                $this->stylesheetUri(),
                [],
                $this->assetVersion('style.css')
            );
            $this->enqueueManifestEntry($manifest, 'src/css/app.css', 'style');
            $this->enqueueManifestEntry($manifest, 'src/ts/main.ts', 'main');

            $editorCss = 'assets/css/editor.css';
            if (is_file($this->themeFilePath($editorCss))) {
                wp_enqueue_style(
                    'padangkita-editor-widgets',
                    $this->themeFileUri($editorCss),
                    ['padangkita-app'],
                    $this->assetVersion($editorCss)
                );
            }
        }
    }

    public function enqueueBlockEditorAssets(): void
    {
        wp_enqueue_style(
            'padangkita-style',
            $this->stylesheetUri(),
            [],
            $this->assetVersion('style.css')
        );

        if ($this->isDevelopmentServerAvailable()) {
            wp_enqueue_style(
                'padangkita-app',
                self::DEV_SERVER . '/src/css/app.css',
                ['padangkita-style'],
                null
            );
            wp_enqueue_script(
                'padangkita-main',
                self::DEV_SERVER . '/src/ts/main.ts',
                ['padangkita-vite-client'],
                null,
                ['in_footer' => true]
            );
            return;
        }

        $manifestPath = $this->themeFilePath(self::MANIFEST);
        if (!is_readable($manifestPath)) {
            return;
        }
        try {
            $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return;
        }
        if (!is_array($manifest)) {
            return;
        }

        $this->enqueueManifestEntry($manifest, 'src/css/app.css', 'style');
        $this->enqueueManifestEntry($manifest, 'src/ts/main.ts', 'main');

        $editorCss = 'assets/css/editor.css';
        if (is_file($this->themeFilePath($editorCss))) {
            wp_enqueue_style(
                'padangkita-editor-widgets',
                $this->themeFileUri($editorCss),
                ['padangkita-app'],
                $this->assetVersion($editorCss)
            );
        }
    }

    public function filterModuleScript(string $tag, string $handle, string $src): string
    {
        $moduleHandles = [
            'padangkita-vite-client',
            'padangkita-main',
            'padangkita-admin',
            'padangkita-customizer-preview',
        ];
        if (!in_array($handle, $moduleHandles, true)) {
            return $tag;
        }

        $sourceTag = '/<script\b(?=[^>]*\ssrc=)([^>]*)>/';
        if (preg_match($sourceTag, $tag) !== 1) {
            return $tag;
        }

        return (string) preg_replace_callback(
            $sourceTag,
            static function (array $matches): string {
                $attributes = $matches[1];
                if (preg_match('/\stype=/', $attributes) !== 1) {
                    $attributes = ' type="module"' . $attributes;
                }
                if (preg_match('/\sdefer(?:\s|=|$)/', $attributes) !== 1) {
                    $attributes = ' defer' . $attributes;
                }

                return '<script' . $attributes . '>';
            },
            $tag,
            1
        );
    }

    private function enqueueDevelopmentAssets(): void
    {
        wp_enqueue_script(
            'padangkita-vite-client',
            self::DEV_SERVER . '/@vite/client',
            [],
            null,
            ['in_footer' => true]
        );
        wp_enqueue_script(
            'padangkita-main',
            self::DEV_SERVER . '/src/ts/main.ts',
            ['padangkita-vite-client'],
            null,
            ['in_footer' => true]
        );
        wp_enqueue_style(
            'padangkita-app',
            self::DEV_SERVER . '/src/css/app.css',
            ['padangkita-style'],
            null
        );

        if (is_customize_preview()) {
            wp_enqueue_script(
                'padangkita-customizer-preview',
                self::DEV_SERVER . '/src/ts/customizer-preview.ts',
                ['padangkita-vite-client', 'customize-preview'],
                null,
                ['in_footer' => true]
            );
        }
    }

    private function enqueueProductionAssets(): void
    {
        $manifestPath = $this->themeFilePath(self::MANIFEST);
        if (!is_readable($manifestPath)) {
            $this->reportAssetError(
                __(
                    'The Padangkita production asset manifest is missing. Run npm run build in the theme directory.',
                    'padangkita'
                )
            );
            return;
        }

        try {
            $manifest = json_decode(
                (string) file_get_contents($manifestPath),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $exception) {
            $this->reportAssetError(
                sprintf(
                    /* translators: %s: JSON error message */
                    __('The Padangkita asset manifest is invalid: %s', 'padangkita'),
                    $exception->getMessage()
                )
            );
            return;
        }

        if (!is_array($manifest)) {
            $this->reportAssetError(__('The Padangkita asset manifest has an unexpected format.', 'padangkita'));
            return;
        }

        $this->enqueueManifestEntry($manifest, 'src/css/app.css', 'style');
        $this->enqueueManifestEntry($manifest, 'src/ts/main.ts', 'main');

        if (is_customize_preview()) {
            $this->enqueueManifestEntry($manifest, 'src/ts/customizer-preview.ts', 'customizer-preview');
        }
    }

    /**
     * @param array<string, mixed> $manifest
     */
    private function enqueueManifestEntry(
        array $manifest,
        string $entry,
        string $type,
        array $adminDependencies = ['padangkita-select2', 'jquery']
    ): void {
        $asset = $manifest[$entry] ?? null;
        if (!is_array($asset)) {
            $this->reportAssetError(
                sprintf(
                    __('The Padangkita asset manifest does not contain %s.', 'padangkita'),
                    $entry
                )
            );
            return;
        }

        if ($type === 'style') {
            $file = $asset['file'] ?? null;
            if (!is_string($file)) {
                $this->reportAssetError(__('The Padangkita stylesheet entry is invalid.', 'padangkita'));
                return;
            }
            $relativePath = 'dist/' . $file;
            if (!is_file($this->themeFilePath($relativePath))) {
                $this->reportAssetError(
                    sprintf(
                        __('A Padangkita build asset is missing: %s.', 'padangkita'),
                        $relativePath
                    )
                );
                return;
            }
            wp_enqueue_style(
                'padangkita-app',
                $this->themeFileUri($relativePath),
                ['padangkita-style'],
                $this->assetVersion($relativePath)
            );
            return;
        }

        $file = $asset['file'] ?? null;
        if (!is_string($file)) {
            $this->reportAssetError(__('A Padangkita script entry is invalid.', 'padangkita'));
            return;
        }
        $relativePath = 'dist/' . $file;
        if (!is_file($this->themeFilePath($relativePath))) {
            $this->reportAssetError(
                sprintf(
                    __('A Padangkita build asset is missing: %s.', 'padangkita'),
                    $relativePath
                )
            );
            return;
        }
        $handle = $type === 'main' ? 'padangkita-main' : 'padangkita-customizer-preview';
        if ($type === 'admin') {
            $handle = 'padangkita-admin';
        }
        $dependencies = match ($type) {
            'admin' => $adminDependencies,
            'customizer-preview' => ['customize-preview'],
            default => [],
        };
        wp_enqueue_script(
            $handle,
            $this->themeFileUri($relativePath),
            $dependencies,
            $this->assetVersion($relativePath),
            ['in_footer' => true, 'strategy' => 'defer']
        );

        $cssFiles = $asset['css'] ?? [];
        if (!is_array($cssFiles)) {
            $this->reportAssetError(__('A Padangkita script has an invalid CSS asset list.', 'padangkita'));
            return;
        }
        foreach ($cssFiles as $index => $cssFile) {
            if (!is_string($cssFile)) {
                continue;
            }
            $cssPath = 'dist/' . $cssFile;
            if (!is_file($this->themeFilePath($cssPath))) {
                $this->reportAssetError(
                    sprintf(
                        __('A Padangkita build asset is missing: %s.', 'padangkita'),
                        $cssPath
                    )
                );
                continue;
            }
            wp_enqueue_style(
                'padangkita-' . $type . '-css-' . (string) $index,
                $this->themeFileUri($cssPath),
                $type === 'admin' ? [] : ['padangkita-style'],
                $this->assetVersion($cssPath)
            );
        }
    }

    private function isDevelopmentServerAvailable(): bool
    {
        if ($this->developmentServerAvailable !== null) {
            return $this->developmentServerAvailable;
        }
        if (!defined('VITE_DEVELOPMENT') || !VITE_DEVELOPMENT) {
            return $this->developmentServerAvailable = false;
        }

        $response = wp_remote_get(
            self::DEV_SERVER . '/@vite/client',
            ['timeout' => 0.25, 'redirection' => 0]
        );
        $this->developmentServerAvailable = !is_wp_error($response)
            && wp_remote_retrieve_response_code($response) === 200;

        return $this->developmentServerAvailable;
    }

    private function assetVersion(string $relativePath): string
    {
        $path = $this->themeFilePath($relativePath);
        return is_file($path) ? (string) filemtime($path) : wp_get_theme()->get('Version');
    }

    private function themeFilePath(string $relativePath): string
    {
        if (class_exists(ThemeDirUrl::class)) {
            return ThemeDirUrl::styleSheetDirectory($relativePath);
        }

        return get_theme_file_path($relativePath);
    }

    private function themeFileUri(string $relativePath): string
    {
        if (class_exists(ThemeDirUrl::class)) {
            return ThemeDirUrl::styleSheetUri($relativePath);
        }

        return get_theme_file_uri($relativePath);
    }

    private function stylesheetUri(): string
    {
        if (class_exists(ThemeDirUrl::class)) {
            return ThemeDirUrl::styleSheetUri('style.css');
        }

        return get_stylesheet_uri();
    }

    private function reportAssetError(string $message): void
    {
        add_action(
            'admin_notices',
            static function () use ($message): void {
                if (!current_user_can('manage_options')) {
                    return;
                }
                printf(
                    '<div class="notice notice-error"><p>%s</p></div>',
                    esc_html($message)
                );
            }
        );
        error_log('Padangkita: ' . wp_strip_all_tags($message));
    }
}
