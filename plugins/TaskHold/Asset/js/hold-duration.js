/* Tick from the server-rendered elapsed duration, not the user's wall clock. */
(function () {
    'use strict';
    function format(value) {
        var n = Math.max(0, Math.floor(value));
        var days = Math.floor(n / 86400), h = Math.floor(n % 86400 / 3600),
            m = Math.floor(n % 3600 / 60), s = n % 60;
        var pad = function (x) { return String(x).padStart(2, '0'); };
        return (days ? days + 'd ' : '') + pad(h) + 'h ' + pad(m) + 'm ' + pad(s) + 's';
    }
    function boot() {
        var nodes = new Map(), interval = null;
        function tick() {
            var now = performance.now();
            nodes.forEach(function (item, el) {
                if (!el.isConnected) { nodes.delete(el); return; }
                var displayed = format(item.base + Math.floor((now-item.at)/1000)*item.rate);
                if (el.textContent !== displayed) el.textContent = displayed;
            });
            if (!nodes.size && interval !== null) { clearInterval(interval); interval=null; }
        }
        function register(root) {
            if (!root || root.nodeType !== 1) return;
            var elements = [];
            if (root.matches('[data-th3-duration][data-th3-rate]')) elements.push(root);
            elements = elements.concat(Array.from(root.querySelectorAll('[data-th3-duration][data-th3-rate]')));
            elements.forEach(function (el) {
                var base=Number(el.getAttribute('data-th3-duration')), rate=Number(el.getAttribute('data-th3-rate'));
                if (!nodes.has(el) && Number.isFinite(base) && rate > 0 && Number.isInteger(rate)) {
                    nodes.set(el,{base:base,rate:rate,at:performance.now()});
                }
            });
            if (nodes.size && interval === null) interval=setInterval(tick,1000);
        }
        register(document.body);
        new MutationObserver(function(records) {
            records.forEach(function(record) {
                record.addedNodes.forEach(register);
            });
        }).observe(document.body,{childList:true,subtree:true});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',boot);
    else boot();
}());
