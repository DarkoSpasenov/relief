<?php
/* Le Relief — espace équipe (lerelief.ch/espace/)
   Noyau : configuration, base de données, session, connexion, droits, outils.
   Toutes les vérifications de droits se font ici, côté serveur. */
declare(strict_types=1);

date_default_timezone_set('Europe/Zurich');
mb_internal_encoding('UTF-8');

const ROLES = [
    'admin'    => 'Administrateur',
    'manager'  => 'Responsable commercial',
    'employee' => 'Employé',
];
const ROLE_HELP = [
    'admin'    => 'Tout : briefs, clients, chiffre d’affaires, devis, contrats, équipe.',
    'manager'  => 'Remplit des briefs et voit tous les briefs de l’équipe.',
    'employee' => 'Remplit des briefs et voit seulement les siens.',
];
const BRIEF_STATUTS = ['nouveau' => 'Nouveau', 'devis' => 'Devis envoyé', 'signe' => 'Signé', 'perdu' => 'Perdu'];
const DEVIS_STATUTS = ['brouillon' => 'Brouillon', 'envoye' => 'Envoyé', 'signe' => 'Signé', 'refuse' => 'Refusé'];
const SESSION_IDLE = 8 * 3600;      // déconnexion après 8 h sans activité
const SESSION_MAX  = 7 * 24 * 3600; // et au plus tard après 7 jours
const INVITE_DAYS  = 7;
const PASS_MIN     = 10;

/* ---------- configuration ---------- */
function cfg(?string $k = null)
{
    static $c = null;
    if ($c === null) {
        $f = dirname(__DIR__) . '/config.php';
        if (!is_file($f)) { http_response_code(503); exit('Espace non configuré (config.php manquant).'); }
        $c = require $f;
        $c['data_dir'] = rtrim((string)($c['data_dir'] ?? ''), '/');
        if ($c['data_dir'] === '' || !is_dir($c['data_dir']) || !is_writable($c['data_dir'])) {
            http_response_code(503); exit('Espace non configuré (dossier de données introuvable).');
        }
    }
    return $k === null ? $c : ($c[$k] ?? null);
}

/* ---------- base de données (SQLite, hors du dossier public) ---------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = new PDO('sqlite:' . cfg('data_dir') . '/espace.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL; PRAGMA busy_timeout = 5000;');
    migrate($pdo);
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $v = (int)$pdo->query('PRAGMA user_version')->fetchColumn();
    if ($v < 1) {
        $pdo->exec(<<<SQL
CREATE TABLE users (
  id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE COLLATE NOCASE,
  role TEXT NOT NULL CHECK (role IN ('admin','manager','employee')),
  pass_hash TEXT, active INTEGER NOT NULL DEFAULT 1,
  invite_hash TEXT, invite_expires INTEGER,
  created_at INTEGER NOT NULL, last_login INTEGER, pass_changed INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE login_fails (key TEXT NOT NULL, at INTEGER NOT NULL);
CREATE INDEX login_fails_key ON login_fails (key, at);
CREATE TABLE clients (
  id INTEGER PRIMARY KEY, entreprise TEXT NOT NULL, contact TEXT, email TEXT, telephone TEXT,
  adresse TEXT, localite TEXT, notes TEXT, created_at INTEGER NOT NULL
);
CREATE TABLE briefs (
  id INTEGER PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users(id),
  created_at INTEGER NOT NULL, entreprise TEXT, contact TEXT, email TEXT, telephone TEXT, localite TEXT,
  type_site TEXT, budget TEXT, chaleur TEXT, statut TEXT NOT NULL DEFAULT 'nouveau',
  fields_json TEXT NOT NULL, raw_json TEXT, has_pdf INTEGER NOT NULL DEFAULT 0, pdf_name TEXT, mail_ok INTEGER NOT NULL DEFAULT 0,
  client_id INTEGER REFERENCES clients(id) ON DELETE SET NULL
);
CREATE INDEX briefs_user ON briefs (user_id, created_at);
CREATE TABLE devis (
  id INTEGER PRIMARY KEY, client_id INTEGER NOT NULL REFERENCES clients(id) ON DELETE CASCADE,
  numero TEXT, titre TEXT NOT NULL, montant INTEGER NOT NULL DEFAULT 0,
  statut TEXT NOT NULL DEFAULT 'envoye', date_envoi TEXT, date_signature TEXT, notes TEXT,
  brief_id INTEGER REFERENCES briefs(id) ON DELETE SET NULL, created_at INTEGER NOT NULL
);
CREATE TABLE paiements (
  id INTEGER PRIMARY KEY, client_id INTEGER NOT NULL REFERENCES clients(id) ON DELETE CASCADE,
  devis_id INTEGER REFERENCES devis(id) ON DELETE SET NULL,
  date TEXT NOT NULL, montant INTEGER NOT NULL, libelle TEXT, created_at INTEGER NOT NULL
);
CREATE TABLE contrats (
  id INTEGER PRIMARY KEY, client_id INTEGER REFERENCES clients(id) ON DELETE SET NULL,
  brief_id INTEGER REFERENCES briefs(id) ON DELETE SET NULL,
  titre TEXT NOT NULL, data_json TEXT NOT NULL, created_at INTEGER NOT NULL, updated_at INTEGER NOT NULL
);
PRAGMA user_version = 1;
SQL);
    }
}

function pdf_path(int $briefId): string
{
    $d = cfg('data_dir') . '/pdf';
    if (!is_dir($d)) @mkdir($d, 0700, true);
    return $d . '/brief-' . $briefId . '.pdf';
}

function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

/* ---------- en-têtes de sécurité ---------- */
function security_headers(): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('Cache-Control: no-store, private');
    header('Strict-Transport-Security: max-age=31536000');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

