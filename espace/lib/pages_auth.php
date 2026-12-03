<?php
declare(strict_types=1);

function auth_card(string $title, string $inner): string
{
    return '<div class="auth"><h1>' . $title . '</h1>' . $inner . '</div>';
}

function page_login(): void
{
    if (me()) redirect(url());
    $err = '';
    $email = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $email = p('email', 200);
        $pass = (string)($_POST['password'] ?? '');
        if (too_many_fails($email)) {
            $err = 'Trop d’essais. Attendez 15 minutes avant de réessayer.';
        } else {
            $u = row('SELECT * FROM users WHERE email = ? AND active = 1', [$email]);
            // vérification même si le compte n'existe pas : même durée de réponse
            $okPass = password_verify($pass, $u['pass_hash'] ?? '$2y$10$siKz5jxan9kUekYQWBI95Ohz4yUNUcxFKy/.8AY325FbvZx9qJ8Va');
            if ($u && $u['pass_hash'] && $okPass) {
                if (password_needs_rehash($u['pass_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT)) q('UPDATE users SET pass_hash = ? WHERE id = ?', [pass_hash($pass), $u['id']]);
                login_user($u);
                $next = g('next');
                redirect(preg_match('/^[a-z-]{2,20}$/', $next) && $next !== 'logout' ? url($next) : url());
            }
            note_fail($email);
            $err = 'Adresse e-mail ou mot de passe incorrect.';
        }
    }
    $noUsers = (int)val('SELECT COUNT(*) FROM users') === 0;
    page('Connexion', auth_card('Espace <em>équipe</em>',
        '<p class="lead">Connectez-vous avec votre adresse @lerelief.ch.</p>'
        . ($err ? '<div class="msg bad" role="alert">' . h($err) . '</div>' : '')
        . ($noUsers ? '<div class="msg info">Aucun compte n’existe encore. Darko crée le premier compte avec le lien d’installation.</div>' : '')
        . '<form method="post" class="stack">' . csrf_field()
        . '<label class="f"><span>E-mail</span><input class="inp" type="email" name="email" value="' . h($email) . '" autocomplete="username" required autofocus></label>'
        . '<label class="f"><span>Mot de passe</span><input class="inp" type="password" name="password" autocomplete="current-password" required></label>'
        . '<button class="btn btn-ink" type="submit">Se connecter</button></form>'
        . '<p class="small muted">Mot de passe oublié ? Demandez à Darko un nouveau lien d’accès.</p>'), ['bare' => 1, 'body' => 'is-auth']);
}

function page_logout(): void
{
    post_only();
    $_SESSION = [];
    session_regenerate_id(true);
    redirect(url('login'));
}

/* Installation : création du compte administrateur (Darko).
   Possible seulement tant qu'aucun administrateur n'existe, et avec la clé du fichier config.php. */
function page_setup(): void
{
    $key = (string)cfg('setup_key');
    $given = (string)($_POST['k'] ?? g('k'));
    $hasAdmin = (int)val("SELECT COUNT(*) FROM users WHERE role = 'admin'") > 0;
    if ($hasAdmin || strlen($key) < 20 || !hash_equals($key, $given)) not_found();
    $err = '';
    $f = ['name' => 'Darko Spasenov', 'email' => 'darko.spasenov@lerelief.ch'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $f = ['name' => p('name', 80), 'email' => mb_strtolower(p('email', 200))];
        $err = !filter_var($f['email'], FILTER_VALIDATE_EMAIL) ? 'Adresse e-mail invalide.' : ($f['name'] === '' ? 'Indiquez votre nom.' : pass_problem((string)($_POST['password'] ?? ''), (string)($_POST['password2'] ?? '')));
        if (!$err) {
            q('INSERT INTO users (name, email, role, pass_hash, created_at, pass_changed) VALUES (?, ?, ?, ?, ?, ?)', [$f['name'], $f['email'], 'admin', pass_hash((string)$_POST['password']), time(), time()]);
            login_user(row('SELECT * FROM users WHERE email = ?', [$f['email']]));
            flash('Votre compte administrateur est créé. Ajoutez maintenant Maik et Boris dans <b>Équipe</b>.');
            redirect(url('equipe'));
        }
    }
    page('Installation', auth_card('Premier <em>compte</em>',
        '<p class="lead">Créez votre compte administrateur. Vous seul choisissez votre mot de passe : il n’est enregistré que sous forme chiffrée.</p>'
        . ($err ? '<div class="msg bad" role="alert">' . h($err) . '</div>' : '')
        . '<form method="post" class="stack">' . csrf_field() . '<input type="hidden" name="k" value="' . h($given) . '">'
        . '<label class="f"><span>Nom</span><input class="inp" name="name" value="' . h($f['name']) . '" required></label>'
        . '<label class="f"><span>E-mail (identifiant)</span><input class="inp" type="email" name="email" value="' . h($f['email']) . '" autocomplete="username" required></label>'
        . pass_fields()
        . '<button class="btn btn-ink" type="submit">Créer mon compte</button></form>'), ['bare' => 1, 'body' => 'is-auth']);
}

function pass_fields(string $label = 'Mot de passe'): string
{
    return '<label class="f"><span>' . h($label) . ' <small>(au moins ' . PASS_MIN . ' caractères)</small></span><input class="inp" type="password" name="password" minlength="' . PASS_MIN . '" autocomplete="new-password" required></label>'
        . '<label class="f"><span>Répéter le mot de passe</span><input class="inp" type="password" name="password2" minlength="' . PASS_MIN . '" autocomplete="new-password" required></label>';
}

/* Lien d'invitation : l'employé choisit lui-même son mot de passe */
function page_invitation(): void
{
    $t = (string)($_POST['t'] ?? g('t'));
    $u = user_by_invite($t);
    if (!$u) {
        page('Lien expiré', auth_card('Lien <em>expiré</em>', '<p class="lead">Ce lien n’est plus valable (déjà utilisé ou plus vieux que ' . INVITE_DAYS . ' jours). Demandez-en un nouveau à Darko.</p><p><a class="btn btn-line" href="' . h(url('login')) . '">Connexion</a></p>'), ['bare' => 1, 'body' => 'is-auth']);
        return;
    }
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $err = pass_problem((string)($_POST['password'] ?? ''), (string)($_POST['password2'] ?? ''));
        if (!$err) {
            q('UPDATE users SET pass_hash = ?, invite_hash = NULL, invite_expires = NULL, pass_changed = ? WHERE id = ?', [pass_hash((string)$_POST['password']), time(), $u['id']]);
            login_user(row('SELECT * FROM users WHERE id = ?', [$u['id']]));
            flash('Bienvenue ' . h(first_name($u['name'])) . ' ! Votre mot de passe est enregistré.');
            redirect(url());
        }
    }
    page('Choisir un mot de passe', auth_card('Bienvenue, <em>' . h(first_name($u['name'])) . '</em>',
        '<p class="lead">Choisissez votre mot de passe pour l’espace équipe. Votre identifiant : <b>' . h($u['email']) . '</b></p>'
        . ($err ? '<div class="msg bad" role="alert">' . h($err) . '</div>' : '')
        . '<form method="post" class="stack">' . csrf_field() . '<input type="hidden" name="t" value="' . h($t) . '">'
        . '<input type="email" name="email" value="' . h($u['email']) . '" autocomplete="username" hidden>'
        . pass_fields() . '<button class="btn btn-ink" type="submit">Enregistrer et entrer</button></form>'), ['bare' => 1, 'body' => 'is-auth']);
}

function page_compte(): void
{
    $u = require_login();
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        if (!password_verify((string)($_POST['current'] ?? ''), (string)$u['pass_hash'])) $err = 'Le mot de passe actuel est incorrect.';
        else $err = pass_problem((string)($_POST['password'] ?? ''), (string)($_POST['password2'] ?? ''));
        if (!$err) {
            $pc = time();
            q('UPDATE users SET pass_hash = ?, pass_changed = ? WHERE id = ?', [pass_hash((string)$_POST['password']), $pc, $u['id']]);
            login_user(row('SELECT * FROM users WHERE id = ?', [$u['id']]));
            flash('Mot de passe changé. Vos autres appareils sont déconnectés.');
            redirect(url('compte'));
        }
    }
    page('Mon compte', head_block('Mon compte', h($u['name']), h(ROLES[$u['role']]) . ' · ' . h($u['email']))
        . '<div class="card narrow"><h2>Changer le <em>mot de passe</em></h2>'
        . ($err ? '<div class="msg bad" role="alert">' . h($err) . '</div>' : '')
        . '<form method="post" class="stack">' . csrf_field()
        . '<input type="email" name="email" value="' . h($u['email']) . '" autocomplete="username" hidden>'
        . '<label class="f"><span>Mot de passe actuel</span><input class="inp" type="password" name="current" autocomplete="current-password" required></label>'
        . pass_fields('Nouveau mot de passe') . '<button class="btn btn-ink" type="submit">Changer</button></form></div>');
}
