<?php
/* Préparateur de contrat (Darko seul) : un brief ou une fiche client → formulaire prérempli → contrat prêt à imprimer.
   Le texte est un MODÈLE : à faire relire par un juriste avant la première utilisation. */
declare(strict_types=1);

const PRESTATAIRE = [
    'nom' => 'Le Relief', 'resp' => 'Darko Spasenov', 'adresse' => 'Route de Lossy 39, 1782 Belfaux',
    'email' => 'info@lerelief.ch', 'tel' => '+41 77 915 49 43', 'site' => 'lerelief.ch',
];
const TVA_OPTS = [
    'non'  => 'Non assujetti à la TVA (prix nets)',
    'excl' => 'TVA 8,1 % en sus',
    'incl' => 'TVA 8,1 % comprise',
];

/* valeur d'un champ du brief à partir de son libellé (« 4. Projet — Type de site » → bf($f, 'Type de site')) */
function bf(array $fields, string $label): string
{
    foreach ($fields as $k => $v) if (preg_match('/—\s*' . preg_quote($label, '/') . '$/u', (string)$k)) return trim((string)$v);
    return '';
}

function contrat_defaults(?array $brief, ?array $client): array
{
    $f = $brief ? (json_decode((string)$brief['fields_json'], true) ?: []) : [];
    $ent = $client['entreprise'] ?? ($brief['entreprise'] ?? '');
    $type = bf($f, 'Type de site') ?: 'Site vitrine';
    $pages = bf($f, 'Nombre de pages');
    $liste = bf($f, 'Pages souhaitées');
    $fonc = bf($f, 'Fonctionnalités');
    $lang = bf($f, 'Langues du site') ?: 'Français';
    $textes = bf($f, 'Les textes');
    $photos = bf($f, 'Les photos');
    $logo = bf($f, 'Ont-ils un logo ?');
    $maj = bf($f, 'Après la mise en ligne, qui met à jour le site ?');
    $maint = bf($f, 'Intéressé par un suivi mensuel (mises à jour, sécurité, petites modifs) ?');

    $pr = ['Conception graphique sur mesure : une maquette de la page d’accueil soumise au Client pour validation'];
    $pr[] = 'Réalisation du site' . ($pages && ctype_digit($pages) ? ' de ' . $pages . ' page' . ((int)$pages > 1 ? 's' : '') : '') . ($liste ? ' : ' . $liste : '');
    $pr[] = 'Affichage adapté aux ordinateurs, tablettes et téléphones';
    if ($fonc) $pr[] = 'Fonctionnalités : ' . $fonc;
    $nbProd = bf($f, 'Combien de produits à vendre ?');
    $paie = bf($f, 'Moyens de paiement');
    if (stripos($type, 'Boutique') !== false) $pr[] = 'Boutique en ligne' . ($nbProd && $nbProd !== 'Ne sait pas encore' ? ' : mise en place du catalogue (' . $nbProd . ' produits)' : '') . ($paie ? ', paiement par ' . $paie : '');
    if (stripos($type, 'Réservation') !== false) $pr[] = 'Prise de rendez-vous / réservation en ligne';
    $pr[] = 'Langue' . (strpos($lang, ',') !== false ? 's' : '') . ' du site : ' . $lang . (strpos($lang, ',') !== false ? ' (traductions fournies par le Client, sauf mention contraire)' : '');
    if (in_array($textes, ['Le Relief les rédige', 'Un peu des deux'], true)) $pr[] = 'Rédaction des textes' . ($textes === 'Un peu des deux' ? ' en complément de ceux fournis par le Client' : '');
    if ($photos === 'Photos à faire (shooting)') $pr[] = 'Séance photo (lieu et durée à convenir)';
    if ($photos === 'Photos de banque d’images') $pr[] = 'Sélection de photos de banque d’images libres de droits';
    if ($logo === 'Non, à créer') $pr[] = 'Création du logo';
    if ($logo === 'Oui, à moderniser') $pr[] = 'Modernisation du logo existant';
    $pr[] = 'Référencement de base sur Google (titres, descriptions, plan du site, vitesse d’affichage)';
    $pr[] = 'Mise en ligne et raccordement du nom de domaine';
    if ($maj === 'Le client lui-même') $pr[] = 'Prise en main : explication au Client de la mise à jour de son site';

    $devis = $client ? row("SELECT * FROM devis WHERE client_id = ? ORDER BY (statut = 'signe') DESC, id DESC LIMIT 1", [$client['id']]) : null;
    $contact = $client['contact'] ?? ($brief['contact'] ?? '');
    return [
        'client_entreprise' => $ent,
        'client_contact' => $contact,
        'client_fonction' => bf($f, 'Fonction'),
        'client_adresse' => $client['adresse'] ?? bf($f, 'Adresse'),
        'client_email' => $client['email'] ?? ($brief['email'] ?? ''),
        'client_tel' => $client['telephone'] ?? ($brief['telephone'] ?? ''),
        'objet' => 'Conception et réalisation d’un site internet (' . mb_strtolower(str_replace(', ', ' + ', $type)) . ') pour ' . ($ent ?: 'le Client') . '.',
        'prestations' => implode("\n", $pr),
        'non_compris' => "Frais du nom de domaine et de l’hébergement (facturés au prix coûtant ou directement par le fournisseur)\nPhotos, vidéos, polices ou licences payantes non prévues ci-dessus\nTraductions, sauf mention contraire\nModifications demandées après la validation de la maquette, au-delà des tours de corrections prévus",
        'corrections' => '2',
        'delai' => '4 à 6 semaines après réception de tous les contenus (textes, photos, logo)',
        'date_cle' => bf($f, 'Date importante'),
        'prix' => $devis ? money_field((int)$devis['montant']) : '',
        'devis_ref' => $devis['numero'] ?? '',
        'tva' => 'non',
        'acompte' => '50',
        'jours_paiement' => '30',
        'tarif_horaire' => '95',
        'maintenance' => in_array($maint, ['Oui', 'Peut-être'], true) ? '1' : '',
        'maintenance_prix' => '',
        'domaine' => bf($f, 'Lequel ?') ?: bf($f, 'Idées de nom de domaine'),
        'lieu' => 'Fribourg',
        'date' => date('Y-m-d'),
        'clauses' => '',
    ];
}

