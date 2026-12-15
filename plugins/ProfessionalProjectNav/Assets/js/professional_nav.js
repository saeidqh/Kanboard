(function () {
    'use strict';

    function hideListButtons() {
        var selectors = [
            'ul.views a.view-listing',
            'ul.views a[href*="TaskListController"]',
            'ul.views a[href*="controller=TaskListController"]'
        ];
        var links = document.querySelectorAll(selectors.join(','));
        for (var i = 0; i < links.length; i++) {
            var li = links[i].closest ? links[i].closest('li') : null;
            if (!li) {
                li = links[i].parentNode;
                while (li && li.tagName !== 'LI') li = li.parentNode;
            }
            if (li) {
                li.style.display = 'none';
                li.setAttribute('data-ppn-hidden-list', '1');
                li.setAttribute('aria-hidden', 'true');
            }
        }
    }

    function placeTopRequestButton() {
        var existingInHeader = document.querySelector(
            'header .board-selector-container > .ppn-top-request-btn, header .ppn-top-request-btn'
        );
        if (existingInHeader) return;

        var container = document.querySelector('header .board-selector-container');
        if (!container) return;

        var source = document.getElementById('ppn-top-request-source');
        if (source) {
            var btn = source.querySelector('.ppn-top-request-btn');
            if (btn) {
                var clone = btn.cloneNode(true);
                clone.classList.add('ppn-top-request-placed');
                container.appendChild(clone);
                // keep data-url on a global for refresh
                if (source.getAttribute('data-ppn-count-url')) {
                    window.__ppnCountUrl = source.getAttribute('data-ppn-count-url');
                }
                if (source.parentNode) source.parentNode.removeChild(source);
                return;
            }
        }

        if (!document.querySelector('.ppn-top-request-btn')) {
            var a = document.createElement('a');
            a.href = '?controller=RequestController&action=inbox&plugin=RequestPlugin';
            var existing = document.querySelector('a.view-request, a[href*="RequestPlugin"]');
            if (existing && existing.getAttribute('href')) {
                a.href = existing.getAttribute('href');
            }
            a.className = 'ppn-top-request-btn ppn-top-request-placed';
            a.title = 'Requests';
            a.innerHTML = '<i class="fa fa-inbox" aria-hidden="true"></i><span>Requests</span><span class="ppn-badge ppn-badge-empty" data-ppn-badge="1" style="display:none">0</span>';
            container.appendChild(a);
        }
    }

    function updateBadges(count) {
        var n = parseInt(count, 10) || 0;
        var badges = document.querySelectorAll('[data-ppn-badge="1"]');
        for (var i = 0; i < badges.length; i++) {
            var b = badges[i];
            if (n > 0) {
                b.textContent = n > 99 ? '99+' : String(n);
                b.style.display = '';
                b.classList.remove('ppn-badge-empty');
            } else {
                b.textContent = '0';
                b.style.display = 'none';
                b.classList.add('ppn-badge-empty');
            }
        }
    }

    function refreshInboxCount() {
        var url = window.__ppnCountUrl;
        if (!url) {
            var src = document.getElementById('ppn-top-request-source');
            if (src) url = src.getAttribute('data-ppn-count-url');
        }
        if (!url) {
            // discover from any link
            url = '?controller=RequestController&action=inboxCount&plugin=RequestPlugin';
        }
        try {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', url, true);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.onreadystatechange = function () {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    try {
                        var data = JSON.parse(xhr.responseText);
                        if (typeof data.count !== 'undefined') {
                            updateBadges(data.count);
                        }
                    } catch (e) {}
                }
            };
            xhr.send();
        } catch (e) {}
    }

    function markRequestActive() {
        var href = window.location.href || '';
        if (href.indexOf('RequestPlugin') === -1 && href.indexOf('RequestController') === -1 && href.indexOf('/requests') === -1) {
            return;
        }
        var items = document.querySelectorAll('ul.views li.ppn-request-view, ul.views a.view-request');
        for (var i = 0; i < items.length; i++) {
            var el = items[i];
            if (el.tagName === 'A') {
                el.classList.add('active');
                if (el.parentNode && el.parentNode.tagName === 'LI') el.parentNode.classList.add('active');
            } else {
                el.classList.add('active');
            }
        }
    }

    function run() {
        hideListButtons();
        placeTopRequestButton();
        markRequestActive();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
    setTimeout(run, 400);
    setTimeout(refreshInboxCount, 800);
    // periodic soft refresh
    setInterval(refreshInboxCount, 60000);
})();
