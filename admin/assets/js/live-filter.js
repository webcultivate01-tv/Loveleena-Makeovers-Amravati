/*
 * Live filtering: every .filter-bar form updates its list as you type
 * (search boxes, debounced) or change a dropdown/date — no Apply click needed.
 * The page's panel is re-fetched in the background and swapped in place, so
 * the search box keeps focus and the cursor position while you type.
 */
(function () {
  'use strict';

  var DELAY = 250;

  function init(form) {
    var panel = form.closest('.panel');
    if (!panel || form.method.toLowerCase() !== 'get') { return; }

    var timer = null, controller = null;

    function run() {
      var params = new URLSearchParams(new FormData(form));
      var url = form.getAttribute('action') + (params.toString() ? '?' + params.toString() : '');

      if (controller) { controller.abort(); }
      controller = window.AbortController ? new AbortController() : null;
      panel.classList.add('is-loading');

      fetch(url, { credentials: 'same-origin', signal: controller ? controller.signal : undefined })
        .then(function (r) { return r.text(); })
        .then(function (html) {
          var doc = new DOMParser().parseFromString(html, 'text/html');
          var forms = doc.querySelectorAll('form.filter-bar');
          var next = null;
          for (var i = 0; i < forms.length; i++) {
            if (forms[i].getAttribute('action') === form.getAttribute('action')) { next = forms[i].closest('.panel'); break; }
          }
          if (!next) { return; }

          // Swap everything in the panel except the live form itself.
          Array.prototype.slice.call(panel.children).forEach(function (el) {
            if (el !== form) { panel.removeChild(el); }
          });
          Array.prototype.slice.call(next.children).forEach(function (el) {
            if (el.tagName === 'FORM' && el.classList.contains('filter-bar')) { return; }
            // Keep the head above the form and the results below it.
            var before = el.compareDocumentPosition(next.querySelector('form.filter-bar')) & Node.DOCUMENT_POSITION_FOLLOWING;
            if (before) { panel.insertBefore(document.importNode(el, true), form); }
            else { panel.appendChild(document.importNode(el, true)); }
          });
          history.replaceState(null, '', url);
        })
        .catch(function () { /* aborted or offline: leave the list as it was */ })
        .then(function () { panel.classList.remove('is-loading'); });
    }

    function schedule(delay) {
      clearTimeout(timer);
      timer = setTimeout(run, delay);
    }

    form.addEventListener('input', function (e) {
      if (e.target.type === 'search' || e.target.type === 'text') { schedule(DELAY); }
      else { schedule(0); }
    });
    form.addEventListener('change', function (e) {
      if (e.target.type !== 'search' && e.target.type !== 'text') { schedule(0); }
    });
    form.addEventListener('submit', function (e) { e.preventDefault(); schedule(0); });
  }

  document.addEventListener('DOMContentLoaded', function () {
    Array.prototype.forEach.call(document.querySelectorAll('form.filter-bar'), init);
  });
})();
