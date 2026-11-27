export {};

const menuToggle = document.querySelector<HTMLButtonElement>('[data-menu-toggle]');
const mobileDrawer = document.querySelector<HTMLElement>('[data-mobile-drawer]');
const mobileBackdrop = document.querySelector<HTMLElement>('[data-mobile-backdrop]');
const mobileDrawerQuery = window.matchMedia('(max-width: 1100px)');

const adminBar = document.getElementById('wpadminbar');

function syncDrawerTop(): void {
  const visible = adminBar ? Math.max(0, Math.round(adminBar.getBoundingClientRect().bottom)) : 0;
  document.documentElement.style.setProperty('--drawer-top', `${visible}px`);
}

let drillStack: HTMLLIElement[] = [];
const drillBack = document.querySelector<HTMLElement>('[data-mobile-back]');
const drillBackLabel = drillBack?.querySelector<HTMLElement>('[data-mobile-back-label]');
const drillRoot = document.querySelector<HTMLElement>('[data-mobile-drawer] > ul.menu');

function renderDrill(): void {
  if (!drillRoot) {
    return;
  }
  drillRoot.querySelectorAll<HTMLLIElement>('li').forEach((item) => {
    item.hidden = false;
    item.classList.remove('is-branch');
  });
  drillStack.forEach((item) => {
    item.classList.add('is-branch');
    Array.from(item.parentElement?.children ?? []).forEach((sibling) => {
      if (sibling !== item && sibling instanceof HTMLLIElement) {
        sibling.hidden = true;
      }
    });
  });
  drillRoot.classList.toggle('is-drilled', drillStack.length > 0);
  if (drillBack) {
    drillBack.hidden = drillStack.length === 0;
  }
  const last = drillStack[drillStack.length - 1];
  if (drillBackLabel) {
    drillBackLabel.textContent = last?.querySelector(':scope > a')?.textContent?.trim() ?? '';
  }
  mobileDrawer?.scrollTo({ top: 0 });
}

function resetDrill(): void {
  drillStack = [];
  renderDrill();
}

function setupDrill(): void {
  if (!drillRoot) {
    return;
  }
  const backLabel = mobileDrawer?.dataset.backLabel ?? '';
  drillRoot.querySelectorAll<HTMLLIElement>('li.menu-item-has-children').forEach((item) => {
    const link = item.querySelector(':scope > a');
    const sub = item.querySelector<HTMLElement>(':scope > .sub-menu');
    if (!link || !sub) {
      return;
    }
    const next = document.createElement('button');
    next.type = 'button';
    next.className = 'mobile-drawer__next';
    next.setAttribute('aria-label', `${link.textContent?.trim() ?? ''}`);
    next.append(document.createTextNode('›'));
    link.after(next);
    next.addEventListener('click', () => {
      drillStack = [...drillStack, item];
      renderDrill();
    });
    const own = document.createElement('li');
    own.className = 'menu-item mobile-drawer__own';
    const clone = link.cloneNode(true) as HTMLAnchorElement;
    own.append(clone);
    sub.prepend(own);
  });
  drillBack?.querySelector('button')?.setAttribute('aria-label', backLabel);
  drillBack?.querySelector('button')?.addEventListener('click', () => {
    drillStack = drillStack.slice(0, -1);
    renderDrill();
  });
}

function setMobileDrawer(open: boolean, restoreFocus = false): void {
  if (!menuToggle || !mobileDrawer) {
    return;
  }
  mobileDrawer.classList.toggle('is-open', open);
  mobileBackdrop?.classList.toggle('is-open', open);
  mobileDrawer.toggleAttribute('inert', !open);
  document.body.classList.toggle('mobile-menu-open', open);
  if (open) {
    syncDrawerTop();
  } else {
    resetDrill();
  }
  menuToggle.setAttribute('aria-expanded', String(open));
  const label = menuToggle.dataset[open ? 'closeLabel' : 'openLabel'] ?? '';
  menuToggle.querySelector<HTMLElement>('.screen-reader-text')?.replaceChildren(label);
  if (open) {
    mobileDrawer.querySelector<HTMLElement>('a, button')?.focus();
  } else if (restoreFocus) {
    menuToggle.focus();
  }
}

menuToggle?.addEventListener('click', () => {
  setMobileDrawer(menuToggle.getAttribute('aria-expanded') !== 'true');
});
mobileBackdrop?.addEventListener('click', () => setMobileDrawer(false, true));
mobileDrawer?.querySelector('[data-mobile-close]')?.addEventListener('click', () => setMobileDrawer(false, true));
mobileDrawer?.addEventListener('click', (event) => {
  if (event.target instanceof Element && event.target.closest('a[href]')) {
    setMobileDrawer(false);
  }
});
document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && mobileDrawer?.classList.contains('is-open')) {
    setMobileDrawer(false, true);
  }
});
const blockBackgroundScroll = (event: Event): void => {
  event.preventDefault();
};
mobileBackdrop?.addEventListener('wheel', blockBackgroundScroll, { passive: false });
mobileBackdrop?.addEventListener('touchmove', blockBackgroundScroll, { passive: false });
window.addEventListener('scroll', () => {
  if (mobileDrawer?.classList.contains('is-open')) {
    syncDrawerTop();
  }
}, { passive: true });
setupDrill();
mobileDrawerQuery.addEventListener('change', (event) => {
  if (!event.matches) {
    setMobileDrawer(false);
  }
});

const primaryNavigation = document.querySelector<HTMLElement>('[data-primary-navigation]');
const primaryMenuContainer = primaryNavigation?.querySelector<HTMLElement>('[data-primary-menu]');
const primaryMenu = primaryMenuContainer?.querySelector<HTMLUListElement>('ul.menu');
const overflowMenu = primaryNavigation?.querySelector<HTMLElement>('[data-menu-overflow]');
const overflowToggle = overflowMenu?.querySelector<HTMLButtonElement>('[data-menu-overflow-toggle]');
const overflowPanel = overflowMenu?.querySelector<HTMLElement>('[data-menu-overflow-panel]');
const overflowList = overflowMenu?.querySelector<HTMLUListElement>('[data-menu-overflow-list]');

if (primaryNavigation && primaryMenuContainer && primaryMenu && overflowMenu && overflowList && overflowToggle) {
  const menuItems = Array.from(primaryMenu.children).filter(
    (item): item is HTMLLIElement => item instanceof HTMLLIElement,
  );

  const distributeMenuItems = (): void => {
    menuItems.forEach((item) => primaryMenu.append(item));
    overflowList.replaceChildren();
    overflowPanel?.setAttribute('hidden', '');
    overflowToggle.setAttribute('aria-expanded', 'false');
    overflowMenu.removeAttribute('data-active');

    if (getComputedStyle(primaryNavigation).display === 'none') {
      return;
    }

    let itemIndex = menuItems.length;
    while (
      itemIndex > 0
      && primaryMenu.getBoundingClientRect().width > primaryMenuContainer.clientWidth + 1
    ) {
      overflowList.prepend(menuItems[--itemIndex]);
    }
    overflowMenu.toggleAttribute('data-active', overflowList.children.length > 0);
    primaryNavigation.classList.add('is-overflow-ready');
  };

  let resizeFrame = 0;
  const scheduleMenuLayout = (): void => {
    if (resizeFrame !== 0) {
      window.cancelAnimationFrame(resizeFrame);
    }
    resizeFrame = window.requestAnimationFrame(() => {
      resizeFrame = 0;
      distributeMenuItems();
    });
  };

  overflowToggle.addEventListener('click', () => {
    if (!overflowPanel) {
      return;
    }
    const expanded = overflowToggle.getAttribute('aria-expanded') === 'true';
    overflowToggle.setAttribute('aria-expanded', String(!expanded));
    overflowPanel.hidden = expanded;
  });
  document.addEventListener('click', (event) => {
    if (event.target instanceof Node && !overflowMenu.contains(event.target)) {
      overflowPanel?.setAttribute('hidden', '');
      overflowToggle.setAttribute('aria-expanded', 'false');
    }
  });
  primaryNavigation.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && overflowToggle.getAttribute('aria-expanded') === 'true') {
      overflowPanel?.setAttribute('hidden', '');
      overflowToggle.setAttribute('aria-expanded', 'false');
      overflowToggle.focus();
    }
  });
  window.addEventListener('resize', distributeMenuItems, { passive: true });
  if ('ResizeObserver' in window) {
    new ResizeObserver(scheduleMenuLayout).observe(primaryNavigation);
  }
  void document.fonts?.ready.then(scheduleMenuLayout);
  distributeMenuItems();
}

const header = document.querySelector<HTMLElement>('[data-sticky-header]');
if (header && header.dataset.sticky === 'true') {
  const updateStickyState = (): void => {
    header.classList.toggle('is-sticky', window.scrollY > 24);
  };
  window.addEventListener('scroll', updateStickyState, { passive: true });
  updateStickyState();
}

if (header) {
  const documentRoot = document.documentElement;
  const publishHeaderHeight = (): void => {
    const adminBar = document.getElementById('wpadminbar');
    if (adminBar && getComputedStyle(adminBar).position === 'fixed') {
      documentRoot.style.setProperty('--admin-bar-height', `${adminBar.offsetHeight}px`);
    }
    const sticky = header.dataset.sticky === 'true';
    documentRoot.style.setProperty('--sticky-header-height', sticky ? `${header.offsetHeight}px` : '0px');
  };
  publishHeaderHeight();
  window.addEventListener('resize', publishHeaderHeight, { passive: true });
  if ('ResizeObserver' in window) {
    new ResizeObserver(publishHeaderHeight).observe(header);
  }
}

const ticker = document.querySelector<HTMLElement>('[data-breaking-ticker]');
const tickerTrack = ticker?.querySelector<HTMLElement>('[data-ticker-track]');
const tickerList = tickerTrack?.querySelector<HTMLUListElement>('[data-ticker-list]');
const tickerButton = ticker?.querySelector<HTMLButtonElement>('[data-ticker-pause]');
if (ticker && tickerList && tickerButton) {
  const items = Array.from(tickerList.querySelectorAll<HTMLLIElement>(':scope > li'));
  let paused = ticker.dataset.tickerPaused === 'true';
  let timer = 0;
  const duration = Math.max(2000, (Number(ticker.dataset.tickerDuration) || 5) * 1000);
  const update = (): void => {
    tickerButton.setAttribute('aria-pressed', String(paused));
    tickerButton.setAttribute('aria-label', paused ? tickerButton.dataset.resumeLabel ?? '' : tickerButton.dataset.pauseLabel ?? '');
    tickerButton.textContent = paused ? tickerButton.dataset.resumeText ?? '' : tickerButton.dataset.pauseText ?? '';
    window.clearInterval(timer);
    if (!paused && items.length > 1) {
      timer = window.setInterval(() => {
        if (ticker.contains(document.activeElement)) return;
        const current = tickerList.firstElementChild;
        const next = current?.nextElementSibling;
        if (!(current instanceof HTMLLIElement) || !(next instanceof HTMLLIElement)) return;
        current.setAttribute('aria-hidden', 'true');
        current.querySelector('a')?.setAttribute('tabindex', '-1');
        next.setAttribute('aria-hidden', 'false');
        next.querySelector('a')?.setAttribute('tabindex', '0');
        tickerList.style.transform = 'translateY(-2rem)';
        window.setTimeout(() => {
          tickerList.style.transition = 'none';
          tickerList.append(current);
          tickerList.style.transform = '';
          void tickerList.offsetHeight;
          tickerList.style.transition = '';
        }, 450);
      }, duration);
    }
  };
  if (items.length > 1) {
    tickerButton.addEventListener('click', () => {
      paused = !paused;
      const secure = window.location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = `padangkita_ticker_paused=${paused ? '1' : '0'}; Path=/; Max-Age=31536000; SameSite=Lax${secure}`;
      update();
    });
    update();
  } else {
    tickerButton.hidden = true;
  }
}

const searchDialog = document.querySelector<HTMLDialogElement>('[data-search-dialog]');
document.querySelectorAll<HTMLButtonElement>('[data-search-open]').forEach((button) => {
  button.addEventListener('click', () => {
    if (!searchDialog) {
      return;
    }
    if (typeof searchDialog.showModal === 'function') {
      searchDialog.showModal();
    } else {
      searchDialog.setAttribute('open', '');
    }
    searchDialog.querySelector<HTMLInputElement>('input[type="search"]')?.focus();
  });
});
function closeSearchDialog(): void {
  if (!searchDialog) {
    return;
  }
  if (typeof searchDialog.close === 'function' && searchDialog.open) {
    searchDialog.close();
  } else {
    searchDialog.removeAttribute('open');
  }
}

