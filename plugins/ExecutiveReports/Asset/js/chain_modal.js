(function () {
  function qs(sel, root) { return (root || document).querySelector(sel); }

  function esc(s) {
    var d = document.createElement('div');
    d.appendChild(document.createTextNode(s == null ? '' : String(s)));
    return d.innerHTML;
  }

  function openModal(taskId, title, steps) {
    var modal = qs('#er-chain-modal');
    var body = qs('#er-chain-modal-body');
    var head = qs('#er-chain-modal-title');
    if (!modal || !body) return;

    head.textContent = 'زنجیره ارجاع — #' + taskId + (title ? ' · ' + title : '');

    if (!steps || !steps.length) {
      body.innerHTML = '<p class="er-chain-empty">تاریخچه‌ای برای ارجاع ثبت نشده است.</p>';
    } else {
      var html = '<ol class="er-chain-timeline">';
      for (var i = 0; i < steps.length; i++) {
        var s = steps[i];
        var fromDept = s.from_dept ? s.from_dept : 'بدون دپارتمان';
        var toDept = s.to_dept ? s.to_dept : 'بدون دپارتمان';
        html += '<li class="er-chain-tl-item">'
          + '<div class="er-chain-tl-badge">' + esc(s.n) + '</div>'
          + '<div class="er-chain-tl-card">'
          +   '<div class="er-chain-tl-row">'
          +     '<span class="er-chain-role">از</span> '
          +     '<span class="er-chain-person">' + esc(s.from) + '</span>'
          +     ' <span class="er-chain-dept">' + esc(fromDept) + '</span>'
          +     ' <span class="er-chain-arrow">→</span> '
          +     '<span class="er-chain-role">به</span> '
          +     '<span class="er-chain-person">' + esc(s.to) + '</span>'
          +     ' <span class="er-chain-dept">' + esc(toDept) + '</span>'
          +   '</div>'
          +   '<div class="er-chain-tl-date"><i class="fa fa-clock-o"></i> ' + esc(s.date || '—') + '</div>'
          + '</div>'
          + '</li>';
      }
      html += '</ol>';
      body.innerHTML = html;
    }

    modal.hidden = false;
    document.body.classList.add('er-modal-open');
  }

  function closeModal() {
    var modal = qs('#er-chain-modal');
    if (modal) modal.hidden = true;
    document.body.classList.remove('er-modal-open');
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.er-chain-btn');
    if (btn) {
      e.preventDefault();
      var steps = [];
      try { steps = JSON.parse(btn.getAttribute('data-chain') || '[]'); } catch (err) { steps = []; }
      openModal(btn.getAttribute('data-task-id'), btn.getAttribute('data-task-title'), steps);
      return;
    }
    if (e.target.closest('[data-er-close]')) {
      closeModal();
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeModal();
  });
})();
