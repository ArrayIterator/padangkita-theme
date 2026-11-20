import '../css/admin.css';

interface RestTerm {
  id: number;
  name: string;
}

interface Select2Result {
  id: number;
  text: string;
}

interface Select2Query {
  term?: string;
  page?: number;
}

interface Select2Options {
  allowClear?: boolean;
  ajax?: {
    data: (params: Select2Query) => Record<string, string | number>;
    dataType: string;
    delay: number;
    headers: Record<string, string>;
    processResults: (terms: unknown) => {
      pagination: { more: boolean };
      results: Select2Result[];
    };
    url: string;
  };
  closeOnSelect?: boolean;
  dropdownCssClass: string;
  minimumInputLength?: number;
  placeholder: string;
  width: string;
}

interface JQueryCollection {
  select2(options: Select2Options): void;
  trigger(event: string): void;
  on(event: string, callback: (...args: unknown[]) => void): JQueryCollection;
  val(): unknown;
  wpColorPicker?: (options?: { change: (event: Event, ui: { color: { toString(): string } }) => void; clear: () => void }) => void;
}

interface JQueryStatic {
  (element: HTMLSelectElement | HTMLInputElement | Document): JQueryCollection;
  fn: {
    select2?: unknown;
    wpColorPicker?: unknown;
  };
}

interface CustomizerSetting {
  bind(callback: (value: unknown) => void): void;
  get(): unknown;
  set(value: unknown): void;
}

interface CustomizerControl {
  container: { toggle(visible: boolean): void; [index: number]: HTMLElement | undefined };
}

interface CustomizerApi {
  (setting: string): CustomizerSetting | undefined;
  control(id: string, callback: (control: CustomizerControl) => void): void;
}

interface FieldCondition {
  setting: string;
  values?: unknown[];
  negate?: boolean;
}

interface CustomizerData {
  featuredImageSettings?: string[];
  defaults?: Record<string, unknown>;
  resetLabel?: string;
}

const jquery = (window as Window & { jQuery?: JQueryStatic }).jQuery;
const iconSvgNamespace = 'http://www.w3.org/2000/svg';

function isRestTerm(value: unknown): value is RestTerm {
  if (typeof value !== 'object' || value === null) {
    return false;
  }
  return 'id' in value
    && typeof value.id === 'number'
    && 'name' in value
    && typeof value.name === 'string';
}

function decodeEntities(value: string): string {
  const textarea = document.createElement('textarea');
  textarea.innerHTML = value;
  return textarea.value;
}

function initializeTermSelects(root: ParentNode): void {
  if (!jquery || typeof jquery.fn.select2 !== 'function') {
    console.error('Padangkita taxonomy selectors require the bundled Select2 library and WordPress jQuery.');
    return;
  }

  const selects = root instanceof HTMLSelectElement && root.matches('.padangkita-term-select')
    ? [root]
    : Array.from(root.querySelectorAll<HTMLSelectElement>('.padangkita-term-select'));
  selects.forEach((select) => {
    if (select.dataset.select2Ready === 'true') {
      return;
    }

    const url = select.dataset.apiUrl;
    if (!url) {
      console.error('Padangkita taxonomy selector is missing its REST API URL.', select);
      return;
    }

    jquery(select).select2({
      allowClear: true,
      ajax: {
        data: (params) => ({
          _fields: 'id,name',
          page: params.page ?? 1,
          per_page: 10,
          search: params.term ?? '',
        }),
        dataType: 'json',
        delay: 250,
        headers: select.dataset.apiNonce
          ? { 'X-WP-Nonce': select.dataset.apiNonce }
          : {},
        processResults: (response) => {
          if (!Array.isArray(response)) {
            console.error('Padangkita taxonomy REST request did not return a term list.', response);
          }
          const terms = Array.isArray(response) ? response.filter(isRestTerm) : [];
          return {
            pagination: { more: terms.length === 10 },
            results: terms.map((term) => ({ id: term.id, text: decodeEntities(term.name) })),
          };
        },
        url,
      },
      closeOnSelect: !select.multiple,
      dropdownCssClass: 'padangkita-select2-dropdown',
      minimumInputLength: 0,
      placeholder: select.dataset.placeholder ?? '',
      width: '100%',
    });
    select.dataset.select2Ready = 'true';

    const settingId = select.dataset.settingId;
    const customize = (window as Window & { wp?: { customize?: CustomizerApi } }).wp?.customize;
    const setting = settingId ? customize?.(settingId) : undefined;
    if (setting) {
      setting.bind((value) => {
        if (!Array.isArray(value)) {
          return;
        }
        const selectedIds = value.map(String);
        Array.from(select.options).forEach((option) => {
          option.selected = selectedIds.includes(option.value);
        });
        jquery(select).trigger('change.select2');
      });
      jquery(select).on('change', () => {
        setting.set(Array.from(select.selectedOptions, (option) => Number(option.value)));
      });
    }
  });
}

function initializeSearchSelects(root: ParentNode): void {
  if (!jquery || typeof jquery.fn.select2 !== 'function') {
    return;
  }
  root.querySelectorAll<HTMLSelectElement>('.padangkita-search-select').forEach((select) => {
    if (select.dataset.select2Ready === 'true') {
      return;
    }
    jquery(select).select2({
      dropdownCssClass: 'padangkita-select2-dropdown',
      placeholder: select.dataset.placeholder ?? '',
      width: '100%',
    });
    select.dataset.select2Ready = 'true';
  });
}

initializeTermSelects(document);
initializeSearchSelects(document);

function getIconCatalog(): string[] {
  const catalogElement = document.querySelector<HTMLScriptElement>('[data-menu-icon-catalog]');
  if (!catalogElement) {
    return [];
  }
  try {
    const catalog: unknown = JSON.parse(catalogElement.textContent ?? '[]');
    return Array.isArray(catalog)
      ? catalog.filter((name): name is string => typeof name === 'string' && name !== '')
      : [];
  } catch (error) {
    console.error('Padangkita could not read the local menu icon catalog.', error);
    return [];
  }
}

const menuIconDialog = document.querySelector<HTMLDialogElement>('[data-menu-icon-dialog]');
const menuIconResults = menuIconDialog?.querySelector<HTMLElement>('[data-menu-icon-results]');
const menuIconSearch = menuIconDialog?.querySelector<HTMLInputElement>('[data-menu-icon-search]');
const menuIconCatalog = getIconCatalog();
let activeMenuIconInput: HTMLInputElement | null = null;

function createIconButton(name: string): HTMLButtonElement {
  const button = document.createElement('button');
  button.className = 'padangkita-icon-picker-option';
  button.type = 'button';
  button.title = name;
  button.setAttribute('aria-label', name);
  button.dataset.menuIconOption = '';
  button.dataset.iconName = name;

  const icon = document.createElementNS(iconSvgNamespace, 'svg');
  icon.classList.add('icon');
  const symbolName = name.startsWith('material:') ? name.slice(9) : name;
  icon.classList.add(`icon-${name.replace(':', '-')}`);
  icon.setAttribute('aria-hidden', 'true');
  icon.setAttribute('focusable', 'false');
  const use = document.createElementNS(iconSvgNamespace, 'use');
  const sprite = name.startsWith('material:')
    ? menuIconDialog?.dataset.materialSprite
    : menuIconDialog?.dataset.standardSprite;
  if (sprite) {
    use.setAttribute('href', `${sprite}#${name.startsWith('material:') ? 'material-' : 'icon-'}${symbolName}`);
  }
  icon.append(use);
  button.append(icon);
  return button;
}

