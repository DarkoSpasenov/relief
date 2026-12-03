<?php
declare(strict_types=1);

const CSS_V = '20261203a';

function nav_items(array $u): array
{
    $items = [
        ['home', 'Accueil', null],
        ['nouveau', 'Nouveau brief', null],
        ['briefs', can_see_all_briefs($u) ? 'Tous les briefs' : 'Mes briefs', null],
    ];
    if (is_admin($u)) {
        $items[] = ['clients', 'Tous mes clients', 'direction'];
        $items[] = ['ca', 'Mon chiffre d’affaires', 'direction'];
        $items[] = ['devis', 'Mes devis signés', 'direction'];
        $items[] = ['contrats', 'Préparateur de contrat', 'direction'];
        $items[] = ['equipe', 'Équipe', 'direction'];
    }
    return $items;
}

function page(string $title, string $body, array $opt = []): void
{
    $u = me();
    $cur = $opt['active'] ?? (string)($_GET['p'] ?? 'home');
    $nav = '';
    if ($u && empty($opt['bare'])) {
        $grp = null;
        foreach (nav_items($u) as [$p, $l, $g]) {
            if ($g !== $grp) { $nav .= $g ? '<span class="nav-sep" aria-hidden="true"></span><span class="nav-grp">Direction · Darko</span>' : ''; $grp = $g; }
            $nav .= '<a href="' . h(url($p === 'home' ? '' : $p)) . '"' . ($cur === $p ? ' aria-current="page"' : '') . '>' . h($l) . '</a>';
        }
    }
    $user = $u ? '<div class="who"><a href="' . h(url('compte')) . '" title="Mon compte"><span class="av">' . h(mb_substr($u['name'], 0, 1)) . '</span><span class="who-n">' . h(first_name($u['name'])) . '</span></a>'
        . '<form method="post" action="' . h(url('logout')) . '">' . csrf_field() . '<button class="link" type="submit">Déconnexion</button></form></div>' : '';
    $wide = !empty($opt['wide']) ? ' wide' : '';
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">'
        . '<title>' . h($title) . ' · Espace Le Relief</title><meta name="robots" content="noindex, nofollow"><meta name="theme-color" content="#0F1B26">'
        . '<link rel="icon" href="../assets/favicon.png" type="image/png"><link rel="stylesheet" href="espace.css?v=' . CSS_V . '"></head><body class="' . h($opt['body'] ?? '') . '">'
        . '<header class="top"><div class="wrap top-in"><a class="logo" href="' . h(url()) . '"><img src="../assets/logo-relief.svg" alt="" width="28" height="28">Le Relief</a><span class="tag">Espace équipe</span>' . $user . '</div>'
        . ($nav ? '<nav class="wrap nav" aria-label="Menu de l’espace">' . $nav . '</nav>' : '') . '</header>'
        . '<main class="wrap' . $wide . '">' . flashes() . $body . '</main>'
        . '<footer class="foot wrap"><span>Le Relief · Espace privé</span><span>Connexion chiffrée · non indexé</span></footer>'
        . '<script src="espace.js?v=' . CSS_V . '" defer></script></body></html>';
}

function head_block(string $kicker, string $titleHtml, string $lead = '', string $actions = ''): string
{
    return '<div class="head"><div><p class="kicker">' . h($kicker) . '</p><h1>' . $titleHtml . '</h1>' . ($lead ? '<p class="lead">' . $lead . '</p>' : '') . '</div>' . ($actions ? '<div class="head-acts">' . $actions . '</div>' : '') . '</div>';
}
