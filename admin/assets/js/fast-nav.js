/**
 * Warms the connection to a link when the pointer hovers over it.
 * (No visual loading indicator — navigation stays plain and simple.)
 */
(function () {
  'use strict';

  function sameOriginNav(a) {
    if (!a || !a.href || a.target === '_blank' || a.hasAttribute('download')) return false;
    if (a.origin !== location.origin) return false;
    if (a.hasAttribute('data-back')) return false;
    if (a.pathname === location.pathname && a.search === location.search && a.hash) return false;
    return /^https?:$/.test(a.protocol);
  }

  var warmed = {};
  document.addEventListener('mouseover', function (e) {
    var a = e.target.closest ? e.target.closest('a') : null;
    if (!sameOriginNav(a) || warmed[a.href]) return;
    warmed[a.href] = 1;
    var l = document.createElement('link');
    l.rel = 'preconnect';
    l.href = location.origin;
    document.head.appendChild(l);
  }, { passive: true });
})();
