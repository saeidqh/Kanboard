(function () {
    'use strict';

    var LABEL_MAP = {
        1: 'Document number',
        2: 'Reference',
        3: 'Letter number',
        4: 'MOM number',
        5: 'Department'
    };

    var boundForms = new WeakSet();
    var momFetchToken = 0;
    var projectLoadedFor = null;
    var bindScheduled = false;

    function getForm() {
        var box = document.querySelector('.task-form-container');
        return box ? box.closest('form') : document.querySelector('form[action*="TaskCreation"], form[action*="TaskModification"]');
    }
    function getCategory() {
        return document.getElementById('form-category_id') || document.querySelector('select[name="category_id"]');
    }
    function getReference() {
        var sel = document.querySelector('select[name="reference"]');
        if (sel && sel.offsetParent !== null) return sel;
        return document.getElementById('form-reference') || document.querySelector('input[name="reference"]');
    }
    function getDoD() {
        return document.getElementById('form-definition_of_done') || document.querySelector('textarea[name="definition_of_done"]');
    }
    function getProjectSelect() {
        return document.getElementById('form-project_id') || document.querySelector('select[name="project_id"][data-ahvaz-project-select]');
    }

    function ensureStar(labelEl) {
        if (!labelEl || labelEl.querySelector('.ahvaz-req')) return;
        var star = document.createElement('span');
        star.className = 'ahvaz-req';
        star.style.color = '#c00';
        star.textContent = ' *';
        labelEl.appendChild(star);
    }

    function setReferenceLabel(catId) {
        var lab = document.querySelector('label[for="form-reference"]');
        if (!lab) return;
        var name = LABEL_MAP[catId] || 'Reference';
        lab.innerHTML = name + ' <span class="ahvaz-req" style="color:#c00;">*</span>';
    }

    function markRequired() {
        var cat = getCategory();
        var ref = getReference();
        var dod = getDoD();
        var proj = getProjectSelect();
        if (proj) {
            proj.setAttribute('required', 'required');
            ensureStar(document.querySelector('label[for="form-project_id"]'));
        }
        if (cat) {
            cat.setAttribute('required', 'required');
            ensureStar(document.querySelector('label[for="form-category_id"]'));
        }
        if (ref) {
            ref.setAttribute('required', 'required');
            setReferenceLabel(parseInt(cat && cat.value, 10) || 0);
        }
        if (dod) dod.setAttribute('required', 'required');
    }

    function showError(el, msg) {
        if (!el) return;
        el.style.borderColor = '#c00';
        var id = 'ahvaz-err-' + (el.name || el.id || 'x');
        var old = document.getElementById(id);
        if (old && old.parentNode) old.parentNode.removeChild(old);
        var p = document.createElement('p');
        p.id = id;
        p.style.color = '#c00';
        p.style.margin = '4px 0 0';
        p.style.fontSize = '12px';
        p.textContent = msg;
        if (el.parentNode) el.parentNode.insertBefore(p, el.nextSibling);
    }

    function clearErrors() {
        var nodes = document.querySelectorAll('[id^="ahvaz-err-"]');
        for (var i = 0; i < nodes.length; i++) {
            if (nodes[i].parentNode) nodes[i].parentNode.removeChild(nodes[i]);
        }
    }

    function isEmptyCategory(cat) {
        if (!cat) return true;
        var v = cat.value;
        return v === '' || v === '0' || v == null;
    }
    function isEmpty(el) {
        if (!el) return true;
        return String(el.value || '').trim() === '';
    }

    function validateForm(e) {
        clearErrors();
        markRequired();
        var cat = getCategory(), ref = getReference(), dod = getDoD(), proj = getProjectSelect();
        var ok = true;
        if (proj && isEmpty(proj)) {
            showError(proj, 'Project is required.');
            ok = false;
        }
        if (isEmpty(dod)) { showError(dod, 'Definition of Done is required.'); ok = false; }
        if (isEmptyCategory(cat)) { showError(cat, 'Category is required.'); ok = false; }
        if (isEmpty(ref)) {
            var catId = cat ? parseInt(cat.value, 10) || 0 : 0;
            showError(ref, (LABEL_MAP[catId] || 'Reference') + ' is required.');
            ok = false;
        }
        if (!ok) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }
        return true;
    }

    function convertToDepartmentSelect(refInput) {
        if (!refInput || refInput.dataset.ahvazMode === 'select2') return;
        var projectId = (document.getElementById('ahvaz-project-id') || {}).value;
        if (!projectId || typeof jQuery === 'undefined' || !jQuery.fn.select2) return;

        var select = document.createElement('select');
        select.name = 'reference';
        select.id = 'form-reference';
        select.required = true;
        select.style.width = '100%';
        select.dataset.ahvazMode = 'select2';
        var currentVal = refInput.value || '';
        refInput.parentNode.insertBefore(select, refInput);
        refInput.style.display = 'none';
        refInput.removeAttribute('name');
        refInput.dataset.ahvazMode = 'hidden';

        jQuery(select).select2({
            placeholder: 'Select a department...',
            allowClear: true,
            width: '100%',
            ajax: {
                url: '?controller=DepartmentController&action=json&plugin=AhvazTaskFields&project_id=' + projectId,
                dataType: 'json',
                delay: 200,
                processResults: function (d) { return d; },
                cache: true
            },
            minimumInputLength: 0
        });
        jQuery.ajax({
            url: '?controller=DepartmentController&action=json&plugin=AhvazTaskFields&project_id=' + projectId,
            dataType: 'json'
        }).done(function (data) {
            (data.results || []).forEach(function (item) {
                jQuery(select).append(new Option(item.text, item.id, false, String(item.id) === String(currentVal)));
            });
            jQuery(select).trigger('change');
        });
    }

    function convertToNormalInput(refInput) {
        if (!refInput) return;
        var select = document.querySelector('select[name="reference"][data-ahvaz-mode="select2"]');
        if (select) {
            if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
                try { jQuery(select).select2('destroy'); } catch (e) {}
            }
            if (select.parentNode) select.parentNode.removeChild(select);
        }
        refInput.style.display = '';
        refInput.setAttribute('name', 'reference');
        refInput.setAttribute('required', 'required');
        refInput.dataset.ahvazMode = 'text';
    }

    function updateReferenceField() {
        var cat = getCategory();
        var refInput = document.getElementById('form-reference') || document.querySelector('input[name="reference"]');
        if (!cat) return;
        var catId = parseInt(cat.value, 10) || 0;
        setReferenceLabel(catId);
        if (catId === 5) convertToDepartmentSelect(refInput);
        else convertToNormalInput(refInput);
        markRequired();
    }

    function fillSelect(sel, items, keepValue) {
        if (!sel) return;
        var prev = keepValue || sel.value;
        var html = '';
        (items || []).forEach(function (it) {
            html += '<option value="' + it.id + '">' + (it.title || ('#' + it.id)) + '</option>';
        });
        sel.innerHTML = html;
        if (prev) {
            for (var i = 0; i < sel.options.length; i++) {
                if (String(sel.options[i].value) === String(prev)) {
                    sel.selectedIndex = i;
                    break;
                }
            }
        }
    }

    function onProjectChange() {
        var proj = getProjectSelect();
        if (!proj || !proj.value) return;
        var url = (proj.getAttribute('data-meta-url') || '').replace(/&amp;/g, '&');
        if (!url) {
            url = '?controller=FormFieldController&action=projectFormMeta&plugin=AhvazTaskFields';
        }
        url += (url.indexOf('?') >= 0 ? '&' : '?') + 'project_id=' + encodeURIComponent(proj.value);
        var hid = document.getElementById('ahvaz-project-id');
        if (hid) hid.value = proj.value;

        fetch(url, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                fillSelect(document.getElementById('form-column_id') || document.querySelector('select[name="column_id"]'), data.columns || []);
                fillSelect(document.getElementById('form-category_id') || document.querySelector('select[name="category_id"]'), data.categories || []);
                fillSelect(document.getElementById('form-swimlane_id') || document.querySelector('select[name="swimlane_id"]'), data.swimlanes || []);
                updateReferenceField();
                // Only expand MOM list if MOM is currently selected — do not wipe person UI otherwise
                if (isMomCategorySelected()) {
                    maybeExpandMomAssignees(false);
                }
            })
            .catch(function () {});
    }

    function isMomCategorySelected() {
        var cat = getCategory();
        if (!cat) return false;
        var opt = cat.options[cat.selectedIndex];
        if (!opt) return false;
        var label = (opt.textContent || opt.innerText || '').trim().toUpperCase();
        return label === 'MOM' || label.indexOf('MOM') === 0;
    }

    /**
     * Expand assignees for MOM (include level-2 managers).
     * @param {boolean} forceRebuild - only true when category just changed to MOM
     */
    function maybeExpandMomAssignees(forceRebuild) {
        var box = document.querySelector('[data-hr-person-first="task"]');
        if (!box || !window.HR) return;

        var acting = document.getElementById('hr-acting-as');
        var actingKey = acting ? (acting.value || '') : '';
        if (!actingKey) {
            var hid = document.querySelector('input#hr-acting-as');
            if (hid) actingKey = hid.value || '';
        }
        if (!actingKey) return;

        // Avoid concurrent / repeated rebuilds while user is typing/selecting
        if (box.dataset.ahvazMomBusy === '1') return;
        if (!forceRebuild && box.dataset.ahvazMomLoaded === '1' && isMomCategorySelected()) {
            return;
        }

        box.dataset.ahvazMomBusy = '1';
        var token = ++momFetchToken;

        var base = '?controller=HierarchicalRoleController&action=assignableTargets&plugin=HierarchicalRoles';
        var url = base + '&acting=' + encodeURIComponent(actingKey);
        if (isMomCategorySelected()) {
            url += '&include_level2=1';
        }
        url += '&_=' + Date.now();

        fetch(url, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (token !== momFetchToken) return; // stale response
                var targets = (data && data.targets) ? data.targets : [];
                targets = targets.map(function (t) {
                    var users = t.users || [];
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

                // Preserve current person/role selection if possible
                var personSel = box.querySelector('select.hr-person-select');
                var roleSel = box.querySelector('select.hr-role-select, select.hr-task-role-select');
                var keepPerson = personSel ? personSel.value : '';
                var keepRole = roleSel ? roleSel.value : '';

                box.setAttribute('data-hr-targets', JSON.stringify(targets));
                if (forceRebuild) {
                    box._hrPersonBound = false;
                    if (window.HR.bindPersonFirstCascade) {
                        window.HR.bindPersonFirstCascade(box.parentNode || document);
                    }
                    // Restore selection after rebuild
                    personSel = box.querySelector('select.hr-person-select');
                    roleSel = box.querySelector('select.hr-role-select, select.hr-task-role-select');
                    if (personSel && keepPerson) {
                        personSel.value = keepPerson;
                        try {
                            personSel.dispatchEvent(new Event('change', { bubbles: true }));
                        } catch (e) {}
                    }
                    if (roleSel && keepRole) {
                        roleSel.value = keepRole;
                    }
                }
                if (isMomCategorySelected()) {
                    box.dataset.ahvazMomLoaded = '1';
                } else {
                    box.dataset.ahvazMomLoaded = '0';
                }
                box.dataset.ahvazMomBusy = '0';
            })
            .catch(function () {
                box.dataset.ahvazMomBusy = '0';
            });
    }

    function applyProjectItems(proj, items, selected) {
        if (!proj || !items || !items.length) return false;
        var html = '<option value="">— Select project —</option>';
        items.forEach(function (p) {
            var sel = String(selected) === String(p.id) ? ' selected' : '';
            html += '<option value="' + p.id + '"' + sel + '>' + (p.name || ('#' + p.id)) + '</option>';
        });
        proj.innerHTML = html;
        if (selected) proj.value = String(selected);
        return true;
    }

    function loadProjectDropdown() {
        var proj = getProjectSelect();
        if (!proj) return;

        // Already has real options — do not wipe
        if (proj.options && proj.options.length > 1) {
            projectLoadedFor = proj;
            return;
        }
        if (projectLoadedFor === proj && proj.dataset.ahvazProjFilled === '1') return;

        var selected = proj.getAttribute('data-selected') || proj.value || '';

        // 1) Embedded JSON (no network)
        var emb = document.getElementById('ahvaz-projects-json');
        if (emb) {
            try {
                var embedded = JSON.parse(emb.textContent || '[]');
                if (embedded && embedded.length) {
                    applyProjectItems(proj, embedded, selected);
                    proj.dataset.ahvazProjFilled = '1';
                    projectLoadedFor = proj;
                    return;
                }
            } catch (e) {}
        }

        if (proj.dataset.ahvazLoading === '1') return;
        proj.dataset.ahvazLoading = '1';

        var url = (proj.getAttribute('data-list-url') || '').replace(/&amp;/g, '&');
        if (!url) {
            url = '?controller=FormFieldController&action=projectList&plugin=AhvazTaskFields';
        }
        fetch(url + (url.indexOf('?') >= 0 ? '&' : '?') + '_=' + Date.now(), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function (data) {
                var items = (data && data.projects) ? data.projects : [];
                applyProjectItems(proj, items, selected);
                proj.dataset.ahvazProjFilled = '1';
                projectLoadedFor = proj;
                proj.dataset.ahvazLoading = '0';
            })
            .catch(function () {
                proj.dataset.ahvazLoading = '0';
            });
    }

    function bindForm() {
        var form = getForm();
        if (!form) return;

        // Bind submit only once per form element
        if (!boundForms.has(form)) {
            boundForms.add(form);
            form.addEventListener('submit', validateForm, true);
        }

        var cat = getCategory();
        if (cat && cat.dataset.ahvazCat !== '1') {
            cat.dataset.ahvazCat = '1';
            cat.addEventListener('change', function () {
                updateReferenceField();
                // Force rebuild only when switching category (MOM on/off)
                var box = document.querySelector('[data-hr-person-first="task"]');
                if (box) box.dataset.ahvazMomLoaded = '0';
                maybeExpandMomAssignees(true);
            });
        }

        var proj = getProjectSelect();
        if (proj && proj.dataset.ahvazProj !== '1') {
            proj.dataset.ahvazProj = '1';
            proj.addEventListener('change', onProjectChange);
        }

        markRequired();
        updateReferenceField();
        loadProjectDropdown();
    }

    /** Schedule a single bind shortly after modal content appears (no loops). */
    function scheduleBind() {
        if (bindScheduled) return;
        bindScheduled = true;
        setTimeout(function () {
            bindScheduled = false;
            bindForm();
        }, 100);
    }

    function observeModalOnce() {
        var modal = document.getElementById('modal-content') || document.getElementById('modal-box');
        if (!modal || modal.dataset.ahvazObserved === '1') return;
        modal.dataset.ahvazObserved = '1';

        var timer = null;
        var observer = new MutationObserver(function () {
            if (timer) clearTimeout(timer);
            timer = setTimeout(function () {
                if (getForm() || getProjectSelect()) {
                    bindForm();
                }
            }, 120);
        });
        try {
            observer.observe(modal, { childList: true, subtree: true });
        } catch (e) {}
    }

    function boot() {
        observeModalOnce();
        bindForm();

        // Only react to clicks that open create-task modal — not every click on the page
        document.addEventListener('click', function (ev) {
            var t = ev.target;
            while (t && t !== document) {
                if (t.tagName === 'A' || t.tagName === 'BUTTON' || (t.getAttribute && t.getAttribute('href'))) {
                    var href = (t.getAttribute && t.getAttribute('href')) || '';
                    var cls = (t.className || '') + '';
                    if (href.indexOf('TaskCreation') >= 0 ||
                        href.indexOf('taskcreation') >= 0 ||
                        cls.indexOf('js-modal') >= 0 ||
                        cls.indexOf('add-task') >= 0) {
                        scheduleBind();
                        setTimeout(bindForm, 400);
                        return;
                    }
                }
                t = t.parentNode;
            }
        }, true);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
