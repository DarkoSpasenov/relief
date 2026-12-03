<?php
/* Espace direction : réservé à Darko (rôle admin). Chaque page appelle require_admin(). */
declare(strict_types=1);

/* ================= Équipe ================= */
function page_equipe(): void
{
    $me = require_admin();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $act = p('act');
        if ($act === 'add') {
            $name = p('name', 80); $email = mb_strtolower(p('email', 200)); $role = p('role');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !isset(ROLES[$role])) flash('Nom, e-mail et rôle sont nécessaires.', 'bad');
            elseif (row('SELECT id FROM users WHERE email = ?', [$email])) flash('Un compte existe déjà avec cette adresse.', 'bad');
            else {
                q('INSERT INTO users (name, email, role, created_at) VALUES (?, ?, ?, ?)', [$name, $email, $role, time()]);
                $id = (int)db()->lastInsertId();
                show_invite($id, $name, new_invite($id));
            }
        } else {
            $id = (int)p('id');
            $u = row('SELECT * FROM users WHERE id = ?', [$id]);
            if (!$u) not_found();
            $self = (int)$u['id'] === (int)$me['id'];
            if ($act === 'invite') show_invite($id, $u['name'], new_invite($id));
            elseif ($act === 'role' && !$self && isset(ROLES[p('role')])) { q('UPDATE users SET role = ? WHERE id = ?', [p('role'), $id]); flash('Rôle de ' . h($u['name']) . ' : ' . h(ROLES[p('role')]) . '.'); }
            elseif ($act === 'toggle' && !$self) {
                $on = (int)$u['active'] ? 0 : 1;
                // désactiver coupe aussi les sessions ouvertes
                q('UPDATE users SET active = ?, pass_changed = pass_changed + 1, invite_hash = NULL WHERE id = ?', [$on, $id]);
                flash(h($u['name']) . ($on ? ' peut de nouveau se connecter.' : ' ne peut plus se connecter.'));
            }
        }
        redirect(url('equipe'));
    }
    $users = rows('SELECT u.*, (SELECT COUNT(*) FROM briefs b WHERE b.user_id = u.id) AS nb FROM users u ORDER BY u.active DESC, u.role, u.name');
    $t = '<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Nom</th><th>Rôle</th><th>Compte</th><th>Briefs</th><th>Dernière connexion</th><th></th></tr></thead><tbody>';
    foreach ($users as $u) {
        $self = (int)$u['id'] === (int)$me['id'];
        $state = !$u['active'] ? '<span class="pill pill-perdu">Désactivé</span>' : ($u['pass_hash'] ? '<span class="pill pill-signe">Actif</span>' : '<span class="pill pill-devis">Invitation envoyée</span>');
        $role = $self ? h(ROLES[$u['role']]) : '<form method="post">' . csrf_field() . '<input type="hidden" name="act" value="role"><input type="hidden" name="id" value="' . (int)$u['id'] . '"><select class="inp inp-sm" name="role" data-autosubmit>' . sel(ROLES, $u['role']) . '</select></form>';
        $acts = '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="act" value="invite"><input type="hidden" name="id" value="' . (int)$u['id'] . '"><button class="link" type="submit">' . ($u['pass_hash'] ? 'Lien nouveau mot de passe' : 'Nouveau lien d’invitation') . '</button></form>';
        if (!$self) $acts .= '<form method="post" class="inline"' . ($u['active'] ? ' data-confirm="Couper l’accès de ' . h($u['name']) . ' ?"' : '') . '>' . csrf_field() . '<input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="' . (int)$u['id'] . '"><button class="link' . ($u['active'] ? ' danger' : '') . '" type="submit">' . ($u['active'] ? 'Désactiver' : 'Réactiver') . '</button></form>';
        $t .= '<tr><td><b>' . h($u['name']) . '</b>' . ($self ? ' <small class="muted">(vous)</small>' : '') . '<br><small class="muted">' . h($u['email']) . '</small></td><td>' . $role . '</td><td>' . $state . '</td><td>' . (int)$u['nb'] . '</td><td class="nowrap">' . ($u['last_login'] ? tsfr((int)$u['last_login'], true) : '—') . '</td><td class="acts">' . $acts . '</td></tr>';
    }
    $t .= '</tbody></table></div>';

    // suggestions : l'équipe connue
    $known = [['Maik Hufschmid', 'maik.hufschmid@lerelief.ch', 'manager'], ['Boris Stankovski', 'boris.stankovski@lerelief.ch', 'employee']];
    $sugg = '';
    foreach ($known as [$n, $e, $r]) {
        if (row('SELECT id FROM users WHERE email = ?', [$e])) continue;
        $sugg .= '<form method="post" class="sugg">' . csrf_field() . '<input type="hidden" name="act" value="add"><input type="hidden" name="name" value="' . h($n) . '"><input type="hidden" name="email" value="' . h($e) . '"><input type="hidden" name="role" value="' . h($r) . '">'
            . '<div><b>' . h($n) . '</b><small>' . h($e) . ' · ' . h(ROLES[$r]) . '</small><small class="muted">' . h(ROLE_HELP[$r]) . '</small></div><button class="btn btn-ink btn-sm" type="submit">Créer le compte</button></form>';
    }
    $roles = '';
    foreach (ROLES as $k => $l) $roles .= '<li><b>' . h($l) . '</b> : ' . h(ROLE_HELP[$k]) . '</li>';
    page('Équipe', head_block('Direction', 'L’<em>équipe</em>', 'Un compte par personne. Chacun choisit son mot de passe avec un lien personnel valable ' . INVITE_DAYS . ' jours.')
        . ($sugg ? '<section class="card"><h2>À <em>créer</em></h2><div class="suggs">' . $sugg . '</div></section>' : '')
        . '<section class="card">' . $t . '</section>'
        . '<section class="card narrow"><h2>Ajouter une <em>personne</em></h2><form method="post" class="stack">' . csrf_field() . '<input type="hidden" name="act" value="add">'
        . '<label class="f"><span>Nom</span><input class="inp" name="name" required></label><label class="f"><span>E-mail (identifiant)</span><input class="inp" type="email" name="email" required></label>'
        . '<label class="f"><span>Rôle</span><select class="inp" name="role">' . sel(ROLES, 'employee') . '</select></label><button class="btn btn-ink" type="submit">Créer et obtenir le lien</button></form>'
        . '<ul class="small muted roles">' . $roles . '</ul></section>', ['active' => 'equipe']);
}

