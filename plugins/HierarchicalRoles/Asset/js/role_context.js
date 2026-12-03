/**
 * HierarchicalRoles v4 – Role Context + Cascading Role→User
 * External file only (CSP-safe, no inline scripts)
 */
(function () {
  'use strict';

  function qs(sel, ctx) { return (ctx || document).querySelector(sel); }
  function qsa(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

  function initContextSwitcher() {
    var sel = qs('#hr-context-select');
    if (!sel) return;
    sel.addEventListener('change', function () {
      var form = qs('#hr-context-form');
      var hidden = qs('#hr-context-value');
      if (hidden) hidden.value = sel.value;
      if (form) form.submit();
    });
  }

  function syncRoleMeta(roleSelect) {
    var opt = roleSelect.options[roleSelect.selectedIndex];
    var row = roleSelect.closest('.hr-role-user-row') || roleSelect.parentElement;
    var roleIdInput = qs('#hr-owner-role-id', row) || qs('#hr-owner-role-id');
    var hint = qs('#hr-vacant-hint', row) || qs('.hr-vacant-hint', row);
    if (roleIdInput) {
      roleIdInput.value = (opt && opt.getAttribute('data-role-id')) ? opt.getAttribute('data-role-id') : '';
    }
    if (hint) {
      var vacant = opt && opt.getAttribute('data-vacant') === '1';
      hint.style.display = vacant ? 'block' : 'none';
    }
  }

  function loadUsersForSelect(roleSelect) {
    var userSelectId = roleSelect.getAttribute('data-user-select');
    var userSelect = userSelectId ? qs('#' + userSelectId) : null;
    if (!userSelect) {
      var row = roleSelect.closest('.hr-role-user-row');
      if (row) userSelect = qs('.hr-user-select', row);
    }
    if (!userSelect) return;

    syncRoleMeta(roleSelect);

    var key = roleSelect.value;
    if (!key) {
      userSelect.innerHTML = '<option value="">—</option>';
      userSelect.disabled = true;
      return;
    }

    var roleId = key.indexOf(':') >= 0 ? key.split(':')[1] : key;
    var endpoint = roleSelect.getAttribute('data-users-url') || '';
    if (!endpoint) {
      endpoint = '?controller=HierarchicalRoleController&action=usersInRole&plugin=HierarchicalRoles';
    }

    userSelect.disabled = true;
    userSelect.innerHTML = '<option value="">...</option>';

    var url = endpoint + (endpoint.indexOf('?') >= 0 ? '&' : '?') + 'role_id=' + encodeURIComponent(roleId);
    // CSRF token if present
    var csrf = qs('input[name=csrf_token]');
    if (csrf && csrf.value) {
      url += '&csrf_token=' + encodeURIComponent(csrf.value);
    }

    fetch(url, {
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        userSelect.innerHTML = '';
        if (!data || !data.users || data.users.length === 0) {
          var opt = document.createElement('option');
          opt.value = '0';
          opt.textContent = (data && data.vacant) ? '(vacant role – assign to role)' : '(no users)';
          userSelect.appendChild(opt);
        } else {
          var empty = document.createElement('option');
          empty.value = '';
          empty.textContent = '— Select person —';
          userSelect.appendChild(empty);
          data.users.forEach(function (u) {
            var o = document.createElement('option');
            o.value = u.id;
            o.textContent = u.name;
            userSelect.appendChild(o);
          });
        }
        userSelect.disabled = false;
      })
      .catch(function (err) {
        userSelect.innerHTML = '<option value="">Error loading users</option>';
        userSelect.disabled = false;
        if (window.console) console.warn('HR usersInRole error', err);
      });
  }

  function initRoleUserCascade(root) {
    root = root || document;
    qsa('.hr-role-select', root).forEach(function (roleSelect) {
      if (roleSelect._hrBound) return;
      roleSelect._hrBound = true;
      roleSelect.addEventListener('change', function () {
        loadUsersForSelect(roleSelect);
      });
      if (roleSelect.value) loadUsersForSelect(roleSelect);
    });
  }

  function boot() {
    initContextSwitcher();
    initRoleUserCascade(document);
    hideDefaultAssigneeFields();
    syncTaskRoleId();
    var rs = document.getElementById('hr-task-role-select');
    if (rs && !rs._hrRoleIdBound) {
      rs._hrRoleIdBound = true;
      rs.addEventListener('change', syncTaskRoleId);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }

  // Re-init when Kanboard opens a modal (AJAX)
  document.addEventListener('click', function () {
    setTimeout(function () { initRoleUserCascade(document); }, 300);
  });


  function hideDefaultAssigneeFields() {
    var our = document.getElementById('form-owner_id');
    if (!our || !our.classList.contains('hr-user-select')) return;
    var selects = document.querySelectorAll('select[name="owner_id"]');
    for (var i = 0; i < selects.length; i++) {
      if (selects[i] === our) continue;
      var wrap = selects[i].closest('.form-group') || selects[i].parentElement;
      if (wrap) wrap.style.display = 'none';
      selects[i].removeAttribute('name');
      selects[i].disabled = true;
    }
  }

  function syncTaskRoleId() {
    var roleSel = document.getElementById('hr-task-role-select');
    var roleIdInput = document.getElementById('hr-owner-role-id');
    var hint = document.getElementById('hr-vacant-hint');
    if (!roleSel || !roleIdInput) return;
    var opt = roleSel.options[roleSel.selectedIndex];
    roleIdInput.value = (opt && opt.getAttribute('data-role-id')) ? opt.getAttribute('data-role-id') : '';
    if (hint) {
      hint.style.display = (opt && opt.getAttribute('data-vacant') === '1') ? 'block' : 'none';
    }
  }

  window.HR = window.HR || {};
  window.HR.initRoleUserCascade = initRoleUserCascade;
  window.HR.loadUsersForSelect = loadUsersForSelect;
})();
