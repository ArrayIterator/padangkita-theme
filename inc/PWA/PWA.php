<?php
/**
 * Optional installable PWA manifest and service worker.
 */
declare(strict_types=1);

namespace PadangKita\PWA;

final class PWA
{
    public function register(): void
    {
        add_action('init', [$this, 'addRewriteRules']);
        add_filter('query_vars', [$this, 'registerQueryVars']);
        add_action('template_redirect', [$this, 'serveEndpoints']);
        add_action('after_switch_theme', 'flush_rewrite_rules');
        add_action('wp_head', [$this, 'printHeadTags'], 2);
        add_action('wp_footer', [$this, 'printInstallPrompt'], 5);
    }

    public function addRewriteRules(): void
    {
        add_rewrite_rule(
            '^padangkita-manifest\.webmanifest$',
            'index.php?padangkita_manifest=1',
            'top'
        );
        add_rewrite_rule(
            '^padangkita-sw\.js$',
            'index.php?padangkita_service_worker=1',
            'top'
        );

        add_filter('redirect_canonical', function ($redirect_url) {
            $allowed = [
                'padangkita-manifest.webmanifest',
                'padangkita-sw.js'
            ];
            if (isset($_SERVER['REQUEST_URI']) && in_array(ltrim($_SERVER['REQUEST_URI'], '/', ), $allowed)) {
                return false;
            }
            return $redirect_url;
        });
    }

    /**
     * @param string[] $queryVars
     * @return string[]
     */
    public function registerQueryVars(array $queryVars): array
    {
        $queryVars[] = 'padangkita_manifest';
        $queryVars[] = 'padangkita_service_worker';

        return $queryVars;
    }

    public function serveEndpoints(): void
    {
        if (get_query_var('padangkita_manifest')) {
            $this->serveManifest();
        }
        if (get_query_var('padangkita_service_worker')) {
            $this->serveServiceWorker();
        }
    }

    public function printHeadTags(): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        if (!is_customize_preview()) {
            echo "<script>(function(){try{var m=window.matchMedia;if((m&&m('(display-mode:standalone)').matches)||(window.navigator&&window.navigator.standalone===true)||(document.referrer&&document.referrer.indexOf('android-app://')!==-1)||/[?&](?:source|utm_source)=pwa\\b/.test(location.search)){document.documentElement.classList.add('is-pwa-standalone');}}catch(e){}})();</script>\n";
        }

