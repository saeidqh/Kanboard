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
        !a.classList.contains('req-edit-open') &&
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
    var form = qs('#req-edit-form, #req-create-form', root) || qs('.req-form-modal', root) || root;
    var selects = qsa('.req-impact-select', form);
    if (!selects.length) return;
    var editToggle = qs('input[name="update_impact"]', form);
    if (editToggle && !editToggle.checked) return;

    var total = 0;
    selects.forEach(function (sel) {
      var weight = parseFloat(sel.getAttribute('data-weight') || '0') || 0;
      var opt = sel.options[sel.selectedIndex];
      var dimEl = sel.parentNode ? sel.parentNode.querySelector('.req-dim-score') : null;

      if (!opt || !opt.value) {
        if (dimEl) {
          if (dimEl.textContent !== '—') dimEl.textContent = '—';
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
        if (dimEl.textContent !== String(part)) dimEl.textContent = part;
        dimEl.classList.add('req-dim-score-on');
      }
    });

    total = Math.round(total * 100) / 100;
    var totalEl = qs('#req-score-total', form) || qs('#req-score-total');
    var badgeEl = qs('#req-score-badge', form) || qs('#req-score-badge');
    var barEl = qs('#req-score-bar-fill', form) || qs('#req-score-bar-fill');
    if (totalEl) {
      if (totalEl.textContent !== String(total)) totalEl.textContent = total;
      totalEl.classList.add('req-score-green');
    }
    if (badgeEl && badgeEl.textContent !== String(total)) badgeEl.textContent = total;
    if (barEl) barEl.style.width = Math.min(100, total) + '%';
  }

  /* ---------- Person → Role (delegates to HierarchicalRoles role_context.js) ---------- */

  function bindForwardRoleSelect(root) {
    if (window.HR && window.HR.bindPersonFirstCascade) {
      try { window.HR.bindPersonFirstCascade(root || document); } catch (e) {}
    }
  }

  function bindRoleSelect(root) {
    if (window.HR && window.HR.bindPersonFirstCascade) {
      try { window.HR.bindPersonFirstCascade(root || document); } catch (e) {}
    }
  }


  /* ---------- Document vs Non-document branch (AJAX modal safe) ---------- */
  function syncDocSubtype(root) {
    root = root || document;
    var form = qs('#req-edit-form, #req-create-form', root) || qs('.req-form-modal', root) || root;
    if (!form || !qs('.req-doc-subtype', form)) return;

    var mode = 'document';
    qsa('.req-doc-subtype', form).forEach(function (r) {
      if (r.checked) mode = r.value;
    });

    var isDoc = (mode === 'document');
    qsa('.req-doc-only', form).forEach(function (sec) {
      sec.style.display = isDoc ? '' : 'none';
      // disable fields so they are not submitted when hidden
      qsa('input, select, textarea', sec).forEach(function (el) {
        el.disabled = !isDoc;
      });
    });

    form.setAttribute('data-doc-subtype', mode);
  }

  function syncEditImpact(root) {
    var form = qs('#req-edit-form', root || document);
    if (!form) return;
    var toggle = qs('input[name="update_impact"]', form);
    if (!toggle) return;
    qsa('.req-impact-select', form).forEach(function (sel) { sel.disabled = !toggle.checked; });
  }

  function syncOptionalRecipient(root) {
    qsa('[data-hr-person-first="request"]', root || document).forEach(function (box) {
      var person = qs('.hr-person-select', box);
      var role = qs('.hr-role-select', box);
      var hidden = qs('input[name="owner_role_id"]', box);
      if (!person || !role || !hidden) return;
      var sending = person.value !== '' && person.value !== '0';
      role.required = sending;
      role.disabled = !sending;
      if (!sending) {
        role.value = '';
        hidden.value = '';
      }
      var required = qs('.req-recipient-required', box);
      if (required) required.hidden = !sending;
      var label = qs('[data-req-send-label]', box.closest('form'));
      if (label) {
        var next = sending ? label.dataset.reqSendLabel : label.dataset.reqKeepLabel;
        if (label.textContent !== next) label.textContent = next;
      }
    });
  }

  function syncCreateDepartments(root) {
    var form = qs('#req-create-form', root || document);
    if (!form) return;
    var project = qs('[name="project_id"]', form);
    var department = qs('select[name="department_id"]', form);
    if (!project || !department) return;
    qsa('option[data-project]', department).forEach(function (option) {
      var eligible = project.value !== '' && option.dataset.project === project.value;
      option.disabled = !eligible;
      option.hidden = !eligible;
      if (!eligible && option.selected) department.value = '';
    });
  }

  function initRequestForm(root) {
    root = root || document;
    bindRoleSelect(root);
    bindForwardRoleSelect(root);
    syncOptionalRecipient(root);
    syncCreateDepartments(root);
    syncEditImpact(root);
    recalcImpact(root);
    syncDocSubtype(root);
  }

  // Event delegation – works for content injected into modals
  document.addEventListener('change', function (e) {
    var t = e.target;
    if (!t) return;
    if (t.matches && t.matches('[data-hr-person-first="request"] .hr-person-select')) {
      syncOptionalRecipient(document);
    }
    if (t.matches && t.matches('#req-create-form [name="project_id"]')) {
      syncCreateDepartments(document);
    }
    if (t.matches && t.matches('#req-edit-form input[name="update_impact"]')) {
      syncEditImpact(document);
      recalcImpact(t.closest('form') || document);
    }
    if (t.classList && t.classList.contains('req-impact-select')) {
      recalcImpact(t.closest('.req-form-modal') || t.closest('form') || document);
    }
    if (t.classList && t.classList.contains('req-doc-subtype')) {
      syncDocSubtype(t.closest('.req-form-modal') || t.closest('form') || document);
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

/* Attachment selection and quick-delete actions (also work in dynamically loaded modals). */
(function () {
  'use strict';
  var states = new WeakMap();

  function render(input, files, removable) {
    var picker = input.closest('.req-file-picker');
    var list = picker.querySelector('.req-selected-files');
    picker.querySelector('input[name="attachment_count"]').value = input.files.length;
    list.textContent = '';
    files.forEach(function (file, index) {
      var li = document.createElement('li');
      var name = document.createElement('span');
      name.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
      li.appendChild(name);
      if (removable) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'req-remove-selected';
        button.dataset.index = String(index);
        button.setAttribute('aria-label', picker.dataset.removeLabel + ': ' + file.name);
        button.title = picker.dataset.removeLabel;
        button.textContent = '×';
        li.appendChild(button);
      }
      list.appendChild(li);
    });
  }

  function setFiles(input, files) {
    try {
      var transfer = new DataTransfer();
      files.forEach(function (file) { transfer.items.add(file); });
      input.files = transfer.files;
      states.set(input, files.slice());
      render(input, files, true);
      return true;
    } catch (error) {
      states.delete(input);
      render(input, Array.from(input.files), false);
      return false;
    }
  }

  document.addEventListener('change', function (event) {
    var input = event.target;
    if (!input.matches || !input.matches('.req-file-picker input[type="file"]')) return;
    var selected = Array.from(input.files);
    var previous = states.get(input) || [];
    // Repeated choices append, including same-named files; each has its own row.
    setFiles(input, previous.concat(selected));
  });

  document.addEventListener('click', function (event) {
    if (!event.target.closest) return;
    var remove = event.target.closest('.req-remove-selected');
    if (remove) {
      var input = remove.closest('.req-file-picker').querySelector('input[type="file"]');
      var files = (states.get(input) || Array.from(input.files)).slice();
      var index = Number(remove.dataset.index);
      if (Number.isInteger(index) && index >= 0 && index < files.length) {
        files.splice(index, 1);
        setFiles(input, files);
      }
      return;
    }

    var link = event.target.closest('a[data-req-confirm]');
    if (!link) return;
    var form = link.closest('.req-confirm-action').querySelector('form');
    if (!form) return; // Normal confirmation page is the non-JS fallback.
    event.preventDefault();
    event.stopPropagation();
    if (window.confirm(link.dataset.reqConfirm)) {
      HTMLFormElement.prototype.submit.call(form);
    }
  }, true);

  document.addEventListener('reset', function (event) {
    if (!event.target.querySelectorAll) return;
    event.target.querySelectorAll('.req-file-picker input[type="file"]').forEach(function (input) {
      states.delete(input);
      setTimeout(function () { render(input, Array.from(input.files), false); }, 0);
    });
  });
})();

/* Save the edit modal using multipart FormData, keeping validation errors and selected files in place. */
(function () {
  'use strict';

  function showErrors(form, errors) {
    var box = form.querySelector('.req-edit-errors');
    if (!box) return;
    box.textContent = '';
    Object.keys(errors || {}).forEach(function (key) {
      var messages = Array.isArray(errors[key]) ? errors[key] : [errors[key]];
      messages.forEach(function (message) {
        var row = document.createElement('div');
        row.textContent = String(message);
        box.appendChild(row);
      });
    });
    box.hidden = !box.childNodes.length;
    if (!box.hidden) {
      box.focus();
      box.scrollIntoView({block: 'nearest'});
    }
  }

  document.addEventListener('click', function (event) {
    var link = event.target.closest && event.target.closest('.req-edit-cancel');
    if (!link || !link.closest('#modal-content')) return;
    if (typeof KB !== 'undefined' && KB.modal && KB.modal.isOpen()) {
      event.preventDefault();
      if (!link.closest('form').dataset.savingNow) KB.modal.close();
    }
  }, true);

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.matches || !form.matches('#req-edit-form') || !form.closest('#modal-content')
        || !window.fetch || !window.FormData) return;
    event.preventDefault();
    if (form.dataset.savingNow) return;
    var button = form.querySelector('button[type="submit"]');
    var label = button && button.querySelector('span');
    var originalLabel = label ? label.textContent : '';
    var data = new FormData(form);
    form.dataset.savingNow = '1';
    if (button) button.disabled = true;
    if (label) label.textContent = form.dataset.saving;
    showErrors(form, {});
    fetch(form.action, {
      method: 'POST', credentials: 'same-origin',
      headers: {'X-Requested-With': 'XMLHttpRequest'},
      body: data
    }).then(function (response) {
      var redirect = response.headers.get('X-Ajax-Redirect');
      if (redirect) {
        if (redirect === 'self') window.location.reload();
        else window.location.assign(redirect);
        return;
      }
      if ((response.headers.get('Content-Type') || '').indexOf('application/json') !== -1) {
        return response.json().then(function (payload) {
          showErrors(form, payload.errors || {general: [form.dataset.saveError]});
        });
      }
      if (response.redirected) {
        window.location.assign(response.url);
        return;
      }
      throw new Error('Unexpected edit response: ' + response.status);
    }).catch(function () {
      showErrors(form, {general: [form.dataset.saveError]});
    }).finally(function () {
      delete form.dataset.savingNow;
      if (button) button.disabled = false;
      if (label) label.textContent = originalLabel;
    });
  }, true);
})();
