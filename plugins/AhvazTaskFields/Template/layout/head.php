<style id="ahvaz-hide-fields">
label[for="form-score"],
#form-score,
input[name="score"] {
    display: none !important;
}
label[for="form-color_id"],
#form-color_id,
select[name="color_id"],
select[name="color_id"] + .select2,
select#form-color_id + span.select2,
select#form-color_id + span.select2-container {
    display: none !important;
}
.ahvaz-err {
    color: #c00 !important;
    font-size: 12px;
    margin: 4px 0 0;
}
input.ahvaz-invalid,
select.ahvaz-invalid,
textarea.ahvaz-invalid {
    border-color: #c00 !important;
    background: #fff5f5 !important;
}
</style>
<script>
(function () {
    'use strict';
    /* Only hide score/color — form logic lives in task_form.js (no duplicate handlers) */
    var last = 0;
    function hide(el) {
        if (!el || el.classList.contains('ahvaz-hidden-done')) return;
        el.style.setProperty('display', 'none', 'important');
        el.classList.add('ahvaz-hidden-done');
    }
    function hideFields() {
        var now = Date.now();
        if (now - last < 400) return;
        last = now;
        document.querySelectorAll('label[for="form-score"], #form-score, input[name="score"]').forEach(hide);
        document.querySelectorAll('label[for="form-color_id"]').forEach(hide);
        document.querySelectorAll('#form-color_id, select[name="color_id"]').forEach(function (el) {
            hide(el);
            var n = el.nextElementSibling;
            if (n && n.classList && (n.classList.contains('select2') || n.classList.contains('select2-container'))) hide(n);
        });
        document.querySelectorAll('span.select2-container').forEach(function (span) {
            if (!span.classList.contains('ahvaz-hidden-done') &&
                span.querySelector('.color-picker-option, .color-picker-square, .color-picker-label')) {
                hide(span);
            }
        });
    }
    function boot() {
        hideFields();
        var modal = document.getElementById('modal-content') || document.getElementById('modal-box');
        if (modal && !modal.dataset.ahvazHideObs) {
            modal.dataset.ahvazHideObs = '1';
            var t = null;
            try {
                new MutationObserver(function () {
                    if (t) clearTimeout(t);
                    t = setTimeout(hideFields, 150);
                }).observe(modal, { childList: true, subtree: true });
            } catch (e) {}
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
</script>