/* ---------- session ---------- */
function start_session(): void
{
    $dir = cfg('data_dir') . '/sessions';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    session_save_path($dir);
    session_name('lr_espace');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string)SESSION_IDLE);
    session_set_cookie_params([
        'lifetime' => 0, 'path' => base_path(), 'secure' => is_https() || !cfg('dev'),
        'httponly' => true, 'samesite' => 'Strict',
    ]);
    session_start();
    $now = time();
    if (!empty($_SESSION['uid'])) {
        if ($now - ($_SESSION['seen'] ?? 0) > SESSION_IDLE || $now - ($_SESSION['born'] ?? 0) > SESSION_MAX) {
            $_SESSION = []; session_regenerate_id(true);
        } else {
            $_SESSION['seen'] = $now;
        }
    }
}

function base_path(): string { return (string)(cfg('base') ?: '/espace/'); }
function url(string $p = '', array $args = []): string
{
    $q = $p !== '' ? ['p' => $p] + $args : $args;
    return base_path() . ($q ? '?' . http_build_query($q) : '');
}
function redirect(string $to): void { header('Location: ' . $to, true, 303); exit; }

/* ---------- utilisateur connecté ---------- */
function me(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $r = row('SELECT * FROM users WHERE id = ? AND active = 1', [$_SESSION['uid']]);
        // une session ouverte avant un changement de mot de passe n'est plus valable
        if ($r && (int)$r['pass_changed'] === (int)($_SESSION['pc'] ?? -1)) $u = $r;
        else $_SESSION = [];
    }
    return $u;
}
function require_login(): array
{
    $u = me();
    if (!$u) redirect(url('login', isset($_GET['p']) && $_SERVER['REQUEST_METHOD'] === 'GET' ? ['next' => $_GET['p']] : []));
    return $u;
}
function can_see_all_briefs(array $u): bool { return in_array($u['role'], ['admin', 'manager'], true); }
function is_admin(array $u): bool { return $u['role'] === 'admin'; }
function require_admin(): array
{
    $u = require_login();
    if (!is_admin($u)) forbidden();
    return $u;
}
function forbidden(): void { http_response_code(403); page('Accès refusé', '<div class="empty-state"><h2>Accès <em>refusé</em></h2><p>Cette partie de l’espace n’est pas ouverte à votre compte.</p><p><a class="btn btn-ink" href="' . h(url()) . '">Retour à l’accueil</a></p></div>'); exit; }
function not_found(): void { http_response_code(404); page('Introuvable', '<div class="empty-state"><h2>Page <em>introuvable</em></h2><p><a class="btn btn-ink" href="' . h(url()) . '">Retour à l’accueil</a></p></div>'); exit; }

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION = ['uid' => (int)$u['id'], 'pc' => (int)$u['pass_changed'], 'born' => time(), 'seen' => time(), 'csrf' => bin2hex(random_bytes(32))];
    q('UPDATE users SET last_login = ? WHERE id = ?', [time(), $u['id']]);
}

/* ---------- mots de passe ---------- */
function pass_hash(string $p): string { return password_hash($p, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT); }
function pass_problem(string $p, string $p2): ?string
{
    if ($p !== $p2) return 'Les deux mots de passe ne sont pas identiques.';
    if (mb_strlen($p) < PASS_MIN) return 'Le mot de passe doit faire au moins ' . PASS_MIN . ' caractères.';
    if (mb_strlen($p) > 200) return 'Le mot de passe est trop long.';
    if (preg_match('/^(.)\1+$/u', $p) || in_array(mb_strtolower($p), ['motdepasse123', 'password1234', '1234567890', 'lerelief2026', 'azertyuiop'], true)) return 'Ce mot de passe est trop simple.';
    return null;
}