const CONTRAT_KEYS = ['client_entreprise', 'client_contact', 'client_fonction', 'client_adresse', 'client_email', 'client_tel', 'objet', 'prestations', 'non_compris', 'corrections', 'delai', 'date_cle', 'prix', 'devis_ref', 'tva', 'acompte', 'jours_paiement', 'tarif_horaire', 'maintenance', 'maintenance_prix', 'domaine', 'lieu', 'date', 'clauses'];

function page_contrats(): void
{
    require_admin();
    $list = rows('SELECT k.*, c.entreprise FROM contrats k LEFT JOIN clients c ON c.id = k.client_id ORDER BY k.updated_at DESC');
    $briefs = rows('SELECT b.id, b.created_at, b.entreprise, b.contact FROM briefs b ORDER BY b.created_at DESC LIMIT 200');
    $clients = rows('SELECT id, entreprise FROM clients ORDER BY entreprise COLLATE NOCASE');
    $ob = ['' => 'Choisir un brief…']; foreach ($briefs as $b) $ob[$b['id']] = ($b['entreprise'] ?: $b['contact'] ?: 'Sans nom') . ' · ' . tsfr((int)$b['created_at']);
    $oc = ['' => 'Choisir un client…']; foreach ($clients as $c) $oc[$c['id']] = $c['entreprise'];
    $t = '';
    foreach ($list as $k) $t .= '<tr><td><a href="' . h(url('contrat-imprimer', ['id' => $k['id']])) . '"><b>' . h($k['titre']) . '</b></a></td><td>' . h($k['entreprise']) . '</td><td class="nowrap">' . tsfr((int)$k['updated_at']) . '</td><td class="acts"><a class="link" href="' . h(url('contrat', ['id' => $k['id']])) . '">Modifier</a>' . del_form('contrat-supprimer', (int)$k['id'], 'Supprimer ce contrat ?') . '</td></tr>';
    page('Préparateur de contrat', head_block('Direction', 'Préparateur de <em>contrat</em>', 'Choisissez un brief rempli : le contrat se préremplit avec le client, le projet, les pages et les fonctionnalités. Vous ajustez, puis vous imprimez ou enregistrez en PDF.')
        . '<div class="msg info"><b>Modèle à faire relire.</b> Le texte du contrat est un modèle de départ. Faites-le valider une fois par un juriste ou une fiduciaire avant de l’utiliser avec un client.</div>'
        . '<div class="two">'
        . '<form class="card stack" method="get"><input type="hidden" name="p" value="contrat"><h2>Depuis un <em>brief</em></h2>' . ($briefs ? '<select class="inp" name="brief" required>' . sel($ob, '') . '</select><button class="btn btn-red" type="submit">Préparer le contrat</button>' : '<p class="muted">Aucun brief rempli pour l’instant.</p>') . '</form>'
        . '<form class="card stack" method="get"><input type="hidden" name="p" value="contrat"><h2>Depuis un <em>client</em></h2>' . ($clients ? '<select class="inp" name="client" required>' . sel($oc, '') . '</select><button class="btn btn-ink" type="submit">Préparer le contrat</button>' : '<p class="muted">Aucune fiche client.</p>') . '<a class="link" href="' . h(url('contrat', ['vierge' => 1])) . '">ou partir d’un contrat vierge</a></form>'
        . '</div>'
        . '<section class="card"><h2>Contrats <em>préparés</em></h2>' . ($t ? '<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Contrat</th><th>Client</th><th>Modifié</th><th></th></tr></thead><tbody>' . $t . '</tbody></table></div>' : '<p class="muted">Aucun contrat pour l’instant.</p>') . '</section>',
        ['active' => 'contrats']);
}