searchDialog?.querySelector<HTMLButtonElement>('[data-search-backdrop]')
  ?.addEventListener('click', closeSearchDialog);
document.querySelectorAll<HTMLButtonElement>('[data-search-close]').forEach((button) => {
  button.addEventListener('click', () => {
    closeSearchDialog();
  });
});

type ColorScheme = 'system' | 'light' | 'dark';

const rootElement = document.documentElement;
const themeToggle = document.querySelector<HTMLButtonElement>('[data-theme-toggle]');
const systemDarkPreference = window.matchMedia('(prefers-color-scheme: dark)');

function isColorScheme(value: string | undefined | null): value is ColorScheme {
  return value === 'system' || value === 'light' || value === 'dark';
}

function readStoredColorScheme(): 'light' | 'dark' | null {
  const stored = document.cookie.match(/(?:^|;\s*)padangkita_color_scheme=(light|dark)(?:;|$)/);
  return stored?.[1] === 'light' || stored?.[1] === 'dark' ? stored[1] : null;
}

function storeColorScheme(scheme: 'light' | 'dark'): void {
  const secure = window.location.protocol === 'https:' ? '; Secure' : '';
  document.cookie = `padangkita_color_scheme=${scheme}; Path=/; Max-Age=31536000; SameSite=Lax${secure}`;
}

function isDarkColorScheme(): boolean {
  if (rootElement.dataset.colorScheme === 'dark') {
    return true;
  }
  if (rootElement.dataset.colorScheme === 'light') {
    return false;
  }
  return systemDarkPreference.matches;
}

function updateThemeToggle(): void {
  if (!themeToggle) {
    return;
  }
  const darkMode = isDarkColorScheme();
  const label = darkMode ? 'Switch to light theme' : 'Switch to dark theme';
  themeToggle.setAttribute('aria-pressed', String(darkMode));
  themeToggle.setAttribute('aria-label', label);
  themeToggle.querySelector<HTMLElement>('.screen-reader-text')?.replaceChildren(label);
}

const configuredColorScheme = rootElement.dataset.colorScheme;
if (isColorScheme(configuredColorScheme)) {
  rootElement.dataset.colorScheme = themeToggle
    ? readStoredColorScheme() ?? configuredColorScheme
    : configuredColorScheme;
}
updateThemeToggle();
systemDarkPreference.addEventListener('change', updateThemeToggle);
themeToggle?.addEventListener('click', () => {
  const nextColorScheme = isDarkColorScheme() ? 'light' : 'dark';
  rootElement.dataset.colorScheme = nextColorScheme;
  updateThemeToggle();
  storeColorScheme(nextColorScheme);
});

function updateArticleLayout(container: HTMLElement, layout: 'grid' | 'list'): void {
  container.classList.toggle('news-grid', layout === 'grid');
  container.classList.toggle('news-list', layout === 'list');
  container.dataset.currentLayout = layout;
  container.querySelectorAll<HTMLElement>('.news-card').forEach((card) => {
    card.classList.toggle('news-card--list', layout === 'list');
  });
  const section = container.closest<HTMLElement>('.page-section');
  section?.querySelectorAll<HTMLButtonElement>('[data-layout-choice]').forEach((button) => {
    button.setAttribute('aria-pressed', String(button.dataset.layoutChoice === layout));
  });
}

document.querySelectorAll<HTMLElement>('[data-layout-switcher]').forEach((switcher) => {
  switcher.querySelectorAll<HTMLButtonElement>('[data-layout-choice]').forEach((button) => {
    button.addEventListener('click', () => {
      const layout = button.dataset.layoutChoice;
      const container = switcher.parentElement?.querySelector<HTMLElement>('[data-article-layout]');
      if ((layout !== 'grid' && layout !== 'list') || !container) {
        return;
      }
      updateArticleLayout(container, layout);
      const secure = window.location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = `padangkita_layout_${switcher.dataset.layoutScope ?? 'archive'}=${layout}; Path=/; Max-Age=31536000; SameSite=Lax${secure}`;
    });
  });
});

document.querySelectorAll<HTMLElement>('[data-pagination-mode]').forEach((navigation) => {
  const link = navigation.querySelector<HTMLAnchorElement>('[data-load-more]');
  const feed = navigation.parentElement?.querySelector<HTMLElement>('[data-paginated-feed]');
  const status = navigation.querySelector<HTMLElement>('[data-load-status]');
  if (!link || !feed) return;

  let loading = false;
  const MAX_INFINITE_LOADS = 5;
  let infiniteLoadsCount = 0;
  let autoScrollActive = navigation.dataset.paginationMode === 'infinite';
  let infiniteObserver: IntersectionObserver | null = null;
  const savedCards = new WeakMap<HTMLElement, HTMLElement>();
  const cardObserver = 'IntersectionObserver' in window ? new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      const element = entry.target;
      if (!(element instanceof HTMLElement)) return;
      const card = savedCards.get(element);
      if (entry.isIntersecting && card) {
        card.classList.toggle('news-card--list', feed.classList.contains('news-list'));
        cardObserver?.unobserve(element);
        element.replaceWith(card);
        cardObserver?.observe(card);
      } else if (!entry.isIntersecting && element.matches('.news-card') && !element.contains(document.activeElement)) {
        const height = element.getBoundingClientRect().height;
        if (height <= 0) return;
        const placeholder = document.createElement('div');
        placeholder.style.height = `${height}px`;
        placeholder.setAttribute('aria-hidden', 'true');
        savedCards.set(placeholder, element);
        cardObserver?.unobserve(element);
        element.replaceWith(placeholder);
        cardObserver?.observe(placeholder);
      }
    });
  }, { rootMargin: '1500px 0px' }) : null;
  const observeCards = (cards: Element[]): void => cards.forEach((card) => cardObserver?.observe(card));
  observeCards(Array.from(feed.children));

  const loadNext = async (isAutoScroll = false): Promise<void> => {
    if (loading || link.hidden) return;
    loading = true;
    const url = link.href;
    link.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(url, { credentials: 'same-origin' });
      if (response.status === 404) {
        link.hidden = true;
        return;
      }
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
      const nextFeed = doc.querySelector<HTMLElement>('[data-paginated-feed]');
      if (!nextFeed || nextFeed.children.length === 0) {
        window.location.assign(url);
        return;
      }
      const cards = Array.from(nextFeed.children);
      const list = feed.classList.contains('news-list');
      cards.forEach((card) => {
        card.classList.toggle('news-card--list', list);
        feed.append(card);
      });
      observeCards(cards);
      const nextLink = doc.querySelector<HTMLAnchorElement>('[data-load-more]');
      if (nextLink) {
        link.href = nextLink.href;
        if (isAutoScroll) {
          infiniteLoadsCount++;
          if (infiniteLoadsCount >= MAX_INFINITE_LOADS) {
            autoScrollActive = false;
            infiniteObserver?.disconnect();
            navigation.dataset.paginationMode = 'next-page';
            link.classList.add('pagination__next-page-btn');
            link.textContent = link.dataset.nextText || 'Lihat Halaman Berikutnya ›';
          }
        }
      } else {
        link.hidden = true;
      }
      if (status) status.textContent = status.dataset.loadedText ?? '';
    } catch (error) {
      console.error('Padangkita could not load the next news page.', error);
      window.location.assign(url);
    } finally {
      link.removeAttribute('aria-busy');
      loading = false;
      if (autoScrollActive && !link.hidden) {
        const bounds = link.getBoundingClientRect();
        if (bounds.top < window.innerHeight + 300 && bounds.bottom > -300) {
          window.setTimeout(() => { void loadNext(true); }, 0);
        }
      }
    }
  };
  link.addEventListener('click', (event) => {
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (!autoScrollActive && infiniteLoadsCount >= MAX_INFINITE_LOADS) {
      window.location.assign(link.href);
      return;
    }
    event.preventDefault();
    void loadNext(false);
  });
  if (autoScrollActive && 'IntersectionObserver' in window) {
    infiniteObserver = new IntersectionObserver((entries) => {
      if (entries.some((entry) => entry.isIntersecting) && autoScrollActive) {
        void loadNext(true);
      }
    }, { rootMargin: '300px' });
    infiniteObserver.observe(link);
  }
});

document.querySelectorAll<HTMLElement>('[data-home-slider]').forEach((slider) => {
  const track = slider.querySelector<HTMLElement>('[data-slider-track]');
  const slides = Array.from(slider.querySelectorAll<HTMLElement>('[data-slider-slide]'));
  const status = slider.querySelector<HTMLElement>('[data-slider-status]');
  if (!track || slides.length < 2) {
    return;
  }

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let activeIndex = 0;
  const dotsBox = slider.querySelector<HTMLElement>('[data-slider-dots]');
  const dots = slides.map((_, index) => {
    const dot = document.createElement('button');
    dot.type = 'button';
    dot.className = 'home-hero__dot';
    dot.setAttribute('aria-label', `${index + 1} / ${slides.length}`);
    dot.addEventListener('click', () => goTo(index));
    dotsBox?.append(dot);
    return dot;
  });
  enableDragScroll(track);
  const currentIndex = (): number => Math.round(track.scrollLeft / Math.max(1, track.clientWidth)) || 0;
  const markActive = (): void => {
    activeIndex = Math.abs(currentIndex());
    slides.forEach((slide, index) => {
      slide.toggleAttribute('inert', index !== activeIndex);
    });
    dots.forEach((dot, index) => dot.setAttribute('aria-current', String(index === activeIndex)));
    if (status) {
      status.textContent = (status.dataset.format ?? '%1$d / %2$d')
        .replace('%1$d', String(activeIndex + 1))
        .replace('%2$d', String(slides.length));
    }
  };
  const goTo = (index: number): void => {
    const target = (index + slides.length) % slides.length;
    const direction = track.dir === 'rtl' || document.dir === 'rtl' ? -1 : 1;
    track.scrollTo({
      left: target * track.clientWidth * direction,
      behavior: reducedMotion.matches ? 'auto' : 'smooth',
    });
  };

  let scrollTimer = 0;
  track.addEventListener('scroll', () => {
    window.clearTimeout(scrollTimer);
    scrollTimer = window.setTimeout(markActive, 80);
  }, { passive: true });
  window.addEventListener('resize', () => goTo(activeIndex), { passive: true });
  slider.querySelector<HTMLButtonElement>('[data-slider-previous]')?.addEventListener('click', () => {
    goTo(activeIndex - 1);
  });
  slider.querySelector<HTMLButtonElement>('[data-slider-next]')?.addEventListener('click', () => {
    goTo(activeIndex + 1);
  });
  slider.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
      const forward = (event.key === 'ArrowRight') !== (document.dir === 'rtl');
      goTo(activeIndex + (forward ? 1 : -1));
    }
  });
  markActive();
});

document.querySelectorAll<HTMLElement>('[data-reading-tools]').forEach((tools) => {
  const article = tools.closest<HTMLElement>('.single-article');
  const output = tools.querySelector<HTMLOutputElement>('[data-font-size-label]');
  if (!article || !output) {
    return;
  }

  const clampSize = (value: string | undefined, fallback: number): number => {
    const parsed = Number.parseInt(value ?? '', 10);
    return Number.isFinite(parsed) ? Math.min(24, Math.max(8, parsed)) : fallback;
  };
  const defaultSize = clampSize(tools.dataset.defaultSize, 16);
  let fontSize = clampSize(tools.dataset.fontSize, defaultSize);
  const updateFontSize = (persist = false): void => {
    article.style.setProperty('--article-font-size', `${fontSize}px`);
    output.value = `${fontSize}px`;
    output.textContent = `${fontSize}px`;
    if (persist) {
      const secure = window.location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = `padangkita_article_font_size=${fontSize}; Path=/; Max-Age=31536000; SameSite=Lax${secure}`;
    }
  };
  updateFontSize();

  tools.querySelector<HTMLButtonElement>('[data-font-size-decrease]')?.addEventListener('click', () => {
    fontSize = Math.max(8, fontSize - 1);
    updateFontSize(true);
  });
  tools.querySelector<HTMLButtonElement>('[data-font-size-increase]')?.addEventListener('click', () => {
    fontSize = Math.min(24, fontSize + 1);
    updateFontSize(true);
  });
  tools.querySelector<HTMLButtonElement>('[data-font-size-reset]')?.addEventListener('click', () => {
    fontSize = defaultSize;
    updateFontSize(true);
  });
});

