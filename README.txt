LE RELIEF — STUDIO WEB (site statique, GitHub Pages)
==================================================

Nouveau site 3D, refait de zéro. Aucun PHP, aucune base de données.

FICHIERS
--------
index.html              Page d'accueil (français) : la montagne se construit, puis le défilement fait monter la caméra jusqu'au sommet
de/index.html           Version allemande, FABRIQUÉE par tools/build-de.py (ne pas modifier à la main)
mentions-legales.html   Mentions légales
confidentialite.html    Confidentialité
404.html                Page introuvable
site-config.js          E-mail, réseaux, formulaire Formspree (le seul fichier à toucher pour les coordonnées)
assets/relief.css       Tout le style (couleurs dans :root en haut du fichier)
assets/relief-ui.js     Menu, ordinateurs 3D qui s'ouvrent, cartes inclinables, formulaire
assets/relief-3d.min.js Paysage alpin 3D du hero (three.js), version compilée
src/relief-3d.js        Source lisible de la scène 3D
assets/work/            Captures des sites réalisés (1280×800, .webp)
assets/fonts/           Polices Mona Sans (titres) + Bricolage Grotesque (logo) + Inter, hébergées sur le site

AJOUTER UNE RÉALISATION
-----------------------
1. Mettre la capture dans assets/work/nom.webp (1280×800).
2. Dans index.html, section RÉALISATIONS, copier un bloc <article class="climb"> et changer
   le numéro du sommet, le nom, la catégorie, le texte, les liens et l'image.
   Captures prises à 1280×800 dans le navigateur, page d’accueil en haut.

VERSION ALLEMANDE DU SITE EN LIGNE (lerelief.ch/de/)
----------------------------------------------------
Le site en ligne est la version artistique (art/). Sa version allemande art/de/index.html est FABRIQUÉE
par tools/build-art.py avec les traductions de tools/art_de.py (ne pas modifier la page à la main).
Après un changement de texte dans art/index.tpl.html : python3 tools/build-art.py puis python3 tools/build-infomaniak.py.
Si une phrase n'a plus de traduction, le script la nomme : la mettre à jour dans tools/art_de.py.

ANCIENNE VERSION ALLEMANDE (/de/, site 3D)
------------------------------------------
Après chaque changement de texte dans index.html :
  python3 tools/build-de.py
Si une phrase n'a pas de traduction, le script la nomme : l'ajouter dans la liste T du script.
Allemand de Suisse : « ss » et jamais « ß ».

PLACES LIBRES
-------------
Dans site-config.js, « disponibilite » : nombre de places et mois (0 = mois prochain automatique).

VITESSE (Google Lighthouse 100)
-------------------------------
- assets/poster-d.webp / poster-m.webp : image fixe de la montagne, affichée tout de suite.
  La 3D (relief-3d.min.js) se charge au premier geste (souris, toucher, molette, clavier) ou 6 s
  après le chargement, déjà construite, et remplace l'image en fondu.
  Si la scène 3D change : refaire les deux images (capture de la 3D avec ?build=99, sans le texte).
- Images des réalisations et de l'équipe : attribut data-lz-src, chargées un écran avant d'y arriver.
- Polices allégées (Latin seulement) : mona-cond.woff2 = titres (900, condensé), mona.woff2 = 700-900 normal.
  Le mot « le relief. » du logo est dessiné en SVG dans index.html (pas de police à charger).
- Mesurer : npx lighthouse <url> --only-categories=performance (mobile) et --preset=desktop.

RECOMPILER LA SCÈNE 3D (seulement si src/relief-3d.js change)
------------------------------------------------------------
  npm i three@0.169.0 esbuild
  npx esbuild src/relief-3d.js --bundle --minify --format=esm --target=es2020 \
      --legal-comments=eof --outfile=assets/relief-3d.min.js

PHOTO DE BORIS
----------------------
Mettre assets/boris-portrait.webp (600×750) et remplacer le bloc .member-mono
dans la section STUDIO par une <img>, comme pour Darko.

MISE EN LIGNE
-------------
GitHub Pages : Settings > Pages > branche main, dossier racine.

CACHE DES NAVIGATEURS
---------------------
Après chaque modification de relief.css ou des .js, changer le ?v=AAAAMMJJ dans les balises
<link>/<script> en haut de index.html (et des pages légales pour le CSS), sinon les visiteurs
gardent l'ancienne version en cache.

VERSION ARTISTIQUE (/art/) — essai du 2 décembre 2026
-----------------------------------------------------
art/index.html   FABRIQUÉE par tools/build-art.py à partir de art/index.tpl.html
                 (logo, formulaire et FAQ repris de index.html). Ne pas modifier à la main.
art/art.css      Style de cette version
art/art.js       Décor dessiné en code (montagnes à facettes, soleil, courbes de niveau), menu, formulaire
Pas dans Google (noindex) tant qu'elle n'est pas choisie.