function show_invite(int $id, string $name, string $token): void
{
    $link = invite_link($token);
    flash('<b>Lien personnel pour ' . h($name) . '</b> (valable ' . INVITE_DAYS . ' jours, une seule utilisation). Envoyez-le-lui par message : il ou elle y choisit son mot de passe.'
        . '<div class="copy"><input class="inp" readonly value="' . h($link) . '"><button class="btn btn-ink btn-sm" type="button" data-copy>Copier</button></div>', 'info');
}

/* ================= Clients ================= */
function client_or_404(int $id): array { $c = row('SELECT * FROM clients WHERE id = ?', [$id]); if (!$c) not_found(); return $c; }

function client_form(array $c): string
{
    $f = fn($k, $l, $t = 'text', $half = true) => '<label class="f' . ($half ? ' half' : '') . '"><span>' . $l . '</span><input class="inp" type="' . $t . '" name="' . $k . '" value="' . h($c[$k] ?? '') . '"' . ($k === 'entreprise' ? ' required' : '') . '></label>';
    return '<form method="post" action="' . h(url('client-save')) . '" class="grid">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)($c['id'] ?? 0) . '">'
        . $f('entreprise', 'Entreprise') . $f('contact', 'Personne de contact') . $f('email', 'E-mail', 'email') . $f('telephone', 'Téléphone', 'tel')
        . $f('adresse', 'Adresse') . $f('localite', 'Localité')
        . '<label class="f"><span>Notes</span><textarea class="inp" name="notes" rows="3">' . h($c['notes'] ?? '') . '</textarea></label>'
        . '<div class="f"><button class="btn btn-ink" type="submit">Enregistrer</button></div></form>';
}

