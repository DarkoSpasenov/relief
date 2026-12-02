#!/usr/bin/env python3
"""Fabrique la version allemande de.de/index.html à partir de index.html (français).

Usage (depuis la racine du site) :  python3 tools/build-de.py
À relancer après chaque changement de texte dans index.html. Si une phrase
française n'a pas de traduction ci-dessous, le script s'arrête et la nomme.
Allemand de Suisse : jamais de « ß » (on écrit « ss »).
"""
import pathlib, re, sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
BASE = 'https://lerelief.ch/'

# (français, allemand) : remplacés dans cet ordre, texte exact
T = [
  # --- en-tête, référencement ---
  ('<html lang="fr-CH" class="cv-init">', '<html lang="de-CH" class="cv-init">'),
  ('Le Relief — Création de sites internet à Fribourg | Studio web suisse', 'Le Relief — Websites aus Freiburg | Schweizer Webstudio'),
  ('Le Relief, studio web à Belfaux (Fribourg) : sites vitrines, landing pages, refontes, boutiques en ligne et sites avec abonnement. Devis gratuit sous 48 h.',
   'Le Relief, Webstudio in Belfaux (Freiburg): Firmenwebsites, Landingpages, Redesigns, Onlineshops und Websites mit Abo. Kostenlose Offerte in 48 Std.'),
  (f'<link rel="canonical" href="{BASE}">', f'<link rel="canonical" href="{BASE}de/">'),
  ('<meta property="og:locale" content="fr_CH">', '<meta property="og:locale" content="de_CH">'),
  (f'<meta property="og:url" content="{BASE}">', f'<meta property="og:url" content="{BASE}de/">'),
  ('Le Relief — Des sites qui prennent de la hauteur', 'Le Relief — Websites, die hoch hinaus wollen'),
  ('Studio web à Fribourg : sites vitrines, landing pages, refontes, boutiques et sites avec abonnement. Devis gratuit sous 48 h.',
   'Webstudio in Freiburg: Firmenwebsites, Landingpages, Redesigns, Shops und Websites mit Abo. Kostenlose Offerte in 48 Std.'),
  ('Le Relief, studio web suisse : des sites qui prennent de la hauteur', 'Le Relief, Schweizer Webstudio: Websites, die hoch hinaus wollen'),
  # données structurées
  ('"description":"Studio web suisse : création de sites internet sur mesure à Fribourg."', '"description":"Schweizer Webstudio: massgeschneiderte Websites aus Freiburg."'),
  ('{"@type":"AdministrativeArea","name":"Canton de Fribourg"},{"@type":"Country","name":"Suisse"}', '{"@type":"AdministrativeArea","name":"Kanton Freiburg"},{"@type":"Country","name":"Schweiz"}'),
  ('"knowsLanguage":"fr"', '"knowsLanguage":["fr","de"]'),
  ('"jobTitle":"Fondateur et créateur de site web"', '"jobTitle":"Gründer und Webdesigner"'),
  ('"jobTitle":"Créateur de site web"', '"jobTitle":"Webdesigner"'),
  ('"jobTitle":"Responsable commercial"', '"jobTitle":"Verkaufsleiter"'),
  ('"name":"Site vitrine"', '"name":"Firmenwebsite"'),
  ('"name":"Landing page"', '"name":"Landingpage"'),
  ('"name":"Refonte de site"', '"name":"Website-Redesign"'),
  ('"name":"Boutique en ligne"', '"name":"Onlineshop"'),
  ('"name":"Site avec abonnement"', '"name":"Website mit Abo"'),
  (f'"@type":"WebSite","@id":"{BASE}#site","url":"{BASE}","name":"Le Relief","inLanguage":"fr-CH"',
   f'"@type":"WebSite","@id":"{BASE}de/#site","url":"{BASE}de/","name":"Le Relief","inLanguage":"de-CH"'),
  # --- FAQ (données structurées + page) ---
  ('Combien coûte un site ?', 'Was kostet eine Website?'),
  ('Chaque projet est différent. Décrivez-nous le vôtre : vous recevez un devis gratuit sous 48 h.', 'Jedes Projekt ist anders. Beschreiben Sie uns Ihres: Sie erhalten innert 48 Std. eine kostenlose Offerte.'),
  ('Combien de temps faut-il ?', 'Wie lange dauert es?'),
  ('En général 2 à 4 semaines, selon la taille du site et la rapidité des contenus (textes, photos).', 'In der Regel 2 bis 4 Wochen, je nach Grösse der Website und je nachdem, wie schnell die Inhalte (Texte, Fotos) bereit sind.'),
  ('Mon site sera-t-il visible sur Google et sur mobile ?', 'Ist meine Website auf Google und auf dem Handy sichtbar?'),
  ('Oui. Chaque site est pensé d’abord pour le téléphone, rapide, et préparé pour le référencement Google.', 'Ja. Jede Website wird zuerst fürs Handy gedacht, ist schnell und für Google optimiert.'),
  ('Vous occupez-vous de l’hébergement et du nom de domaine ?', 'Kümmern Sie sich um Hosting und Domain?'),
  ('Oui, on peut tout gérer pour vous, ou travailler avec ce que vous avez déjà.', 'Ja, wir übernehmen alles für Sie oder arbeiten mit dem, was Sie schon haben.'),
  ('Et après la mise en ligne ?', 'Und nach dem Launch?'),
  ('On reste là pour les mises à jour, les modifications et les nouvelles pages.', 'Wir bleiben für Updates, Änderungen und neue Seiten da.'),
  # --- navigation ---
  ('Aller au contenu', 'Zum Inhalt'),
  ('aria-label="Le Relief, accueil"', 'aria-label="Le Relief, Startseite"'),
  ('aria-label="Navigation principale"', 'aria-label="Hauptnavigation"'),
  ('<a href="#sommets">Réalisations</a>', '<a href="#sommets">Projekte</a>'),
  ('<a href="#services">Services</a>', '<a href="#services">Leistungen</a>'),
  ('<a href="#studio">Studio</a>', '<a href="#studio">Team</a>'),
  ('<a href="#methode">Méthode</a>', '<a href="#methode">Ablauf</a>'),
  ('<a href="#contact">Contact</a>', '<a href="#contact">Kontakt</a>'),
  ('<a class="lang" href="de/" hreflang="de" lang="de" aria-label="Deutsch">DE</a>', '<a class="lang" href="../" hreflang="fr" lang="fr" aria-label="Français">FR</a>'),
  ('<a class="lang-m" href="de/" hreflang="de" lang="de">Deutsch</a>', '<a class="lang-m" href="../" hreflang="fr" lang="fr">Français</a>'),
  ('Démarrer un projet', 'Projekt starten'),
  ('aria-label="Ouvrir le menu"', 'aria-label="Menü öffnen"'),
  # --- accueil ---
  ('Des sites qui prennent de la <em>hauteur.</em>', 'Websites, die hoch <em>hinaus wollen.</em>'),
  ('Darko, Boris et Maik créent des sites sur mesure, depuis Belfaux, près de Fribourg.', 'Darko, Boris und Maik erstellen massgeschneiderte Websites, in Belfaux bei Freiburg.'),
  ('Parler de mon projet', 'Mein Projekt besprechen'),
  ('Voir nos sites', 'Unsere Websites'),
  ('Derniers sites', 'Neueste Websites'),
  # --- réalisations ---
  ('<p class="kicker">Réalisations</p>', '<p class="kicker">Projekte</p>'),
  ('Nos <em>sommets</em>', 'Unsere <em>Gipfel</em>'),
  ('aria-label="Visiter ', 'aria-label="Besuchen: '),
  (', réalisé par Le Relief"', ', erstellt von Le Relief"'),
  ('alt="Page d’accueil du site ', 'alt="Startseite von '),
  ('01 · Photo immobilière', '01 · Immobilienfotografie'),
  ('Photographe immobilier en Suisse romande : photo, vidéo, drone et home staging.', 'Immobilienfotograf in der Westschweiz: Foto, Video, Drohne und Home Staging.'),
  ('02 · Logiciel SaaS', '02 · SaaS-Software'),
  ('Logiciel suisse de planning d’équipe et de saisie des heures pour PME.', 'Schweizer Software für Teamplanung und Zeiterfassung für KMU.'),
  ('Site produit d’un logiciel', 'Produktwebsite einer Software'),
  ('03 · Salle de sport', '03 · Fitnesscenter'),
  ('Salle de fitness à Fribourg et Neuchâtel, inscription en ligne.', 'Fitnesscenter in Freiburg und Neuenburg, mit Online-Anmeldung.'),
  ('04 · Écouteurs', '04 · Kopfhörer'),
  ('Écouteurs filaires à finition chromée, vendus en ligne.', 'Kabelkopfhörer mit Chrom-Finish, online verkauft.'),
  ('<span class="pill">Site vitrine</span>', '<span class="pill">Firmenwebsite</span>'),
  ('<span class="pill">Site avec abonnement</span>', '<span class="pill">Website mit Abo</span>'),
  ('<span class="pill">Boutique en ligne</span>', '<span class="pill">Onlineshop</span>'),
  # --- services ---
  ('<p class="kicker">Services</p>', '<p class="kicker">Leistungen</p>'),
  ('Nos <em>voies</em>', 'Unsere <em>Routen</em>'),
  ('<span class="v-t">Site vitrine</span><span class="v-d">Présenter votre entreprise, simplement.</span>', '<span class="v-t">Firmenwebsite</span><span class="v-d">Ihr Unternehmen einfach präsentieren.</span>'),
  ('<span class="v-t">Landing page</span><span class="v-d">Une page, un objectif : des demandes.</span>', '<span class="v-t">Landingpage</span><span class="v-d">Eine Seite, ein Ziel: Anfragen.</span>'),
  ('<span class="v-t">Refonte</span><span class="v-d">Votre site actuel, en mieux.</span>', '<span class="v-t">Redesign</span><span class="v-d">Ihre bestehende Website, nur besser.</span>'),
  ('<span class="v-t">Boutique en ligne</span><span class="v-d">Vendre vos produits 24 h/24.</span>', '<span class="v-t">Onlineshop</span><span class="v-d">Ihre Produkte rund um die Uhr verkaufen.</span>'),
  ('<span class="v-t">Site avec abonnement</span><span class="v-d">Membres, inscriptions et paiements en ligne.</span>', '<span class="v-t">Website mit Abo</span><span class="v-d">Mitglieder, Anmeldungen und Online-Zahlungen.</span>'),
  ('<p><b>Devis gratuit</b> sous 48 h, sans engagement.</p>', '<p><b>Kostenlose Offerte</b> innert 48 Std., unverbindlich.</p>'),
  ('Demander un devis', 'Offerte anfragen'),
  # --- équipe ---
  ('<p class="kicker">L’équipe</p>', '<p class="kicker">Das Team</p>'),
  ('La <em>cordée</em>', 'Die <em>Seilschaft</em>'),
  ('<span class="pill pill-red">Fondateur et créateur de site web</span>', '<span class="pill pill-red">Gründer und Webdesigner</span>'),
  ('<span class="pill pill-green">Créateur de site web</span>', '<span class="pill pill-green">Webdesigner</span>'),
  ('<span class="pill pill-blue">Responsable commercial</span>', '<span class="pill pill-blue">Verkaufsleiter</span>'),
  # --- méthode ---
  ('<p class="kicker">Méthode</p>', '<p class="kicker">Ablauf</p>'),
  ('L’<em>ascension</em>', 'Der <em>Aufstieg</em>'),
  ('<h3>On discute</h3>', '<h3>Wir reden</h3>'),
  ('<p class="stage-time">Devis sous 48 h</p>', '<p class="stage-time">Offerte in 48 Std.</p>'),
  ('Un échange pour comprendre votre projet et vos objectifs.', 'Ein Gespräch, um Ihr Projekt und Ihre Ziele zu verstehen.'),
  ('<h3>On crée</h3>', '<h3>Wir gestalten</h3>'),
  ('<p class="stage-time">2 à 4 semaines</p>', '<p class="stage-time">2 bis 4 Wochen</p>'),
  ('Design puis développement, vous validez chaque étape.', 'Design, dann Entwicklung: Sie geben jeden Schritt frei.'),
  ('<h3>On lance</h3>', '<h3>Wir starten</h3>'),
  ('<p class="stage-time">En ligne en 1 jour</p>', '<p class="stage-time">Online in 1 Tag</p>'),
  ('Mise en ligne, référencement Google et suivi.', 'Launch, Google-Optimierung und Betreuung.'),
  # --- FAQ ---
  ('<p class="kicker">FAQ</p>', '<p class="kicker">FAQ</p>'),
  ('Vos <em>questions</em>', 'Ihre <em>Fragen</em>'),
  # --- contact / formulaire ---
  ('Au <em>sommet.</em>', 'Am <em>Gipfel.</em>'),
  ('Devis gratuit sous 48 h</p>', 'Kostenlose Offerte in 48 Std.</p>'),
  ('value="Nouvelle demande — site Le Relief"', 'value="Nouvelle demande — site Le Relief (version allemande)"'),
  ('← Retour', '← Zurück'),
  ('Quel <em>projet</em> ?', 'Welches <em>Projekt</em>?'),
  ('<span>Site vitrine</span></label>', '<span>Firmenwebsite</span></label>'),
  ('<span>Landing page</span></label>', '<span>Landingpage</span></label>'),
  ('<span>Refonte</span></label>', '<span>Redesign</span></label>'),
  ('<span>Boutique</span></label>', '<span>Onlineshop</span></label>'),
  ('<span>Abonnement</span></label>', '<span>Abo</span></label>'),
  ('<span>Je ne sais pas</span></label>', '<span>Weiss noch nicht</span></label>'),
  ('Combien de <em>pages</em> ?', 'Wie viele <em>Seiten</em>?'),
  ('<span data-q-unit>pages</span>', '<span data-q-unit>Seiten</span>'),
  ('aria-label="Nombre de pages"', 'aria-label="Anzahl Seiten"'),
  ('Continuer <span', 'Weiter <span'),
  ('Pour <em>quand</em> ?', 'Bis <em>wann</em>?'),
  ('<span>Dès que possible</span>', '<span>So bald wie möglich</span>'),
  ('<span>Dans 1 à 2 mois</span>', '<span>In 1 bis 2 Monaten</span>'),
  ('<span>Pas pressé</span>', '<span>Keine Eile</span>'),
  ('Textes et <em>photos</em> ?', 'Texte und <em>Fotos</em>?'),
  ('<span>J’ai tout</span>', '<span>Habe ich alles</span>'),
  ('<span>On les crée ensemble</span>', '<span>Machen wir zusammen</span>'),
  ('Dernière <em>étape.</em>', 'Letzter <em>Schritt.</em>'),
  ('placeholder="Nom" aria-label="Nom"', 'placeholder="Name" aria-label="Name"'),
  ('placeholder="E-mail" aria-label="E-mail"', 'placeholder="E-Mail" aria-label="E-Mail"'),
  ('placeholder="Un mot sur votre projet (facultatif)" aria-label="Un mot sur votre projet"', 'placeholder="Ein Wort zu Ihrem Projekt (freiwillig)" aria-label="Ein Wort zu Ihrem Projekt"'),
  ('Recevoir mon devis', 'Offerte erhalten'),
  ('Merci, <em>c’est parti !</em>', 'Danke, <em>los geht’s!</em>'),
  ('Votre devis arrive sous 48 h.', 'Ihre Offerte kommt innert 48 Std.'),
  # --- altimètre, pied de page ---
  ('aria-label="Remonter tout en haut"', 'aria-label="Ganz nach oben"'),
  ('<em data-alti-zone>Vallée</em>', '<em data-alti-zone>Tal</em>'),
  ('<p>Studio web · Route de Lossy 39, 1782 Belfaux</p>', '<p>Webstudio · Route de Lossy 39, 1782 Belfaux</p>'),
  ('aria-label="Liens légaux"', 'aria-label="Rechtliches"'),
  ('>Mentions légales</a>', '>Impressum</a>'),
  ('>Confidentialité</a>', '>Datenschutz</a>'),
  ('aria-label="Notes Google Lighthouse de ce site"', 'aria-label="Google-Lighthouse-Werte dieser Website"'),
  ('<span>Vitesse</span></li>', '<span>Tempo</span></li>'),
  ('<span>Accessibilité</span>', '<span>Barrierefreiheit</span>'),
  ('<span>Bonnes pratiques</span>', '<span>Best Practices</span>'),
]

