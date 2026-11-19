---
name: traydigita-stack
description: Architecture rules, TrayDigita Stack plugin integration, CSS palette tokens, and Customizer implementation guidelines for the Padangkita WordPress news theme.
---

# Padangkita Theme & `traydigita-stack` Skill

## 1. Plugin Compatibility & Integration
- Treat `traydigita-stack` as a mandatory companion plugin providing core utilities, asset management, and template helpers.
- When creating template parts or PHP classes under `inc/` or `template-parts/`, inspect existing `traydigita-stack` namespaces and interfaces first rather than duplicating logic.
- Include a dependency check on `after_setup_theme` / `admin_notices` warning administrators if `traydigita-stack` is inactive.

## 2. News Theme UI & Design Tokens
- Build clean, high-readability editorial layouts suited for high-volume news publishing (featured hero stories, category sections, breaking news bar, single post reading typography, and related articles).
- Always reference the theme's `:root` CSS variables from `style.css` in stylesheets and inline Customizer output:
  - Brand: `var(--palette-primary-color)`, `var(--palette-primary-dark)`, `var(--palette-primary-light)`
  - Highlights / Breaking Badges: `var(--palette-secondary-color)`, `var(--palette-accent-color)`
  - Typography & Surfaces: `var(--palette-text-color)`, `var(--palette-muted-color)`, `var(--palette-background-color)`, `var(--palette-surface-color)`, `var(--palette-border-color)`
  - Status: `var(--palette-success-color)`, `var(--palette-warning-color)`, `var(--palette-error-color)`

## 3. WordPress Customizer Standards
- Organize Customizer panels and sections logically (e.g., `padangkita_theme_options` panel with sections for **Color Palette**, **Header & Breaking News**, **Homepage Layout**, **Single Post**, and **Footer**).
- Map color settings directly to the `--palette-*` CSS custom properties with defaults matching `style.css`, and output sanitized `:root` overrides via `wp_add_inline_style()`.
- Provide `postMessage` transport with `customize_preview_init` live-preview JS where appropriate for instant color and text updates.
- Always sanitize Customizer inputs (`sanitize_hex_color`, `absint`, `sanitize_text_field`, `wp_validate_boolean`) and escape outputs (`esc_html`, `esc_attr`, `esc_url`).

## 4. Coding & Localization Conventions
- Follow PSR2 PHP Coding Standards with strict typing (`declare(strict_types=1);`) where supported by the theme architecture.
- Use English source strings for all i18n calls with text domain `'padangkita'`.
- Using php 8.3 for code aset and features, ensure compatibility with the minimum required PHP version (>= 8.3).

## 5. Design & Accessibility
- Ensure all interactive elements are keyboard accessible and screen reader friendly.
- Use semantic HTML5 elements (`<header>`, `<main>`, `<article>`, `<section>`, `<footer>`) and ARIA roles where necessary.
- Provide sufficient color contrast for text and interactive elements, adhering to WCAG 2.1 AA standards.
- Include skip links for navigation and ensure that focus states are clearly visible.
- Modern, Clean & Responsive design with mobile-first approach, ensuring layouts adapt gracefully to various screen sizes and orientations.
- Use Feature images / thumbnails from traydigita-stack plugin for posts and pages, ensuring proper aspect ratios and responsive image handling or use default thumbnail placeholder if no featured image is set.
