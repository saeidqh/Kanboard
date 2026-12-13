/**
 * SearchableDropdowns v1.4
 * Native select stays alone. On click/focus, a floating search + result list opens above the page.
 */
(function () {
  'use strict';

  var ui = null; // { panel, search, select, onScroll }
  var openGuard = 0;

  function skip(sel) {
    if (!sel || sel.tagName !== 'SELECT') return true;
    if (sel.multiple || (sel.size && parseInt(sel.size, 10) > 1)) return true;
    if (sel.classList.contains('sd-ignore') || sel.getAttribute('data-sd-ignore') === '1') return true;
    if (sel.dataset.sdBound === '1') return true;
    return false;
  }

  function label(opt) {
    return ((opt && (opt.textContent || opt.label || opt.value)) || '').replace(/\s+/g, ' ').trim();
  }

  function fireChange(el) {
    try {
      el.dispatchEvent(new Event('change', { bubbles: true }));
    } catch (e) {
      var ev = document.createEvent('HTMLEvents');
      ev.initEvent('change', true, false);
      el.dispatchEvent(ev);
    }
  }

  function destroyUi() {
    if (!ui) return;
    if (ui.onScroll) {
      window.removeEventListener('scroll', ui.onScroll, true);
      window.removeEventListener('resize', ui.onScroll, true);
    }
    if (ui.panel && ui.panel.parentNode) ui.panel.parentNode.removeChild(ui.panel);
    ui = null;
  }

  function positionPanel(panel, select) {
    var r = select.getBoundingClientRect();
    var width = Math.max(r.width, 200);
    var left = Math.min(Math.max(8, r.left), window.innerWidth - width - 8);
    var spaceBelow = window.innerHeight - r.bottom;
    var openUp = spaceBelow < 180 && r.top > spaceBelow;

    panel.style.width = width + 'px';
    panel.style.left = left + 'px';
    if (openUp) {
      panel.style.top = 'auto';
      panel.style.bottom = window.innerHeight - r.top + 4 + 'px';
      panel.style.maxHeight = Math.min(300, r.top - 16) + 'px';
    } else {
      panel.style.bottom = 'auto';
      panel.style.top = r.bottom + 4 + 'px';
      panel.style.maxHeight = Math.min(300, spaceBelow - 12) + 'px';
    }
  }

  function fillList(listEl, select, q) {
    listEl.innerHTML = '';
    q = (q || '').toLowerCase().trim();
    var opts = select.options;
    var n = 0;
    for (var i = 0; i < opts.length; i++) {
      (function (idx) {
        var opt = opts[idx];
        if (opt.disabled && opt.value === '' && !q) {
          /* keep placeholder out of list when searching */
        }
        var text = label(opt);
        if (q) {
          var hay = (text + ' ' + (opt.value || '')).toLowerCase();
          if (hay.indexOf(q) === -1) return;
        }
        if (!q && opt.value === '' && !text) return;

        var row = document.createElement('div');
        row.className = 'sd-item' + (opt.selected ? ' is-selected' : '');
        row.textContent = text || '(empty)';
        if (opt.selected) row.style.fontWeight = '700';
        row.onmousedown = function (e) {
          e.preventDefault();
          e.stopPropagation();
          select.selectedIndex = idx;
          fireChange(select);
          destroyUi();
        };
        listEl.appendChild(row);
        n++;
      })(i);
    }
    if (!n) {
      var empty = document.createElement('div');
      empty.className = 'sd-empty';
      empty.textContent = opts.length ? 'No matches' : 'No options';
      listEl.appendChild(empty);
    }
  }

  function openFor(select) {
    destroyUi();
    openGuard = Date.now() + 250;

    var panel = document.createElement('div');
    panel.className = 'sd-float';
    panel.setAttribute(
      'style',
      'position:fixed;z-index:2147483647;background:#fff;border:1px solid #94a3b8;border-radius:10px;' +
        'box-shadow:0 16px 40px rgba(15,23,42,.22);display:flex;flex-direction:column;overflow:hidden;box-sizing:border-box;'
    );

    var search = document.createElement('input');
    search.type = 'search';
    search.className = 'sd-float-search';
    search.placeholder = 'Search…';
    search.setAttribute('autocomplete', 'off');
    search.setAttribute(
      'style',
      'width:100%;box-sizing:border-box;border:0;border-bottom:1px solid #e2e8f0;padding:10px 12px;font-size:13px;outline:none;'
    );

    var list = document.createElement('div');
    list.className = 'sd-float-list';
    list.style.overflow = 'auto';
    list.style.flex = '1';

    panel.appendChild(search);
    panel.appendChild(list);
    document.body.appendChild(panel);

    fillList(list, select, '');
    positionPanel(panel, select);

    var onScroll = function () {
      if (ui && ui.panel) positionPanel(ui.panel, select);
    };
    window.addEventListener('scroll', onScroll, true);
    window.addEventListener('resize', onScroll, true);

    ui = { panel: panel, search: search, select: select, list: list, onScroll: onScroll };

    search.addEventListener('input', function () {
      fillList(list, select, search.value);
    });
    search.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        destroyUi();
        select.focus();
      } else if (e.key === 'Enter') {
        e.preventDefault();
        var first = list.querySelector('.sd-item');
        if (first) first.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
      }
    });

    setTimeout(function () {
      try {
        search.focus();
      } catch (e) {}
    }, 20);
  }

  function bind(select) {
    if (skip(select)) return;
    select.dataset.sdBound = '1';

    // Intercept open: show our searchable panel instead of fighting the native picker
    select.addEventListener(
      'mousedown',
      function (e) {
        if (select.disabled) return;
        // Allow native if user holds Alt (escape hatch)
        if (e.altKey) return;
        e.preventDefault();
        e.stopPropagation();
        if (ui && ui.select === select) {
          destroyUi();
          return;
        }
        openFor(select);
      },
      true
    );

    select.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') {
        if (e.altKey) return;
        e.preventDefault();
        openFor(select);
      }
    });
  }

  function scan() {
    var list = document.querySelectorAll('select');
    for (var i = 0; i < list.length; i++) bind(list[i]);
  }

  document.addEventListener(
    'mousedown',
    function (e) {
      if (!ui) return;
      if (Date.now() < openGuard) return;
      if (ui.panel.contains(e.target)) return;
      if (e.target === ui.select) return;
      destroyUi();
    },
    true
  );

  function boot() {
    try {
      scan();
    } catch (err) {
      if (window.console) console.warn('SearchableDropdowns', err);
    }
  }

  if (window.jQuery) {
    jQuery(document).on('ajaxComplete', function () {
      setTimeout(boot, 80);
    });
  }
  if (window.MutationObserver) {
    var obs = new MutationObserver(function (m) {
      for (var i = 0; i < m.length; i++) {
        if (m[i].addedNodes && m[i].addedNodes.length) {
          setTimeout(boot, 40);
          break;
        }
      }
    });
    function start() {
      obs.observe(document.body, { childList: true, subtree: true });
    }
    if (document.body) start();
    else document.addEventListener('DOMContentLoaded', start);
  }

  document.addEventListener('DOMContentLoaded', boot);
  setTimeout(boot, 100);
  setTimeout(boot, 600);
})();
