# Syntaxe Flight PHP v3

Référence officielle : https://docs.flightphp.com/en/v3/learn/routing

## Installation et lancement

```bash
composer require flightphp/core
php -S localhost:8000 -t public
```

`composer.json` (autoload), puis `composer dump-autoload` :

```json
"autoload": { "psr-4": { "App\\": "app/" } }
```

## Point d'entrée

```php
<?php
require __DIR__ . '/../vendor/autoload.php';

session_start();
Flight::set('flight.views.path', __DIR__ . '/../app/views');
Flight::route('/', function () { echo 'Bonjour'; });
Flight::start();   // toujours en dernier
```

## Routes

```php
Flight::route('GET /items', [ ItemController::class, 'index' ]);
Flight::route('POST /items', [ ItemController::class, 'store' ]);
Flight::route('GET /items/@id:[0-9]+', function (string $id) { });
Flight::route('GET /items/@id', $callback)->setAlias('item_show');

$url = Flight::getUrl('item_show', [ 'id' => 5 ]);
```

Les routes sont testées dans l'ordre de définition. Afficher avec `echo`, ne pas retourner la valeur.

## Groupes et middlewares

```php
class ExampleMiddleware
{
    public function before(array $params)
    {
        if (/* condition refusée */ false) {
            Flight::redirect('/ailleurs');
            exit;
        }
    }
}

Flight::group('/zone', function () {
    Flight::route('GET /page', $callback);   // URL : /zone/page
}, [ ExampleMiddleware::class ]);

Flight::route('/x', $callback)->addMiddleware(ExampleMiddleware::class);
```

Un groupe avec le préfixe `''` applique ses middlewares sans changer les URL.

## Requête

```php
$request = Flight::request();
$request->method;                 // 'GET', 'POST'
$request->url;                    // chemin demandé
$request->query['q'] ?? '';       // paramètres GET
$request->data['title'] ?? '';    // champs POST
```

## Réponse

```php
Flight::redirect('/items'); return;      // 303 par défaut
Flight::halt(403, 'Accès refusé');       // arrête tout
Flight::json([ 'total' => 3 ]);
Flight::jsonHalt([ 'error' => 'x' ], 401);
Flight::response()->status(404);
```

## Vues et layout

```php
Flight::render('items/index', [ 'items' => $items ], 'content');  // stocké dans $content
Flight::render('layout', [ 'title' => 'Liste' ]);                 // affiche la page
```

```php
<!-- app/views/layout.php -->
<title><?= htmlspecialchars($title) ?></title>
<main><?= $content ?></main>
```

La documentation officielle marque le moteur de vues PHP natif comme déprécié (il fonctionne toujours). Il suffit pour ce projet.

## Pages d'erreur

```php
Flight::map('notFound', function () {
    Flight::response()->status(404);
    Flight::render('errors/404');
});

Flight::map('error', function (Throwable $e) {
    error_log($e->getMessage());
    Flight::response()->clearBody()->status(500)->write('Une erreur est survenue')->send();
});
```

## Configuration et services

```php
Flight::set('app.name', 'MonApp');
Flight::get('app.name');
Flight::set('flight.allow_method_override', false);
Flight::set('flight.log_errors', true);
Flight::map('hello', fn (string $n) => "Salut $n");   // Flight::hello('A')
```
