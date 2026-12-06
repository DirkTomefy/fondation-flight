<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title ?? 'Application') ?></title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
    <nav><a href="/items">Éléments</a></nav>
    <main><?= $content ?></main>
</body>
</html>
