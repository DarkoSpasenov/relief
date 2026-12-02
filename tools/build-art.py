"""Fabrique art/index.html à partir de art/index.tpl.html.
- @@LOGO@@  : le mot RELIEF dessiné en SVG, repris de index.html
- @@V@@     : version des fichiers (vide le cache du navigateur après une mise à jour)
- @@CASES@@ : les études de cas des réalisations (contenu ci-dessous)

Les textes des études de cas décrivent uniquement ce qu'on voit sur les sites en ligne.
Aucun chiffre ni résultat commercial : à compléter seulement avec des informations vérifiées.
"""
import re, pathlib, html
root = pathlib.Path(__file__).resolve().parent.parent
V = '20261202j'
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

W = '../assets/work/'
out = []
for i, (k, name, dom, seed, var, sector, lead, enjeu, tags, feats) in enumerate(CASES):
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
            <span class="laptop"><span class="screen"><img data-lz-src="{W}{k}.webp" data-lz-srcset="{W}{k}-640.webp 640w, {W}{k}.webp 1280w" sizes="{sizes_l}" alt="Le site {dom} sur ordinateur" width="1280" height="800" decoding="async"></span><span class="laptop-base" aria-hidden="true"></span></span>
            <span class="phone"><img data-lz-src="{W}{k}-mobile.webp" data-lz-srcset="{W}{k}-mobile-300.webp 300w, {W}{k}-mobile.webp 600w" sizes="{sizes_p}" alt="Le site {dom} sur téléphone" width="600" height="1300" decoding="async"></span>
          </span>
          <span class="visually-hidden">Visiter le site {dom} (nouvel onglet)</span>
        </a>
        <div class="case-copy" data-in>
          <p class="case-n"><b>{n}</b> / {len(CASES):02d}<span>{sector}</span></p>
          <h3 class="case-name" id="t-{k}">{name}</h3>
          <p class="case-lead">{lead}</p>
          <dl class="case-facts">
            <div><dt>L’enjeu</dt><dd>{enjeu}</dd></div>
            <div><dt>Notre travail</dt><dd><ul class="case-tags">{tag_li}</ul></dd></div>
            <div><dt>Sur le site</dt><dd><ul class="case-feat">{feat_li}</ul></dd></div>
          </dl>
          <a class="link-arrow" href="https://{dom}" target="_blank" rel="noopener">Voir {dom} <span aria-hidden="true">↗</span><span class="visually-hidden">(nouvel onglet)</span></a>
        </div>
      </article>''')

tpl = (root / 'art' / 'index.tpl.html').read_text()
page = tpl.replace('@@LOGO@@', logo).replace('@@V@@', V).replace('@@CASES@@', '\n'.join(out))
assert '@@' not in page, 'balise non remplacée'
(root / 'art' / 'index.html').write_text(page)
print('art/index.html', len(page))
