/**
 * Manual Progress 1.4 — dual bar UI helpers (no auto-prompt on Done leave).
 */
(function ($) {
    'use strict';

    function applyDualBar($wrap, manual, accept, accepterName) {
        if (!$wrap || !$wrap.length) return;

        var m = (manual === null || manual === '' || isNaN(manual)) ? null : Math.max(0, Math.min(100, parseInt(manual, 10)));
        var a = (accept === null || accept === '' || isNaN(accept)) ? null : Math.max(0, Math.min(100, parseInt(accept, 10)));

        $wrap.attr('data-manual', m === null ? '' : m);
        $wrap.attr('data-accept', a === null ? '' : a);
        if (accepterName) {
            $wrap.attr('data-accepter', accepterName);
        }

        var $selfFill = $wrap.find('.mp-bar-self');
        var $acceptFill = $wrap.find('.mp-bar-accept');
        var $labelSelf = $wrap.find('.mp-label-self');
        var $labelAccept = $wrap.find('.mp-label-accept');

        if (m !== null) {
            if ($selfFill.length) {
                $selfFill.css('width', m + '%').show();
            }
            if ($labelSelf.length) {
                $labelSelf.text(m + '%').removeClass('mp-label-empty');
            }
        }
        if (a !== null) {
            if ($acceptFill.length) {
                $acceptFill.css('width', a + '%').show();
            }
            if ($labelAccept.length) {
                $labelAccept.text(a + '%');
            }
        }

        if (accepterName) {
            var $name = $wrap.find('.mp-accepter-name');
            if ($name.length) {
                $name.html('<i class="fa fa-check-circle"></i> ' + $('<div/>').text(accepterName).html());
            }
        }
    }

    // Update bars after AJAX save if page stays open
    $(document).on('ajaxSuccess', function (ev, xhr, settings) {
        try {
            if (!settings || !settings.url) return;
            if (String(settings.url).indexOf('ManualProgress') === -1) return;
            var data = xhr.responseJSON;
            if (!data || !data.ok || !data.task_id) return;

            var $wraps = $('.mp-bar-wrap[data-task-id="' + data.task_id + '"]');
            $wraps.each(function () {
                applyDualBar(
                    $(this),
                    data.manual_progress,
                    data.accept_progress,
                    data.accepter_name || ''
                );
            });
        } catch (e) {}
    });


/* ---- Priority labels: 0=Low, 1=Medium, 2=High, 3+=Critical ---- */
(function () {
  'use strict';

  var MAP = {
    '0': 'Low',
    '1': 'Medium',
    '2': 'High',
    '3': 'Critical',
    '4': 'Critical',
    '5': 'Critical',
    'P0': 'Low',
    'P1': 'Medium',
    'P2': 'High',
    'P3': 'Critical',
    'P4': 'Critical',
    'P5': 'Critical',
    'Low': 'Low',
    'Medium': 'Medium',
    'Normal': 'Medium',
    'High': 'High',
    'Critical': 'Critical'
  };

  function normalizeText(txt) {
    txt = (txt || '').trim();
    if (MAP[txt]) return MAP[txt];
    var m = txt.match(/^P?-?(\d+)$/i);
    if (m && MAP[m[1]]) return MAP[m[1]];
    return null;
  }

  function fixBadges(root) {
    root = root || document;
    var nodes = root.querySelectorAll('.prio-badge, span.task-priority, .task-board-priority');
    for (var i = 0; i < nodes.length; i++) {
      var el = nodes[i];
      var txt = (el.textContent || '').trim();
      var cls = el.className || '';
      var m = cls.match(/prio-(\d+)/);
      var key = m ? m[1] : txt;
      var name = MAP[key] || normalizeText(txt);
      if (!name) continue;

      // Always keep the human label in sync (also after drag-drop re-render)
      if (el.textContent.trim() !== name) {
        el.textContent = name;
      }
      if (m) {
        el.classList.add('prio-badge', 'prio-' + m[1]);
        el.setAttribute('data-priority', m[1]);
      } else if (/^\d+$/.test(key) || /^P\d+$/i.test(txt)) {
        var n = String(key).replace(/^P/i, '');
        el.classList.add('prio-badge', 'prio-' + n);
        el.setAttribute('data-priority', n);
      }
    }
  }

  function fixSelect() {
    var sel = document.getElementById('form-priority') || document.querySelector('select[name="priority"]');
    if (!sel) return;
    for (var i = 0; i < sel.options.length; i++) {
      var opt = sel.options[i];
      var v = String(opt.value);
      var txt = (opt.textContent || '').trim();
      // Only rewrite numeric / P-code labels — never scramble already-correct names
      if (MAP[v] && (/^P?-?\d+$/i.test(txt) || txt === v || txt === '')) {
        opt.textContent = MAP[v];
      }
    }
  }

  function applyPrioCardClass(root) {
    root = root || document;
    var cards = root.querySelectorAll('.task-board');
    for (var i = 0; i < cards.length; i++) {
      var card = cards[i];
      var prio = null;
      if (card.getAttribute('data-priority') != null && card.getAttribute('data-priority') !== '') {
        prio = parseInt(card.getAttribute('data-priority'), 10);
      }
      if (prio === null || isNaN(prio)) {
        var badge = card.querySelector('.prio-badge');
        if (badge) {
          var m = (badge.className || '').match(/prio-(\d+)/);
          if (m) prio = parseInt(m[1], 10);
          else if (badge.getAttribute('data-priority') != null) {
            prio = parseInt(badge.getAttribute('data-priority'), 10);
          }
        }
      }
      if (prio === null || isNaN(prio)) continue;

      // strip previous prio-N classes then apply
      card.className = card.className.replace(/\bprio-\d+\b/g, '').replace(/\s+/g, ' ').trim();
      card.classList.add('prio-card', 'prio-' + prio);
      card.setAttribute('data-priority', String(prio));
    }
  }

  function run(root) {
    fixBadges(root || document);
    fixSelect();
    applyPrioCardClass(root || document);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { run(); });
  } else {
    run();
  }

  // After drag-drop / AJAX board refresh Kanboard re-injects cards
  document.addEventListener('click', function () { setTimeout(run, 200); }, true);
  document.addEventListener('mouseup', function () { setTimeout(run, 300); }, true);
  if (window.MutationObserver) {
    var obs = new MutationObserver(function (mutations) {
      var need = false;
      for (var i = 0; i < mutations.length; i++) {
        if (mutations[i].addedNodes && mutations[i].addedNodes.length) {
          need = true;
          break;
        }
      }
      if (need) setTimeout(run, 50);
    });
    if (document.body) {
      obs.observe(document.body, { childList: true, subtree: true });
    } else {
      document.addEventListener('DOMContentLoaded', function () {
        obs.observe(document.body, { childList: true, subtree: true });
      });
    }
  }

  // Kanboard events if available
  try {
    if (typeof KB !== 'undefined' && KB.on) {
      KB.on('board.rendered', function () { run(); });
      KB.on('task.rendered', function () { run(); });
    }
  } catch (e) {}
})();
