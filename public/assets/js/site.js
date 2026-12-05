/* N One Creations: site behaviour (no dependencies, ~4 KB)
   Everything here is an enhancement. The site works without it. */
/* ---------- Translations ----------
   On Sinhala pages the server prints the JavaScript texts as a JSON block (#noc-i18n).
   nocT('English text', {name: value}) returns the Sinhala version, or the English if there is none. */
window.nocLang = (document.documentElement.lang || '').indexOf('si') === 0 ? 'si' : 'en';
window.nocT = (function () {
  var dict = {};
  var node = document.getElementById('noc-i18n');
  if (node) { try { dict = JSON.parse(node.textContent); } catch (e) { dict = {}; } }
  return function (text, vars) {
    var out = Object.prototype.hasOwnProperty.call(dict, text) ? dict[text] : text;
    if (vars) Object.keys(vars).forEach(function (k) { out = out.split('{' + k + '}').join(String(vars[k])); });
    return out;
  };
})();

(function () {
  'use strict';
  var T = window.nocT;

  /* ---------- Mobile navigation ---------- */
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('site-nav');
  if (toggle && nav) {
    var setOpen = function (open) {
      nav.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', String(open));
    };
    toggle.addEventListener('click', function () { setOpen(!nav.classList.contains('is-open')); });
    nav.addEventListener('click', function (e) { if (e.target.closest('a')) setOpen(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
  }

  /* ---------- Quote calculator ----------
     Mirrors app/Quote.php. The server recalculates anything that matters. */
  document.querySelectorAll('.quote-form').forEach(function (form) {
    var rate = Number(form.dataset.rate);
    var min = Number(form.dataset.min);
    var max = Number(form.dataset.max);
    var maxWalls = Number(form.dataset.maxWalls);
    var waNumber = form.dataset.wa;
    var wallsBox = form.querySelector('[data-walls]');
    var addBtn = form.querySelector('[data-add-wall]');
    var areaEl = form.querySelector('[data-area]');
    var totalEl = form.querySelector('[data-total]');
    var errorsEl = form.querySelector('[data-errors]');
    var waLink = form.querySelector('[data-wa-link]');
    var bookLink = form.querySelector('[data-book-link]');
    var NUM = /^\d{1,4}(\.\d{1,2})?$/;

    var round2 = function (n) { return Math.round((n + Number.EPSILON) * 100) / 100; };
    var fmt = function (n) { return round2(n).toLocaleString('en-US', { maximumFractionDigits: 2 }); };
    var rupees = function (n) { return 'Rs. ' + Math.round(n).toLocaleString('en-US'); };
    var rows = function () { return Array.prototype.slice.call(wallsBox.querySelectorAll('[data-wall]')); };

    function syncRows() {
      var list = rows();
      list.forEach(function (row, i) {
        row.querySelector('[data-wall-no]').textContent = i + 1;
        var btn = row.querySelector('[data-remove-wall]');
        if (list.length > 1 && !btn) {
          btn = document.createElement('button');
          btn.className = 'icon-btn remove-wall';
          btn.setAttribute('data-remove-wall', '');
          btn.innerHTML = '<svg class="icon" aria-hidden="true"><use href="#i-x"></use></svg>';
          row.appendChild(btn);
        } else if (list.length < 2 && btn) {
          btn.remove();
          btn = null;
        }
        if (btn) {
          btn.type = 'button';
          btn.removeAttribute('name');
          btn.setAttribute('aria-label', T('Remove wall {n}', { n: i + 1 }));
        }
      });
      if (addBtn) addBtn.hidden = list.length >= maxWalls;
    }

    function calculate(showErrors) {
      var area = 0, errors = [], lines = [], valid = 0;
      rows().forEach(function (row, i) {
        var inputs = row.querySelectorAll('input');
        var w = inputs[0].value.trim(), h = inputs[1].value.trim();
        inputs[0].removeAttribute('aria-invalid');
        inputs[1].removeAttribute('aria-invalid');
        if (w === '' && h === '') return;
        var wOk = NUM.test(w) && +w >= min && +w <= max;
        var hOk = NUM.test(h) && +h >= min && +h <= max;
        if (!wOk || !hOk) {
          if (showErrors || (w !== '' && h !== '')) {
            if (!wOk && w !== '') inputs[0].setAttribute('aria-invalid', 'true');
            if (!hOk && h !== '') inputs[1].setAttribute('aria-invalid', 'true');
            errors.push(T('Wall {n}: enter a width and height between {min} and {max} ft.', { n: i + 1, min: min, max: max }));
          }
          return;
        }
        var a = round2(+w * +h);
        area += a;
        valid++;
        lines.push(T('Wall {n}: {w} ft x {h} ft = {a} sq ft', { n: i + 1, w: fmt(+w), h: fmt(+h), a: fmt(a) }));
      });
      area = round2(area);
      var total = Math.round(area * rate);
      var ok = valid > 0 && errors.length === 0;

      areaEl.textContent = ok ? T('{n} sq ft', { n: fmt(area) }) : '-';
      totalEl.textContent = ok ? rupees(total) : 'Rs. 0';
      errorsEl.hidden = errors.length === 0;
      errorsEl.innerHTML = '';
      errors.forEach(function (msg) { var p = document.createElement('p'); p.textContent = msg; errorsEl.appendChild(p); });

      var msg = [T('Hi N One Creations, I would like a wall printing quote.'), '']
        .concat(lines, [
          T('Total area: {n} sq ft', { n: fmt(area) }),
          T('Printing estimate: {total} (at Rs. {rate} per sq ft)', { total: rupees(total), rate: rate }),
          T('Transport: to be confirmed for my location')
        ])
        .join('\n');
      waLink.href = 'https://wa.me/' + waNumber + (ok ? '?text=' + encodeURIComponent(msg) : '');
      waLink.classList.toggle('is-disabled', !ok);
      if (bookLink) bookLink.href = '/book' + (ok ? '?area=' + area : '');
      if (ok) waLink.removeAttribute('aria-disabled'); else waLink.setAttribute('aria-disabled', 'true');
      return ok;
    }

    if (addBtn) {
      addBtn.type = 'button';
      addBtn.removeAttribute('name');
      addBtn.addEventListener('click', function () {
        var list = rows();
        if (list.length >= maxWalls) return;
        var clone = list[list.length - 1].cloneNode(true);
        clone.querySelectorAll('input').forEach(function (inp) { inp.value = ''; inp.removeAttribute('aria-invalid'); });
        wallsBox.appendChild(clone);
        syncRows();
        clone.querySelector('input').focus();
      });
    }

    wallsBox.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-remove-wall]');
      if (!btn) return;
      e.preventDefault();
      var row = btn.closest('[data-wall]');
      var next = row.nextElementSibling || row.previousElementSibling;
      row.remove();
      syncRows();
      calculate(false);
      if (next) next.querySelector('input').focus();
    });

    form.addEventListener('input', function () { calculate(false); });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (calculate(true)) totalEl.closest('[data-result]').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    });

    syncRows();
  });
})();