function renderIconResults(search = ''): void {
  if (!menuIconResults) {
    return;
  }
  const query = search.trim().toLowerCase();
  const matches = menuIconCatalog.filter((name) => name.toLowerCase().includes(query));
  const buttons = matches.map(createIconButton);
  menuIconResults.replaceChildren(...buttons);
  if (matches.length === 0) {
    const emptyState = document.createElement('p');
    emptyState.textContent = 'No matching icons.';
    menuIconResults.append(emptyState);
  }
}

function setMenuIconPreview(button: HTMLButtonElement, iconName: string): void {
  const preview = button.parentElement?.querySelector<HTMLElement>('[data-menu-icon-preview]');
  const iconButton = button.parentElement?.querySelector<HTMLButtonElement>('[data-menu-icon-picker]');
  const valueInput = button.parentElement?.querySelector<HTMLInputElement>('[data-menu-icon-value]');
  if (!preview || !iconButton || !valueInput) {
    return;
  }
  valueInput.value = iconName;
  const icon = createIconButton(iconName).querySelector('svg');
  if (icon) {
    icon.classList.add('menu-item-icon');
    preview.replaceChildren(icon);
  } else {
    preview.replaceChildren();
  }
}

function initializeMenuOptions(root: ParentNode): void {
  const iconButtons = root instanceof HTMLButtonElement && root.matches('[data-menu-icon-picker]')
    ? [root]
    : Array.from(root.querySelectorAll<HTMLButtonElement>('[data-menu-icon-picker]'));
  iconButtons.forEach((button) => {
    if (button.dataset.menuIconReady === 'true') {
      return;
    }
    button.dataset.menuIconReady = 'true';
    const valueInput = button.parentElement?.querySelector<HTMLInputElement>('[data-menu-icon-value]');
    if (valueInput?.value) {
      setMenuIconPreview(button, valueInput.value);
    }
    button.addEventListener('click', () => {
      activeMenuIconInput = valueInput ?? null;
      if (!menuIconDialog) {
        console.error('Padangkita menu icon picker dialog is missing.');
        return;
      }
      renderIconResults();
      if (typeof menuIconDialog.showModal === 'function') {
        menuIconDialog.showModal();
      } else {
        menuIconDialog.setAttribute('open', '');
      }
      menuIconSearch?.focus();
    });
  });

  const colorInputs = root instanceof HTMLInputElement && root.matches('[data-menu-color]')
    ? [root]
    : Array.from(root.querySelectorAll<HTMLInputElement>('[data-menu-color]'));
  colorInputs.forEach((input) => {
    if (input.dataset.colorPreviewReady === 'true') {
      return;
    }
    input.dataset.colorPreviewReady = 'true';
    const updatePreview = (value = input.value): void => {
      const item = input.closest<HTMLElement>('.menu-item-settings');
      const color = /^#[\da-f]{3}(?:[\da-f]{3})?$/i.test(value) ? value : '';
      item?.querySelectorAll<HTMLElement>('[data-menu-color-preview], [data-menu-icon-preview]')
        .forEach((preview) => { preview.style.color = color; });
    };
    if (jquery?.fn.wpColorPicker && typeof jquery(input).wpColorPicker === 'function') {
      jquery(input).wpColorPicker?.({
        change: (_event, ui) => updatePreview(ui.color.toString()),
        clear: () => updatePreview(''),
      });
    }
    input.addEventListener('input', () => updatePreview());
    input.addEventListener('change', () => updatePreview());
    updatePreview();
  });
}

menuIconSearch?.addEventListener('input', () => renderIconResults(menuIconSearch.value));
menuIconResults?.addEventListener('click', (event) => {
  const target = event.target;
  const button = target instanceof Element
    ? target.closest<HTMLButtonElement>('[data-menu-icon-option]')
    : null;
  if (!button || !activeMenuIconInput) {
    return;
  }
  const iconName = button.dataset.iconName;
  if (iconName) {
    activeMenuIconInput.value = iconName;
    const previewButton = activeMenuIconInput.parentElement?.querySelector<HTMLButtonElement>('[data-menu-icon-picker]');
    if (previewButton) {
      setMenuIconPreview(previewButton, iconName);
    }
    menuIconDialog?.close();
    activeMenuIconInput = null;
  }
});
menuIconDialog?.querySelector<HTMLButtonElement>('[data-menu-icon-close]')?.addEventListener('click', () => {
  menuIconDialog.close();
  activeMenuIconInput = null;
});
menuIconDialog?.querySelector<HTMLButtonElement>('[data-menu-icon-clear]')?.addEventListener('click', () => {
  const preview = activeMenuIconInput?.parentElement?.querySelector<HTMLElement>('[data-menu-icon-preview]');
  if (activeMenuIconInput) {
    activeMenuIconInput.value = '';
  }
  preview?.replaceChildren();
  menuIconDialog.close();
  activeMenuIconInput = null;
});

initializeMenuOptions(document);

