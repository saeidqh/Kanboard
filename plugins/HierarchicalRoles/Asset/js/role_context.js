/**
 * HierarchicalRoles – CSP-safe (no inline handlers)
 */
(function () {
  'use strict';

  function bindContextSelect(sel) {
    if (!sel || sel._hrCtxBound) return;
    sel._hrCtxBound = true;
    sel.addEventListener('change', function () {
      var form = sel.form || document.getElementById('hr-context-form') || document.getElementById('hr-context-form-force');
      if (form) form.submit();
    });
  }

  function placeForceSwitcher() {
    var src = document.getElementById('hr-context-force-src');
    if (!src) return;
    if (document.getElementById('hr-header-context')) {
      src.parentNode && src.parentNode.removeChild(src);
      return;
    }
    var box = document.querySelector('header .board-selector-container');
    if (!box) {
      var header = document.querySelector('header');
      if (!header) return;
      box = document.createElement('div');
      box.className = 'board-selector-container';
      var menus = header.querySelector('.menus-container');
      if (menus) header.insertBefore(box, menus);
      else header.appendChild(box);
    }
    box.innerHTML = '';
    while (src.firstChild) box.appendChild(src.firstChild);
    if (src.parentNode) src.parentNode.removeChild(src);
    var forceSel = document.getElementById('hr-context-select-force');
    if (forceSel) {
      forceSel.id = 'hr-context-select';
      bindContextSelect(forceSel);
    }
  }

  function loadTargetsForActing(actingKey, url, roleSel) {
    if (!roleSel) return;
    roleSel.innerHTML = '<option value="">Loading…</option>';
    var userSel = document.getElementById('form-owner_id');
    if (userSel) userSel.innerHTML = '<option value="0">— Select a role first —</option>';
    var hidden = document.getElementById('hr-owner-role-id');
    if (hidden) hidden.value = '';
    if (!actingKey || !url) {
      roleSel.innerHTML = '<option value="">— Select role —</option>';
      return;
    }
    var full = url + (url.indexOf('?') >= 0 ? '&' : '?') + 'acting=' + encodeURIComponent(actingKey) + '&_=' + Date.now();
    fetch(full, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var targets = (data && data.targets) ? data.targets : [];
        var html = '<option value="">— Select role —</option>';
        for (var i = 0; i < targets.length; i++) {
          var t = targets[i];
          html += '<option value="' + (t.key || '') + '" data-role-id="' + (t.role_id || '') +
            '" data-project-id="' + (t.project_id || '') + '" data-vacant="' + (t.is_vacant ? '1' : '0') + '">' +
            (t.label || '') + '</option>';
        }
        if (!targets.length) html += '<option value="" disabled>No subordinate roles</option>';
        roleSel.innerHTML = html;
      })
      .catch(function () {
        roleSel.innerHTML = '<option value="">— Error —</option>';
      });
  }

  function bindActingAs(root) {
    root = root || document;
    var acting = document.getElementById('hr-acting-as') || (root.querySelector && root.querySelector('select.hr-acting-as'));
    var roleSel = document.getElementById('hr-task-role-select');
    if (!acting || !roleSel || acting._hrActingBound) return;
    acting._hrActingBound = true;
    var url = acting.getAttribute('data-assignable-url') || '';
    if (acting.tagName === 'SELECT') {
      acting.addEventListener('change', function () { loadTargetsForActing(acting.value || '', url, roleSel); });
    } else {
      loadTargetsForActing(acting.value || '', url, roleSel);
    }
  }

  function bindOneRoleCascade(roleSel) {
    if (!roleSel || roleSel._hrCascadeBound) return;
    roleSel._hrCascadeBound = true;
    roleSel.addEventListener('change', function () {
      var opt = roleSel.options[roleSel.selectedIndex];
      var rid = opt ? opt.getAttribute('data-role-id') : '';
      var root = roleSel.closest('form') || roleSel.closest('.req-form-modal') || document;
      var hidden = root.querySelector('#hr-owner-role-id') || document.getElementById('hr-owner-role-id');
      if (hidden) hidden.value = rid || '';
      var vacantHint = root.querySelector('#hr-vacant-hint') || document.getElementById('hr-vacant-hint');
      if (vacantHint) {
        vacantHint.style.display = (opt && opt.getAttribute('data-vacant') === '1') ? 'block' : 'none';
      }
      var usersUrl = roleSel.getAttribute('data-users-url');
      var userSelId = roleSel.getAttribute('data-user-select') || 'form-owner_id';
      var userSel = document.getElementById(userSelId) || root.querySelector('#' + userSelId);
      if (!usersUrl || !userSel) return;
      userSel.innerHTML = '<option value="0">Loading…</option>';
      if (!rid) {
        userSel.innerHTML = '<option value="0">— Select a role first —</option>';
        return;
      }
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
        .catch(function () { userSel.innerHTML = '<option value="0">— Error —</option>'; });
    });
  }

  function bindRoleCascade(root) {
    root = root || document;
    var sels = [];
    ['hr-task-role-select', 'hr-role-select'].forEach(function (id) {
      var el = document.getElementById(id);
      if (el) sels.push(el);
    });
    if (root.querySelectorAll) {
      root.querySelectorAll('select.hr-role-select, select.hr-task-role-select').forEach(function (el) {
        if (sels.indexOf(el) < 0) sels.push(el);
      });
    }
    sels.forEach(bindOneRoleCascade);
  }

  window.HR = window.HR || {};
  window.HR.initRoleUserCascade = function (root) {
    bindRoleCascade(root || document);
  };

  function boot() {
    placeForceSwitcher();
    bindContextSelect(document.getElementById('hr-context-select'));
    bindContextSelect(document.getElementById('hr-context-select-force'));
    bindActingAs(document);
    bindRoleCascade();
  }

  if (window.jQuery) {
    jQuery(document).on('ajaxComplete', function () { setTimeout(boot, 40); });
  }
  document.addEventListener('DOMContentLoaded', boot);
  setTimeout(boot, 100);
  setTimeout(boot, 500);
  if (window.MutationObserver) {
    document.addEventListener('DOMContentLoaded', function () {
      new MutationObserver(function () { setTimeout(boot, 40); }).observe(document.body, { childList: true, subtree: true });
    });
  }
})();