async function copyShareUrl(url: string): Promise<void> {
  if (navigator.clipboard?.writeText) {
    await navigator.clipboard.writeText(url);
    return;
  }

  const input = document.createElement('textarea');
  input.value = url;
  input.setAttribute('readonly', '');
  input.style.position = 'fixed';
  input.style.opacity = '0';
  document.body.append(input);
  input.select();
  const copied = document.execCommand('copy');
  input.remove();
  if (!copied) {
    throw new Error('The browser could not copy the article link.');
  }
}

document.querySelectorAll<HTMLElement>('[data-article-sharing]').forEach((sharing) => {
  const copyButton = sharing.querySelector<HTMLButtonElement>('[data-share-copy]');
  const nativeButton = sharing.querySelector<HTMLButtonElement>('[data-share-native]');
  const printButton = sharing.querySelector<HTMLButtonElement>('[data-share-print]');
  const status = sharing.querySelector<HTMLElement>('[data-share-status]');
  const url = copyButton?.dataset.shareUrl ?? window.location.href;
  const title = document.querySelector('h1')?.textContent?.trim() ?? document.title;
  let copyTimeout: number | null = null;
  copyButton?.addEventListener('click', () => {
    void copyShareUrl(url)
      .then(() => {
        if (status) {
          clearTimeout(copyTimeout ?? 0);
          status.textContent = copyButton.dataset.copySuccess ?? '';
          copyTimeout = setTimeout(() => {
            status.textContent = '';
          }, 1500) as unknown as number;
        }
      })
      .catch((error: unknown) => {
        console.error('Padangkita could not copy the article URL.', error);
        if (status) {
          status.textContent = copyButton.dataset.copyError ?? '';
        }
      });
  });

  if (nativeButton && !navigator.share) {
    nativeButton.hidden = true;
  }
  nativeButton?.addEventListener('click', () => {
    if (!navigator.share) return;
    void navigator.share({ title, url }).catch((error: unknown) => {
      if (error instanceof DOMException && error.name === 'AbortError') {
        return;
      }
      console.error('Padangkita could not open the native share sheet.', error);
    });

  });

  printButton?.addEventListener('click', () => window.print());
});

interface TrayDigitaAnalyticsConfig {
  cookie: string;
  url: string;
  header: string;
}

interface TrackerResponse {
  code?: number;
  error?: string;
}

declare global {
  interface Window {
    __traydigita_analytics?: TrayDigitaAnalyticsConfig;
  }
}

const trackerLifetime = 60 * 60 * 1000;

function getTrackingStorage(): Storage | null {
  try {
    const storage = window.localStorage;
    const probeKey = `padangkita-storage-test-${Date.now()}`;
    storage.setItem(probeKey, '1');
    storage.removeItem(probeKey);
    return storage;
  } catch (error) {
    if (error instanceof DOMException && ['SecurityError', 'QuotaExceededError'].includes(error.name)) {
      console.warn('Padangkita view tracking is disabled because browser storage is unavailable.', error);
      return null;
    }
    throw error;
  }
}

function readTrackingCookie(name: string): string | null {
  const prefix = `${encodeURIComponent(name)}=`;
  const cookie = document.cookie.split(';').map((part) => part.trim()).find((part) => part.startsWith(prefix));
  if (!cookie) {
    return null;
  }
  return decodeURIComponent(cookie.slice(prefix.length));
}

function ensureTrackingCookie(name: string): string | null {
  const now = Date.now();
  const existing = readTrackingCookie(name);
  const existingTimestamp = existing !== null && /^\d+$/.test(existing) ? Number(existing) : 0;
  const timestamp = existingTimestamp >= now - trackerLifetime && existingTimestamp <= now + 60_000
    ? String(existingTimestamp)
    : String(now);

  if (timestamp !== existing) {
    const secure = window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = `${encodeURIComponent(name)}=${timestamp}; Max-Age=3600; Path=/; SameSite=Lax${secure}`;
  }

  return readTrackingCookie(name) === timestamp ? timestamp : null;
}

async function createTrackerSignature(postId: number, cookieTimestamp: string): Promise<string> {
  const key = await window.crypto.subtle.importKey(
    'raw',
    new TextEncoder().encode(cookieTimestamp),
    { name: 'HMAC', hash: 'SHA-1' },
    false,
    ['sign'],
  );
  const signature = await window.crypto.subtle.sign(
    'HMAC',
    key,
    new TextEncoder().encode(`${postId}:${navigator.userAgent}`),
  );
  return Array.from(new Uint8Array(signature), (byte) => byte.toString(16).padStart(2, '0')).join('');
}

async function trackPostView(): Promise<void> {
  const config = window.__traydigita_analytics;
  const postId = Number.parseInt(
    document.querySelector<HTMLElement>('[data-traydigita-post-id]')?.dataset.traydigitaPostId ?? '',
    10,
  );
  if (!config || !Number.isInteger(postId) || postId < 1 || !window.crypto?.subtle) {
    return;
  }

  const storage = getTrackingStorage();
  if (!storage) {
    return;
  }
  const storageKey = `padangkita:traydigita-view:${postId}`;
  const lastSent = Number(storage.getItem(storageKey) ?? 0);
  if (Number.isFinite(lastSent) && Date.now() - lastSent < trackerLifetime) {
    return;
  }

  const cookieTimestamp = ensureTrackingCookie(config.cookie);
  if (!cookieTimestamp) {
    console.warn('Padangkita could not create the Stack analytics cookie; view tracking was skipped.');
    return;
  }

  const signature = await createTrackerSignature(postId, cookieTimestamp);
  const endpoint = new URL(`${config.url.replace(/\/$/, '')}/${postId}`, window.location.origin);
  let response: Response;
  try {
    response = await fetch(endpoint, {
      method: 'GET',
      credentials: 'same-origin',
      headers: {
        'x-requested-for': config.header,
        'x-authorize-track': signature,
      },
    });
  } catch (error) {
    console.error('Padangkita could not send the Stack analytics request.', error);
    return;
  }

  if (!response.ok) {
    console.error(`Padangkita analytics endpoint returned HTTP ${response.status}.`);
    return;
  }
  const result = await response.json() as TrackerResponse;
  if (result.code !== 200) {
    console.warn('TrayDigita Stack rejected the Padangkita view event.', result.error ?? 'Unknown tracker error.');
    return;
  }
  storage.setItem(storageKey, String(Date.now()));
}

void trackPostView().catch((error: unknown) => {
  console.error('Padangkita view tracking failed.', error);
});

const serviceWorkerUrl = document.querySelector<HTMLMetaElement>('meta[name="padangkita-service-worker"]')?.content;
if (serviceWorkerUrl && 'serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    void navigator.serviceWorker.register(serviceWorkerUrl).catch((error: unknown) => {
      console.error('Padangkita could not register its service worker.', error);
    });
  });
}

interface BeforeInstallPromptEvent extends Event {
  prompt(): Promise<void>;
  userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

const clockElement = document.querySelector<HTMLElement>('[data-clock]');

if (clockElement) {
  const clock = clockElement;
  const timeElement = clock.querySelector<HTMLElement>('[data-clock-time]');
  const mode = clock.dataset.mode ?? 'site';
  const zone = clock.dataset.zone ?? '';
  const offsetMinutes = Number(clock.dataset.offset ?? '0');
  const showSeconds = clock.dataset.seconds === 'true';
  const hour12 = clock.dataset.hour12 === 'true';
  const separator = clock.dataset.separator === '.' ? '.' : ':';
  const options: Intl.DateTimeFormatOptions = {
    hour: hour12 ? 'numeric' : '2-digit',
    minute: '2-digit',
    hour12,
  };
  if (showSeconds) {
    options.second = '2-digit';
  }
  let useOffset = false;
  if (mode !== 'device') {
    if (zone) {
      options.timeZone = zone;
    } else {
      options.timeZone = 'UTC';
      useOffset = true;
    }
  }
  const formatter = new Intl.DateTimeFormat(document.documentElement.lang || undefined, options);
  let timer = 0;

  const paint = (): void => {
    if (!timeElement) {
      return;
    }
    const now = useOffset ? new Date(Date.now() + offsetMinutes * 60000) : new Date();
    timeElement.textContent = formatter
      .formatToParts(now)
      .map((part) => (part.type === 'literal' && /^[:.\s]+$/.test(part.value) && part.value.trim() !== '' ? separator : part.value))
      .join('');
  };
  const schedule = (): void => {
    window.clearTimeout(timer);
    paint();
    if (document.hidden) {
      return;
    }
    const step = showSeconds ? 1000 : 60000;
    timer = window.setTimeout(schedule, step - (Date.now() % step) + 5);
  };

  document.addEventListener('visibilitychange', schedule);
  schedule();
}

interface WeatherSnapshot {
  temperature: number;
  code: number;
  isDay: boolean;
  savedAt: number;
}

interface WeatherPlace {
  lat: number;
  lon: number;
  label: string;
}

interface GeocodeResult {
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

function placeMeta(item: GeocodeResult): string {
  const seen = new Set<string>([item.name ?? '']);
  return [item.admin4, item.admin3, item.admin2, item.admin1, item.country]
    .filter((part): part is string => {
      if (!part || seen.has(part)) {
        return false;
      }
      seen.add(part);
      return true;
    })
    .join(', ');
}

function placeShortLabel(item: GeocodeResult): string {
  const name = item.name ?? '';
  const area = item.admin2 ?? item.admin3 ?? item.admin1;
  return area && area !== name ? `${name}, ${area}` : name;
}

async function fetchPlaces(query: string): Promise<GeocodeResult[]> {
  const url = new URL('https://geocoding-api.open-meteo.com/v1/search');
  url.searchParams.set('name', query);
  url.searchParams.set('count', '10');
  url.searchParams.set('language', document.documentElement.lang.slice(0, 2) || 'en');
  const response = await fetch(url, { credentials: 'omit' });
  if (!response.ok) {
    throw new Error(`Geocoding failed with status ${response.status}`);
  }
  return ((await response.json()) as { results?: GeocodeResult[] }).results ?? [];
}

const placeSearchTokens = new WeakMap<HTMLElement, number>();

function runPlaceSearch(
  form: HTMLFormElement,
  list: HTMLElement,
  status: HTMLElement | null | undefined,
  dialog: HTMLElement,
  accept: (item: GeocodeResult) => boolean,
  onPick: (item: GeocodeResult) => void
): void {
  const query = new FormData(form).get('q');
  if (typeof query !== 'string' || query.trim().length < 2) {
    return;
  }
  const token = (placeSearchTokens.get(form) ?? 0) + 1;
  placeSearchTokens.set(form, token);
  const submit = form.querySelector<HTMLButtonElement>('button[type="submit"]');
  const finish = (): void => {
    form.classList.remove('is-loading');
    form.removeAttribute('aria-busy');
    if (submit) {
      submit.disabled = false;
    }
  };
  form.classList.add('is-loading');
  form.setAttribute('aria-busy', 'true');
  if (submit) {
    submit.disabled = true;
  }
  if (status) {
    status.textContent = dialog.dataset.searching ?? '';
  }
  const loading = document.createElement('li');
  loading.className = 'weather-dialog__loading';
  const spinner = document.createElement('span');
  spinner.className = 'weather-dialog__spinner';
  spinner.setAttribute('aria-hidden', 'true');
  loading.append(spinner, dialog.dataset.searching ?? '');
  list.replaceChildren(loading);

  void fetchPlaces(query.trim())
    .then((found) => {
      if (placeSearchTokens.get(form) !== token) {
        return;
      }
      const items = found.filter(accept);
      if (status) {
        status.textContent = items.length === 0 ? (dialog.dataset.noResults ?? '') : '';
      }
      list.replaceChildren(
        ...items.map((item) => {
          const li = document.createElement('li');
          const button = document.createElement('button');
          button.type = 'button';
          const name = document.createElement('span');
          name.className = 'weather-dialog__result-name';
          name.textContent = item.name ?? '';
          const meta = document.createElement('span');
          meta.className = 'weather-dialog__result-meta';
          meta.textContent = placeMeta(item);
          button.append(name, meta);
          button.addEventListener('click', () => onPick(item));
          li.append(button);
          return li;
        })
      );
      finish();
    })
    .catch((error: unknown) => {
      if (placeSearchTokens.get(form) === token) {
        list.replaceChildren();
        if (status) {
          status.textContent = dialog.dataset.errorMessage ?? '';
        }
        finish();
      }
      console.warn('Padangkita could not search for the place.', error);
    });
}

let placePick: ((item: GeocodeResult) => void) | null = null;
let placeAccept: (item: GeocodeResult) => boolean = () => true;

function openPlaceDialog(mode: 'weather' | 'clock', onPick: (item: GeocodeResult) => void): void {
  const dialog = document.querySelector<HTMLDialogElement>('[data-place-dialog]');
  const form = dialog?.querySelector<HTMLFormElement>('[data-place-search]');
  const list = dialog?.querySelector<HTMLElement>('[data-place-results]');
  if (!dialog || !form || !list) {
    return;
  }
  const status = dialog.querySelector<HTMLElement>('[data-place-status]');
  if (dialog.dataset.ready !== 'true') {
    dialog.dataset.ready = 'true';
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      runPlaceSearch(form, list, status, dialog, (item) => placeAccept(item), (item) => {
        dialog.close();
        placePick?.(item);
      });
    });
    dialog.querySelectorAll<HTMLElement>('[data-place-close]').forEach((button) => {
      button.addEventListener('click', () => dialog.close());
    });
  }
  placePick = onPick;
  placeAccept = mode === 'clock' ? (item) => Boolean(item.timezone) : () => true;
  const title = dialog.querySelector<HTMLElement>('[data-place-title]');
  const intro = dialog.querySelector<HTMLElement>('[data-place-intro]');
  if (title) {
    title.textContent = mode === 'clock' ? (dialog.dataset.titleClock ?? '') : (dialog.dataset.titleWeather ?? '');
  }
  if (intro) {
    intro.textContent = mode === 'clock' ? (dialog.dataset.introClock ?? '') : (dialog.dataset.introWeather ?? '');
  }
  form.reset();
  list.replaceChildren();
  if (status) {
    status.textContent = '';
  }
  if (!dialog.open) {
    dialog.showModal();
  }
  form.querySelector<HTMLInputElement>('input[name="q"]')?.focus();
}

