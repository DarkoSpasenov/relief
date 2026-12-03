"""Fabrique les pages de la version artistique :
- art/index.html            (accueil)        <- art/index.tpl.html
- art/realisations/index.html (réalisations) <- art/realisations.tpl.html
- et leurs versions allemandes art/de/ et art/de/projekte/ (traductions dans tools/art_de.py)
- @@LOGO@@  : le mot RELIEF dessiné en SVG, repris de index.html
- @@V@@     : version des fichiers (vide le cache du navigateur après une mise à jour)
- @@CASES@@ : les études de cas des réalisations (contenu ci-dessous)
- @@TEASER@@ : l'aperçu des réalisations sur l'accueil

Les textes des études de cas décrivent uniquement ce qu'on voit sur les sites en ligne.
Aucun chiffre ni résultat commercial : à compléter seulement avec des informations vérifiées.
"""
import re, pathlib, html
root = pathlib.Path(__file__).resolve().parent.parent
V = '20261203r'
src = (root / 'index.html').read_text()
logo = re.search(r'<svg class="logo-word".*?</svg>', src, re.S).group(0)

# (clé, nom, domaine, graine du paysage, composition, secteur, présentation, enjeu, prestations, fonctionnalités)
CASES = [
  ('delta-view', 'Delta View', 'delta-view.ch', 3, 'a',
   'Photographie immobilière · Suisse romande',
   'Studio de production visuelle immobilière : photographie, film, drone et home staging.',
   'Mettre les images au premier plan et transformer chaque visite en appel.',
   ['Design', 'Développement', 'Version mobile'],
   ['Appel en un geste, depuis le menu et l’accueil', 'Pages prestations, home staging et vidéo', 'Galerie de réalisations']),
  ('tytoo', 'Tytoo', 'tytoo.ch', 8, 'b',
   'Logiciel SaaS · Suisse',
   'Logiciel suisse de planning d’équipe, de saisie des heures et de gestion des absences pour les PME.',
   'Rendre un logiciel compréhensible en quelques secondes et amener les PME jusqu’à l’essai gratuit.',
   ['Design', 'Développement', 'Version mobile'],
   ['Essai gratuit de 14 jours et démo mis en avant', 'Tarifs, tutoriels et questions fréquentes', 'Accès client et choix de la langue']),
  ('fit2010', 'Fit2010', 'fit2010.ch', 14, 'c',
   'Fitness · Fribourg et Neuchâtel',
   'Deux salles de fitness : Fribourg ouverte 24 h/24, Neuchâtel de 6 h à 23 h, un seul abonnement.',
   'Présenter deux salles et permettre de s’inscrire en ligne, en trois langues.',
   ['Design', 'Développement', 'Version mobile'],
   ['Inscription en ligne et espace membre', 'Horaires d’ouverture affichés en direct', 'Français, allemand et anglais']),
  ('chromepods', 'ChromePods', 'chromepods.ch', 19, 'd',
   'E-commerce · Audio',
   'Écouteurs filaires à finition chromée, vendus en ligne.',
   'Faire désirer un produit unique et rendre l’achat simple, du téléphone au panier.',
   ['Design', 'Développement', 'Boutique en ligne'],
   ['Boutique avec panier et compte client', 'Offres limitées avec compte à rebours', 'Choix du connecteur de l’écouteur']),
]