        $themeColor = sanitize_hex_color((string) get_theme_mod('padangkita_pwa_theme_color', '#052962'));
        printf(
            '<link rel="manifest" href="%s">' . "\n",
            esc_url(home_url('/padangkita-manifest.webmanifest'))
        );
        if ($themeColor !== null) {
            printf('<meta name="theme-color" content="%s">' . "\n", esc_attr($themeColor));
        }
        printf(
            '<meta name="padangkita-service-worker" content="%s">' . "\n",
            esc_url(home_url('/padangkita-sw.js'))
        );
    }

    public static function isButtonPosition(string $position): bool
    {
        if (!get_theme_mod('padangkita_pwa_enabled', false) || !get_theme_mod('padangkita_pwa_button_enabled', true)) {
            return false;
        }

        $style = (string) get_theme_mod('padangkita_pwa_button_style', 'float-bottom-right');

        return $style === $position;
    }

    public function printInstallPrompt(): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        if (get_theme_mod('padangkita_pwa_install_prompt', true)) {
            get_template_part('template-parts/pwa/install-prompt', null, ['screenshots' => $this->screenshots()]);
        }

        if (self::isButtonPosition('float-bottom-right')
            || self::isButtonPosition('float-bottom-left')
            || self::isButtonPosition('float-bottom-center')
            || self::isButtonPosition('float-bottom')
        ) {
            $style = (string) get_theme_mod('padangkita_pwa_button_style', 'float-bottom-right');
            get_template_part('template-parts/pwa/install-button', null, ['style' => $style]);
        }
    }

    /**
     * @return list<array{src: string, sizes: string, type: string, form_factor: string, label: string}>
     */
    private function screenshots(): array
    {
        $screenshots = [];
        for ($position = 1; $position <= 4; $position++) {
            $id = absint(get_theme_mod('padangkita_pwa_screenshot_' . $position, 0));
            $source = $id > 0 ? wp_get_attachment_image_src($id, 'full') : false;
            if (!is_array($source)) {
                continue;
            }
            [$url, $width, $height] = $source;
            $mime = (string) get_post_mime_type($id);
            $extension = pathinfo($url, PATHINFO_EXTENSION);
            if ($extension === '') {
                $extension = 'png';
            }
            if ($extension === 'jpg') {
                $extension = 'jpeg';
            }
            $default_type = 'image/'. $extension;
            $type = $mime ? $mime : $default_type;
            $screenshots[] = [
                'src' => (string) $url,
                'sizes' => $width . 'x' . $height,
                'type' => $type,
                'form_factor' => $width >= $height ? 'wide' : 'narrow',
                'label' => sprintf(
                    /* translators: 1: app name, 2: screenshot number. */
                    __('%1$s screenshot %2$d', 'padangkita'),
                    get_bloginfo('name'),
                    $position
                ),
            ];
        }

        return $screenshots;
    }

    private function isEnabled(): bool
    {
        return (bool) get_theme_mod('padangkita_pwa_enabled', false);
    }

    private function serveManifest(): never
    {
        if (!$this->isEnabled()) {
            status_header(404);
            exit;
        }

        $name = sanitize_text_field((string) get_theme_mod('padangkita_pwa_name', get_bloginfo('name')));
        $shortName = sanitize_text_field(
            (string) get_theme_mod('padangkita_pwa_short_name', get_bloginfo('name'))
        );
        $description = sanitize_textarea_field(
            (string) get_theme_mod('padangkita_pwa_description', get_bloginfo('description'))
        );
        $icon = esc_url_raw(
            (string) get_theme_mod('padangkita_pwa_icon', get_theme_file_uri('assets/icons/icon.svg'))
        );
        $iconPath = (string) wp_parse_url($icon, PHP_URL_PATH);
        $iconType = wp_check_filetype($iconPath)['type'] ?? 'image/svg+xml';
        $iconSizes = $iconType === 'image/svg+xml' ? 'any' : '512x512';
        $themeColor = sanitize_hex_color((string) get_theme_mod('padangkita_pwa_theme_color', '#052962'));
        $backgroundColor = sanitize_hex_color(
            (string) get_theme_mod('padangkita_pwa_background_color', '#FFFFFF')
        );
        $screenshots = $this->screenshots();
        $extension = pathinfo($iconPath, PATHINFO_EXTENSION);
        if ($extension === '') {
            $extension = 'png';
        }
        if ($extension === 'jpg') {
            $extension = 'jpeg';
        }
        if ($extension === 'svg') {
            $extension = 'svg+xml';
        }
        $default_type = 'image/'. $extension;
        $iconType = $iconType ? $iconType : $default_type;
        $manifest = [
            'id' => home_url('/'),
            'name' => $name !== '' ? $name : get_bloginfo('name'),
            'short_name' => $shortName !== '' ? $shortName : get_bloginfo('name'),
            'description' => $description,
            'start_url' => home_url('/?source=pwa'),
            'scope' => home_url('/'),
            'display' => 'standalone',
            'related_applications' => [
                [
                    'platform' => 'webapp',
                    'url' => home_url('/padangkita-manifest.webmanifest'),
                    'id' => home_url('/'),
                ],
            ],
            'background_color' => $backgroundColor ?: '#FFFFFF',
            'theme_color' => $themeColor ?: '#052962',
            'icons' => [
                [
                    'src' => $icon !== '' ? $icon : get_theme_file_uri('assets/icons/icon.svg'),
                    'sizes' => $iconSizes,
                    'type' => $iconType,
                    'purpose' => 'any maskable',
                ],
            ],
        ];
        if ($screenshots !== []) {
            $manifest['screenshots'] = $screenshots;
        }

        status_header(200);
        header('Content-Type: application/manifest+json; charset=utf-8');
        header('Cache-Control: public, max-age=300');
        echo wp_json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function serveServiceWorker(): never
    {
        if (!$this->isEnabled()) {
            status_header(404);
            exit;
        }

        $cacheName = 'padangkita-static-' . sanitize_key((string) wp_get_theme()->get('Version'));
        $cacheNameJson = wp_json_encode($cacheName);
        status_header(200);
        header('Content-Type: application/javascript; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Service-Worker-Allowed: ' . wp_parse_url(home_url('/'), PHP_URL_PATH));
        $script = 'const CACHE = ' . $cacheNameJson . ";\n";
        $script .= <<<'JS'
self.addEventListener("install", (event) => {
  event.waitUntil(caches.open(CACHE).then(() => self.skipWaiting()));
});
self.addEventListener("activate", (event) => {
  event.waitUntil(caches.keys().then((keys) => Promise.all(
    keys.filter((key) => key.startsWith("padangkita-static-") && key !== CACHE)
      .map((key) => caches.delete(key))
  )).then(() => self.clients.claim()));
});
self.addEventListener("fetch", (event) => {
  const request = event.request;
  const url = new URL(request.url);
  if (request.method !== "GET" || url.origin !== self.location.origin) return;
  if (request.mode === "navigate") {
    event.respondWith(fetch(request).catch(() => new Response(
      "<!doctype html><title>Offline</title><h1>You are offline</h1>",
      { status: 503, headers: { "Content-Type": "text/html; charset=utf-8" } }
    )));
    return;
  }
  if (!/\.(?:css|js|svg|png|jpe?g|webp|woff2?)$/i.test(url.pathname)) return;
  event.respondWith(caches.match(request).then((cached) => cached || fetch(request).then((response) => {
    if (response.ok) {
      const copy = response.clone();
      return caches.open(CACHE).then((cache) => cache.put(request, copy)).then(() => response);
    }
    return response;
  })));
});
JS;
        echo $script;
        exit;
    }
}
