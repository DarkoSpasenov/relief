/* LE RELIEF — version artistique
   Tout le décor (montagnes à facettes, soleil, courbes de niveau) est dessiné ici en SVG,
   à la taille exacte de chaque bloc, puis redessiné si la largeur de l'écran change.
   Rien à télécharger : pas d'image de fond, juste du code. */
(function () {
  'use strict';
  var DE = /^de/i.test(document.documentElement.lang);   // version allemande (/de/)
  function tr(fr, de) { return DE ? de : fr; }
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var NS = 'http://www.w3.org/2000/svg';
  var C = {
    snow: '#F6F9FA', ink: '#0F1B26', red: '#DA291C',
    b1: '#E8F1F6', b2: '#D2E3ED', b3: '#ABC8DB', b4: '#7FA6C2', b5: '#4E789B', b6: '#2B4E70', b7: '#16304A'
  };

  /* ---------- outils ---------- */
  function rng(seed) { var a = seed >>> 0; return function () { a = (a + 0x6D2B79F5) >>> 0; var t = a; t = Math.imul(t ^ (t >>> 15), t | 1); t ^= t + Math.imul(t ^ (t >>> 7), t | 61); return ((t ^ (t >>> 14)) >>> 0) / 4294967296; }; }
  function noise(seed) {
    var r = rng(seed), P = new Float32Array(512); for (var i = 0; i < 512; i++) P[i] = r();
    function h(x, y) { return P[((x * 73856093) ^ (y * 19349663)) & 511]; }
    function s(t) { return t * t * (3 - 2 * t); }
    function n(x, y) {
      var xi = Math.floor(x), yi = Math.floor(y), xf = s(x - xi), yf = s(y - yi);
      var a = h(xi, yi), b = h(xi + 1, yi), c = h(xi, yi + 1), d = h(xi + 1, yi + 1);
      return a + (b - a) * xf + (c - a) * yf + (a - b - c + d) * xf * yf;
    }
    return function (x, y) { return n(x, y) * 0.55 + n(x * 2.1 + 17, y * 2.1 + 9) * 0.3 + n(x * 4.3 + 31, y * 4.3 + 5) * 0.15; };
  }
  function hex(c) { return [parseInt(c.substr(1, 2), 16), parseInt(c.substr(3, 2), 16), parseInt(c.substr(5, 2), 16)]; }
  function mix(a, b, t) { var A = hex(a), B = hex(b); return 'rgb(' + A.map(function (v, i) { return Math.round(v + (B[i] - v) * t); }).join(',') + ')'; }
  function f1(v) { return Math.round(v * 10) / 10; }
  function el(tag, attrs, parent) { var e = document.createElementNS(NS, tag); for (var k in attrs) e.setAttribute(k, attrs[k]); if (parent) parent.appendChild(e); return e; }

  /* courbes de niveau (marching squares) */
  function contours(W, H, cell, field, levels) {
    var nx = Math.ceil(W / cell) + 1, ny = Math.ceil(H / cell) + 1, v = [], d = '';
    for (var j = 0; j < ny; j++) { v[j] = []; for (var i = 0; i < nx; i++) v[j][i] = field(i * cell, j * cell); }
    levels.forEach(function (L) {
      for (var j = 0; j < ny - 1; j++) for (var i = 0; i < nx - 1; i++) {
        var a = v[j][i], b = v[j][i + 1], c = v[j + 1][i + 1], e = v[j + 1][i];
        var k = (a > L ? 8 : 0) | (b > L ? 4 : 0) | (c > L ? 2 : 0) | (e > L ? 1 : 0);
        if (k === 0 || k === 15) continue;
        var x = i * cell, y = j * cell;
        var T = [x + cell * (L - a) / (b - a), y], R = [x + cell, y + cell * (L - b) / (c - b)],
            B = [x + cell * (L - e) / (c - e), y + cell], Lf = [x, y + cell * (L - a) / (e - a)];
        var segs = { 1: [Lf, B], 2: [B, R], 3: [Lf, R], 4: [T, R], 5: [Lf, T, B, R], 6: [T, B], 7: [Lf, T],
          8: [Lf, T], 9: [T, B], 10: [T, R, Lf, B], 11: [T, R], 12: [Lf, R], 13: [B, R], 14: [Lf, B] }[k];
        for (var s = 0; s < segs.length; s += 2) d += 'M' + f1(segs[s][0]) + ' ' + f1(segs[s][1]) + 'L' + f1(segs[s + 1][0]) + ' ' + f1(segs[s + 1][1]);
      }
    });
    return d;
  }
  function levels(from, to, n) { var o = []; for (var i = 0; i < n; i++) o.push(from + (to - from) * (i + 0.5) / n); return o; }

  /* une chaîne de montagnes en facettes (style du logo) : le soleil vient de la droite */
  function ridge(g, W, H, o) {
    var r = rng(o.seed), nz = noise(o.seed + 7), n = o.n || 18, top = [], low = [];
    for (var i = 0; i <= n; i++) {
      var x = -W * 0.04 + (W * 1.08) * i / n + (i && i < n ? (r() - 0.5) * W / n * 0.6 : 0);
      var y = o.base - o.amp * nz(x / W * 3.2, o.seed % 13) - (o.tilt || 0) * x / W;
      (o.peaks || []).forEach(function (p) { var t = Math.max(0, 1 - Math.abs(x - p.x) / p.w); y -= p.h * Math.pow(t, 1.25); });
      top.push([x, y]);
    }
    (o.peaks || []).forEach(function (p) {   // un vrai sommet pointu à l'endroit voulu
      var best = 0; top.forEach(function (pt, k) { if (Math.abs(pt[0] - p.x) < Math.abs(top[best][0] - p.x)) best = k; });
      top[best] = [p.x, Math.min(top[best][1], p.top != null ? p.top : top[best][1])];
    });
    top.forEach(function (pt) { low.push([pt[0] + (r() - 0.5) * W / n * 0.5, pt[1] + o.depth * (0.55 + r() * 0.6)]); });
    var d = 'M' + f1(top[0][0]) + ' ' + H + top.map(function (p) { return 'L' + f1(p[0]) + ' ' + f1(p[1]); }).join('') + 'L' + f1(top[n][0]) + ' ' + H + 'Z';
    el('path', { d: d, fill: o.color }, g);
    var snowY = o.snow != null ? o.snow : -1e9;
    function tri(a, b, c) {
      var dy = b[1] - a[1], dx = b[0] - a[0] || 1, slope = dy / dx;   // > 0 : la pente descend vers la droite = au soleil
      var lit = Math.max(-1, Math.min(1, slope * 1.6));
      var col = lit > 0 ? mix(o.color, o.light || '#FFFFFF', 0.12 + lit * (o.contrast || 0.3)) : mix(o.color, o.dark || C.ink, 0.06 - lit * (o.contrast || 0.3));
      var hi = Math.min(a[1], b[1], c[1]);
      if (hi < snowY) col = lit > 0 ? '#FFFFFF' : mix('#FFFFFF', C.b3, 0.35 - lit * 0.4);
      el('path', { d: 'M' + f1(a[0]) + ' ' + f1(a[1]) + 'L' + f1(b[0]) + ' ' + f1(b[1]) + 'L' + f1(c[0]) + ' ' + f1(c[1]) + 'Z', fill: col, stroke: col, 'stroke-width': 0.6, 'stroke-linejoin': 'round' }, g);
    }
    for (var k = 0; k < n; k++) { tri(top[k], top[k + 1], low[k]); tri(low[k], top[k + 1], low[k + 1]); }
    if (o.flagAt) {   // drapeau planté sur le plus haut sommet
      var hi2 = top.reduce(function (m, p) { return p[1] < m[1] ? p : m; }, top[0]), s = o.flagAt;
      var fg = el('g', { class: 'flag', transform: 'translate(' + f1(hi2[0]) + ' ' + f1(hi2[1]) + ')' }, g);
      el('path', { d: 'M0 0V' + (-s * 2.3), stroke: C.ink, 'stroke-width': Math.max(1.2, s * 0.08), 'stroke-linecap': 'round' }, fg);
      var fp = el('g', { transform: 'translate(0 ' + (-s * 2.3) + ')' }, fg);   // position au sommet du mât (attribut)
      var fl = el('g', { class: 'flag-cloth' }, fp);                             // le flottement (CSS) n'écrase plus la position
      el('rect', { width: s * 1.2, height: s * 0.9, fill: C.red }, fl);
      el('path', { d: 'M' + s * 0.6 + ' ' + s * 0.2 + 'v' + s * 0.5 + 'M' + s * 0.35 + ' ' + s * 0.45 + 'h' + s * 0.5, stroke: '#fff', 'stroke-width': s * 0.14 }, fl);
    }
    return top;
  }

  function sun(g, cx, cy, R, rings) {
    var gg = el('g', { class: 'sun' }, g);
    for (var i = rings; i >= 1; i--) el('circle', { cx: f1(cx), cy: f1(cy), r: f1(R * (1 + i * 0.32)), fill: 'none', stroke: C.ink, 'stroke-opacity': (0.16 - i * 0.018).toFixed(3), 'stroke-width': 1, 'stroke-dasharray': i % 2 ? 'none' : '2 6' }, gg);
    el('circle', { cx: f1(cx), cy: f1(cy), r: f1(R), fill: C.red }, gg);
    return gg;
  }

  function sunGlow(g, cx, cy, R) {   // lever : dégradé chaud + halo doux, moitié caché par les crêtes
    var svg = g.ownerSVGElement, d = el('defs', {}, svg);
    var rg = el('radialGradient', { id: 'sunG', cx: '50%', cy: '40%', r: '60%' }, d);
    el('stop', { offset: '0', 'stop-color': '#F26B4F' }, rg); el('stop', { offset: '1', 'stop-color': C.red }, rg);
    var hg = el('radialGradient', { id: 'sunH' }, d);
    el('stop', { offset: '0.35', 'stop-color': C.red, 'stop-opacity': 0.22 }, hg); el('stop', { offset: '1', 'stop-color': C.red, 'stop-opacity': 0 }, hg);
    var gg = el('g', { class: 'sun' }, g);
    el('circle', { cx: f1(cx), cy: f1(cy), r: f1(R * 2.6), fill: 'url(#sunH)' }, gg);
    el('circle', { cx: f1(cx), cy: f1(cy), r: f1(R * 1.45), fill: 'none', stroke: C.red, 'stroke-opacity': 0.18, 'stroke-width': 1 }, gg);
    el('circle', { cx: f1(cx), cy: f1(cy), r: f1(R), fill: 'url(#sunG)' }, gg);
    return gg;
  }
  function sunFacets(g, cx, cy, R) {   // soleil à facettes, comme le logo
    var gg = el('g', { class: 'sun' }, g), n = 10, pts = [], tones = ['#C92A1E', '#DB2C20', '#E8493B', '#F06A5A', '#D63A2E'];
    for (var i = 0; i < n; i++) { var a = -Math.PI / 2 + i * 2 * Math.PI / n; pts.push([cx + R * Math.cos(a), cy + R * Math.sin(a)]); }
    var c = [cx - R * 0.18, cy - R * 0.2];
    for (var k = 0; k < n; k++) { var p = pts[k], q = pts[(k + 1) % n];
      el('path', { d: 'M' + f1(c[0]) + ' ' + f1(c[1]) + 'L' + f1(p[0]) + ' ' + f1(p[1]) + 'L' + f1(q[0]) + ' ' + f1(q[1]) + 'Z', fill: tones[k % tones.length], stroke: tones[k % tones.length], 'stroke-width': 0.6, 'stroke-linejoin': 'round' }, gg); }
    return gg;
  }
  function sunContour(g, cx, cy, R) {   // soleil en courbes de niveau : anneaux rouges qui s'estompent
    var gg = el('g', { class: 'sun' }, g);
    for (var i = 0; i < 7; i++) el('circle', { cx: f1(cx), cy: f1(cy), r: f1(R * (0.18 + i * 0.27)), fill: 'none', stroke: C.red, 'stroke-opacity': (0.95 - i * 0.13).toFixed(2), 'stroke-width': i < 3 ? 2 : 1.2 }, gg);
    el('circle', { cx: f1(cx), cy: f1(cy), r: f1(R * 0.1), fill: C.red }, gg);
    return gg;
  }
  function sunRays(g, cx, cy, R) {   // demi-soleil géométrique sur l'horizon, rayons fins
    var gg = el('g', { class: 'sun' }, g), n = 13;
    for (var i = 0; i < n; i++) { var a = Math.PI + (i + 0.5) * Math.PI / n, r1 = R * 1.25, r2 = R * (i % 2 ? 1.75 : 2.1);
      el('path', { d: 'M' + f1(cx + r1 * Math.cos(a)) + ' ' + f1(cy + r1 * Math.sin(a)) + 'L' + f1(cx + r2 * Math.cos(a)) + ' ' + f1(cy + r2 * Math.sin(a)), stroke: C.red, 'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-opacity': 0.85 }, gg); }
    el('path', { d: 'M' + f1(cx - R) + ' ' + f1(cy) + 'A' + f1(R) + ' ' + f1(R) + ' 0 0 1 ' + f1(cx + R) + ' ' + f1(cy) + 'Z', fill: C.red }, gg);
    return gg;
  }

  function lines(g, d, color, op, w) { return el('path', { d: d, fill: 'none', stroke: color, 'stroke-opacity': op, 'stroke-width': w || 1, 'stroke-linecap': 'round', 'vector-effect': 'non-scaling-stroke' }, g); }

  function layer(box, depth) {
    var s = el('svg', { class: 'lay', viewBox: '0 0 ' + box._w + ' ' + box._h, 'aria-hidden': 'true', focusable: 'false' }, box);
    s.style.setProperty('--d', depth); s.style.setProperty('--i', box.querySelectorAll('svg.lay').length - 1);
    s._d = depth; return el('g', {}, s);
  }

  /* ---------- les compositions ---------- */
  var ART = {
    /* accueil : soleil, courbes de niveau et montagnes */
    hero: function (svg, W, H) {
      var mob = W < 760, s = mob ? 21 : 3, nz = noise(s);
      /* soleil levant (choix de Darko, 3 déc. 2026) : plus petit, en partie caché par les crêtes, dégradé + halo */
      var sx = W * (mob ? 0.7 : 0.72), sy = mob ? H * 0.722 : H * 0.6, sr = mob ? W * 0.1 : Math.min(W, H) * 0.1;
      var sl = layer(svg, 0.18); sl.parentNode.classList.add('sunlay');
      var SV = (location.search.match(/soleil=(\w)/) || [])[1] || '';
      if (SV === 'd') sunFacets(sl, sx, sy, sr * 1.1);
      else if (SV === 'e') sunContour(sl, sx, sy, sr);
      else if (SV === 'f') { var pr = mob ? W * 0.045 : Math.min(W, H) * 0.035; el('circle', { cx: f1(W * (mob ? 0.8 : 0.82)), cy: f1(mob ? H * 0.6 : H * 0.3), r: f1(pr), fill: C.red }, el('g', { class: 'sun' }, sl)); }
      else if (SV === 'g') sunRays(sl, sx, sy + sr * 0.35, sr * 1.15);
      else sunGlow(sl, sx, sy, sr);
      var far = layer(svg, 0.26);
      ridge(far, W, H, { seed: s + 1, base: H * (mob ? 0.79 : 0.70), amp: H * (mob ? 0.06 : 0.1), depth: H * 0.08, n: mob ? 9 : 16, color: C.b2, contrast: 0.18, dark: C.b4 });
      ridge(far, W, H, { seed: s + 2, base: H * (mob ? 0.84 : 0.77), amp: H * (mob ? 0.05 : 0.08), depth: H * 0.09, n: mob ? 8 : 15, color: C.b3, contrast: 0.22, dark: C.b5 });
      /* (le mot RELIEF géant a été retiré : jugé peu lisible, l'accueil reste plus calme) */
      var mid = layer(svg, 0.5);
      ridge(mid, W, H, { seed: s + 3, base: H * (mob ? 0.915 : 0.93), amp: H * 0.03, depth: H * 0.06, n: mob ? 8 : 16, color: C.b5, contrast: 0.32, snow: H * (mob ? 0.79 : 0.74), light: '#E9F2F7',
        peaks: [{ x: W * (mob ? 0.62 : 0.66), w: W * (mob ? 0.13 : 0.1), h: H * (mob ? 0.12 : 0.2), top: H * (mob ? 0.745 : 0.66) }, { x: W * 0.12, w: W * 0.12, h: H * 0.06 }] });
      var front = layer(svg, 0.72);
      ridge(front, W, H, { seed: s + 4, base: H * (mob ? 0.985 : 1.0), amp: H * 0.025, depth: H * 0.04, n: mob ? 7 : 14, color: C.b6, contrast: 0.3, light: C.b4,
        peaks: [{ x: W * (mob ? 0.2 : 0.3), w: W * 0.14, h: H * 0.05 }] });
    },
    /* une planche par réalisation : chaque site a son propre paysage */
    plate: function (svg, W, H, seed, box) {
      var nz = noise(seed), r = rng(seed);
      el('rect', { width: W, height: H, fill: C.b1 }, layer(svg, 0));
      lines(layer(svg, 0.05), contours(W, H, 14, function (x, y) { return nz(x / W * 2, y / H * 2); }, levels(0.15, 0.85, 12)), C.b4, 0.35);
      var right = !box.closest('.site-r') || W < 560, sx = W * (right ? 0.7 + r() * 0.14 : 0.16 + r() * 0.14), sy = H * (0.17 + r() * 0.06);
      sun(layer(svg, 0.12), sx, sy, Math.min(W, H) * 0.085, 4);
      var g = layer(svg, 0.2);
      ridge(g, W, H, { seed: seed + 1, base: H * 0.56, amp: H * 0.12, depth: H * 0.1, n: 12, color: C.b2, contrast: 0.2, dark: C.b4 });
      ridge(layer(svg, 0.32), W, H, { seed: seed + 2, base: H * 0.9, amp: H * 0.06, depth: H * 0.1, n: 12, color: C.b4, contrast: 0.3, snow: H * 0.5, light: '#E9F2F7',
        peaks: [{ x: W * (right ? 0.1 : 0.9), w: W * 0.16, h: H * 0.42, top: H * 0.4 }, { x: W * (right ? 0.88 : 0.12), w: W * 0.12, h: H * 0.2 }] });
    },
    /* grand champ de courbes de niveau (fond des services) */
    field: function (svg, W, H, seed) {
      var nz = noise(seed);
      lines(layer(svg, 0.1), contours(W, H, W < 760 ? 12 : 18, function (x, y) { return nz(x / 520, y / 520); }, levels(0.12, 0.88, 16)), C.b4, 0.3);
      lines(layer(svg, 0.1), contours(W, H, W < 760 ? 12 : 18, function (x, y) { return nz(x / 520, y / 520); }, [0.5]), C.red, 0.5, 1.4);
    },
    /* un sommet vu du ciel, autour du portrait */
    rings: function (svg, W, H, seed) {
      var nz = noise(seed), cx = W / 2, cy = H / 2, R = Math.min(W, H) / 2;
      var d = contours(W, H, 6, function (x, y) { var dx = (x - cx) / R, dy = (y - cy) / R; return 1 - Math.sqrt(dx * dx + dy * dy) + (nz(x / R * 1.4, y / R * 1.4) - 0.5) * 0.42; }, levels(0.14, 0.7, 8));
      lines(layer(svg, 0), d, C.b5, 0.55);
    },
    /* profil de l'ascension (méthode) */
    profile: function (svg, W, H) {
      var mob = W < 640, g = layer(svg, 0);
      for (var k = 1; k <= 6; k++) el('path', { d: 'M0 ' + f1(H * k / 7) + 'H' + W, stroke: C.ink, 'stroke-opacity': 0.07, 'stroke-dasharray': '2 6' }, g);
      var top = ridge(g, W, H, { seed: 77, base: H * 0.96, amp: H * 0.08, tilt: H * 0.62, depth: H * 0.14, n: mob ? 9 : 18, color: C.b3, contrast: 0.26, dark: C.b5, snow: H * 0.3, light: '#E9F2F7',
        peaks: [{ x: W * 0.985, w: W * 0.12, h: H * 0.12, top: H * 0.1 }] });
      var dd = 'M' + top.map(function (p) { return f1(p[0]) + ' ' + f1(p[1]); }).join('L');
      el('path', { d: dd, fill: 'none', stroke: C.ink, 'stroke-width': 2, 'stroke-linejoin': 'round', class: 'draw', pathLength: 1 }, g);
      function yAt(x) { for (var i = 0; i < top.length - 1; i++) if (x <= top[i + 1][0]) { var u = (x - top[i][0]) / (top[i + 1][0] - top[i][0]); return top[i][1] + (top[i + 1][1] - top[i][1]) * u; } return top[top.length - 1][1]; }
      [0.06, 0.5, 0.94].forEach(function (t, i) {
        var x = W * t, y = yAt(x);
        var m = el('g', { class: 'mark m' + (i + 1), transform: 'translate(' + f1(x) + ' ' + f1(y) + ')' }, g);
        el('circle', { r: 10, fill: '#fff', stroke: C.red, 'stroke-width': 3 }, m);
        el('circle', { r: 4, fill: C.red }, m);
      });
    },
    /* le sommet final (contact) */
    summit: function (svg, W, H) {   // le sommet final reste dans la bande du bas : jamais derrière le texte
      var mob = W < 760;
      sun(layer(svg, 0.14), W * (mob ? 0.78 : 0.84), H * (mob ? 0.9 : 0.82), mob ? W * 0.06 : Math.min(W, H) * 0.045, 4);
      ridge(layer(svg, 0.22), W, H, { seed: 51, base: H * (mob ? 0.97 : 0.95), amp: H * 0.04, depth: H * 0.06, n: mob ? 8 : 14, color: C.b2, contrast: 0.18, dark: C.b4 });
      ridge(layer(svg, 0.36), W, H, { seed: 52, base: H * 1.0, amp: H * 0.02, depth: H * 0.06, n: mob ? 8 : 14, color: C.b5, contrast: 0.32, snow: H * (mob ? 0.93 : 0.88), light: '#E9F2F7',
        peaks: [{ x: W * (mob ? 0.3 : 0.3), w: W * (mob ? 0.3 : 0.2), h: H * (mob ? 0.1 : 0.16), top: H * (mob ? 0.9 : 0.8) }], flagAt: mob ? 12 : 20 });
    },
    /* bas de page : une ligne de crête */
    foot: function (svg, W, H) {
      ridge(layer(svg, 0), W, H, { seed: 61, base: H * 0.95, amp: H * 0.35, depth: H * 0.25, n: W < 760 ? 9 : 20, color: C.b2, contrast: 0.2, dark: C.b4 });
    },
    /* passage entre deux sections : une chaîne de montagnes qu'on traverse */
    pass: function (svg, W, H, seed) {
      var mob = W < 760, r = rng(seed);
      ridge(layer(svg, 0.15), W, H, { seed: seed, base: H * 0.78, amp: H * 0.3, depth: H * 0.22, n: mob ? 7 : 16, color: C.b2, contrast: 0.22, dark: C.b4, snow: H * 0.32, light: '#FFFFFF',
        peaks: [{ x: W * (0.15 + r() * 0.7), w: W * (mob ? 0.3 : 0.15), h: H * 0.55, top: H * 0.12 }] });
      ridge(layer(svg, 0.45), W, H, { seed: seed + 5, base: H * 0.96, amp: H * 0.22, depth: H * 0.2, n: mob ? 6 : 13, color: C.b3, contrast: 0.26, dark: C.b5, snow: H * 0.5, light: '#FFFFFF',
        peaks: [{ x: W * (0.1 + r() * 0.8), w: W * (mob ? 0.26 : 0.12), h: H * 0.42, top: H * 0.38 }] });
    },
    /* petit coin d'art (FAQ) */
    corner: function (svg, W, H) {
      var nz = noise(71);
      lines(layer(svg, 0), contours(W, H, 12, function (x, y) { var dx = x / W - 0.15, dy = y / H - 0.2; return 1 - Math.sqrt(dx * dx + dy * dy) * 1.4 + (nz(x / 200, y / 200) - 0.5) * 0.3; }, levels(0.05, 0.9, 14)), C.b5, 0.35);
      sun(layer(svg, 0.1), W * 0.15, H * 0.2, Math.min(W, H) * 0.09, 3);
    }
  };

  /* ---------- dessiner / redessiner ---------- */
  var arts = [].slice.call(document.querySelectorAll('[data-art]'));
  function draw(box) {
    var W = Math.round(box.clientWidth), H = Math.round(box.clientHeight);
    if (!W || !H || (box._w === W && Math.abs((box._h || 0) - H) < 80)) return;
    box._w = W; box._h = H;
    box.querySelectorAll('svg.lay').forEach(function (s) { s.remove(); });
    ART[box.getAttribute('data-art')](box, W, H, +(box.getAttribute('data-seed') || 1), box);
    box._layers = [].slice.call(box.querySelectorAll('svg.lay'));
    box.classList.add('is-drawn');
  }
  function drawAll() { arts.forEach(draw); ask(); }
  var lastW = window.innerWidth, rt;
  window.addEventListener('resize', function () { if (window.innerWidth !== lastW) { lastW = window.innerWidth; clearTimeout(rt); rt = setTimeout(drawAll, 150); } });

  /* ---------- profondeur : chaque couche glisse à sa vitesse au défilement (et à la souris) ---------- */
  var mx = 0, my = 0, ticking = false, fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  function update() {
    ticking = false; reveal(); if (reduce) return;
    var vh = window.innerHeight;
    arts.forEach(function (box) {
      if (!box._layers) return;
      var r = box.getBoundingClientRect(); if (r.bottom < -50 || r.top > vh + 50) return;
      var c = (r.top + r.height / 2 - vh / 2) / vh;   // -1 … 1 : position du bloc dans l'écran
      var kind = box.getAttribute('data-art');
      if (kind === 'plate') {   // planches : un diorama en 3D qui pivote au défilement et à la souris
        var plate = box.parentNode, h = plate._hov;
        if (!h) return;
        plate.style.setProperty('--rx', f1(h[1] * -14) + 'deg');
        plate.style.setProperty('--ry', f1(h[0] * 18) + 'deg');
        return;
      }
      var sc = Math.max(0, -r.top);
      box._layers.forEach(function (L) {
        var d = L._d, y;
        if (kind === 'hero') y = L.classList.contains('sunlay') ? sc * 0.85 : sc * d * 0.6;   // le soleil se couche derrière les montagnes
        else if (kind === 'pass') {   // on traverse la chaîne : les crêtes glissent en sens opposés et montent
          L.style.translate = f1(c * 90 * (d < 0.3 ? 1 : -1) * d) + 'px ' + f1(Math.max(0, c) * 140 * d) + 'px'; return;
        } else y = c * 90 * (d - 0.2);
        L.style.translate = f1(mx * d * 30) + 'px ' + f1(y + my * d * 12) + 'px';
      });
    });
  }
  function ask() { if (!ticking) { ticking = true; requestAnimationFrame(update); } }
  window.addEventListener('scroll', ask, { passive: true });
  if (fine && !reduce) {
    window.addEventListener('mousemove', function (e) { mx = e.clientX / window.innerWidth - 0.5; my = e.clientY / window.innerHeight - 0.5; ask(); }, { passive: true });
    document.querySelectorAll('.plate').forEach(function (p) {
      p.addEventListener('mousemove', function (e) { var r = p.getBoundingClientRect(); p._hov = [(e.clientX - r.left) / r.width - 0.5, (e.clientY - r.top) / r.height - 0.5]; p.classList.add('is-hov'); ask(); });
      p.addEventListener('mouseleave', function () { p._hov = null; p.classList.remove('is-hov'); p.style.setProperty('--rx', '0deg'); p.style.setProperty('--ry', '0deg'); });
    });
  }

  /* ---------- apparitions ---------- */
  var rev = [].slice.call(document.querySelectorAll('[data-in]'));
  function reveal() {
    var vh = window.innerHeight;
    rev = rev.filter(function (e) { if (e.getBoundingClientRect().top < vh * 0.88) { e.classList.add('is-in'); return false; } return true; });
  }
  document.documentElement.classList.add('js');

  /* ---------- images chargées à l'approche ---------- */
  var lazies = [].slice.call(document.querySelectorAll('img[data-lz-src]'));
  function show(im) { if (im.getAttribute('data-lz-srcset')) im.srcset = im.getAttribute('data-lz-srcset'); im.src = im.getAttribute('data-lz-src'); im.removeAttribute('data-lz-src'); }
  if ('IntersectionObserver' in window) {
    var lio = new IntersectionObserver(function (en) { en.forEach(function (x) { if (x.isIntersecting) { lio.unobserve(x.target); show(x.target); } }); }, { rootMargin: '120% 0px' });
    lazies.forEach(function (im) { lio.observe(im); });
  } else lazies.forEach(show);

  /* ---------- configuration (site-config.js) ---------- */
  var cfg = window.DS_CONFIG || {}, body = document.body;
  if (cfg.contactEmail) document.querySelectorAll('[data-email]').forEach(function (a) { a.href = 'mailto:' + cfg.contactEmail; a.textContent = cfg.contactEmail; });
  document.querySelectorAll('[data-mail]').forEach(function (a) {   // e-mails de l'équipe, assemblés ici (invisibles pour les robots)
    var u = a.getAttribute('data-mail'), d = ['lerelief', 'ch'].join('.');
    a.href = 'mailto:' + u + String.fromCharCode(64) + d;
    a.textContent = ''; a.appendChild(document.createTextNode(u)); a.appendChild(document.createElement('wbr')); a.appendChild(document.createTextNode(String.fromCharCode(64) + d));
  });
  if (cfg.phone) document.querySelectorAll('[data-phone]').forEach(function (a) {   // affiché seulement si un numéro est renseigné
    a.href = 'tel:' + String(cfg.phone).replace(/[^\d+]/g, ''); a.textContent = cfg.phone; a.hidden = false;
  });
  var form = document.querySelector('[data-form]');
  if (form && cfg.formspreeEndpoint) form.action = cfg.formspreeEndpoint;
  document.querySelectorAll('[data-year]').forEach(function (e) { e.textContent = new Date().getFullYear(); });
  var months = DE ? ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'] : ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  var dsp = cfg.disponibilite;
  if (dsp && +dsp.places > 0) {
    var mo = +dsp.mois >= 1 && +dsp.mois <= 12 ? +dsp.mois - 1 : (new Date().getMonth() + 1) % 12;
    document.querySelectorAll('[data-dispo]').forEach(function (e) { e.querySelector('[data-dispo-txt]').textContent = (DE ? dsp.places + (dsp.places > 1 ? ' freie Plätze im ' : ' freier Platz im ') : dsp.places + (dsp.places > 1 ? ' places libres' : ' place libre') + ' en ') + months[mo]; e.hidden = false; });
  }

  /* ---------- navigation ---------- */
  var nav = document.querySelector('[data-nav]'), burger = document.querySelector('[data-burger]'), menu = document.querySelector('[data-menu]');
  var mcta = document.querySelector('[data-mcta]'), hero = document.querySelector('.hero'), contact = document.getElementById('contact');
  var menuOpen = false, menuT, heroCta = document.querySelector('.hero-cta');
  function setMenu(open, back) {
    if (open === menuOpen) return;
    menuOpen = open; clearTimeout(menuT);
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', open ? tr('Fermer le menu', 'Menü schliessen') : tr('Ouvrir le menu', 'Menü öffnen'));
    nav.classList.toggle('is-menu', open); body.classList.toggle('is-locked', open);
    if (open) {
      menu.hidden = false;
      var art = menu.querySelector('[data-art]'); if (art) draw(art);
      requestAnimationFrame(function () { requestAnimationFrame(function () { menu.classList.add('is-open'); }); });
      menuT = setTimeout(function () { var a = menu.querySelector('a'); if (a) a.focus({ preventScroll: true }); }, reduce ? 0 : 350);
    } else {
      menu.classList.remove('is-open');
      menuT = setTimeout(function () { menu.hidden = true; }, reduce ? 0 : 560);
      if (back) burger.focus();
    }
    onScroll();
  }
  if (burger && menu) {
    burger.addEventListener('click', function () { setMenu(!menuOpen, true); });
    menu.addEventListener('click', function (e) { if (e.target.closest('a')) setMenu(false); });
    document.addEventListener('keydown', function (e) {
      if (!menuOpen) return;
      if (e.key === 'Escape') { setMenu(false, true); return; }
      if (e.key === 'Tab') {   // le focus reste dans le menu tant qu'il est ouvert
        var f = [burger].concat([].slice.call(menu.querySelectorAll('a'))), i = f.indexOf(document.activeElement);
        if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); }
        else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
      }
    });
    window.matchMedia('(min-width: 1081px)').addEventListener('change', function (m) { if (m.matches) setMenu(false); });
  }
  /* barre du haut, bouton collant du téléphone */
  function onScroll() {
    var y = window.scrollY, vh = window.innerHeight;
    nav.classList.toggle('is-scrolled', y > 20);
    nav.classList.toggle('cta-on', !heroCta || heroCta.getBoundingClientRect().bottom < 0);   // un seul « Démarrer mon projet » à l'écran
    if (mcta) {
      var c = contact ? contact.getBoundingClientRect().top : 1e9;
      var hc = heroCta ? heroCta.getBoundingClientRect().bottom : -1;
      mcta.classList.toggle('is-on', !menuOpen && hc < 0 && c > vh * 0.9);
    }
    if (skip && !skipOff) {
      var sa = sommets.getBoundingClientRect().top, sb = nextSec.getBoundingClientRect().top;
      skip.classList.toggle('is-on', !menuOpen && sa < vh * 0.35 && sb > vh * 0.85);
    }
  }
  /* « Passer les réalisations » : visible seulement dans cette section, se masque avec × */
  var skip = document.querySelector('[data-skip]'), sommets = document.getElementById('sommets'), nextSec = document.getElementById('expertises'), skipOff = false;
  if (skip && sommets && nextSec) {
    skip.hidden = false;
    skip.querySelector('[data-skip-x]').addEventListener('click', function () { skipOff = true; skip.classList.remove('is-on'); });
  } else skip = null;
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  /* le lien de la section en cours est souligné */
  var spy = [].slice.call(document.querySelectorAll('[data-spy]'));
  if (spy.length && 'IntersectionObserver' in window) {
    var sio = new IntersectionObserver(function (en) {
      en.forEach(function (x) {
        if (!x.isIntersecting) return;
        spy.forEach(function (a) { if (a.getAttribute('href') === '#' + x.target.id) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); });
      });
    }, { rootMargin: '-45% 0px -50% 0px' });
    ['top', 'sommets', 'expertises', 'studio', 'methode', 'faq', 'contact'].forEach(function (id) { var s = document.getElementById(id); if (s) sio.observe(s); });
  }
  /* animations en pause dès qu'une section sort de l'écran */
  if ('IntersectionObserver' in window) {
    var oio = new IntersectionObserver(function (en) { en.forEach(function (x) { x.target.classList.toggle('is-off', !x.isIntersecting); }); }, { rootMargin: '100px 0px' });
    document.querySelectorAll('.hero,.section,.pass').forEach(function (s) { oio.observe(s); });
  }

  /* ---------- formulaire : une question par écran (Formspree) ---------- */
  if (form) {
    var steps = [].slice.call(form.querySelectorAll('[data-q-step]')), done = form.querySelector('[data-q-done]'), status = form.querySelector('[data-form-status]');
    var qn = form.querySelector('[data-q-n]'), qtot = form.querySelector('[data-q-tot]'), qbar = form.querySelector('[data-q-bar]');
    var range = form.querySelector('[data-q-range]'), qval = form.querySelector('[data-q-val]'), qunit = form.querySelector('[data-q-unit]');
    var at = 0, navKey = false, arrow = false, mail = cfg.contactEmail || ['info', 'lerelief.ch'].join('@');
    if (qtot) qtot.textContent = steps.length;
    steps.forEach(function (st) { st.setAttribute('tabindex', '-1'); });
    var go = function (n, noFocus) {
      at = Math.max(0, Math.min(steps.length - 1, n));
      steps.forEach(function (st, i) { st.classList.toggle('is-on', i === at); st.classList.toggle('is-past', i < at); st.toggleAttribute('inert', i !== at); });
      done.setAttribute('inert', ''); form.setAttribute('data-at', at);
      qn.textContent = at + 1; qbar.style.transform = 'scaleX(' + ((at + 1) / steps.length) + ')';
      if (!noFocus) setTimeout(function () {   // au clavier : sur le choix ; au doigt : sur la question (pas de clavier qui surgit)
        var f = navKey ? (steps[at].querySelector('input:checked') || steps[at].querySelector('input:not([type=hidden]):not(.hp),textarea')) : steps[at];
        if (f) f.focus({ preventScroll: true });
      }, reduce ? 0 : 420);
    };
    var paint = function () {
      var v = +range.value; range.style.setProperty('--v', ((v - range.min) / (range.max - range.min) * 100) + '%');
      qval.textContent = v >= +range.max ? range.max + '+' : v; qunit.textContent = v > 1 ? tr('pages', 'Seiten') : tr('page', 'Seite');
      range.setAttribute('aria-valuetext', (v >= +range.max ? range.max + tr(' pages ou plus', ' Seiten oder mehr') : v + (v > 1 ? tr(' pages', ' Seiten') : tr(' page', ' Seite'))));
    };
    if (range) { range.addEventListener('input', paint); paint(); }
    form.addEventListener('keydown', function (e) {
      navKey = true; arrow = /^Arrow/.test(e.key);   // les flèches changent le choix sans passer à la question suivante
      if (e.key === 'Enter' && e.target.type === 'radio') { e.preventDefault(); e.target.checked = true; go(at + 1); }
      if (e.key === 'Enter' && e.target === range) { e.preventDefault(); go(at + 1); }
    });
    form.addEventListener('pointerdown', function () { navKey = arrow = false; });
    form.addEventListener('change', function (e) { if (e.target.type !== 'radio' || arrow) return; setTimeout(function () { go(at + 1); }, reduce ? 0 : 260); });
    form.querySelectorAll('[data-q-next]').forEach(function (b) { b.addEventListener('click', function () { go(at + 1); }); });
    form.querySelector('[data-q-back]').addEventListener('click', function () { go(at - 1); });
    document.querySelectorAll('[data-projet]').forEach(function (a) {
      a.addEventListener('click', function () { var r = form.querySelector('input[name="projet"][value="' + a.getAttribute('data-projet') + '"]'); if (r) { r.checked = true; go(1, true); } });
    });
    go(0, true);

    /* vérification des champs, message juste sous le champ concerné */
    var rules = {
      nom: function (v) { return v.trim().length > 1; },
      email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()); }
    };
    function check(f) {
      var ok = rules[f.name](f.value), err = document.getElementById(f.getAttribute('aria-describedby'));
      f.setAttribute('aria-invalid', String(!ok)); if (err) err.hidden = ok; return ok;
    }
    Object.keys(rules).forEach(function (k) {
      var f = form.elements[k]; if (!f) return;
      f.addEventListener('blur', function () { if (f.value) check(f); });
      f.addEventListener('input', function () { if (f.getAttribute('aria-invalid') === 'true') check(f); });
    });
    function say(msg, wait) { status.classList.toggle('is-wait', !!wait); status.innerHTML = msg; }
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (at !== steps.length - 1) { go(at + 1); return; }
      var bad = null;
      Object.keys(rules).forEach(function (k) { var f = form.elements[k]; if (f && !check(f) && !bad) bad = f; });
      if (bad) { say(''); bad.focus(); return; }
      var btn = form.querySelector('button[type="submit"]'); btn.disabled = true; say(tr('Envoi en cours…', 'Wird gesendet…'), true);
      var data = new FormData(form); if (range && +range.value >= +range.max) data.set('pages', range.max + ' ou plus');
      if (!data.get('budget')) data.set('budget', 'Non précisé');
      fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } })
        .then(function (r) {
          if (!r.ok) throw new Error();
          say('');
          var nm = String(data.get('nom') || '').trim().split(/\s+/)[0], em = String(data.get('email') || '').trim();
          var n1 = done.querySelector('[data-q-name]'), m1 = done.querySelector('[data-q-mail]');
          if (n1 && nm) n1.textContent = ' ' + nm; if (m1 && em) m1.textContent = tr(' à l’adresse ', ' unter ') + em;
          steps.forEach(function (st) { st.classList.remove('is-on'); st.classList.add('is-past'); st.setAttribute('inert', ''); });
          done.removeAttribute('inert'); done.classList.add('is-on'); form.classList.add('is-sent'); qbar.style.transform = 'scaleX(1)';
          setTimeout(function () { done.focus({ preventScroll: true }); }, reduce ? 0 : 300);
        })
        .catch(function () { say(tr('L’envoi n’a pas abouti. Vérifiez votre connexion et réessayez, ou écrivez-nous à ', 'Das Senden hat nicht geklappt. Prüfen Sie Ihre Verbindung und versuchen Sie es erneut, oder schreiben Sie uns an ') + '<a href="mailto:' + mail + '">' + mail + '</a>.'); })
        .then(function () { btn.disabled = false; });
    });
  }

  /* ---------- la carte vivante : des courbes de niveau derrière toute la page.
     Elles coulent doucement, défilent avec la page, et la souris (ou le doigt) soulève
     une petite montagne : les lignes s'enroulent autour. Un clic fait pousser un sommet. ---------- */
  var cv = document.querySelector('[data-topo]');
  if (cv && cv.getContext) (function () {
    var ctx = cv.getContext('2d'), nzA = noise(101), nzB = noise(202), W, H, dpr, cell, nx, ny, vals;
    var px = -1e4, py = -1e4, tx = -1e4, ty = -1e4, amp = 0, tAmp = 0, bumps = [], t0 = performance.now(), last = 0, running = true;
    var LV = levels(0.18, 0.98, fine ? 12 : 9), RED = 0.58, cur = null, curTxt = null;
    if (fine && !reduce) {
      cur = document.createElement('div'); cur.className = 'cursor'; cur.setAttribute('aria-hidden', 'true');
      cur.innerHTML = '<i></i><b></b>'; document.body.appendChild(cur); curTxt = cur.querySelector('b');
      window.addEventListener('pointermove', function (e) {
        cur.style.transform = 'translate(' + e.clientX + 'px,' + e.clientY + 'px)';
        cur.classList.toggle('is-link', !!e.target.closest('a,button,label,input,textarea,summary'));
        if (e.clientX || e.clientY) cur.classList.add('is-on');
      }, { passive: true });
      document.addEventListener('pointerleave', function () { cur.classList.remove('is-on'); });
      window.addEventListener('pointerdown', function () { cur.classList.remove('is-pop'); void cur.offsetWidth; cur.classList.add('is-pop'); });
    }
    function size() {
      dpr = Math.min(window.devicePixelRatio || 1, 1.25); W = window.innerWidth; H = Math.max(window.innerHeight, H || 0);
      cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr); cv.style.height = H + 'px'; ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      cell = W < 760 ? 22 : 19; nx = Math.ceil(W / cell) + 1; ny = Math.ceil(H / cell) + 1; vals = new Float32Array(nx * ny);
    }
    var sw = 0; size(); sw = W;
    /* téléphone : la barre d'adresse qui apparaît / disparaît ne doit pas effacer la carte */
    /* au repos (ni défilement ni souris depuis 7 s), la carte s'arrête : la batterie et le processeur respirent */
    var lastAct = -1e9, asleep = false, sleepAt = 0;   // au chargement : une image fixe, la carte ne coule qu'après un geste (scroll, souris, doigt)
    function wake() { lastAct = performance.now(); if (asleep && running) { asleep = false; t0 += performance.now() - sleepAt; requestAnimationFrame(frame); } }
    window.addEventListener('resize', function () { if (window.innerWidth !== sw || window.innerHeight > H + 40) { sw = window.innerWidth; H = 0; size(); wake(); } });
    function point(x, y) { tx = x; ty = y; tAmp = 1; wake(); }
    if (!reduce) {   // mouvement réduit : la carte reste immobile, rien ne réagit
      window.addEventListener('scroll', wake, { passive: true });
      window.addEventListener('pointermove', function (e) { point(e.clientX, e.clientY); }, { passive: true });
      window.addEventListener('pointerdown', function (e) {
        point(e.clientX, e.clientY);
        bumps.push({ x: e.clientX, y: e.clientY + window.scrollY, b: performance.now() });
        if (bumps.length > 6) bumps.shift();
      }, { passive: true });
      document.addEventListener('pointerleave', function () { tAmp = 0; });
    }
    document.addEventListener('visibilitychange', function () { running = !document.hidden; if (running) { if (asleep) t0 += performance.now() - sleepAt; asleep = false; lastAct = performance.now(); requestAnimationFrame(frame); } });
    function frame(now) {
      if (!running) return;
      if (reduce || (now - lastAct > 7000 && !bumps.length)) { asleep = true; sleepAt = now; }   // dernière image, puis pause
      else requestAnimationFrame(frame);
      if (!asleep && now - last < (fine ? 30 : 40)) return;   // la carte bouge lentement : 25 à 30 images/s suffisent, le défilement reste à 60
      last = now;
      var t = reduce ? 0 : (now - t0) / 1000, sy = reduce ? 0 : window.scrollY, k = 0;
      px += (tx - px) * 0.12; py += (ty - py) * 0.12; amp += (tAmp - amp) * 0.06;
      var R2 = Math.pow(Math.min(W, H) * (fine ? 0.13 : 0.2), 2);
      var live = bumps.filter(function (b) { return now - b.b < 9000; }); bumps = live;
      for (var j = 0; j < ny; j++) {
        var y = j * cell, wy = (y + sy * 0.55) / 430;
        for (var i = 0; i < nx; i++) {
          var x = i * cell, wx = x / 430;
          var v = nzA(wx + t * 0.025, wy - t * 0.012) * 0.75 + nzB(wx * 0.6 - t * 0.018, wy * 0.6 + t * 0.01) * 0.45 - 0.12;
          var dx = x - px, dy = y - py; v += amp * 0.42 * Math.exp(-(dx * dx + dy * dy) / R2);
          for (var q = 0; q < live.length; q++) {
            var b = live[q], age = (now - b.b) / 1000, g = Math.min(1, age * 1.6) * Math.max(0, 1 - age / 9);
            var ex = x - b.x, ey = y - (b.y - sy); v += 0.55 * g * Math.exp(-(ex * ex + ey * ey) / (R2 * 1.4));
          }
          vals[k++] = v;
        }
      }
      ctx.clearRect(0, 0, W, H);
      function trace(Ls) {
        ctx.beginPath();
        for (var li = 0; li < Ls.length; li++) {
          var L = Ls[li];
          for (var j2 = 0; j2 < ny - 1; j2++) for (var i2 = 0; i2 < nx - 1; i2++) {
            var o = j2 * nx + i2, a = vals[o], b2 = vals[o + 1], c = vals[o + nx + 1], e = vals[o + nx];
            var cs = (a > L ? 8 : 0) | (b2 > L ? 4 : 0) | (c > L ? 2 : 0) | (e > L ? 1 : 0);
            if (cs === 0 || cs === 15) continue;
            var x0 = i2 * cell, y0 = j2 * cell;
            var Tx = x0 + cell * (L - a) / (b2 - a), Ry = y0 + cell * (L - b2) / (c - b2), Bx = x0 + cell * (L - e) / (c - e), Ly = y0 + cell * (L - a) / (e - a);
            switch (cs) {
              case 1: case 14: ctx.moveTo(x0, Ly); ctx.lineTo(Bx, y0 + cell); break;
              case 2: case 13: ctx.moveTo(Bx, y0 + cell); ctx.lineTo(x0 + cell, Ry); break;
              case 3: case 12: ctx.moveTo(x0, Ly); ctx.lineTo(x0 + cell, Ry); break;
              case 4: case 11: ctx.moveTo(Tx, y0); ctx.lineTo(x0 + cell, Ry); break;
              case 6: case 9: ctx.moveTo(Tx, y0); ctx.lineTo(Bx, y0 + cell); break;
              case 7: case 8: ctx.moveTo(x0, Ly); ctx.lineTo(Tx, y0); break;
              case 5: ctx.moveTo(x0, Ly); ctx.lineTo(Tx, y0); ctx.moveTo(Bx, y0 + cell); ctx.lineTo(x0 + cell, Ry); break;
              case 10: ctx.moveTo(Tx, y0); ctx.lineTo(x0 + cell, Ry); ctx.moveTo(x0, Ly); ctx.lineTo(Bx, y0 + cell); break;
            }
          }
        }
        ctx.stroke();
      }
      ctx.lineWidth = 1; ctx.strokeStyle = 'rgba(78,120,155,.30)'; trace(LV);
      ctx.lineWidth = 1.5; ctx.strokeStyle = 'rgba(218,41,28,.42)'; trace([RED]);
      if (cur && tx > -1e3) {   // altimètre au bout de la souris : l'altitude de la carte sous le curseur
        var ci = Math.max(0, Math.min(nx - 1, Math.round(tx / cell))), cj = Math.max(0, Math.min(ny - 1, Math.round(ty / cell)));
        var alt = Math.round((560 + vals[cj * nx + ci] * 3400) / 10) * 10;
        curTxt.textContent = alt.toLocaleString('fr-CH').replace(/\s/g, '\u2009') + ' m';
      }
    }
    requestAnimationFrame(frame);
  })();

  /* ---------- écriture : le mot rouge des titres est rempli de courbes de niveau ---------- */
  (function () {
    var TW = 520, TH = 360, nz = noise(303);
    var d = contours(TW, TH, 8, function (x, y) {   // motif qui se répète sans couture (bords repliés)
      var u = x / TW * Math.PI * 2, v = y / TH * Math.PI * 2;
      return nz(Math.cos(u) * 0.9 + 3, Math.sin(u) * 0.9 + Math.cos(v) * 0.7 + 3) * 0.8 + nz(Math.sin(v) * 0.8 + 7, Math.cos(u) * 0.5 + 5) * 0.4;
    }, levels(0.2, 1.1, 11));
    var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' + TW + '" height="' + TH + '"><rect width="100%" height="100%" fill="#DA291C"/><path d="' + d + '" fill="none" stroke="#fff" stroke-opacity=".28" stroke-width="1.6" stroke-linecap="round"/></svg>';
    document.documentElement.style.setProperty('--topo-fill', 'url("data:image/svg+xml,' + encodeURIComponent(svg) + '")');
  })();

  /* ---------- titres : les mots montent un par un ---------- */
  document.querySelectorAll('.sec-title,.hero-title').forEach(function (h) {
    var n = 0;
    (function split(e) {
      [].slice.call(e.childNodes).forEach(function (c) {
        if (c.nodeType === 3) {
          var f = document.createDocumentFragment();
          c.textContent.split(/(\s+)/).forEach(function (w) {
            if (!w.trim()) { f.appendChild(document.createTextNode(w)); return; }
            var o = document.createElement('span'), i = document.createElement('span');
            o.className = 'w'; i.textContent = w; i.style.transitionDelay = (0.08 + n++ * 0.09) + 's';
            o.appendChild(i); f.appendChild(o);
          });
          e.replaceChild(f, c);
        } else if (c.nodeType === 1) split(c);
      });
    })(h);
  });

  /* le mot géant attend sa police avant d'être dessiné (sinon sa largeur change) */
  (document.fonts && document.fonts.ready ? Promise.all([document.fonts.load('900 100px Mona'), document.fonts.ready]).catch(function () {}) : Promise.resolve()).then(function () {
    arts.forEach(function (b) { if (b.getAttribute('data-art') === 'hero') b._w = 0; });   // le texte a pu changer de hauteur avec la police
    drawAll();
  });
  drawAll();
})();