function page_clients(): void
{
    require_admin();
    $qtxt = g('q');
    $sql = "SELECT c.*,
        (SELECT COUNT(*) FROM briefs b WHERE b.client_id = c.id) AS nb_briefs,
        (SELECT COALESCE(SUM(montant),0) FROM devis d WHERE d.client_id = c.id AND d.statut = 'signe') AS signe,
        (SELECT COALESCE(SUM(montant),0) FROM paiements pa WHERE pa.client_id = c.id) AS encaisse
        FROM clients c";
    $args = [];
    if ($qtxt !== '') { $sql .= ' WHERE c.entreprise LIKE ? OR c.contact LIKE ? OR c.localite LIKE ?'; $like = '%' . $qtxt . '%'; $args = [$like, $like, $like]; }
    $list = rows($sql . ' ORDER BY c.entreprise COLLATE NOCASE', $args);
    $t = '<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Entreprise</th><th>Contact</th><th>Localité</th><th class="num">Signé</th><th class="num">Encaissé</th></tr></thead><tbody>';
    $ts = 0; $te = 0;
    foreach ($list as $c) {
        $link = h(url('client', ['id' => $c['id']]));
        $ts += (int)$c['signe']; $te += (int)$c['encaisse'];
        $t .= '<tr data-href="' . $link . '"><td><a href="' . $link . '"><b>' . h($c['entreprise']) . '</b></a></td><td>' . h($c['contact']) . '<br><small class="muted">' . h($c['email']) . '</small></td><td>' . h($c['localite']) . '</td><td class="num">' . ($c['signe'] ? chf((int)$c['signe']) : '—') . '</td><td class="num">' . ($c['encaisse'] ? chf((int)$c['encaisse']) : '—') . '</td></tr>';
    }
    $t .= '</tbody>' . ($list ? '<tfoot><tr><td colspan="3">' . count($list) . ' client' . (count($list) > 1 ? 's' : '') . '</td><td class="num">' . chf($ts) . '</td><td class="num">' . chf($te) . '</td></tr></tfoot>' : '') . '</table></div>';
    page('Tous mes clients', head_block('Direction', 'Tous mes <em>clients</em>', 'Créez une fiche depuis un brief (bouton « Créer la fiche client ») ou à la main.')
        . '<form class="filters" method="get"><input type="hidden" name="p" value="clients"><input class="inp" type="search" name="q" value="' . h($qtxt) . '" placeholder="Rechercher un client"><button class="btn btn-line btn-sm" type="submit">Rechercher</button></form>'
        . ($list ? $t : '<div class="empty-state"><p>Aucun client pour l’instant.</p></div>')
        . '<details class="card"><summary><h2>+ Ajouter un <em>client</em></h2></summary>' . client_form([]) . '</details>', ['active' => 'clients']);
}

