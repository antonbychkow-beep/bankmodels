/* WPBakery editing screens: buttons "Link" and "Bold" above the text fields of the Prime Encounters blocks.
   Without this file the fields still work, links can be typed as HTML. */
(function () {
  'use strict';
  var FIELD = /(^|_)(lead|note|text)$/;
  function ours(t) {
    if (t.tagName !== 'TEXTAREA' || !FIELD.test(t.name || '')) return false;
    var row = t.closest('[data-param_settings]');
    return !!row && row.getAttribute('data-param_settings').indexOf('press Link') > -1 || !!t.closest('.vc_param_group-list, .vc_param_group-wrapper');
  }
  function addBar(t) {
    var prev = t.previousElementSibling;
    if (prev && prev.classList.contains('pe-tb')) return;
    var bar = document.createElement('div');
    bar.className = 'pe-tb';
    [['link', 'Link'], ['bold', 'Bold']].forEach(function (b) {
      var x = document.createElement('button');
      x.type = 'button'; x.setAttribute('data-pe', b[0]); x.textContent = b[1]; bar.appendChild(x);
    });
    t.parentNode.insertBefore(bar, t);
  }
  function scan() { Array.prototype.forEach.call(document.querySelectorAll('textarea'), function (t) { if (ours(t)) addBar(t); }); }
  var wait;
  new MutationObserver(function () { clearTimeout(wait); wait = setTimeout(scan, 150); }).observe(document.documentElement, { childList: true, subtree: true });
  // the field must keep its selection when a button is pressed
  document.addEventListener('mousedown', function (e) { if (e.target.closest && e.target.closest('.pe-tb button')) e.preventDefault(); });
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.pe-tb button');
    if (!b) return;
    e.preventDefault(); e.stopPropagation();
    var t = b.parentNode.nextElementSibling;
    if (!t || t.tagName !== 'TEXTAREA') return;
    var a = t.selectionStart, z = t.selectionEnd, words = t.value.slice(a, z), out;
    if (!words.trim()) { window.alert('First select the words in the text.'); return; }
    if (b.getAttribute('data-pe') === 'link') {
      var u = window.prompt('Address of the page, for example /articles/ or https://...', '');
      if (!u || !u.trim()) return;
      u = u.trim().replace(/"/g, '%22').replace(/</g, '%3C').replace(/>/g, '%3E');
      if (/^www\./i.test(u)) u = 'https://' + u;
      out = '<a href="' + u + '">' + words + '</a>';
    } else { out = '<strong>' + words + '</strong>'; }
    t.value = t.value.slice(0, a) + out + t.value.slice(z);
    t.focus(); t.setSelectionRange(a, a + out.length);
    if (window.jQuery) { window.jQuery(t).trigger('input').trigger('change'); }
    else { t.dispatchEvent(new Event('input', { bubbles: true })); t.dispatchEvent(new Event('change', { bubbles: true })); }
  }, true);
})();
