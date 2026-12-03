/* Le Relief — espace équipe : petites aides (pas de données ici, tout est vérifié côté serveur) */
(function () {
  'use strict';
  document.addEventListener('change', function (e) {
    var s = e.target.closest('[data-autosubmit]');
    if (s && s.form) s.form.submit();
  });
  document.addEventListener('submit', function (e) {
    var f = e.target.closest('[data-confirm]');
    if (f && !window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
  });
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-copy]');
    if (c) {
      var inp = c.parentNode.querySelector('input');
      inp.select();
      var done = function () { c.textContent = 'Copié ✓'; };
      if (navigator.clipboard) navigator.clipboard.writeText(inp.value).then(done, function () { document.execCommand('copy'); done(); });
      else { document.execCommand('copy'); done(); }
      return;
    }
    if (e.target.closest('[data-print]')) { window.print(); return; }
    var tr = e.target.closest('tr[data-href]');
    if (tr && !e.target.closest('a,button,form,select,input')) window.location.href = tr.getAttribute('data-href');
  });
})();
