<?php
/**
 * Searchable taxonomy selector backed by the WordPress REST API.
 */
declare(strict_types=1);

namespace PadangKita\Customizer;

use WP_Customize_Control;
use WP_Term;

final class TermSelectControl extends WP_Customize_Control
{
    public string $taxonomy = 'category';

    // WordPress defines this callback with a snake_case method name.
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName
    public function render_content(): void
    {
        $value = $this->value();
        $termIds = is_array($value)
            ? array_values(array_unique(array_filter(array_map('absint', $value))))
            : (absint($value) > 0 ? [absint($value)] : []);
        $terms = $termIds === []
            ? []
            : get_terms(
                [
                    'taxonomy' => $this->taxonomy,
                    'include' => $termIds,
                    'hide_empty' => false,
                ]
            );
        $terms = is_array($terms) ? $terms : [];
        $route = $this->taxonomy === 'post_tag' ? 'tags' : 'categories';
        $endpoint = rest_url('wp/v2/' . $route);
        $termLabel = $this->taxonomy === 'post_tag'
            ? __('tags', 'padangkita')
            : __('categories', 'padangkita');
        $placeholder = sprintf(__('Search %s', 'padangkita'), $termLabel);
        ?>
        <label for="<?php echo esc_attr($this->id); ?>">
            <span class="customize-control-title"><?php echo esc_html($this->label); ?></span>
            <?php if ($this->description !== '') : ?>
                <span class="description customize-control-description">
                    <?php echo esc_html($this->description); ?>
                </span>
            <?php endif; ?>
        </label>
        <select
            id="<?php echo esc_attr($this->id); ?>"
            class="padangkita-term-select"
            data-api-url="<?php echo esc_url($endpoint); ?>"
            data-api-nonce="<?php echo esc_attr(wp_create_nonce('wp_rest')); ?>"
            data-placeholder="<?php echo esc_attr($placeholder); ?>"
            data-setting-id="<?php echo esc_attr($this->id); ?>"
            multiple
        >
            <?php foreach ($terms as $term) : ?>
                <?php if ($term instanceof WP_Term) : ?>
                    <option value="<?php echo esc_attr((string) $term->term_id); ?>" selected>
                        <?php echo esc_html($term->name); ?>
                    </option>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
        <?php
    }
}
