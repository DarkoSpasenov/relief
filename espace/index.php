<?php
/* Le Relief — espace équipe : point d'entrée unique (lerelief.ch/espace/) */
declare(strict_types=1);
require __DIR__ . '/lib/app.php';
require __DIR__ . '/lib/mail.php';
require __DIR__ . '/lib/layout.php';
require __DIR__ . '/lib/pages_auth.php';
require __DIR__ . '/lib/pages_briefs.php';
require __DIR__ . '/lib/pages_admin.php';
require __DIR__ . '/lib/pages_contrat.php';

security_headers();
if (!is_https() && !cfg('dev')) { header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? 'lerelief.ch') . ($_SERVER['REQUEST_URI'] ?? '/espace/'), true, 301); exit; }
start_session();

const ROUTES = [
    // ouvertes
    'login' => 'page_login', 'logout' => 'page_logout', 'installation' => 'page_setup', 'invitation' => 'page_invitation',
    // toute l'équipe (chaque page vérifie la connexion)
    '' => 'page_home', 'home' => 'page_home', 'compte' => 'page_compte',
    'nouveau' => 'page_nouveau', 'api-brief' => 'page_api_brief',
    'briefs' => 'page_briefs', 'brief' => 'page_brief', 'brief-pdf' => 'page_brief_pdf', 'brief-statut' => 'page_brief_statut',
    // direction (Darko) : chaque page appelle require_admin()
    'brief-client' => 'page_brief_client', 'brief-supprimer' => 'page_brief_supprimer',
    'equipe' => 'page_equipe',
    'clients' => 'page_clients', 'client' => 'page_client', 'client-save' => 'page_client_save', 'client-supprimer' => 'page_client_supprimer',
    'devis' => 'page_devis', 'devis-save' => 'page_devis_save', 'devis-modifier' => 'page_devis_modifier', 'devis-supprimer' => 'page_devis_supprimer',
    'ca' => 'page_ca', 'paiement-save' => 'page_paiement_save', 'paiement-supprimer' => 'page_paiement_supprimer',
    'contrats' => 'page_contrats', 'contrat' => 'page_contrat', 'contrat-save' => 'page_contrat_save', 'contrat-imprimer' => 'page_contrat_imprimer', 'contrat-supprimer' => 'page_contrat_supprimer',
];

$p = is_string($_GET['p'] ?? null) ? $_GET['p'] : '';
$fn = ROUTES[$p] ?? null;
try {
    if (!$fn) { require_login(); not_found(); }
    $fn();
} catch (Throwable $e) {
    error_log('[espace] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) http_response_code(500);
    echo cfg('dev') ? '<pre>' . h((string)$e) . '</pre>' : 'Une erreur est survenue. Réessayez ou prévenez Darko.';
}
