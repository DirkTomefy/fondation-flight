<?php
namespace App\models;

use Flight;

// Le modèle ne parle qu'à la base : aucune sortie HTML, aucun Flight::render.
class ItemModel
{
    public static function all(): array
    {
        return Flight::db()->fetchAll('SELECT id, title, created_at FROM items ORDER BY created_at DESC');
    }

    // Retourne null si l'id n'existe pas.
    public static function find(int $id)
    {
        return Flight::db()->fetchRow('SELECT id, title, created_at FROM items WHERE id = ?', [ $id ]);
    }
}
