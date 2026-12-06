<h1>Éléments</h1>

<?php if (empty($items)): ?>
    <p>Aucun élément.</p>
<?php else: ?>
    <ul>
        <?php foreach ($items as $item): ?>
            <li>
                <a href="/items/<?= (int) $item['id'] ?>"><?= htmlspecialchars($item['title']) ?></a>
                <small><?= htmlspecialchars($item['created_at']) ?></small>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
