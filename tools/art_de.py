"""Traductions allemandes de la version artistique.
T : accueil et habillage commun (art/index.tpl.html -> art/de/index.html et art/de/projekte/).
T_REAL : en plus, pour la page des réalisations (art/realisations.tpl.html -> art/de/projekte/index.html).

Utilisé par tools/build-art.py. Chaque paire (français, allemand) remplace un texte EXACT du modèle.
Si une phrase française change dans le modèle, le script s'arrête et nomme la phrase à mettre à jour ici.

Allemand de Suisse : « ss » et jamais « ß », « Offerte » (devis), « innert » (sous), « Handy », « KMU ».
« Fribourg » = « Freiburg » ; on ne parle pas de Belfaux dans les textes (seulement dans l'adresse postale).
Les valeurs envoyées par le formulaire (value="...") restent en français pour que les demandes
arrivent dans la même langue ; un champ caché « langue » indique « Allemand ».
"""

T = [
  # ---------- en-tête, référencement ----------
  ('<html lang="fr-CH">', '<html lang="de-CH">'),
  ('<title>Le Relief — Création de sites internet sur mesure à Fribourg | Studio web suisse</title>',
   '<title>Le Relief — Massgeschneiderte Websites aus Freiburg | Schweizer Webstudio</title>'),
  ('content="Le Relief, studio web indépendant à Belfaux (Fribourg) : sites vitrines, boutiques en ligne, refontes et sites avec abonnement pour PME, commerces et indépendants. Devis gratuit sous 48 h."',
   'content="Le Relief, unabhängiges Webstudio in Freiburg: Firmenwebsites, Onlineshops, Redesigns und Websites mit Abo für KMU, Geschäfte und Selbstständige. Kostenlose Offerte innert 48 Std."'),
  ('<link rel="canonical" href="https://lerelief.ch/art/">', '<link rel="canonical" href="https://lerelief.ch/art/de/">'),
  ('<meta property="og:locale" content="fr_CH">', '<meta property="og:locale" content="de_CH">\n<meta property="og:locale:alternate" content="fr_CH">'),
  ('<meta property="og:url" content="https://lerelief.ch/art/">', '<meta property="og:url" content="https://lerelief.ch/art/de/">'),
  ('content="Le Relief — Un site à la hauteur de votre entreprise"', 'content="Le Relief — Eine Website auf Augenhöhe mit Ihrem Unternehmen"'),
  ('content="Studio web indépendant à Fribourg. Sites sur mesure pour PME, commerces et indépendants. Devis gratuit sous 48 h."',
   'content="Unabhängiges Webstudio in Freiburg. Massgeschneiderte Websites für KMU, Geschäfte und Selbstständige. Kostenlose Offerte innert 48 Std."'),
  ('content="Le Relief, studio web suisse : un site à la hauteur de votre entreprise"', 'content="Le Relief, Schweizer Webstudio: eine Website auf Augenhöhe mit Ihrem Unternehmen"'),

  # ---------- données structurées ----------
  ('"slogan":"Un site à la hauteur de votre entreprise."', '"slogan":"Eine Website auf Augenhöhe mit Ihrem Unternehmen."'),
  ('"description":"Studio web indépendant : création de sites internet sur mesure à Fribourg."', '"description":"Unabhängiges Webstudio: massgeschneiderte Websites aus Freiburg."'),
  ('{"@type":"AdministrativeArea","name":"Canton de Fribourg"},{"@type":"Country","name":"Suisse"}', '{"@type":"AdministrativeArea","name":"Kanton Freiburg"},{"@type":"Country","name":"Schweiz"}'),
  ('"jobTitle":"Fondateur et créateur de sites web"', '"jobTitle":"Gründer und Webdesigner"'),
  ('"jobTitle":"Créateur de sites web"', '"jobTitle":"Webdesigner"'),
  ('"jobTitle":"Responsable commercial"', '"jobTitle":"Verkaufsleiter"'),
  ('"name":"Expertises"', '"name":"Leistungen"'),
  ('"name":"Site vitrine"', '"name":"Firmenwebsite"'),
  ('"name":"Landing page"', '"name":"Landingpage"'),
  ('"name":"Refonte de site"', '"name":"Website-Redesign"'),
  ('"name":"Boutique en ligne"', '"name":"Onlineshop"'),
  ('"name":"Site avec abonnement"', '"name":"Website mit Abo"'),
  ('{"@type":"WebPage","@id":"https://lerelief.ch/art/#page","url":"https://lerelief.ch/art/","name":"Le Relief — Création de sites internet sur mesure à Fribourg","inLanguage":"fr-CH"',
   '{"@type":"WebPage","@id":"https://lerelief.ch/art/de/#page","url":"https://lerelief.ch/art/de/","name":"Le Relief — Massgeschneiderte Websites aus Freiburg","inLanguage":"de-CH"'),
  ('"name":"Réalisations"', '"name":"Projekte"'),

  # ---------- FAQ (données structurées + page) ----------
  ('Combien coûte un site ?', 'Was kostet eine Website?'),
  ('Chaque projet est différent. Décrivez-nous le vôtre : vous recevez un devis gratuit et détaillé sous 48 h.',
   'Jedes Projekt ist anders. Beschreiben Sie uns Ihres: Sie erhalten innert 48 Std. eine kostenlose, detaillierte Offerte.'),
  ('Combien de temps faut-il ?', 'Wie lange dauert es?'),
  ('En général 2 à 4 semaines, selon la taille du site et la rapidité à laquelle les contenus (textes, photos) sont prêts.',
   'In der Regel 2 bis 4 Wochen, je nach Grösse der Website und je nachdem, wie schnell die Inhalte (Texte, Fotos) bereit sind.'),
  ('Mon site sera-t-il visible sur Google et sur mobile ?', 'Ist meine Website auf Google und auf dem Handy sichtbar?'),
  ('Oui. Chaque site est pensé d’abord pour le téléphone, rapide, et préparé pour le référencement Google.',
   'Ja. Jede Website wird zuerst fürs Handy gedacht, ist schnell und für Google vorbereitet.'),
  ('Vous occupez-vous de l’hébergement et du nom de domaine ?', 'Kümmern Sie sich um Hosting und Domain?'),
  ('Oui, nous pouvons tout gérer pour vous, ou travailler avec ce que vous avez déjà.', 'Ja, wir können alles für Sie übernehmen oder mit dem arbeiten, was Sie bereits haben.'),
  ('Et après la mise en ligne ?', 'Und nach dem Launch?'),
  ('Nous restons disponibles pour les mises à jour, les modifications et les nouvelles pages.', 'Wir bleiben für Updates, Änderungen und neue Seiten für Sie da.'),

  # ---------- sélecteur de langue ----------
  ('<a href="./" hreflang="fr" lang="fr" aria-label="Version française" aria-current="page">FR</a><a href="de/" hreflang="de" lang="de" aria-label="Deutsche Version">DE</a>',
   '<a href="../" hreflang="fr" lang="fr" aria-label="Version française">FR</a><a href="./" hreflang="de" lang="de" aria-label="Deutsche Version" aria-current="page">DE</a>'),
  ('<a href="de/" hreflang="de" lang="de">Deutsch</a>', '<a href="../" hreflang="fr" lang="fr">Français</a>'),

  # ---------- navigation ----------
  ('>Aller au contenu<', '>Zum Inhalt<'),
  ('aria-label="Le Relief, retour en haut de la page"', 'aria-label="Le Relief, zurück nach oben"'),
  ('aria-label="Navigation principale"', 'aria-label="Hauptnavigation"'),
  ('aria-label="Ouvrir le menu"', 'aria-label="Menü öffnen"'),
  ('aria-label="Menu"', 'aria-label="Menü"'),
  ('aria-label="Pied de page"', 'aria-label="Fusszeile"'),
  ('>Réalisations</a>', '>Projekte</a>'),
  ('>Expertises</a>', '>Leistungen</a>'),
  ('>Méthode</a>', '>Ablauf</a>'),
  ('>Questions</a>', '>Fragen</a>'),
  ('Démarrer mon projet', 'Projekt starten'),

  # ---------- accueil ----------
  ('<span>Studio Web</span><span>Canton de Fribourg</span>', '<span>Webstudio</span><span>Kanton Freiburg</span>'),
  ('Un site à la <em>hauteur</em> de votre entreprise.', 'Eine Website auf <em>Augenhöhe</em> mit Ihrem Unternehmen.'),
  ('Nous concevons et développons des sites sur mesure pour les PME, commerces et indépendants en Suisse. Clairs, rapides, et pensés pour vous amener des clients.',
   'Wir gestalten und entwickeln massgeschneiderte Websites für KMU, Geschäfte und Selbstständige in der Schweiz. Klar, schnell und darauf ausgelegt, Ihnen Kunden zu bringen.'),
  ('<b>Darko, Boris et Maik</b>', '<b>Darko, Boris und Maik</b>'),
  ('Vous parlez directement à l’équipe qui crée votre site.', 'Sie sprechen direkt mit dem Team, das Ihre Website erstellt.'),
  ('<li>Devis gratuit sous 48 h</li>', '<li>Kostenlose Offerte innert 48 Std.</li>'),
  ('<li>Sans engagement</li>', '<li>Unverbindlich</li>'),
  ('<span>Belfaux, 640 m</span>', '<span>Freiburg, Schweiz</span>'),
  ('Cliquez : un sommet pousse', 'Klicken: ein Gipfel wächst'),
  ('Touchez : un sommet pousse', 'Tippen: ein Gipfel wächst'),

  # ---------- réalisations ----------
  ('<p class="kicker"><b>01</b>Réalisations</p>', '<p class="kicker"><b>01</b>Projekte</p>'),
  ('Quelques <em>sommets</em>', 'Einige <em>Gipfel</em>'),
  ('Une sélection parmi nos nombreux projets. Chacun conçu et développé sur mesure, pour l’ordinateur comme pour le téléphone.',
   'Eine Auswahl aus unseren vielen Projekten. Jede massgeschneidert gestaltet und entwickelt, für den Computer wie fürs Handy.'),
  ('href="realisations/"', 'href="projekte/"'),
  ('Voir nos réalisations', 'Alle Projekte ansehen'),
  ('Votre entreprise pourrait être le prochain sommet.', 'Ihr Unternehmen könnte der nächste Gipfel sein.'),

  # ---------- expertises ----------
  ('<p class="kicker"><b>02</b>Services</p>', '<p class="kicker"><b>02</b>Angebot</p>'),
  ('Nos <em>expertises</em>', 'Unsere <em>Leistungen</em>'),
  ('Pas besoin de connaissances techniques. Choisissez ce dont votre entreprise a besoin, on s’occupe du reste.',
   'Technisches Wissen ist nicht nötig. Wählen Sie, was Ihr Unternehmen braucht, um den Rest kümmern wir uns.'),
  ('<h3 class="xp-t">Site vitrine</h3>', '<h3 class="xp-t">Firmenwebsite</h3>'),
  ('Présenter votre entreprise avec sérieux et être trouvé sur Google.', 'Ihr Unternehmen professionell präsentieren und auf Google gefunden werden.'),
  ('Artisans, indépendants, PME', 'Handwerk, Selbstständige, KMU'),
  ('<h3 class="xp-t">Landing page</h3>', '<h3 class="xp-t">Landingpage</h3>'),
  ('Une page, une offre, un seul objectif : recevoir des demandes.', 'Eine Seite, ein Angebot, ein einziges Ziel: Anfragen erhalten.'),
  ('Lancement, campagne publicitaire', 'Lancierung, Werbekampagne'),
  ('<h3 class="xp-t">Refonte</h3>', '<h3 class="xp-t">Redesign</h3>'),
  ('Votre site est daté, lent ou difficile à lire sur téléphone ? On le reprend.', 'Ihre Website ist veraltet, langsam oder auf dem Handy schwer lesbar? Wir machen sie neu.'),
  ('Site existant à moderniser', 'Bestehende Website modernisieren'),
  ('<h3 class="xp-t">Boutique en ligne</h3>', '<h3 class="xp-t">Onlineshop</h3>'),
  ('Vendre vos produits jour et nuit, du panier au paiement.', 'Ihre Produkte rund um die Uhr verkaufen, vom Warenkorb bis zur Zahlung.'),
  ('Commerces, marques, créateurs', 'Geschäfte, Marken, Kreative'),
  ('<h3 class="xp-t">Site avec abonnement</h3>', '<h3 class="xp-t">Website mit Abo</h3>'),
  ('Inscriptions, espace membre et paiements en ligne.', 'Anmeldungen, Mitgliederbereich und Onlinezahlungen.'),
  ('Salles de sport, clubs, services', 'Fitnesscenter, Vereine, Dienstleister'),
  ('Compris dans chaque projet', 'In jedem Projekt inbegriffen'),
  ('<li>Design sur mesure</li>', '<li>Massgeschneidertes Design</li>'),
  ('<li>Pensé d’abord pour le téléphone</li>', '<li>Zuerst fürs Handy gedacht</li>'),
  ('<li>Préparé pour Google</li>', '<li>Bereit für Google</li>'),
  ('<li>Hébergement et nom de domaine, si besoin</li>', '<li>Hosting und Domain, falls nötig</li>'),
  ('<li>Suivi après la mise en ligne</li>', '<li>Betreuung nach dem Launch</li>'),

  # ---------- studio ----------
  ('<p class="kicker"><b>03</b>L’équipe</p>', '<p class="kicker"><b>03</b>Das Team</p>'),
  ('Notre <em>studio</em>', 'Unser <em>Studio</em>'),
  ('Un studio indépendant, installé à Belfaux, près de Fribourg.', 'Ein unabhängiges Studio aus Freiburg.'),
  ('Vous échangez directement avec l’équipe qui conçoit et développe votre site, du premier appel à la mise en ligne.',
   'Sie sprechen direkt mit dem Team, das Ihre Website gestaltet und entwickelt, vom ersten Anruf bis zum Launch.'),
  ('>Parler avec nous<', '>Sprechen Sie mit uns<'),
  ('alt="Portrait de Darko Spasenov, fondateur du Relief"', 'alt="Porträt von Darko Spasenov, Gründer von Le Relief"'),
  ('alt="Portrait de Boris Stankovski"', 'alt="Porträt von Boris Stankovski"'),
  ('alt="Portrait de Maik Hufschmid"', 'alt="Porträt von Maik Hufschmid"'),
  ('<p class="mate-role">Fondateur · création de sites</p>', '<p class="mate-role">Gründer · Webdesign</p>'),
  ('<p class="mate-role">Création de sites</p>', '<p class="mate-role">Webdesign</p>'),
  ('<p class="mate-role">Responsable commercial</p>', '<p class="mate-role">Verkaufsleiter</p>'),

  # ---------- méthode ----------
  ('<p class="kicker"><b>04</b>Processus</p>', '<p class="kicker"><b>04</b>Prozess</p>'),
  ('Notre <em>méthode</em>', 'Unser <em>Ablauf</em>'),
  ('Trois étapes, un interlocuteur, aucune surprise.', 'Drei Schritte, ein Ansprechpartner, keine Überraschungen.'),
  ('<h3>Échange</h3><p class="st-t">Devis sous 48 h</p><p>Nous écoutons votre projet et vos objectifs, puis vous envoyons un devis clair.</p>',
   '<h3>Gespräch</h3><p class="st-t">Offerte innert 48 Std.</p><p>Wir hören uns Ihr Projekt und Ihre Ziele an und senden Ihnen eine klare Offerte.</p>'),
  ('<h3>Création</h3><p class="st-t">2 à 4 semaines</p><p>Maquette, puis développement. Vous validez chaque étape avant la suivante.</p>',
   '<h3>Gestaltung</h3><p class="st-t">2 bis 4 Wochen</p><p>Zuerst der Entwurf, dann die Entwicklung. Sie geben jeden Schritt frei, bevor es weitergeht.</p>'),
  ('<h3>Mise en ligne</h3><p class="st-t">En ligne en 1 jour</p><p>Publication, préparation pour Google et suivi après le lancement.</p>',
   '<h3>Launch</h3><p class="st-t">In 1 Tag online</p><p>Aufschalten, Vorbereitung für Google und Betreuung nach dem Start.</p>'),

  # ---------- témoignages (section masquée) ----------
  ('<b>—</b>Témoignages', '<b>—</b>Kundenstimmen'),
  ('Ils en <em>parlent</em>', 'Das sagen <em>Kunden</em>'),
  ('<p>Citation du client.</p>', '<p>Zitat des Kunden.</p>'),
  ('<b>Prénom Nom</b><span>Entreprise · site.ch</span>', '<b>Vorname Name</b><span>Unternehmen · site.ch</span>'),

  # ---------- FAQ ----------
  ('Vos <em>questions</em>', 'Ihre <em>Fragen</em>'),
  ('Une autre question ? <a', 'Noch eine Frage? <a'),

  # ---------- contact ----------
  ('<p class="kicker"><b>06</b>Contact</p>', '<p class="kicker"><b>06</b>Kontakt</p>'),
  ('Donnons vie à votre <em>projet.</em>', 'Starten wir Ihr <em>Projekt.</em>'),
  ('Six questions, deux minutes. Vous recevez un devis gratuit et détaillé sous 48 h.', 'Sechs Fragen, zwei Minuten. Sie erhalten innert 48 Std. eine kostenlose, detaillierte Offerte.'),
  ('<li>Devis gratuit, sans engagement</li>', '<li>Kostenlose, unverbindliche Offerte</li>'),
  ('<li>Réponse personnelle sous 48 h</li>', '<li>Persönliche Antwort innert 48 Std.</li>'),
  ('<li>Vos données servent uniquement à vous répondre</li>', '<li>Ihre Daten dienen nur dazu, Ihnen zu antworten</li>'),
  ('Vous préférez écrire directement ?', 'Lieber direkt schreiben?'),

  # ---------- formulaire (les value="..." restent en français) ----------
  ('<input type="hidden" name="_subject" value="Nouvelle demande — site Le Relief">', '<input type="hidden" name="_subject" value="Nouvelle demande (allemand) — site Le Relief">'),
  ('<input type="hidden" name="langue" value="Français">', '<input type="hidden" name="langue" value="Allemand">'),
  ('>← Retour<', '>← Zurück<'),
  ('Question <b data-q-n>1</b> sur <span data-q-tot>6</span>', 'Frage <b data-q-n>1</b> von <span data-q-tot>6</span>'),
  ('Quel <em>projet</em> ?', 'Welches <em>Projekt</em>?'),
  ('<span>Site vitrine</span></label>', '<span>Firmenwebsite</span></label>'),
  ('<span>Landing page</span></label>', '<span>Landingpage</span></label>'),
  ('<span>Refonte</span></label>', '<span>Redesign</span></label>'),
  ('<span>Boutique</span></label>', '<span>Onlineshop</span></label>'),
  ('<span>Abonnement</span></label>', '<span>Abo</span></label>'),
  ('<span>Je ne sais pas</span></label>', '<span>Noch offen</span></label>'),
  ('Combien de <em>pages</em> ?', 'Wie viele <em>Seiten</em>?'),
  ('<span data-q-unit>pages</span>', '<span data-q-unit>Seiten</span>'),
  ('aria-label="Nombre de pages"', 'aria-label="Anzahl Seiten"'),
  ('>Continuer <span', '>Weiter <span'),
  ('Pour <em>quand</em> ?', 'Bis <em>wann</em>?'),
  ('<span>Dès que possible</span>', '<span>So bald wie möglich</span>'),
  ('<span>Dans 1 à 2 mois</span>', '<span>In 1 bis 2 Monaten</span>'),
  ('<span>Pas pressé</span>', '<span>Keine Eile</span>'),
  ('Un <em>budget</em> en tête ?', 'Schon ein <em>Budget</em> im Kopf?'),
  ('Facultatif. Cela nous aide à proposer la bonne solution.', 'Freiwillig. Das hilft uns, die passende Lösung vorzuschlagen.'),
  ('<span>Moins de 2 000 CHF</span>', '<span>Unter CHF 2’000</span>'),
  ('<span>2 000 – 5 000 CHF</span>', '<span>CHF 2’000 – 5’000</span>'),
  ('<span>5 000 – 10 000 CHF</span>', '<span>CHF 5’000 – 10’000</span>'),
  ('<span>Plus de 10 000 CHF</span>', '<span>Über CHF 10’000</span>'),
  ('<span>À définir ensemble</span>', '<span>Gemeinsam festlegen</span>'),
  ('Passer cette question →', 'Frage überspringen →'),
  ('Textes et <em>photos</em> ?', 'Texte und <em>Fotos</em>?'),
  ('<span>J’ai tout</span>', '<span>Ich habe alles</span>'),
  ('<span>On les crée ensemble</span>', '<span>Erstellen wir gemeinsam</span>'),
  ('Dernière <em>étape.</em>', 'Letzter <em>Schritt.</em>'),
  ('<label for="f-nom">Nom</label>', '<label for="f-nom">Name</label>'),
  ('Indiquez votre nom.', 'Bitte geben Sie Ihren Namen an.'),
  ('Indiquez une adresse e-mail valide, par exemple nom@entreprise.ch.', 'Bitte geben Sie eine gültige E-Mail-Adresse an, zum Beispiel name@firma.ch.'),
  ('Votre projet en quelques mots <span>(facultatif)</span>', 'Ihr Projekt in wenigen Worten <span>(freiwillig)</span>'),
  ('Recevoir mon devis', 'Offerte erhalten'),
  ('En envoyant, vous acceptez que nous utilisions ces informations pour vous répondre. <a href="../confidentialite.html">Confidentialité</a>',
   'Mit dem Absenden sind Sie einverstanden, dass wir diese Angaben verwenden, um Ihnen zu antworten. <a href="../confidentialite.html" hreflang="fr">Datenschutz (Französisch)</a>'),
  ('Merci<span data-q-name></span>, <em>c’est parti.</em>', 'Danke<span data-q-name></span>, <em>los geht’s.</em>'),
  ('Votre demande est bien arrivée. Nous revenons vers vous sous 48 h<span data-q-mail></span>.', 'Ihre Anfrage ist angekommen. Wir melden uns innert 48 Std.<span data-q-mail></span>.'),

  # ---------- pied de page ----------
  ('<p>Un site à la hauteur de votre entreprise.</p>', '<p>Eine Website auf Augenhöhe mit Ihrem Unternehmen.</p>'),
  ('Le Relief, studio web<br>Route de Lossy 39<br>1782 Belfaux, Suisse<br>', 'Le Relief, Webstudio<br>Route de Lossy 39<br>1782 Belfaux, Schweiz<br>'),
  ('<a href="../mentions-legales.html">Mentions légales</a>', '<a href="../mentions-legales.html" hreflang="fr">Impressum (FR)</a>'),
  ('<a href="../confidentialite.html">Confidentialité</a>', '<a href="../confidentialite.html" hreflang="fr">Datenschutz (FR)</a>'),
]