const fieldConditions: Record<string, FieldCondition[]> = {
  padangkita_top_bar_date: [{ setting: 'padangkita_top_bar_enabled' }],
  padangkita_top_bar_date_format: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_top_bar_date' },
  ],
  padangkita_weather_enabled: [{ setting: 'padangkita_top_bar_enabled' }],
  padangkita_clock_enabled: [{ setting: 'padangkita_top_bar_enabled' }],
  padangkita_clock_timezone: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_clock_enabled' },
  ],
  padangkita_clock_custom_timezone: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_clock_enabled' },
    { setting: 'padangkita_clock_timezone', values: ['custom'] },
  ],
  padangkita_clock_seconds: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_clock_enabled' },
  ],
  padangkita_clock_separator: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_clock_enabled' },
  ],
  padangkita_clock_24h: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_clock_enabled' },
  ],
  padangkita_weather_condition: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_weather_enabled' },
  ],
  padangkita_weather_label: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_weather_enabled' },
  ],
  padangkita_weather_lat: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_weather_enabled' },
  ],
  padangkita_weather_lon: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_weather_enabled' },
  ],
  padangkita_weather_unit: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_weather_enabled' },
  ],
  padangkita_weather_locate: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_weather_enabled' },
  ],
  padangkita_weather_cache: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_weather_enabled' },
  ],
  padangkita_weather_location_picker: [
    { setting: 'padangkita_top_bar_enabled' },
    { setting: 'padangkita_weather_enabled' },
  ],
  padangkita_logo_invert_dark: [],
  padangkita_breaking_source: [{ setting: 'padangkita_breaking_news_enabled' }],
  padangkita_breaking_category_ids: [
    { setting: 'padangkita_breaking_news_enabled' },
    { setting: 'padangkita_breaking_source', values: ['category'] },
  ],
  padangkita_breaking_tag_ids: [
    { setting: 'padangkita_breaking_news_enabled' },
    { setting: 'padangkita_breaking_source', values: ['tag'] },
  ],
  padangkita_breaking_speed: [{ setting: 'padangkita_breaking_news_enabled' }],
  padangkita_homepage_feature_title: [{ setting: 'padangkita_homepage_feature_enabled' }],
  padangkita_homepage_feature_eyebrow: [{ setting: 'padangkita_homepage_feature_enabled' }],
  padangkita_homepage_feature_sidebar_title: [{ setting: 'padangkita_homepage_feature_enabled' }],
  padangkita_homepage_feature_mode: [{ setting: 'padangkita_homepage_feature_enabled' }],
  padangkita_homepage_feature_source: [{ setting: 'padangkita_homepage_feature_enabled' }],
  padangkita_homepage_feature_category: [
    { setting: 'padangkita_homepage_feature_enabled' },
    { setting: 'padangkita_homepage_feature_source', values: ['category'] },
  ],
  padangkita_homepage_feature_count: [{ setting: 'padangkita_homepage_feature_enabled' }],
  padangkita_homepage_category_count: [{ setting: 'padangkita_homepage_category_blocks_enabled' }],
  padangkita_homepage_category_1_enabled: [{ setting: 'padangkita_homepage_category_blocks_enabled' }],
  padangkita_homepage_category_2_enabled: [{ setting: 'padangkita_homepage_category_blocks_enabled' }],
  padangkita_homepage_category_3_enabled: [{ setting: 'padangkita_homepage_category_blocks_enabled' }],
  padangkita_homepage_category_1_term: [
    { setting: 'padangkita_homepage_category_blocks_enabled' },
    { setting: 'padangkita_homepage_category_1_enabled' },
  ],
  padangkita_homepage_category_1_layout: [
    { setting: 'padangkita_homepage_category_blocks_enabled' },
    { setting: 'padangkita_homepage_category_1_enabled' },
  ],
  padangkita_homepage_category_2_term: [
    { setting: 'padangkita_homepage_category_blocks_enabled' },
    { setting: 'padangkita_homepage_category_2_enabled' },
  ],
  padangkita_homepage_category_2_layout: [
    { setting: 'padangkita_homepage_category_blocks_enabled' },
    { setting: 'padangkita_homepage_category_2_enabled' },
  ],
  padangkita_homepage_category_3_term: [
    { setting: 'padangkita_homepage_category_blocks_enabled' },
    { setting: 'padangkita_homepage_category_3_enabled' },
  ],
  padangkita_homepage_category_3_layout: [
    { setting: 'padangkita_homepage_category_blocks_enabled' },
    { setting: 'padangkita_homepage_category_3_enabled' },
  ],
  padangkita_facebook_app_id: [
    { setting: 'padangkita_comments_disabled', negate: true },
    { setting: 'padangkita_comments_provider', values: ['facebook', 'both'] },
  ],
  padangkita_facebook_comments_count: [
    { setting: 'padangkita_comments_disabled', negate: true },
    { setting: 'padangkita_comments_provider', values: ['facebook', 'both'] },
  ],
  padangkita_facebook_comments_order: [
    { setting: 'padangkita_comments_disabled', negate: true },
    { setting: 'padangkita_comments_provider', values: ['facebook', 'both'] },
  ],
  padangkita_facebook_language: [
    { setting: 'padangkita_comments_disabled', negate: true },
    { setting: 'padangkita_comments_provider', values: ['facebook', 'both'] },
  ],
  padangkita_facebook_colorscheme: [
    { setting: 'padangkita_comments_disabled', negate: true },
    { setting: 'padangkita_comments_provider', values: ['facebook', 'both'] },
  ],
  padangkita_facebook_load: [
    { setting: 'padangkita_comments_disabled', negate: true },
    { setting: 'padangkita_comments_provider', values: ['facebook', 'both'] },
  ],
  padangkita_comments_hide_existing: [{ setting: 'padangkita_comments_disabled' }],
  padangkita_comments_provider: [
    { setting: 'padangkita_comments_disabled', negate: true },
  ],
  padangkita_single_related_count: [{ setting: 'padangkita_single_show_related' }],
  padangkita_pwa_name: [{ setting: 'padangkita_pwa_enabled' }],
  padangkita_pwa_short_name: [{ setting: 'padangkita_pwa_enabled' }],
  padangkita_pwa_description: [{ setting: 'padangkita_pwa_enabled' }],
  padangkita_pwa_theme_color: [{ setting: 'padangkita_pwa_enabled' }],
  padangkita_pwa_background_color: [{ setting: 'padangkita_pwa_enabled' }],
  padangkita_pwa_icon: [{ setting: 'padangkita_pwa_enabled' }],
  padangkita_pwa_install_prompt: [{ setting: 'padangkita_pwa_enabled' }],
  padangkita_pwa_install_delay: [
    { setting: 'padangkita_pwa_enabled' },
    { setting: 'padangkita_pwa_install_prompt' },
  ],
  padangkita_pwa_button_enabled: [{ setting: 'padangkita_pwa_enabled' }],
  padangkita_pwa_button_style: [
    { setting: 'padangkita_pwa_enabled' },
    { setting: 'padangkita_pwa_button_enabled' },
  ],
  padangkita_pwa_button_text: [
    { setting: 'padangkita_pwa_enabled' },
    { setting: 'padangkita_pwa_button_enabled' },
  ],
  padangkita_pwa_button_desc: [
    { setting: 'padangkita_pwa_enabled' },
    { setting: 'padangkita_pwa_button_enabled' },
  ],
  padangkita_pwa_screenshot_1: [{ setting: 'padangkita_pwa_enabled' }],
  padangkita_pwa_screenshot_2: [{ setting: 'padangkita_pwa_enabled' }],
  padangkita_pwa_screenshot_3: [{ setting: 'padangkita_pwa_enabled' }],
  padangkita_pwa_screenshot_4: [{ setting: 'padangkita_pwa_enabled' }],
};

function initializeFieldConditions(): void {
  const customize = (window as Window & { wp?: { customize?: CustomizerApi } }).wp?.customize;
  if (!customize) {
    return;
  }
  const featuredImageSettings = (window as Window & { padangkitaCustomizer?: CustomizerData })
    .padangkitaCustomizer?.featuredImageSettings ?? [];
  customize.control('padangkita_featured_image_link', (control) => {
    const update = (): void => {
      control.container.toggle(featuredImageSettings.some((id) => Boolean(customize(id)?.get())));
    };
    featuredImageSettings.forEach((id) => customize(id)?.bind(update));
    update();
  });
  Object.entries(fieldConditions).forEach(([controlId, conditions]) => {
    customize.control(controlId, (control) => {
      const update = (): void => {
        const visible = conditions.every((condition) => {
          const value = customize(condition.setting)?.get();
          const match = condition.values ? condition.values.includes(value) : Boolean(value);
          return condition.negate ? !match : match;
        });
        control.container.toggle(visible);
      };
      conditions.forEach((condition) => customize(condition.setting)?.bind(update));
      update();
    });
  });
}

