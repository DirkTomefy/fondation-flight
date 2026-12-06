# Syntaxe MariaDB et SimplePdo

Référence officielle : https://docs.flightphp.com/en/v3/learn/simple-pdo

## Installation (Fedora)

```bash
sudo dnf install mariadb-server php-mysqlnd composer
sudo systemctl enable --now mariadb
sudo mariadb
```

```sql
CREATE DATABASE ma_base CHARACTER SET utf8mb4;
CREATE USER 'mon_user'@'localhost' IDENTIFIED BY 'mot_de_passe';
GRANT ALL PRIVILEGES ON ma_base.* TO 'mon_user'@'localhost';
```

Import d'un script : `mariadb -u mon_user -p ma_base < sql/schema.sql`

## Création de table

```sql
CREATE TABLE items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    state ENUM('a','b') NOT NULL DEFAULT 'a',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    INDEX (state),
    FOREIGN KEY (owner_id) REFERENCES owners(id) ON DELETE CASCADE
);
```

## Connexion

`SimplePdo` remplace `PdoWrapper`, déprécié depuis Flight 3.18.

```php
Flight::register('db', \flight\database\SimplePdo::class, [
    'mysql:host=127.0.0.1;dbname=ma_base;charset=utf8mb4', 'mon_user', 'mot_de_passe'
]);
```

## Requêtes

```php
$db = Flight::db();

$rows  = $db->fetchAll('SELECT * FROM items WHERE state = ?', [ 'a' ]);
$row   = $db->fetchRow('SELECT * FROM items WHERE id = ?', [ $id ]);   // null si absent
$total = $db->fetchField('SELECT COUNT(*) FROM items');
$db->runQuery('UPDATE items SET deleted_at = NOW() WHERE id = ?', [ $id ]);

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

-- Recherche (le % se met dans le paramètre PHP)
WHERE title LIKE ?

-- Tri et pagination
ORDER BY created_at DESC LIMIT 10 OFFSET 20

-- Agrégats et période
SELECT state, COUNT(*) AS total FROM items
WHERE created_at >= NOW() - INTERVAL 7 DAY
GROUP BY state;
```

Un nom de colonne ne peut pas être passé avec `?` :

```php
$allowed = [ 'title', 'created_at' ];
$sort = in_array($input, $allowed, true) ? $input : 'created_at';
$page = max(1, (int) $inputPage);
```
