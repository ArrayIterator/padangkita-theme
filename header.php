<?php
/**
 * Site header.
 */
declare(strict_types=1);

$darkModeToggleEnabled = (bool) get_theme_mod('padangkita_dark_mode_toggle_enabled', true);
$colorSchemeSetting = get_theme_mod('padangkita_color_scheme', 'system');
$colorSchemeSetting = in_array($colorSchemeSetting, ['system', 'light', 'dark'], true) ? $colorSchemeSetting : 'system';
$colorScheme = $colorSchemeSetting;
$cookieColorScheme = isset($_COOKIE['padangkita_color_scheme']) && is_string($_COOKIE['padangkita_color_scheme'])
    ? sanitize_key(wp_unslash($_COOKIE['padangkita_color_scheme']))
    : '';
$useStoredScheme = $darkModeToggleEnabled && $colorSchemeSetting === 'system';
if ($useStoredScheme && in_array($cookieColorScheme, ['light', 'dark'], true)) {
    $colorScheme = $cookieColorScheme;
}
?><!doctype html>
<html <?php language_attributes(); ?> data-color-scheme="<?php echo esc_attr($colorScheme); ?>">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <?php if ($useStoredScheme) : ?>
    <script data-no-optimize="1" data-no-defer="1" data-cfasync="false">
        (() => {
            const root = document.documentElement;
            try {
                const cookie = document.cookie.match(/(?:^|; )padangkita_color_scheme=(light|dark)(?:;|$)/);
                const legacyScheme = window.localStorage.getItem('padangkita:color-scheme');
                const scheme = cookie ? cookie[1] : legacyScheme;
                if (scheme === 'light' || scheme === 'dark') {
                    root.dataset.colorScheme = scheme;
                    if (!cookie) {
                        const secure = window.location.protocol === 'https:' ? '; Secure' : '';
                        document.cookie = `padangkita_color_scheme=${scheme}; Path=/; Max-Age=31536000; SameSite=Lax${secure}`;
                    }
                }
            } catch (error) {
                if (error instanceof DOMException && error.name === 'SecurityError') {
                    console.warn('Padangkita could not read the saved color preference.', error);
                    return;
                }
                throw error;
            }
        })();
    </script>
    <?php endif; ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main-content"><?php esc_html_e('Skip to content', 'padangkita'); ?></a>
<?php if (\PadangKita\PWA\PWA::isButtonPosition('above-header')) : ?>
    <?php get_template_part('template-parts/pwa/install-button', null, ['style' => 'above-header']); ?>
<?php endif; ?>
<?php get_template_part('template-parts/header/top-bar'); ?>
<?php get_template_part('template-parts/header/breaking-news'); ?>
<header
    class="site-header"
    data-sticky-header
    data-sticky="<?php echo get_theme_mod('padangkita_sticky_header', true) ? 'true' : 'false'; ?>"
>
    <div class="site-shell site-header__inner">
        <div class="site-branding">
            <?php $brandTag = is_front_page() ? 'h1' : 'p'; ?>
            <<?php echo $brandTag; ?> class="site-branding__name">
                <?php if (has_custom_logo()) : ?>
                    <?php the_custom_logo(); ?>
                <?php else : ?>
                    <a class="site-title" href="<?php echo esc_url(home_url('/')); ?>" rel="home">
                        <?php bloginfo('name'); ?>
                    </a>
                <?php endif; ?>
            </<?php echo $brandTag; ?>>
            <?php $description = get_bloginfo('description', 'display'); ?>
            <?php if ($description !== '' && get_theme_mod('padangkita_show_site_description', true)) : ?>
                <p class="site-description"><?php echo esc_html($description); ?></p>
            <?php endif; ?>
        </div>

        <button
            class="menu-toggle"
            type="button"
            aria-expanded="false"
            aria-controls="mobile-navigation"
            data-open-label="<?php esc_attr_e('Open navigation', 'padangkita'); ?>"
            data-close-label="<?php esc_attr_e('Close navigation', 'padangkita'); ?>"
            data-menu-toggle
        >
            <?php echo \PadangKita\Icons\Icon::render('menu'); ?>
            <span class="screen-reader-text"><?php esc_html_e('Open navigation', 'padangkita'); ?></span>
        </button>

        <nav
            class="primary-navigation"
            aria-label="<?php esc_attr_e('Primary navigation', 'padangkita'); ?>"
            data-primary-navigation
        >
            <div class="primary-navigation__items" data-primary-menu>
                <?php
                wp_nav_menu(
                    [
                        'theme_location' => 'primary',
                        'container' => false,
                        'fallback_cb' => 'wp_page_menu',
                        'menu_class' => 'menu',
                    ]
                );
                ?>
            </div>
            <div class="primary-navigation__overflow" data-menu-overflow>
                <button
                    type="button"
                    aria-expanded="false"
                    aria-controls="primary-navigation-overflow-list"
                    aria-label="<?php esc_attr_e('More navigation links', 'padangkita'); ?>"
                    data-menu-overflow-toggle
                >
                    <?php echo \PadangKita\Icons\Icon::render('material:more_vert'); ?>
                </button>
                <div class="primary-navigation__overflow-panel" data-menu-overflow-panel hidden>
                    <ul
                        id="primary-navigation-overflow-list"
                        class="menu primary-navigation__overflow-list"
                        data-menu-overflow-list
                    ></ul>
                </div>
            </div>
        </nav>

        <div class="site-header__actions">
            <button type="button" data-search-open aria-label="<?php esc_attr_e('Open search', 'padangkita'); ?>">
                <?php echo \PadangKita\Icons\Icon::render('search'); ?>
            </button>
            <?php if ($darkModeToggleEnabled) : ?>
                <?php
                $isDarkInit = $colorScheme === 'dark';
                $toggleLabel = $isDarkInit ? __('Switch to light theme', 'padangkita') : __('Switch to dark theme', 'padangkita');
                ?>
                <button
                    type="button"
                    data-theme-toggle
                    aria-pressed="<?php echo $isDarkInit ? 'true' : 'false'; ?>"
                    aria-label="<?php echo esc_attr($toggleLabel); ?>"
                >
                    <?php echo \PadangKita\Icons\Icon::render('material:dark_mode', ['class' => 'theme-icon-dark']); ?>
                    <?php echo \PadangKita\Icons\Icon::render('material:light_mode', ['class' => 'theme-icon-light']); ?>
                    <span class="screen-reader-text"><?php echo esc_html($toggleLabel); ?></span>
                </button>
            <?php endif; ?>
        </div>
    </div>
