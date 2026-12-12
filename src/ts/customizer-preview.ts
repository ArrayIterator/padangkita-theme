interface CustomizerValue {
  bind(callback: (value: unknown) => void): void;
  get(): unknown;
  set(value: unknown): void;
}

interface CustomizerApi {
  (setting: string): CustomizerValue | undefined;
  bind(event: string, callback: () => void): void;
}

export {};

declare global {
  interface Window {
    wp?: {
      customize?: CustomizerApi;
    };
  }
}

const colorSettings: Record<string, string> = {
  'padangkita_palette_primary-color': '--palette-primary-color',
  'padangkita_palette_primary-dark': '--palette-primary-dark',
  'padangkita_palette_primary-light': '--palette-primary-light',
  'padangkita_palette_secondary-color': '--palette-secondary-color',
  'padangkita_palette_accent-color': '--palette-accent-color',
  'padangkita_palette_text-color': '--palette-text-color',
  'padangkita_palette_muted-color': '--palette-muted-color',
  'padangkita_palette_background-color': '--palette-background-color',
  'padangkita_palette_surface-color': '--palette-surface-color',
  'padangkita_palette_border-color': '--palette-border-color',
  'padangkita_palette_success-color': '--palette-success-color',
  'padangkita_palette_warning-color': '--palette-warning-color',
  'padangkita_palette_error-color': '--palette-error-color',
};

const fontFamilies: Record<string, string> = {
  system: 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
  arial: 'Arial, Helvetica, sans-serif',
  georgia: 'Georgia, "Times New Roman", serif',
  trebuchet: '"Trebuchet MS", "Segoe UI", sans-serif',
  verdana: 'Verdana, Geneva, sans-serif',
  palatino: '"Palatino Linotype", "Book Antiqua", Palatino, serif',
};

