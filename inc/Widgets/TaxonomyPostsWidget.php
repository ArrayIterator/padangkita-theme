<?php
/**
 * Base widget for stories selected by a category or tag.
 */
declare(strict_types=1);

namespace PadangKita\Widgets;

abstract class TaxonomyPostsWidget extends AbstractStoryWidget
{
    abstract protected function taxonomy(): string;

    protected function getPosts(int $count, array $instance): array
    {
        $categoryIds = $this->termIds($instance['category_ids'] ?? []);
        $tagIds = $this->termIds($instance['tag_ids'] ?? []);
        $queryArgs = [
            'post_type' => 'post',
            'post_status' => 'publish',
            'numberposts' => $count,
            'ignore_sticky_posts' => true,
            'orderby' => $this->queryOrderBy($instance['orderby'] ?? 'date'),
            'order' => ($instance['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC',
        ];
        $taxQuery = ['relation' => 'AND'];
        if ($categoryIds !== []) {
            $taxQuery[] = [
                'taxonomy' => 'category',
                'field' => 'term_id',
                'terms' => $categoryIds,
                'operator' => 'IN',
            ];
        }
        if ($tagIds !== []) {
            $taxQuery[] = [
                'taxonomy' => 'post_tag',
                'field' => 'term_id',
                'terms' => $tagIds,
                'operator' => 'IN',
            ];
        }
        if (count($taxQuery) > 1) {
            $queryArgs['tax_query'] = $taxQuery;
        }

        return get_posts($queryArgs);
    }

    protected function renderSpecificForm(array $instance): void
    {
        $categoryIds = $this->termIds(
            $instance['category_ids'] ?? ($this->taxonomy() === 'category' ? [$instance['term_id'] ?? 0] : [])
        );
        $tagIds = $this->termIds(
            $instance['tag_ids'] ?? ($this->taxonomy() === 'post_tag' ? [$instance['term_id'] ?? 0] : [])
        );
        $this->renderTermField('category_ids', 'category', __('Categories', 'padangkita'), $categoryIds);
        $this->renderTermField('tag_ids', 'post_tag', __('Tags', 'padangkita'), $tagIds);
        ?>
        <p class="description">
            <?php esc_html_e('Leave both fields empty to show posts without a term filter.', 'padangkita'); ?>
        </p>
        <?php
    }

    protected function sanitizeSpecificInstance(array $newInstance): array
    {
        $categoryIds = $this->termIds(
            $newInstance['category_ids'] ?? ($this->taxonomy() === 'category' ? [$newInstance['term_id'] ?? 0] : [])
        );
        $tagIds = $this->termIds(
            $newInstance['tag_ids'] ?? ($this->taxonomy() === 'post_tag' ? [$newInstance['term_id'] ?? 0] : [])
        );

        return ['category_ids' => $categoryIds, 'tag_ids' => $tagIds];
    }

    /**
     * @param mixed $value
     * @return int[]
     */
    private function termIds($value): array
    {
        if (!is_array($value)) {
            $value = [$value];
        }

        return array_values(array_unique(array_filter(array_map('absint', $value))));
    }

    /**
     * @param int[] $selectedIds
     */
    private function renderTermField(string $field, string $taxonomy, string $label, array $selectedIds): void
    {
        $terms = $selectedIds === []
            ? []
            : get_terms(
                [
                    'taxonomy' => $taxonomy,
                    'include' => $selectedIds,
                    'hide_empty' => false,
                ]
            );
        $terms = is_array($terms) ? $terms : [];
        $route = $taxonomy === 'post_tag' ? 'tags' : 'categories';
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id($field)); ?>">
                <?php echo esc_html($label); ?>
            </label>
            <input
                type="hidden"
                name="<?php echo esc_attr($this->get_field_name($field)); ?>[]"
                value=""
            >
            <select
                class="widefat padangkita-term-select"
                id="<?php echo esc_attr($this->get_field_id($field)); ?>"
                name="<?php echo esc_attr($this->get_field_name($field)); ?>[]"
                data-api-url="<?php echo esc_url(rest_url('wp/v2/' . $route)); ?>"
                data-api-nonce="<?php echo esc_attr(wp_create_nonce('wp_rest')); ?>"
                data-placeholder="<?php echo esc_attr(sprintf(__('Search %s', 'padangkita'), strtolower($label))); ?>"
                multiple
            >
                <?php foreach ($terms as $term) : ?>
                    <?php if ($term instanceof \WP_Term) : ?>
                        <option value="<?php echo esc_attr((string) $term->term_id); ?>" selected>
                            <?php echo esc_html($term->name); ?>
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </p>
        <?php
    }
}