# Version allemande des études de cas (même ordre que CASES)
CASES_DE = [
  ('Immobilienfotografie · Westschweiz',
   'Studio für visuelle Immobilienproduktion: Fotografie, Film, Drohne und Home Staging.',
   'Die Bilder in den Vordergrund stellen und jeden Besuch in einen Anruf verwandeln.',
   ['Design', 'Entwicklung', 'Mobile Version'],
   ['Anruf mit einem Tipp, aus dem Menü und von der Startseite', 'Seiten für Leistungen, Home Staging und Video', 'Galerie der Projekte']),
  ('Software (SaaS) · Schweiz',
   'Schweizer Software für Teamplanung, Zeiterfassung und Abwesenheiten, gemacht für KMU.',
   'Eine Software in wenigen Sekunden verständlich machen und KMU bis zum kostenlosen Test führen.',
   ['Design', 'Entwicklung', 'Mobile Version'],
   ['14 Tage gratis testen und Demo im Vordergrund', 'Preise, Tutorials und häufige Fragen', 'Kundenlogin und Sprachwahl']),
  ('Fitness · Freiburg und Neuenburg',
   'Zwei Fitnesscenter: Freiburg rund um die Uhr geöffnet, Neuenburg von 6 bis 23 Uhr, ein einziges Abo.',
   'Zwei Standorte vorstellen und die Online-Anmeldung ermöglichen, in drei Sprachen.',
   ['Design', 'Entwicklung', 'Mobile Version'],
   ['Online-Anmeldung und Mitgliederbereich', 'Öffnungszeiten live angezeigt', 'Französisch, Deutsch und Englisch']),
  ('E-Commerce · Audio',
   'Kabelgebundene Kopfhörer mit Chrom-Finish, online verkauft.',
   'Lust auf ein einzigartiges Produkt machen und den Kauf einfach halten, vom Handy bis zum Warenkorb.',
   ['Design', 'Entwicklung', 'Onlineshop'],
   ['Shop mit Warenkorb und Kundenkonto', 'Limitierte Angebote mit Countdown', 'Wahl des Steckers für die Kopfhörer']),
]
assert len(CASES_DE) == len(CASES)

def render_cases(de, W):
  L = (lambda fr, d: d) if de else (lambda fr, d: fr)
  out = []
  for i, c in enumerate(CASES):
    k, name, dom, seed, var, sector, lead, enjeu, tags, feats = c
    if de: sector, lead, enjeu, tags, feats = CASES_DE[i]
    n = f'{i+1:02d}'
    sizes_l = '(max-width: 760px) 86vw, (max-width: 1100px) 60vw, 720px' if var != 'c' else '(max-width: 760px) 86vw, 900px'
    sizes_p = '(max-width: 760px) 30vw, 200px' if var == 'd' else '(max-width: 760px) 22vw, 130px'
    tag_li = ''.join(f'<li>{html.escape(t)}</li>' for t in tags)
    feat_li = ''.join(f'<li>{html.escape(f)}</li>' for f in feats)
    out.append(f'''      <article class="case case-{var}" id="cas-{k}" aria-labelledby="t-{k}">
        <a class="plate" href="https://{dom}" target="_blank" rel="noopener" data-in>
          <span class="art-box plate-art" data-art="plate" data-seed="{seed}" aria-hidden="true"></span>
          <span class="plate-big" aria-hidden="true">{n}</span>
          <span class="device">
            <span class="laptop"><span class="screen"><img data-lz-src="{W}{k}.webp" data-lz-srcset="{W}{k}-640.webp 640w, {W}{k}.webp 1280w" sizes="{sizes_l}" alt="{L('Le site', 'Die Website')} {dom} {L('sur ordinateur', 'auf dem Computer')}" width="1280" height="800" decoding="async"></span><span class="laptop-base" aria-hidden="true"></span></span>
            <span class="phone"><img data-lz-src="{W}{k}-mobile.webp" data-lz-srcset="{W}{k}-mobile-300.webp 300w, {W}{k}-mobile.webp 600w" sizes="{sizes_p}" alt="{L('Le site', 'Die Website')} {dom} {L('sur téléphone', 'auf dem Handy')}" width="600" height="1300" decoding="async"></span>
          </span>
          <span class="visually-hidden">{L(f'Visiter le site {dom} (nouvel onglet)', f'Website {dom} besuchen (neuer Tab)')}</span>
        </a>
        <div class="case-copy" data-in>
          <p class="case-n"><b>{n}</b><span>{sector}</span></p>
          <h3 class="case-name" id="t-{k}">{name}</h3>
          <p class="case-lead">{lead}</p>
          <dl class="case-facts">
            <div><dt>{L('L’enjeu', 'Die Aufgabe')}</dt><dd>{enjeu}</dd></div>
            <div><dt>{L('Notre travail', 'Unsere Arbeit')}</dt><dd><ul class="case-tags">{tag_li}</ul></dd></div>
            <div><dt>{L('Sur le site', 'Auf der Website')}</dt><dd><ul class="case-feat">{feat_li}</ul></dd></div>
          </dl>
          <a class="link-arrow" href="https://{dom}" target="_blank" rel="noopener">{L('Voir', '')} {dom}{L('', ' ansehen')} <span aria-hidden="true">↗</span><span class="visually-hidden">({L('nouvel onglet', 'neuer Tab')})</span></a>
        </div>
      </article>''')
  return '\n'.join(out)

