/**
 * HierarchicalRoles – Person-first cascade (Person → Role)
 * Applies to: Task assign, Task forward, Request assign, Request forward
 */
(function () {
  'use strict';

  function fixUrl(url) {
    return (url || '').replace(/&amp;/g, '&');
  }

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

  /* ---------- Person → Role cascade ---------- */

  function parseTargets(el) {
    if (!el) return [];
    var raw = el.getAttribute('data-hr-targets');
    if (!raw) return [];
    try {
      var data = JSON.parse(raw);
      return Array.isArray(data) ? data : [];
    } catch (e) {
      return [];
    }
  }

  // Only single-task Edit embeds the persisted person/role pair. It is a
  // display fallback, not an additional server-side assignment permission.
  function readCurrentAssignment(box) {
    var raw = box.getAttribute('data-hr-current-assignment');
    if (!raw || box.getAttribute('data-hr-person-first') !== 'task') return null;
    try {
      var current = JSON.parse(raw);
      return current && current.target ? current : null;
    } catch (e) {
      return null;
    }
  }

  function withCurrentAssignment(targets, current) {
    if (!current) return targets;
    var saved = current.target;
    var included = targets.some(function (t) {
      if (String(t.key) !== String(saved.key)) return false;
      if (current.person_value === '__vacant__') {
        return t.is_vacant || !(t.users && t.users.length);
      }
      return (t.users || []).some(function (u) {
        return String(u.id) === String(current.person_value);
      });
    });
    // Add only the exact persisted pair, never all users in its role.
    return included ? targets : targets.concat([saved]);
  }

  function buildPersonMap(targets) {
    var map = {}; // userId -> {id, name, roles: [target,...]}
    var hasVacant = false;
    (targets || []).forEach(function (t) {
      var users = t.users || [];
      if (!users.length || t.is_vacant) {
        hasVacant = true;
      }
      users.forEach(function (u) {
        var id = String(u.id);
        if (!map[id]) map[id] = { id: u.id, name: u.name || ('#' + u.id), roles: [] };
        map[id].roles.push(t);
      });
    });
    return { people: map, hasVacant: hasVacant };
  }

  function fillPersonSelect(personSel, targets, selectedUserId) {
    var built = buildPersonMap(targets);
    var people = Object.keys(built.people).map(function (k) { return built.people[k]; });
    people.sort(function (a, b) {
      return (a.name || '').localeCompare(b.name || '', undefined, { sensitivity: 'base' });
    });
    var html = '<option value="">— ' + (personSel.getAttribute('data-placeholder') || 'Select person') + ' —</option>';
    people.forEach(function (p) {
      var sel = selectedUserId && String(selectedUserId) === String(p.id) ? ' selected' : '';
      html += '<option value="' + p.id + '"' + sel + '>' + escapeHtml(p.name) + '</option>';
    });
    if (built.hasVacant) {
      html += '<option value="__vacant__">— ' + (personSel.getAttribute('data-vacant-label') || 'Vacant roles (no person)') + ' —</option>';
    }
    if (!people.length && !built.hasVacant) {
      html += '<option value="" disabled>' + (personSel.getAttribute('data-empty') || 'No eligible people') + '</option>';
    }
    personSel.innerHTML = html;
    personSel._hrPersonMap = built.people;
    personSel._hrTargets = targets;
  }

  function fillRoleSelectForPerson(roleSel, personSel, hiddenRole, vacantHint, selectedRoleKey) {
    var uid = personSel.value;
    var targets = personSel._hrTargets || [];
    var html = '<option value="">— ' + (roleSel.getAttribute('data-placeholder') || 'Select role') + ' —</option>';
    var list = [];

    if (uid === '__vacant__') {
      list = targets.filter(function (t) { return t.is_vacant || !(t.users && t.users.length); });
    } else if (uid) {
      var map = personSel._hrPersonMap || {};
      var p = map[String(uid)];
      list = p ? (p.roles || []) : [];
    }

    list.forEach(function (t) {
      var sel = selectedRoleKey && selectedRoleKey === String(t.key) ? ' selected' : '';
      html += '<option value="' + escapeHtml(String(t.key)) + '" data-role-id="' + (t.role_id || '') +
        '" data-project-id="' + (t.project_id || '') + '" data-vacant="' + (t.is_vacant ? '1' : '0') + '"' + sel + '>' +
        escapeHtml(t.label || '') + '</option>';
    });
    if (uid && !list.length) {
      html += '<option value="" disabled>No roles for this person</option>';
    }
    roleSel.innerHTML = html;

    // Reset hidden role + hint
    if (hiddenRole && !selectedRoleKey) hiddenRole.value = '';
    if (vacantHint) vacantHint.style.display = 'none';

    // Auto-select if only one role
    if (list.length === 1) {
      roleSel.selectedIndex = 1;
      roleSel.dispatchEvent(new Event('change', { bubbles: true }));
    } else if (selectedRoleKey) {
      roleSel.dispatchEvent(new Event('change', { bubbles: true }));
    }
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function bindPersonFirstCascade(root) {
    root = root || document;
    var boxes = [];
    if (root.querySelectorAll) {
      root.querySelectorAll('[data-hr-person-first]').forEach(function (el) { boxes.push(el); });
    }
    boxes.forEach(function (box) {
      if (box._hrPersonBound) return;
      box._hrPersonBound = true;

      var personSel = box.querySelector('select.hr-person-select');
      var roleSel = box.querySelector('select.hr-role-select, select.hr-task-role-select');
      var hiddenRole = box.querySelector('input.hr-owner-role-id, input[name="owner_role_id"]') ||
        document.getElementById(box.getAttribute('data-hidden-role') || 'hr-owner-role-id');
      var vacantHint = box.querySelector('.hr-vacant-hint');
      if (!personSel || !roleSel) return;

      var current = readCurrentAssignment(box);
      var targets = withCurrentAssignment(parseTargets(box), current);
      var preUser = personSel.getAttribute('data-selected') || personSel.value || '';
      var preRole = roleSel.getAttribute('data-selected') || '';
      if (current && box._hrEditInitialized && !box._hrResetToCurrent) {
        preUser = personSel.value || current.person_value;
        preRole = roleSel.value || '';
        var built = buildPersonMap(targets);
        if (preUser === '__vacant__' ? !built.hasVacant : !built.people[preUser]) {
          preUser = current.person_value;
          preRole = current.target.key;
        }
        if (preUser === current.person_value) {
          var available = preUser === '__vacant__'
            ? targets.filter(function (t) { return t.is_vacant || !(t.users && t.users.length); })
            : built.people[preUser].roles;
          if (!available.some(function (t) { return String(t.key) === preRole; })) {
            preRole = current.target.key;
          }
        }
      }
      box._hrResetToCurrent = false;

      fillPersonSelect(personSel, targets, preUser);

      // AJAX and the MOM integration can rebuild this same Edit cascade.
      // Retain a single listener pair on its existing select elements.
      if (!current || !box._hrEditInitialized) {
        personSel.addEventListener('change', function () {
          var preferredRole = '';
          if (current && personSel.value === current.person_value) {
            preferredRole = personSel._hrLastPerson === personSel.value && roleSel.value
              ? roleSel.value : current.target.key;
          }
          fillRoleSelectForPerson(roleSel, personSel, hiddenRole, vacantHint, preferredRole);
          if (current) personSel._hrLastPerson = personSel.value;
          // Sync user field name (owner_id / assignee_id / to_user_id)
          if (personSel.value === '__vacant__') {
            // leave actual user select value 0 via hidden sync if needed
            personSel.setAttribute('data-effective-user', '0');
          } else {
            personSel.setAttribute('data-effective-user', personSel.value || '0');
          }
          syncUserFields(box, personSel);
        });

        roleSel.addEventListener('change', function () {
          var opt = roleSel.options[roleSel.selectedIndex];
          var rid = opt ? opt.getAttribute('data-role-id') : '';
          if (hiddenRole) hiddenRole.value = rid || '';
          if (vacantHint) {
            vacantHint.style.display = (opt && opt.getAttribute('data-vacant') === '1') ? 'block' : 'none';
          }
          // Also set owner_role_key if present as name on roleSel
          syncUserFields(box, personSel);
        });
      }

      if (preUser) {
        personSel.value = preUser;
        if (current) {
          personSel._hrLastPerson = personSel.value;
          personSel.setAttribute('data-effective-user', personSel.value === '__vacant__' ? '0' : (personSel.value || '0'));
        }
        fillRoleSelectForPerson(roleSel, personSel, hiddenRole, vacantHint, preRole);
        syncUserFields(box, personSel);
      }
      if (current) box._hrEditInitialized = true;
    });
  }

  function syncUserFields(box, personSel) {
    var effective = personSel.getAttribute('data-effective-user') || personSel.value || '0';
    if (effective === '__vacant__') effective = '0';
    // Common user field names inside same form/box
    var form = box.closest('form') || box;
    ['owner_id', 'assignee_id', 'to_user_id'].forEach(function (name) {
      var el = form.querySelector('input[name="' + name + '"], select[name="' + name + '"]');
      if (!el) return;
      if (el.tagName === 'SELECT') {
        // if it's the person select itself, skip
        if (el === personSel) return;
        // ensure option exists
        var found = false;
        for (var i = 0; i < el.options.length; i++) {
          if (el.options[i].value === String(effective)) { found = true; break; }
        }
        if (!found && effective !== '0') {
          var o = document.createElement('option');
          o.value = effective;
          o.textContent = effective;
          el.appendChild(o);
        }
        el.value = effective;
      } else {
        el.value = effective;
      }
    });
  }

  /**
   * When "Create as role" changes, reload targets via AJAX then rebuild person-first UI.
   */
  function loadTargetsForActing(actingKey, url, box) {
    if (!box) return;
    var personSel = box.querySelector('select.hr-person-select');
    var roleSel = box.querySelector('select.hr-role-select, select.hr-task-role-select');
    var hidden = box.querySelector('input.hr-owner-role-id, input[name="owner_role_id"]');
    var current = readCurrentAssignment(box);
    var requestId;
    if (current) {
      // Do not blank or silently unassign the persisted owner during a reload.
      requestId = (box._hrEditTargetRequest || 0) + 1;
      box._hrEditTargetRequest = requestId;
      box.setAttribute('data-hr-targets', '[]');
      box._hrResetToCurrent = true;
      box._hrPersonBound = false;
      bindPersonFirstCascade(box.parentNode || document);
    } else {
      if (personSel) personSel.innerHTML = '<option value="">Loading…</option>';
      if (roleSel) roleSel.innerHTML = '<option value="">— Select role —</option>';
      if (hidden) hidden.value = '';
    }
    url = fixUrl(url);
    if (!actingKey || !url) {
      if (!current && personSel) personSel.innerHTML = '<option value="">— Select person —</option>';
      return;
    }
    var full = url + (url.indexOf('?') >= 0 ? '&' : '?') + 'acting=' + encodeURIComponent(actingKey) + '&_=' + Date.now();
    fetch(full, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (current && requestId !== box._hrEditTargetRequest) return;
        var targets = (data && data.targets) ? data.targets : [];
        // normalize users shape: [{id,name}] already from API after patch
        targets = targets.map(function (t) {
          var users = t.users || [];
          // if users is object map, convert
          if (!Array.isArray(users) && typeof users === 'object') {
            users = Object.keys(users).map(function (id) {
              return { id: parseInt(id, 10), name: users[id] };
            });
          }
          return {
            key: t.key,
            label: t.label,
            role_id: t.role_id,
            project_id: t.project_id,
            is_vacant: !!t.is_vacant,
            users: users
          };
        });
        box.setAttribute('data-hr-targets', JSON.stringify(targets));
        box._hrPersonBound = false;
        bindPersonFirstCascade(box.parentNode || document);
      })
      .catch(function () {
        if (!current && personSel) personSel.innerHTML = '<option value="">— Error —</option>';
      });
  }

  function bindActingAs(root) {
    root = root || document;
    var acting = document.getElementById('hr-acting-as') || (root.querySelector && root.querySelector('select.hr-acting-as'));
    var box = root.querySelector('[data-hr-person-first="task"]') || document.querySelector('[data-hr-person-first="task"]');
    if (!acting || !box || acting._hrActingBound) return;
    acting._hrActingBound = true;
    var url = fixUrl(acting.getAttribute('data-assignable-url') || '');
    if (acting.tagName === 'SELECT') {
      acting.addEventListener('change', function () { loadTargetsForActing(acting.value || '', url, box); });
    } else {
      loadTargetsForActing(acting.value || '', url, box);
    }
  }


  // Ensure __vacant__ is never submitted as user id
  function sanitizeVacantOnSubmit(root) {
    root = root || document;
    var forms = root.querySelectorAll ? root.querySelectorAll('form') : [];
    forms.forEach(function (form) {
      if (form._hrVacantSubmitBound) return;
      form._hrVacantSubmitBound = true;
      form.addEventListener('submit', function () {
        form.querySelectorAll('select.hr-person-select').forEach(function (sel) {
          if (sel.value === '__vacant__') {
            sel.value = '0';
            // ensure option 0 exists
            var has0 = false;
            for (var i = 0; i < sel.options.length; i++) {
              if (sel.options[i].value === '0') { has0 = true; break; }
            }
            if (!has0) {
              var o = document.createElement('option');
              o.value = '0';
              o.textContent = '—';
              sel.appendChild(o);
              sel.value = '0';
            }
          }
        });
      });
    });
  }

  window.HR = window.HR || {};
  window.HR.initRoleUserCascade = function (root) {
    bindPersonFirstCascade(root || document);
  };
  window.HR.bindPersonFirstCascade = bindPersonFirstCascade;

  function boot() {
    placeForceSwitcher();
    bindContextSelect(document.getElementById('hr-context-select'));
    bindContextSelect(document.getElementById('hr-context-select-force'));
    bindPersonFirstCascade(document);
    bindActingAs(document);
    sanitizeVacantOnSubmit(document);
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
