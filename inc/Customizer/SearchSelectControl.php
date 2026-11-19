<?php
/**
 * Searchable (Select2) dropdown for long option lists such as time zones.
 */
declare(strict_types=1);

namespace PadangKita\Customizer;

use WP_Customize_Control;

// phpcs:disable Generic.Files.LineLength.TooLong -- inline markup is clearer on single lines.

final class SearchSelectControl extends WP_Customize_Control
{
    /**
     * Flat "value => label" choices, or "group => [value => label]" for grouped choices.
     *
     * @var array<string, string|array<string, string>>
     */
    public $choices = [];

    // phpcs:ignore PSR1.Methods.CamelCapsMethodName
    public function render_content(): void
    {
        $value = (string) $this->value();
        ?>
        <label for="<?php echo esc_attr($this->id); ?>">
            <span class="customize-control-title"><?php echo esc_html($this->label); ?></span>
            <?php if ($this->description !== '') : ?>
                <span class="description customize-control-description"><?php echo esc_html($this->description); ?></span>
            <?php endif; ?>
        </label>
        <select
            id="<?php echo esc_attr($this->id); ?>"
            class="padangkita-search-select"
            data-placeholder="<?php esc_attr_e('Search…', 'padangkita'); ?>"
            <?php $this->link(); ?>
        >
            <?php foreach ($this->choices as $key => $choice) : ?>
                <?php if (is_array($choice)) : ?>
                    <optgroup label="<?php echo esc_attr((string) $key); ?>">
                        <?php foreach ($choice as $optionValue => $label) : ?>
                            <option value="<?php echo esc_attr((string) $optionValue); ?>" <?php selected($value, (string) $optionValue); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php else : ?>
                    <option value="<?php echo esc_attr((string) $key); ?>" <?php selected($value, (string) $key); ?>><?php echo esc_html($choice); ?></option>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
        <?php
    }
}