function initializeResetButtons(): void {
  const customize = (window as Window & { wp?: { customize?: CustomizerApi } }).wp?.customize;
  const data = (window as Window & { padangkitaCustomizer?: CustomizerData }).padangkitaCustomizer;
  if (!customize || !data?.defaults) {
    return;
  }
  Object.entries(data.defaults).forEach(([id, defaultValue]) => {
    if (id.startsWith('padangkita_palette_')) {
      return;
    }
    customize.control(id, (control) => {
      const container = control.container[0];
      const setting = customize(id);
      if (!container || !setting) {
        return;
      }
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'button-link padangkita-reset-field';
      button.textContent = data.resetLabel ?? 'Reset to default';
      button.addEventListener('click', () => setting.set(defaultValue));
      container.append(button);
      const update = (): void => {
        button.hidden = String(setting.get()) === String(defaultValue);
      };
      setting.bind(update);
      update();
    });
  });
}

interface PickerPlace {
  label: string;
  meta: string;
}

interface PickerGeocode {
  name?: string;
  admin1?: string;
  admin2?: string;
  admin3?: string;
  admin4?: string;
  country?: string;
  timezone?: string;
  latitude: number;
  longitude: number;
}

interface MarketsEntry {
  type: string;
  id: string;
  label: string;
  note?: string;
  tab?: string;
  image?: string;
}

interface MarketsReference {
  crypto?: Array<{ id: string; symbol: string; name: string; image: string }>;
  stocks?: Array<{ id: string; name: string; note?: string }>;
  commodities?: Array<{ id: string; name: string }>;
  currencies?: Array<{ code: string; name: string }>;
}

type PickerStrings = Record<string, string> & { types: Record<string, string>; currencies: string[] };

const pickerMaxPlaces = 12;
const marketsMaxItems = 16;
const readyPickers = new WeakSet<HTMLElement>();
const remoteMarketImages = new Map<string, string>();

function pickerText(): PickerStrings {
  return ((window as Window & { padangkitaBlocksI18n?: PickerStrings }).padangkitaBlocksI18n ?? {
    types: {},
    currencies: [],
  }) as PickerStrings;
}

function marketsReference(): MarketsReference {
  return (window as Window & { padangkitaMarkets?: MarketsReference }).padangkitaMarkets ?? {};
}

function pickerElements(root: ParentNode, selector: string): HTMLElement[] {
  const found = Array.from(root.querySelectorAll<HTMLElement>(selector));
  if (root instanceof HTMLElement && root.matches(selector)) {
    found.unshift(root);
  }
  return found;
}

function h<K extends keyof HTMLElementTagNameMap>(
  tag: K,
  attributes: Record<string, string> = {},
  ...children: Array<Node | string>
): HTMLElementTagNameMap[K] {
  const node = document.createElement(tag);
  Object.entries(attributes).forEach(([name, value]) => {
    if (name === 'class') {
      node.className = value;
    } else {
      node.setAttribute(name, value);
    }
  });
  node.append(...children);
  return node;
}

function cleanLabel(text: string): string {
  return text.replace(/[|\n\r]/g, ' ').trim();
}

function currencyFlag(code: string): string {
  let country = code.slice(0, 2).toUpperCase();
  if (code === 'EUR') {
    country = 'EU';
  }
  if (!/^[A-Z]{2}$/.test(country)) {
    return '¤';
  }
  return String.fromCodePoint(...country.split('').map((char) => 127397 + char.charCodeAt(0)));
}

function marketThumb(item: MarketsEntry): HTMLElement {
  const coin = marketsReference().crypto?.find((entry) => entry.id === item.id);
  const image = coin?.image ?? item.image ?? remoteMarketImages.get(item.id);
  if (item.type === 'crypto' && image) {
    return h('img', { class: 'padangkita-thumb', src: image, alt: '', width: '28', height: '28', loading: 'lazy' });
  }
  if (item.type === 'forex') {
    return h('span', { class: 'padangkita-badge padangkita-thumb', 'aria-hidden': 'true' }, currencyFlag(item.id.split('/')[0]));
  }
  if (item.type === 'gold') {
    return h('span', { class: 'padangkita-badge padangkita-thumb is-gold', 'aria-hidden': 'true' }, 'Au');
  }
  return h(
    'span',
    { class: 'padangkita-badge padangkita-thumb', 'aria-hidden': 'true' },
    (item.label || item.id).replace(/[^A-Za-z0-9]/g, '').slice(0, 2).toUpperCase(),
  );
}

function itemRow(
  thumb: HTMLElement,
  title: string,
  meta: string,
  removeLabel: string,
  onRemove: () => void,
  onRename?: (value: string) => void,
): HTMLLIElement {
  const remove = h('button', { type: 'button', class: 'padangkita-remove button-link-delete', title: removeLabel, 'aria-label': `${removeLabel}: ${title}` }, '×');
  remove.addEventListener('click', onRemove);
  let name: HTMLElement = h('strong', {}, title);
  if (onRename) {
    const field = h('input', { type: 'text', class: 'padangkita-items__name', value: title, maxlength: '40', 'aria-label': title });
    field.addEventListener('change', () => {
      const value = cleanLabel(field.value);
      field.value = value || title;
      if (value && value !== title) {
        onRename(value);
      }
    });
    name = field;
  }
  return h('li', {}, thumb, h('span', { class: 'padangkita-items__text' }, name, h('small', {}, meta)), remove);
}

// A modal popup that looks like the front-end place dialog.
function openPickerDialog(icon: string, title: string, intro: string, body: HTMLElement[], close: string): HTMLDialogElement {
  const dialog = h('dialog', { class: 'padangkita-dialog', 'aria-label': title });
  const closeButton = h('button', { type: 'button', class: 'padangkita-dialog__close', 'aria-label': close }, '×');
  closeButton.addEventListener('click', () => dialog.close());
  const head = h(
    'header',
    { class: 'weather-dialog__head' },
    h('span', { class: 'weather-dialog__badge', 'aria-hidden': 'true' }, icon),
    h('div', {}, h('h2', { class: 'weather-dialog__title' }, title), h('p', { class: 'weather-dialog__intro' }, intro)),
  );
  dialog.append(h('div', { class: 'padangkita-dialog__content' }, closeButton, head, ...body));
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) {
      dialog.close();
    }
  });
  dialog.addEventListener('close', () => dialog.remove());
  document.body.append(dialog);
  dialog.showModal();
  return dialog;
}

function searchBar(placeholder: string, withButton: boolean, buttonText: string): {
  form: HTMLFormElement;
  input: HTMLInputElement;
  spinner: HTMLElement;
} {
  const input = h('input', { type: 'search', placeholder, autocomplete: 'off', 'aria-label': placeholder });
  const spinner = h('span', { class: 'spinner' });
  const form = h('form', { class: 'weather-dialog__search', role: 'search' }, input, spinner);
  if (withButton) {
    form.append(h('button', { type: 'submit', class: 'weather-dialog__btn weather-dialog__btn--primary' }, buttonText));
  }
  return { form, input, spinner };
}