# ---------- page des réalisations (art/realisations.tpl.html) ----------
T_REAL = [
  ('<title>Réalisations — Sites internet créés par Le Relief, studio web à Fribourg</title>',
   '<title>Projekte — Websites von Le Relief, Webstudio in Freiburg</title>'),
  ('content="Delta View, Tytoo, Fit2010, ChromePods et d’autres : des sites conçus et développés sur mesure par Le Relief, studio web à Fribourg. Ce que nous avons fait, et ce qu’on trouve sur chaque site."',
   'content="Delta View, Tytoo, Fit2010, ChromePods und mehr: Websites, massgeschneidert gestaltet und entwickelt von Le Relief, Webstudio in Freiburg. Was wir gemacht haben und was man auf jeder Website findet."'),
  ('<link rel="canonical" href="https://lerelief.ch/art/realisations/">', '<link rel="canonical" href="https://lerelief.ch/art/de/projekte/">'),
  ('<meta property="og:url" content="https://lerelief.ch/art/realisations/">', '<meta property="og:url" content="https://lerelief.ch/art/de/projekte/">'),
  ('content="Réalisations — Le Relief"', 'content="Projekte — Le Relief"'),
  ('content="Une sélection parmi nos nombreux projets, chacun conçu et développé sur mesure par Le Relief, à Fribourg."',
   'content="Eine Auswahl aus unseren vielen Projekten, jede massgeschneidert gestaltet und entwickelt von Le Relief in Freiburg."'),
  ('{"@type":"CollectionPage","@id":"https://lerelief.ch/art/realisations/#page","url":"https://lerelief.ch/art/realisations/","name":"Réalisations — Le Relief","inLanguage":"fr-CH"',
   '{"@type":"CollectionPage","@id":"https://lerelief.ch/art/de/projekte/#page","url":"https://lerelief.ch/art/de/projekte/","name":"Projekte — Le Relief","inLanguage":"de-CH"'),
  ('{"@type":"ListItem","position":1,"name":"Accueil","item":"https://lerelief.ch/art/"},{"@type":"ListItem","position":2,"name":"Réalisations","item":"https://lerelief.ch/art/realisations/"}',
   '{"@type":"ListItem","position":1,"name":"Startseite","item":"https://lerelief.ch/art/de/"},{"@type":"ListItem","position":2,"name":"Projekte","item":"https://lerelief.ch/art/de/projekte/"}'),
  ('>Accueil</a>', '>Startseite</a>'),
  ('<span aria-current="page">Réalisations</span>', '<span aria-current="page">Projekte</span>'),
  ('<b>—</b>Réalisations</p>', '<b>—</b>Projekte</p>'),
  ('aria-label="Aller à une réalisation"', 'aria-label="Zu einem Projekt springen"'),
  ('aria-label="Études de cas"', 'aria-label="Fallstudien"'),
]
