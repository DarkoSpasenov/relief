/* RELIEF — interactions (navigation, ordinateurs 3D, cartes en relief, formulaire) */
(function () {
  'use strict';
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  /* ---------- configuration (site-config.js) ---------- */
  var cfg = window.DS_CONFIG || {};
  if (cfg.contactEmail) {
    document.querySelectorAll('[data-email]').forEach(function (a) {
      a.href = 'mailto:' + cfg.contactEmail; a.textContent = cfg.contactEmail;
    });
  }
  var form = document.querySelector('[data-form]');
  if (form && cfg.formspreeEndpoint) form.action = cfg.formspreeEndpoint;
  document.querySelectorAll('[data-year]').forEach(function (el) { el.textContent = new Date().getFullYear(); });

  /* ---------- textes affichés par le script, en français ou en allemand ---------- */
  var DE = /^de/i.test(document.documentElement.lang);
  var T = DE ? {
    months: ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
    dispo: function (n, m) { return 'Noch ' + n + (n > 1 ? ' freie Plätze' : ' freier Platz') + ' im ' + m; },
    page: 'Seite', pages: 'Seiten',
    badMail: 'Bitte eine gültige E-Mail angeben.', badName: 'Bitte Ihren Namen angeben.',
    sending: 'Wird gesendet…', fail: 'Das Senden hat nicht geklappt. Schreiben Sie uns direkt per E-Mail.'
  } : {
    months: ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
    dispo: function (n, m) { return n + (n > 1 ? ' places libres' : ' place libre') + ' en ' + m; },
    page: 'page', pages: 'pages',
    badMail: 'Il manque un e-mail valide.', badName: 'Il manque votre nom.',
    sending: 'Envoi en cours…', fail: 'Oups, l’envoi a échoué. Écrivez-nous directement par e-mail.'
  };

  /* ---------- places libres (site-config.js : disponibilite) ---------- */
  var dsp = cfg.disponibilite;
  if (dsp && +dsp.places > 0) {
    var mo = +dsp.mois >= 1 && +dsp.mois <= 12 ? +dsp.mois - 1 : (new Date().getMonth() + 1) % 12;
    var dtxt = T.dispo(+dsp.places, T.months[mo]);
    document.querySelectorAll('[data-dispo]').forEach(function (el) {
      el.querySelector('[data-dispo-txt]').textContent = dtxt; el.hidden = false;
    });
  }

  /* ---------- montagne 3D : chargée au premier geste (toucher, molette, souris, clavier, défilement)
     ou quelques secondes après le chargement. Avant, une image fixe de la même montagne s'affiche :
     la page apparaît tout de suite, même sur un téléphone lent. ---------- */
  var heroCanvas = document.querySelector('[data-hero-canvas]');
  /* l'image de la montagne arrive juste après le premier affichage du texte */
  if (heroCanvas) requestAnimationFrame(function () { setTimeout(function () {
    var im = new Image(), on = function () { document.documentElement.classList.add('poster-on'); };
    im.onload = on; im.onerror = on;
    im.src = (heroCanvas.getAttribute('data-src') || '').replace(/relief-3d[^/]*$/, '') +
      (window.matchMedia('(max-aspect-ratio: 3/4)').matches ? 'poster-m.webp' : 'poster-d.webp');
  }, 0); });
  if (heroCanvas && heroCanvas.getAttribute('data-src')) {
    var evs = ['pointerdown', 'touchstart', 'wheel', 'keydown', 'mousemove'];
    var go3d = function () {
      if (go3d.done) return; go3d.done = true;
      evs.forEach(function (e) { window.removeEventListener(e, go3d, { passive: true }); });
      var sc = document.createElement('script'); sc.type = 'module'; sc.src = heroCanvas.getAttribute('data-src');
      document.head.appendChild(sc);
    };
    window.reliefSkipIntro = !/[?&]build=/.test(location.search);   // la montagne arrive déjà construite (comme l'image)
    if (!window.reliefSkipIntro) go3d();
    else {
      evs.forEach(function (e) { window.addEventListener(e, go3d, { passive: true }); });
      window.addEventListener('load', function () { setTimeout(go3d, 6000); });
    }
  }

  /* ---------- images des réalisations et de l'équipe : chargées un écran avant d'arriver dessus,
     jamais pendant le premier affichage de la page ---------- */
  var lazies = [].slice.call(document.querySelectorAll('img[data-lz-src]'));
  var showImg = function (im) {
    if (im.getAttribute('data-lz-srcset')) im.srcset = im.getAttribute('data-lz-srcset');
    im.addEventListener('load', function () { if (window.reliefAskSnaps) window.reliefAskSnaps(); });
    im.src = im.getAttribute('data-lz-src'); im.removeAttribute('data-lz-src');
  };
  if ('IntersectionObserver' in window) {
    var lio = new IntersectionObserver(function (en) {
      en.forEach(function (x) { if (x.isIntersecting) { lio.unobserve(x.target); showImg(x.target); } });
    }, { rootMargin: '120% 0px 120% 0px' });
    window.addEventListener('load', function () { lazies.forEach(function (im) { lio.observe(im); }); });
  } else lazies.forEach(showImg);

  /* ---------- navigation ---------- */
  var nav = document.querySelector('[data-nav]');
  var toTop = document.querySelector('[data-to-top]');
  function onScroll() {
    if (nav) nav.classList.toggle('is-scrolled', window.scrollY > 20);
    if (toTop) toTop.classList.toggle('is-on', window.scrollY > window.innerHeight * 0.6);
  }
  /* ---------- téléphone : un écran par swipe, contenu centré verticalement ---------- */
  var snapMq = window.matchMedia('(max-width: 760px) and (prefers-reduced-motion: no-preference)');
  function docTop(el) { var y = 0; while (el) { y += el.offsetTop; el = el.offsetParent; } return y; }
  function q(s) { return document.querySelector(s); }
  /* hauteur fixe (barre d'adresse iPhone visible) : évite que les arrêts bougent quand la barre se replie */
  var probe;
  function stableH() {
    if (!probe) { probe = document.createElement('div'); probe.style.cssText = 'position:absolute;top:0;left:0;width:1px;height:100svh;visibility:hidden;pointer-events:none'; document.body.appendChild(probe); }
    return probe.offsetHeight || window.innerHeight;
  }
  var lastW = window.innerWidth;
  /* téléphone : la montée de la caméra 3D suit les écrans (même position du sommet sur tous les téléphones) */
  var snapYs = [];
  window.reliefProg = function () {
    if (!snapMq.matches || snapYs.length < 2) return null;
    var n = snapYs.length - 1, end = document.documentElement.scrollHeight - document.documentElement.clientHeight;
    /* chaque écran a sa hauteur de caméra ; le contact (dernier écran) s'arrête juste sous le sommet, le bas de page l'atteint */
    var ys = snapYs.concat([Math.max(end, snapYs[n] + 1)]);
    var fr = snapYs.map(function (_, i) { return i < n ? i / n : 0.93; });
    fr.push(1);
    var y = window.scrollY;
    if (y <= ys[0]) return 0;
    for (var i = 0; i < ys.length - 1; i++) {
      if (y < ys[i + 1]) return fr[i] + (fr[i + 1] - fr[i]) * (y - ys[i]) / Math.max(1, ys[i + 1] - ys[i]);
    }
    return 1;
  };
  /* Les arrêts sont de petits repères invisibles posés dans la page (et non les blocs eux-mêmes) :
     les blocs bougent avec le défilement (effets d'entrée), et un arrêt qui bouge fait « trembler »
     la page quand elle s'arrête. Les repères, eux, ne bougent jamais. */
  var marks = [], extra = [], snapKey = '';
  function layoutSnaps() {
    var faqHead = q('#faq .sec-head');
    if (!snapMq.matches) {
      marks.concat(extra).forEach(function (mk) { mk.remove(); }); marks = []; extra = []; snapYs = []; snapKey = '';
      document.querySelectorAll('.snap-pt').forEach(function (el) { el.classList.remove('snap-pt'); delete el.dataset.snapY; });
      if (faqHead) faqHead.style.marginBottom = '';
      return;
    }
    if (faqHead) faqHead.style.marginBottom = '';
    var navH = 76, vh = stableH(), avail = vh - navH;
    var climbs = document.querySelectorAll('.climb');
    var groups = [
      [q('.sommets .sec-head'), climbs[1]],
      [climbs[2], climbs[3]],
      [q('#services .wrap')], [q('#studio .wrap')], [q('#methode .wrap')], [q('#faq .wrap')],
      [q('.contact .contact-card')]
    ];
    var ys = [0], owners = [q('.hero')];
    groups.forEach(function (g) {
      var a = g[0], b = g[g.length - 1]; if (!a || !b) return;
      var h = docTop(b) + b.offsetHeight - docTop(a);
      var m = navH + Math.max(12, (avail - h) / 2);
      /* FAQ : titre collé sous le menu, questions en bas, le drapeau du sommet reste visible entre les deux */
      if (faqHead && a === q('#faq .wrap') && avail - h > 40) {
        faqHead.style.marginBottom = Math.round(parseFloat(getComputedStyle(faqHead).marginBottom) + avail - h - 100) + 'px';
        m = navH + 12;
      }
      /* contact : la carte descend en bas de l'écran, le drapeau du sommet reste visible au-dessus */
      if (a === q('.contact .contact-card')) m = navH + Math.max(12, avail - h - 20);
      ys.push(Math.max(0, docTop(a) - Math.round(m))); owners.push(a);
    });
    var key = ys.join(',') + '|' + document.documentElement.scrollHeight;
    if (key === snapKey) return;   // rien n'a changé : on ne touche à rien (sinon la page se recale)
    snapKey = key; snapYs = ys;
    while (marks.length < ys.length) { var mk = document.createElement('i'); mk.className = 'snap-mark'; mk.setAttribute('aria-hidden', 'true'); document.body.appendChild(mk); marks.push(mk); }
    while (marks.length > ys.length) marks.pop().remove();
    ys.forEach(function (y, i) {
      marks[i].style.top = y + 'px';
      if (owners[i]) { owners[i].classList.add('snap-pt'); owners[i].dataset.snapY = y; }
    });
    /* bas de page : un arrêt tout en bas, et sur petit téléphone des arrêts intermédiaires,
       sinon l'aimant ramène toujours au formulaire et on ne voit jamais le pied de page */
    extra.forEach(function (mk) { mk.remove(); }); extra = [];
    var endY = document.documentElement.scrollHeight - vh, lastY = ys[ys.length - 1], step = vh * 0.7;
    var stops = [];
    for (var y2 = lastY + step; y2 < endY - vh * 0.3; y2 += step) stops.push(y2);
    if (endY > lastY + 2) stops.push(endY);   // dernier arrêt : tout en bas (pied de page)
    stops.forEach(function (y3) {
      var mk2 = document.createElement('i'); mk2.className = 'snap-mark'; mk2.setAttribute('aria-hidden', 'true');
      mk2.style.top = Math.round(y3) + 'px'; document.body.appendChild(mk2); extra.push(mk2);
    });
  }
  var snapT; function askSnaps() { clearTimeout(snapT); snapT = setTimeout(layoutSnaps, 120); }
  window.reliefAskSnaps = askSnaps;
  window.addEventListener('resize', function () { if (window.innerWidth !== lastW) { lastW = window.innerWidth; askSnaps(); } }); window.addEventListener('load', layoutSnaps);
  if (snapMq.addEventListener) snapMq.addEventListener('change', layoutSnaps);
  document.querySelectorAll('img').forEach(function (im) { if (!im.complete) im.addEventListener('load', askSnaps); });
  /* après la première image affichée : le calcul des arrêts ne retarde pas l'affichage de la page */
  requestAnimationFrame(function () { setTimeout(function () { document.documentElement.classList.remove('cv-init'); layoutSnaps(); }, 0); });

  /* logo, flèche et liens du menu : défilement sans être bloqué par l'aimant des écrans */
  var root = document.documentElement, unlockT;
  function glideTo(y) {
    y = Math.max(0, Math.round(y));
    clearTimeout(unlockT);
    root.style.scrollSnapType = 'none';
    window.scrollTo({ top: y, behavior: reduce ? 'auto' : 'smooth' });
    var t0 = Date.now();
    (function wait() {
      if (Math.abs(window.scrollY - y) < 2 || Date.now() - t0 > 2500) { unlockT = setTimeout(function () { root.style.scrollSnapType = ''; }, 120); return; }
      requestAnimationFrame(wait);
    })();
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href^="#"], [data-to-top]');
    if (!a) return;
    var id = a.hasAttribute('data-to-top') ? 'top' : a.getAttribute('href').slice(1);
    if (!id) return;
    var y;
    if (id === 'top') y = 0;
    else {
      if (!snapMq.matches) return; /* ordinateur : défilement natif */
      var target = document.getElementById(id); if (!target) return;
      var pt = target.classList.contains('snap-pt') ? target : target.querySelector('.snap-pt');
      y = pt && pt.dataset.snapY ? +pt.dataset.snapY : docTop(target) - 80;
    }
    e.preventDefault();
    glideTo(y);
    if (history.replaceState) history.replaceState(null, '', id === 'top' ? location.pathname + location.search : '#' + id);
  });
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  var burger = document.querySelector('[data-burger]');
  var menu = document.querySelector('[data-menu]');
  if (burger && menu) {
    burger.addEventListener('click', function () {
      var open = burger.getAttribute('aria-expanded') === 'true';
      burger.setAttribute('aria-expanded', String(!open));
      menu.hidden = open;
      if (nav) nav.classList.toggle('is-scrolled', !open || window.scrollY > 20);
    });
    menu.addEventListener('click', function (e) {
      if (e.target.closest('a')) { burger.setAttribute('aria-expanded', 'false'); menu.hidden = true; }
    });
  }

  /* ---------- effets pilotés par le défilement ----------
     Chaque élément [data-scroll] reçoit deux variables CSS :
     --e : son entrée dans l'écran (0 = il arrive par le bas, 1 = il est en place)
     --p : sa traversée de l'écran (0 = il arrive, 1 = il est sorti par le haut)
     Les animations elles-mêmes sont dans relief.css. */
  var scrubbed = Array.prototype.slice.call(document.querySelectorAll('[data-scroll]'));
  if (!reduce && scrubbed.length) {
    var active = [], ticking = false;
    var clamp = function (v) { return v < 0 ? 0 : v > 1 ? 1 : v; };
    var ease = function (v) { return 1 - Math.pow(1 - v, 3); };
    var update = function () {
      ticking = false;
      var vh = window.innerHeight;
      for (var i = 0; i < active.length; i++) {
        var el = active[i], r = el.getBoundingClientRect();
        el.style.setProperty('--e', ease(clamp((vh * 0.98 - r.top) / (vh * 0.62))).toFixed(4));
        el.style.setProperty('--p', clamp((vh - r.top) / (vh + r.height)).toFixed(4));
      }
    };
    var ask = function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } };
    if ('IntersectionObserver' in window) {
      var sio = new IntersectionObserver(function (en) {
        en.forEach(function (x) {
          var k = active.indexOf(x.target);
          if (x.isIntersecting && k < 0) active.push(x.target);
          else if (!x.isIntersecting && k >= 0) {
            active.splice(k, 1);
            // sorti de l'écran : on fige l'état final du bon côté
            var above = x.boundingClientRect.top < 0;
            x.target.style.setProperty('--e', above ? '1' : '0'); x.target.style.setProperty('--p', above ? '1' : '0');
          }
        });
        ask();
      }, { rootMargin: '10% 0px 10% 0px' });
      scrubbed.forEach(function (el) { el.style.setProperty('--e', '0'); el.style.setProperty('--p', '0'); sio.observe(el); });
    } else active = scrubbed;
    window.addEventListener('scroll', ask, { passive: true });
    window.addEventListener('resize', ask);
    ask();
  }

  // l'ordinateur suit légèrement la souris
  if (finePointer && !reduce) {
    document.querySelectorAll('.laptop').forEach(function (lap) {
      var body = lap.querySelector('.laptop-3d');
      lap.addEventListener('mousemove', function (e) {
        var r = lap.getBoundingClientRect();
        body.style.setProperty('--mx', (((e.clientX - r.left) / r.width - 0.5) * 14).toFixed(2) + 'deg');
        body.style.setProperty('--my', ((0.5 - (e.clientY - r.top) / r.height) * 8).toFixed(2) + 'deg');
      });
      lap.addEventListener('mouseleave', function () { body.style.setProperty('--mx', '0deg'); body.style.setProperty('--my', '0deg'); });
    });
  }

  /* ---------- cartes en relief (tilt) ---------- */
  if (finePointer && !reduce) {
    document.querySelectorAll('[data-tilt]').forEach(function (el) {
      var target = el.querySelector('.card3d-in') || el;
      el.addEventListener('mousemove', function (e) {
        var r = el.getBoundingClientRect();
        var px = (e.clientX - r.left) / r.width, py = (e.clientY - r.top) / r.height;
        target.style.setProperty('--ry', ((px - 0.5) * 12).toFixed(2) + 'deg');
        target.style.setProperty('--rx', ((0.5 - py) * 10).toFixed(2) + 'deg');
        target.style.setProperty('--gx', (px * 100).toFixed(1) + '%');
        target.style.setProperty('--gy', (py * 100).toFixed(1) + '%');
      });
      el.addEventListener('mouseleave', function () {
        target.style.setProperty('--rx', '0deg'); target.style.setProperty('--ry', '0deg');
      });
    });
  }

  /* titre : les mots montent un par un : script en ligne juste après le <h1> (index.html),
     pour que le titre s'affiche découpé dès la première image */

  /* ---------- boutons aimantés ---------- */
  if (finePointer && !reduce) {
    document.querySelectorAll('.btn').forEach(function (b) {
      b.addEventListener('mousemove', function (e) {
        var r = b.getBoundingClientRect();
        b.style.transform = 'translate(' + ((e.clientX - r.left - r.width / 2) * 0.22).toFixed(1) + 'px,' + ((e.clientY - r.top - r.height / 2) * 0.3).toFixed(1) + 'px)';
      });
      b.addEventListener('mouseleave', function () { b.style.transform = ''; });
    });
  }

  /* ---------- formulaire : 5 questions, une par écran (Formspree) ---------- */
  if (form && form.hasAttribute('data-quiz')) {
    var steps = [].slice.call(form.querySelectorAll('[data-q-step]'));
    var done = form.querySelector('[data-q-done]');
    var status = form.querySelector('[data-form-status]');
    var qn = form.querySelector('[data-q-n]'), qbar = form.querySelector('[data-q-bar]');
    var range = form.querySelector('[data-q-range]'), qval = form.querySelector('[data-q-val]'), qunit = form.querySelector('[data-q-unit]');
    var at = 0, navKey = false;
    var go = function (n, noFocus) {
      at = Math.max(0, Math.min(steps.length - 1, n));
      steps.forEach(function (st, i) {
        st.classList.toggle('is-on', i === at); st.classList.toggle('is-past', i < at);
        st.toggleAttribute('inert', i !== at);
      });
      done.toggleAttribute('inert', true);
      form.setAttribute('data-at', at);
      qn.textContent = at + 1; qbar.style.transform = 'scaleX(' + ((at + 1) / steps.length) + ')';
      if (!noFocus) setTimeout(function () {
        var f = steps[at].querySelector('input:checked') || steps[at].querySelector('input:not([type=hidden]):not(.hp),textarea');
        if (f) f.focus({ preventScroll: true });
      }, 420);
    };
    var paint = function () {
      var v = +range.value, pc = (v - range.min) / (range.max - range.min) * 100;
      range.style.setProperty('--v', pc + '%');
      qval.textContent = v >= +range.max ? range.max + '+' : v;
      qunit.textContent = v > 1 ? T.pages : T.page;
    };
    range.addEventListener('input', paint); paint();
    /* un choix = on passe à la question suivante (pas avec les flèches du clavier) */
    form.addEventListener('keydown', function (e) {
      navKey = /^Arrow/.test(e.key);
      if (e.key === 'Enter' && e.target.type === 'radio') { e.preventDefault(); e.target.checked = true; go(at + 1); }
      if (e.key === 'Enter' && e.target === range) { e.preventDefault(); go(at + 1); }
    });
    form.addEventListener('pointerdown', function () { navKey = false; });
    form.addEventListener('change', function (e) {
      if (e.target.type !== 'radio' || navKey) return;
      setTimeout(function () { go(at + 1); }, 260);
    });
    form.querySelector('[data-q-next]').addEventListener('click', function () { go(at + 1); });
    form.querySelector('[data-q-back]').addEventListener('click', function () { go(at - 1); });
    /* « Nos voies » : le type de site est déjà choisi, on démarre à la question 2 */
    [].forEach.call(document.querySelectorAll('[data-projet]'), function (a) {
      a.addEventListener('click', function () {
        var r = form.querySelector('input[name="projet"][value="' + a.getAttribute('data-projet') + '"]');
        if (r) { r.checked = true; go(1, true); }
      });
    });
    go(0, true);

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var bad = null;
      [].forEach.call(steps[steps.length - 1].querySelectorAll('[required]'), function (f) {
        var ok = f.checkValidity(); f.classList.toggle('is-bad', !ok); if (!ok && !bad) bad = f;
      });
      if (bad) { status.textContent = bad.type === 'email' ? T.badMail : T.badName; bad.focus(); return; }
      var btn = form.querySelector('button[type="submit"]');
      btn.disabled = true; status.textContent = T.sending;
      var data = new FormData(form);
      if (+range.value >= +range.max) data.set('pages', range.max + ' ou plus');   // en français pour la boîte mail
      fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } })
        .then(function (r) {
          if (!r.ok) throw new Error();
          status.textContent = '';
          steps.forEach(function (st) { st.classList.remove('is-on'); st.classList.add('is-past'); st.setAttribute('inert', ''); });
          done.removeAttribute('inert'); done.classList.add('is-on');
          form.classList.add('is-sent'); qbar.style.transform = 'scaleX(1)';
        })
        .catch(function () { status.textContent = T.fail; })
        .then(function () { btn.disabled = false; });
    });
  }
})();
