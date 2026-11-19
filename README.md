# Padang Kita

A custom WordPress theme for **Padang Kita**.

## Overview

Padang Kita is a responsive, content-focused WordPress theme developed for the Padang Kita website. It provides the theme structure and templates needed to run the site and can be customized through WordPress’ built-in appearance settings and child theme overrides.

## Requirements

- WordPress 6.0 or newer
- PHP 7.4 or newer
- A supported modern web browser

## Installation

1. Upload the `padangkita` folder to `wp-content/themes/`.
2. In the WordPress dashboard, open **Appearance → Themes**.
3. Locate **Padang Kita** and select **Activate**.

For local development, place the theme inside your WordPress installation and run the site through a local PHP/MySQL environment such as Local, Laragon, XAMPP, or Docker.

### Featured image sizes

The theme registers `padangkita-hero` (960×640), `padangkita-card` (640×420),
and `padangkita-thumbnail` (160×120). New uploads generate these sizes. Older
uploads use the closest existing intermediate size until thumbnails are
regenerated, for example with `wp media regenerate --only-missing` after
backing up the media library. When the WordPress.com image CDN is enabled,
featured images use the original upload URL with CDN resize parameters instead.
The CDN must be able to access the public site.

## Development

Make changes to the theme files and refresh the WordPress site to preview them. Use a child theme for long-term customizations so updates do not overwrite your changes.

Before deployment:

- Test the theme with the latest supported WordPress and PHP versions.
- Clear all relevant WordPress, server, and browser caches.
- Verify responsive layouts, menus, widgets, and media settings.
- Enable debug logging in a development environment only.
- `.development.php` contains constant `VITE_DEVELOPMENT` it will loaded when available & defined `WP_DEBUG` set as `true`

## Project Structure

- `style.css` — Theme metadata and main stylesheet
- `functions.php` — Theme setup and WordPress hooks
- `index.php` — Main fallback template
- `header.php` — Site header
- `footer.php` — Site footer
- `single.php` — Individual post layout
- `page.php` — Individual page layout
- `assets/` — Images, scripts, and additional styles, when present
- `template-parts/` — Reusable theme templates, when present

> The exact structure may vary as the theme develops.

## License

License details should be added before distributing this theme. WordPress themes commonly use the GNU General Public License (GPL) v2 or later, with compatible licenses for bundled assets.

## Support

For implementation or maintenance issues, provide the affected URL, WordPress/PHP versions, browser details, and relevant error logs.
