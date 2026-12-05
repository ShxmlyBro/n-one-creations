/* N One Creations: booking calendar and step-by-step form (no dependencies).
   Without JavaScript the form still works: plain date input + one long form.
   The server re-checks availability on submit, so this is only for convenience. */
(function () {
  'use strict';

  var T = window.nocT || function (s) { return s; };
  var SI = window.nocLang === 'si';
  var MONTHS = SI
    ? ['ජනවාරි', 'පෙබරවාරි', 'මාර්තු', 'අප්‍රේල්', 'මැයි', 'ජූනි', 'ජූලි', 'අගෝස්තු', 'සැප්තැම්බර්', 'ඔක්තෝබර්', 'නොවැම්බර්', 'දෙසැම්බර්']
    : ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  var DAYS = SI
    ? ['ඉරිදා', 'සඳුදා', 'අඟහරුවාදා', 'බදාදා', 'බ්‍රහස්පතින්දා', 'සිකුරාදා', 'සෙනසුරාදා']
    : ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  var DOW = SI ? ['ඉ', 'ස', 'අ', 'බ', 'බ්‍ර', 'සි', 'සෙ'] : ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
  var STATUS_TEXT = { available: T('available'), booked: T('already booked'), blocked: T('unavailable'), closed: T('closed'), unavailable: T('not bookable') };

  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function ymd(y, m, d) { return y + '-' + pad(m + 1) + '-' + pad(d); }
  function parse(s) { var p = s.split('-'); return { y: +p[0], m: +p[1] - 1, d: +p[2] }; }
  function longDate(s) {
    var p = parse(s), dt = new Date(Date.UTC(p.y, p.m, p.d));
    if (SI) return p.y + ' ' + MONTHS[p.m] + ' ' + p.d + ', ' + DAYS[dt.getUTCDay()];
    return DAYS[dt.getUTCDay()] + ', ' + p.d + ' ' + MONTHS[p.m] + ' ' + p.y;
  }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }

  /* ---------- Calendar ---------- */
  function Calendar(picker) {
    this.picker = picker;
    this.input = picker.querySelector('input[name="date"]');
    this.box = picker.querySelector('[data-calendar]');
    this.min = picker.dataset.min;
    this.max = picker.dataset.max;
    this.noticeBefore = picker.dataset.noticeBefore || '';
    this.notice = picker.querySelector('[data-notice]');
    this.ref = picker.dataset.ref || '';
    this.sig = picker.dataset.sig || '';
    this.cache = {};
    this.onChange = function () {};

    var start = parse(this.input.value && this.input.value >= this.min ? this.input.value : this.min);
    this.y = start.y; this.m = start.m;

    // Replace the plain date input with the calendar (the input stays as the form value;
    // its label and help text remain visible above the calendar)
    this.input.type = 'hidden';
    this.box.hidden = false;
    this.build();
    this.load();
  }

  Calendar.prototype.build = function () {
    var self = this;
    this.box.innerHTML = '';
    var head = el('div', 'cal-head');
    this.prev = el('button', 'icon-btn cal-nav'); this.prev.type = 'button'; this.prev.setAttribute('aria-label', T('Previous month')); this.prev.innerHTML = '&#8249;';
    this.next = el('button', 'icon-btn cal-nav'); this.next.type = 'button'; this.next.setAttribute('aria-label', T('Next month')); this.next.innerHTML = '&#8250;';
    this.title = el('h2', 'cal-title'); this.title.setAttribute('aria-live', 'polite');
    head.append(this.prev, this.title, this.next);
    this.prev.addEventListener('click', function () { self.shift(-1); });
    this.next.addEventListener('click', function () { self.shift(1); });

    var dow = el('div', 'cal-dow');
    DOW.forEach(function (d, i) { var s = el('span', null, d); s.title = DAYS[i]; s.setAttribute('aria-hidden', 'true'); dow.appendChild(s); });

    this.grid = el('div', 'cal-grid');
    this.grid.setAttribute('role', 'group');
    this.status = el('p', 'cal-status'); this.status.setAttribute('role', 'status');

    var legend = el('div', 'cal-legend');
    [['available', 'Available'], ['notice', 'Short notice, call us first'], ['selected', 'Selected'], ['booked', 'Booked / unavailable']].forEach(function (k) {
      var s = el('span'); s.append(el('i', 'lg lg-' + k[0]), T(k[1])); legend.appendChild(s);
    });

    this.box.append(head, dow, this.grid, this.status, legend);
    this.grid.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-date]');
      if (b && !b.disabled) self.select(b.dataset.date);
    });
    this.grid.addEventListener('keydown', function (e) { self.keys(e); });
  };

  Calendar.prototype.monthKey = function () { return this.y + '-' + pad(this.m + 1); };

  Calendar.prototype.shift = function (delta) {
    this.m += delta;
    if (this.m < 0) { this.m = 11; this.y--; }
    if (this.m > 11) { this.m = 0; this.y++; }
    this.load();
  };

  Calendar.prototype.load = function () {
    var self = this, key = this.monthKey();
    this.title.textContent = MONTHS[this.m] + ' ' + this.y;
    this.prev.disabled = key <= this.min.slice(0, 7);
    this.next.disabled = key >= this.max.slice(0, 7);
    if (this.cache[key]) { this.render(this.cache[key]); return; }

    this.grid.setAttribute('aria-busy', 'true');
    this.grid.classList.add('is-loading');
    this.status.textContent = T('Loading available dates...');
    var url = '/api/availability?month=' + key + (this.ref ? '&ref=' + encodeURIComponent(this.ref) + '&sig=' + encodeURIComponent(this.sig) : '');
    fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (data) {
        self.cache[key] = data.days;
        if (data.notice_before) self.noticeBefore = data.notice_before;
        if (key === self.monthKey()) self.render(data.days);
      })
      .catch(function () {
        self.grid.classList.remove('is-loading');
        self.grid.removeAttribute('aria-busy');
        self.grid.innerHTML = '';
        self.status.innerHTML = '';
        self.status.append(T('We couldn\'t load available dates.') + ' ');
        var retry = el('button', 'link-btn', T('Try again')); retry.type = 'button';
        retry.addEventListener('click', function () { self.load(); });
        self.status.appendChild(retry);
      });
  };

  Calendar.prototype.render = function (days) {
    var self = this;
    this.grid.classList.remove('is-loading');
    this.grid.removeAttribute('aria-busy');
    this.grid.setAttribute('aria-label', MONTHS[this.m] + ' ' + this.y);
    this.grid.innerHTML = '';
    var first = new Date(Date.UTC(this.y, this.m, 1)).getUTCDay();
    var count = new Date(Date.UTC(this.y, this.m + 1, 0)).getUTCDate();
    for (var i = 0; i < first; i++) this.grid.appendChild(el('span', 'cal-pad'));
    var available = 0, focusable = null;
    for (var d = 1; d <= count; d++) {
      var date = ymd(this.y, this.m, d), st = days[date] || 'unavailable';
      var b = el('button', 'cal-day is-' + st, String(d));
      var notice = st === 'available' && date < this.noticeBefore;
      if (notice) b.classList.add('is-notice');
      b.type = 'button';
      b.dataset.date = date;
      b.disabled = st !== 'available';
      b.tabIndex = -1;
      var sel = date === this.input.value;
      if (sel) { b.classList.add('is-selected'); b.setAttribute('aria-pressed', 'true'); }
      b.setAttribute('aria-label', longDate(date) + ', ' + (sel ? T('selected') : STATUS_TEXT[st]) + (notice ? ', ' + T('short notice') : ''));
      if (st === 'available') { available++; if (!focusable || sel) focusable = b; }
      this.grid.appendChild(b);
    }
    if (focusable) focusable.tabIndex = 0;
    this.status.textContent = available ? '' : T('No available dates this month. Try the next month.');
  };

  Calendar.prototype.keys = function (e) {
    var move = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
    if (!move) return;
    e.preventDefault();
    var buttons = Array.prototype.slice.call(this.grid.querySelectorAll('button[data-date]'));
    var idx = buttons.indexOf(document.activeElement);
    for (var i = idx + move; i >= 0 && i < buttons.length; i += move) {
      if (!buttons[i].disabled) {
        buttons.forEach(function (b) { b.tabIndex = -1; });
        buttons[i].tabIndex = 0;
        buttons[i].focus();
        return;
      }
    }
  };

  Calendar.prototype.select = function (date) {
    this.input.value = date;
    var key = this.monthKey();
    if (this.cache[key]) this.render(this.cache[key]);
    var btn = this.grid.querySelector('[data-date="' + date + '"]');
    if (btn) btn.focus();
    if (this.notice) this.notice.hidden = !(date < this.noticeBefore);
    var err = this.picker.querySelector('#date-error');
    if (err) err.remove();
    this.onChange(date);
  };

  /* ---------- Wire up every picker on the page ---------- */
  var pickers = [];
  document.querySelectorAll('[data-picker]').forEach(function (p) {
    if (!window.fetch) return;
    pickers.push(new Calendar(p));
  });

  /* ---------- Step-by-step booking form ---------- */
  var form = document.querySelector('[data-book-form]');
  if (!form) return;

  var cal = pickers[0];
  var steps = Array.prototype.slice.call(form.querySelectorAll('[data-step]'));
  var stepper = form.querySelector('[data-stepper]');
  var review = form.querySelector('[data-review]');
  var rate = Number(form.dataset.rate);
  var sumDate = document.querySelector('[data-sum-date]');
  var sumTime = document.querySelector('[data-sum-time]');
  var sumEst = document.querySelector('[data-sum-estimate]');
  var current = 1;

  form.querySelectorAll('[data-js-only]').forEach(function (n) { n.hidden = false; });
  stepper.hidden = false;

  function field(name) { return form.elements[name]; }
  function timeLabel(v) {
    if (!v) return '';
    var h = +v.slice(0, 2), m = v.slice(3);
    if (SI) return (h < 12 ? 'පෙ.ව.' : 'ප.ව.') + ' ' + (h % 12 || 12) + ':' + m;
    return (h % 12 || 12) + ':' + m + ' ' + (h < 12 ? 'am' : 'pm');
  }
  function districtLabel() { var s = field('district'); return s.selectedIndex > 0 ? s.options[s.selectedIndex].text : s.value; }
  function checkedTime() { var c = form.querySelector('input[name="time"]:checked'); return c ? c.value : ''; }

  function updateSummary() {
    var date = field('date').value, time = checkedTime(), area = field('area').value.trim();
    sumDate.textContent = date ? longDate(date) : T('Not chosen yet');
    sumTime.textContent = time ? timeLabel(time) : T('Not chosen yet');
    if (/^\d{1,5}(\.\d{1,2})?$/.test(area) && +area > 0) {
      sumEst.textContent = T('{amount} + transport', { amount: 'Rs. ' + Math.round(+area * rate).toLocaleString('en-US') });
    } else {
      sumEst.textContent = T('{rate} per sq ft', { rate: 'Rs. ' + rate });
    }
  }

  function showError(container, msg) {
    var p = container.querySelector('.js-error');
    if (!p) { p = el('p', 'field-error js-error'); container.appendChild(p); }
    p.textContent = msg;
  }
  function clearErrors(stepEl) { stepEl.querySelectorAll('.js-error').forEach(function (n) { n.remove(); }); }

  function validStep(n) {
    var stepEl = steps[n - 1];
    clearErrors(stepEl);
    if (n === 1) {
      var ok = true;
      if (!field('date').value) { showError(stepEl.querySelector('.picker-date'), T('Please choose an available date.')); ok = false; }
      if (!checkedTime()) { showError(stepEl.querySelector('[data-slots]'), T('Please choose a start time.')); ok = false; }
      return ok;
    }
    if (n === 2) {
      var phone = field('phone');
      var digits = phone.value.replace(/[\s\-().]/g, '');
      phone.setCustomValidity(/^(?:\+94|0094|94|0)?[1-9]\d{8}$/.test(digits) ? '' : T('Please enter a valid Sri Lankan phone number, e.g. 077 123 4567.'));
      var invalid = Array.prototype.slice.call(stepEl.querySelectorAll('input, select, textarea')).filter(function (f) { return !f.checkValidity(); });
      invalid.forEach(function (f) { f.setAttribute('aria-invalid', 'true'); });
      if (invalid.length) { invalid[0].reportValidity(); invalid[0].focus(); return false; }
      return true;
    }
    return true;
  }

  function buildReview() {
    var rows = [
      [T('Date'), longDate(field('date').value)],
      [T('Start time'), timeLabel(checkedTime())],
      [T('Name'), field('name').value],
      [T('Phone'), field('phone').value],
      [T('Email'), field('email').value || T('Not given')],
      [T('Location'), field('address').value + ', ' + districtLabel()],
      [T('Wall area'), field('area').value ? T('{n} sq ft', { n: field('area').value }) : T('Not given')],
      [T('Notes'), field('notes').value || '-']
    ];
    review.innerHTML = '';
    rows.forEach(function (r) {
      var row = el('div');
      row.append(el('dt', null, r[0]), el('dd', null, r[1]));
      review.appendChild(row);
    });
    var edit = el('div', 'review-edit');
    var b1 = el('button', 'link-btn', T('Change date or time')); b1.type = 'button'; b1.addEventListener('click', function () { go(1); });
    var b2 = el('button', 'link-btn', T('Change details')); b2.type = 'button'; b2.addEventListener('click', function () { go(2); });
    edit.append(b1, b2);
    review.appendChild(edit);
    review.hidden = false;
  }

  function go(n, skipFocus) {
    current = n;
    steps.forEach(function (s, i) { s.hidden = i !== n - 1; });
    stepper.querySelectorAll('[data-stepper-item]').forEach(function (li) {
      var k = +li.dataset.stepperItem;
      li.classList.toggle('is-done', k < n);
      if (k === n) li.setAttribute('aria-current', 'step'); else li.removeAttribute('aria-current');
    });
    if (n === 3) buildReview();
    if (!skipFocus) {
      var legend = steps[n - 1].querySelector('.step-title');
      legend.setAttribute('tabindex', '-1');
      legend.focus({ preventScroll: true });
      form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  form.addEventListener('click', function (e) {
    if (e.target.closest('[data-next]')) { if (validStep(current)) go(current + 1); }
    if (e.target.closest('[data-back]')) go(current - 1);
  });
  form.addEventListener('input', function (e) {
    if (e.target.getAttribute('aria-invalid') && e.target.checkValidity()) e.target.removeAttribute('aria-invalid');
    updateSummary();
  });
  form.addEventListener('change', updateSummary);
  if (cal) cal.onChange = function () { clearErrors(steps[0]); updateSummary(); };

  var submitting = false;
  form.addEventListener('submit', function (e) {
    if (submitting || !validStep(1) || !validStep(2)) { e.preventDefault(); if (!submitting) go(!validStep(1) ? 1 : 2); return; }
    submitting = true;
    var btn = form.querySelector('[data-submit]');
    btn.disabled = true;
    btn.textContent = T('Sending...');
  });

  // Start on the step that has a server error, otherwise step 1
  var start = 1;
  if (form.querySelector('[data-step="2"] [aria-invalid="true"]')) start = 2;
  if (form.querySelector('[data-step="1"] .field-error')) start = 1;
  updateSummary();
  go(start, true);
  var alertBox = form.querySelector('[data-form-alert]');
  if (alertBox) alertBox.focus();
})();
