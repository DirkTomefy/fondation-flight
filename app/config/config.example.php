<?php
// Copier ce fichier en config.php (ignoré par git).
// SQLite : un simple fichier, aucun serveur à installer. Le fichier est créé au premier accès.
return [
    'db' => [
        'dsn' => 'sqlite:' . __DIR__ . '/../../storage/database.sqlite',
    ],
];
