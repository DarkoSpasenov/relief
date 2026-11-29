/* RELIEF — mouvement (préchargeur, défilement doux, révélations, curseur) */
(function () {
  'use strict';
  var root = document.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  /* ---------- préchargeur : l'altitude monte de 560 à 4480 m, puis le rideau se lève ---------- */
  var pl = document.querySelector('.pl');
  if (pl) {
    if (!root.classList.contains('pl-run')) pl.remove();
    else {
      var n = pl.querySelector('[data-pl-n]'), t0 = performance.now();
      (function count(now) {
        var k = Math.min(1, (now - t0) / 1150), e = 1 - Math.pow(1 - k, 3);
        n.textContent = String(Math.round(560 + (4480 - 560) * e)).replace(/\B(?=(\d{3})+$)/g, ' ');
        if (k < 1) requestAnimationFrame(count);
      })(t0);
      setTimeout(function () { root.classList.add('pl-done'); }, 2600);
      setTimeout(function () { pl.remove(); }, 2700);
    }
  }

  /* ---------- défilement doux à la souris (ordinateur uniquement : le téléphone garde ses arrêts écran par écran) ---------- */
  var lenis = null;
  if (fine && !reduce && window.Lenis) {
    lenis = new window.Lenis({ duration: 1.15, easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); }, wheelMultiplier: 0.95 });
    (function raf(time) { lenis.raf(time); requestAnimationFrame(raf); })(performance.now());
    window.reliefLenis = lenis;
    /* liens internes : glisse douce jusqu'à la section */
    document.addEventListener('click', function (e) {
      var a = e.target.closest('a[href^="#"], [data-to-top]');
      if (!a) return;
      var id = a.hasAttribute('data-to-top') ? 'top' : a.getAttribute('href').slice(1);
      if (!id) return;
      var target = id === 'top' ? 0 : document.getElementById(id);
      if (target === null) return;
      e.preventDefault(); e.stopPropagation();   // relief-ui.js ne fait pas sa propre glisse
      lenis.scrollTo(target, { offset: id === 'top' ? 0 : -90, duration: 1.6 });
      if (history.replaceState) history.replaceState(null, '', id === 'top' ? location.pathname + location.search : '#' + id);
    }, true);
  }

  /* ---------- titres : chaque ligne est dévoilée par un bloc rouge qui passe ---------- */
  var reveals = Array.prototype.slice.call(document.querySelectorAll('[data-reveal]'));
  reveals.forEach(function (el) {
    var lines = el.querySelectorAll('.ln');
    if (!lines.length) {   // titre d'une seule ligne : on l'enveloppe
      var ln = document.createElement('span'); ln.className = 'ln';
      while (el.firstChild) ln.appendChild(el.firstChild);
      el.appendChild(ln); lines = [ln];
    }
    Array.prototype.forEach.call(lines, function (ln, i) {
      var inner = document.createElement('span'); inner.className = 'ln-in';
      while (ln.firstChild) inner.appendChild(ln.firstChild);
      ln.appendChild(inner);
      var blk = document.createElement('i'); blk.className = 'blk'; blk.setAttribute('aria-hidden', 'true');
      ln.appendChild(blk);
      ln.style.setProperty('--i', i);
    });
  });
  if (reduce || !('IntersectionObserver' in window)) reveals.forEach(function (el) { el.classList.add('is-in'); });
  else {
    root.classList.add('rv-on');
    var io = new IntersectionObserver(function (en) {
      en.forEach(function (x) { if (x.isIntersecting) { x.target.classList.add('is-in'); io.unobserve(x.target); } });
    }, { rootMargin: '0px 0px -12% 0px', threshold: 0.2 });
    reveals.forEach(function (el) { io.observe(el); });
  }

  /* services : les lignes se tracent et montent en cascade */
  var voies = document.querySelector('.voies');
  if (voies) {
    voies.querySelectorAll('.voies-list li').forEach(function (li, i) { li.style.setProperty('--i', i); });
    if (reduce || !('IntersectionObserver' in window)) voies.classList.add('is-in');
    else {
      voies.classList.add('vo-on');
      var vio = new IntersectionObserver(function (en) { if (en[0].isIntersecting) { voies.classList.add('is-in'); vio.disconnect(); } }, { threshold: 0.15 });
      vio.observe(voies);
    }
  }

  /* ---------- curseur : un point rouge et un anneau qui suit en douceur ---------- */
  if (fine && !reduce) {
    var cur = document.createElement('div'); cur.className = 'cur'; cur.setAttribute('aria-hidden', 'true');
    cur.innerHTML = '<i></i><b></b>';
    document.body.appendChild(cur);
    var dot = cur.firstChild, ring = cur.lastChild;
    var mx = -100, my = -100, rx = -100, ry = -100, shown = false, last = 0;
    window.addEventListener('mousemove', function (e) {
      mx = e.clientX; my = e.clientY;
      if (!shown) { shown = true; rx = mx; ry = my; cur.classList.add('is-on'); }
      dot.style.transform = 'translate3d(' + mx + 'px,' + my + 'px,0)';
    }, { passive: true });
    document.addEventListener('mouseleave', function () { shown = false; cur.classList.remove('is-on'); });
    document.addEventListener('mouseover', function (e) {
      var hot = e.target.closest('a, button, summary, input, textarea, .laptop');
      cur.classList.toggle('is-hot', !!hot);
    });
    (function loop(now) {
      var dt = last ? Math.min(0.05, (now - last) / 1000) : 0.016; last = now;
      var k = 1 - Math.exp(-dt / 0.085);
      rx += (mx - rx) * k; ry += (my - ry) * k;
      ring.style.transform = 'translate3d(' + rx.toFixed(1) + 'px,' + ry.toFixed(1) + 'px,0)';
      requestAnimationFrame(loop);
    })(performance.now());
  }
})();
