# Syntaxe SQLite et SimplePdo

Référence officielle : https://docs.flightphp.com/en/v3/learn/simple-pdo

## Installation (Fedora)

PHP embarque déjà `pdo_sqlite`. Le client `sqlite3` est facultatif, pratique pour inspecter la base.

```bash
sudo dnf install sqlite composer
php -m | grep -i sqlite
sqlite3 storage/database.sqlite < sql/schema.sql
sqlite3 storage/database.sqlite
```

Dans le shell `sqlite3` : `.tables`, `.schema expenses`, `.headers on`, `.mode column`, `.quit`.

Pour repartir de zéro : supprimer `storage/database.sqlite`, puis réimporter `sql/schema.sql` et relancer `sql/seed.php`.

## Types SQLite

SQLite n'a que 5 types de stockage : `INTEGER`, `REAL`, `TEXT`, `BLOB`, `NULL`. Pas de `ENUM`, de `DATETIME` ni de `DECIMAL`.

| Besoin | En SQLite |
|---|---|
| Clé primaire | `id INTEGER PRIMARY KEY AUTOINCREMENT` |
| Texte, e-mail, énumération | `TEXT`, avec `CHECK (state IN ('a','b'))` |
| Date et heure | `TEXT` au format `YYYY-MM-DD HH:MM:SS` (UTC avec `CURRENT_TIMESTAMP`) |
| Date seule | `TEXT` au format `YYYY-MM-DD` |
| Montant | `INTEGER` en centimes (jamais `REAL` : erreurs d'arrondi) |
| Booléen | `INTEGER` 0 ou 1 |

## Création de table

```sql
CREATE TABLE items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    owner_id INTEGER NOT NULL,
    state TEXT NOT NULL DEFAULT 'a' CHECK (state IN ('a','b')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NULL,
    deleted_at TEXT NULL,
    FOREIGN KEY (owner_id) REFERENCES owners(id) ON DELETE CASCADE
);
CREATE INDEX idx_items_state ON items(state);
```

Pas de `ON UPDATE CURRENT_TIMESTAMP` : mettre `updated_at = CURRENT_TIMESTAMP` dans la requête `UPDATE`.

## Connexion

`SimplePdo` remplace `PdoWrapper`, déprécié depuis Flight 3.18.

```php
Flight::register('db', \flight\database\SimplePdo::class,
    [ 'sqlite:' . __DIR__ . '/../storage/database.sqlite' ],
    function ($db) { $db->exec('PRAGMA foreign_keys = ON'); }   // sinon ON DELETE CASCADE est ignoré
);
```

Le dossier `storage/` doit exister et être accessible en écriture.

## Requêtes

```php
$db = Flight::db();

$rows  = $db->fetchAll('SELECT * FROM items WHERE state = ?', [ 'a' ]);
$row   = $db->fetchRow('SELECT * FROM items WHERE id = ?', [ $id ]);   // null si absent
$total = $db->fetchField('SELECT COUNT(*) FROM items');
$db->runQuery('UPDATE items SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?', [ $id ]);

$newId = $db->insert('items', [ 'owner_id' => 1, 'state' => 'a' ]);
$db->update('items', [ 'state' => 'b' ], 'id = ?', [ $id ]);
$db->delete('items', 'id = ?', [ $id ]);

$db->transaction(function () use ($db) {
    // plusieurs requêtes : tout réussit ou tout est annulé
});

$row['state'];
```

## SQL utile

```sql
-- Jointure
SELECT i.*, o.name AS owner_name FROM items i JOIN owners o ON o.id = i.owner_id;

-- Dates : strftime('%Y-%m', spent_on) donne '2026-12' ; date('now') donne la date du jour

-- Recherche (le % se met dans le paramètre PHP)
WHERE title LIKE ?

-- Tri et pagination
ORDER BY created_at DESC LIMIT 10 OFFSET 20

-- Agrégats et période
SELECT state, COUNT(*) AS total FROM items
WHERE created_at >= datetime('now', '-7 days')
GROUP BY state;
```

Un nom de colonne ne peut pas être passé avec `?` :

```php
$allowed = [ 'title', 'created_at' ];
$sort = in_array($input, $allowed, true) ? $input : 'created_at';
$page = max(1, (int) $inputPage);
```