def render_teaser(de, W):
  """Accueil : quatre vignettes sobres qui mènent à la page des réalisations."""
  L = (lambda fr, d: d) if de else (lambda fr, d: fr)
  page = 'projekte/' if de else 'realisations/'
  out = ['      <ol class="works">']
  for i, c in enumerate(CASES):
    k, name, dom, seed, var, sector = c[:6]
    if de: sector = CASES_DE[i][0]
    out.append(f'''        <li class="work" data-in>
          <a href="{page}#cas-{k}">
            <span class="work-pic"><img data-lz-src="{W}{k}-640.webp" data-lz-srcset="{W}{k}-640.webp 640w, {W}{k}.webp 1280w" sizes="(max-width: 760px) 44vw, (max-width: 1100px) 46vw, 300px" alt="" width="640" height="400" decoding="async"></span>
            <span class="work-n">{i+1:02d}</span>
            <span class="work-name">{name}</span>
            <span class="work-sec">{sector}</span>
          </a>
        </li>''')
  out.append('      </ol>')
  return '\n'.join(out)

def render_jump(de):
  return '\n'.join(f'        <li><a href="#cas-{c[0]}"><b>{i+1:02d}</b>{c[1]}</a></li>' for i, c in enumerate(CASES))

import importlib.util
spec = importlib.util.spec_from_file_location('art_de', root / 'tools' / 'art_de.py'); art_de = importlib.util.module_from_spec(spec); spec.loader.exec_module(art_de)

def translate(text, pairs, used):
  for fr, d in pairs:
    if fr in text:
      text = text.replace(fr, d); used.add(fr)
  return text

def depth(text, n):
  """Le modèle est écrit pour art/ (racine = ../) ; on l'adapte à une page n dossiers plus bas."""
  if n == 0: return text
  up = '../' * n
  text = text.replace('"../', '"../' + up).replace(' ../assets/', ' ../' + up + 'assets/')
  return text.replace('href="art.css?', f'href="{up}art.css?').replace('src="art.js?', f'src="{up}art.js?')

tpl = (root / 'art' / 'index.tpl.html').read_text()
base = tpl.replace('@@LOGO@@', logo).replace('@@V@@', V)

# --- habillage commun (bandeau, menu, pied de page) repris de l'accueil pour la page des réalisations
b0 = base.index('<body>') + len('<body>'); b1 = base.index('<main id="main">')
f0 = base.index('</main>') + len('</main>'); f1 = base.index('</body>')
LANG_HOME = '<div class="lang" role="group" aria-label="Langue / Sprache"><a href="./" hreflang="fr" lang="fr" aria-label="Version française" aria-current="page">FR</a><a href="de/" hreflang="de" lang="de" aria-label="Deutsche Version">DE</a></div>'
FOOT_LANG = '<a href="de/" hreflang="de" lang="de">Deutsch</a>'
def chrome(part):
  assert LANG_HOME in part or FOOT_LANG in part
  part = part.replace(LANG_HOME, '@@LANG@@').replace(FOOT_LANG, '@@FLANG@@')
  part = part.replace('href="realisations/"', 'href="./" aria-current="page"')
  part = part.replace('href="#top"', 'href="@@H@@"').replace('href="#main"', 'href="@@MAIN@@"').replace('href="#', 'href="@@H@@#').replace('@@MAIN@@', '#main')
  return part
sub = (root / 'art' / 'realisations.tpl.html').read_text().replace('@@V@@', V)
sub = sub.replace('@@TOP@@', chrome(base[b0:b1]).strip('\n')).replace('@@BOTTOM@@', chrome(base[f0:f1]).strip('\n'))
sub = sub.replace('@@JUMP@@', render_jump(False))

