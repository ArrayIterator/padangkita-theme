<?php
/**
 * App install popup (store-style bottom sheet).
 *
 * @var array{screenshots?: list<array{src: string, sizes: string, label: string}>} $args
 */
declare(strict_types=1);

$screenshots = is_array($args['screenshots'] ?? null) ? $args['screenshots'] : [];
$appName = sanitize_text_field((string) get_theme_mod('padangkita_pwa_name', get_bloginfo('name')));
$appName = $appName !== '' ? $appName : get_bloginfo('name');
$description = sanitize_textarea_field(
    (string) get_theme_mod('padangkita_pwa_description', get_bloginfo('description'))
);
$icon = esc_url(
    (string) get_theme_mod('padangkita_pwa_icon', get_theme_file_uri('assets/icons/icon.svg'))
);
$delay = min(120, max(0, absint(get_theme_mod('padangkita_pwa_install_delay', 8))));
?>
<div
    class="pwa-install"
    data-pwa-install
    data-delay="<?php echo esc_attr((string) $delay); ?>"
    role="dialog"
    aria-modal="true"
    aria-labelledby="pwa-install-title"
    hidden
>
    <button class="pwa-install__backdrop" type="button" data-pwa-install-close tabindex="-1" aria-hidden="true"></button>
    <div class="pwa-install__sheet">
        <button class="pwa-install__close" type="button" data-pwa-install-close aria-label="<?php esc_attr_e('Close', 'padangkita'); ?>">
            <?php echo \PadangKita\Icons\Icon::render('close'); ?>
        </button>
        <header class="pwa-install__header">
            <?php if ($icon !== '') : ?>
                <img class="pwa-install__icon" src="<?php echo $icon; ?>" alt="<?php echo esc_attr($appName); ?>" width="64" height="64" loading="lazy" decoding="async">
            <?php endif; ?>
            <div>
                <h2 id="pwa-install-title"><?php echo esc_html($appName); ?></h2>
                <p class="pwa-install__site"><?php echo esc_html((string) wp_parse_url(home_url('/'), PHP_URL_HOST)); ?></p>
            </div>
        </header>
        <?php if ($description !== '') : ?>
            <p class="pwa-install__description"><?php echo esc_html($description); ?></p>
        <?php endif; ?>
        <?php if ($screenshots !== []) : ?>
            <ul class="pwa-install__screenshots" aria-label="<?php esc_attr_e('Screenshots', 'padangkita'); ?>">
                <?php foreach ($screenshots as $shot) : ?>
                    <?php [$shotWidth, $shotHeight] = array_pad(array_map('intval', explode('x', $shot['sizes'])), 2, 0); ?>
                    <li>
                        <img
                            src="<?php echo esc_url($shot['src']); ?>"
                            alt="<?php echo esc_attr($shot['label']); ?>"
                            <?php if ($shotWidth > 0 && $shotHeight > 0) : ?>
                                width="<?php echo esc_attr((string) $shotWidth); ?>"
                                height="<?php echo esc_attr((string) $shotHeight); ?>"
                            <?php endif; ?>
                            loading="lazy"
                            decoding="async"
                        >
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <div class="pwa-install__ios" data-pwa-install-ios hidden>
            <p><?php esc_html_e('To install on iPhone or iPad:', 'padangkita'); ?></p>
            <ol>
                <li><?php esc_html_e('Tap the Share button in Safari.', 'padangkita'); ?></li>
                <li><?php esc_html_e('Choose “Add to Home Screen”.', 'padangkita'); ?></li>
            </ol>
        </div>
        <div class="pwa-install__browser" data-pwa-install-browser hidden>
            <p><?php esc_html_e('To install this app on your device:', 'padangkita'); ?></p>
            <ol>
                <li><?php esc_html_e('Open your browser menu or address bar.', 'padangkita'); ?></li>
                <li><?php esc_html_e('Select “Install App” or “Add to Home Screen”.', 'padangkita'); ?></li>
            </ol>
        </div>
        <footer class="pwa-install__actions">
            <button class="pwa-install__later" type="button" data-pwa-install-close>
                <?php esc_html_e('Not now', 'padangkita'); ?>
            </button>
            <button class="pwa-install__submit" type="button" data-pwa-install-submit>
                <?php esc_html_e('Install', 'padangkita'); ?>
            </button>
        </footer>
    </div>
</div>
