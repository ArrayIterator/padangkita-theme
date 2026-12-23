(function () {
  'use strict';

  var LABELS = {
    php: 'PHP', javascript: 'JavaScript', js: 'JavaScript', python: 'Python',
    py: 'Python', bash: 'Bash', sh: 'Bash', shell: 'Bash', html: 'HTML',
    css: 'CSS', sql: 'SQL', json: 'JSON', nginx: 'Nginx', apache: 'Apache',
    plaintext: 'Plaintext', text: 'Plaintext', plain: 'Plaintext'
  };
  var KEYWORDS = {
    php: 'function return if else elseif foreach while echo new class public private protected static const use namespace try catch throw as true false null',
    javascript: 'function return if else for while const let var new class extends async await try catch throw typeof true false null undefined of in',
    python: 'def return if elif else for while class import from as try except raise with lambda pass True False None and or not in is print',
    bash: 'if then else elif fi for while do done case esac function echo export local return in',
    css: 'important media supports keyframes',
    sql: 'SELECT FROM WHERE INSERT INTO UPDATE DELETE JOIN LEFT RIGHT INNER OUTER ON GROUP BY ORDER LIMIT OFFSET AS AND OR NOT NULL CREATE TABLE PRIMARY KEY',
    nginx: 'server location listen server_name root index try_files proxy_pass return rewrite upstream ssl_certificate',
    apache: 'VirtualHost ServerName DocumentRoot Directory RewriteEngine RewriteRule RewriteCond AllowOverride Require Order Allow Deny'
  };
  var HASH_COMMENT = { python: 1, bash: 1, nginx: 1, apache: 1 };

  function esc(text) {
    return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }

  function highlight(code, lang) {
    if (lang === 'plaintext') return esc(code);
    var words = (KEYWORDS[lang] || '').split(' ');
    var comment = HASH_COMMENT[lang] ? '#[^\\n]*' : lang === 'sql' ? '--[^\\n]*' : '\\/\\/[^\\n]*|\\/\\*[\\s\\S]*?\\*\\/';
    if (lang === 'html') comment = '<!--[\\s\\S]*?-->';
    if (lang === 'css') comment = '\\/\\*[\\s\\S]*?\\*\\/';
    var pattern = new RegExp(
      '(' + comment + ')' +
      '|("(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\')' +
      '|(\\b\\d+(?:\\.\\d+)?\\b)' +
      '|(\\$[A-Za-z_]\\w*)' +
      '|([A-Za-z_][\\w-]*)(?=\\s*\\()' +
      '|(<\\/?[A-Za-z][\\w-]*)' +
      '|([A-Za-z_][\\w-]*)', 'g');
    return code.replace(pattern, function (match, com, str, num, variable, fn, tag, word) {
      if (com) return '<span class="pk-tok-c">' + esc(com) + '</span>';
      if (str) return '<span class="pk-tok-s">' + esc(str) + '</span>';
      if (num) return '<span class="pk-tok-n">' + num + '</span>';
      if (variable) return '<span class="pk-tok-v">' + variable + '</span>';
      if (fn) return '<span class="pk-tok-f">' + fn + '</span>';
      if (tag) return '<span class="pk-tok-t">' + esc(tag) + '</span>';
      if (word && words.indexOf(word) !== -1) return '<span class="pk-tok-k">' + word + '</span>';
      return esc(match);
    });
  }

  function languageOf(pre) {
    var match = (pre.className || '').match(/language-([\w-]+)/);
    var raw = match ? match[1].toLowerCase() : 'plaintext';
    return LABELS[raw] ? raw : 'plaintext';
  }

  function build(group) {
    var wrap = document.createElement('div');
    wrap.className = 'pk-code';
    var bar = document.createElement('div');
    bar.className = 'pk-code-bar';
    bar.innerHTML = '<span class="pk-code-dot pk-code-dot-r"></span>' +
      '<span class="pk-code-dot pk-code-dot-y"></span>' +
      '<span class="pk-code-dot pk-code-dot-g"></span>';
    var tabs = document.createElement('div');
    tabs.className = 'pk-code-tabs';
    tabs.setAttribute('role', 'tablist');
    var picker = document.createElement('div');
    picker.className = 'pk-code-picker';
    var pickerBtn = document.createElement('button');
    pickerBtn.type = 'button';
    pickerBtn.className = 'pk-code-picker-btn';
    pickerBtn.setAttribute('aria-haspopup', 'listbox');
    pickerBtn.setAttribute('aria-expanded', 'false');
    var menu = document.createElement('div');
    menu.className = 'pk-code-menu';
    menu.setAttribute('role', 'listbox');
    menu.hidden = true;
    picker.appendChild(pickerBtn);
    var copy = document.createElement('button');
    copy.type = 'button';
    copy.className = 'pk-code-copy';
    copy.textContent = 'Copy';
    bar.appendChild(tabs);
    bar.appendChild(picker);
    bar.appendChild(menu);
    bar.appendChild(copy);
    wrap.appendChild(bar);

    var panels = group.map(function (pre, index) {
      var lang = languageOf(pre);
      var label = LABELS[lang];
      var code = (pre.textContent || '').replace(/\n$/, '');

      var tab = document.createElement('button');
      tab.type = 'button';
      tab.className = 'pk-code-tab';
      tab.setAttribute('role', 'tab');
      tab.textContent = label;
      tab.addEventListener('click', function () { select(index); });
      tabs.appendChild(tab);

      var item = document.createElement('button');
      item.type = 'button';
      item.setAttribute('role', 'option');
      item.textContent = label;
      item.addEventListener('click', function () { select(index); closeMenu(); });
      menu.appendChild(item);

      var panel = document.createElement('div');
      panel.className = 'pk-code-panel';
      panel.setAttribute('role', 'tabpanel');
      var preEl = document.createElement('pre');
      preEl.innerHTML = highlight(code, lang).split('\n').map(function (line) {
        return '<span class="pk-code-line">' + (line || ' ') + '</span>';
      }).join('');
      panel.appendChild(preEl);
      wrap.appendChild(panel);
      return { tab: tab, item: item, panel: panel, label: label, code: code };
    });

    var active = 0;
    function select(index) {
      active = index;
      panels.forEach(function (entry, i) {
        entry.panel.hidden = i !== index;
        entry.tab.setAttribute('aria-selected', i === index ? 'true' : 'false');
        entry.item.setAttribute('aria-selected', i === index ? 'true' : 'false');
      });
      pickerBtn.textContent = panels[index].label;
    }
    function closeMenu() {
      menu.hidden = true;
      pickerBtn.setAttribute('aria-expanded', 'false');
    }
    pickerBtn.addEventListener('click', function (event) {
      event.stopPropagation();
      menu.hidden = !menu.hidden;
      pickerBtn.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
    });
    document.addEventListener('click', function (event) {
      if (!wrap.contains(event.target)) closeMenu();
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') closeMenu();
    });
    copy.addEventListener('click', function () {
      var done = function () {
        copy.textContent = 'Copied';
        setTimeout(function () { copy.textContent = 'Copy'; }, 1600);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(panels[active].code).then(done, done);
      } else {
        var area = document.createElement('textarea');
        area.value = panels[active].code;
        document.body.appendChild(area);
        area.select();
        try { document.execCommand('copy'); } catch (e) { /* clipboard unavailable */ }
        area.remove();
        done();
      }
    });

    select(0);
    group[0].parentNode.insertBefore(wrap, group[0]);
    group.forEach(function (pre) { pre.remove(); });
  }

  function init() {
    var blocks = Array.prototype.slice.call(
      document.querySelectorAll('pre.wp-block-code')
    );
    var group = [];
    blocks.forEach(function (pre, index) {
      group.push(pre);
      var next = blocks[index + 1];
      if (!next || pre.nextElementSibling !== next) {
        build(group);
        group = [];
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})();
