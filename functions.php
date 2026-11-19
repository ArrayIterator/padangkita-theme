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

PadangKita\Theme::boot();
