<?php
// Point d'entrée : tout passe par ce fichier.
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/app/helpers.php';
 
session_start();

$config = require __DIR__ . '/../app/config/config.php';

// Connexion à la base (créée seulement à la première utilisation).
Flight::register('db', \flight\database\SimplePdo::class, [
    $config['db']['dsn'], $config['db']['user'], $config['db']['pass'],
]);


Flight::set('flight.views.path', __DIR__ . '/../app/views');
Flight::set('flight.log_errors', true);

Flight::before('start', [CsrfMiddleware::class, 'handle']);

require __DIR__ . '/../app/config/routes.php';

Flight::start();   // toujours en dernier
