<?php
/**
 * App install button / banner.
 *
 * @var array{style?: string} $args
 */
declare(strict_types=1);

use PadangKita\Icons\Icon;

$style = is_string($args['style'] ?? null) ? $args['style'] : 'float-bottom-right';
$appName = sanitize_text_field((string) get_theme_mod('padangkita_pwa_name', get_bloginfo('name')));
$appName = $appName !== '' ? $appName : get_bloginfo('name');
$icon = (string) get_theme_mod('padangkita_pwa_icon', '');

$buttonText = sanitize_text_field((string) get_theme_mod('padangkita_pwa_button_text', __('Install App', 'padangkita')));
if (trim($buttonText) === '') {
    $buttonText = __('Install App', 'padangkita');
}

$defaultDesc = sprintf(
    /* translators: %s: app name placeholder */
    __('Install %s on your device for a faster and smoother experience.', 'padangkita'),
    '{app_name}'
);
$buttonDesc = (string) get_theme_mod('padangkita_pwa_button_desc', $defaultDesc);
if (trim($buttonDesc) === '') {
    $buttonDesc = $defaultDesc;
}
$formattedDesc = str_ireplace('{app_name}', '<strong>' . esc_html($appName) . '</strong>', esc_html($buttonDesc));

$isDismissed = false;
if (!empty($_COOKIE['padangkita_pwa_button_dismissed'])) {
    $ts = intval($_COOKIE['padangkita_pwa_button_dismissed']);
    if ($ts > 0) {
        $now = time();
        $cookieSec = $ts > 10000000000 ? intval($ts / 1000) : $ts;
        if (($now - $cookieSec) < 3600) {
            $isDismissed = true;
        }
    } else {
        $isDismissed = true;
    }
}

$isStandaloneUrl = (isset($_GET['source']) && $_GET['source'] === 'pwa');
$isPreview = is_customize_preview();
// Keep hidden on initial server render until the user first interacts with the page
$hiddenAttr = !$isPreview ? ' hidden' : '';
?>
<?php if ($style === 'above-header') : ?>
    <aside
        class="pwa-banner pwa-banner--above-header"
        data-pwa-button
        data-pwa-button-style="above-header"<?php echo $hiddenAttr; ?>
    >
        <div class="site-shell pwa-banner__inner">
            <div class="pwa-banner__content">
                <?php if ($icon !== '') : ?>
                    <img class="pwa-banner__icon" src="<?php echo esc_url($icon); ?>" alt="<?php echo esc_attr($appName); ?>" width="28" height="28" loading="lazy" decoding="async">
                <?php else : ?>
                    <?php echo Icon::render('material:install_mobile', ['class' => 'pwa-banner__svg']); ?>
                <?php endif; ?>
                <span class="pwa-banner__text" data-pwa-button-desc-preview>
                    <?php echo wp_kses_post($formattedDesc); ?>
                </span>
            </div>
            <div class="pwa-banner__actions">
                <button type="button" class="pwa-banner__install" data-pwa-install-open>
                    <?php echo Icon::render('material:install_mobile'); ?>
                    <span data-pwa-button-text-preview><?php echo esc_html($buttonText); ?></span>
                </button>
                <button type="button" class="pwa-banner__close" data-pwa-button-dismiss aria-label="<?php esc_attr_e('Close', 'padangkita'); ?>" title="<?php esc_attr_e('Close', 'padangkita'); ?>">
                    <?php echo Icon::render('close'); ?>
                </button>
            </div>
        </div>
    </aside>
<?php elseif (in_array($style, ['beside-clock', 'beside-weather'], true)) : ?>
    <div
        class="top-bar__pwa-wrap pwa-inline-wrap pwa-inline-wrap--<?php echo esc_attr($style); ?>"
        data-pwa-button
        data-pwa-button-style="<?php echo esc_attr($style); ?>"<?php echo $hiddenAttr; ?>
    >
        <button
            type="button"
            class="top-bar__pwa-btn pwa-inline-btn"
            data-pwa-install-open
            title="<?php echo esc_attr(sprintf(__('Install %s', 'padangkita'), $appName)); ?>"
        >
            <?php echo Icon::render('material:install_mobile'); ?>
            <span data-pwa-button-text-preview><?php echo esc_html($buttonText); ?></span>
        </button>
    </div>
<?php else : ?>
    <aside
        class="pwa-float-btn pwa-float-btn--<?php echo esc_attr($style); ?>"
        data-pwa-button
        data-pwa-button-style="<?php echo esc_attr($style); ?>"<?php echo $hiddenAttr; ?>
    >
        <?php if ($style === 'float-bottom') : ?>
            <div class="pwa-float-btn__content">
                <?php if ($icon !== '') : ?>
                    <img class="pwa-float-btn__icon" src="<?php echo esc_url($icon); ?>" alt="<?php echo esc_attr($appName); ?>" width="24" height="24" loading="lazy" decoding="async">
                <?php else : ?>
                    <?php echo Icon::render('material:install_mobile', ['class' => 'pwa-float-btn__svg']); ?>
                <?php endif; ?>
                <span class="pwa-float-btn__desc" data-pwa-button-desc-preview>
                    <?php echo wp_kses_post($formattedDesc); ?>
                </span>
            </div>
        <?php endif; ?>
        <button
            type="button"
            class="pwa-float-btn__action"
            data-pwa-install-open
            aria-label="<?php echo esc_attr(sprintf(__('Install %s', 'padangkita'), $appName)); ?>"
        >
            <?php if ($style !== 'float-bottom') : ?>
                <?php echo Icon::render('material:install_mobile'); ?>
            <?php endif; ?>
            <span class="pwa-float-btn__label" data-pwa-button-text-preview><?php echo esc_html($buttonText); ?></span>
        </button>
        <button
            type="button"
            class="pwa-float-btn__close"
            data-pwa-button-dismiss
            aria-label="<?php esc_attr_e('Close', 'padangkita'); ?>"
            title="<?php esc_attr_e('Close', 'padangkita'); ?>"
        >
            <?php echo Icon::render('close'); ?>
        </button>
    </aside>
<?php endif; ?>
