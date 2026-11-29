/* Offerte Wizard - instellingenpagina: tabs, velden die alleen bij een keuze verschijnen, kopieerknoppen. */
(function () {
  'use strict';
  var root = document.querySelector('.ow-admin');
  if (!root) { return; }
  root.classList.add('ow-js');

  var tabs = [].slice.call(root.querySelectorAll('.ow-tab'));
  var panels = [].slice.call(root.querySelectorAll('.ow-panel'));
  var KEY = 'ow_admin_tab';

  function remember(name) { try { localStorage.setItem(KEY, name); } catch (e) { /* opslag niet beschikbaar */ } }
  function recall() { try { return localStorage.getItem(KEY) || ''; } catch (e) { return ''; } }

  function show(name) {
    if (!panels.some(function (p) { return p.getAttribute('data-tab') === name; })) { name = tabs[0].getAttribute('data-tab'); }
    tabs.forEach(function (t) {
      var on = t.getAttribute('data-tab') === name;
      t.classList.toggle('is-active', on);
      t.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    panels.forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-tab') === name); });
    remember(name);
    try { history.replaceState(null, '', '#' + name); } catch (e) { /* geen history API */ }
  }
  tabs.forEach(function (t) {
    t.addEventListener('click', function (e) { e.preventDefault(); show(t.getAttribute('data-tab')); });
  });
  // Na het opslaan komt WordPress terug zonder #tab: dan de laatst gebruikte tab openen.
  show((location.hash || '').replace('#', '') || recall() || 'start');

  // Velden die alleen relevant zijn bij een bepaalde keuze.
  function value(name) {
    var el = root.querySelector('[name="ow_settings[' + name + ']"]');
    if (!el) { return ''; }
    return el.type === 'checkbox' ? (el.checked ? '1' : '0') : el.value;
  }
  function apply() {
    [].forEach.call(root.querySelectorAll('[data-show-if]'), function (row) {
      var rules;
      try { rules = JSON.parse(row.getAttribute('data-show-if')); } catch (e) { return; }
      var ok = rules.every(function (r) {
        var v = value(r[0]), t = String(r[1]);
        return t.charAt(0) === '!' ? v !== t.slice(1) : v === t;
      });
      row.classList.toggle('is-hidden', !ok);
    });
  }
  root.addEventListener('change', apply);
  root.addEventListener('input', apply);
  apply();

  // Kopieerknoppen bij de plaatsingsregels.
  [].forEach.call(root.querySelectorAll('.ow-copy'), function (b) {
    b.addEventListener('click', function () {
      var text = b.getAttribute('data-copy');
      var done = function () {
        var old = b.textContent;
        b.textContent = 'Gekopieerd';
        setTimeout(function () { b.textContent = old; }, 1500);
      };
      var fallback = function () {
        var ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) { /* niets */ }
        document.body.removeChild(ta);
        done();
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done, fallback);
      } else {
        fallback();
      }
    });
  });
}());