src = (ROOT / 'index.html').read_text(encoding='utf-8')
html = re.sub(r'<!--.*?-->', '', src, flags=re.S)   # commentaires de travail : pas dans la version allemande
missing = [fr for fr, _ in T if fr not in html]
if missing:
    sys.exit('Introuvable dans index.html (texte changé ?) :\n  ' + '\n  '.join(missing))
for fr, de in T:
    html = html.replace(fr, de)

# chemins : la page allemande est dans /de/
html = re.sub(r'(src|href|data-src|data-lz-src)="(assets/|site-config\.js|mentions-legales\.html|confidentialite\.html)', r'\1="../\2', html)

html = re.sub(r'data-lz-srcset="([^"]*)"', lambda m: 'data-lz-srcset="' + m.group(1).replace('assets/', '../assets/') + '"', html)

# garde-fou : il ne doit plus rester de français visible
leftovers = [w for w in ['Devis', 'Réalisations', 'sommet.', 'Démarrer', 'Combien', 'Retour', 'Envoyer', 'Méthode<'] if w in html]
if leftovers:
    sys.exit('Texte français restant : ' + ', '.join(leftovers))

out = ROOT / 'de' / 'index.html'
out.parent.mkdir(exist_ok=True)
out.write_text(html, encoding='utf-8')
print('OK :', out.relative_to(ROOT))
