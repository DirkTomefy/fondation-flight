<?php
namespace App\controllers;

use App\models\ItemModel;
use Flight;

// Le contrôleur lit la requête, appelle le modèle, choisit la vue.
class ItemController
{
    public function index(): void
    {
        $items = ItemModel::all();

        // 3e argument : la vue est stockée dans $content, puis insérée par le layout.
        Flight::render('items/index', [ 'items' => $items ], 'content');
        Flight::render('layout', [ 'title' => 'Éléments' ]);
    }

    public function show(string $id): void
    {
        $item = ItemModel::find((int) $id);

        if ($item === null) {
            Flight::notFound();
            return;
        }

        Flight::render('items/show', [ 'item' => $item ], 'content');
        Flight::render('layout', [ 'title' => $item['title'] ]);
    }
}