function page_contrat(): void
{
    require_admin();
    $id = gi('id');
    $k = $id ? (row('SELECT * FROM contrats WHERE id = ?', [$id]) ?: not_found()) : null;
    $brief = null; $client = null;
    if ($k) { $d = json_decode((string)$k['data_json'], true) ?: []; $brief = $k['brief_id'] ? row('SELECT * FROM briefs WHERE id = ?', [$k['brief_id']]) : null; $client = $k['client_id'] ? row('SELECT * FROM clients WHERE id = ?', [$k['client_id']]) : null; }
    else {
        if (gi('brief')) { $brief = row('SELECT * FROM briefs WHERE id = ?', [gi('brief')]) ?: not_found(); if ($brief['client_id']) $client = row('SELECT * FROM clients WHERE id = ?', [$brief['client_id']]); }
        if (gi('client')) { $client = client_or_404(gi('client')); if (!$brief) $brief = row('SELECT * FROM briefs WHERE client_id = ? ORDER BY created_at DESC LIMIT 1', [$client['id']]); }
        if (!$brief && !$client && !g('vierge')) redirect(url('contrats'));
        $d = contrat_defaults($brief, $client);
    }
    $v = fn($key) => h($d[$key] ?? '');
    $in = fn($key, $label, $half = true, $extra = '') => '<label class="f' . ($half ? ' half' : '') . '"><span>' . $label . '</span><input class="inp" name="' . $key . '" value="' . $v($key) . '"' . $extra . '></label>';
    $ta = fn($key, $label, $rows, $help = '') => '<label class="f"><span>' . $label . '</span>' . ($help ? '<small class="help">' . $help . '</small>' : '') . '<textarea class="inp" name="' . $key . '" rows="' . $rows . '">' . $v($key) . '</textarea></label>';
    $src = $brief ? 'Prérempli depuis le brief du ' . tsfr((int)$brief['created_at']) . ($client ? ' et la fiche client' : '') . '. Vérifiez chaque champ.' : ($client ? 'Prérempli depuis la fiche client.' : 'Contrat vierge.');
    page('Contrat', head_block('Préparateur de contrat', $k ? 'Modifier le <em>contrat</em>' : 'Nouveau <em>contrat</em>', h($src), '<a class="btn btn-line btn-sm" href="' . h(url('contrats')) . '">← Contrats</a>')
        . '<form method="post" action="' . h(url('contrat-save')) . '" class="contract-form">' . csrf_field()
        . '<input type="hidden" name="id" value="' . (int)($k['id'] ?? 0) . '"><input type="hidden" name="brief_id" value="' . (int)($brief['id'] ?? 0) . '"><input type="hidden" name="client_id" value="' . (int)($client['id'] ?? 0) . '">'
        . '<section class="card"><h2>1 · Le <em>client</em></h2><div class="grid">' . $in('client_entreprise', 'Entreprise', true, ' required') . $in('client_contact', 'Représentée par') . $in('client_fonction', 'Fonction') . $in('client_adresse', 'Adresse complète') . $in('client_email', 'E-mail') . $in('client_tel', 'Téléphone') . '</div></section>'
        . '<section class="card"><h2>2 · Le <em>projet</em></h2><div class="grid">' . $ta('objet', 'Objet du contrat', 2) . $ta('prestations', 'Prestations comprises', 9, 'Une prestation par ligne.') . $ta('non_compris', 'Non compris', 4, 'Une ligne par élément.')
        . $in('corrections', 'Tours de corrections inclus', true, ' inputmode="numeric"') . $in('domaine', 'Nom de domaine') . $in('delai', 'Délai de réalisation') . $in('date_cle', 'Date souhaitée par le client (facultatif)') . '</div></section>'
        . '<section class="card"><h2>3 · Prix et <em>paiement</em></h2><div class="grid">' . $in('prix', 'Prix forfaitaire (CHF)', true, ' inputmode="decimal" required') . '<label class="f half"><span>TVA</span><select class="inp" name="tva">' . sel(TVA_OPTS, (string)($d['tva'] ?? 'non')) . '</select></label>'
        . $in('acompte', 'Acompte à la signature (%)', true, ' inputmode="numeric"') . $in('jours_paiement', 'Paiement des factures à (jours)', true, ' inputmode="numeric"') . $in('tarif_horaire', 'Tarif horaire travaux en plus (CHF)', true, ' inputmode="decimal"') . $in('devis_ref', 'Référence du devis') . '</div></section>'
        . '<section class="card"><h2>4 · <em>Suivi</em> mensuel</h2><div class="grid"><label class="f half check"><input type="checkbox" name="maintenance" value="1"' . (!empty($d['maintenance']) ? ' checked' : '') . '> <span>Inclure l’abonnement de suivi</span></label>' . $in('maintenance_prix', 'Prix par mois (CHF)', true, ' inputmode="decimal"') . '</div></section>'
        . '<section class="card"><h2>5 · <em>Signature</em></h2><div class="grid">' . $in('lieu', 'Fait à') . '<label class="f half"><span>Date</span><input class="inp" type="date" name="date" value="' . $v('date') . '"></label>' . $ta('clauses', 'Clauses particulières (facultatif)', 3) . '</div></section>'
        . '<div class="sticky-acts"><button class="btn btn-red" type="submit">Générer le contrat →</button></div></form>', ['active' => 'contrats']);
}

