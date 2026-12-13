<?php
/**
 * Featured homepage story grid.
 */
declare(strict_types=1);

$heroPosts = isset($args['posts']) && is_array($args['posts']) ? $args['posts'] : [];
$featureMode = isset($args['mode']) && $args['mode'] === 'slider' ? 'slider' : 'latest';
$featureTitle = sanitize_text_field((string) get_theme_mod('padangkita_homepage_feature_title', __('Top News', 'padangkita')));
$featureEyebrow = sanitize_text_field(
    (string) get_theme_mod(
        'padangkita_homepage_feature_eyebrow',
        __('The latest from Padangkita', 'padangkita')
    )
);
if ($heroPosts === []) {
    return;
}
?>
<section
    class="home-hero page-section<?php echo $featureMode === 'slider' ? ' home-hero--slider' : ''; ?>"
    aria-labelledby="top-stories-heading"
    <?php if ($featureMode === 'slider') : ?>
        data-home-slider
        role="region"
        aria-roledescription="<?php esc_attr_e('carousel', 'padangkita'); ?>"
    <?php endif; ?>
>
    <header class="section-heading home-hero__heading">
        <div>
            <p class="eyebrow"><?php echo esc_html($featureEyebrow); ?></p>
            <h2 id="top-stories-heading"><?php echo esc_html($featureTitle); ?></h2>
        </div>
        <span class="section-heading__date"><?php echo esc_html(wp_date(get_option('date_format'))); ?></span>
    </header>
    <?php if ($featureMode === 'slider') : ?>
        <div class="home-hero__stage">
        <div class="home-hero__grid" data-slider-track>
            <?php foreach ($heroPosts as $position => $heroPost) : ?>
                <div
                    class="home-hero__slide"
                    data-slider-slide
                    role="group"
                    aria-roledescription="<?php esc_attr_e('slide', 'padangkita'); ?>"
                    aria-label="<?php echo esc_attr(sprintf(__('%1$d of %2$d', 'padangkita'), $position + 1, count($heroPosts))); ?>"
                >
                    <?php
                    get_template_part(
                        'template-parts/content/card-news',
                        null,
                        ['post_id' => $heroPost->ID, 'variant' => 'lead', 'priority' => $position === 0]
                    );
                    ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (count($heroPosts) > 1) : ?>
            <button type="button" class="home-hero__arrow home-hero__arrow--previous" data-slider-previous aria-label="<?php esc_attr_e('Previous news', 'padangkita'); ?>">
                <?php echo \PadangKita\Icons\Icon::render('arrow-left'); ?>
            </button>
            <button type="button" class="home-hero__arrow home-hero__arrow--next" data-slider-next aria-label="<?php esc_attr_e('Next news', 'padangkita'); ?>">
                <?php echo \PadangKita\Icons\Icon::render('arrow-right'); ?>
            </button>
            <div class="home-hero__dots" data-slider-dots></div>
            <span
                class="screen-reader-text"
                aria-live="polite"
                data-slider-status
                data-format="<?php esc_attr_e('%1$d of %2$d', 'padangkita'); ?>"
            ></span>
        <?php endif; ?>
        </div>
    <?php else : ?>
        <div class="home-hero__grid<?php echo count($heroPosts) === 1 ? ' home-hero__grid--single' : ''; ?>">
            <?php foreach ($heroPosts as $position => $heroPost) : ?>
                <?php
                get_template_part(
                    'template-parts/content/card-news',
                    null,
                    [
                        'post_id' => $heroPost->ID,
                        'variant' => $position === 0 ? 'lead' : 'supporting',
                        'priority' => $position === 0,
                    ]
                );
                ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
