<?php
/**
 * Padangkita theme bootstrap.
 */
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

if (PHP_VERSION_ID < 80300) {
    add_action(
        'admin_notices',
        static function (): void {
            if (!current_user_can('manage_options')) {
                return;
            }
            echo '<div class="notice notice-error"><p>';
            echo esc_html__(
                'The Padangkita theme requires PHP 8.3 or newer. Please update PHP to activate the theme.',
                'padangkita'
            );
            echo '</p></div>';
        }
    );
    return;
}

$autoload = __DIR__ . '/vendor/autoload.php';
if (is_readable($autoload)) {
    require_once $autoload;
} else {
    spl_autoload_register(
        static function (string $class): void {
            $prefix = 'PadangKita\\';
            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $file = __DIR__ . '/inc/' .
                str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix))) .
                '.php';
            if (is_readable($file)) {
                require_once $file;
            }
        }
    );
}
if (defined('WP_DEBUG') && WP_DEBUG === true && file_exists(__DIR__ . '/.development.php')) {
    require_once __DIR__ . '/.development.php';
}

add_action(
    'after_setup_theme',
    static function (): void {
        $stackClass = 'TrayDigita\\WP\\Stack\\Source\\Stack';
        if (class_exists($stackClass)) {
            return;
        }
        add_action(
            'admin_notices',
            static function (): void {
                if (!current_user_can('activate_plugins')) {
                    return;
                }
                ?>
                <div class="notice notice-error">
                    <p>
                        <?php
                        echo esc_html__(
                            'TrayDigita Stack is inactive; its Padangkita integrations are unavailable.',
                            'padangkita'
                        );
                        ?>
                        <a href="<?php echo esc_url(admin_url('plugins.php')); ?>">
                            <?php esc_html_e('Manage plugins', 'padangkita'); ?>
                        </a>
                    </p>
                </div>
                <?php
            }
        );
    },
    1
);
define('PK_CDN_URL', 'https://i0.wp.com/imgcdn.padangkita.com');
define('PK_CDN_UP',  PK_CDN_URL . '/wp-content/uploads');   // path uploads tetap dipertahankan

function pk_cdn_replace($s) {
    if (!is_string($s) || $s === '') return $s;

    // 1. padangkita.com/wp-content/uploads -> i0.wp.com/imgcdn.padangkita.com/wp-content/uploads
    $s = preg_replace('#(?:https?:)?//(?:www\.)?padangkita\.com/wp-content/uploads#i', PK_CDN_UP, $s);

    // 2. Versi JSON (https:\/\/...)
    $s = preg_replace('#(?:https?:)?\\\\/\\\\/(?:www\.)?padangkita\.com\\\\/wp-content\\\\/uploads#i',
                      str_replace('/', '\\/', PK_CDN_UP), $s);

    // 3. imgcdn.padangkita.com langsung (tanpa i0.wp.com) -> lewat i0.wp.com
    $s = preg_replace('#(?<!i0\.wp\.com/)(?:https?:)?//imgcdn\.padangkita\.com/wp-content/uploads#i', PK_CDN_UP, $s);

    // 4. -scaled (dan -scaled-300x200) -> file utama
    $s = preg_replace(
        '#(imgcdn\.padangkita\.com[^\s"\'<>(),]*?)-scaled(?:-\d+x\d+)?(\.(?:jpe?g|png|gif|webp))#i',
        '$1$2',
        $s
    );

    return $s;
}

// 1. URL attachment (dipakai get_the_post_thumbnail_url, REST API, dll.)
add_filter('wp_get_attachment_url', 'pk_cdn_replace', 0);

// 2. wp_get_attachment_image_src() / get_the_post_thumbnail_url()
add_filter('wp_get_attachment_image_src', function ($image) {
    if (is_array($image) && !empty($image[0])) $image[0] = pk_cdn_replace($image[0]);
    return $image;
}, 0);

// 3. srcset
add_filter('wp_calculate_image_srcset', function ($sources) {
    if (!is_array($sources)) return $sources;
    foreach ($sources as &$s) $s['url'] = pk_cdn_replace($s['url']);
    return $sources;
}, 0);

// 4. Atribut <img> dan HTML thumbnail
add_filter('wp_get_attachment_image_attributes', function ($attr) {
    foreach (['src', 'srcset'] as $k) {
        if (!empty($attr[$k])) $attr[$k] = pk_cdn_replace($attr[$k]);
    }
    return $attr;
}, 0);
add_filter('post_thumbnail_html', 'pk_cdn_replace', 0);

// 5. Isi artikel, excerpt, widget
foreach (['the_content', 'the_excerpt', 'widget_text', 'widget_block_content'] as $h) {
    add_filter($h, 'pk_cdn_replace', 0);
}

// 6. Jaring pengaman: ganti semua URL di HTML final (og:image, JSON-LD, meta tema, dll.)
add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax()) return;
    header('X-CDN-Hook: on');   // untuk tes
    ob_start('pk_cdn_replace');
}, 0);

PadangKita\Theme::boot();
