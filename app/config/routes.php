<?php
// Une route = une URL + une méthode HTTP + [Contrôleur, méthode].
use App\controllers\ItemController;

Flight::route('GET /', function () { Flight::redirect('/items'); });

Flight::route('GET /items', [ ItemController::class, 'index' ]);
Flight::route('GET /items/@id:[0-9]+', [ ItemController::class, 'show' ]);   // le 1er argument reçu = @id
