/**
 * After ANY board card move, ask the server if progress prompt is required.
 * Server sets needs_progress_prompt when leaving Done — no reliance on column title in JS.
 */
(function ($) {
    'use strict';

    var asking = {};

    function projectIdFallback($card) {
        var pid = ($card && ($card.data('project-id') || $card.attr('data-project-id'))) || '';
        if (pid) return pid;
        if ($card) {
            pid = $card.find('.mp-bar-wrap').data('project-id');
            if (pid) return pid;
        }
        var m = (window.location.search || '').match(/project_id=(\d+)/);
        if (m) return m[1];
        m = (window.location.pathname || '').match(/\/project\/(\d+)/);
        if (m) return m[1];
        return $('#board').data('project-id') || $('body').data('project-id') || '';
    }

    function taskIdOf($el) {
        if (!$el || !$el.length) return 0;
        var id = $el.data('task-id') || $el.attr('data-task-id');
        if (id) return parseInt(id, 10);
        var $c = $el.closest('[data-task-id]');
        return parseInt($c.data('task-id') || $c.attr('data-task-id') || 0, 10);
    }

    function saveProgress(taskId, projectId, pct) {
        return $.ajax({
            url: '?controller=ManualProgressController&action=save&plugin=ManualProgress&task_id=' +
                encodeURIComponent(taskId) + '&project_id=' + encodeURIComponent(projectId),
            method: 'POST',
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            data: {
                manual_progress: pct,
                csrf_token: $('input[name="csrf_token"]').val() || ''
            }
        });
    }

    function checkNeedsPrompt(taskId, projectId) {
        return $.ajax({
            url: '?controller=ManualProgressController&action=check&plugin=ManualProgress&task_id=' +
                encodeURIComponent(taskId) + '&project_id=' + encodeURIComponent(projectId),
            method: 'GET',
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            cache: false
        });
    }

    function applyBar($card, taskId, pct) {
        var $wrap = $card && $card.length
            ? $card.find('.mp-bar-wrap')
            : $('.mp-bar-wrap[data-task-id="' + taskId + '"]');
        $wrap.removeClass('mp-needs-prompt');
        $wrap.attr('data-needs-prompt', '0').data('needs-prompt', 0).data('progress', pct);
        $wrap.find('.mp-bar-fill').css('width', pct + '%');
        $wrap.find('.mp-bar-label').html('<span>' + pct + '%</span>');
        $wrap.attr('title', 'Progress: ' + pct + '%');
    }

    function askAndSave(taskId, projectId, suggested, $card) {
        if (!taskId || asking[taskId]) return;
        asking[taskId] = true;

        var answer = window.prompt(
            'درصد پیشرفت (0 تا 100)\nاین تسک از Done خارج شد. درصد فعلی را وارد کنید:',
            String(suggested == null ? 90 : suggested)
        );

        if (answer === null) {
            asking[taskId] = false;
            return;
        }
        var pct = parseInt(answer, 10);
        if (isNaN(pct) || pct < 0 || pct > 100) {
            window.alert('یک عدد بین 0 و 100 وارد کنید.');
            asking[taskId] = false;
            return;
        }

        saveProgress(taskId, projectId, pct)
            .done(function () {
                applyBar($card, taskId, pct);
            })
            .fail(function () {
                window.location.href = '?controller=TaskViewController&action=show&task_id=' +
                    taskId + '&project_id=' + projectId;
            })
            .always(function () {
                setTimeout(function () { asking[taskId] = false; }, 1500);
            });
    }

    /**
     * Ask server whether this task needs a progress value (left Done).
     */
    function maybePromptForTask(taskId, projectId, $card) {
        taskId = parseInt(taskId, 10);
        if (!taskId) return;
        projectId = projectId || projectIdFallback($card);

        // Wait a bit so server-side move event has written metadata
        setTimeout(function () {
            checkNeedsPrompt(taskId, projectId)
                .done(function (res) {
                    if (!res || !res.ok || !res.needs_prompt_disabled) return;
                    var suggested = (res.progress === null || res.progress === '') ? 90 : res.progress;
                    askAndSave(taskId, projectId, suggested, $card);
                });
        }, 450);
    }

    function onSortStop(e, ui) {
        if (!ui || !ui.item) return;
        var $card = ui.item;
        if (!$card.attr('data-task-id') && !$card.data('task-id')) {
            $card = $card.closest('[data-task-id]');
        }
        var taskId = taskIdOf($card);
        if (!taskId) return;
        maybePromptForTask(taskId, projectIdFallback($card), $card);
    }

    function bindSortables() {
        var sel = '.board-task-list, .sortable-column, .board-column-expanded .board-task-list';
        $(sel).each(function () {
            var $s = $(this);
            $s.off('sortstop.mpCheck sortupdate.mpCheck');
            $s.on('sortstop.mpCheck sortupdate.mpCheck', onSortStop);
        });
    }

    $(function () {
        bindSortables();
        setTimeout(bindSortables, 500);
        setTimeout(bindSortables, 1500);

        // Whenever board saves position via AJAX, check the moved card if we can
        $(document).on('ajaxComplete', function (ev, xhr, settings) {
            setTimeout(bindSortables, 30);

            var url = (settings && settings.url) ? String(settings.url) : '';
            var data = (settings && settings.data) ? String(settings.data) : '';
            if (!/savePosition|MoveTask|BoardAjax|TaskPosition|move/i.test(url + data)) {
                return;
            }

            // Try extract task_id from request body/query
            var m = (url + '&' + data).match(/task_id[=\[][^\d]*(\d+)/i) ||
                    (url + '&' + data).match(/taskId[=\[][^\d]*(\d+)/i);
            var taskId = m ? parseInt(m[1], 10) : 0;

            // Fallback: last dragged .ui-sortable-helper residual / recent card
            var $card = taskId ? $('[data-task-id="' + taskId + '"]').first() : $();
            if (!taskId) {
                // Kanboard often posts task_id in form-urlencoded
                return;
            }
            maybePromptForTask(taskId, projectIdFallback($card), $card);
        });

        // Sidebar / page load: bars marked needs-prompt
        $('.mp-bar-wrap[data-needs-prompt="1"], .mp-bar-wrap.mp-needs-prompt').each(function () {
            var $w = $(this);
            maybePromptForTask($w.data('task-id'), $w.data('project-id'), $w.closest('[data-task-id]'));
        });

        $(document).on('click', '.mp-bar-wrap.mp-needs-prompt, .mp-bar-wrap[data-needs-prompt="1"]', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $w = $(this);
            maybePromptForTask($w.data('task-id'), $w.data('project-id'), $w.closest('[data-task-id]'));
        });
    });
})(jQuery);


/* ---- Named priority labels on badges + form (text only, no card recolor) ---- */
(function () {
  var MAP = { '0': 'Low', '1': 'Normal', '2': 'High', '3': 'Critical', '4': 'Critical', '5': 'Critical',
              'P0': 'Low', 'P1': 'Normal', 'P2': 'High', 'P3': 'Critical', 'P4': 'Critical', 'P5': 'Critical' };
  function fixBadges(root) {
    root = root || document;
    var nodes = root.querySelectorAll('.prio-badge, span.task-priority');
    for (var i = 0; i < nodes.length; i++) {
      var el = nodes[i];
      if (el.dataset.mpNamed === '1') continue;
      var txt = (el.textContent || '').trim();
      var cls = el.className || '';
      var m = cls.match(/prio-(\d+)/);
      var key = m ? m[1] : txt;
      if (MAP[key]) {
        el.textContent = MAP[key];
        el.dataset.mpNamed = '1';
        if (m && !el.classList.contains('prio-' + m[1])) {
          el.classList.add('prio-' + m[1]);
        }
        if (!el.classList.contains('prio-badge') && el.classList.contains('task-priority')) {
          el.classList.add('prio-badge');
          if (m) el.classList.add('prio-' + m[1]);
        }
      } else if (/^P-?\d+$/i.test(txt)) {
        var n = txt.replace(/^P/i, '');
        if (MAP[n]) {
          el.textContent = MAP[n];
          el.classList.add('prio-badge', 'prio-' + n.replace('-', ''));
          el.dataset.mpNamed = '1';
        }
      }
    }
  }
  function fixSelect() {
    var sel = document.getElementById('form-priority') || document.querySelector('select[name="priority"]');
    if (!sel || sel.dataset.mpPrioNamed === '1') return;
    for (var i = 0; i < sel.options.length; i++) {
      var opt = sel.options[i];
      var v = String(opt.value);
      if (MAP[v] && (/^P?-?\d+$/i.test(opt.textContent.trim()) || opt.textContent.trim() === v)) {
        opt.textContent = MAP[v];
      }
    }
    sel.dataset.mpPrioNamed = '1';
  }
  function run() { fixBadges(document); fixSelect(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run);
  else run();
  document.addEventListener('click', function () { setTimeout(run, 250); }, true);
})();


/* ---- Apply blue spectrum classes on board cards from priority ---- */
(function () {
  function applyPrioCardClass(root) {
    root = root || document;
    var cards = root.querySelectorAll('.task-board');
    for (var i = 0; i < cards.length; i++) {
      var card = cards[i];
      if (card.dataset.mpPrioClass === '1') continue;
      var prio = null;
      // data-priority attribute if present
      if (card.getAttribute('data-priority') != null) {
        prio = parseInt(card.getAttribute('data-priority'), 10);
      }
      // badge class
      if (prio === null || isNaN(prio)) {
        var badge = card.querySelector('.prio-badge');
        if (badge) {
          var m = (badge.className || '').match(/prio-(\d+)/);
          if (m) prio = parseInt(m[1], 10);
        }
      }
      // title attribute like Priority: 2
      if ((prio === null || isNaN(prio)) && card.getAttribute('title')) {
        var tm = card.getAttribute('title').match(/priority[:\s]+(\d+)/i);
        if (tm) prio = parseInt(tm[1], 10);
      }
      if (prio === null || isNaN(prio)) continue;
      card.classList.add('prio-card', 'prio-' + prio);
      card.setAttribute('data-priority', String(prio));
      card.dataset.mpPrioClass = '1';
    }
  }
  function run() {
    applyPrioCardClass(document);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run);
  else run();
  document.addEventListener('click', function () { setTimeout(run, 300); }, true);
})();
