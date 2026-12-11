/**
 * TaskHold — open reason form after drag-to-Hold (AJAX board, no full reload).
 */
(function () {
  'use strict';

  var checking = false;
  var lastOpenId = null;

  function pendingUrl() {
    // Prefer data attribute if present; else conventional path
    var el = document.getElementById('th-pending-endpoint');
    if (el && el.getAttribute('data-url')) {
      return el.getAttribute('data-url');
    }
    // Build from current location base (works with /kanboard or virtual host)
    var base = document.querySelector('base');
    var root = base && base.href ? base.href.replace(/\/$/, '') : (window.location.origin + window.location.pathname.replace(/\/[^\/]*$/, '').replace(/\/board.*/, '').replace(/\/project.*/, ''));
    // Kanboard pretty URL or query style
    if (window.location.pathname.indexOf('/kanboard') === 0) {
      return window.location.origin + '/kanboard/?controller=TaskHoldController&action=pending&plugin=TaskHold';
    }
    return window.location.origin + '/?controller=TaskHoldController&action=pending&plugin=TaskHold';
  }

  function openForm(url) {
    if (!url) return;
    // Full navigation is most reliable across themes/modals
    window.location.href = url;
  }

  function showBanner(item) {
    var old = document.getElementById('th-pending-banner');
    if (old) old.remove();
    var box = document.createElement('div');
    box.id = 'th-pending-banner';
    box.innerHTML =
      '<h4>Hold reason required</h4>' +
      '<p style="margin:0 0 10px;font-size:13px;color:#9a3412">Task #' + item.id +
      (item.title ? ' — ' + escapeHtml(item.title) : '') +
      ' was moved to Hold.</p>' +
      '<p style="margin:0;display:flex;gap:12px;flex-wrap:wrap">' +
      '<a href="' + item.form_url + '" id="th-open-hold-form" style="font-weight:700">Enter hold reason</a>' +
      (item.cancel_url ? '<a href="' + item.cancel_url + '" style="color:#64748b">Cancel / move back</a>' : '') +
      '</p>';
    document.body.appendChild(box);
    var a = document.getElementById('th-open-hold-form');
    if (a) {
      a.addEventListener('click', function (e) {
        e.preventDefault();
        openForm(item.form_url);
      });
    }
  }

  function escapeHtml(s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  }

  function handlePendingList(list) {
    if (!list || !list.length) return;
    var item = list[0];
    if (lastOpenId === item.id) {
      showBanner(item);
      return;
    }
    lastOpenId = item.id;
    showBanner(item);
    // Navigate to form shortly after drag completes
    setTimeout(function () {
      openForm(item.form_url);
    }, 300);
  }

  function checkPending() {
    if (checking) return;
    checking = true;
    var url = pendingUrl();
    fetch(url, {
      method: 'GET',
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        checking = false;
        if (data && data.pending) {
          handlePendingList(data.pending);
        }
      })
      .catch(function () {
        checking = false;
        // Fallback: server-injected list on full page
        if (window.TaskHoldPending && window.TaskHoldPending.length) {
          handlePendingList(window.TaskHoldPending);
        }
      });
  }

  function isBoardMoveAjax(settings) {
    if (!settings || !settings.url) return false;
    var u = String(settings.url).toLowerCase();
    // Kanboard board save / move endpoints
    if (u.indexOf('board') !== -1 && (u.indexOf('save') !== -1 || u.indexOf('move') !== -1 || u.indexOf('ajax') !== -1)) return true;
    if (u.indexOf('taskajax') !== -1 || u.indexOf('task_ajax') !== -1) return true;
    if (u.indexOf('controller=board') !== -1) return true;
    if (u.indexOf('controller=taskposition') !== -1) return true;
    if (u.indexOf('action=moveposition') !== -1 || u.indexOf('action=save') !== -1 && u.indexOf('board') !== -1) return true;
    return false;
  }

  function bindAjax() {
    if (window.jQuery) {
      jQuery(document).ajaxComplete(function (ev, xhr, settings) {
        if (isBoardMoveAjax(settings)) {
          setTimeout(checkPending, 200);
          setTimeout(checkPending, 800);
        }
      });
    }
    // fetch() based moves (some themes)
    if (window.fetch && !window._thFetchPatched) {
      window._thFetchPatched = true;
      var orig = window.fetch;
      window.fetch = function () {
        var args = arguments;
        return orig.apply(this, args).then(function (res) {
          try {
            var u = (typeof args[0] === 'string') ? args[0] : (args[0] && args[0].url) || '';
            if (isBoardMoveAjax({ url: u })) {
              setTimeout(checkPending, 200);
              setTimeout(checkPending, 800);
            }
          } catch (e) {}
          return res;
        });
      };
    }
  }

  function boot() {
    bindAjax();
    // Full page load with pending
    if (window.TaskHoldPending && window.TaskHoldPending.length) {
      handlePendingList(window.TaskHoldPending);
    } else {
      // Board might already have pending from previous drag
      setTimeout(checkPending, 500);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
