/* Filter-bar selects: replace the native popup (which flips upward near the
   bottom of the viewport) with a menu that always opens downward. The real
   <select> stays in the DOM, so form submit and 'change' listeners still work. */
(function () {
  'use strict';
  var open = null;

  function close() {
    if (open) { open.classList.remove('dd--open'); open.querySelector('.dd__btn').setAttribute('aria-expanded', 'false'); open = null; }
  }

  function build(sel) {
    if (sel.dataset.ddReady) return;
    sel.dataset.ddReady = '1';

    var wrap = document.createElement('div');
    wrap.className = 'dd';
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'form__input dd__btn';
    btn.setAttribute('aria-haspopup', 'listbox');
    btn.setAttribute('aria-expanded', 'false');
    var list = document.createElement('ul');
    list.className = 'dd__list';
    list.setAttribute('role', 'listbox');

    sel.parentNode.insertBefore(wrap, sel);
    wrap.appendChild(sel);
    wrap.appendChild(btn);
    wrap.appendChild(list);
    sel.classList.add('dd__native');
    sel.tabIndex = -1;

    function label() {
      var o = sel.options[sel.selectedIndex];
      btn.textContent = o ? o.textContent : '';
    }
    function render() {
      list.innerHTML = '';
      Array.prototype.forEach.call(sel.options, function (o, i) {
        var li = document.createElement('li');
        li.className = 'dd__opt' + (i === sel.selectedIndex ? ' is-selected' : '');
        li.setAttribute('role', 'option');
        li.textContent = o.textContent;
        li.addEventListener('click', function () {
          sel.selectedIndex = i;
          sel.dispatchEvent(new Event('change', { bubbles: true }));
          label(); close();
        });
        list.appendChild(li);
      });
    }

    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var was = wrap.classList.contains('dd--open');
      close();
      if (!was) {
        render();
        wrap.classList.add('dd--open');
        btn.setAttribute('aria-expanded', 'true');
        open = wrap;
        var cur = list.querySelector('.is-selected');
        if (cur) list.scrollTop = Math.max(0, cur.offsetTop - 80);
      }
    });
    sel.addEventListener('change', label);
    label();
  }

  document.addEventListener('click', close);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
  document.querySelectorAll('.filter-bar select').forEach(build);
})();
