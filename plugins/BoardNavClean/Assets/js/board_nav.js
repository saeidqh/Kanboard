/**
 * BoardNavClean – keep Board / Overview / Gantt visible; move the rest into More.
 */
(function () {
  'use strict';

  var KEEP = [
    /boardviewcontroller/i,
    /\/board\//i,
    /action=show.*board/i,
    /overview/i,
    /projectoverview/i,
    /gantt/i
  ];

  var KEEP_TEXT = /^(board|overview|gantt)$/i;

  function isKeep(a) {
    if (!a) return false;
    var href = a.getAttribute('href') || '';
    var text = (a.textContent || '').replace(/\s+/g, ' ').trim();
    if (KEEP_TEXT.test(text)) return true;
    for (var i = 0; i < KEEP.length; i++) {
      if (KEEP[i].test(href) || KEEP[i].test(text)) return true;
    }
    return false;
  }

  function findViewsList() {
    var candidates = document.querySelectorAll('ul.views, .views, #board-view-switcher');
    for (var i = 0; i < candidates.length; i++) {
      var el = candidates[i];
      var ul = el.tagName === 'UL' ? el : el.querySelector('ul') || el;
      if (ul.querySelectorAll('a').length >= 1) return ul;
    }
    var boardLink = document.querySelector('a[href*="/board/"]');
    return boardLink ? boardLink.closest('ul') : null;
  }

  function enhance() {
    var ul = findViewsList();
    if (!ul || ul.dataset.bnEnhanced === '1') return;

    var items = Array.prototype.slice.call(ul.children);
    var toMove = [];
    items.forEach(function (li) {
      if (li.classList && li.classList.contains('bn-more')) return;
      var a = li.querySelector && li.querySelector('a');
      if (!a) return;
      if (!isKeep(a)) toMove.push(li);
    });
    if (!toMove.length) {
      ul.dataset.bnEnhanced = '1';
      return;
    }

    ul.dataset.bnEnhanced = '1';

    var moreLi = document.createElement('li');
    moreLi.className = 'bn-more';
    moreLi.innerHTML =
      '<a href="#" class="bn-more-btn"><i class="fa fa-ellipsis-h"></i> More</a>' +
      '<div class="bn-more-menu" role="menu"></div>';
    var menu = moreLi.querySelector('.bn-more-menu');

    toMove.forEach(function (li) {
      var a = li.querySelector('a');
      if (!a) return;
      menu.appendChild(a.cloneNode(true));
      li.classList.add('bn-moved');
    });

    ul.appendChild(moreLi);

    moreLi.querySelector('.bn-more-btn').addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      moreLi.classList.toggle('open');
    });
  }

  document.addEventListener('click', function () {
    document.querySelectorAll('.bn-more.open').forEach(function (el) {
      el.classList.remove('open');
    });
  });

  function boot() {
    try { enhance(); } catch (e) { if (window.console) console.warn('BoardNavClean', e); }
  }

  document.addEventListener('DOMContentLoaded', boot);
  setTimeout(boot, 100);
  setTimeout(boot, 500);
  setTimeout(boot, 1200);
  if (window.jQuery) jQuery(document).on('ajaxComplete', function () { setTimeout(boot, 80); });
})();
