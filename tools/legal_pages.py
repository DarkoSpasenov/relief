"""Textes des pages légales et de la page 404 (dans le style du site, cf. art/legal.tpl.html).
Belfaux n'apparaît qu'ici (adresse de l'éditeur), le reste du site dit « Fribourg » (choix de Darko, 3 déc. 2026).
Ne rien inventer : pas de numéro IDE, pas de chiffres. Mettre à jour MAJ si le contenu change.
"""
MAJ = 'décembre 2026'
MAIL = '<a data-email href="@@H@@#contact">info (at) lerelief.ch</a>'

def block(items):
  out = ['      <div class="legal" data-in>']
  for h, body in items:
    out.append(f'        <section class="legal-item">\n          <h2>{h}</h2>\n          {body}\n        </section>')
  out.append(f'        <p class="legal-maj">Dernière mise à jour : {MAJ}</p>')
  out.append('      </div>')
  return '\n'.join(out)

MENTIONS = dict(
  title='Mentions légales',
  desc='Mentions légales du site Le Relief, studio web à Fribourg : éditeur, hébergement, responsabilité et crédits.',
  kicker='Informations',
  h1='Mentions <em>légales</em>',
  intro='',
  body=block([
    ('Éditeur du site', '<p><strong>Le Relief</strong>, studio web<br>Darko Spasenov<br>Route de Lossy 39<br>1782 Belfaux, Suisse<br>' + MAIL + '</p>'),
    ('Équipe', '<ul><li>Darko Spasenov, fondateur, création de sites</li><li>Boris Stankovski, création de sites</li><li>Maik Hufschmid, responsable commercial</li></ul>'),
    ('Hébergement', '<p>Infomaniak Network SA<br>Rue Eugène-Marziano 25<br>1227 Les Acacias (Genève), Suisse<br>Le site et ses données sont hébergés en Suisse.</p>'),
    ('Responsabilité', '<p>Les contenus de ce site sont rédigés avec soin. Le Relief ne peut toutefois pas garantir qu’ils soient exempts d’erreurs, complets ou à jour en permanence, et décline toute responsabilité pour les dommages qui pourraient résulter de leur utilisation.</p>'),
    ('Liens externes', '<p>Ce site renvoie vers des sites tiers, notamment ceux de nos clients. Le Relief n’a aucune influence sur leur contenu et n’en assume pas la responsabilité.</p>'),
    ('Propriété intellectuelle', '<p>Les textes, illustrations, logos et éléments graphiques de ce site appartiennent au Relief. Toute reproduction ou réutilisation demande notre accord écrit. Les aperçus de la page Réalisations montrent des sites conçus par notre studio ; leurs marques et contenus restent la propriété de leurs titulaires.</p>'),
    ('Crédits', '<p>Conception, textes, illustrations et développement : Le Relief. Polices Mona Sans et Inter (licence SIL Open Font), hébergées sur ce site. Les montagnes et le drapeau sont dessinés en code, sans banque d’images.</p>'),
    ('Protection des données', '<p>Voir notre <a href="../confidentialite.html">politique de confidentialité</a>.</p>'),
  ]))

CONFIDENTIALITE = dict(
  title='Confidentialité',
  desc='Politique de confidentialité du site Le Relief : quelles données sont traitées, pourquoi, combien de temps, et vos droits selon la loi suisse sur la protection des données.',
  kicker='Protection des données',
  h1='Politique de <em>confidentialité</em>',
  intro='<p class="sec-intro">Nous traitons le moins de données possible, uniquement pour vous répondre. Cette page explique lesquelles, pourquoi et comment, selon la loi fédérale sur la protection des données (LPD).</p>',
  body=block([
    ('Responsable', '<p><strong>Le Relief</strong>, Darko Spasenov<br>Route de Lossy 39, 1782 Belfaux, Suisse<br>' + MAIL + '</p>'),
    ('Formulaire de devis', '<p>Quand vous demandez un devis, nous recevons les réponses que vous donnez : type de projet, nombre de pages, contenus, délai, budget, votre nom, votre adresse e-mail et, si vous l’écrivez, un message. Ces informations servent uniquement à préparer votre devis et à vous répondre. Elles ne sont ni vendues, ni transmises à des tiers à des fins publicitaires.</p>'),
    ('Envoi du formulaire', '<p>Le formulaire est acheminé jusqu’à notre boîte e-mail par le service Formspree (Formspree, Inc., États-Unis). Les données saisies transitent donc par les États-Unis. En envoyant le formulaire, vous acceptez ce transfert. Si vous préférez l’éviter, écrivez-nous directement par e-mail.</p>'),
    ('Contact par e-mail ou téléphone', '<p>Si vous nous écrivez ou nous appelez, nous utilisons vos coordonnées et le contenu de vos messages uniquement pour traiter votre demande. Notre messagerie est hébergée par Infomaniak, en Suisse.</p>'),
    ('Hébergement et journaux techniques', '<p>Le site est hébergé par Infomaniak Network SA, en Suisse. Pour la sécurité et le bon fonctionnement du site, le serveur enregistre automatiquement des données techniques : adresse IP, date et heure, page demandée, navigateur. Elles ne servent pas à vous identifier.</p>'),
    ('Cookies et statistiques', '<p>Ce site n’utilise aucun cookie, aucun outil de mesure d’audience et aucun traceur publicitaire. Les polices, images et scripts sont servis depuis notre propre hébergement, sans appel à Google ou à d’autres services tiers. Si cela change, cette page sera mise à jour avant.</p>'),
    ('Durée de conservation', '<p>Nous gardons vos demandes le temps de les traiter et d’assurer le suivi d’un éventuel projet. Si un contrat est conclu, les documents liés sont conservés le temps imposé par la loi (en règle générale 10 ans pour les pièces comptables). Sinon, vous pouvez demander leur suppression à tout moment.</p>'),
    ('Vos droits', '<p>Vous pouvez à tout moment savoir quelles données nous avons sur vous, les faire corriger ou supprimer, et vous opposer à leur traitement. Un simple e-mail à ' + MAIL + ' suffit. Si vous estimez que vos données ne sont pas traitées correctement, vous pouvez aussi vous adresser au Préposé fédéral à la protection des données et à la transparence (PFPDT).</p>'),
  ]))

LOST = dict(
  title='Page introuvable',
  desc='Cette page n’existe pas ou plus.',
  kicker='Erreur 404',
  h1='Vous êtes sorti du <em>sentier.</em>',
  intro='<p class="sec-intro">Cette page n’existe pas ou plus. Reprenons depuis le camp de base.</p>',
  body='      <p class="legal-cta" data-in><a class="btn btn-red" href="@@H@@">Retour à l’accueil <span aria-hidden="true">→</span></a><a class="btn btn-line" href="@@H@@realisations/">Voir nos réalisations</a></p>')

PAGES = [('mentions-legales.html', MENTIONS, 'mentions-legales.html'),
         ('confidentialite.html', CONFIDENTIALITE, 'confidentialite.html'),
         ('404.html', LOST, None)]