function page_client_save(): void
{
    require_admin();
    post_only();
    $id = (int)p('id');
    $d = [p('entreprise', 200), p('contact', 200), p('email', 200), p('telephone', 60), p('adresse', 300), p('localite', 100), p('notes', 5000)];
    if ($d[0] === '') { flash('Le nom de l’entreprise est nécessaire.', 'bad'); redirect($id ? url('client', ['id' => $id]) : url('clients')); }
    if ($id) { client_or_404($id); q('UPDATE clients SET entreprise=?, contact=?, email=?, telephone=?, adresse=?, localite=?, notes=? WHERE id = ?', [...$d, $id]); flash('Fiche client enregistrée.'); }
    else { q('INSERT INTO clients (entreprise, contact, email, telephone, adresse, localite, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [...$d, time()]); $id = (int)db()->lastInsertId(); flash('Client ajouté.'); }
    redirect(url('client', ['id' => $id]));
}

function page_client(): void
{
    require_admin();
    $c = client_or_404(gi('id'));
    $cid = (int)$c['id'];
    $briefs = rows('SELECT b.id, b.created_at, b.entreprise, b.contact, b.type_site, b.statut, u.name AS auteur FROM briefs b JOIN users u ON u.id = b.user_id WHERE b.client_id = ? ORDER BY b.created_at DESC', [$cid]);
    $devis = rows('SELECT * FROM devis WHERE client_id = ? ORDER BY COALESCE(date_signature, date_envoi) DESC, id DESC', [$cid]);
    $pays = rows('SELECT pa.*, d.titre AS devis_titre FROM paiements pa LEFT JOIN devis d ON d.id = pa.devis_id WHERE pa.client_id = ? ORDER BY pa.date DESC', [$cid]);
    $contrats = rows('SELECT id, titre, updated_at FROM contrats WHERE client_id = ? ORDER BY updated_at DESC', [$cid]);
    $signe = array_sum(array_map(fn($d) => $d['statut'] === 'signe' ? (int)$d['montant'] : 0, $devis));
    $enc = array_sum(array_map(fn($p) => (int)$p['montant'], $pays));

    $dv = $devis ? devis_table($devis, false) : '<p class="muted">Aucun devis.</p>';
    $dvOpts = ['' => '—']; foreach ($devis as $d) $dvOpts[$d['id']] = ($d['numero'] ? $d['numero'] . ' · ' : '') . $d['titre'];
    $pt = '<p class="muted">Aucun paiement enregistré.</p>';
    if ($pays) {
        $pt = '<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Date</th><th>Libellé</th><th class="num">Montant</th><th></th></tr></thead><tbody>';
        foreach ($pays as $p) $pt .= '<tr><td class="nowrap">' . dfr($p['date']) . '</td><td>' . h($p['libelle'] ?: $p['devis_titre']) . '</td><td class="num">' . chf((int)$p['montant']) . '</td><td class="acts">' . del_form('paiement-supprimer', (int)$p['id'], 'Supprimer ce paiement ?') . '</td></tr>';
        $pt .= '</tbody></table></div>';
    }
    $ct = '';
    foreach ($contrats as $k) $ct .= '<li><a href="' . h(url('contrat-imprimer', ['id' => $k['id']])) . '">' . h($k['titre']) . '</a> <small class="muted">· ' . tsfr((int)$k['updated_at']) . '</small> · <a href="' . h(url('contrat', ['id' => $k['id']])) . '">modifier</a></li>';

    page($c['entreprise'], head_block('Fiche client', h($c['entreprise']), h(trim($c['contact'] . ($c['localite'] ? ' · ' . $c['localite'] : ''))),
            '<a class="btn btn-line btn-sm" href="' . h(url('clients')) . '">← Clients</a><a class="btn btn-red btn-sm" href="' . h(url('contrat', ['client' => $cid])) . '">Préparer un contrat</a>')
        . '<div class="tiles">' . tile(chf($signe), 'signé') . tile(chf($enc), 'encaissé') . tile(chf(max(0, $signe - $enc)), 'reste à encaisser') . '</div>'
        . '<section class="card"><div class="card-h"><h2><em>Devis</em></h2></div>' . $dv
        . '<details class="sub"><summary>+ Ajouter un devis</summary>' . devis_form(['client_id' => $cid]) . '</details></section>'
        . '<section class="card"><h2><em>Paiements</em> reçus</h2>' . $pt
        . '<details class="sub"><summary>+ Enregistrer un paiement</summary><form method="post" action="' . h(url('paiement-save')) . '" class="grid">' . csrf_field() . '<input type="hidden" name="client_id" value="' . $cid . '">'
        . '<label class="f half"><span>Date</span><input class="inp" type="date" name="date" value="' . date('Y-m-d') . '" required></label>'
        . '<label class="f half"><span>Montant (CHF)</span><input class="inp" name="montant" inputmode="decimal" placeholder="1500" required></label>'
        . '<label class="f half"><span>Pour le devis</span><select class="inp" name="devis_id">' . sel($dvOpts, '') . '</select></label>'
        . '<label class="f half"><span>Libellé</span><input class="inp" name="libelle" placeholder="Acompte 50 %"></label>'
        . '<div class="f"><button class="btn btn-ink" type="submit">Enregistrer le paiement</button></div></form></details></section>'
        . '<section class="card"><h2><em>Briefs</em></h2>' . ($briefs ? brief_table($briefs, true) : '<p class="muted">Aucun brief lié.</p>') . '</section>'
        . '<section class="card"><h2><em>Contrats</em></h2>' . ($ct ? '<ul class="list">' . $ct . '</ul>' : '<p class="muted">Aucun contrat.</p>') . '</section>'
        . '<details class="card"><summary><h2>Modifier la <em>fiche</em></h2></summary>' . client_form($c)
        . '<form method="post" action="' . h(url('client-supprimer')) . '" data-confirm="Supprimer ce client, ses devis et ses paiements ? Les briefs restent.">' . csrf_field() . '<input type="hidden" name="id" value="' . $cid . '"><button class="link danger" type="submit">Supprimer ce client</button></form></details>',
        ['active' => 'clients']);
}

function page_client_supprimer(): void
{
    require_admin(); post_only();
    $c = client_or_404((int)p('id'));
    q('DELETE FROM clients WHERE id = ?', [$c['id']]);
    flash('Client supprimé.');
    redirect(url('clients'));
}

function del_form(string $p, int $id, string $confirm): string
{
    return '<form method="post" action="' . h(url($p)) . '" class="inline" data-confirm="' . h($confirm) . '">' . csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><button class="link danger" type="submit">Supprimer</button></form>';
}

/* ================= Devis ================= */
function devis_form(array $d): string
{
    $clients = [];
    foreach (rows('SELECT id, entreprise FROM clients ORDER BY entreprise COLLATE NOCASE') as $c) $clients[$c['id']] = $c['entreprise'];
    $fixed = !empty($d['client_id']) && empty($d['choose_client']);
    return '<form method="post" action="' . h(url('devis-save')) . '" class="grid">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)($d['id'] ?? 0) . '">'
        . ($fixed ? '<input type="hidden" name="client_id" value="' . (int)$d['client_id'] . '">' : '<label class="f"><span>Client</span><select class="inp" name="client_id" required>' . sel(['' => 'Choisir…'] + $clients, (string)($d['client_id'] ?? '')) . '</select></label>')
        . '<label class="f half"><span>Objet</span><input class="inp" name="titre" value="' . h($d['titre'] ?? '') . '" placeholder="Site vitrine 5 pages" required></label>'
        . '<label class="f half"><span>N° de devis</span><input class="inp" name="numero" value="' . h($d['numero'] ?? '') . '" placeholder="2026-014"></label>'
        . '<label class="f half"><span>Montant (CHF)</span><input class="inp" name="montant" inputmode="decimal" value="' . h(money_field((int)($d['montant'] ?? 0))) . '" placeholder="3900" required></label>'
        . '<label class="f half"><span>Statut</span><select class="inp" name="statut">' . sel(DEVIS_STATUTS, $d['statut'] ?? 'envoye') . '</select></label>'
        . '<label class="f half"><span>Envoyé le</span><input class="inp" type="date" name="date_envoi" value="' . h($d['date_envoi'] ?? date('Y-m-d')) . '"></label>'
        . '<label class="f half"><span>Signé le</span><input class="inp" type="date" name="date_signature" value="' . h($d['date_signature'] ?? '') . '"><small class="help">Rempli automatiquement avec la date du jour si le statut passe à « Signé ».</small></label>'
        . '<label class="f"><span>Notes</span><textarea class="inp" name="notes" rows="2">' . h($d['notes'] ?? '') . '</textarea></label>'
        . '<div class="f"><button class="btn btn-ink" type="submit">Enregistrer le devis</button></div></form>';
}

function devis_table(array $list, bool $showClient): string
{
    $t = '<div class="tbl-wrap"><table class="tbl"><thead><tr>' . ($showClient ? '<th>Client</th>' : '') . '<th>Devis</th><th>Statut</th><th>Signé le</th><th class="num">Montant</th><th></th></tr></thead><tbody>';
    foreach ($list as $d) {
        $t .= '<tr>' . ($showClient ? '<td><a href="' . h(url('client', ['id' => $d['client_id']])) . '"><b>' . h($d['entreprise']) . '</b></a></td>' : '')
            . '<td>' . h($d['titre']) . ($d['numero'] ? '<br><small class="muted">N° ' . h($d['numero']) . '</small>' : '') . '</td><td>' . pill($d['statut'], DEVIS_STATUTS) . '</td><td class="nowrap">' . dfr($d['date_signature']) . '</td><td class="num">' . chf((int)$d['montant']) . '</td>'
            . '<td class="acts"><a class="link" href="' . h(url('devis-modifier', ['id' => $d['id']])) . '">Modifier</a>' . del_form('devis-supprimer', (int)$d['id'], 'Supprimer ce devis ?') . '</td></tr>';
    }
    return $t . '</tbody></table></div>';
}

function page_devis_save(): void
{
    require_admin(); post_only();
    $id = (int)p('id'); $cid = (int)p('client_id');
    client_or_404($cid);
    $st = isset(DEVIS_STATUTS[p('statut')]) ? p('statut') : 'envoye';
    $sig = date_in(p('date_signature'));
    if ($st === 'signe' && !$sig) $sig = date('Y-m-d');
    $d = [$cid, p('numero', 40), p('titre', 200) ?: 'Devis', money_in(p('montant', 30)), $st, date_in(p('date_envoi')), $sig, p('notes', 3000)];
    if ($id) { row('SELECT id FROM devis WHERE id = ?', [$id]) ?: not_found(); q('UPDATE devis SET client_id=?, numero=?, titre=?, montant=?, statut=?, date_envoi=?, date_signature=?, notes=? WHERE id = ?', [...$d, $id]); }
    else q('INSERT INTO devis (client_id, numero, titre, montant, statut, date_envoi, date_signature, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$d, time()]);
    if ($st === 'signe') q("UPDATE briefs SET statut = 'signe' WHERE client_id = ? AND statut IN ('nouveau','devis')", [$cid]);
    elseif ($st === 'envoye') q("UPDATE briefs SET statut = 'devis' WHERE client_id = ? AND statut = 'nouveau'", [$cid]);
    flash('Devis enregistré.');
    $back = p('back');
    redirect($back === 'devis' ? url('devis') : url('client', ['id' => $cid]));
}

function page_devis_modifier(): void
{
    require_admin();
    $d = row('SELECT * FROM devis WHERE id = ?', [gi('id')]) ?: not_found();
    $d['choose_client'] = 1;
    page('Modifier le devis', head_block('Devis', 'Modifier le <em>devis</em>', h($d['titre']), '<a class="btn btn-line btn-sm" href="' . h(url('client', ['id' => $d['client_id']])) . '">← Fiche client</a>')
        . '<section class="card narrow">' . devis_form($d) . '</section>', ['active' => 'devis']);
}

function page_devis_supprimer(): void
{
    require_admin(); post_only();
    $d = row('SELECT * FROM devis WHERE id = ?', [(int)p('id')]) ?: not_found();
    q('DELETE FROM devis WHERE id = ?', [$d['id']]);
    flash('Devis supprimé.');
    redirect(url('client', ['id' => $d['client_id']]));
}

function years_select(string $p, string $y, string $col): string
{
    $years = array_filter(array_map('strval', array_column(rows("SELECT DISTINCT substr($col,1,4) AS y FROM " . ($col === 'date' ? 'paiements' : 'devis') . " WHERE $col IS NOT NULL ORDER BY y DESC"), 'y')));
    $years = array_unique(array_merge([date('Y')], $years, [$y]));
    rsort($years);
    $o = ['tout' => 'Toutes les années'];
    foreach ($years as $yy) $o[$yy] = $yy;
    return '<form class="filters" method="get"><input type="hidden" name="p" value="' . h($p) . '"><select class="inp" name="annee" data-autosubmit>' . sel($o, $y) . '</select><noscript><button class="btn btn-line btn-sm">Voir</button></noscript></form>';
}

function page_devis(): void
{
    require_admin();
    $y = g('annee') ?: date('Y');
    if ($y !== 'tout' && !preg_match('/^\d{4}$/', $y)) $y = date('Y');
    $yc = $y === 'tout' ? '' : ' AND substr(d.date_signature,1,4) = ' . db()->quote($y);
    $signes = rows("SELECT d.*, c.entreprise FROM devis d JOIN clients c ON c.id = d.client_id WHERE d.statut = 'signe'$yc ORDER BY d.date_signature DESC");
    $attente = rows("SELECT d.*, c.entreprise FROM devis d JOIN clients c ON c.id = d.client_id WHERE d.statut IN ('envoye','brouillon') ORDER BY d.date_envoi DESC");
    $tot = array_sum(array_map(fn($d) => (int)$d['montant'], $signes));
    $totA = array_sum(array_map(fn($d) => (int)$d['montant'], $attente));
    $nbC = (int)val('SELECT COUNT(*) FROM clients');
    page('Mes devis signés', head_block('Direction', 'Mes devis <em>signés</em>', 'Un devis passe ici dès que son statut est « Signé ».')
        . years_select('devis', $y, 'date_signature')
        . '<div class="tiles">' . tile(chf($tot), count($signes) . ' devis signé' . (count($signes) > 1 ? 's' : '') . ($y === 'tout' ? '' : ' en ' . $y)) . tile(chf($signes ? intdiv($tot, count($signes)) : 0), 'montant moyen') . tile(chf($totA), count($attente) . ' en attente de réponse') . '</div>'
        . '<section class="card"><h2>Devis <em>signés</em></h2>' . ($signes ? devis_table($signes, true) : '<p class="muted">Aucun devis signé' . ($y === 'tout' ? '' : ' en ' . h($y)) . '.</p>') . '</section>'
        . '<section class="card"><h2>En <em>attente</em></h2>' . ($attente ? devis_table($attente, true) : '<p class="muted">Aucun devis en attente.</p>') . '</section>'
        . '<details class="card"><summary><h2>+ Ajouter un <em>devis</em></h2></summary>' . ($nbC ? str_replace('</form>', '<input type="hidden" name="back" value="devis"></form>', devis_form([])) : '<p class="muted">Créez d’abord une fiche client.</p>') . '</details>',
        ['active' => 'devis']);
}

/* ================= Chiffre d'affaires ================= */
function page_paiement_save(): void
{
    require_admin(); post_only();
    $cid = (int)p('client_id'); client_or_404($cid);
    $did = (int)p('devis_id');
    if ($did && !row('SELECT id FROM devis WHERE id = ? AND client_id = ?', [$did, $cid])) $did = 0;
    $m = money_in(p('montant', 30)); $dt = date_in(p('date'));
    if (!$m || !$dt) { flash('Date et montant sont nécessaires.', 'bad'); redirect(url('client', ['id' => $cid])); }
    q('INSERT INTO paiements (client_id, devis_id, date, montant, libelle, created_at) VALUES (?, ?, ?, ?, ?, ?)', [$cid, $did ?: null, $dt, $m, p('libelle', 200), time()]);
    flash('Paiement de ' . chf($m) . ' enregistré.');
    redirect(url('client', ['id' => $cid]));
}

function page_paiement_supprimer(): void
{
    require_admin(); post_only();
    $p = row('SELECT * FROM paiements WHERE id = ?', [(int)p('id')]) ?: not_found();
    q('DELETE FROM paiements WHERE id = ?', [$p['id']]);
    flash('Paiement supprimé.');
    redirect(url('client', ['id' => $p['client_id']]));
}

function page_ca(): void
{
    require_admin();
    $y = g('annee') ?: date('Y');
    if (!preg_match('/^\d{4}$/', $y)) $y = date('Y');
    $sig = array_fill(1, 12, 0); $enc = array_fill(1, 12, 0);
    foreach (rows("SELECT CAST(substr(date_signature,6,2) AS INTEGER) AS m, SUM(montant) AS s FROM devis WHERE statut = 'signe' AND substr(date_signature,1,4) = ? GROUP BY m", [$y]) as $r) $sig[(int)$r['m']] = (int)$r['s'];
    foreach (rows('SELECT CAST(substr(date,6,2) AS INTEGER) AS m, SUM(montant) AS s FROM paiements WHERE substr(date,1,4) = ? GROUP BY m', [$y]) as $r) $enc[(int)$r['m']] = (int)$r['s'];
    $ts = array_sum($sig); $te = array_sum($enc);
    $prev = (int)val('SELECT COALESCE(SUM(montant),0) FROM paiements WHERE substr(date,1,4) = ?', [(string)((int)$y - 1)]);
    $resteAll = (int)val("SELECT COALESCE(SUM(montant),0) FROM devis WHERE statut = 'signe'") - (int)val('SELECT COALESCE(SUM(pa.montant),0) FROM paiements pa JOIN devis d ON d.id = pa.devis_id WHERE d.statut = \'signe\'');
    $max = max(1, max($sig), max($enc));
    $chart = '<div class="bars" role="img" aria-label="Signé et encaissé par mois en ' . h($y) . '">';
    $tbl = '<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Mois</th><th class="num">Signé</th><th class="num">Encaissé</th></tr></thead><tbody>';
    $curM = $y === date('Y') ? (int)date('n') : 12;
    for ($m = 1; $m <= 12; $m++) {
        $chart .= '<div class="bar-col' . ($m > $curM ? ' future' : '') . '"><div class="bar-pair"><i class="b-sig" style="height:' . round($sig[$m] / $max * 100, 1) . '%" title="Signé : ' . h(chf($sig[$m])) . '"></i><i class="b-enc" style="height:' . round($enc[$m] / $max * 100, 1) . '%" title="Encaissé : ' . h(chf($enc[$m])) . '"></i></div><span>' . h(['','jan','fév','mars','avr','mai','juin','juil','août','sept','oct','nov','déc'][$m]) . '</span></div>';
        if ($sig[$m] || $enc[$m]) $tbl .= '<tr><td>' . h(ucfirst(MOIS[$m])) . '</td><td class="num">' . ($sig[$m] ? chf($sig[$m]) : '—') . '</td><td class="num">' . ($enc[$m] ? chf($enc[$m]) : '—') . '</td></tr>';
    }
    $chart .= '</div><div class="legend"><span><i class="b-sig"></i>Signé (devis)</span><span><i class="b-enc"></i>Encaissé (paiements)</span></div>';
    $tbl .= '</tbody><tfoot><tr><td>Total ' . h($y) . '</td><td class="num">' . chf($ts) . '</td><td class="num">' . chf($te) . '</td></tr></tfoot></table></div>';
    $top = rows('SELECT c.id, c.entreprise, SUM(pa.montant) AS s FROM paiements pa JOIN clients c ON c.id = pa.client_id WHERE substr(pa.date,1,4) = ? GROUP BY c.id ORDER BY s DESC LIMIT 8', [$y]);
    $tt = '';
    foreach ($top as $r) $tt .= '<li><a href="' . h(url('client', ['id' => $r['id']])) . '">' . h($r['entreprise']) . '</a><b>' . chf((int)$r['s']) . '</b></li>';
    $evo = $prev ? (($te - $prev) / $prev * 100) : null;
    page('Mon chiffre d’affaires', head_block('Direction', 'Mon chiffre <em>d’affaires</em>', 'Encaissé = paiements reçus. Signé = devis signés. Les paiements s’ajoutent depuis une fiche client.')
        . years_select('ca', $y, 'date')
        . '<div class="tiles">' . tile(chf($te), 'encaissé en ' . $y . ($evo !== null ? ' (' . ($evo >= 0 ? '+' : '') . round($evo) . ' % vs ' . ((int)$y - 1) . ')' : ''))
        . tile(chf($ts), 'signé en ' . $y, url('devis', ['annee' => $y])) . tile(chf(max(0, $resteAll)), 'reste à encaisser sur les devis signés') . '</div>'
        . '<section class="card"><h2>Mois par <em>mois</em></h2>' . $chart . ($ts || $te ? $tbl : '<p class="muted">Rien d’enregistré en ' . h($y) . '.</p>') . '</section>'
        . ($tt ? '<section class="card"><h2>Meilleurs <em>clients</em> ' . h($y) . '</h2><ol class="rank">' . $tt . '</ol></section>' : ''),
        ['active' => 'ca']);
}