const weatherBox = document.querySelector<HTMLElement>('[data-weather]');

function weatherCondition(code: number, isDay: boolean): { key: string; icon: string } {
  if (code === 0 || code === 1) {
    return isDay ? { key: 'clear', icon: 'wb_sunny' } : { key: 'night', icon: 'dark_mode' };
  }
  if (code === 2) {
    return { key: 'partly', icon: 'cloud' };
  }
  if (code === 45 || code === 48) {
    return { key: 'fog', icon: 'cloud' };
  }
  if (code >= 95) {
    return { key: 'storm', icon: 'thunderstorm' };
  }
  if (code === 71 || code === 73 || code === 75 || code === 77 || code === 85 || code === 86) {
    return { key: 'snow', icon: 'ac_unit' };
  }
  if (code >= 51 && code <= 57) {
    return { key: 'drizzle', icon: 'cloud' };
  }
  if (code >= 80 && code <= 82) {
    return { key: 'showers', icon: 'water_drop' };
  }
  if (code >= 61 && code <= 67) {
    return { key: 'rain', icon: 'water_drop' };
  }
  return { key: 'cloudy', icon: 'cloud' };
}

function setWeatherIcon(use: SVGUseElement, condition: { key: string; icon: string }): void {
  const svg = use.ownerSVGElement;
  const href = use.getAttribute('href');
  if (!svg || !href) {
    return;
  }
  svg.setAttribute('viewBox', '0 0 24 24');
  use.setAttribute('href', `${href.split('#')[0]}#material-${condition.icon}`);
  use.removeAttribute('x');
  use.removeAttribute('y');
  use.removeAttribute('width');
  use.removeAttribute('height');
  svg.querySelector('.weather-drizzle-drops')?.remove();

  if (condition.key !== 'drizzle') {
    return;
  }
  use.setAttribute('x', '0');
  use.setAttribute('y', '0');
  use.setAttribute('width', '24');
  use.setAttribute('height', '18');
  const namespace = 'http://www.w3.org/2000/svg';
  const drops = document.createElementNS(namespace, 'g');
  drops.classList.add('weather-drizzle-drops');
  drops.setAttribute('fill', 'none');
  drops.setAttribute('stroke', 'currentColor');
  drops.setAttribute('stroke-linecap', 'round');
  drops.setAttribute('stroke-width', '2.2');
  ['M7 17 5.5 21', 'M12.5 17.5 11 22', 'M18 17 16.5 21'].forEach((pathData) => {
    const path = document.createElementNS(namespace, 'path');
    path.setAttribute('d', pathData);
    drops.append(path);
  });
  svg.append(drops);
}

function readJson<T>(key: string): T | null {
  try {
    const raw = window.localStorage.getItem(key);
    return raw ? (JSON.parse(raw) as T) : null;
  } catch (error) {
    if (error instanceof DOMException || error instanceof SyntaxError) {
      return null;
    }
    throw error;
  }
}

function writeJson(key: string, value: unknown): void {
  try {
    window.localStorage.setItem(key, JSON.stringify(value));
  } catch (error) {
    if (!(error instanceof DOMException)) {
      throw error;
    }
  }
}

function removeStored(key: string): void {
  try {
    window.localStorage.removeItem(key);
  } catch (error) {
    if (!(error instanceof DOMException)) {
      throw error;
    }
  }
}

if (weatherBox) {
  const box = weatherBox;
  const fahrenheit = box.dataset.unit === 'fahrenheit';
  const showCondition = box.dataset.showCondition === 'true';
  const maxAgeMs = Math.max(5, Number(box.dataset.cache ?? '30')) * 60 * 1000;
  const placeKey = 'padangkita:weather-place';
  const text = box.querySelector<HTMLElement>('[data-weather-text]');
  const iconUse = box.querySelector<SVGUseElement>('[data-weather-icon] use');
  const conditionLabels = JSON.parse(box.dataset.conditions ?? '{}') as Record<string, string>;
  const defaultPlace: WeatherPlace = {
    lat: Number(box.dataset.lat),
    lon: Number(box.dataset.lon),
    label: box.dataset.label ?? '',
  };
  const dialog = document.querySelector<HTMLDialogElement>('[data-weather-dialog]');
  const status = dialog?.querySelector<HTMLElement>('[data-weather-status]');
  const results = dialog?.querySelector<HTMLUListElement>('[data-weather-results]');
  let place: WeatherPlace = defaultPlace;
  let requestId = 0;

  const setStatus = (message: string): void => {
    if (status) {
      status.textContent = message;
    }
  };

  const fetchSnapshot = async (target: WeatherPlace): Promise<WeatherSnapshot> => {
    const cacheKey = `padangkita:weather:${target.lat.toFixed(2)},${target.lon.toFixed(2)}:${fahrenheit ? 'f' : 'c'}`;
    const cached = readJson<WeatherSnapshot>(cacheKey);
    if (cached && typeof cached.temperature === 'number' && Date.now() - cached.savedAt < maxAgeMs) {
      return cached;
    }
    const url = new URL('https://api.open-meteo.com/v1/forecast');
    url.searchParams.set('latitude', String(target.lat));
    url.searchParams.set('longitude', String(target.lon));
    url.searchParams.set('current', 'temperature_2m,weather_code,is_day');
    url.searchParams.set('temperature_unit', fahrenheit ? 'fahrenheit' : 'celsius');
    const response = await fetch(url, { credentials: 'omit' });
    if (!response.ok) {
      throw new Error(`Weather request failed with status ${response.status}`);
    }
    const data = (await response.json()) as {
      current?: { temperature_2m?: number; weather_code?: number; is_day?: number };
    };
    const current = data.current;
    if (typeof current?.temperature_2m !== 'number' || typeof current.weather_code !== 'number') {
      throw new Error('Weather response did not include current conditions.');
    }
    const snapshot: WeatherSnapshot = {
      temperature: current.temperature_2m,
      code: current.weather_code,
      isDay: current.is_day !== 0,
      savedAt: Date.now(),
    };
    writeJson(cacheKey, snapshot);
    return snapshot;
  };

  const render = async (target: WeatherPlace): Promise<void> => {
    const current = ++requestId;
    const snapshot = await fetchSnapshot(target);
    if (current !== requestId || !text) {
      return;
    }
    const condition = weatherCondition(snapshot.code, snapshot.isDay);
    const parts = [target.label, `${Math.round(snapshot.temperature)}°${fahrenheit ? 'F' : 'C'}`];
    if (showCondition && conditionLabels[condition.key]) {
      parts.push(conditionLabels[condition.key]);
    }
    text.textContent = parts.filter(Boolean).join(' - ');
    box.title = text.textContent;
    text.title = text.textContent;
    if (iconUse) {
      setWeatherIcon(iconUse, condition);
    }
  };

  const refresh = (): void => {
    void render(place).catch((error: unknown) => {
      console.warn('Padangkita could not load the weather.', error);
    });
  };

  const choosePlace = (next: WeatherPlace): void => {
    place = next;
    writeJson(placeKey, place);
    refresh();
    closeWeatherDialog();
  };

  const closeWeatherDialog = (): void => {
    if (dialog?.open) {
      dialog.close();
    }
  };

  const stored = readJson<Partial<WeatherPlace>>(placeKey);
  if (stored && typeof stored.lat === 'number' && typeof stored.lon === 'number') {
    place = { lat: stored.lat, lon: stored.lon, label: stored.label ?? '' };
  }
  if (Number.isFinite(place.lat) && Number.isFinite(place.lon)) {
    refresh();
  }

  const reverseName = async (lat: number, lon: number): Promise<string> => {
    const url = new URL('https://api.bigdatacloud.net/data/reverse-geocode-client');
    url.searchParams.set('latitude', String(lat));
    url.searchParams.set('longitude', String(lon));
    url.searchParams.set('localityLanguage', document.documentElement.lang.slice(0, 2) || 'en');
    const response = await fetch(url, { credentials: 'omit' });
    if (!response.ok) {
      return '';
    }
    const data = (await response.json()) as { locality?: string; city?: string };
    return (data.locality || data.city || '').trim();
  };

  if (dialog) {
    box.querySelector<HTMLButtonElement>('[data-weather-open]')?.addEventListener('click', () => {
      setStatus('');
      if (results) {
        results.replaceChildren();
      }
      dialog.showModal();
      dialog.querySelector<HTMLInputElement>('input[type="search"]')?.focus();
    });
    dialog.querySelectorAll<HTMLButtonElement>('[data-weather-close]').forEach((button) => {
      button.addEventListener('click', closeWeatherDialog);
    });

    dialog.querySelector<HTMLFormElement>('[data-weather-search]')?.addEventListener('submit', (event) => {
      event.preventDefault();
      if (results) {
        runPlaceSearch(event.currentTarget as HTMLFormElement, results, status, dialog, () => true, (item) => {
          choosePlace({ lat: item.latitude, lon: item.longitude, label: placeShortLabel(item) });
        });
      }
    });

    dialog.querySelector<HTMLFormElement>('[data-weather-coords]')?.addEventListener('submit', (event) => {
      event.preventDefault();
      const form = new FormData(event.currentTarget as HTMLFormElement);
      const lat = Number(form.get('lat'));
      const lon = Number(form.get('lon'));
      if (!Number.isFinite(lat) || !Number.isFinite(lon)) {
        return;
      }
      void reverseName(lat, lon)
        .catch(() => '')
        .then((name) => choosePlace({ lat, lon, label: name || (box.dataset.myLabel ?? '') }));
    });

    dialog.querySelector<HTMLButtonElement>('[data-weather-locate]')?.addEventListener('click', (event) => {
      if (!('geolocation' in navigator)) {
        setStatus(dialog.dataset.errorMessage ?? '');
        return;
      }
      const button = event.currentTarget as HTMLButtonElement;
      button.setAttribute('aria-busy', 'true');
      navigator.geolocation.getCurrentPosition(
        (position) => {
          button.removeAttribute('aria-busy');
          const lat = Number(position.coords.latitude.toFixed(2));
          const lon = Number(position.coords.longitude.toFixed(2));
          void reverseName(lat, lon)
            .catch(() => '')
            .then((name) => choosePlace({ lat, lon, label: name || (box.dataset.myLabel ?? '') }));
        },
        () => {
          button.removeAttribute('aria-busy');
          setStatus(dialog.dataset.errorMessage ?? '');
        },
        { maximumAge: 10 * 60 * 1000, timeout: 10000 }
      );
    });

    dialog.querySelector<HTMLButtonElement>('[data-weather-reset]')?.addEventListener('click', () => {
      removeStored(placeKey);
      place = defaultPlace;
      refresh();
      closeWeatherDialog();
    });
  }
}

interface WidgetPlace {
  name: string;
  lat: number;
  lon: number;
  custom?: boolean;
}

interface WidgetStrings {
  add: string;
  remove: string;
  edit: string;
  error: string;
  previous: string;
  next: string;
}