def finish_sub(page, n, home, lang, flang, cases):
  page = depth(page, n)
  page = page.replace('@@H@@', home).replace('@@LANG@@', lang).replace('@@FLANG@@', flang).replace('@@CASES@@', cases)
  assert '@@' not in page, 'balise non remplacée'
  return page

def write(rel, page):
  f = root / 'art' / rel; f.parent.mkdir(parents=True, exist_ok=True); f.write_text(page); print('art/' + rel, len(page))

# --- français
page = base.replace('@@TEASER@@', render_teaser(False, '../assets/work/'))
assert '@@' not in page, 'balise non remplacée'
write('index.html', page)
write('realisations/index.html', finish_sub(sub, 1, '../',
  '<div class="lang" role="group" aria-label="Langue / Sprache"><a href="./" hreflang="fr" lang="fr" aria-label="Version française" aria-current="page">FR</a><a href="../de/projekte/" hreflang="de" lang="de" aria-label="Deutsche Version">DE</a></div>',
  '<a href="../de/projekte/" hreflang="de" lang="de">Deutsch</a>',
  render_cases(False, '../../assets/work/')))

# --- allemand (même texte, traduit phrase par phrase)
used = set()
de = translate(base, art_de.T, used)
de_sub = translate(translate(sub, art_de.T_REAL, used), art_de.T, used)
missing = [fr for fr, d in art_de.T + art_de.T_REAL if fr not in used]
if missing:
  raise SystemExit('Phrases introuvables dans les modèles (traduction à mettre à jour) :\n- ' + '\n- '.join(missing))
de = depth(de, 1).replace('@@TEASER@@', render_teaser(True, '../../assets/work/'))
assert '@@' not in de and 'ß' not in de, 'balise non remplacée ou ß'
write('de/index.html', de)
de_sub = finish_sub(de_sub, 2, '../',
  '<div class="lang" role="group" aria-label="Langue / Sprache"><a href="../../realisations/" hreflang="fr" lang="fr" aria-label="Version française">FR</a><a href="./" hreflang="de" lang="de" aria-label="Deutsche Version" aria-current="page">DE</a></div>',
  '<a href="../../realisations/" hreflang="fr" lang="fr">Français</a>',
  render_cases(True, '../../../assets/work/'))
assert 'ß' not in de_sub
write('de/projekte/index.html', de_sub)

# --- pages légales et 404, dans le style du site (textes : tools/legal_pages.py)
spec = importlib.util.spec_from_file_location('legal_pages', root / 'tools' / 'legal_pages.py'); legal = importlib.util.module_from_spec(spec); spec.loader.exec_module(legal)
def chrome_page(part):
  """Habillage de l'accueil pour une page à côté de lui (art/), sans page courante dans le menu."""
  assert LANG_HOME in part or FOOT_LANG in part
  part = part.replace(LANG_HOME, LANG_HOME.replace(' aria-current="page"', ''))
  part = part.replace('href="realisations/"', 'href="@@H@@realisations/"')
  return part.replace('href="#top"', 'href="@@H@@"').replace('href="#main"', 'href="@@MAIN@@"').replace('href="#', 'href="@@H@@#').replace('@@MAIN@@', '#main')
ltpl = (root / 'art' / 'legal.tpl.html').read_text().replace('@@V@@', V)
ltpl = ltpl.replace('@@TOP@@', chrome_page(base[b0:b1]).strip('\n')).replace('@@BOTTOM@@', chrome_page(base[f0:f1]).strip('\n'))
for out, p, canon in legal.PAGES:
  page = ltpl.replace('@@BODY@@', p['body']).replace('@@INTRO@@', p['intro'] or '')
  for k in ('title', 'desc', 'kicker', 'h1'):
    page = page.replace('@@' + k.upper() + '@@', p[k])
  page = page.replace('@@CANON@@', f'<link rel="canonical" href="https://lerelief.ch/art/{canon}">\n' if canon else '')
  page = page.replace('@@H@@', './')
  page = re.sub(r'\n\s*\n(\s*</header>)', r'\n\1', page)
  assert '@@' not in page, out
  write(out, page)
