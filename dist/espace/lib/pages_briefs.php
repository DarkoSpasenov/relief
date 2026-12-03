<?php
declare(strict_types=1);

/* Un brief n'est visible que par son auteur, sauf pour Maik (responsable commercial) et Darko (admin). */
function brief_for(array $u, int $id): array
{
    $b = row('SELECT b.*, u.name AS auteur FROM briefs b JOIN users u ON u.id = b.user_id WHERE b.id = ?', [$id]);
    if (!$b) not_found();
    if (!can_see_all_briefs($u) && (int)$b['user_id'] !== (int)$u['id']) not_found(); // pas d'indice sur l'existence
    return $b;
}

function raw_of(array $b): array { $r = json_decode((string)$b['raw_json'], true); return is_array($r) ? $r : []; }

function page_home(): void
{
    $u = require_login();
    $all = can_see_all_briefs($u);
    $where = $all ? '' : ' WHERE b.user_id = ' . (int)$u['id'];
    $recent = rows('SELECT b.id, b.created_at, b.entreprise, b.contact, b.type_site, b.statut, u.name AS auteur FROM briefs b JOIN users u ON u.id = b.user_id' . $where . ' ORDER BY b.created_at DESC LIMIT 5');
    $month = strtotime(date('Y-m-01'));
    $nMine = (int)val('SELECT COUNT(*) FROM briefs WHERE user_id = ?', [$u['id']]);
    $nMonth = (int)val('SELECT COUNT(*) FROM briefs b WHERE created_at >= ?' . ($all ? '' : ' AND user_id = ' . (int)$u['id']), [$month]);
    $tiles = '<div class="tiles">'
        . tile((string)$nMonth, $all ? 'briefs de l’équipe ce mois' : 'briefs ce mois')
        . tile((string)$nMine, 'briefs remplis par vous');
    if (is_admin($u)) {
        $y = date('Y');
        $signe = (int)val("SELECT COALESCE(SUM(montant),0) FROM devis WHERE statut = 'signe' AND substr(date_signature,1,4) = ?", [$y]);
        $enc = (int)val('SELECT COALESCE(SUM(montant),0) FROM paiements WHERE substr(date,1,4) = ?', [$y]);
        $tiles .= tile(chf($signe), 'signé en ' . $y, url('devis')) . tile(chf($enc), 'encaissé en ' . $y, url('ca'));
    }
    $tiles .= '</div>';
    $list = $recent ? brief_table($recent, $all) : '<p class="muted">Aucun brief pour l’instant.</p>';
    page('Accueil', head_block('Espace équipe', 'Bonjour <em>' . h(first_name($u['name'])) . '</em>', h(ROLES[$u['role']]) . ' · ' . h(ROLE_HELP[$u['role']]),
            '<a class="btn btn-red" href="' . h(url('nouveau')) . '">+ Nouveau brief</a>')
        . $tiles
        . '<section class="card"><div class="card-h"><h2>Derniers <em>briefs</em></h2><a href="' . h(url('briefs')) . '">Tout voir →</a></div>' . $list . '</section>');
}

function tile(string $big, string $label, ?string $href = null): string
{
    $in = '<b>' . h($big) . '</b><span>' . h($label) . '</span>';
    return $href ? '<a class="tile" href="' . h($href) . '">' . $in . '</a>' : '<div class="tile">' . $in . '</div>';
}

function brief_table(array $list, bool $showAuthor): string
{
    $h = '<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Date</th><th>Entreprise</th><th>Contact</th><th>Type de site</th>' . ($showAuthor ? '<th>Rempli par</th>' : '') . '<th>Statut</th></tr></thead><tbody>';
    foreach ($list as $b) {
        $link = h(url('brief', ['id' => $b['id']]));
        $h .= '<tr data-href="' . $link . '"><td class="nowrap">' . tsfr((int)$b['created_at']) . '</td><td><a href="' . $link . '"><b>' . h($b['entreprise'] ?: '—') . '</b></a></td><td>' . h($b['contact']) . '</td><td>' . h($b['type_site']) . '</td>'
            . ($showAuthor ? '<td>' . h(first_name($b['auteur'])) . '</td>' : '') . '<td>' . pill($b['statut'], BRIEF_STATUTS) . '</td></tr>';
    }
    return $h . '</tbody></table></div>';
}

