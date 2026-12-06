/**
 * Request Plugin – modal-safe behaviors
 * Inline scripts inside AJAX modals often do not run; everything lives here.
 */
(function () {
  'use strict';

  /* ---------- Fix Kanboard modal: e.target.matches fails on child <i>/text ---------- */
  document.addEventListener('click', function (e) {
    var el = e.target;
    if (!el || !el.closest) return;
    var a = el.closest('a.js-modal-large, a.js-modal-medium, a.js-modal-small');
    if (!a) return;
    // Only intercept our Request/type-picker / known plugin links to avoid double-open
    if (!a.classList.contains('tf-btn-request') &&
        !a.classList.contains('tf-btn-forward') &&
        !a.classList.contains('req-type-card') &&
        !a.closest('.req-modal') &&
        !(a.getAttribute('href') || '').match(/RequestController|TaskForwardController/)) {
      return;
    }
    e.preventDefault();
    e.stopPropagation();
    var href = a.getAttribute('href');
    if (!href || typeof KB === 'undefined' || !KB.modal) {
      window.location.href = href;
      return;
    }
    var size = 'large';
    if (a.classList.contains('js-modal-medium')) size = 'medium';
    if (a.classList.contains('js-modal-small')) size = 'small';
    if (KB.modal.isOpen && KB.modal.isOpen() && a.classList.contains('js-modal-medium')) {
      // replace if API exists
      if (KB.modal.replace) {
        KB.modal.replace(href);
        return;
      }
    }
    KB.modal.open(href, size, false);
  }, true);


  var MAX_COEFF = 3;

  function qs(sel, root) {
    return (root || document).querySelector(sel);
  }
  function qsa(sel, root) {
    return Array.prototype.slice.call((root || document).querySelectorAll(sel));
  }

  /* ---------- Live impact score ---------- */
  function recalcImpact(root) {
    root = root || document;
    var form = qs('#req-create-form', root) || qs('.req-form-modal', root) || root;
    var selects = qsa('.req-impact-select', form);
    if (!selects.length) return;

    var total = 0;
    selects.forEach(function (sel) {
      var weight = parseFloat(sel.getAttribute('data-weight') || '0') || 0;
      var opt = sel.options[sel.selectedIndex];
      var dimEl = sel.parentNode ? sel.parentNode.querySelector('.req-dim-score') : null;

      if (!opt || !opt.value) {
        if (dimEl) {
          dimEl.textContent = '—';
          dimEl.classList.remove('req-dim-score-on');
        }
        return;
      }
      var coeff = parseFloat(opt.getAttribute('data-coeff') || '0') || 0;
      if (!coeff && opt.value) {
        // fallback map if data-coeff missing
        var map = { low: 1, medium: 2, high: 3 };
        coeff = map[opt.value] || 0;
      }
      var part = Math.round(weight * (coeff / MAX_COEFF) * 100) / 100;
      total += part;
      if (dimEl) {
        dimEl.textContent = part;
        dimEl.classList.add('req-dim-score-on');
      }
    });

    total = Math.round(total * 100) / 100;
    var totalEl = qs('#req-score-total', form) || qs('#req-score-total');
    var badgeEl = qs('#req-score-badge', form) || qs('#req-score-badge');
    var barEl = qs('#req-score-bar-fill', form) || qs('#req-score-bar-fill');
    if (totalEl) {
      totalEl.textContent = total;
      totalEl.classList.add('req-score-green');
    }
    if (badgeEl) badgeEl.textContent = total;
    if (barEl) barEl.style.width = Math.min(100, total) + '%';
  }

  /* ---------- Role → owner_role_id + HR cascade ---------- */
  
  function bindForwardRoleSelect(root) {
    root = root || document;
    var roleSel = qs('#hr-role-select-fwd', root) || qs('.req-forward-role', root);
    var roleId = qs('#hr-owner-role-id-fwd', root);
    var userSel = qs('#form-assignee_id-fwd', root) || qs('.req-forward-user', root);
    if (!roleSel || roleSel._reqFwdBound) return;
    roleSel._reqFwdBound = true;
    roleSel.addEventListener('change', function () {
      var o = roleSel.options[roleSel.selectedIndex];
      var rid = o && o.getAttribute('data-role-id') ? o.getAttribute('data-role-id') : '';
      if (roleId) roleId.value = rid || '';
      if (!userSel) return;
      if (!rid) { userSel.innerHTML = '<option value="0">— Select a role first —</option>'; return; }
      var usersUrl = roleSel.getAttribute('data-users-url');
      if (!usersUrl) return;
      userSel.innerHTML = '<option value="0">Loading…</option>';
      var u = usersUrl + (usersUrl.indexOf('?') >= 0 ? '&' : '?') + 'role_id=' + encodeURIComponent(rid);
      fetch(u, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          var users = (data && data.users) ? data.users : [];
          var html = '<option value="0">— Select person —</option>';
          users.forEach(function (x) { html += '<option value="' + x.id + '">' + (x.name || ('#' + x.id)) + '</option>'; });
          if (!users.length) html = '<option value="0">— Vacant role —</option>';
          userSel.innerHTML = html;
        })
        .catch(function () { userSel.innerHTML = '<option value="0">— Error —</option>'; });
    });
  }

  function bindRoleSelect(root) {
    root = root || document;
    var roleSel = qs('#hr-role-select', root) || qs('select.hr-role-select', root);
    var roleId = qs('#hr-owner-role-id', root);
    var vacantHint = qs('#hr-vacant-hint', root);
    var userSel = qs('#form-assignee_id', root) || qs('.hr-user-select', root);
    if (!roleSel || roleSel._reqBound) return;
    roleSel._reqBound = true;

    function loadUsers() {
      var o = roleSel.options[roleSel.selectedIndex];
      var rid = o && o.getAttribute('data-role-id') ? o.getAttribute('data-role-id') : '';
      if (roleId) roleId.value = rid || '';
      if (vacantHint) {
        vacantHint.style.display = o && o.getAttribute('data-vacant') === '1' ? 'block' : 'none';
      }
      if (!userSel) return;
      if (!rid) {
        userSel.innerHTML = '<option value="0">— Select a role first —</option>';
        return;
      }
      var usersUrl = roleSel.getAttribute('data-users-url');
      if (!usersUrl) {
        userSel.innerHTML = '<option value="0">— No users URL —</option>';
        return;
      }
      userSel.innerHTML = '<option value="0">Loading…</option>';
      var u = usersUrl + (usersUrl.indexOf('?') >= 0 ? '&' : '?') + 'role_id=' + encodeURIComponent(rid);
      fetch(u, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          var users = (data && data.users) ? data.users : [];
          var html = '<option value="0">— Select person —</option>';
          users.forEach(function (x) {
            html += '<option value="' + x.id + '">' + (x.name || ('#' + x.id)) + '</option>';
          });
          if (!users.length) html = '<option value="0">— Vacant role —</option>';
          userSel.innerHTML = html;
        })
        .catch(function () {
          userSel.innerHTML = '<option value="0">— Error loading users —</option>';
        });
    }

    roleSel.addEventListener('change', loadUsers);
    if (window.HR && window.HR.initRoleUserCascade) {
      try { window.HR.initRoleUserCascade(root); } catch (e) {}
    }
  }

  function initRequestForm(root) {
    root = root || document;
    bindRoleSelect(root);
    bindForwardRoleSelect(root);
    recalcImpact(root);
  }

  // Event delegation – works for content injected into modals
  document.addEventListener('change', function (e) {
    var t = e.target;
    if (!t) return;
    if (t.classList && t.classList.contains('req-impact-select')) {
      recalcImpact(t.closest('.req-form-modal') || t.closest('form') || document);
    }
  });

  // After Kanboard AJAX modal loads HTML
  function onDomChanged() {
    if (qs('#req-create-form') || qs('.req-form-modal') || qs('.req-type-picker')) {
      initRequestForm(document);
    }
  }

  if (window.jQuery) {
    jQuery(document).on('ajaxComplete', function () {
      setTimeout(onDomChanged, 50);
    });
  }

  // MutationObserver for modal content
  if (window.MutationObserver) {
    var obs = new MutationObserver(function (muts) {
      for (var i = 0; i < muts.length; i++) {
        if (muts[i].addedNodes && muts[i].addedNodes.length) {
          setTimeout(onDomChanged, 30);
          break;
        }
      }
    });
    if (document.body) {
      obs.observe(document.body, { childList: true, subtree: true });
    } else {
      document.addEventListener('DOMContentLoaded', function () {
        obs.observe(document.body, { childList: true, subtree: true });
      });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    initRequestForm(document);
  });
  // late boot
  setTimeout(onDomChanged, 400);
})();

document.addEventListener('DOMContentLoaded', function () { if (typeof bindForwardRoleSelect==='function') bindForwardRoleSelect(document); });
setTimeout(function(){ if (typeof bindForwardRoleSelect==='function') bindForwardRoleSelect(document); }, 300);