function placeDialog(mode: 'weather' | 'clock', getPlaces: () => PickerPlace[], add: (place: PickerPlace) => boolean): void {
  const text = pickerText();
  const { form, input, spinner } = searchBar(text.searchPlace, true, text.search);
  const results = h('ul', { class: 'weather-dialog__results', 'aria-live': 'polite' });
  const status = h('p', { class: 'weather-dialog__status', role: 'status' });
  const counter = h('span', {});
  const done = h('button', { type: 'button', class: 'weather-dialog__btn weather-dialog__btn--primary' }, text.done);
  const footer = h('div', { class: 'padangkita-modal__footer' }, counter, done);
  const body: HTMLElement[] = [form];
  const updateCounter = (): void => {
    counter.textContent = `${getPlaces().length} / ${pickerMaxPlaces}`;
  };
  const has = (meta: string): boolean => getPlaces().some((place) => place.meta === meta);

  if (mode === 'clock') {
    const presets = h('div', { class: 'padangkita-presets' });
    [['WIB', 'Asia/Jakarta'], ['WITA', 'Asia/Makassar'], ['WIT', 'Asia/Jayapura'], ['UTC', 'UTC']].forEach(([label, zone]) => {
      const preset = h('button', { type: 'button', class: 'weather-dialog__btn' }, label);
      const sync = (): void => {
        preset.classList.toggle('is-added', has(zone));
        preset.textContent = `${has(zone) ? '✓ ' : ''}${label}`;
      };
      preset.addEventListener('click', () => {
        if (!has(zone) && !add({ label, meta: zone })) {
          status.textContent = text.limit;
        }
        sync();
        updateCounter();
      });
      sync();
      presets.append(preset);
    });
    body.push(presets);
  }
  body.push(results, status, footer);

  const dialog = openPickerDialog(
    mode === 'clock' ? '🕒' : '📍',
    mode === 'clock' ? text.dialogClock : text.dialogWeather,
    mode === 'clock' ? text.introClock : text.introWeather,
    body,
    text.close ?? 'Close',
  );
  done.addEventListener('click', () => dialog.close());
  updateCounter();
  input.focus();

  let token = 0;
  let timer = 0;
  const search = (): void => {
    const term = input.value.trim();
    if (term.length < 2) {
      results.replaceChildren();
      status.textContent = '';
      return;
    }
    const current = ++token;
    spinner.classList.add('is-active');
    status.textContent = text.searching;
    const url = new URL('https://geocoding-api.open-meteo.com/v1/search');
    url.searchParams.set('name', term);
    url.searchParams.set('count', '10');
    url.searchParams.set('language', document.documentElement.lang.slice(0, 2) || 'en');
    void fetch(url, { credentials: 'omit' })
      .then(async (response) => {
        if (!response.ok) {
          throw new Error(`Geocoding failed with status ${response.status}`);
        }
        return ((await response.json()) as { results?: PickerGeocode[] }).results ?? [];
      })
      .then((found) => {
        if (current !== token) {
          return;
        }
        const usable = found.filter((item) => mode === 'weather' || item.timezone);
        status.textContent = usable.length === 0 ? text.noResults : '';
        results.replaceChildren(
          ...usable.map((item) => {
            const meta = mode === 'clock' ? (item.timezone ?? '') : `${item.latitude.toFixed(4)}|${item.longitude.toFixed(4)}`;
            const area = [item.admin4, item.admin3, item.admin2, item.admin1, item.country]
              .filter((part, position, all) => part && part !== item.name && all.indexOf(part) === position)
              .join(', ');
            const name = h('span', { class: 'weather-dialog__result-name' }, `${has(meta) ? '✓ ' : ''}${item.name ?? ''}`);
            const button = h(
              'button',
              { type: 'button' },
              name,
              h('span', { class: 'weather-dialog__result-meta' }, area + (mode === 'clock' && item.timezone ? ` · ${item.timezone}` : '')),
            );
            button.addEventListener('click', () => {
              if (has(meta)) {
                return;
              }
              if (add({ label: cleanLabel(item.name ?? ''), meta })) {
                name.textContent = `✓ ${item.name ?? ''}`;
              } else {
                status.textContent = text.limit;
              }
              updateCounter();
            });
            return h('li', {}, button);
          }),
        );
      })
      .catch((error: unknown) => {
        if (current === token) {
          status.textContent = text.error;
        }
        console.warn('Padangkita could not search for places.', error);
      })
      .finally(() => {
        if (current === token) {
          spinner.classList.remove('is-active');
        }
      });
  };
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    window.clearTimeout(timer);
    search();
  });
  input.addEventListener('input', () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(search, 450);
  });
}

function initializePlacePickers(root: ParentNode): void {
  pickerElements(root, '[data-place-picker]').forEach((picker) => {
    if (readyPickers.has(picker)) {
      return;
    }
    const value = picker.querySelector<HTMLInputElement>('[data-place-value]');
    const list = picker.querySelector<HTMLElement>('[data-place-list]');
    const open = picker.querySelector<HTMLButtonElement>('[data-place-open]');
    if (!value || !list || !open) {
      return;
    }
    readyPickers.add(picker);
    const mode = picker.dataset.mode === 'clock' ? 'clock' : 'weather';
    const text = pickerText();
    let places: PickerPlace[] = value.value
      .split('\n')
      .map((line) => line.trim())
      .filter(Boolean)
      .map((line) => {
        const [label, ...rest] = line.split('|');
        return { label: label.trim(), meta: rest.join('|').trim() };
      })
      .filter((place) => place.label !== '' && place.meta !== '');

    const draw = (): void => {
      if (places.length === 0) {
        list.replaceChildren(h('li', { class: 'padangkita-field__empty' }, text.emptyPlaces));
        return;
      }
      list.replaceChildren(
        ...places.map((place, index) =>
          itemRow(
            h('span', { class: 'padangkita-badge padangkita-thumb', 'aria-hidden': 'true' }, mode === 'clock' ? '🕒' : '📍'),
            place.label,
            place.meta.replace('|', ', '),
            text.remove,
            () => {
              places = places.filter((_, position) => position !== index);
              commit();
            },
            (label) => {
              places = places.map((entry, position) => (position === index ? { ...entry, label } : entry));
              value.value = places.map((entry) => `${entry.label}|${entry.meta}`).join('\n');
              value.dispatchEvent(new Event('change', { bubbles: true }));
            },
          ),
        ),
      );
    };
    const commit = (): void => {
      value.value = places.map((place) => `${place.label}|${place.meta}`).join('\n');
      value.dispatchEvent(new Event('change', { bubbles: true }));
      draw();
    };
    open.addEventListener('click', () => {
      placeDialog(mode, () => places, (place) => {
        if (places.length >= pickerMaxPlaces || places.some((entry) => entry.meta === place.meta)) {
          return false;
        }
        places = [...places, place];
        commit();
        return true;
      });
    });
    draw();
  });
}

