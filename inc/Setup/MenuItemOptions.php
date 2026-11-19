<?php
/**
 * Per-item navigation icon and color controls.
 */
declare(strict_types=1);

namespace PadangKita\Setup;

use PadangKita\Icons\Icon;

final class MenuItemOptions
{
    public function register(): void
    {
        add_action('wp_nav_menu_item_custom_fields', [$this, 'renderFields'], 10, 5);
        add_action('wp_update_nav_menu_item', [$this, 'saveFields'], 10, 3);
        add_filter('nav_menu_item_title', [$this, 'renderIcon'], 10, 4);
        add_filter('nav_menu_link_attributes', [$this, 'addColor'], 10, 4);
        add_action('admin_enqueue_scripts', [$this, 'enqueueColorPicker']);
        add_action('admin_footer-nav-menus.php', [$this, 'renderIconSuggestions']);
    }

    public function renderFields(
        int $itemId,
        \WP_Post $item,
        int $depth,
        \stdClass $args,
        int $currentObjectId
    ): void {
        $icon = (string) get_post_meta($itemId, '_padangkita_menu_icon', true);
        $storedColor = sanitize_hex_color((string) get_post_meta($itemId, '_padangkita_menu_color', true));
        $color = is_string($storedColor) ? $storedColor : '';
        ?>
        <p class="description description-wide">
            <label for="edit-menu-item-padangkita-icon-picker-<?php echo esc_attr((string) $itemId); ?>">
                <?php esc_html_e('Padangkita icon', 'padangkita'); ?>
            </label>
            <input
                id="edit-menu-item-padangkita-icon-<?php echo esc_attr((string) $itemId); ?>"
                data-menu-icon-value
                name="padangkita_menu_icon[<?php echo esc_attr((string) $itemId); ?>]"
                type="hidden"
                value="<?php echo esc_attr($icon); ?>"
            >
            <button
                class="button padangkita-menu-icon-picker"
                id="edit-menu-item-padangkita-icon-picker-<?php echo esc_attr((string) $itemId); ?>"
                type="button"
                data-menu-icon-picker
                aria-label="<?php esc_attr_e('Choose menu icon', 'padangkita'); ?>"
            >
                <span class="padangkita-menu-icon-preview" data-menu-icon-preview>
                    <?php echo Icon::isAvailable($icon) ? Icon::render($icon) : ''; ?>
                </span>
                <?php esc_html_e('Choose icon', 'padangkita'); ?>
            </button>
        </p>
        <p class="description description-wide">
            <label for="edit-menu-item-padangkita-color-<?php echo esc_attr((string) $itemId); ?>">
                <?php esc_html_e('Padangkita link color', 'padangkita'); ?><br>
                <input
                    class="widefat padangkita-menu-color"
                    id="edit-menu-item-padangkita-color-<?php echo esc_attr((string) $itemId); ?>"
                    name="padangkita_menu_color[<?php echo esc_attr((string) $itemId); ?>]"
                    type="text"
                    value="<?php echo esc_attr($color); ?>"
                    data-menu-color
                >
            </label>
            <span
                class="padangkita-menu-color-preview"
                data-menu-color-preview
                style="<?php echo $color !== '' ? 'color:' . esc_attr($color) : ''; ?>"
            >
                <?php esc_html_e('Menu item preview', 'padangkita'); ?>
            </span>
        </p>
        <?php
    }

    public function saveFields(int $menuId, int $itemId, array $args): void
    {
        if (!current_user_can('edit_theme_options')) {
            return;
        }

        $icons = isset($_POST['padangkita_menu_icon']) && is_array($_POST['padangkita_menu_icon'])
            ? wp_unslash($_POST['padangkita_menu_icon'])
            : [];
        $colors = isset($_POST['padangkita_menu_color']) && is_array($_POST['padangkita_menu_color'])
            ? wp_unslash($_POST['padangkita_menu_color'])
            : [];
        $icon = isset($icons[$itemId]) ? sanitize_text_field((string) $icons[$itemId]) : '';
        if (Icon::isAvailable($icon)) {
            update_post_meta($itemId, '_padangkita_menu_icon', $icon);
        } else {
            delete_post_meta($itemId, '_padangkita_menu_icon');
        }

        $color = isset($colors[$itemId]) ? sanitize_hex_color((string) $colors[$itemId]) : null;
        if ($color !== null) {
            update_post_meta($itemId, '_padangkita_menu_color', $color);
        } else {
            delete_post_meta($itemId, '_padangkita_menu_color');
        }
    }

    public function renderIcon(string $title, \WP_Post $item, \stdClass $args, int $depth): string
    {
        $icon = (string) get_post_meta($item->ID, '_padangkita_menu_icon', true);
        if (!Icon::isAvailable($icon)) {
            return $title;
        }

        return Icon::render($icon, ['class' => 'menu-item-icon']) . '<span class="menu-item-label">'
            . esc_html($title)
            . '</span>';
    }

    public function addColor(array $attributes, \WP_Post $item, \stdClass $args, int $depth): array
    {
        $color = sanitize_hex_color((string) get_post_meta($item->ID, '_padangkita_menu_color', true));
        if ($color !== null && $color !== '') {
            $attributes['style'] = '--menu-item-color:' . $color;
        }

        return $attributes;
    }

    public function enqueueColorPicker(): void
    {
        $screen = get_current_screen();
        if (!$screen || $screen->base !== 'nav-menus') {
            return;
        }

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
    }

    public function renderIconSuggestions(): void
    {
        $catalog = wp_json_encode(
            Icon::names(),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        ?>
        <dialog
            class="padangkita-icon-picker-dialog"
            id="padangkita-icon-picker-dialog"
            aria-labelledby="padangkita-icon-picker-title"
            data-menu-icon-dialog
            data-standard-sprite="<?php echo esc_url(Icon::spriteUrl()); ?>"
            data-material-sprite="<?php echo esc_url(Icon::materialSpriteUrl()); ?>"
        >
            <header class="padangkita-icon-picker-dialog__header">
                <h2 id="padangkita-icon-picker-title"><?php esc_html_e('Choose a menu icon', 'padangkita'); ?></h2>
                <button type="button" class="button" data-menu-icon-clear>
                    <?php esc_html_e('Remove icon', 'padangkita'); ?>
                </button>
                <button type="button" class="button" data-menu-icon-close>
                    <?php esc_html_e('Close', 'padangkita'); ?>
                </button>
            </header>
            <label>
                <?php esc_html_e('Search icons', 'padangkita'); ?>
                <input type="search" class="regular-text" data-menu-icon-search>
            </label>
            <div
                class="padangkita-icon-picker-dialog__results"
                data-menu-icon-results
                role="group"
                aria-label="<?php esc_attr_e('Available icons', 'padangkita'); ?>"
            ></div>
            <script type="application/json" data-menu-icon-catalog><?php echo $catalog ?: '[]'; ?></script>
        </dialog>
        <?php
    }
}
