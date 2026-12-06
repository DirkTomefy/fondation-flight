<?php
// Point d'entrée : tout passe par ce fichier.
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/app/helpers.php';
 
session_start();

$config = require __DIR__ . '/../app/config/config.php';

// Connexion SQLite (fichier créé à la première utilisation).
// Les clés étrangères (ON DELETE CASCADE) sont désactivées par défaut : on les active à chaque connexion.
Flight::register('db', \flight\database\SimplePdo::class, [ $config['db']['dsn'] ], function ($db) {
    $db->exec('PRAGMA foreign_keys = ON');
});

Flight::set('flight.views.path', __DIR__ . '/../app/views');
Flight::set('flight.log_errors', true);

Flight::before('start', [CsrfMiddleware::class, 'handle']);

require __DIR__ . '/../app/config/routes.php';

Flight::start();   // toujours en dernier
