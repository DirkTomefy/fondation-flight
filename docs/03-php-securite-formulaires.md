# Syntaxe PHP : sécurité, sessions, formulaires

## Mots de passe

```php
$hash = password_hash($password, PASSWORD_DEFAULT);
password_verify($password, $hash);   // true ou false
```

## Session

```php
session_start();                  // une fois, avant toute sortie
$_SESSION['key'] = 'valeur';
unset($_SESSION['key']);
session_regenerate_id(true);      // après un changement de privilège
session_destroy();
time();                           // secondes, pour mesurer l'inactivité
```

## Jetons

```php
$token = bin2hex(random_bytes(32));
$stored = hash('sha256', $token);
hash_equals($expected, $received);               // comparaison sûre
$expires = date('Y-m-d H:i:s', time() + 3600);
file_put_contents($path, $line . PHP_EOL, FILE_APPEND);
```

## Validation

```php
$title = trim($input);
mb_strlen($title) >= 3;
filter_var($email, FILTER_VALIDATE_EMAIL);
in_array($value, [ 'a', 'b' ], true);

$errors = [];
$errors['title'] = 'Le titre doit contenir au moins 3 caractères.';
```

## Affichage

```php
<?= htmlspecialchars($value) ?>

<?php foreach ($items as $item): ?>
    <li><?= htmlspecialchars($item['title']) ?></li>
<?php endforeach; ?>

<?php if (empty($items)): ?>
    <p>Aucun élément.</p>
<?php endif; ?>

http_build_query(array_merge($_GET, [ 'page' => 2 ]));   // conserve les filtres
```

## Formulaire HTML

```html
<form method="post" action="/items">
    <input type="hidden" name="csrf_token" value="...">
    <input type="text" name="title" required maxlength="120">
    <input type="email" name="email">
    <input type="password" name="password" minlength="8">
    <select name="state">
        <option value="a" selected>A</option>
    </select>
    <textarea name="body"></textarea>
    <a href="/items">Annuler</a>
    <button type="submit">Enregistrer</button>
</form>
```

## Anti double envoi (JavaScript)

```js
form.addEventListener('submit', () => {
  button.disabled = true;
  button.textContent = 'Envoi…';
});
```

## Barre de graphique en CSS

```html
<div style="width: 40%; background: #36c;">12</div>
```
