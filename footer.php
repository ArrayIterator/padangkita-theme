<?php
/**
 * Site footer.
 */
declare(strict_types=1);
?>
<?php \PadangKita\Setup\Widgets::area('content-bottom'); ?>
</main>
<footer class="site-footer">
    <div class="site-shell site-footer__inner">
        <?php if (is_active_sidebar('footer-one')) : ?>
            <div class="site-footer__widgets"><?php dynamic_sidebar('footer-one'); ?></div>
        <?php endif; ?>
        <?php if (is_active_sidebar('footer-two')) : ?>
            <div class="site-footer__widgets"><?php dynamic_sidebar('footer-two'); ?></div>
        <?php endif; ?>
        <?php
        $footerAlignment = get_theme_mod('padangkita_footer_alignment', 'left');
        $footerAlignment = in_array($footerAlignment, ['left', 'center', 'right'], true)
            ? $footerAlignment
            : 'left';
        ?>
        <?php if (has_nav_menu('footer') || has_nav_menu('footer-secondary')) : ?>
            <nav class="site-footer__nav site-footer__nav--<?php echo esc_attr($footerAlignment); ?>" aria-label="<?php esc_attr_e('Footer navigation', 'padangkita'); ?>">
                <?php
                wp_nav_menu(
                    [
                        'theme_location' => 'footer',
                        'container' => false,
                        'fallback_cb' => false,
                        'menu_class' => 'footer-menu',
                    ]
                );
                wp_nav_menu(
                    [
                        'theme_location' => 'footer-secondary',
                        'container' => false,
                        'fallback_cb' => false,
                        'menu_class' => 'footer-menu footer-menu--secondary',
                    ]
                );
                ?>
            </nav>
        <?php endif; ?>
        <?php
        $footerText = (string) get_theme_mod('padangkita_footer_text', '');
        $defaultFooterText = sprintf(
            /* translators: 1: current year, 2: site name */
            __('Copyright %1$s %2$s. All rights reserved.', 'padangkita'),
            wp_date('Y'),
            get_bloginfo('name')
        );
        $displayFooterText = $footerText !== '' ? $footerText : $defaultFooterText;
        $footerPlaceholders = [
            'year' => wp_date('Y'),
            'month' => wp_date('F'),
            'month_number' => wp_date('m'),
            'day' => wp_date('j'),
            'date' => wp_date((string) get_option('date_format')),
            'site_name' => get_bloginfo('name'),
            'site_url' => site_url('/'),
            'home_url' => home_url('/'),
        ];
        $footerReplacements = [];
        foreach ($footerPlaceholders as $placeholder => $value) {
            $footerReplacements['{' . $placeholder . '}'] = (string) $value;
        }
        $displayFooterText = strtr($displayFooterText, $footerReplacements);
        $socialLinks = [
            'facebook' => [
                'url' => get_theme_mod('padangkita_footer_social_facebook', ''),
                'label' => __('Facebook', 'padangkita'),
                'icon' => 'facebook',
            ],
            'instagram' => [
                'url' => get_theme_mod('padangkita_footer_social_instagram', ''),
                'label' => __('Instagram', 'padangkita'),
                'icon' => 'material:photo_camera',
            ],
            'x' => [
                'url' => get_theme_mod('padangkita_footer_social_x', ''),
                'label' => __('X', 'padangkita'),
                'icon' => 'x',
            ],
            'youtube' => [
                'url' => get_theme_mod('padangkita_footer_social_youtube', ''),
                'label' => __('YouTube', 'padangkita'),
                'icon' => 'material:smart_display',
            ],
            'tiktok' => [
                'url' => get_theme_mod('padangkita_footer_social_tiktok', ''),
                'label' => __('TikTok', 'padangkita'),
                'icon' => 'tiktok',
            ],
            'whatsapp' => [
                'url' => get_theme_mod('padangkita_footer_social_whatsapp', ''),
                'label' => __('WhatsApp', 'padangkita'),
                'icon' => 'whatsapp',
            ],
        ];
        ?>
        <?php $hasSocial = array_filter($socialLinks, static fn(array $social): bool => is_string($social['url']) && $social['url'] !== '') !== []; ?>
        <div class="site-footer__bottom site-footer__bottom--<?php echo esc_attr($footerAlignment); ?><?php echo $hasSocial ? '' : ' site-footer__bottom--single'; ?>">
        <?php if ($hasSocial) : ?>
            <nav class="site-footer__social-links" aria-label="<?php esc_attr_e('Social media', 'padangkita'); ?>">
                <?php foreach ($socialLinks as $social) : ?>
                    <?php if (is_string($social['url']) && $social['url'] !== '') : ?>
                        <a
                            href="<?php echo esc_url($social['url']); ?>"
                            aria-label="<?php echo esc_attr($social['label']); ?>"
                            rel="me noopener noreferrer"
                        >
                            <?php echo \PadangKita\Icons\Icon::render($social['icon']); ?>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <p
            class="site-footer__copyright site-footer__copyright--<?php echo esc_attr($footerAlignment); ?>"
            data-footer-text
            data-footer-alignment="<?php echo esc_attr($footerAlignment); ?>"
            data-default-text="<?php echo esc_attr($defaultFooterText); ?>"
            data-footer-year="<?php echo esc_attr($footerPlaceholders['year']); ?>"
            data-footer-month="<?php echo esc_attr($footerPlaceholders['month']); ?>"
            data-footer-month-number="<?php echo esc_attr($footerPlaceholders['month_number']); ?>"
            data-footer-day="<?php echo esc_attr($footerPlaceholders['day']); ?>"
            data-footer-date="<?php echo esc_attr($footerPlaceholders['date']); ?>"
            data-footer-site-name="<?php echo esc_attr($footerPlaceholders['site_name']); ?>"
            data-footer-site-url="<?php echo esc_attr($footerPlaceholders['site_url']); ?>"
            data-footer-home-url="<?php echo esc_attr($footerPlaceholders['home_url']); ?>"
        >
            <?php echo esc_html($displayFooterText); ?>
        </p>
        </div>
        <?php
        /*
        // AI! DON'T EDIT THIS!
        if (get_theme_mod('padangkita_pwa_enabled', false) && get_theme_mod('padangkita_pwa_install_prompt', true)) : ?>
            <button class="pwa-install-link" type="button" data-pwa-install-open>
                <?php echo \PadangKita\Icons\Icon::render('material:download'); ?>
                <span data-pwa-button-text-preview><?php echo esc_html((string) get_theme_mod('padangkita_pwa_button_text', __('Install app', 'padangkita'))); ?></span>
            </button>
        <?php endif;
        */ ?>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
