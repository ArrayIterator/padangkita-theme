<?php
/**
 * Article comments and reply form.
 */
declare(strict_types=1);

if (post_password_required()) {
    return;
}

$commentsDisabled = (bool) get_theme_mod('padangkita_comments_disabled', false);
if ($commentsDisabled) {
    $hideExisting = (bool) get_theme_mod('padangkita_comments_hide_existing', true);
    if ($hideExisting || !have_comments()) {
        return;
    }
    ?>
    <section class="comments-area" aria-labelledby="comments-heading">
        <h2 id="comments-heading"><?php esc_html_e('Comments', 'padangkita'); ?></h2>
        <ol class="comment-list">
            <?php wp_list_comments(['style' => 'ol', 'short_ping' => true]); ?>
        </ol>
        <?php the_comments_pagination(); ?>
    </section>
    <?php
    return;
}

$provider = get_theme_mod('padangkita_comments_provider', 'wordpress');
$provider = in_array($provider, ['wordpress', 'facebook', 'both'], true) ? $provider : 'wordpress';
$showFacebook = $provider !== 'wordpress' && comments_open();
$showWordPress = $provider !== 'facebook';
$facebookCount = min(50, max(1, absint(get_theme_mod('padangkita_facebook_comments_count', 10))));
$facebookOrder = get_theme_mod('padangkita_facebook_comments_order', 'social');
$facebookOrder = in_array($facebookOrder, ['social', 'reverse_time', 'time'], true) ? $facebookOrder : 'social';
$facebookLanguage = (string) get_theme_mod('padangkita_facebook_language', 'auto');
$facebookLocale = isset(\PadangKita\Customizer\Customizer::FACEBOOK_LOCALES[$facebookLanguage])
    ? $facebookLanguage
    : str_replace('-', '_', get_locale());
$facebookScheme = get_theme_mod('padangkita_facebook_colorscheme', 'auto');
$facebookScheme = in_array($facebookScheme, ['auto', 'light', 'dark'], true) ? $facebookScheme : 'auto';
$facebookLoad = get_theme_mod('padangkita_facebook_load', 'lazy');
$facebookLoad = in_array($facebookLoad, ['lazy', 'click', 'immediate'], true) ? $facebookLoad : 'lazy';
?>
<?php if ($showFacebook) : ?>
    <section
        class="comments-area comments-area--facebook"
        aria-labelledby="facebook-comments-heading"
        data-facebook-comments
        data-app-id="<?php echo esc_attr((string) get_theme_mod('padangkita_facebook_app_id', '')); ?>"
        data-locale="<?php echo esc_attr($facebookLocale); ?>"
        data-colorscheme="<?php echo esc_attr($facebookScheme); ?>"
        data-load="<?php echo esc_attr($facebookLoad); ?>"
    >
        <h2 id="facebook-comments-heading">
            <?php $provider === 'both' ? esc_html_e('Facebook comments', 'padangkita') : esc_html_e('Comments', 'padangkita'); ?>
        </h2>
        <div class="facebook-comments__box">
            <button type="button" class="facebook-comments__load" data-facebook-comments-load>
                <?php esc_html_e('Load Facebook comments', 'padangkita'); ?>
            </button>
            <div
                class="fb-comments"
                data-href="<?php echo esc_url(get_permalink()); ?>"
                data-width="100%"
                data-numposts="<?php echo esc_attr((string) $facebookCount); ?>"
                data-order-by="<?php echo esc_attr($facebookOrder); ?>"
                data-lazy="true"
            ></div>
        </div>
    </section>
<?php endif; ?>
<?php if (!$showWordPress) : ?>
    <?php return; ?>
<?php endif; ?>
<section class="comments-area" aria-labelledby="comments-heading">
    <?php if (have_comments()) : ?>
        <h2 id="comments-heading"><?php esc_html_e('Comments', 'padangkita'); ?></h2>
        <ol class="comment-list">
            <?php wp_list_comments(['style' => 'ol', 'short_ping' => true]); ?>
        </ol>
        <?php the_comments_pagination(); ?>
    <?php else : ?>
        <h2 id="comments-heading"><?php esc_html_e('Comments', 'padangkita'); ?></h2>
    <?php endif; ?>
    <?php if (comments_open()) : ?>
        <?php comment_form(); ?>
    <?php elseif (have_comments()) : ?>
        <p><?php esc_html_e('Comments are closed.', 'padangkita'); ?></p>
    <?php endif; ?>
</section>
