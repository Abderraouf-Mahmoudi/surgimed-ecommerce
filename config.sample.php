<?php
// Copiez ce fichier en config.php (l'installeur install/index.php le fait pour vous).
return [
    'db' => [
        'host'    => 'localhost',          // OVH mutualisé : ex. "surgimxxxx.mysql.db"
        'port'    => 3306,
        'name'    => 'surgimed',
        'user'    => 'surgimed',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    // URL publique du site, sans "/" final. Ex : https://www.surgimed.tn
    'base_url' => '',
    // Mettre false en production
    'debug' => false,
];
