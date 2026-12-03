"""Fabrique art/index.html à partir de art/index.tpl.html.
- @@LOGO@@  : le mot RELIEF dessiné en SVG, repris de index.html
- @@V@@     : version des fichiers (vide le cache du navigateur après une mise à jour)
- @@CASES@@ : les études de cas des réalisations (contenu ci-dessous)

Les textes des études de cas décrivent uniquement ce qu'on voit sur les sites en ligne.
Aucun chiffre ni résultat commercial : à compléter seulement avec des informations vérifiées.
"""
import re, pathlib, html
root = pathlib.Path(__file__).resolve().parent.parent
V = '20261203a'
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
          <p class="case-n"><b>{n}</b> / {len(CASES):02d}<span>{sector}</span></p>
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

tpl = (root / 'art' / 'index.tpl.html').read_text()
base = tpl.replace('@@LOGO@@', logo).replace('@@V@@', V)

# --- français : art/index.html
page = base.replace('@@CASES@@', render_cases(False, '../assets/work/'))
assert '@@' not in page, 'balise non remplacée'
(root / 'art' / 'index.html').write_text(page)
print('art/index.html', len(page))

# --- allemand : art/de/index.html (traductions dans tools/art_de.py)
import importlib.util
spec = importlib.util.spec_from_file_location('art_de', root / 'tools' / 'art_de.py'); art_de = importlib.util.module_from_spec(spec); spec.loader.exec_module(art_de)
de = base
missing = []
for fr, d in art_de.T:
    if fr not in de: missing.append(fr); continue
    de = de.replace(fr, d)
if missing:
    raise SystemExit('Phrases introuvables dans le modèle (traduction à mettre à jour) :\n- ' + '\n- '.join(missing))
# chemins : la page allemande est un dossier plus bas
de = de.replace('"../', '"../../').replace(' ../assets/', ' ../../assets/')
de = de.replace('href="art.css?', 'href="../art.css?').replace('src="art.js?', 'src="../art.js?')
de = de.replace('@@CASES@@', render_cases(True, '../../assets/work/'))
assert '@@' not in de and 'ß' not in de, 'balise non remplacée ou ß'
(root / 'art' / 'de').mkdir(exist_ok=True)
(root / 'art' / 'de' / 'index.html').write_text(de)
print('art/de/index.html', len(de))
