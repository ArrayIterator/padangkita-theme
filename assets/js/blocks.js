(function (wp) {
  var el = wp.element.createElement;
  var useState = wp.element.useState;
  var useEffect = wp.element.useEffect;
  var useRef = wp.element.useRef;
  var C = wp.components;
  var defs = window.padangkitaBlocks || [];
  var t = window.padangkitaBlocksI18n || {};
  var reference = window.padangkitaMarkets || {};
  var MAX_PLACES = 12;
  var MAX_MARKETS = 16;
  var remoteImages = {};

  function clean(text) {
    return String(text || '').replace(/[|\n\r]/g, ' ').trim();
  }

  function flag(code) {
    var country = String(code || '').slice(0, 2).toUpperCase();
    if (code === 'EUR') {
      country = 'EU';
    }
    if (!/^[A-Z]{2}$/.test(country)) {
      return '¤';
    }
    return String.fromCodePoint.apply(null, country.split('').map(function (c) { return 127397 + c.charCodeAt(0); }));
  }

  function parseLines(value) {
    return String(value || '').split(/\r?\n/).map(function (line) { return line.trim(); }).filter(Boolean);
  }

  function parsePlaces(value) {
    return parseLines(value).map(function (line) {
      var parts = line.split('|');
      return { label: parts.shift().trim(), meta: parts.join('|').trim() };
    }).filter(function (place) { return place.label && place.meta; });
  }

  function writePlaces(places) {
    return places.map(function (place) { return place.label + '|' + place.meta; }).join('\n');
  }

  function parseMarkets(value) {
    return parseLines(value).map(function (line) {
      var parts = line.split('|');
      return { type: parts[0], id: parts[1] || '', label: clean(parts.slice(2).join('|')) || parts[1] };
    }).filter(function (item) { return item.type && item.id; });
  }

  function writeMarkets(items) {
    return items.map(function (item) { return item.type + '|' + item.id + '|' + clean(item.label); }).join('\n');
  }

  function RenameInput(props) {
    return el('input', {
      type: 'text', className: 'padangkita-items__name', defaultValue: props.value, maxLength: 40,
      'aria-label': props.value,
      onBlur: function (event) {
        var next = clean(event.target.value);
        if (!next) { event.target.value = props.value; } else if (next !== props.value) { props.onRename(next); }
      },
      onKeyDown: function (event) { if (event.key === 'Enter') { event.target.blur(); } }
    });
  }

  function Badge(props) {
    return el('span', { className: 'padangkita-badge ' + (props.className || ''), 'aria-hidden': 'true' }, props.children);
  }

  function marketThumb(item) {
    var coin = (reference.crypto || []).find(function (entry) { return entry.id === item.id; });
    var image = (coin && coin.image) || remoteImages[item.id];
    if (item.type === 'crypto' && image) {
      return el('img', { className: 'padangkita-thumb', src: image, alt: item.label || coin.name || item.id, loading: 'lazy', width: 28, height: 28 });
    }
    if (item.type === 'forex') {
      return el(Badge, { className: 'padangkita-thumb' }, flag(item.id.split('/')[0]));
    }
    if (item.type === 'gold') {
      return el(Badge, { className: 'padangkita-thumb is-gold' }, 'Au');
    }
    return el(Badge, { className: 'padangkita-thumb' }, String(item.label || item.id).replace(/[^A-Za-z0-9]/g, '').slice(0, 2).toUpperCase());
  }

  function RemoveButton(props) {
    return el(C.Button, {
      className: 'padangkita-remove',
      icon: 'no-alt',
      label: t.remove + ': ' + props.label,
      onClick: props.onClick,
      isSmall: true
    });
  }

  function ModalHead(props) {
    return el('header', { className: 'weather-dialog__head' },
      el('span', { className: 'weather-dialog__badge', 'aria-hidden': 'true' }, props.icon),
      el('div', null,
        el('h2', { className: 'weather-dialog__title' }, props.title),
        el('p', { className: 'weather-dialog__intro' }, props.intro)));
  }

  function SearchForm(props) {
    return el('form', {
      className: 'weather-dialog__search',
      role: 'search',
      onSubmit: function (event) { event.preventDefault(); props.onSubmit(); }
    },
      el('input', {
        type: 'search',
        value: props.value,
        placeholder: props.placeholder,
        autoComplete: 'off',
        'aria-label': props.placeholder,
        autoFocus: true,
        onChange: function (event) { props.onChange(event.target.value); }
      }),
      props.busy ? el(C.Spinner, null) : null,
      props.button ? el('button', { type: 'submit', className: 'weather-dialog__btn weather-dialog__btn--primary' }, t.search) : null);
  }

  function PlaceDialog(props) {
    var mode = props.mode;
    var state = useState('');
    var query = state[0];
    var setQuery = state[1];
    var found = useState([]);
    var results = found[0];
    var setResults = found[1];
    var loadingState = useState(false);
    var busy = loadingState[0];
    var setBusy = loadingState[1];
    var statusState = useState('');
    var status = statusState[0];
    var setStatus = statusState[1];
    var token = useRef(0);

    function search(term) {
      term = term.trim();
      if (term.length < 2) {
        setResults([]);
        setStatus('');
        setBusy(false);
        return;
      }
      var current = ++token.current;
      setBusy(true);
      setStatus(t.searching);
      var url = 'https://geocoding-api.open-meteo.com/v1/search?count=10&name=' + encodeURIComponent(term)
        + '&language=' + encodeURIComponent((document.documentElement.lang || 'en').slice(0, 2));
      fetch(url, { credentials: 'omit' })
        .then(function (response) {
          if (!response.ok) {
            throw new Error('Geocoding failed');
          }
          return response.json();
        })
        .then(function (data) {
          if (current !== token.current) {
            return;
          }
          var usable = (data.results || []).filter(function (item) { return mode === 'weather' || item.timezone; });
          setResults(usable);
          setStatus(usable.length ? '' : t.noResults);
        })
        .catch(function () {
          if (current === token.current) {
            setStatus(t.error);
          }
        })
        .finally(function () {
          if (current === token.current) {
            setBusy(false);
          }
        });
    }

    useEffect(function () {
      var timer = setTimeout(function () { search(query); }, 450);
      return function () { clearTimeout(timer); };
    }, [query]);

    function metaOf(item) {
      return mode === 'clock' ? item.timezone : Number(item.latitude).toFixed(4) + '|' + Number(item.longitude).toFixed(4);
    }

    function has(meta) {
      return props.places.some(function (place) { return place.meta === meta; });
    }

    function add(label, meta) {
      if (has(meta)) {
        return;
      }
      if (props.places.length >= MAX_PLACES) {
        setStatus(t.limit);
        return;
      }
      props.onAdd({ label: clean(label), meta: meta });
    }

    var presets = mode === 'clock' ? [['WIB', 'Asia/Jakarta'], ['WITA', 'Asia/Makassar'], ['WIT', 'Asia/Jayapura'], ['UTC', 'UTC']] : [];

    return el(C.Modal, {
      title: mode === 'clock' ? t.dialogClock : t.dialogWeather,
      onRequestClose: props.onClose,
      className: 'padangkita-modal weather-dialog__content'
    },
      el(ModalHead, {
        icon: mode === 'clock' ? '🕒' : '📍',
        title: mode === 'clock' ? t.dialogClock : t.dialogWeather,
        intro: mode === 'clock' ? t.introClock : t.introWeather
      }),
      el(SearchForm, { value: query, onChange: setQuery, onSubmit: function () { search(query); }, placeholder: t.searchPlace, busy: busy, button: true }),
      presets.length ? el('div', { className: 'padangkita-presets' }, presets.map(function (preset) {
        return el('button', {
          key: preset[1], type: 'button', className: 'weather-dialog__btn' + (has(preset[1]) ? ' is-added' : ''),
          onClick: function () { add(preset[0], preset[1]); }
        }, (has(preset[1]) ? '✓ ' : '') + preset[0]);
      })) : null,
      el('ul', { className: 'weather-dialog__results', 'aria-live': 'polite' }, results.map(function (item, index) {
        var meta = metaOf(item);
        var area = [item.admin4, item.admin3, item.admin2, item.admin1, item.country].filter(function (part, position, all) {
          return part && part !== item.name && all.indexOf(part) === position;
        }).join(', ');
        return el('li', { key: index },
          el('button', { type: 'button', onClick: function () { add(item.name || '', meta); } },
            el('span', { className: 'weather-dialog__result-name' }, (has(meta) ? '✓ ' : '') + (item.name || '')),
            el('span', { className: 'weather-dialog__result-meta' }, area + (mode === 'clock' && item.timezone ? ' - ' + item.timezone : ''))));
      })),
      el('p', { className: 'weather-dialog__status', role: 'status' }, status),
      el('div', { className: 'padangkita-modal__footer' },
        el('span', null, props.places.length + ' / ' + MAX_PLACES),
        el('button', { type: 'button', className: 'weather-dialog__btn weather-dialog__btn--primary', onClick: props.onClose }, t.done)));
  }

  function PlacesField(props) {
    var openState = useState(false);
    var open = openState[0];
    var setOpen = openState[1];
    var places = parsePlaces(props.value);
    var mode = props.field.mode;

    function commit(next) {
      props.onChange(writePlaces(next));
    }

    return el('div', { className: 'padangkita-field' },
      el('span', { className: 'padangkita-field__label' }, props.field.label),
      places.length
        ? el('ul', { className: 'padangkita-items' }, places.map(function (place, index) {
          return el('li', { key: place.meta + index },
            el(Badge, { className: 'padangkita-thumb' }, mode === 'clock' ? '🕒' : '📍'),
            el('span', { className: 'padangkita-items__text' },
              el(RenameInput, {
                key: place.label,
                value: place.label,
                onRename: function (label) {
                  commit(places.map(function (entry, position) { return position === index ? { label: label, meta: entry.meta } : entry; }));
                }
              }),
              el('small', null, place.meta.replace('|', ', '))),
            el(RemoveButton, {
              label: place.label,
              onClick: function () { commit(places.filter(function (_, position) { return position !== index; })); }
            }));
        }))
        : el('p', { className: 'padangkita-field__empty' }, t.emptyPlaces),
      el(C.Button, { variant: 'secondary', onClick: function () { setOpen(true); } }, mode === 'clock' ? t.addClock : t.addLocation),
      open ? el(PlaceDialog, {
        mode: mode,
        places: places,
        onAdd: function (place) { commit(places.concat([place])); },
        onClose: function () { setOpen(false); }
      }) : null);
  }

  var marketEntries = null;
  function entries() {
    if (marketEntries) {
      return marketEntries;
    }
    var list = [{ type: 'gold', id: 'pax-gold', label: t.goldGram, note: 'PAXG', tab: 'commodities' }];
    (reference.commodities || []).forEach(function (item) {
      list.push({ type: 'stock', id: item.id, label: item.name, note: item.id, tab: 'commodities' });
    });
    (reference.stocks || []).forEach(function (item) {
      list.push({ type: 'stock', id: item.id, label: item.name, note: item.note || item.id, tab: 'stocks' });
    });
    (reference.crypto || []).forEach(function (item) {
      list.push({ type: 'crypto', id: item.id, label: item.name, note: item.symbol, tab: 'crypto' });
    });
    ['USD/IDR', 'EUR/IDR', 'SGD/IDR', 'JPY/IDR', 'SAR/IDR', 'MYR/IDR', 'AUD/IDR', 'EUR/USD', 'GBP/USD'].forEach(function (pair) {
      list.push({ type: 'forex', id: pair, label: pair, note: '', tab: 'currencies' });
    });
    marketEntries = list;
    return list;
  }

  function MarketsDialog(props) {
    var items = props.items;
    var tabState = useState('all');
    var tab = tabState[0];
    var setTab = tabState[1];
    var queryState = useState('');
    var query = queryState[0];
    var setQuery = queryState[1];
    var remoteState = useState([]);
    var remote = remoteState[0];
    var setRemote = remoteState[1];
    var busyState = useState(false);
    var busy = busyState[0];
    var setBusy = busyState[1];
    var pairState = useState({ from: 'USD', to: 'IDR' });
    var pair = pairState[0];
    var setPair = pairState[1];
    var noteState = useState('');
    var note = noteState[0];
    var setNote = noteState[1];
    var token = useRef(0);

    useEffect(function () {
      var term = query.trim();
      if (term.length < 2) {
        setRemote([]);
        setBusy(false);
        return undefined;
      }
      var timer = setTimeout(function () {
        var current = ++token.current;
        setBusy(true);
        wp.apiFetch({ path: '/padangkita/v1/market-search?q=' + encodeURIComponent(term) })
          .then(function (data) {
            if (current === token.current) {
              (data || []).forEach(function (entry) { if (entry.image) { remoteImages[entry.id] = entry.image; } });
              setRemote(data || []);
            }
          })
          .catch(function () {
            if (current === token.current) {
              setRemote([]);
            }
          })
          .finally(function () {
            if (current === token.current) {
              setBusy(false);
            }
          });
      }, 500);
      return function () { clearTimeout(timer); };
    }, [query]);

    function selectedIndex(entry) {
      return items.findIndex(function (item) { return item.type === entry.type && item.id === entry.id; });
    }

    function toggle(entry) {
      var index = selectedIndex(entry);
      if (index >= 0) {
        props.onChange(items.filter(function (_, position) { return position !== index; }));
        return;
      }
      if (items.length >= MAX_MARKETS) {
        setNote(t.limitMarkets);
        return;
      }
      setNote('');
      props.onChange(items.concat([{ type: entry.type, id: entry.id, label: clean(entry.label) || entry.id }]));
    }

    function rename(index, label) {
      props.onChange(items.map(function (item, position) {
        return position === index ? Object.assign({}, item, { label: label }) : item;
      }));
    }

    var term = query.trim().toLowerCase();
    var local = entries().filter(function (entry) {
      if (tab !== 'all' && entry.tab !== tab) {
        return false;
      }
      return !term || (entry.label + ' ' + entry.id + ' ' + entry.note).toLowerCase().indexOf(term) !== -1;
    });
    var known = {};
    entries().forEach(function (entry) { known[entry.type + ':' + entry.id] = true; });
    var online = remote.filter(function (entry) { return !known[entry.type + ':' + entry.id]; });
    var tabs = [
      ['all', t.tabAll], ['commodities', t.tabCommodities], ['stocks', t.tabStocks], ['crypto', t.tabCrypto], ['currencies', t.tabCurrencies]
    ];

    function row(entry, key) {
      var picked = selectedIndex(entry) >= 0;
      return el('li', { key: key },
        el('button', { type: 'button', className: picked ? 'is-selected' : '', 'aria-pressed': picked, onClick: function () { toggle(entry); } },
          marketThumb(entry),
          el('span', { className: 'padangkita-items__text' },
            el('strong', null, entry.label),
            el('small', null, [t.types[entry.type], entry.note].filter(Boolean).join(' - '))),
          el('span', { className: 'padangkita-pick', 'aria-hidden': 'true' }, picked ? '✓' : '+')));
    }

    var currencyOptions = (reference.currencies || []).map(function (currency) {
      return el('option', { key: currency.code, value: currency.code }, currency.code + ' - ' + currency.name);
    });

    return el(C.Modal, {
      title: t.dialogMarkets,
      onRequestClose: props.onClose,
      className: 'padangkita-modal padangkita-modal--markets weather-dialog__content'
    },
      el(ModalHead, { icon: '📈', title: t.dialogMarkets, intro: t.introMarkets }),
      el(SearchForm, { value: query, onChange: setQuery, onSubmit: function () {}, placeholder: t.searchMarkets, busy: busy }),
      el('div', { className: 'padangkita-tabs', role: 'tablist' }, tabs.map(function (entry) {
        return el('button', {
          key: entry[0], type: 'button', role: 'tab', 'aria-selected': tab === entry[0],
          className: tab === entry[0] ? 'is-active' : '', onClick: function () { setTab(entry[0]); }
        }, entry[1]);
      })),
      (tab === 'currencies' || tab === 'all') ? el('div', { className: 'padangkita-pair' },
        el('span', null, t.pair),
        el('select', { 'aria-label': t.from, value: pair.from, onChange: function (event) { setPair({ from: event.target.value, to: pair.to }); } }, currencyOptions),
        el('span', { 'aria-hidden': 'true' }, '->'),
        el('select', { 'aria-label': t.to, value: pair.to, onChange: function (event) { setPair({ from: pair.from, to: event.target.value }); } }, currencyOptions),
        el('button', {
          type: 'button', className: 'weather-dialog__btn',
          disabled: pair.from === pair.to,
          onClick: function () { toggle({ type: 'forex', id: pair.from + '/' + pair.to, label: pair.from + '/' + pair.to }); }
        }, t.addPair)) : null,
      el('ul', { className: 'weather-dialog__results padangkita-catalog' },
        local.slice(0, 80).map(function (entry) { return row(entry, entry.type + entry.id); }),
        online.length ? el('li', { className: 'padangkita-catalog__heading' }, t.online) : null,
        online.map(function (entry) { return row(entry, 'r' + entry.type + entry.id); })),
      (!local.length && !online.length) ? el('p', { className: 'weather-dialog__status' }, busy ? t.searching : t.noMatch) : null,
      el('div', { className: 'padangkita-selected' },
        el('h3', null, t.selected + ' (' + items.length + '/' + MAX_MARKETS + ')'),
        items.length ? el('ul', null, items.map(function (item, index) {
          return el('li', { key: item.type + item.id + index },
            marketThumb(item),
            el('input', {
              type: 'text', value: item.label, 'aria-label': t.titleLabel + ': ' + item.id, maxLength: 40,
              onChange: function (event) { rename(index, event.target.value); }
            }),
            el(RemoveButton, {
              label: item.label,
              onClick: function () { props.onChange(items.filter(function (_, position) { return position !== index; })); }
            }));
        })) : el('p', { className: 'padangkita-field__empty' }, t.emptyMarkets)),
      note ? el('p', { className: 'weather-dialog__status', role: 'status' }, note) : null,
      el('div', { className: 'padangkita-modal__footer' },
        el('label', { className: 'padangkita-currency' },
          el('span', null, t.currency),
          el('select', { value: props.currency, onChange: function (event) { props.onCurrency(event.target.value); } },
            (t.currencies || []).map(function (code) { return el('option', { key: code, value: code }, code.toUpperCase()); }))),
        el('button', { type: 'button', className: 'weather-dialog__btn weather-dialog__btn--primary', onClick: props.onClose }, t.done)));
  }

  function MarketsField(props) {
    var openState = useState(false);
    var open = openState[0];
    var setOpen = openState[1];
    var items = parseMarkets(props.value);

    return el('div', { className: 'padangkita-field' },
      el('span', { className: 'padangkita-field__label' }, props.field.label),
      items.length
        ? el('ul', { className: 'padangkita-items' }, items.map(function (item, index) {
          return el('li', { key: item.type + item.id + index },
            marketThumb(item),
            el('span', { className: 'padangkita-items__text' },
              el(RenameInput, {
                key: item.label,
                value: item.label,
                onRename: function (label) {
                  props.onChange(writeMarkets(items.map(function (entry, position) {
                    return position === index ? { type: entry.type, id: entry.id, label: label } : entry;
                  })));
                }
              }),
              el('small', null, [t.types[item.type], item.id].join(' - '))),
            el(RemoveButton, {
              label: item.label,
              onClick: function () { props.onChange(writeMarkets(items.filter(function (_, position) { return position !== index; }))); }
            }));
        }))
        : el('p', { className: 'padangkita-field__empty' }, t.emptyMarkets),
      el(C.Button, { variant: 'secondary', onClick: function () { setOpen(true); } }, t.addInstruments),
      open ? el(MarketsDialog, {
        items: items,
        currency: props.attrs.currency || 'idr',
        onChange: function (next) { props.onChange(writeMarkets(next)); },
        onCurrency: function (code) { props.setAttributes({ currency: code }); },
        onClose: function () { setOpen(false); }
      }) : null);
  }

  function TermsField(props) {
    var selectRef = useRef(null);
    var route = props.field.taxonomy === 'post_tag' ? 'tags' : 'categories';
    var selectedIds = Array.isArray(props.value)
      ? props.value.map(Number)
      : String(props.value || '').split(',').map(Number).filter(Boolean);

    var loadedTermsState = useState([]);
    var loadedTerms = loadedTermsState[0];
    var setLoadedTerms = loadedTermsState[1];

    useEffect(function () {
      if (selectedIds.length > 0 && wp.apiFetch) {
        wp.apiFetch({ path: '/wp/v2/' + route + '?include=' + selectedIds.join(',') + '&per_page=100' })
          .then(function (res) {
            if (Array.isArray(res)) {
              setLoadedTerms(res);
            }
          })
          .catch(function () {});
      }
    }, []);

    useEffect(function () {
      var select = selectRef.current;
      if (!select || !window.jQuery || typeof window.jQuery.fn.select2 !== 'function') {
        return;
      }
      var $select = window.jQuery(select);
      if ($select.data('select2')) {
        $select.select2('destroy');
      }

      $select.select2({
        allowClear: true,
        dropdownCssClass: 'padangkita-select2-dropdown',
        placeholder: props.field.label || '',
        width: '100%',
        ajax: {
          url: function () {
            var root = window.wpApiSettings ? window.wpApiSettings.root : '/wp-json/';
            return root + 'wp/v2/' + route;
          },
          dataType: 'json',
          delay: 250,
          headers: window.wpApiSettings ? { 'X-WP-Nonce': window.wpApiSettings.nonce } : {},
          data: function (params) {
            return {
              search: params.term || '',
              page: params.page || 1,
              per_page: 10,
              _fields: 'id,name'
            };
          },
          processResults: function (data) {
            return {
              results: (Array.isArray(data) ? data : []).map(function (item) {
                return { id: item.id, text: item.name };
              })
            };
          }
        }
      });

      $select.on('change', function () {
        var vals = $select.val();
        props.onChange(Array.isArray(vals) ? vals.map(Number) : []);
      });

      return function () {
        if ($select.data('select2')) {
          $select.select2('destroy');
        }
      };
    }, [route, loadedTerms]);

    return el('div', { className: 'padangkita-field' },
      el('span', { className: 'padangkita-field__label' }, props.field.label),
      props.field.help ? el('span', { className: 'components-base-control__help', style: { marginBottom: '0.4rem', display: 'block', fontSize: '0.78rem', color: '#646970' } }, props.field.help) : null,
      el('select', {
        ref: selectRef,
        className: 'widefat padangkita-term-select',
        multiple: true,
        style: { width: '100%' }
      }, loadedTerms.map(function (item) {
        return el('option', { key: item.id, value: item.id, selected: true }, item.name);
      }))
    );
  }

  function control(field, attrs, set) {
    var value = attrs[field.key];
    var common = { key: field.key, label: field.label, help: field.help, __nextHasNoMarginBottom: true };
    var change = function (v) {
      var next = {};
      next[field.key] = v;
      set(next);
    };
    if (field.type === 'places') {
      return el(PlacesField, { key: field.key, field: field, value: value, onChange: change });
    }
    if (field.type === 'terms') {
      return el(TermsField, { key: field.key, field: field, value: value, onChange: change });
    }
    if (field.type === 'markets') {
      return el(MarketsField, { key: field.key, field: field, value: value, attrs: attrs, setAttributes: set, onChange: change });
    }
    if (field.type === 'select') {
      return el(C.SelectControl, Object.assign(common, { value: value || field.options[0].value, options: field.options, onChange: change }));
    }
    if (field.type === 'toggle') {
      return el(C.ToggleControl, Object.assign(common, { checked: !!value, onChange: change }));
    }
    if (field.type === 'number') {
      return el(C.__experimentalNumberControl || C.TextControl, Object.assign(common, {
        value: value === undefined ? '' : value, min: field.min, max: field.max,
        onChange: function (v) { change(v === '' ? undefined : Number(v)); }
      }));
    }
    var Input = field.type === 'textarea' ? C.TextareaControl : C.TextControl;
    return el(Input, Object.assign(common, { value: value || '', onChange: change }));
  }


  var marketTypes = { crypto: 'Crypto', gold: 'Gold', stock: 'Stock', forex: 'Currency' };

  function parseMarketLines(value) {
    return String(value || '').split('\n').map(function (line) {
      var bits = line.split('|');
      return bits.length >= 2 ? { type: bits[0].trim(), id: bits[1].trim(), label: (bits[2] || bits[1]).trim() } : null;
    }).filter(Boolean).slice(0, 16);
  }

  function marketThumb(item) {
    var coin = ((window.padangkitaMarkets || {}).crypto || []).filter(function (c) { return c.id === item.id; })[0];
    if (item.type === 'crypto' && coin) {
      return el('img', { className: 'markets-widget__thumb', src: coin.image, alt: item.label || coin.name || item.id, width: 32, height: 32 });
    }
    if (item.type === 'gold') {
      return el('span', { className: 'markets-widget__thumb is-gold' }, 'Au');
    }
    return el('span', { className: 'markets-widget__thumb' }, item.label.replace(/[^A-Za-z0-9]/g, '').slice(0, 2).toUpperCase());
  }

  function marketChart(points, up) {
    if (!points || points.length < 2) {
      return null;
    }
    var min = Math.min.apply(null, points);
    var max = Math.max.apply(null, points);
    var span = max - min || 1;
    var d = points.map(function (v, i) {
      return (i ? 'L' : 'M') + (i / (points.length - 1) * 100).toFixed(1) + ' ' + (30 - (v - min) / span * 28).toFixed(1);
    }).join('');
    return el('svg', { className: 'markets-widget__chart ' + (up ? 'is-up' : 'is-down'), viewBox: '0 0 100 32', preserveAspectRatio: 'none', 'aria-hidden': 'true' },
      el('path', { d: d + 'L100 32L0 32Z', fill: 'currentColor', opacity: 0.1 }),
      el('path', { d: d, fill: 'none', stroke: 'currentColor', strokeWidth: 1.6, vectorEffect: 'non-scaling-stroke' }));
  }

  function MarketsPreview(props) {
    var a = props.attributes;
    var items = parseMarketLines(a.items);
    var currency = a.currency || 'idr';
    var layout = a.layout || 'list';
    var filterTypes = items.map(function (item) { return item.type; }).filter(function (type, index, all) {
      return all.indexOf(type) === index;
    });
    var state = wp.element.useState({});
    var data = state[0];
    var query = items.map(function (i) { return i.type + ':' + i.id; }).join(',');
    wp.element.useEffect(function () {
      var live = true;
      if (!query) {
        return undefined;
      }
      wp.apiFetch({ path: '/padangkita/v1/markets?items=' + encodeURIComponent(query) + '&currency=' + encodeURIComponent(currency) })
        .then(function (found) { if (live) { setData(found); } })
        .catch(function () { if (live) { setData({}); } });
      function setData(v) { state[1](v || {}); }
      return function () { live = false; };
    }, [query, currency]);

    var rows = items.map(function (item) {
      var quote = data[item.type + ':' + item.id];
      var loaded = Object.keys(data).length > 0;
      var change = quote && quote.previous ? (quote.price - quote.previous) / quote.previous * 100 : null;
      var up = change === null || change >= 0;
      var price = quote ? new Intl.NumberFormat(undefined, { maximumFractionDigits: quote.price >= 1000 ? 0 : 4 }).format(quote.price) + (quote.currency ? ' ' + quote.currency : '') : '--';
      return el('li', { key: item.type + item.id, className: 'markets-widget__item' + (quote ? (up ? ' is-up' : ' is-down') : loaded ? ' is-error' : ' is-loading') },
        marketThumb(item),
        el('span', { className: 'markets-widget__name' },
          el('span', { className: 'markets-widget__label' }, item.label),
          el('span', { className: 'markets-widget__sub' }, marketTypes[item.type] || item.type)),
        el('span', { className: 'markets-widget__price' }, price),
        change !== null ? el('span', { className: 'markets-widget__change ' + (up ? 'is-up' : 'is-down') }, (up ? '▲ ' : '▼ ') + Math.abs(change).toFixed(2) + '%') : null,
        a.chart !== false && quote ? marketChart(quote.points, up) : null);
    });

    return el('section', { className: 'widget widget_padangkita_markets' },
      a.title ? el('h2', { className: 'widget-title' }, a.title) : null,
      el('div', { className: 'markets-widget markets-widget--' + layout },
        a.show_filters !== false && filterTypes.length > 1
          ? el('div', { className: 'markets-widget__filters', role: 'group', 'aria-label': t.filterInstruments || 'Filter instruments' },
            el('button', { type: 'button', className: 'is-active' }, t.tabAll || 'All'),
            filterTypes.map(function (type) {
              return el('button', { key: type, type: 'button' }, (t.types || {})[type] || marketTypes[type] || type);
            }))
          : null,
        el('ul', { className: 'markets-widget__track' }, rows),
        a.note || a.show_refresh !== false || layout === 'slider' || layout === 'strip' ? el('p', { className: 'markets-widget__note' },
          layout === 'slider' || layout === 'strip' ? el('span', { className: 'markets-widget__arrows' }, el('button', { type: 'button' }, '‹'), el('button', { type: 'button' }, '›')) : null,
          a.note ? el('span', { className: 'markets-widget__disclaimer' }, a.note) : null,
          a.show_refresh !== false ? el('span', { className: 'markets-widget__refresh' }, a.refresh_prefix || '', ' ↻ ', a.refresh_suffix === undefined ? 'Refresh' : a.refresh_suffix) : null) : null));
  }

  defs.forEach(function (def) {
    var main = def.fields.filter(function (f) { return !f.advanced && !f.hidden; });
    var more = def.fields.filter(function (f) { return f.advanced && !f.hidden; });
    wp.blocks.registerBlockType(def.name, {
      apiVersion: 3,
      title: def.title,
      description: def.description,
      category: 'padangkita',
      icon: def.icon,
      keywords: ['padangkita', 'widget'],
      supports: { html: false },
      attributes: def.fields.reduce(function (all, f) {
        all[f.key] = { type: f.type === 'number' ? 'number' : f.type === 'toggle' ? 'boolean' : f.type === 'terms' ? 'array' : 'string' };
        if (f.default !== undefined) {
          all[f.key].default = f.default;
        }
        return all;
      }, {}),
      example: { attributes: { title: def.title } },
      edit: function (props) {
        var blockProps = wp.blockEditor.useBlockProps();
        var set = props.setAttributes;
        var inspector = wp.blockEditor.InspectorControls ? el(wp.blockEditor.InspectorControls, null,
          el(C.PanelBody, { title: def.title, initialOpen: true },
            main.map(function (f) { return control(f, props.attributes, set); }),
            more.length ? el('div', { style: { marginTop: '1rem' } },
              el('strong', { style: { display: 'block', marginBottom: '0.5rem' } }, t.moreSettings || 'More settings'),
              more.map(function (f) { return control(f, props.attributes, set); })) : null)) : null;

        return el('div', blockProps,
          inspector,
          props.isSelected ? el('div', { className: 'padangkita-block-settings' },
            el('strong', { className: 'padangkita-block-settings__title' }, def.title),
            main.map(function (f) { return control(f, props.attributes, set); }),
            more.length ? el('details', { className: 'padangkita-block-settings__more' },
              el('summary', null, t.moreSettings),
              more.map(function (f) { return control(f, props.attributes, set); })) : null) : null,
          def.name === 'padangkita/markets'
            ? el(MarketsPreview, { attributes: props.attributes })
            : el(wp.serverSideRender, { block: def.name, attributes: props.attributes }));
      },
      save: function () { return null; }
    });
  });
})(window.wp);