function marketCatalog(): MarketsEntry[] {
  const text = pickerText();
  const reference = marketsReference();
  const list: MarketsEntry[] = [{ type: 'gold', id: 'pax-gold', label: text.goldGram, note: 'PAXG', tab: 'commodities' }];
  reference.commodities?.forEach((item) => list.push({ type: 'stock', id: item.id, label: item.name, note: item.id, tab: 'commodities' }));
  reference.stocks?.forEach((item) => list.push({ type: 'stock', id: item.id, label: item.name, note: item.note ?? item.id, tab: 'stocks' }));
  reference.crypto?.forEach((item) => list.push({ type: 'crypto', id: item.id, label: item.name, note: item.symbol, tab: 'crypto', image: item.image }));
  ['USD/IDR', 'EUR/IDR', 'SGD/IDR', 'JPY/IDR', 'SAR/IDR', 'MYR/IDR', 'AUD/IDR', 'EUR/USD', 'GBP/USD'].forEach((pair) =>
    list.push({ type: 'forex', id: pair, label: pair, note: '', tab: 'currencies' }),
  );
  return list;
}

function marketsDialog(
  getItems: () => MarketsEntry[],
  setItems: (items: MarketsEntry[]) => void,
  currency: HTMLSelectElement | null,
): void {
  const text = pickerText();
  const catalog = marketCatalog();
  const known = new Set(catalog.map((entry) => `${entry.type}:${entry.id}`));
  let tab = 'all';
  let remote: MarketsEntry[] = [];
  let note = '';

  const { form, input, spinner } = searchBar(text.searchMarkets, false, '');
  const tabs = h('div', { class: 'padangkita-tabs', role: 'tablist' });
  const results = h('ul', { class: 'weather-dialog__results padangkita-catalog' });
  const status = h('p', { class: 'weather-dialog__status', role: 'status' });
  const selected = h('div', { class: 'padangkita-selected' });
  const done = h('button', { type: 'button', class: 'weather-dialog__btn weather-dialog__btn--primary' }, text.done);
  const footer = h('div', { class: 'padangkita-modal__footer' });

  const currencyOptions = (marketsReference().currencies ?? []).map((entry) =>
    h('option', { value: entry.code }, `${entry.code} — ${entry.name}`),
  );
  const from = h('select', { 'aria-label': text.from }, ...currencyOptions.map((option) => option.cloneNode(true)));
  const to = h('select', { 'aria-label': text.to }, ...currencyOptions.map((option) => option.cloneNode(true)));
  from.value = 'USD';
  to.value = 'IDR';
  const addPair = h('button', { type: 'button', class: 'weather-dialog__btn' }, text.addPair);
  const pair = h('div', { class: 'padangkita-pair' }, h('span', {}, text.pair), from, h('span', { 'aria-hidden': 'true' }, '→'), to, addPair);

  if (currency) {
    const mirror = h('select', {}, ...(text.currencies ?? []).map((code) => h('option', { value: code }, code.toUpperCase())));
    mirror.value = currency.value;
    mirror.addEventListener('change', () => {
      currency.value = mirror.value;
      currency.dispatchEvent(new Event('change', { bubbles: true }));
    });
    footer.append(h('label', { class: 'padangkita-currency' }, h('span', {}, text.currency), mirror));
  } else {
    footer.append(h('span', {}));
  }
  footer.append(done);

  const indexOf = (entry: MarketsEntry): number => getItems().findIndex((item) => item.type === entry.type && item.id === entry.id);
  const toggle = (entry: MarketsEntry): void => {
    const items = getItems();
    const index = indexOf(entry);
    if (index >= 0) {
      setItems(items.filter((_, position) => position !== index));
    } else if (items.length >= marketsMaxItems) {
      note = text.limitMarkets;
    } else {
      note = '';
      setItems([...items, { type: entry.type, id: entry.id, label: cleanLabel(entry.label) || entry.id }]);
    }
    draw();
  };

  const entryRow = (entry: MarketsEntry): HTMLLIElement => {
    const picked = indexOf(entry) >= 0;
    const button = h(
      'button',
      { type: 'button', 'aria-pressed': String(picked), class: picked ? 'is-selected' : '' },
      marketThumb(entry),
      h(
        'span',
        { class: 'padangkita-items__text' },
        h('strong', {}, entry.label),
        h('small', {}, [text.types[entry.type], entry.note].filter(Boolean).join(' · ')),
      ),
      h('span', { class: 'padangkita-pick', 'aria-hidden': 'true' }, picked ? '✓' : '+'),
    );
    button.addEventListener('click', () => toggle(entry));
    return h('li', {}, button);
  };

  function draw(): void {
    const term = input.value.trim().toLowerCase();
    const local = catalog
      .filter((entry) => (tab === 'all' || entry.tab === tab) && (!term || `${entry.label} ${entry.id} ${entry.note ?? ''}`.toLowerCase().includes(term)))
      .slice(0, 80);
    const online = remote.filter((entry) => !known.has(`${entry.type}:${entry.id}`));
    const rows: HTMLElement[] = local.map(entryRow);
    if (online.length > 0) {
      rows.push(h('li', { class: 'padangkita-catalog__heading' }, text.online), ...online.map(entryRow));
    }
    results.replaceChildren(...rows);
    status.textContent = note || (rows.length === 0 ? text.noMatch : '');
    pair.hidden = tab !== 'all' && tab !== 'currencies';
    tabs.querySelectorAll('button').forEach((button) => {
      const active = button.dataset.tab === tab;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-selected', String(active));
    });

    const items = getItems();
    selected.replaceChildren(
      h('h3', {}, `${text.selected} (${items.length}/${marketsMaxItems})`),
      items.length === 0
        ? h('p', { class: 'padangkita-field__empty' }, text.emptyMarkets)
        : h(
          'ul',
          {},
          ...items.map((item, index) => {
            const title = h('input', { type: 'text', value: item.label, maxlength: '40', 'aria-label': `${text.titleLabel}: ${item.id}` });
            title.addEventListener('change', () => {
              setItems(getItems().map((entry, position) => (position === index ? { ...entry, label: cleanLabel(title.value) || entry.id } : entry)));
            });
            const remove = h('button', { type: 'button', class: 'padangkita-remove button-link-delete', title: text.remove, 'aria-label': `${text.remove}: ${item.label}` }, '×');
            remove.addEventListener('click', () => {
              setItems(getItems().filter((_, position) => position !== index));
              draw();
            });
            return h('li', {}, marketThumb(item), title, remove);
          }),
        ),
    );
  }

  [['all', text.tabAll], ['commodities', text.tabCommodities], ['stocks', text.tabStocks], ['crypto', text.tabCrypto], ['currencies', text.tabCurrencies]].forEach(
    ([key, label]) => {
      const button = h('button', { type: 'button', role: 'tab', 'data-tab': key }, label);
      button.addEventListener('click', () => {
        tab = key;
        draw();
      });
      tabs.append(button);
    },
  );
  addPair.addEventListener('click', () => {
    if (from.value !== to.value) {
      const id = `${from.value}/${to.value}`;
      toggle({ type: 'forex', id, label: id });
    }
  });
  form.addEventListener('submit', (event) => event.preventDefault());

  const dialog = openPickerDialog('📈', text.dialogMarkets, text.introMarkets, [form, tabs, pair, results, status, selected, footer], text.close ?? 'Close');
  done.addEventListener('click', () => dialog.close());
  draw();
  input.focus();

  let token = 0;
  let timer = 0;
  input.addEventListener('input', () => {
    draw();
    window.clearTimeout(timer);
    const term = input.value.trim();
    if (term.length < 2) {
      remote = [];
      spinner.classList.remove('is-active');
      return;
    }
    timer = window.setTimeout(() => {
      const current = ++token;
      spinner.classList.add('is-active');
      const api = (window as Window & { wp?: { apiFetch?: (options: { path: string }) => Promise<MarketsEntry[]> } }).wp?.apiFetch;
      void api?.({ path: `/padangkita/v1/market-search?q=${encodeURIComponent(term)}` })
        .then((found) => {
          if (current === token) {
            remote = found ?? [];
            remote.forEach((entry) => entry.image && remoteMarketImages.set(entry.id, entry.image));
            draw();
          }
        })
        .catch(() => undefined)
        .finally(() => {
          if (current === token) {
            spinner.classList.remove('is-active');
          }
        });
    }, 500);
  });
}