</header>
<div class="site-shell"><?php
    $contextArea = \PadangKita\Setup\Widgets::contextTopArea();
    if ($contextArea === '' || !is_active_sidebar($contextArea)) {
        \PadangKita\Setup\Widgets::area('header-below');
    }
    ?></div>
<div class="mobile-drawer-backdrop" data-mobile-backdrop></div>
<nav
    id="mobile-navigation"
    class="mobile-drawer"
    aria-label="<?php esc_attr_e('Mobile navigation', 'padangkita'); ?>"
    data-mobile-drawer
    data-back-label="<?php esc_attr_e('Back', 'padangkita'); ?>"
    data-side="<?php echo esc_attr(get_theme_mod('padangkita_mobile_menu_side', 'start') === 'end' ? 'end' : 'start'); ?>"
    inert
>
    <div class="mobile-drawer__header">
        <span><?php bloginfo('name'); ?></span>
        <button type="button" data-mobile-close aria-label="<?php esc_attr_e('Close navigation', 'padangkita'); ?>">
            <?php echo \PadangKita\Icons\Icon::render('close'); ?>
        </button>
    </div>
    <div class="mobile-drawer__back" data-mobile-back hidden>
        <button type="button">&lsaquo; <?php esc_html_e('Back', 'padangkita'); ?></button>
        <strong data-mobile-back-label></strong>
    </div>
    <?php
    wp_nav_menu(
        [
            'theme_location' => 'mobile',
            'container' => false,
            'fallback_cb' => false,
            'menu_class' => 'menu',
        ]
    );
    ?>
</nav>


<dialog class="search-dialog weather-dialog" aria-label="<?php esc_attr_e('Search', 'padangkita'); ?>" data-search-dialog>
    <button class="search-dialog__backdrop" type="button" data-search-backdrop aria-hidden="true" tabindex="-1"></button>
    <div class="search-dialog__content weather-dialog__content">
        <button type="button" data-search-close aria-label="<?php esc_attr_e('Close search', 'padangkita'); ?>">
            <?php echo \PadangKita\Icons\Icon::render('close'); ?>
        </button>
        <header class="weather-dialog__head">
            <span class="weather-dialog__badge" aria-hidden="true"><?php echo \PadangKita\Icons\Icon::render('search'); ?></span>
            <div>
                <h2 class="weather-dialog__title"><?php esc_html_e('Search', 'padangkita'); ?></h2>
                <p class="weather-dialog__intro"><?php esc_html_e('Find news, topics and writers.', 'padangkita'); ?></p>
            </div>
        </header>
        <form class="weather-dialog__search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <?php echo \PadangKita\Icons\Icon::render('search'); ?>
            <label class="screen-reader-text" for="dialog-search-input"><?php esc_html_e('Search for:', 'padangkita'); ?></label>
            <input id="dialog-search-input" type="search" name="s" value="<?php echo esc_attr(get_search_query()); ?>" autocomplete="off" placeholder="<?php esc_attr_e('Search news…', 'padangkita'); ?>">
            <button type="submit" class="weather-dialog__btn weather-dialog__btn--primary"><?php esc_html_e('Search', 'padangkita'); ?></button>
        </form>
    </div>
</dialog>
<main id="main-content" class="site-shell">
