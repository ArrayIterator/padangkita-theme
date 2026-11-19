<?php
/**
 * Reader preferences stored in cookies and rendered on the server to avoid layout shifts.
 */
declare(strict_types=1);

namespace PadangKita\Setup;

final class Preferences
{
    public static function articleLayout(string $settingId, string $scope = 'archive'): string
    {
        $layout = get_theme_mod($settingId, 'grid') === 'list' ? 'list' : 'grid';
        if (!get_theme_mod('padangkita_enable_layout_switcher', true)) {
            return $layout;
        }
        $saved = isset($_COOKIE[self::layoutCookie($scope)]) && is_string($_COOKIE[self::layoutCookie($scope)])
            ? sanitize_key(wp_unslash($_COOKIE[self::layoutCookie($scope)]))
            : '';

        return in_array($saved, ['grid', 'list'], true) ? $saved : $layout;
    }

    public static function layoutCookie(string $scope): string
    {
        return 'padangkita_layout_' . sanitize_key($scope);
    }
}
