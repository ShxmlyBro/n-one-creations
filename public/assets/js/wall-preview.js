/* N One Creations: wall preview on /quote (no dependencies).
   Shows a design inside the printable area of a to-scale wall. Uploaded images are
   read in the browser only (object URL); nothing is sent to the server. */
(function () {
  'use strict';

  var root = document.querySelector('[data-wall-preview]');
  if (!root || !window.URL || !URL.createObjectURL) return;

  var T = window.nocT || function (s) { return s; };
  var MAX_BYTES = 15 * 1024 * 1024;
  var TYPES = ['image/png', 'image/jpeg'];
  var EXT = /\.(png|jpe?g)$/i;

  var wallW = Number(root.dataset.wallW);
  var wallH = Number(root.dataset.wallH);
  var margin = Number(root.dataset.margin);
  var rate = Number(root.dataset.rate);
  var printW = wallW - 2 * margin;           // 14 ft
  var printH = wallH - 2 * margin;           // 10 ft

  var q = function (sel) { return root.querySelector(sel); };
  var image = q('[data-wp-image]');
  var desc = q('[data-wp-desc]');
  var guides = q('[data-wp-guides]');
  var controls = q('[data-wp-controls]');
  var thumbs = Array.prototype.slice.call(root.querySelectorAll('[data-wp-sample]'));
  var fileInput = q('[data-wp-file]');
  var removeBtn = q('[data-wp-remove]');
  var nameEl = q('[data-wp-name]');
  var sizeEl = q('[data-wp-size]');
  var warnEl = q('[data-wp-warning]');
  var errorEl = q('[data-wp-error]');
  var useBtn = q('[data-wp-use]');
  var fitHelp = q('[data-wp-fit-help]');
  var drop = q('[data-wp-drop]');

  var state = { src: image.getAttribute('href'), name: thumbs[0] ? thumbs[0].dataset.name : '', w: 0, h: 0, uploaded: false, fit: 'meet', size: null };
  var uploadUrl = null;
  var loadToken = 0;

  controls.hidden = false;

  // Phones: zoom in on the marked wall so the measurements stay readable
  var svg = q('[data-wp-svg]');
  if (window.matchMedia && svg.dataset.viewNarrow) {
    var narrow = window.matchMedia('(max-width: 600px)');
    var setView = function () { svg.setAttribute('viewBox', narrow.matches ? svg.dataset.viewNarrow : svg.dataset.viewWide); };
    setView();
    if (narrow.addEventListener) narrow.addEventListener('change', setView); else if (narrow.addListener) narrow.addListener(setView);
  }

  var round2 = function (n) { return Math.round((n + Number.EPSILON) * 100) / 100; };
  var fmt = function (n) { return String(round2(n)); };

  /** Printed size of the design in feet, kept inside the printable area. */
  function printedSize(imgW, imgH, fit) {
    if (fit === 'slice') return { w: printW, h: printH };           // fills the area, edges cropped
    var r = imgW / imgH;
    return r >= printW / printH ? { w: printW, h: printW / r } : { w: printH * r, h: printH };
  }

  /** Pixels per inch of the image when printed at that size. */
  function ppi(imgW, imgH, fit) {
    if (fit === 'slice') {
      // Scaled up until it covers the whole area: the larger scale factor wins
      var inchesPerPixel = Math.max(printW * 12 / imgW, printH * 12 / imgH);
      return 1 / inchesPerPixel;
    }
    var s = printedSize(imgW, imgH, fit);
    return Math.min(imgW / (s.w * 12), imgH / (s.h * 12));
  }

  function render() {
    image.setAttribute('preserveAspectRatio', state.fit === 'slice' ? 'xMidYMid slice' : 'xMidYMid meet');
    if (!state.w || !state.h) { sizeEl.textContent = ''; return; }
    var s = printedSize(state.w, state.h, state.fit);
    var area = round2(round2(s.w) * round2(s.h));
    state.size = { w: round2(s.w), h: round2(s.h) };
    nameEl.textContent = state.name;
    sizeEl.textContent = T('Printed size: {w} ft × {h} ft = {area} sq ft, about Rs. {price} (printing only).',
      { w: fmt(s.w), h: fmt(s.h), area: fmt(area), price: Math.round(area * rate).toLocaleString('en-US') });
    desc.textContent = T('{name} shown {w} by {h} ft inside the {pw} by {ph} ft printable area of a {ww} by {wh} ft wall.',
      { name: state.name, w: fmt(s.w), h: fmt(s.h), pw: fmt(printW), ph: fmt(printH), ww: fmt(wallW), wh: fmt(wallH) });
    fitHelp.textContent = state.fit === 'slice'
      ? T('The design fills the whole printable area. Parts that do not fit are cropped, never printed on the border.')
      : T('The whole design is shown, scaled to fit inside the printable area.');

    warnEl.hidden = true;
    if (state.uploaded) {
      var p = Math.floor(ppi(state.w, state.h, state.fit));
      if (p < 15) {
        warnEl.textContent = T('This image is quite small for a wall this size ({ppi} pixels per inch when printed), so it may look blurry. If you have a larger version, use that. We will check your file before printing.', { ppi: p });
        warnEl.hidden = false;
      }
    }
  }

  function showError(msg) {
    errorEl.textContent = msg;
    errorEl.hidden = !msg;
  }

  /** Loads an image to learn its size, then shows it on the wall. */
  function show(src, name, uploaded, keepError) {
    var token = ++loadToken;
    var probe = new Image();
    probe.onload = function () {
      if (token !== loadToken) return;                // a newer choice was made meanwhile
      if (!probe.naturalWidth || !probe.naturalHeight) { probe.onerror(); return; }
      state = { src: src, name: name, w: probe.naturalWidth, h: probe.naturalHeight, uploaded: uploaded, fit: state.fit, size: null };
      image.setAttribute('href', src);
      if (!keepError) showError('');
      render();
    };
    probe.onerror = function () {
      if (token !== loadToken) return;
      var msg = uploaded ? T('That file could not be opened as an image. Please choose a PNG or JPG file.') : T('That sample could not be loaded. Please try another.');
      if (uploaded) clearUpload(false, true);   // go back to the first sample, keep the message
      showError(msg);
    };
    probe.src = src;
  }

  function press(btn) {
    thumbs.forEach(function (t) { t.setAttribute('aria-pressed', String(t === btn)); });
  }

  function clearUpload(keepView, keepError) {
    if (uploadUrl) { URL.revokeObjectURL(uploadUrl); uploadUrl = null; }
    removeBtn.hidden = true;
    fileInput.value = '';
    if (!keepView) { press(thumbs[0]); show(thumbs[0].dataset.wpSample, thumbs[0].dataset.name, false, keepError); }
  }

  function handleFile(file) {
    if (!file) return;
    var okType = TYPES.indexOf(file.type) !== -1 || (!file.type && EXT.test(file.name));
    if (!okType || !EXT.test(file.name)) {
      showError(T('Please choose a PNG or JPG image (.png, .jpg or .jpeg).'));
      return;
    }
    if (file.size > MAX_BYTES) {
      showError(T('That image is {mb} MB. Please use one under 15 MB.', { mb: (file.size / 1048576).toFixed(1) }));
      return;
    }
    if (uploadUrl) URL.revokeObjectURL(uploadUrl);
    uploadUrl = URL.createObjectURL(file);
    press(null);
    removeBtn.hidden = false;
    show(uploadUrl, T('Your design: {file}', { file: file.name }), true);
  }

  thumbs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (uploadUrl) clearUpload(true);      // switching to a sample discards the uploaded preview
      press(btn);
      show(btn.dataset.wpSample, btn.dataset.name, false);
    });
  });

  fileInput.addEventListener('change', function () { handleFile(fileInput.files && fileInput.files[0]); });
  removeBtn.addEventListener('click', function () { clearUpload(false); });

  root.querySelectorAll('[data-wp-fit]').forEach(function (r) {
    r.addEventListener('change', function () { if (r.checked) { state.fit = r.value; render(); } });
  });

  q('[data-wp-guides-toggle]').addEventListener('change', function (e) {
    guides.classList.toggle('is-hidden', !e.target.checked);
  });

  // Drag and drop onto the wall
  ['dragenter', 'dragover'].forEach(function (ev) {
    drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-dragging'); });
  });
  ['dragleave', 'drop'].forEach(function (ev) {
    drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('is-dragging'); });
  });
  drop.addEventListener('drop', function (e) {
    var f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
    handleFile(f);
  });

  // Copy the printed size into the existing quote calculator (wall 1)
  useBtn.addEventListener('click', function () {
    var form = document.querySelector('.quote-form');
    if (!form || !state.size) return;
    var w = form.querySelector('input[name="w[]"]');
    var h = form.querySelector('input[name="h[]"]');
    w.value = fmt(state.size.w);
    h.value = fmt(state.size.h);
    w.dispatchEvent(new Event('input', { bubbles: true }));
    var card = document.getElementById('calculator');
    if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    w.focus({ preventScroll: true });
  });

  show(state.src, state.name, false);
})();
