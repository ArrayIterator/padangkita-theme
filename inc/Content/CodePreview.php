<?php
declare(strict_types=1);

namespace PadangKita\Content;

final class CodePreview
{
    public function register(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueue']);
    }

    public function enqueue(): void
    {
        if (!is_singular()) {
            return;
        }
        $post = get_post();
        if ($post === null || !has_block('core/code', $post)) {
            return;
        }

        $css = 'assets/css/code-preview.css';
        $js = 'assets/js/code-preview.js';
        wp_enqueue_style(
            'padangkita-code-preview',
            get_theme_file_uri($css),
            [],
            (string) filemtime(get_theme_file_path($css))
        );
        wp_enqueue_script(
            'padangkita-code-preview',
            get_theme_file_uri($js),
            [],
            (string) filemtime(get_theme_file_path($js)),
            ['in_footer' => true, 'strategy' => 'defer']
        );
    }
}