function enableDragScroll(track: HTMLElement, onStart?: () => void): void {
  let startX = 0;
  let startLeft = 0;
  let active = false;
  let moved = false;

  track.addEventListener('pointerdown', (event) => {
    if (event.pointerType === 'touch' || event.button !== 0) {
      return;
    }
    active = true;
    moved = false;
    startX = event.clientX;
    startLeft = track.scrollLeft;
  });
  window.addEventListener('pointermove', (event) => {
    if (!active) {
      return;
    }
    const distance = event.clientX - startX;
    if (!moved && Math.abs(distance) > 4) {
      moved = true;
      track.classList.add('is-dragging');
      onStart?.();
    }
    if (moved) {
      track.scrollLeft = startLeft - distance;
    }
  });
  const release = (): void => {
    if (!active) {
      return;
    }
    active = false;
    if (!moved) {
      return;
    }
    const nearest = Array.from(track.children).reduce<HTMLElement | null>((best, child) => {
      const element = child as HTMLElement;
      const offset = Math.abs(element.offsetLeft - (track.children[0] as HTMLElement).offsetLeft - track.scrollLeft);
      const bestOffset = best
        ? Math.abs(best.offsetLeft - (track.children[0] as HTMLElement).offsetLeft - track.scrollLeft)
        : Infinity;
      return offset < bestOffset ? element : best;
    }, null);
    track.classList.remove('is-dragging');
    if (nearest) {
      track.scrollTo({
        left: nearest.offsetLeft - (track.children[0] as HTMLElement).offsetLeft,
        behavior: 'smooth',
      });
    }
  };
  window.addEventListener('pointerup', release);
  window.addEventListener('pointercancel', release);
  track.addEventListener('click', (event) => {
    if (moved) {
      event.preventDefault();
      event.stopPropagation();
      moved = false;
    }
  }, true);
  track.addEventListener('dragstart', (event) => event.preventDefault());
}

const widgetPlacesKey = 'padangkita:weather-widget-places';

function placeCacheKey(place: WidgetPlace, fahrenheit: boolean): string {
  return `padangkita:weather:${place.lat.toFixed(2)},${place.lon.toFixed(2)}:${fahrenheit ? 'f' : 'c'}`;
}

async function loadPlaceSnapshots(
  places: WidgetPlace[],
  fahrenheit: boolean,
  maxAgeMs: number
): Promise<Map<WidgetPlace, WeatherSnapshot>> {
  const snapshots = new Map<WidgetPlace, WeatherSnapshot>();
  const missing: WidgetPlace[] = [];
  places.forEach((place) => {
    const cached = readJson<WeatherSnapshot>(placeCacheKey(place, fahrenheit));
    if (cached && typeof cached.temperature === 'number' && Date.now() - cached.savedAt < maxAgeMs) {
      snapshots.set(place, cached);
    } else {
      missing.push(place);
    }
  });
  if (missing.length === 0) {
    return snapshots;
  }

  const url = new URL('https://api.open-meteo.com/v1/forecast');
  url.searchParams.set('latitude', missing.map((place) => place.lat).join(','));
  url.searchParams.set('longitude', missing.map((place) => place.lon).join(','));
  url.searchParams.set('current', 'temperature_2m,weather_code,is_day');
  url.searchParams.set('temperature_unit', fahrenheit ? 'fahrenheit' : 'celsius');
  const response = await fetch(url, { credentials: 'omit' });
  if (!response.ok) {
    throw new Error(`Weather request failed with status ${response.status}`);
  }
  type Current = { temperature_2m?: number; weather_code?: number; is_day?: number };
  const payload = (await response.json()) as { current?: Current } | Array<{ current?: Current }>;
  const items = Array.isArray(payload) ? payload : [payload];
  missing.forEach((place, index) => {
    const current = items[index]?.current;
    if (typeof current?.temperature_2m !== 'number' || typeof current.weather_code !== 'number') {
      return;
    }
    const snapshot: WeatherSnapshot = {
      temperature: current.temperature_2m,
      code: current.weather_code,
      isDay: current.is_day !== 0,
      savedAt: Date.now(),
    };
    writeJson(placeCacheKey(place, fahrenheit), snapshot);
    snapshots.set(place, snapshot);
  });

  return snapshots;
}

function initWeatherWidgets(context: Document | HTMLElement = document): void {
  context.querySelectorAll<HTMLElement>('[data-weather-widget]').forEach((root) => {
    if (root.dataset.weatherWidgetInit === 'true') {
      return;
    }
    root.dataset.weatherWidgetInit = 'true';
    const trackQuery = root.querySelector<HTMLElement>('[data-weather-widget-track]');
    const iconTemplate = root.querySelector<SVGElement>('[data-weather-widget-icon] svg');
    if (!trackQuery || !iconTemplate) {
      return;
    }
    const track: HTMLElement = trackQuery;

  const fahrenheit = root.dataset.unit === 'fahrenheit';
  const preload = root.dataset.preload !== 'false';
  const showCondition = root.dataset.showCondition === 'true';
  const allowCustom = root.dataset.custom === 'true';
  const slider = root.dataset.layout === 'slider';
  const scrolls = slider || root.dataset.layout === 'carousel';
  const maxCustom = Math.min(10, Math.max(1, Number(root.dataset.maxCustom ?? '5')));
  const maxAgeMs = Math.max(5, Number(root.dataset.cache ?? '30')) * 60 * 1000;
  const intervalMs = Math.max(3, Number(root.dataset.interval ?? '6')) * 1000;
  const labels = JSON.parse(root.dataset.conditions ?? '{}') as Record<string, string>;
  const strings = JSON.parse(root.dataset.i18n ?? '{}') as WidgetStrings;
  const basePlaces = JSON.parse(root.dataset.locations ?? '[]') as WidgetPlace[];
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let customPlaces: WidgetPlace[] = allowCustom ? (readJson<WidgetPlace[]>(widgetPlacesKey) ?? []) : [];
  let autoplay = 0;
  let current = 0;
  let lockUntil = 0;
  const loadingPlaces = new Set<string>();
  const dots: HTMLButtonElement[] = [];
  const dotsBox = document.createElement('div');
  dotsBox.className = 'weather-widget__dots';

  const finishPreload = (): void => {
    if (!preload || track.querySelector('.weather-widget__item.is-loading')) {
      return;
    }
    root.classList.remove('is-preloading');
    root.setAttribute('aria-busy', 'false');
  };

  if (scrolls) {
    enableDragScroll(track, () => stopAutoplay());
  }

  document.querySelectorAll<HTMLElement>('.homepage-highlights--slider .story-widget__list').forEach((highlightsTrack) => {
    enableDragScroll(highlightsTrack);
  });

  const places = (): WidgetPlace[] => [...basePlaces, ...customPlaces.map((place) => ({ ...place, custom: true }))];
  const weatherKey = (place: WidgetPlace): string =>
    `${place.lat.toFixed(2)},${place.lon.toFixed(2)}:${fahrenheit ? 'f' : 'c'}`;

  const itemFor = (place: WidgetPlace): HTMLElement => {
    const item = document.createElement('article');
    item.className = 'weather-widget__item is-loading';
    item.setAttribute('aria-busy', 'true');
    const icon = document.createElement('span');
    icon.className = 'weather-widget__icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.append(iconTemplate.cloneNode(true));
    const info = document.createElement('span');
    info.className = 'weather-widget__info';
    const name = document.createElement('span');
    name.className = 'weather-widget__place';
    name.textContent = place.name;
    item.title = place.name;
    const condition = document.createElement('span');
    condition.className = 'weather-widget__condition';
    info.append(name, condition);
    const temperature = document.createElement('span');
    temperature.className = 'weather-widget__temp';
    temperature.textContent = '--°';
    item.append(icon, info, temperature);
    if (place.custom) {
      const edit = document.createElement('button');
      edit.type = 'button';
      edit.className = 'weather-widget__edit';
      edit.textContent = '✎';
      edit.setAttribute('aria-label', `${strings.edit}: ${place.name}`);
      edit.title = strings.edit;
      edit.addEventListener('click', () => {
        stopAutoplay();
        openPlaceDialog('weather', (entry) => {
          const lat = Number(entry.latitude.toFixed(4));
          const lon = Number(entry.longitude.toFixed(4));
          customPlaces = customPlaces.map((other) =>
            other.lat === place.lat && other.lon === place.lon ? { name: placeShortLabel(entry), lat, lon } : other
          );
          writeJson(widgetPlacesKey, customPlaces);
          build();
        });
      });
      item.append(edit);
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'weather-widget__remove';
      remove.textContent = 'x';
      remove.setAttribute('aria-label', `${strings.remove}: ${place.name}`);
      remove.addEventListener('click', () => {
        customPlaces = customPlaces.filter((entry) => entry.lat !== place.lat || entry.lon !== place.lon);
        writeJson(widgetPlacesKey, customPlaces);
        build();
      });
      item.append(remove);
    }
    return item;
  };

  const paint = (item: HTMLElement, snapshot: WeatherSnapshot): void => {
    item.classList.remove('is-loading', 'is-error');
    item.setAttribute('aria-busy', 'false');
    const condition = weatherCondition(snapshot.code, snapshot.isDay);
    const temperature = item.querySelector<HTMLElement>('.weather-widget__temp');
    const conditionText = item.querySelector<HTMLElement>('.weather-widget__condition');
    const use = item.querySelector<SVGUseElement>('.weather-widget__icon use');
    if (temperature) {
      temperature.textContent = `${Math.round(snapshot.temperature)}°${fahrenheit ? 'F' : 'C'}`;
    }
    if (conditionText) {
      conditionText.textContent = showCondition ? (labels[condition.key] ?? '') : '';
    }
    const placeName = item.querySelector<HTMLElement>('.weather-widget__place')?.textContent ?? '';
    item.title = [placeName, temperature?.textContent, labels[condition.key]].filter(Boolean).join(' - ');
    if (use) {
      setWeatherIcon(use, condition);
    }
  };

  const loadPlaces = async (list: WidgetPlace[], items: HTMLElement[], indexes: number[]): Promise<void> => {
    const pending = indexes.filter((index) => {
      const place = list[index];
      return place && !loadingPlaces.has(weatherKey(place));
    });
    if (pending.length === 0) {
      finishPreload();
      return;
    }
    pending.forEach((index) => {
      const place = list[index];
      const item = items[index];
      if (place && item) {
        loadingPlaces.add(weatherKey(place));
        item.classList.remove('is-error');
        item.classList.add('is-loading');
        item.setAttribute('aria-busy', 'true');
      }
    });

    try {
      const snapshots = await loadPlaceSnapshots(
        pending.map((index) => list[index]),
        fahrenheit,
        maxAgeMs
      );
      pending.forEach((index) => {
        const place = list[index];
        const activeIndex = place
          ? places().findIndex((activePlace) => weatherKey(activePlace) === weatherKey(place))
          : -1;
        const item = activeIndex >= 0
          ? track.children[activeIndex] as HTMLElement
          : items[index];
        if (!place || !item) {
          return;
        }
        const snapshot = snapshots.get(place);
        if (snapshot) {
          paint(item, snapshot);
          return;
        }
        item.classList.remove('is-loading');
        item.classList.add('is-error');
        item.setAttribute('aria-busy', 'false');
        const temperature = item.querySelector<HTMLElement>('.weather-widget__temp');
        if (temperature) {
          temperature.textContent = strings.error;
        }
      });
    } catch (error) {
      console.warn('Padangkita could not load the weather widget.', error);
      pending.forEach((index) => {
        const place = list[index];
        const activeIndex = place
          ? places().findIndex((activePlace) => weatherKey(activePlace) === weatherKey(place))
          : -1;
        const item = activeIndex >= 0
          ? track.children[activeIndex] as HTMLElement
          : items[index];
        if (!place || !item) {
          return;
        }
        item.classList.remove('is-loading');
        item.classList.add('is-error');
        item.setAttribute('aria-busy', 'false');
        const temperature = item.querySelector<HTMLElement>('.weather-widget__temp');
        if (temperature) {
          temperature.textContent = strings.error;
        }
      });
    } finally {
      pending.forEach((index) => {
        const place = list[index];
        if (place) {
          loadingPlaces.delete(weatherKey(place));
        }
      });
      finishPreload();
    }
  };

  const goTo = (index: number, smooth = true): void => {
    const items = track.children.length;
    if (items === 0) {
      return;
    }
    current = (index + items) % items;
    const first = track.children[0] as HTMLElement;
    const target = track.children[current] as HTMLElement;
    const animate = smooth && !reduceMotion.matches;
    lockUntil = animate ? Date.now() + 600 : 0;
    syncDots();
    track.scrollTo({ left: target.offsetLeft - first.offsetLeft, behavior: animate ? 'smooth' : 'auto' });
    void loadPlaces(places(), Array.from(track.children) as HTMLElement[], [current]);
  };

  const stopAutoplay = (): void => {
    window.clearInterval(autoplay);
    autoplay = 0;
  };
  const startAutoplay = (): void => {
    stopAutoplay();
    if (!slider || reduceMotion.matches || document.hidden || track.children.length < 2) {
      return;
    }
    autoplay = window.setInterval(() => goTo(current + 1), intervalMs);
  };

  function build(initialIndex = 0): void {
    root.classList.toggle('is-preloading', preload);
    root.setAttribute('aria-busy', preload ? 'true' : 'false');
    const list = places();
    const items = list.map(itemFor);
    track.replaceChildren(...items);
    dots.length = 0;
    dotsBox.replaceChildren();
    if (slider && items.length > 1) {
      items.forEach((_, index) => {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'weather-widget__dot';
        dot.setAttribute('aria-label', `${index + 1} / ${items.length}`);
        dot.addEventListener('click', () => {
          goTo(index);
          startAutoplay();
        });
        dots.push(dot);
        dotsBox.append(dot);
      });
    }
    current = Math.max(0, Math.min(initialIndex, items.length - 1));
    track.scrollLeft = items[current]?.offsetLeft ?? 0;
    syncDots();
    const indexes = preload ? items.map((_, index) => index) : [current];
    void loadPlaces(list, items, indexes);
    startAutoplay();
  }

  function syncDots(): void {
    dots.forEach((dot, index) => dot.setAttribute('aria-current', index === current ? 'true' : 'false'));
  }

  if (slider) {
    let frame = 0;
    track.addEventListener('scroll', () => {
      window.cancelAnimationFrame(frame);
      frame = window.requestAnimationFrame(() => {
        if (Date.now() < lockUntil) {
          return;
        }
        const second = track.children[1] as HTMLElement | undefined;
        const first = track.children[0] as HTMLElement | undefined;
        const stride = first && second ? second.offsetLeft - first.offsetLeft : track.clientWidth;
        current = stride > 0 ? Math.round(track.scrollLeft / stride) : 0;
        syncDots();
        if (!preload) {
          void loadPlaces(places(), Array.from(track.children) as HTMLElement[], [current]);
        }
      });
    }, { passive: true });
    root.addEventListener('pointerenter', stopAutoplay);
    root.addEventListener('pointerleave', startAutoplay);
    root.addEventListener('focusin', stopAutoplay);
    root.addEventListener('focusout', startAutoplay);
    document.addEventListener('visibilitychange', startAutoplay);
  }

  const footer = document.createElement('div');
  footer.className = 'weather-widget__footer';
  if (slider) {
    footer.append(dotsBox);
  } else if (scrolls) {
    const arrows = document.createElement('span');
    arrows.className = 'weather-widget__arrows';
    ([['previous', -1, '‹'], ['next', 1, '›']] as const).forEach(([key, step, glyph]) => {
      const arrow = document.createElement('button');
      arrow.type = 'button';
      arrow.textContent = glyph;
      arrow.setAttribute('aria-label', strings[key]);
      arrow.addEventListener('click', () => goTo(current + step));
      arrows.append(arrow);
    });
    footer.append(arrows);
  }
  if (allowCustom) {
    const addButton = document.createElement('button');
    addButton.type = 'button';
    addButton.className = 'weather-widget__add';
    addButton.textContent = `+ ${strings.add}`;
    addButton.addEventListener('click', () => {
      stopAutoplay();
      openPlaceDialog('weather', (entry) => {
        const lat = Number(entry.latitude.toFixed(4));
        const lon = Number(entry.longitude.toFixed(4));
        if (places().some((place) => place.lat === lat && place.lon === lon)) {
          return;
        }
        customPlaces = [...customPlaces, { name: placeShortLabel(entry), lat, lon }].slice(-maxCustom);
        writeJson(widgetPlacesKey, customPlaces);
        const index = places().length - 1;
        build(preload ? 0 : index);
        goTo(index, false);
      });
    });
    footer.append(addButton);
  }
  if (footer.childElementCount > 0) {
    root.append(footer);
  }

    build();
  });
}

