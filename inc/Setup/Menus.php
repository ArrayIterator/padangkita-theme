<?php
/**
 * Theme navigation menus.
 */
declare(strict_types=1);

namespace PadangKita\Setup;

final class Menus
{
    public static function register(): void
    {
        register_nav_menus(
            [
                'primary' => __('Primary Navigation', 'padangkita'),
                'mobile' => __('Mobile Navigation', 'padangkita'),
                'top-bar' => __('Top Bar Navigation', 'padangkita'),
                'footer' => __('Footer Navigation', 'padangkita'),
                'footer-secondary' => __('Secondary Footer Navigation', 'padangkita'),
            ]
        );
    }
}