function initializeMarketsPickers(root: ParentNode): void {
  pickerElements(root, '[data-markets-picker]').forEach((picker) => {
    if (readyPickers.has(picker)) {
      return;
    }
    const value = picker.querySelector<HTMLInputElement>('[data-markets-value]');
    const list = picker.querySelector<HTMLElement>('[data-markets-list]');
    const open = picker.querySelector<HTMLButtonElement>('[data-markets-open]');
    if (!value || !list || !open) {
      return;
    }
    readyPickers.add(picker);
    const text = pickerText();
    const currency = picker.closest('form, .widget-content, .widget-inside')?.querySelector<HTMLSelectElement>('select[name$="[currency]"]') ?? null;
    let items: MarketsEntry[] = value.value
      .split('\n')
      .map((line) => line.split('|'))
      .filter((parts) => parts.length >= 2 && parts[0].trim() !== '' && parts[1].trim() !== '')
      .map(([type, id, ...label]) => ({ type: type.trim(), id: id.trim(), label: label.join('|').trim() || id.trim() }));

    const draw = (): void => {
      if (items.length === 0) {
        list.replaceChildren(h('li', { class: 'padangkita-field__empty' }, text.emptyMarkets));
        return;
      }
      list.replaceChildren(
        ...items.map((item, index) =>
          itemRow(marketThumb(item), item.label, [text.types[item.type], item.id].join(' · '), text.remove, () => {
            setItems(items.filter((_, position) => position !== index));
          }, (label) => {
            value.value = items
              .map((entry, position) => `${entry.type}|${entry.id}|${cleanLabel(position === index ? label : entry.label)}`)
              .join('\n');
            items = items.map((entry, position) => (position === index ? { ...entry, label } : entry));
            value.dispatchEvent(new Event('change', { bubbles: true }));
          }),
        ),
      );
    };
    const setItems = (next: MarketsEntry[]): void => {
      items = next.slice(0, marketsMaxItems);
      value.value = items.map((item) => `${item.type}|${item.id}|${cleanLabel(item.label)}`).join('\n');
      value.dispatchEvent(new Event('change', { bubbles: true }));
      draw();
    };
    open.addEventListener('click', () => marketsDialog(() => items, setItems, currency));
    draw();
  });
}

function openCustomizerLocationDialog(
  container: HTMLElement,
  onChoose: (place: { label: string; lat: string; lon: string }) => void,
): void {
  const strings = {
    dialogTitle: container.dataset.dialogTitle || 'Weather location',
    dialogIntro: container.dataset.dialogIntro || 'Pick a place to see its current weather.',
    searchPlaceholder: container.dataset.searchPlaceholder || 'Search for a city or district',
    searchLabel: container.dataset.searchLabel || 'Search',
    noResults: container.dataset.noResults || 'No places found.',
    searching: container.dataset.searching || 'Searching…',
    error: container.dataset.error || 'Something went wrong. Please try again.',
    orCoords: container.dataset.orCoords || 'or use coordinates',
    latitudeLabel: container.dataset.latitudeLabel || 'Latitude',
    longitudeLabel: container.dataset.longitudeLabel || 'Longitude',
    applyLabel: container.dataset.applyLabel || 'Apply',
    useMyLocation: container.dataset.useMyLocation || 'Use my location',
    closeLabel: container.dataset.closeLabel || 'Close',
  };

  const { form, input, spinner } = searchBar(strings.searchPlaceholder, true, strings.searchLabel);
  const results = h('ul', { class: 'weather-dialog__results', 'aria-live': 'polite' });
  const status = h('p', { class: 'weather-dialog__status', role: 'status' });

  const divider = h('p', { class: 'weather-dialog__divider' }, h('span', {}, strings.orCoords));

  const latInput = h('input', { type: 'number', step: '0.0001', min: '-90', max: '90', placeholder: '-0.9471', required: '' });
  const lonInput = h('input', { type: 'number', step: '0.0001', min: '-180', max: '180', placeholder: '100.4172', required: '' });
  const coordsSubmit = h('button', { type: 'submit', class: 'weather-dialog__btn' }, strings.applyLabel);
  const coordsForm = h(
    'form',
    { class: 'weather-dialog__coords' },
    h('label', {}, h('span', {}, strings.latitudeLabel), latInput),
    h('label', {}, h('span', {}, strings.longitudeLabel), lonInput),
    coordsSubmit,
  );

  const locateBtn = h('button', { type: 'button', class: 'weather-dialog__btn' }, strings.useMyLocation);
  const actions = h('div', { class: 'weather-dialog__actions' }, locateBtn);

  const body: HTMLElement[] = [form, results, divider, coordsForm, actions, status];

  const dialog = openPickerDialog('📍', strings.dialogTitle, strings.dialogIntro, body, strings.closeLabel);

  const choose = (place: { label: string; lat: string; lon: string }): void => {
    onChoose(place);
    dialog.close();
  };

  coordsForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const latNum = parseFloat(latInput.value);
    const lonNum = parseFloat(lonInput.value);
    if (!Number.isFinite(latNum) || !Number.isFinite(lonNum)) {
      return;
    }
    const latStr = (Math.min(90, Math.max(-90, latNum))).toFixed(4);
    const lonStr = (Math.min(180, Math.max(-180, lonNum))).toFixed(4);
    choose({ label: `${latStr}, ${lonStr}`, lat: latStr, lon: lonStr });
  });

  locateBtn.addEventListener('click', () => {
    if (!('geolocation' in navigator)) {
      status.textContent = strings.error;
      return;
    }
    locateBtn.setAttribute('aria-busy', 'true');
    status.textContent = strings.searching;
    navigator.geolocation.getCurrentPosition(
      async (pos) => {
        locateBtn.removeAttribute('aria-busy');
        const lat = pos.coords.latitude.toFixed(4);
        const lon = pos.coords.longitude.toFixed(4);
        let name = '';
        try {
          const url = new URL('https://api.bigdatacloud.net/data/reverse-geocode-client');
          url.searchParams.set('latitude', lat);
          url.searchParams.set('longitude', lon);
          url.searchParams.set('localityLanguage', document.documentElement.lang.slice(0, 2) || 'id');
          const resp = await fetch(url, { credentials: 'omit' });
          if (resp.ok) {
            const data = (await resp.json()) as { locality?: string; city?: string };
            name = (data.locality || data.city || '').trim();
          }
        } catch {
          // ignore
        }
        choose({ label: name || `${lat}, ${lon}`, lat, lon });
      },
      () => {
        locateBtn.removeAttribute('aria-busy');
        status.textContent = strings.error;
      },
      { maximumAge: 10 * 60 * 1000, timeout: 10000 },
    );
  });

  let token = 0;
  let timer = 0;
  const search = (): void => {
    const term = input.value.trim();
    if (term.length < 2) {
      results.replaceChildren();
      status.textContent = '';
      return;
    }
    const current = ++token;
    spinner.classList.add('is-active');
    status.textContent = strings.searching;
    const url = new URL('https://geocoding-api.open-meteo.com/v1/search');
    url.searchParams.set('name', term);
    url.searchParams.set('count', '10');
    url.searchParams.set('language', document.documentElement.lang.slice(0, 2) || 'id');
    void fetch(url, { credentials: 'omit' })
      .then(async (response) => {
        if (!response.ok) {
          throw new Error(`Geocoding failed with status ${response.status}`);
        }
        return ((await response.json()) as { results?: PickerGeocode[] }).results ?? [];
      })
      .then((found) => {
        if (current !== token) {
          return;
        }
        status.textContent = found.length === 0 ? strings.noResults : '';
        results.replaceChildren(
          ...found.map((item) => {
            const latStr = item.latitude.toFixed(4);
            const lonStr = item.longitude.toFixed(4);
            const area = [item.admin4, item.admin3, item.admin2, item.admin1, item.country]
              .filter((part, position, all) => part && part !== item.name && all.indexOf(part) === position)
              .join(', ');
            const nameSpan = h('span', { class: 'weather-dialog__result-name' }, item.name ?? '');
            const metaSpan = h('span', { class: 'weather-dialog__result-meta' }, `${area ? area + ' · ' : ''}${latStr}, ${lonStr}`);
            const button = h('button', { type: 'button' }, nameSpan, metaSpan);
            button.addEventListener('click', () => {
              const label = cleanLabel(item.name ?? '');
              choose({ label, lat: latStr, lon: lonStr });
            });
            return h('li', {}, button);
          }),
        );
      })
      .catch((err: unknown) => {
        if (current === token) {
          status.textContent = strings.error;
        }
        console.warn('Padangkita location search failed:', err);
      })
      .finally(() => {
        if (current === token) {
          spinner.classList.remove('is-active');
        }
      });
  };

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    window.clearTimeout(timer);
    search();
  });
  input.addEventListener('input', () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(search, 400);
  });

  input.focus();
}