/* limite : 5 essais ratés par 15 minutes pour une adresse, 20 pour une IP */
function too_many_fails(string $email): bool
{
    $since = time() - 900;
    q('DELETE FROM login_fails WHERE at < ?', [time() - 86400]);
    $byMail = (int)val('SELECT COUNT(*) FROM login_fails WHERE key = ? AND at > ?', ['m:' . mb_strtolower($email), $since]);
    $byIp = (int)val('SELECT COUNT(*) FROM login_fails WHERE key = ? AND at > ?', ['i:' . client_ip(), $since]);
    return $byMail >= 5 || $byIp >= 20;
}
function note_fail(string $email): void
{
    q('INSERT INTO login_fails (key, at) VALUES (?, ?), (?, ?)', ['m:' . mb_strtolower($email), time(), 'i:' . client_ip(), time()]);
}
function client_ip(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? '0'); }

/* invitation : lien à usage unique pour choisir son mot de passe */
function new_invite(int $uid): string
{
    $t = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');
    q('UPDATE users SET invite_hash = ?, invite_expires = ? WHERE id = ?', [hash('sha256', $t), time() + INVITE_DAYS * 86400, $uid]);
    return $t;
}
function invite_link(string $t): string { return 'https://' . ($_SERVER['HTTP_HOST'] ?? 'lerelief.ch') . url('invitation', ['t' => $t]); }
function user_by_invite(string $t): ?array
{
    if ($t === '' || strlen($t) > 100) return null;
    return row('SELECT * FROM users WHERE invite_hash = ? AND invite_expires > ? AND active = 1', [hash('sha256', $t), time()]);
}

/* ---------- CSRF ---------- */
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . h(csrf()) . '">'; }
function check_csrf(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        http_response_code(400); exit('Formulaire expiré. Revenez en arrière et rechargez la page.');
    }
}
function post_only(): void { if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; } check_csrf(); }

/* ---------- messages flash ---------- */
function flash(string $msg, string $kind = 'ok'): void { $_SESSION['flash'][] = [$kind, $msg]; }
function flashes(): string
{
    $h = '';
    foreach ($_SESSION['flash'] ?? [] as [$k, $m]) $h .= '<div class="msg ' . h($k) . '" role="status">' . $m . '</div>';
    unset($_SESSION['flash']);
    return $h;
}

/* ---------- outils ---------- */
function h($s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function p(string $k, int $max = 2000): string { $v = $_POST[$k] ?? ''; return is_string($v) ? trim(mb_substr(str_replace("\r\n", "\n", $v), 0, $max)) : ''; }
function g(string $k): string { $v = $_GET[$k] ?? ''; return is_string($v) ? trim(mb_substr($v, 0, 200)) : ''; }
function gi(string $k): int { return max(0, (int)g($k)); }
function money_in(string $s): int
{
    $s = str_replace(["'", '’', ' ', ' ', 'CHF', 'chf', '.-', '–'], '', $s);
    $s = str_replace(',', '.', $s);
    if (!preg_match('/^-?\d+(\.\d{1,2})?$/', $s)) return 0;
    return (int)round((float)$s * 100);
}
function chf(int $c, bool $cents = false): string
{
    $neg = $c < 0; $c = abs($c);
    $s = number_format(intdiv($c, 100), 0, '.', '’');
    if ($cents || $c % 100) $s .= '.' . str_pad((string)($c % 100), 2, '0', STR_PAD_LEFT);
    else $s .= '.–';
    return ($neg ? '−' : '') . 'CHF ' . $s;
}
function money_field(int $c): string { return $c ? number_format($c / 100, $c % 100 ? 2 : 0, '.', '') : ''; }
function date_in(string $s): ?string { return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && strtotime($s) ? $s : null; }
function dfr(?string $iso): string { return $iso ? date('d.m.Y', strtotime($iso)) : ''; }
function tsfr(?int $ts, bool $time = false): string { return $ts ? date($time ? 'd.m.Y à H:i' : 'd.m.Y', $ts) : ''; }
const MOIS = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
function datelong(?string $iso): string { if (!$iso) return ''; $t = strtotime($iso); return (int)date('j', $t) . (date('j', $t) === '1' ? 'er' : '') . ' ' . MOIS[(int)date('n', $t)] . ' ' . date('Y', $t); }
function sel(array $opts, string $cur): string
{
    $h = '';
    foreach ($opts as $k => $l) $h .= '<option value="' . h($k) . '"' . ((string)$k === $cur ? ' selected' : '') . '>' . h($l) . '</option>';
    return $h;
}
function pill(string $statut, array $map): string { return '<span class="pill pill-' . h($statut) . '">' . h($map[$statut] ?? $statut) . '</span>'; }
function first_name(string $n): string { return explode(' ', trim($n))[0]; }
