# Padangkita WordPress Theme Instructions

## Core Architecture & Dependencies
- This is the **Padangkita** news theme (`Text Domain: padangkita`, `Domain Path: /languages`).
- The theme strictly depends on the `traydigita-stack` plugin as its core compatibility, service container, and helper layer.
- Always use `traydigita-stack` APIs, classes, template argument wrappers, and helpers before falling back to native WordPress functions.
- Guard all `traydigita-stack` calls during theme bootstrap (`functions.php` and early hooks) with `class_exists()` or `function_exists()` checks so the site renders a graceful admin notice instead of a fatal error if the plugin is deactivated.

## Internationalization (i18n)
- All translation functions (`__()`, `_e()`, `esc_html__()`, `esc_attr__()`, `_n()`, etc.) MUST use **English** source strings with the `'padangkita'` text domain.
- Never hardcode Indonesian text inside PHP translation functions.

## Styling & Color Palette
- Reuse the existing CSS custom properties defined in `style.css` (`:root`) instead of hardcoding hex colors:
  - Primary: `--palette-primary-color` (`#052962`), `--palette-primary-dark` (`#031D46`), `--palette-primary-light` (`#1B4A88`)
  - Secondary & Accent: `--palette-secondary-color` (`#C62828`), `--palette-accent-color` (`#F4B942`)
  - Neutral & Surfaces: `--palette-text-color` (`#202B3C`), `--palette-muted-color` (`#687386`), `--palette-background-color` (`#FFFFFF`), `--palette-surface-color` (`#F4F6F9`), `--palette-border-color` (`#DCE2EA`)
  - Semantic: `--palette-success-color` (`#218739`), `--palette-warning-color` (`#C77D11`), `--palette-error-color` (`#B42318`)

## News Theme & Customizer Support
- Keep news layout components (headline grids, breaking news tickers, category blocks, article meta, and sticky sidebars) modular and lightweight.
- Register all theme options via the WordPress Customizer (`customize_register`) and bind color overrides dynamically to the `:root` `--palette-*` CSS variables.

## Coding Style
- Follow PSR2 PHP Coding Standards with strict typing (`declare(strict_types=1);`) where supported by the theme architecture.
- Using Namespace PadangKita for all theme classes and helpers.
- Using php 8.3 for code aset and features, ensure compatibility with the minimum required PHP version (>= 8.3).
- Use English source strings for all i18n calls with text domain `'padangkita'`.

## Frontend Tooling & Asset Pipeline
- Use **Vite** as the bundler with multi-entry support (`src/ts/main.ts`, `src/ts/customizer-preview.ts`, and `src/css/app.css`) outputting hashed assets plus `dist/.vite/manifest.json`.
- Write all client-side scripts in strict **TypeScript** (`.ts`) under `src/ts/`—never write raw `.js` source files.
- Use **Tailwind CSS v4** (`@import "tailwindcss";` with `@theme`) mapped directly to the existing `--palette-*` CSS variables from `style.css` (`--color-primary: var(--palette-primary-color);`, etc.).
- Integrate Vite dev server HMR (`http://localhost:5173`) when `WP_DEBUG` is enabled and Vite dev server is reachable, falling back seamlessly to `dist/.vite/manifest.json` in production.
- Use **IcoMoon SVG** sprite/symbol workflow (`assets/icons/symbol-defs.svg` or `selection.json`) with a strict PHP helper `PadangKita\Icons\Icon::render(string $name, array $attrs = []): string` using `<svg><use href="...#icon-{$name}"></use></svg>`.
