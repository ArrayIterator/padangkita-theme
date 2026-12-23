<?php
/**
 * Accessible inline references to the theme's IcoMoon sprite.
 */
declare(strict_types=1);

namespace PadangKita\Icons;

use TrayDigita\WP\Stack\Source\Libs\Resolver\ThemeDirUrl;

final class Icon
{
    private const ICONS = [
        'search',
        'menu',
        'close',
        'clock',
        'user',
        'share',
        'chevron-right',
        'tag',
        'flame',
        'home',
        'newspaper',
        'mail',
        'calendar',
        'location',
        'facebook',
        'whatsapp',
        'x',
        'tiktok',
        'link',
        'copy',
        'print',
        'bookmark',
        'trending-up',
        'eye',
        'arrow-left',
        'arrow-right',
    ];

    private static ?array $materialIcons = null;

    private static ?array $allNames = null;

    /**
     * @return string[]
     */
    public static function names(): array
    {
        if (self::$allNames !== null) {
            return self::$allNames;
        }
        $materialNames = array_map(
            static fn(string $name): string => 'material:' . $name,
            self::materialNames()
        );

        return self::$allNames = array_merge(self::ICONS, $materialNames);
    }

    public static function isAvailable(string $name): bool
    {
        if (in_array($name, self::ICONS, true)) {
            return true;
        }

        return str_starts_with($name, 'material:')
            && in_array(substr($name, 9), self::materialNames(), true);
    }

    public static function render(string $name, array $attrs = []): string
    {
        if (in_array($name, self::ICONS, true)) {
            $spriteUrl = self::spriteUrl();
            $symbol = 'icon-' . $name;
        } elseif (str_starts_with($name, 'material:')) {
            $materialName = substr($name, 9);
            if (!in_array($materialName, self::materialNames(), true)) {
                return '';
            }
            $spriteUrl = self::materialSpriteUrl();
            $symbol = 'material-' . $materialName;
        } else {
            return '';
        }

        $class = 'icon icon-' . str_replace(':', '-', $name);
        if (isset($attrs['class']) && is_string($attrs['class'])) {
            $class .= ' ' . $attrs['class'];
        }
        $ariaLabel = isset($attrs['aria-label']) && is_scalar($attrs['aria-label'])
            ? (string) $attrs['aria-label']
            : null;
        $ariaLabelledBy = isset($attrs['aria-labelledby']) && is_scalar($attrs['aria-labelledby'])
            ? (string) $attrs['aria-labelledby']
            : null;
        $attributes = [
            'class' => $class,
            'role' => empty($ariaLabel) && empty($ariaLabelledBy) ? null : 'img',
            'aria-hidden' => empty($ariaLabel) && empty($ariaLabelledBy) ? 'true' : null,
            'aria-label' => $ariaLabel,
            'aria-labelledby' => $ariaLabelledBy,
            'focusable' => 'false',
        ];

        foreach ($attrs as $key => $value) {
            if (in_array($key, ['class', 'aria-label', 'aria-labelledby'], true)) {
                continue;
            }
            if (preg_match('/^data-[a-z0-9_-]+$/', (string) $key) === 1 && is_scalar($value)) {
                $attributes[$key] = (string) $value;
            }
        }

        $htmlAttributes = '';
        foreach ($attributes as $key => $value) {
            if ($value === null || $value === false) {
                continue;
            }
            $htmlAttributes .= sprintf(' %s="%s"', esc_attr((string) $key), esc_attr((string) $value));
        }

        return sprintf(
            '<svg%s><use href="%s#%s"></use></svg>',
            $htmlAttributes,
            esc_url($spriteUrl),
            esc_attr($symbol)
        );
    }

    public static function spriteUrl(): string
    {
        return class_exists(ThemeDirUrl::class)
            ? ThemeDirUrl::styleSheetUri('assets/icons/symbol-defs-v1.0.17.svg')
            : get_theme_file_uri('assets/icons/symbol-defs-v1.0.17.svg');
    }

    /**
     * @return string[]
     */
    public static function materialNames(): array
    {
        if (self::$materialIcons !== null) {
            return self::$materialIcons;
        }

        $path = class_exists(ThemeDirUrl::class)
            ? ThemeDirUrl::styleSheetDirectory('assets/icons/material-icons.json')
            : get_theme_file_path('assets/icons/material-icons.json');
        if (!is_readable($path)) {
            error_log('Padangkita: the generated Material Icons catalog is missing. Run npm run icons:generate.');
            return self::$materialIcons = [];
        }

        $names = json_decode((string) file_get_contents($path), true);
        if (!is_array($names)) {
            error_log('Padangkita: the generated Material Icons catalog is invalid.');
            return self::$materialIcons = [];
        }

        return self::$materialIcons = array_values(
            array_filter($names, static fn($name): bool => is_string($name) && $name !== '')
        );
    }

    public static function materialSpriteUrl(): string
    {
        return class_exists(ThemeDirUrl::class)
            ? ThemeDirUrl::styleSheetUri('assets/icons/material-icons-v1.0.17.svg')
            : get_theme_file_uri('assets/icons/material-icons-v1.0.17.svg');
    }

    public static function preload(): void
    {
        printf(
            '<link rel="preload" href="%s" as="image" type="image/svg+xml">' . "\n",
            esc_url(self::spriteUrl())
        );
    }
}