function page_briefs(): void
{
    $u = require_login();
    $all = can_see_all_briefs($u);
    $sql = 'SELECT b.id, b.created_at, b.entreprise, b.contact, b.type_site, b.statut, b.user_id, u.name AS auteur FROM briefs b JOIN users u ON u.id = b.user_id WHERE 1';
    $args = [];
    if (!$all) { $sql .= ' AND b.user_id = ?'; $args[] = $u['id']; }
    $qtxt = g('q'); $st = g('statut'); $who = gi('par');
    if ($qtxt !== '') { $sql .= ' AND (b.entreprise LIKE ? OR b.contact LIKE ? OR b.localite LIKE ?)'; $like = '%' . $qtxt . '%'; array_push($args, $like, $like, $like); }
    if (isset(BRIEF_STATUTS[$st])) { $sql .= ' AND b.statut = ?'; $args[] = $st; }
    if ($all && $who) { $sql .= ' AND b.user_id = ?'; $args[] = $who; }
    $list = rows($sql . ' ORDER BY b.created_at DESC LIMIT 500', $args);
    $filters = '<form class="filters" method="get"><input type="hidden" name="p" value="briefs">'
        . '<input class="inp" type="search" name="q" value="' . h($qtxt) . '" placeholder="Rechercher une entreprise, un contact, une localité">'
        . '<select class="inp" name="statut"><option value="">Tous les statuts</option>' . sel(BRIEF_STATUTS, $st) . '</select>';
    if ($all) {
        $people = ['' => 'Toute l’équipe'];
        foreach (rows('SELECT id, name FROM users ORDER BY name') as $p) $people[$p['id']] = $p['name'];
        $filters .= '<select class="inp" name="par">' . sel($people, $who ? (string)$who : '') . '</select>';
    }
    $filters .= '<button class="btn btn-line btn-sm" type="submit">Filtrer</button></form>';
    page($all ? 'Tous les briefs' : 'Mes briefs', head_block($all ? 'Briefs de l’équipe' : 'Vos briefs', $all ? 'Tous les <em>briefs</em>' : 'Mes <em>briefs</em>',
            $all ? 'Les briefs remplis par toute l’équipe.' : 'Seuls les briefs que vous avez remplis apparaissent ici.',
            '<a class="btn btn-red" href="' . h(url('nouveau')) . '">+ Nouveau brief</a>')
        . $filters . ($list ? brief_table($list, $all) : '<div class="empty-state"><p>Aucun brief trouvé.</p></div>'), ['active' => 'briefs']);
}

function page_brief(): void
{
    $u = require_login();
    $b = brief_for($u, gi('id'));
    $fields = json_decode((string)$b['fields_json'], true) ?: [];
    $secs = []; $cur = '';
    foreach ($fields as $k => $v) {
        $parts = explode(' — ', (string)$k, 2);
        $sec = count($parts) === 2 ? preg_replace('/^\d+\.\s*/', '', $parts[0]) : 'Autres';
        $secs[$sec][] = [count($parts) === 2 ? $parts[1] : $k, $v];
    }
    $body = '';
    foreach ($secs as $sec => $items) {
        $body .= '<section class="card"><h2>' . h($sec) . '</h2><dl class="dl">';
        foreach ($items as [$k, $v]) $body .= '<dt>' . h($k) . '</dt><dd>' . nl2br(h(is_array($v) ? implode(', ', $v) : $v)) . '</dd>';
        $body .= '</dl></section>';
    }
    $side = '<aside class="card side"><h2>Suivi</h2><dl class="dl small"><dt>Rempli par</dt><dd>' . h($b['auteur']) . '</dd><dt>Le</dt><dd>' . tsfr((int)$b['created_at'], true) . '</dd>'
        . '<dt>E-mail à info@</dt><dd>' . ($b['mail_ok'] ? 'Envoyé' : '<span class="warn">Pas parti (le brief est quand même enregistré ici)</span>') . '</dd></dl>';
    if (can_see_all_briefs($u)) {
        $side .= '<form method="post" action="' . h(url('brief-statut')) . '" class="stack">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$b['id'] . '">'
            . '<label class="f"><span>Statut</span><select class="inp" name="statut" data-autosubmit>' . sel(BRIEF_STATUTS, $b['statut']) . '</select></label><noscript><button class="btn btn-line btn-sm">Enregistrer</button></noscript></form>';
    } else {
        $side .= '<p>Statut : ' . pill($b['statut'], BRIEF_STATUTS) . '</p>';
    }
    if ($b['has_pdf']) $side .= '<a class="btn btn-ink btn-block" href="' . h(url('brief-pdf', ['id' => $b['id']])) . '">Télécharger le PDF</a>';
    if (is_admin($u)) {
        if ($b['client_id']) $side .= '<a class="btn btn-line btn-block" href="' . h(url('client', ['id' => $b['client_id']])) . '">Voir la fiche client</a>';
        else $side .= '<form method="post" action="' . h(url('brief-client')) . '">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$b['id'] . '"><button class="btn btn-line btn-block" type="submit">Créer la fiche client</button></form>';
        $side .= '<a class="btn btn-red btn-block" href="' . h(url('contrat', ['brief' => $b['id']])) . '">Préparer le contrat</a>';
        $side .= '<form method="post" action="' . h(url('brief-supprimer')) . '" data-confirm="Supprimer définitivement ce brief ?">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$b['id'] . '"><button class="link danger" type="submit">Supprimer ce brief</button></form>';
    }
    $side .= '</aside>';
    page('Brief ' . ($b['entreprise'] ?: '#' . $b['id']), head_block('Brief client', h($b['entreprise'] ?: 'Sans nom'), h(trim($b['contact'] . ($b['localite'] ? ' · ' . $b['localite'] : ''))),
            '<a class="btn btn-line btn-sm" href="' . h(url('briefs')) . '">← Retour</a>')
        . '<div class="split"><div>' . $body . '</div>' . $side . '</div>', ['active' => 'briefs']);
}