function page_contrat_save(): void
{
    require_admin(); post_only();
    $d = [];
    foreach (CONTRAT_KEYS as $key) $d[$key] = p($key, 6000);
    $d['maintenance'] = $d['maintenance'] ? '1' : '';
    if (!isset(TVA_OPTS[$d['tva']])) $d['tva'] = 'non';
    $bid = (int)p('brief_id'); $cid = (int)p('client_id');
    if ($bid && !row('SELECT id FROM briefs WHERE id = ?', [$bid])) $bid = 0;
    if ($cid && !row('SELECT id FROM clients WHERE id = ?', [$cid])) $cid = 0;
    $titre = 'Contrat ' . ($d['client_entreprise'] ?: 'client') . ' · ' . dfr(date_in($d['date']) ?: date('Y-m-d'));
    $id = (int)p('id');
    if ($id) { row('SELECT id FROM contrats WHERE id = ?', [$id]) ?: not_found(); q('UPDATE contrats SET titre = ?, data_json = ?, updated_at = ? WHERE id = ?', [$titre, json_encode($d, JSON_UNESCAPED_UNICODE), time(), $id]); }
    else { q('INSERT INTO contrats (client_id, brief_id, titre, data_json, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)', [$cid ?: null, $bid ?: null, $titre, json_encode($d, JSON_UNESCAPED_UNICODE), time(), time()]); $id = (int)db()->lastInsertId(); }
    redirect(url('contrat-imprimer', ['id' => $id]));
}

function page_contrat_supprimer(): void
{
    require_admin(); post_only();
    q('DELETE FROM contrats WHERE id = ?', [(int)p('id')]);
    flash('Contrat supprimé.');
    redirect(url('contrats'));
}

