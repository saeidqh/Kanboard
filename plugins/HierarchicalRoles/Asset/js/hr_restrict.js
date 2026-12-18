/**
 * HierarchicalRoles – assignee filter search + edit/close hide
 *
 * ROOT CAUSE (search closes / does nothing):
 * Kanboard Dropdown clones the <ul> into #dropdown on body.
 * clone() does NOT copy JS event listeners. So either:
 *  - search was on the hidden original (visible box had no handlers), or
 *  - click on the dead clone bubbled to document → Dropdown.close() removes #dropdown.
 *
 * FIX: hook KB event "dropdown.afterRender" and enhance ONLY
 *      #dropdown ul.dropdown-submenu-open AFTER it is cloned.
 */
(function () {
  'use strict';

  function norm(s) {
    return (s || '').toLowerCase().replace(/\s+/g, ' ').trim();
  }

  /* ---------- Edit / Close ---------- */
  function isTaskEditOrClose(el) {
    var href = norm(el.getAttribute('href') || el.getAttribute('data-url') || '');
    var txt = norm(el.textContent);
    if (!href && !txt) return false;
    // Subtask status/timer actions have their own project permissions.
    // "subtaskstatuscontroller" contains "taskstatus"; never hide these controls.
    if (el.matches('.js-subtask-toggle-timer, .js-subtask-toggle-status') ||
        href.indexOf('subtaskstatuscontroller') !== -1) return false;
    if (href.indexOf('taskstatus') !== -1 || href.indexOf('taskmodification') !== -1) return true;
    if (href.indexOf('action=close') !== -1 || href.indexOf('action=edit') !== -1) return true;
    if (/\/task\/\d+\/(edit|close|confirmation)\b/.test(href)) return true;
    if (href.indexOf('/close') !== -1 && href.indexOf('task') !== -1) return true;
    if (href.indexOf('/edit') !== -1 && href.indexOf('task') !== -1) return true;
    if (txt.indexOf('close this task') !== -1) return true;
    if (txt.indexOf('edit the task') !== -1 || txt === 'edit task') return true;
    return false;
  }

  function hideRestricted() {
    if (!document.getElementById('hr-restrict-task')) return;
    document.body.classList.add('hr-restrict-edit-close');
    var nodes = document.querySelectorAll('a, button, [data-url]');
    for (var i = 0; i < nodes.length; i++) {
      var el = nodes[i];
      if (!isTaskEditOrClose(el)) continue;
      var li = el.closest('li');
      if (li) li.style.setProperty('display', 'none', 'important');
      else el.style.setProperty('display', 'none', 'important');
    }
  }

  /* ---------- Assignee search on CLONED dropdown ---------- */

  function isAssigneeUl(ul) {
    if (!ul) return false;
    var html = ul.innerHTML || '';
    var text = norm(ul.textContent || '');
    return (
      text.indexOf('not assigned') !== -1 ||
      html.indexOf('assignee:') !== -1 ||
      html.indexOf('assignee%3A') !== -1 ||
      html.indexOf('search=assignee') !== -1
    );
  }

  function stopDocClose(e) {
    // Kanboard: $(document).on('click', function(){ self.close(); });
    e.stopPropagation();
    if (e.stopImmediatePropagation) e.stopImmediatePropagation();
  }

  function filterList(ul, query) {
    var q = norm(query);
    var items = ul.querySelectorAll(':scope > li');
    for (var i = 0; i < items.length; i++) {
      var li = items[i];
      if (li.getAttribute('data-hr-search-li') === '1') continue;
      var show = !q || norm(li.textContent).indexOf(q) !== -1;
      if (show) li.style.removeProperty('display');
      else li.style.setProperty('display', 'none', 'important');
    }
  }

  function enhanceClonedDropdown() {
    var root = document.getElementById('dropdown');
    if (!root) return;
    var ul = root.querySelector('ul');
    if (!ul || !isAssigneeUl(ul)) return;
    if (ul.getAttribute('data-hr-search') === '1') return;
    ul.setAttribute('data-hr-search', '1');

    // Remove any leftover search rows from previous clones of original ul
    var old = ul.querySelectorAll('[data-hr-search-li="1"]');
    for (var i = 0; i < old.length; i++) {
      if (old[i].parentNode) old[i].parentNode.removeChild(old[i]);
    }

    var wrap = document.createElement('li');
    wrap.setAttribute('data-hr-search-li', '1');
    wrap.className = 'hr-assignee-search-li';

    var input = document.createElement('input');
    input.type = 'search';
    input.className = 'hr-assignee-filter-search';
    input.placeholder = 'Search user…';
    input.autocomplete = 'off';

    // Clicks on search must NOT reach document (or Kanboard closes #dropdown)
    ['click', 'mousedown', 'mouseup', 'pointerdown', 'pointerup'].forEach(function (evt) {
      input.addEventListener(evt, stopDocClose, true);
      wrap.addEventListener(evt, stopDocClose, true);
    });

    // Also stop on the whole #dropdown when interacting with search
    // (belt and suspenders)
    input.addEventListener('click', stopDocClose, false);

    function onType() {
      filterList(ul, input.value);
    }
    input.addEventListener('input', onType);
    input.addEventListener('keyup', onType);
    input.addEventListener('search', onType);

    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.keyCode === 13) {
        e.preventDefault();
        stopDocClose(e);
      }
      // immediate filter
      setTimeout(onType, 0);
    });

    wrap.appendChild(input);
    ul.insertBefore(wrap, ul.firstChild);

    setTimeout(function () {
      try { input.focus(); } catch (e) {}
    }, 0);
  }

  function hookKanboardDropdown() {
    // Official extension point after clone is attached to body
    if (typeof KB !== 'undefined' && typeof KB.on === 'function') {
      KB.on('dropdown.afterRender', function () {
        enhanceClonedDropdown();
      });
    }

    // Fallback: observe #dropdown appearing
    try {
      var obs = new MutationObserver(function () {
        if (document.getElementById('dropdown')) {
          enhanceClonedDropdown();
        }
      });
      obs.observe(document.body, { childList: true, subtree: true });
    } catch (e) {}
  }

  function boot() {
    hideRestricted();
    hookKanboardDropdown();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
  setTimeout(boot, 500); // KB may load late

  try {
    new MutationObserver(hideRestricted).observe(document.documentElement, {
      childList: true,
      subtree: true
    });
  } catch (e) {}
})();
