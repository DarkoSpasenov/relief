<?php
/* Copier en config.php sur le serveur (jamais dans le dépôt).
   data_dir : dossier HORS du site public, accessible en écriture par PHP (base SQLite, sessions, PDF).
   setup_key : clé secrète, utilisée une seule fois pour créer le compte de Darko (/espace/?p=installation&k=...). */
return [
    'data_dir'  => '/chemin/vers/relief-espace-data',
    'setup_key' => 'remplacer-par-une-longue-cle-aleatoire',
    'base'      => '/espace/',
    'dev'       => false,
];
