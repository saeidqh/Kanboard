(function () {
    'use strict';

    function localizeTimes(panel) {
        // The server fallback stays valid if the browser has no Intl Persian calendar.
        if (typeof Intl === 'undefined' || !Intl.DateTimeFormat) return;
        try {
            var zone = panel.getAttribute('data-twt-timezone') || undefined;
            var date = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
                timeZone: zone, year: 'numeric', month: '2-digit', day: '2-digit'
            });
            var time = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
                timeZone: zone, hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
            });
            var exactTime = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
                timeZone: zone, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23'
            });
            if (date.resolvedOptions().calendar !== 'persian') return;
            panel.querySelectorAll('time[data-twt-when]').forEach(function (el) {
                var seconds = Number(el.getAttribute('data-twt-when'));
                if (!Number.isFinite(seconds) || seconds <= 0) return;
                var instant = new Date(seconds * 1000);
                el.textContent = date.format(instant) + ' ' + time.format(instant);
                el.title = date.format(instant) + ' ' + exactTime.format(instant) + (zone ? ' · ' + zone : '');
            });
        } catch (error) {
            // Keep valid server-formatted dates.
        }
    }

    function mount(panel) {
        if (panel.hasAttribute('data-twt-mounted')) return;
        var summary = panel.closest('#task-summary');
        if (!summary) return;
        panel.setAttribute('data-twt-mounted', '1');

        // Existing hook renders after the summary. Move only our section into
        // the two middle columns when the expected 4-column layout is present.
        var columns = summary.querySelector('.task-summary-columns');
        if (columns && columns.children.length === 4 && Array.prototype.every.call(columns.children, function (child) {
            return child.classList.contains('task-summary-column');
        })) {
            columns.appendChild(panel);
            columns.classList.add('twt-has-timeline');
        }

        localizeTimes(panel);
        var viewport = panel.querySelector('.twt-viewport');
        var controls = panel.querySelector('.twt-controls');
        var prev = panel.querySelector('[data-twt-prev]');
        var next = panel.querySelector('[data-twt-next]');
        var track = panel.querySelector('.twt-events');

        function refresh() {
            if (columns && columns.classList.contains('twt-has-timeline')) {
                columns.classList.toggle('twt-narrow', columns.clientWidth < 810);
            }
            if (!viewport || !controls || !prev || !next) return;
            var max = Math.max(0, viewport.scrollWidth - viewport.clientWidth);
            controls.hidden = max <= 2;
            prev.disabled = viewport.scrollLeft <= 2;
            next.disabled = viewport.scrollLeft >= max - 2;
        }

        function scroll(direction) {
            if (!viewport) return;
            var card = viewport.querySelector('.twt-node');
            var step = card ? card.getBoundingClientRect().width + 11 : 130;
            var behavior = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
            if (viewport.scrollBy) viewport.scrollBy({left: direction * step, behavior: behavior});
            else viewport.scrollLeft += direction * step;
        }
        if (viewport && prev && next) {
            prev.addEventListener('click', function () { scroll(-1); });
            next.addEventListener('click', function () { scroll(1); });
            viewport.addEventListener('scroll', refresh, {passive: true});
        }
        refresh();
        if (window.ResizeObserver) {
            var observer = new ResizeObserver(refresh);
            if (columns) observer.observe(columns);
            if (viewport) observer.observe(viewport);
            if (track) observer.observe(track);
        } else {
            window.addEventListener('resize', refresh);
        }
    }

    function boot() {
        document.querySelectorAll('#task-summary .twt-panel').forEach(mount);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();
    if (window.KB && typeof window.KB.on === 'function') {
        window.KB.on('dom.ready', boot);
        window.KB.on('modal.afterRender', boot);
    }
})();