function initializeLocationPickers(root: ParentNode): void {
  const containers = pickerElements(root, '[data-customizer-location-picker]');
  containers.forEach((container) => {
    if (readyPickers.has(container)) {
      return;
    }
    const openBtn = container.querySelector<HTMLButtonElement>('[data-location-picker-open]');
    const currentDisplay = container.querySelector<HTMLElement>('[data-location-picker-current]');
    if (!openBtn) {
      return;
    }
    readyPickers.add(container);

    const latSetting = container.dataset.latSetting ?? 'padangkita_weather_lat';
    const lonSetting = container.dataset.lonSetting ?? 'padangkita_weather_lon';
    const labelSetting = container.dataset.labelSetting ?? 'padangkita_weather_label';

    const customize = (window as Window & { wp?: { customize?: CustomizerApi } }).wp?.customize;

    const updateDisplay = (): void => {
      if (!currentDisplay) {
        return;
      }
      const label = String(customize?.(labelSetting)?.get() ?? '');
      const lat = String(customize?.(latSetting)?.get() ?? '');
      const lon = String(customize?.(lonSetting)?.get() ?? '');
      if (label || (lat && lon)) {
        currentDisplay.textContent = `📍 ${label || 'Selected'} (${lat}, ${lon})`;
      } else {
        currentDisplay.textContent = '';
      }
    };

    customize?.(latSetting)?.bind(updateDisplay);
    customize?.(lonSetting)?.bind(updateDisplay);
    customize?.(labelSetting)?.bind(updateDisplay);
    updateDisplay();

    openBtn.addEventListener('click', () => {
      openCustomizerLocationDialog(container, (place) => {
        if (customize) {
          customize(latSetting)?.set(place.lat);
          customize(lonSetting)?.set(place.lon);
          customize(labelSetting)?.set(place.label);
        }
        const updateField = (id: string, value: string) => {
          const input = document.querySelector<HTMLInputElement>(`#_customize-input-${id}, input[data-customize-setting-link="${id}"]`);
          if (input) {
            input.value = value;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
          }
        };
        updateField(latSetting, place.lat);
        updateField(lonSetting, place.lon);
        updateField(labelSetting, place.label);
        updateDisplay();
      });
    });
  });
}

initializePlacePickers(document);
initializeMarketsPickers(document);
initializeLocationPickers(document);

initializeFieldConditions();
initializeResetButtons();

const observer = new MutationObserver((records) => {
  records.forEach((record) => {
    record.addedNodes.forEach((node) => {
      if (node instanceof HTMLElement) {
        initializeTermSelects(node);
        initializeSearchSelects(node);
        initializeMenuOptions(node);
        initializePlacePickers(node);
        initializeMarketsPickers(node);
        initializeLocationPickers(node);
      }
    });
  });
});
observer.observe(document.body, { childList: true, subtree: true });

// Widget forms can be injected or cloned by WordPress in ways a mutation observer may miss.
['pointerdown', 'focusin', 'click'].forEach((type) => {
  document.addEventListener(type, (event) => {
    const target = event.target instanceof HTMLElement ? event.target.closest<HTMLElement>('.widget, .widget-inside, .wp-block-legacy-widget, .customize-control') : null;
    if (target) {
      initializeTermSelects(target);
      initializeSearchSelects(target);
      initializePlacePickers(target);
      initializeMarketsPickers(target);
      initializeLocationPickers(target);
    }
  }, true);
});
jquery?.(document).on('widget-added widget-updated', (_event: unknown, widget: unknown): void => {
  const element = widget instanceof HTMLElement ? widget : (widget as { get?: (i: number) => unknown } | undefined)?.get?.(0);
  if (element instanceof HTMLElement) {
    initializeTermSelects(element);
    initializeSearchSelects(element);
    initializePlacePickers(element);
    initializeMarketsPickers(element);
    initializeLocationPickers(element);
  }
});