const customize = window.wp?.customize;
if (customize) {
  customize.bind('ready', () => {
    for (const [settingName, property] of Object.entries(colorSettings)) {
      customize(settingName)?.bind((value) => {
        if (typeof value === 'string' && /^#[0-9a-f]{3}(?:[0-9a-f]{3})?$/i.test(value)) {
          document.documentElement.style.setProperty(property, value);
        }
      });
    }

    customize('padangkita_sticky_header')?.bind((value) => {
      const header = document.querySelector<HTMLElement>('[data-sticky-header]');
      if (header) {
        header.dataset.sticky = String(value === true || value === 1 || value === '1' || value === 'true');
      }
    });

    customize('padangkita_logo_invert_dark')?.bind((value) => {
      const enabled = value === true || value === 1 || value === '1' || value === 'true';
      const logos = document.querySelectorAll<HTMLElement>('.custom-logo, .site-branding img, .custom-logo-link img');
      logos.forEach((logo) => {
        logo.classList.toggle('is-inverted', enabled);
      });
    });

    customize('padangkita_breaking_news_enabled')?.bind((value) => {
      const ticker = document.querySelector<HTMLElement>('[data-breaking-ticker]');
      if (ticker) {
        const enabled = value === true || value === 1 || value === '1' || value === 'true';
        ticker.hidden = !enabled;
      }
    });

    customize('padangkita_breaking_speed')?.bind((value) => {
      const speed = Number(value);
      if (Number.isFinite(speed) && speed >= 2 && speed <= 120) {
        const ticker = document.querySelector<HTMLElement>('[data-breaking-ticker]');
        if (ticker) {
          ticker.dataset.tickerDuration = String(speed);
        }
      }
    });

    customize('padangkita_color_scheme')?.bind((value) => {
      if (value === 'system' || value === 'light' || value === 'dark') {
        document.documentElement.dataset.colorScheme = value;
      }
    });

    customize('padangkita_footer_text')?.bind((value) => {
      const footerText = document.querySelector<HTMLElement>('[data-footer-text]');
      if (footerText && typeof value === 'string') {
        const replacements: Record<string, string> = {
          year: footerText.dataset.footerYear ?? '',
          month: footerText.dataset.footerMonth ?? '',
          month_number: footerText.dataset.footerMonthNumber ?? '',
          day: footerText.dataset.footerDay ?? '',
          date: footerText.dataset.footerDate ?? '',
          site_name: footerText.dataset.footerSiteName ?? '',
          site_url: footerText.dataset.footerSiteUrl ?? '',
          home_url: footerText.dataset.footerHomeUrl ?? '',
        };
        const text = value || footerText.dataset.defaultText || '';
        footerText.textContent = text.replace(/\{([a-z_]+)\}/gi, (placeholder, name: string) => (
          replacements[name.toLowerCase()] ?? placeholder
        ));
      }
    });

    customize('padangkita_footer_alignment')?.bind((value) => {
      if (value !== 'left' && value !== 'center' && value !== 'right') {
        return;
      }
      const copyright = document.querySelector<HTMLElement>('[data-footer-alignment]');
      if (copyright) {
        copyright.classList.remove(
          'site-footer__copyright--left',
          'site-footer__copyright--center',
          'site-footer__copyright--right',
        );
        copyright.classList.add(`site-footer__copyright--${value}`);
        copyright.dataset.footerAlignment = value;
      }
      const footerNav = document.querySelector<HTMLElement>('.site-footer__nav');
      if (footerNav) {
        footerNav.classList.remove(
          'site-footer__nav--left',
          'site-footer__nav--center',
          'site-footer__nav--right',
        );
        footerNav.classList.add(`site-footer__nav--${value}`);
      }
    });

    customize('padangkita_font_family')?.bind((value) => {
      if (typeof value === 'string' && fontFamilies[value]) {
        document.documentElement.style.setProperty('--theme-font-family', fontFamilies[value]);
      }
    });

    customize('padangkita_homepage_feature_title_clamp')?.bind((value) => {
      const clamp = Number(value);
      if (Number.isFinite(clamp) && clamp >= 1 && clamp <= 6) {
        document.documentElement.style.setProperty('--feature-title-clamp', String(clamp));
      }
    });

    customize('padangkita_homepage_feature_enabled')?.bind((value) => {
      const enabled = value === true || value === 1 || value === '1' || value === 'true';
      const feature = document.querySelector<HTMLElement>('.home-featured-area');
      if (feature) {
        feature.hidden = !enabled;
      }
    });

    const textBindings: Record<string, string> = {
      padangkita_homepage_feature_title: '.home-hero__heading h1',
      padangkita_homepage_feature_eyebrow: '.home-hero__heading .eyebrow',
      padangkita_homepage_latest_title: '.home-latest h2',
      padangkita_homepage_latest_eyebrow: '.home-latest .eyebrow',
    };
    for (const [settingName, selector] of Object.entries(textBindings)) {
      customize(settingName)?.bind((value) => {
        const element = document.querySelector<HTMLElement>(selector);
        if (element && typeof value === 'string') {
          element.textContent = value;
        }
      });
    }

    customize('padangkita_pwa_button_enabled')?.bind((value) => {
      const enabled = value === true || value === 1 || value === '1' || value === 'true';
      document.querySelectorAll<HTMLElement>('[data-pwa-button]').forEach((button) => {
        button.hidden = !enabled;
      });
    });

    customize('padangkita_pwa_button_text')?.bind((value) => {
      const text = typeof value === 'string' && value.trim() !== '' ? value : 'Install App';
      document.querySelectorAll<HTMLElement>('[data-pwa-button-text-preview]').forEach((el) => {
        el.textContent = text;
      });
    });

    customize('padangkita_pwa_button_desc')?.bind((value) => {
      const desc = typeof value === 'string' && value.trim() !== '' ? value : '';
      const appName = document.querySelector<HTMLElement>('.site-title a, .site-branding a')?.textContent?.trim() || 'App';
      const formatted = desc.replace(/\{app_name\}/gi, appName);
      document.querySelectorAll<HTMLElement>('[data-pwa-button-desc-preview]').forEach((el) => {
        el.textContent = formatted;
      });
    });
  });
}