function page_brief_pdf(): void
{
    $u = require_login();
    $b = brief_for($u, gi('id'));
    $f = pdf_path((int)$b['id']);
    if (!$b['has_pdf'] || !is_file($f)) not_found();
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]+/', '-', $b['pdf_name'] ?: 'Brief-Le-Relief.pdf') . '"');
    header('Content-Length: ' . filesize($f));
    readfile($f);
}

function page_brief_statut(): void
{
    $u = require_login();
    post_only();
    if (!can_see_all_briefs($u)) forbidden();
    $b = brief_for($u, (int)p('id'));
    $st = p('statut');
    if (isset(BRIEF_STATUTS[$st])) { q('UPDATE briefs SET statut = ? WHERE id = ?', [$st, $b['id']]); flash('Statut mis à jour : ' . h(BRIEF_STATUTS[$st]) . '.'); }
    redirect(url('brief', ['id' => $b['id']]));
}

function page_brief_supprimer(): void
{
    $u = require_admin();
    post_only();
    $b = brief_for($u, (int)p('id'));
    q('DELETE FROM briefs WHERE id = ?', [$b['id']]);
    @unlink(pdf_path((int)$b['id']));
    flash('Brief supprimé.');
    redirect(url('briefs'));
}

function page_brief_client(): void
{
    $u = require_admin();
    post_only();
    $b = brief_for($u, (int)p('id'));
    if (!$b['client_id']) {
        $r = raw_of($b);
        $adresse = (string)($r['adresse'] ?? '');
        q('INSERT INTO clients (entreprise, contact, email, telephone, adresse, localite, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$b['entreprise'] ?: ($b['contact'] ?: 'Client'), $b['contact'], $b['email'], $b['telephone'], $adresse, $b['localite'], '', time()]);
        $cid = (int)db()->lastInsertId();
        q('UPDATE briefs SET client_id = ? WHERE id = ?', [$cid, $b['id']]);
        flash('Fiche client créée à partir du brief.');
        redirect(url('client', ['id' => $cid]));
    }
    redirect(url('client', ['id' => $b['client_id']]));
}

/* ---------- remplir un brief : le formulaire de /brief/, branché sur l'espace ---------- */
function page_nouveau(): void
{
    $u = require_login();
    $tpl = file_get_contents(__DIR__ . '/brief-form.html');
    $cfg = ['name' => $u['name'], 'csrf' => csrf(), 'uid' => (int)$u['id'], 'home' => url(), 'list' => url('briefs'), 'api' => url('api-brief')];
    echo str_replace('/*__ESPACE__*/', 'window.RELIEF_ESPACE = ' . json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . ';', $tpl);
}

function page_api_brief(): void
{
    header('Content-Type: application/json; charset=utf-8');
    $u = me();
    if (!$u) { http_response_code(401); echo json_encode(['ok' => false, 'error' => 'login']); return; }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo '{"ok":false}'; return; }
    check_csrf();
    $raw = file_get_contents('php://input', false, null, 0, 3500000);
    $data = json_decode($raw ?: '', true);
    if (!is_array($data) || count($data) > 150) { http_response_code(400); echo '{"ok":false}'; return; }

    $pdf = null;
    if (!empty($data['_pdf']) && is_string($data['_pdf'])) {
        $bin = base64_decode($data['_pdf'], true);
        if ($bin !== false && strlen($bin) < 2500000 && strncmp($bin, '%PDF', 4) === 0) $pdf = $bin;
    }
    $pdfName = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string)($data['_pdf_name'] ?? 'Brief-Le-Relief.pdf'));
    if (!preg_match('/\.pdf$/', $pdfName)) $pdfName .= '.pdf';

    $rawIn = is_array($data['_raw'] ?? null) ? $data['_raw'] : [];
    $rawClean = [];
    foreach ($rawIn as $k => $v) {
        if (!is_string($k) || !preg_match('/^[a-z0-9_]{1,40}$/', $k)) continue;
        if (is_string($v)) $rawClean[$k] = mb_substr($v, 0, 5000);
        elseif (is_array($v)) $rawClean[$k] = array_slice(array_map(fn($x) => is_scalar($x) ? mb_substr((string)$x, 0, 500) : '', $v), 0, 60);
        elseif (is_int($v) || is_float($v)) $rawClean[$k] = $v;
    }
    $rawClean['commercial'] = $u['name']; // toujours la personne connectée

    $fields = [];
    foreach ($data as $k => $v) {
        if (!is_string($k) || $k === '' || $k[0] === '_' || $k === 'type' || $k === 'email_client') continue;
        if (is_array($v)) $v = implode(', ', array_map(fn($x) => is_scalar($x) ? (string)$x : '', $v));
        if (!is_scalar($v)) continue;
        $k = mb_substr(trim(preg_replace('/[\r\n\t]+/', ' ', $k)), 0, 200);
        $fields[$k] = mb_substr(str_replace(["\r\n", "\r"], "\n", trim((string)$v)), 0, 5000);
    }
    foreach (array_keys($fields) as $k) if (preg_match('/—\s*Brief rempli par$/u', $k)) $fields[$k] = $u['name'];

    $s = fn($k, $n = 200) => trim(mb_substr(is_array($rawClean[$k] ?? null) ? implode(', ', $rawClean[$k]) : (string)($rawClean[$k] ?? ''), 0, $n));
    $contact = trim($s('prenom', 80) . ' ' . $s('nom', 80));
    $ent = $s('entreprise');
    $email = filter_var($s('email'), FILTER_VALIDATE_EMAIL) ? $s('email') : '';
    $subject = 'Brief client — ' . ($ent ?: $contact ?: 'sans nom') . ' (par ' . first_name($u['name']) . ')';

    q('INSERT INTO briefs (user_id, created_at, entreprise, contact, email, telephone, localite, type_site, budget, chaleur, fields_json, raw_json, pdf_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
        $u['id'], time(), $ent, $contact, $email, $s('telephone', 60), $s('localite', 100), $s('type_site', 100), $s('budget', 60), $s('chaleur', 20),
        json_encode($fields, JSON_UNESCAPED_UNICODE), json_encode($rawClean, JSON_UNESCAPED_UNICODE), $pdfName,
    ]);
    $id = (int)db()->lastInsertId();
    if ($pdf !== null && @file_put_contents(pdf_path($id), $pdf) !== false) q('UPDATE briefs SET has_pdf = 1 WHERE id = ?', [$id]);
    $ok = false;
    try { $ok = send_brief_mail($subject, $fields, $pdf, $pdfName, $email ?: null, $u['email']); } catch (Throwable $e) { $ok = false; }
    q('UPDATE briefs SET mail_ok = ? WHERE id = ?', [$ok ? 1 : 0, $id]);
    echo json_encode(['ok' => true, 'id' => $id, 'mail' => $ok, 'url' => url('brief', ['id' => $id])]);
}
