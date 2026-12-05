/* Light / dark mode toggle. The choice is saved in a cookie so the server can
   render the right theme on the next page load (no flash of the wrong colours). */
(function () {
  'use strict';
  var root = document.documentElement;
  var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

  function effective() {
    var t = root.getAttribute('data-theme');
    if (t === 'light' || t === 'dark') return t;
    return media && media.matches ? 'dark' : 'light';
  }
  function label() {
    var next = effective() === 'dark' ? 'light' : 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach(function (a) {
      var T = window.nocT || function (s) { return s; };
      a.setAttribute('aria-label', T(next === 'dark' ? 'Switch to dark mode' : 'Switch to light mode'));
    });
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-theme-toggle]');
    if (!a) return;
    e.preventDefault();
    var next = effective() === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    document.cookie = 'theme=' + next + '; path=/; max-age=31536000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
    label();
  });
  if (media && media.addEventListener) media.addEventListener('change', label);
  label();
})();