initWeatherWidgets();
(window as unknown as { padangkitaInitWeatherWidgets?: typeof initWeatherWidgets }).padangkitaInitWeatherWidgets = initWeatherWidgets;

const worldClockKey = 'padangkita:world-clock-zones';

interface ClockZone {
  label: string;
  zone: string;
}

interface ClockRow {
  time: HTMLElement | null;
  date: HTMLElement | null;
  timeFormat: Intl.DateTimeFormat;
  dateFormat: Intl.DateTimeFormat;
}

function isValidTimeZone(zone: string): boolean {
  try {
    new Intl.DateTimeFormat(undefined, { timeZone: zone });
    return true;
  } catch {
    return false;
  }
}

function initWorldClocks(context: Document | HTMLElement = document): void {
  const worldClockLists = context.querySelectorAll<HTMLElement>('[data-world-clock]:not([data-world-clock-init])');
  if (worldClockLists.length === 0) {
    return;
  }
  worldClockLists.forEach((l) => { l.dataset.worldClockInit = 'true'; });
  const language = document.documentElement.lang || undefined;
  const clocks = Array.from(worldClockLists).map((list) => {
    const seconds = list.dataset.seconds === 'true';
    const hour12 = list.dataset.hour12 === 'true';
    const separator = list.dataset.separator === '.' ? '.' : ':';
    const showDate = list.dataset.showDate === 'true';
    const clock = {
      seconds,
      separator,
      rows: [] as ClockRow[],
      collect(): void {
        clock.rows = Array.from(list.querySelectorAll<HTMLElement>('[data-zone]')).map((row) => {
          const timeZone = row.dataset.zone ?? 'UTC';
          const options: Intl.DateTimeFormatOptions = {
            hour: hour12 ? 'numeric' : '2-digit',
            minute: '2-digit',
            hour12,
            timeZone,
          };
          if (seconds) {
            options.second = '2-digit';
          }
          return {
            time: row.querySelector<HTMLElement>('[data-world-clock-time]'),
            date: showDate ? row.querySelector<HTMLElement>('[data-world-clock-date]') : null,
            timeFormat: new Intl.DateTimeFormat(language, options),
            dateFormat: new Intl.DateTimeFormat(language, { weekday: 'short', day: 'numeric', month: 'short', timeZone }),
          };
        });
      },
    };
    clock.collect();
    return { list, showDate, clock };
  });
  const anySeconds = clocks.some(({ clock }) => clock.seconds);
  let worldTimer = 0;

  const paintWorldClocks = (): void => {
    const now = new Date();
    clocks.forEach(({ clock }) => {
      clock.rows.forEach((row) => {
        if (row.time) {
          row.time.textContent = row.timeFormat
            .formatToParts(now)
            .map((part) => (part.type === 'literal' && /^\s*[:.]\s*$/.test(part.value) ? clock.separator : part.value))
            .join('');
        }
        if (row.date) {
          row.date.textContent = row.dateFormat.format(now);
        }
      });
    });
  };
  const scheduleWorldClocks = (): void => {
    window.clearTimeout(worldTimer);
    paintWorldClocks();
    if (document.hidden) {
      return;
    }
    const step = anySeconds ? 1000 : 60000;
    worldTimer = window.setTimeout(scheduleWorldClocks, step - (Date.now() % step) + 5);
  };

  clocks.forEach(({ list, showDate, clock }) => {
    const root = list.closest<HTMLElement>('[data-world-clock-widget]');
    if (!root) {
      return;
    }
    const allowCustom = root.dataset.custom === 'true';
    const maxCustom = Math.min(10, Math.max(1, Number(root.dataset.maxCustom ?? '5')));
    const removeLabel = root.dataset.removeLabel ?? '';
    let custom: ClockZone[] = allowCustom
      ? (readJson<ClockZone[]>(worldClockKey) ?? []).filter((entry) => isValidTimeZone(entry.zone)).slice(0, maxCustom)
      : [];

    if (list.classList.contains('world-clock--strip') || list.classList.contains('world-clock--slider')) {
      enableDragScroll(list);
    }

    const step = (direction: number): void => {
      const item = list.querySelector<HTMLElement>('.world-clock__item');
      list.scrollBy({ left: direction * (item ? item.offsetWidth + 8 : list.clientWidth), behavior: 'smooth' });
    };
    root.querySelector('[data-world-clock-prev]')?.addEventListener('click', () => step(-1));
    root.querySelector('[data-world-clock-next]')?.addEventListener('click', () => step(1));

    const render = (): void => {
      list.querySelectorAll('.world-clock__item--custom').forEach((node) => node.remove());
      custom.forEach((entry) => {
        const li = document.createElement('li');
        li.className = 'world-clock__item world-clock__item--custom';
        li.dataset.zone = entry.zone;
        li.title = `${entry.label} (${entry.zone})`;
        const label = document.createElement('span');
        label.className = 'world-clock__label';
        label.textContent = entry.label;
        const time = document.createElement('time');
        time.className = 'world-clock__time';
        time.dataset.worldClockTime = '';
        li.append(label, time);
        if (showDate) {
          const date = document.createElement('span');
          date.className = 'world-clock__date';
          date.dataset.worldClockDate = '';
          li.append(date);
        }
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'world-clock__remove';
        remove.textContent = 'x';
        remove.setAttribute('aria-label', `${removeLabel}: ${entry.label}`);
        remove.addEventListener('click', () => {
          custom = custom.filter((other) => other.zone !== entry.zone);
          writeJson(worldClockKey, custom);
          render();
        });
        li.append(remove);
        list.append(li);
      });
      clock.collect();
      paintWorldClocks();
    };

    root.querySelector('[data-world-clock-add]')?.addEventListener('click', () => {
      openPlaceDialog('clock', (item) => {
        const zone = item.timezone ?? '';
        if (!isValidTimeZone(zone) || list.querySelector(`[data-zone="${CSS.escape(zone)}"]`)) {
          return;
        }
        custom = [...custom, { label: placeShortLabel(item), zone }].slice(-maxCustom);
        writeJson(worldClockKey, custom);
        render();
      });
    });

    if (custom.length > 0) {
      render();
    }
  });

  document.addEventListener('visibilitychange', scheduleWorldClocks);
  scheduleWorldClocks();
}

initWorldClocks();
(window as unknown as { padangkitaInitWorldClocks?: typeof initWorldClocks }).padangkitaInitWorldClocks = initWorldClocks;

if (typeof MutationObserver !== 'undefined' && typeof document !== 'undefined') {
  const domObserver = new MutationObserver((mutations) => {
    let hasNew = false;
    for (const m of mutations) {
      if (m.addedNodes.length > 0) {
        hasNew = true;
        break;
      }
    }
    if (hasNew) {
      initWeatherWidgets();
      initWorldClocks();
    }
  });
  if (document.body) {
    domObserver.observe(document.body, { childList: true, subtree: true });
  } else {
    document.addEventListener('DOMContentLoaded', () => {
      domObserver.observe(document.body, { childList: true, subtree: true });
    });
  }
}

const installDialog = document.querySelector<HTMLElement>('[data-pwa-install]');
const openButtons = document.querySelectorAll<HTMLElement>('[data-pwa-install-open]');
const pwaDismissButtons = document.querySelectorAll<HTMLElement>('[data-pwa-button-dismiss]');
const submit = installDialog?.querySelector<HTMLButtonElement>('[data-pwa-install-submit]');
const iosHint = installDialog?.querySelector<HTMLElement>('[data-pwa-install-ios]');
const browserHint = installDialog?.querySelector<HTMLElement>('[data-pwa-install-browser]');

const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent)
  || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const isPreview = Boolean(
  (window as Window & { wp?: { customize?: unknown } }).wp?.customize ||
  window.location.search.includes('customize_changeset_uuid') ||
  document.body?.classList.contains('wp-customizer')
);

const getCookie = (name: string): string | null => {
  const match = document.cookie.match(new RegExp('(?:^|;\\s*)' + name + '=([^;]+)'));
  return match ? decodeURIComponent(match[1]) : null;
};

const setSessionCookie = (name: string, value: string): void => {
  const secure = window.location.protocol === 'https:' ? '; Secure' : '';
  document.cookie = `${name}=${encodeURIComponent(value)}; Path=/; SameSite=Lax${secure}`;
};

