"""Fabrique art/index.html à partir de art/index.tpl.html (logo, formulaire et FAQ repris de index.html)."""
import re, pathlib
root = pathlib.Path(__file__).resolve().parent.parent
src = (root / 'index.html').read_text()
logo = re.search(r'<svg class="logo-word".*?</svg>', src, re.S).group(0)
form = re.search(r'<form class="form quiz".*?</form>', src, re.S).group(0)
faq = re.search(r'<div class="qas">.*?</div>\n', src, re.S).group(0).strip()
faq = faq.replace('class="qa" data-scroll', 'class="qa" data-in')
SITES = [
  ('delta-view', 'Delta View', '01 · Photo immobilière', 'Photographe immobilier en Suisse romande : photo, vidéo, drone et home staging.', 'Site vitrine', 'delta-view.ch', 3),
  ('tytoo', 'Tytoo', '02 · Logiciel SaaS', 'Logiciel suisse de planning d’équipe et de saisie des heures pour PME.', 'Site produit d’un logiciel', 'tytoo.ch', 8),
  ('fit2010', 'Fit2010', '03 · Salle de sport', 'Salle de fitness à Fribourg et Neuchâtel, inscription en ligne.', 'Site avec abonnement', 'fit2010.ch', 14),
  ('chromepods', 'ChromePods', '04 · Écouteurs', 'Écouteurs filaires à finition chromée, vendus en ligne.', 'Boutique en ligne', 'chromepods.ch', 19),
]
out = []
for i, (k, name, lab, desc, typ, dom, seed) in enumerate(SITES):
    w = '../assets/work/'
    out.append(f'''      <article class="site{' site-r' if i % 2 else ''}" id="site-{k}">
        <a class="plate" href="https://{dom}" target="_blank" rel="noopener" aria-label="Visiter {dom}" data-in>
          <span class="art-box plate-art" data-art="plate" data-seed="{seed}" aria-hidden="true"></span>
          <span class="plate-big" aria-hidden="true">{i+1:02d}</span>
          <span class="device">
            <span class="screen"><img data-lz-src="{w}{k}.webp" data-lz-srcset="{w}{k}-640.webp 640w, {w}{k}.webp 1280w" sizes="(max-width: 760px) 80vw, 44vw" alt="Page d’accueil du site {dom}, réalisé par Relief" width="1280" height="800" decoding="async"></span>
            <span class="phone"><img data-lz-src="{w}{k}-mobile.webp" data-lz-srcset="{w}{k}-mobile-300.webp 300w, {w}{k}-mobile.webp 600w" sizes="(max-width: 760px) 22vw, 10vw" alt="" width="600" height="1300" decoding="async"></span>
          </span>
        </a>
        <div class="site-copy" data-in>
          <p class="site-lab">{lab}</p>
          <h3>{name}</h3>
          <p class="site-desc">{desc}</p>
          <p class="site-foot"><span class="pill">{typ}</span><a class="link-arrow" href="https://{dom}" target="_blank" rel="noopener">{dom} ↗</a></p>
        </div>
      </article>''')
tpl = (root / 'art' / 'index.tpl.html').read_text()
html = tpl.replace('@@LOGO@@', logo).replace('@@FORM@@', form).replace('@@FAQ@@', faq).replace('@@SITES@@', '\n'.join(out))
(root / 'art' / 'index.html').write_text(html)
print('art/index.html', len(html))