function page_contrat_imprimer(): void
{
    require_admin();
    $k = row('SELECT * FROM contrats WHERE id = ?', [gi('id')]) ?: not_found();
    $d = json_decode((string)$k['data_json'], true) ?: [];
    $s = fn($key) => trim((string)($d[$key] ?? ''));
    $e = fn($key) => h($s($key));
    $lines = fn($key) => implode('', array_map(fn($l) => '<li>' . h($l) . '</li>', array_filter(array_map('trim', explode("\n", $s($key))))));
    $prix = money_in($s('prix'));
    $ac = max(0, min(100, (int)$s('acompte')));
    $acM = (int)round($prix * $ac / 100);
    $tva = $s('tva');
    $tvaTxt = ['non' => 'Le Prestataire n’est pas assujetti à la TVA : les prix s’entendent nets, sans TVA.', 'excl' => 'La TVA au taux légal en vigueur (8,1 %) s’ajoute aux prix indiqués.', 'incl' => 'Les prix s’entendent TVA au taux légal (8,1 %) comprise.'][$tva] ?? '';
    $num = 'C-' . date('Y', (int)$k['created_at']) . '-' . str_pad((string)$k['id'], 3, '0', STR_PAD_LEFT);
    $P = PRESTATAIRE;
    $corr = max(0, (int)$s('corrections'));
    $n = 0; $art = function (string $title) use (&$n) { $n++; return '<h2><span>Art. ' . $n . '</span> ' . h($title) . '</h2>'; };

    $c = '<header class="c-head"><div class="c-logo"><img src="../assets/logo-relief.svg" alt="" width="30" height="30">Le Relief</div><div class="c-meta">' . h($P['adresse']) . '<br>' . h($P['email']) . ' · ' . h($P['tel']) . '</div></header>'
        . '<h1>Contrat de réalisation<br>d’un site internet</h1><p class="c-num">N° ' . h($num) . ($s('devis_ref') ? ' · selon devis n° ' . $e('devis_ref') : '') . '</p>'
        . '<div class="c-parties"><div><small>Le Prestataire</small><b>' . h($P['nom']) . '</b>' . h($P['resp']) . '<br>' . h($P['adresse']) . '<br>' . h($P['email']) . '</div>'
        . '<div><small>Le Client</small><b>' . $e('client_entreprise') . '</b>' . ($s('client_contact') ? 'représenté·e par ' . $e('client_contact') . ($s('client_fonction') ? ', ' . $e('client_fonction') : '') . '<br>' : '') . nl2br($e('client_adresse')) . ($s('client_email') ? '<br>' . $e('client_email') : '') . ($s('client_tel') ? '<br>' . $e('client_tel') : '') . '</div></div>'
        . $art('Objet') . '<p>' . nl2br($e('objet')) . ' Le présent contrat fixe les prestations, les délais, le prix et les droits et obligations des parties.</p>'
        . $art('Prestations comprises') . '<ul>' . $lines('prestations') . '</ul>'
        . ($s('non_compris') ? '<p>Ne sont pas compris dans le prix :</p><ul>' . $lines('non_compris') . '</ul><p>Toute prestation supplémentaire fait l’objet d’un accord écrit préalable (un e-mail suffit) et est facturée sur devis ou au tarif horaire de CHF ' . h($s('tarif_horaire') ?: '95') . '.</p>' : '')
        . $art('Collaboration du Client') . '<p>Le Client fournit au Prestataire les contenus nécessaires (textes, photos, logo, informations) et les validations dans des délais raisonnables. Il garantit disposer des droits sur les contenus qu’il fournit et dégage le Prestataire de toute prétention de tiers à ce sujet. Un retard dans la remise des contenus ou des validations décale d’autant le délai de réalisation.</p>'
        . $art('Déroulement et délais') . '<p>Le Prestataire soumet une maquette au Client. ' . ($corr ? 'Le prix comprend ' . $corr . ' tour' . ($corr > 1 ? 's' : '') . ' de corrections sur la maquette et ' . $corr . ' sur le site avant sa mise en ligne. ' : '') . 'Après validation, le site est réalisé puis mis en ligne. Délai indicatif : ' . $e('delai') . '.' . ($s('date_cle') ? ' Les parties visent une mise en ligne pour le ' . $e('date_cle') . ', sous réserve de la remise des contenus à temps.' : '') . '</p>'
        . $art('Prix et paiement') . '<p>Le prix forfaitaire des prestations de l’art. 2 est de <b>' . h(chf($prix, true)) . '</b>. ' . h($tvaTxt) . '</p><ul>'
        . ($ac ? '<li>Acompte de ' . $ac . ' %, soit ' . h(chf($acM, true)) . ', à la signature du contrat. Les travaux commencent à réception de l’acompte.</li><li>Solde de ' . h(chf($prix - $acM, true)) . ' à la mise en ligne du site.</li>' : '<li>Le prix est payable à la mise en ligne du site.</li>')
        . '<li>Les factures sont payables à ' . (int)($s('jours_paiement') ?: 30) . ' jours. En cas de retard, le Prestataire peut suspendre ses prestations après un rappel resté sans effet.</li></ul>'
        . $art('Réception') . '<p>Le Client vérifie le site dès sa livraison et signale par écrit les défauts constatés dans les 10 jours. Sans réclamation dans ce délai, ou dès la mise en ligne à la demande du Client, le site est considéré comme accepté.</p>'
        . $art('Droits sur le site') . '<p>Après paiement complet, le Client obtient le droit d’utiliser le site, ses textes et ses éléments graphiques créés pour lui, sans limite de durée. Les outils, modules et savoir-faire génériques du Prestataire, ainsi que les éléments sous licence de tiers, restent soumis à leurs propres conditions. Sauf refus écrit du Client, le Prestataire peut présenter le site parmi ses réalisations.</p>'
        . $art('Nom de domaine et hébergement') . '<p>' . ($s('domaine') ? 'Le nom de domaine ' . $e('domaine') . ' est ' : 'Le nom de domaine est ') . 'enregistré au nom du Client, qui en reste propriétaire. Les frais de domaine et d’hébergement sont à la charge du Client, sauf accord contraire. Les accès sont remis au Client sur demande.</p>'
        . ($s('maintenance') ? $art('Suivi mensuel') . '<p>Le Client souscrit au suivi mensuel du site (mises à jour techniques, sauvegardes, surveillance de la sécurité et petites modifications de contenu) pour ' . ($s('maintenance_prix') ? h(chf(money_in($s('maintenance_prix')), true)) . ' par mois' : 'un prix mensuel convenu séparément') . '. Le suivi commence à la mise en ligne, pour une durée minimale de 12 mois, puis se renouvelle de mois en mois. Il peut être résilié par écrit moyennant un préavis de 3 mois pour la fin d’un mois.</p>' : '')
        . $art('Protection des données') . '<p>Les parties respectent la loi fédérale sur la protection des données (LPD). Le Prestataire traite les données personnelles reçues du Client uniquement pour exécuter le présent contrat et ne les transmet pas à des tiers, sauf aux sous-traitants techniques nécessaires (par exemple l’hébergeur). Le Client reste responsable des données collectées par son site et de sa déclaration de confidentialité.</p>'
        . $art('Garantie et responsabilité') . '<p>Le Prestataire corrige gratuitement les défauts signalés dans les 30 jours suivant la mise en ligne. Il n’est pas responsable des contenus fournis par le Client ni des interruptions dues à des tiers (hébergeur, fournisseurs de services). Sa responsabilité est limitée au montant du présent contrat, sauf faute grave ou intentionnelle.</p>'
        . $art('Fin anticipée') . '<p>Si le Client met fin au contrat avant son terme, il paie les travaux déjà effectués ; l’acompte reste acquis au Prestataire dans la mesure où il couvre ces travaux. Les éléments déjà payés sont remis au Client.</p>'
        . ($s('clauses') ? $art('Clauses particulières') . '<p>' . nl2br($e('clauses')) . '</p>' : '')
        . $art('Dispositions finales') . '<p>Toute modification du contrat se fait par écrit. Le présent contrat est soumis au droit suisse. For : ' . h($s('lieu') ?: 'Fribourg') . ', sous réserve des fors impératifs.</p>'
        . '<p class="c-place">Fait en deux exemplaires à ' . h($s('lieu') ?: 'Fribourg') . ', le ' . h(datelong(date_in($s('date')) ?: date('Y-m-d'))) . '.</p>'
        . '<div class="c-sign"><div><small>Le Prestataire</small><b>' . h($P['nom']) . ' · ' . h($P['resp']) . '</b><span>Signature</span></div><div><small>Le Client</small><b>' . $e('client_entreprise') . ($s('client_contact') ? ' · ' . $e('client_contact') : '') . '</b><span>Signature</span></div></div>';

    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . h($num . ' · ' . $s('client_entreprise')) . '</title><meta name="robots" content="noindex, nofollow">'
        . '<link rel="icon" href="../assets/favicon.png" type="image/png"><link rel="stylesheet" href="espace.css?v=' . CSS_V . '"></head><body class="is-contract">'
        . '<div class="c-bar"><a class="btn btn-line btn-sm" href="' . h(url('contrats')) . '">← Contrats</a><a class="btn btn-line btn-sm" href="' . h(url('contrat', ['id' => $k['id']])) . '">Modifier</a><button class="btn btn-red btn-sm" type="button" data-print>Imprimer / PDF</button>'
        . '<p class="c-warn">Modèle à faire relire par un juriste avant la première utilisation. Ce bandeau n’apparaît pas à l’impression.</p></div>'
        . '<article class="contract">' . $c . '</article><script src="espace.js?v=' . CSS_V . '" defer></script></body></html>';
}