const setTimedCookie = (name: string, value: string, maxAgeSeconds: number): void => {
  const secure = window.location.protocol === 'https:' ? '; Secure' : '';
  document.cookie = `${name}=${encodeURIComponent(value)}; Path=/; Max-Age=${maxAgeSeconds}; SameSite=Lax${secure}`;
};

let appInstalledDetected = false;

// Check if app is running in standalone mode
const isStandaloneMode = (): boolean => {
  if (isPreview) {
    return false;
  }
  return document.documentElement.classList.contains('is-pwa-standalone')
    || window.matchMedia('(display-mode: standalone)').matches
    || (navigator as Navigator & { standalone?: boolean }).standalone === true
    || document.referrer.includes('android-app://')
    || window.location.search.includes('source=pwa');
};

const isAppInstalledOrStandalone = (): boolean => {
  if (isPreview) {
    return false;
  }
  return appInstalledDetected || isStandaloneMode();
};

// Check whether the app is already installed
if (typeof navigator !== 'undefined' && 'getInstalledRelatedApps' in navigator) {
  try {
    (navigator as Navigator & {
      getInstalledRelatedApps?: () => Promise<Array<{ platform: string; id?: string; url?: string }>>;
    }).getInstalledRelatedApps?.()
      .then((relatedApps) => {
        if (Array.isArray(relatedApps) && relatedApps.length > 0) {
          appInstalledDetected = true;
          syncPwaUI();
        }
      })
      .catch(() => {});
  } catch {
    // API not supported
  }
}

// Check if layer button was dismissed within the 1-hour window
const isButtonDismissed = (): boolean => {
  if (isPreview) {
    return false;
  }
  const cookieVal = getCookie('padangkita_pwa_button_dismissed');
  if (cookieVal) {
    const ts = Number(cookieVal);
    if (!Number.isNaN(ts) && ts > 0) {
      const timeMs = ts < 1e11 ? ts * 1000 : ts;
      const elapsed = Date.now() - timeMs;
      if (elapsed >= 0 && elapsed < 3600 * 1000) {
        return true;
      }
    } else {
      return true;
    }
  }

  try {
    const until = Number(localStorage.getItem('padangkita_pwa_button_dismissed_until'));
    if (until && Date.now() < until) {
      return true;
    }
  } catch {
    // Storage unavailable
  }

  return false;
};

// Check if auto popup is disabled for current session
const isAutoPopupDisabled = (): boolean => {
  if (isPreview || isAppInstalledOrStandalone()) {
    return true;
  }
  if (isButtonDismissed()) {
    return true;
  }
  try {
    if (sessionStorage.getItem('padangkita_pwa_autopopup_disabled') === '1') {
      return true;
    }
  } catch {
    // Storage unavailable
  }
  if (getCookie('padangkita_pwa_autopopup_disabled') === '1') {
    return true;
  }
  return false;
};

let deferredPrompt: BeforeInstallPromptEvent | null = null;
let autoTimer = 0;
let hasUserInteracted = isPreview;

const triggerUserInteraction = (): void => {
  if (hasUserInteracted) {
    return;
  }
  hasUserInteracted = true;
  removeInteractionListeners();
  syncPwaUI();
  scheduleAutoPopup();
};

const interactionEvents = ['scroll', 'click', 'touchstart', 'pointerdown', 'mousemove', 'keydown'] as const;

const addInteractionListeners = (): void => {
  if (hasUserInteracted) {
    return;
  }
  interactionEvents.forEach((eventName) => {
    window.addEventListener(eventName, triggerUserInteraction, {
      passive: true,
      capture: true,
      once: true,
    });
  });
};

const removeInteractionListeners = (): void => {
  interactionEvents.forEach((eventName) => {
    window.removeEventListener(eventName, triggerUserInteraction, {
      capture: true,
    });
  });
};

const disableAutoPopupSession = (): void => {
  window.clearTimeout(autoTimer);
  autoTimer = 0;
  try {
    sessionStorage.setItem('padangkita_pwa_autopopup_disabled', '1');
  } catch {
    // Storage unavailable
  }
  setSessionCookie('padangkita_pwa_autopopup_disabled', '1');
};

const markPwaInstalled = (): void => {
  if (isPreview) {
    return;
  }
  appInstalledDetected = true;
  document.documentElement.classList.add('is-pwa-standalone');
  dismissPwaButton();
};

const dismissPwaButton = (): void => {
  if (isPreview) {
    return;
  }
  const now = Date.now();
  // Remember dismissal for 1 hour
  setTimedCookie('padangkita_pwa_button_dismissed', String(now), 3600);
  try {
    localStorage.setItem('padangkita_pwa_button_dismissed_until', String(now + 3600 * 1000));
  } catch {
    // Storage unavailable
  }

  // Disable auto popup for this session
  disableAutoPopupSession();

  syncPwaUI();
};

const showPwaButton = (button: HTMLElement): void => {
  if (isAppInstalledOrStandalone()) {
    button.hidden = true;
    button.setAttribute('hidden', '');
    return;
  }
  if (button.hidden) {
    button.hidden = false;
    button.removeAttribute('hidden');
  }
};

const syncPwaUI = (): void => {
  const isInstalled = isAppInstalledOrStandalone();
  if (isStandaloneMode()) {
    document.documentElement.classList.add('is-pwa-standalone');
  }
  const hideButton = !isPreview && (isInstalled || isButtonDismissed() || !hasUserInteracted);

  document.querySelectorAll<HTMLElement>('[data-pwa-button]').forEach((button) => {
    if (hideButton) {
      button.hidden = true;
      button.setAttribute('hidden', '');
    } else {
      showPwaButton(button);
    }
  });
  document.querySelectorAll<HTMLElement>('[data-pwa-install-open]').forEach((button) => {
    if (!isPreview && isInstalled) {
      button.hidden = true;
      button.setAttribute('hidden', '');
    } else {
      button.hidden = false;
      button.removeAttribute('hidden');
    }
  });
  if (submit) {
    submit.hidden = !isPreview && deferredPrompt === null;
  }
  if (iosHint) {
    iosHint.hidden = !isPreview && (deferredPrompt !== null || !isIos);
  }
  if (browserHint) {
    browserHint.hidden = !isPreview && (deferredPrompt !== null || isIos);
  }
};

const openInstallDialog = (): void => {
  if (!installDialog || isAppInstalledOrStandalone()) {
    return;
  }
  installDialog.hidden = false;
  document.documentElement.classList.add('has-pwa-install');
  submit?.focus({ preventScroll: true });
};

const closeInstallDialog = (): void => {
  if (installDialog) {
    installDialog.hidden = true;
  }
  document.documentElement.classList.remove('has-pwa-install');
  // Suppress auto popup for the rest of the session
  disableAutoPopupSession();
  syncPwaUI();
};

window.addEventListener('beforeinstallprompt', (event) => {
  event.preventDefault();
  deferredPrompt = event as BeforeInstallPromptEvent;
  syncPwaUI();
  scheduleAutoPopup();
});

window.addEventListener('appinstalled', () => {
  deferredPrompt = null;
  markPwaInstalled();
  closeInstallDialog();
  syncPwaUI();
});

openButtons.forEach((button) => button.addEventListener('click', (event) => {
  event.preventDefault();
  if (deferredPrompt) {
    if (installDialog) {
      openInstallDialog();
    } else {
      markPwaInstalled();
      void deferredPrompt.prompt().then(() => {
        deferredPrompt = null;
        syncPwaUI();
      });
    }
  } else if (installDialog) {
    openInstallDialog();
  }
}));

pwaDismissButtons.forEach((button) => {
  button.addEventListener('click', (event) => {
    event.stopPropagation();
    dismissPwaButton();
  });
});

if (installDialog) {
  installDialog.querySelectorAll<HTMLElement>('[data-pwa-install-close]').forEach((button) => {
    button.addEventListener('click', () => closeInstallDialog());
  });
  installDialog.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      closeInstallDialog();
    }
  });
  submit?.addEventListener('click', async () => {
    markPwaInstalled();
    closeInstallDialog();

    if (!deferredPrompt) {
      return;
    }
    const promptEvent = deferredPrompt;
    deferredPrompt = null;
    try {
      await promptEvent.prompt();
      const choice = await promptEvent.userChoice;
      if (choice.outcome === 'accepted') {
        appInstalledDetected = true;
      }
    } catch {
      // Ignore prompt error
    }
    syncPwaUI();
  });
}

function scheduleAutoPopup(): void {
  if (!hasUserInteracted || !installDialog || isAppInstalledOrStandalone() || autoTimer !== 0 || isAutoPopupDisabled()) {
    return;
  }
  if (!deferredPrompt && !isIos) {
    return;
  }
  const delay = Number.parseInt(installDialog.dataset.delay ?? '8', 10) || 0;
  autoTimer = window.setTimeout(openInstallDialog, delay * 1000);
}

let pwaInitialized = false;

const initPwa = (): void => {
  if (pwaInitialized) {
    return;
  }
  pwaInitialized = true;
  if (!hasUserInteracted) {
    addInteractionListeners();
  }
  syncPwaUI();
  if (hasUserInteracted) {
    scheduleAutoPopup();
  }
};

if (document.readyState !== 'loading') {
  initPwa();
} else {
  document.addEventListener('DOMContentLoaded', initPwa);
}
window.addEventListener('load', initPwa);

interface FacebookSdk {
  XFBML: { parse(element?: Element): void };
}

declare global {
  interface Window {
    FB?: FacebookSdk;
  }
}

const facebookComments = document.querySelector<HTMLElement>('[data-facebook-comments]');
if (facebookComments) {
  const box = facebookComments.querySelector<HTMLElement>('.fb-comments');
  const loadButton = facebookComments.querySelector<HTMLButtonElement>('[data-facebook-comments-load]');
  let facebookRequested = false;

  const applyColorScheme = (): void => {
    const fixed = facebookComments?.dataset.colorscheme;
    box?.setAttribute('data-colorscheme', fixed === 'light' || fixed === 'dark' ? fixed : isDarkColorScheme() ? 'dark' : 'light');
  };

  const loadFacebookComments = (): void => {
    if (facebookRequested || !box) {
      return;
    }
    facebookRequested = true;
    facebookComments.classList.add('is-loading');
    applyColorScheme();
    if (!document.getElementById('fb-root')) {
      const root = document.createElement('div');
      root.id = 'fb-root';
      document.body.append(root);
    }
    const locale = /^[a-z]{2}_[A-Z]{2}$/.test(facebookComments.dataset.locale ?? '')
      ? facebookComments.dataset.locale
      : 'en_US';
    const appId = /^\d+$/.test(facebookComments.dataset.appId ?? '') ? `&appId=${facebookComments.dataset.appId}` : '';
    const script = document.createElement('script');
    script.async = true;
    script.defer = true;
    script.crossOrigin = 'anonymous';
    script.src = `https://connect.facebook.net/${locale}/sdk.js#xfbml=1&version=v21.0${appId}`;
    script.addEventListener('load', () => facebookComments.classList.remove('is-loading'));
    script.addEventListener('error', () => {
      facebookRequested = false;
      facebookComments.classList.remove('is-loading');
      loadButton?.removeAttribute('hidden');
    });
    document.head.append(script);
    loadButton?.setAttribute('hidden', '');
  };

  loadButton?.addEventListener('click', loadFacebookComments);
  const loadMode = facebookComments.dataset.load;
  if (loadMode === 'immediate') {
    loadFacebookComments();
  } else if (loadMode !== 'click' && 'IntersectionObserver' in window) {
    const lazyObserver = new IntersectionObserver((entries) => {
      if (entries.some((entry) => entry.isIntersecting)) {
        lazyObserver.disconnect();
        loadFacebookComments();
      }
    }, { rootMargin: '400px 0px' });
    lazyObserver.observe(facebookComments);
  }

  themeToggle?.addEventListener('click', () => {
    if (facebookRequested && box && window.FB) {
      applyColorScheme();
      box.removeAttribute('fb-xfbml-state');
      box.querySelector('span, iframe')?.remove();
      window.FB.XFBML.parse(facebookComments);
    }
  });
}

interface MarketItem {
  type: 'crypto' | 'gold' | 'forex' | 'stock';
  id: string;
  label: string;
}

interface MarketQuote {
  price: number;
  previous: number | null;
  currency: string;
  points: number[];
}

interface MarketCache {
  time: number;
  quote: MarketQuote;
}

function initMarketFilters(bar: HTMLElement, rows: HTMLElement[], moreLabel: string): void {
  const chips = Array.from(bar.querySelectorAll<HTMLButtonElement>('[data-markets-filter]'));
  const more = document.createElement('button');
  more.type = 'button';
  more.className = 'markets-widget__more';
  more.textContent = '⋯';
  more.title = moreLabel;
  more.setAttribute('aria-label', moreLabel);
  more.setAttribute('aria-haspopup', 'true');
  more.setAttribute('aria-expanded', 'false');
  more.hidden = true;
  const menu = document.createElement('div');
  menu.className = 'markets-widget__menu';
  menu.hidden = true;
  bar.append(more, menu);
  let active = 'all';
  let lastWidth = -1;

  const closeMenu = (): void => {
    menu.hidden = true;
    more.setAttribute('aria-expanded', 'false');
  };
  const select = (value: string): void => {
    active = value;
    rows.forEach((row) => {
      row.hidden = value !== 'all' && row.dataset.type !== value;
    });
    layout();
  };
  const layout = (): void => {
    closeMenu();
    chips.forEach((chip) => {
      chip.hidden = false;
      chip.classList.toggle('is-active', chip.dataset.marketsFilter === active);
    });
    more.hidden = true;
    const limit = bar.clientWidth;
    const total = chips.reduce((sum, chip) => sum + chip.offsetWidth + 4, 0);
    const hiddenChips: HTMLButtonElement[] = [];
    if (limit > 0 && total > limit) {
      more.hidden = false;
      let used = more.offsetWidth + 4;
      chips.forEach((chip, index) => {
        used += chip.offsetWidth + 4;
        if (index > 0 && used > limit) {
          chip.hidden = true;
          hiddenChips.push(chip);
        }
      });
    }
    more.classList.toggle('is-active', hiddenChips.some((chip) => chip.dataset.marketsFilter === active));
    menu.replaceChildren(
      ...hiddenChips.map((chip) => {
        const item = document.createElement('button');
        item.type = 'button';
        item.textContent = chip.textContent;
        item.classList.toggle('is-active', chip.dataset.marketsFilter === active);
        item.addEventListener('click', () => select(chip.dataset.marketsFilter ?? 'all'));
        return item;
      }),
    );
  };

  chips.forEach((chip) => chip.addEventListener('click', () => select(chip.dataset.marketsFilter ?? 'all')));
  more.addEventListener('click', (event) => {
    event.stopPropagation();
    menu.hidden = !menu.hidden;
    more.setAttribute('aria-expanded', String(!menu.hidden));
  });
  document.addEventListener('click', (event) => {
    if (!bar.contains(event.target as Node)) {
      closeMenu();
    }
  });
  bar.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      closeMenu();
      more.focus();
    }
  });

  let frame = 0;
  const schedule = (): void => {
    const width = bar.clientWidth;
    if (width === lastWidth) {
      return;
    }
    lastWidth = width;
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(layout);
  };
  new ResizeObserver(schedule).observe(bar);
  layout();
}

function fillMarketNote(template: string, locale: string): string {
  const now = new Date();
  const pad = (value: number): string => String(value).padStart(2, '0');
  const tokens: Record<string, string> = {
    date: now.toLocaleDateString(locale, { day: 'numeric', month: 'long', year: 'numeric' }),
    time: now.toLocaleTimeString(locale, { hour: '2-digit', minute: '2-digit' }),
    hour: pad(now.getHours()),
    minute: pad(now.getMinutes()),
    second: pad(now.getSeconds()),
    day: now.toLocaleDateString(locale, { weekday: 'long' }),
    date_number: pad(now.getDate()),
    month: now.toLocaleDateString(locale, { month: 'long' }),
    month_number: pad(now.getMonth() + 1),
    year: String(now.getFullYear()),
  };
  return template.replace(/\{(\w+)\}/g, (match, key: string) => tokens[key] ?? match);
}

function marketKey(item: MarketItem, currency: string): string {
  const scope = item.type === 'crypto' || item.type === 'gold' ? `:${currency}` : '';
  return `padangkita:market:${item.type}:${item.id}${scope}`;
}

async function fetchMarketJson<T>(url: string): Promise<T> {
  const response = await fetch(url, { headers: { Accept: 'application/json' } });
  if (!response.ok) {
    throw new Error(`Market request failed with ${response.status}`);
  }
  return (await response.json()) as T;
}

function formatMarketPrice(quote: MarketQuote, item: MarketItem, locale: string): string {
  const price = quote.price;
  const digits = price >= 1000 ? 0 : price >= 100 ? 1 : price >= 1 ? 2 : 6;
  const options: Intl.NumberFormatOptions = {
    maximumFractionDigits: item.type === 'forex' && price < 1000 ? 4 : digits,
    minimumFractionDigits: 0,
  };
  const isIndex = item.id.startsWith('^');
  if (quote.currency !== '' && !isIndex) {
    try {
      return new Intl.NumberFormat(locale, { ...options, style: 'currency', currency: quote.currency }).format(price);
    } catch {
      return `${new Intl.NumberFormat(locale, options).format(price)} ${quote.currency}`;
    }
  }
  return new Intl.NumberFormat(locale, options).format(price);
}

function marketSparkline(points: number[], up: boolean): SVGSVGElement | null {
  if (points.length < 2) {
    return null;
  }
  const namespace = 'http://www.w3.org/2000/svg';
  const min = Math.min(...points);
  const span = Math.max(...points) - min || 1;
  const width = 100;
  const height = 32;
  const path = points
    .map((point, index) => {
      const x = (index / (points.length - 1)) * width;
      const y = height - 2 - ((point - min) / span) * (height - 4);
      return `${index === 0 ? 'M' : 'L'}${x.toFixed(1)} ${y.toFixed(1)}`;
    })
    .join(' ');
  const svg = document.createElementNS(namespace, 'svg');
  svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
  svg.setAttribute('preserveAspectRatio', 'none');
  svg.setAttribute('aria-hidden', 'true');
  svg.classList.add('markets-widget__chart', up ? 'is-up' : 'is-down');
  const area = document.createElementNS(namespace, 'path');
  area.setAttribute('d', `${path} L${width} ${height} L0 ${height} Z`);
  area.setAttribute('fill', 'currentColor');
  area.setAttribute('opacity', '0.1');
  svg.append(area);
  const line = document.createElementNS(namespace, 'path');
  line.setAttribute('d', path);
  line.setAttribute('fill', 'none');
  line.setAttribute('stroke', 'currentColor');
  line.setAttribute('stroke-width', '1.6');
  line.setAttribute('vector-effect', 'non-scaling-stroke');
  line.setAttribute('stroke-linejoin', 'round');
  svg.append(line);
  return svg;
}

document.querySelectorAll<HTMLElement>('[data-markets-widget]').forEach((root) => {
  const track = root.querySelector<HTMLElement>('[data-markets-track]');
  if (!track) {
    return;
  }
  const items = JSON.parse(root.dataset.items ?? '[]') as MarketItem[];
  const strings = JSON.parse(root.dataset.i18n ?? '{}') as Record<string, string>;
  const currency = root.dataset.currency ?? 'idr';
  const locale = root.dataset.locale || document.documentElement.lang || 'en';
  const showChart = root.dataset.chart !== 'false';
  const cacheMs = Math.max(1, Number(root.dataset.cache ?? 5)) * 60000;
  const refreshMs = Math.max(0, Number(root.dataset.refresh ?? 5)) * 60000;
  const marketsUrl = root.dataset.marketsUrl ?? '';
  const note = root.querySelector<HTMLElement>('[data-markets-note]');
  const noteTemplate = note?.dataset.marketsNote ?? '';
  const refresh = root.querySelector<HTMLButtonElement>('[data-markets-refresh]');
  const rows = Array.from(track.children) as HTMLElement[];
  const slidesAcross = ['slider', 'strip'].includes(root.dataset.layout ?? '');

  function paint(row: HTMLElement, item: MarketItem, quote: MarketQuote | null): void {
    row.querySelector('.markets-widget__chart')?.remove();
    row.classList.remove('is-loading', 'is-up', 'is-down');
    const price = row.querySelector<HTMLElement>('.markets-widget__price');
    const badge = row.querySelector<HTMLElement>('.markets-widget__change');
    if (badge) {
      badge.textContent = '';
      badge.classList.remove('is-up', 'is-down');
    }
    if (!quote) {
      row.classList.add('is-error');
      if (price) {
        price.textContent = strings.error ?? '--';
      }
      return;
    }
    row.classList.remove('is-error');
    const formatted = formatMarketPrice(quote, item, locale);
    const change = quote.previous ? ((quote.price - quote.previous) / quote.previous) * 100 : null;
    const up = change === null || change >= 0;
    if (price) {
      price.textContent = formatted;
    }
    row.title = `${item.label} - ${formatted}`;
    row.classList.add(up ? 'is-up' : 'is-down');
    if (change !== null && badge) {
      const percent = new Intl.NumberFormat(locale, { maximumFractionDigits: 2, signDisplay: 'exceptZero' }).format(change);
      badge.textContent = `${up ? '▲' : '▼'} ${percent}%`;
      badge.classList.add(up ? 'is-up' : 'is-down');
      badge.setAttribute('aria-label', `${up ? strings.up : strings.down} ${Math.abs(change).toFixed(2)}%`);
    }
    const chart = showChart ? marketSparkline(quote.points, up) : null;
    if (chart) {
      row.append(chart);
    }
  }

  async function load(force: boolean): Promise<void> {
    const now = Date.now();
    refresh?.classList.add('is-spinning');
    const quotes = new Map<MarketItem, MarketQuote>();
    const missing: MarketItem[] = [];
    items.forEach((item) => {
      const cached = readJson<MarketCache>(marketKey(item, currency));
      if (cached && !force && now - cached.time < cacheMs) {
        quotes.set(item, cached.quote);
      } else {
        missing.push(item);
      }
    });
    const store = (item: MarketItem, quote: MarketQuote): void => {
      quotes.set(item, quote);
      writeJson(marketKey(item, currency), { time: Date.now(), quote });
    };
    if (missing.length > 0) {
      const query = missing.map((item) => `${item.type}:${item.id}`).join(',');
      try {
        const found = await fetchMarketJson<Record<string, MarketQuote | null>>(
          `${marketsUrl}${marketsUrl.includes('?') ? '&' : '?'}items=${encodeURIComponent(query)}&currency=${encodeURIComponent(currency)}`,
        );
        missing.forEach((item) => {
          const quote = found[`${item.type}:${item.id}`];
          if (quote) {
            store(item, quote);
          }
        });
      } catch (error) {
        console.warn('Padangkita could not load market data.', error);
      }
    }
    items.forEach((item, index) => {
      if (!quotes.has(item)) {
        const stale = readJson<MarketCache>(marketKey(item, currency));
        if (stale) {
          quotes.set(item, stale.quote);
        }
      }
      paint(rows[index], item, quotes.get(item) ?? null);
    });
    refresh?.classList.remove('is-spinning');
    if (note) {
      note.textContent = fillMarketNote(noteTemplate, locale);
    }
  }

  if (slidesAcross) {
    enableDragScroll(track);
  }
  rows.forEach((row) => row.classList.add('is-loading'));
  refresh?.addEventListener('click', () => void load(true));
  const step = (direction: number): void => {
    const first = rows.find((row) => !row.hidden);
    const stride = first ? first.getBoundingClientRect().width + 8 : track.clientWidth;
    track.scrollBy({ left: direction * stride, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  };
  root.querySelector('[data-markets-prev]')?.addEventListener('click', () => step(-1));
  root.querySelector('[data-markets-next]')?.addEventListener('click', () => step(1));
  const filterBar = root.querySelector<HTMLElement>('.markets-widget__filters');
  if (filterBar) {
    initMarketFilters(filterBar, rows, strings.more ?? '…');
  }
  void load(false);
  if (refreshMs > 0) {
    window.setInterval(() => {
      if (!document.hidden) {
        void load(true);
      }
    }, Math.max(refreshMs, cacheMs));
  }
});

document.querySelectorAll<HTMLElement>('[data-highlights-widget]').forEach((root) => {
  const track = root.querySelector<HTMLElement>('[data-highlights-track]')
    ?? root.querySelector<HTMLElement>('.story-widget__list');
  if (!track) {
    return;
  }
  if (root.dataset.layout === 'slider') {
    enableDragScroll(track);
  }

  const step = (direction: number): void => {
    const item = track.querySelector<HTMLElement>('.story-widget__item');
    const stride = item ? item.offsetWidth + 14 : 260;
    track.scrollBy({
      left: direction * stride,
      behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
    });
  };

  root.querySelector('[data-highlights-prev]')?.addEventListener('click', (event) => {
    event.preventDefault();
    step(-1);
  });
  root.querySelector('[data-highlights-next]')?.addEventListener('click', (event) => {
    event.preventDefault();
    step(1);
  });
});
