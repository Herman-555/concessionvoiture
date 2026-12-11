<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Corbeille des membres</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<?php require __DIR__ . '/_nav.php'; ?>
<main class="container app-main">
    <h1>Corbeille des membres</h1>
    <?php require __DIR__ . '/_notification.php'; ?>
    <p><a href="/utilisateurs">Retour aux utilisateurs</a> | <a href="/corbeille">Corbeille des voitures</a></p>

    <?php if (!$membres): ?>
        <p role="status">La corbeille des membres est vide.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Membre</th><th>E-mail</th><th>Téléphone</th><th>Commandes mises en corbeille</th><th>Mis en corbeille le</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($membres as $membre): ?>
                <tr>
                    <td>#<?= (int) $membre['id'] ?> — <?= htmlspecialchars((string) $membre['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $membre['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $membre['telephone'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($membre['commandes'] ?? 'Aucune'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $membre['supprime_le'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    <td>
                        <form method="post" action="/corbeille/membres/<?= (int) $membre['id'] ?>/restaurer" style="display:inline">
                            <button type="submit">Restaurer le membre et ses commandes</button>
                        </form>
                        <form method="post" action="/corbeille/membres/<?= (int) $membre['id'] ?>/supprimer-definitivement" style="display:inline" onsubmit="return confirm('Supprimer définitivement ce membre et toutes ses commandes ?')">
                            <button type="submit">Supprimer définitivement</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <nav class="pagination" aria-label="Pagination">
            <p>Page <?= (int) $page ?> sur <?= (int) $nombrePages ?></p>
            <?php if ($page > 1): ?><a href="/corbeille/membres?page=<?= $page - 1 ?>">Précédent</a><?php endif; ?>
            <?php if ($page < $nombrePages): ?><a href="/corbeille/membres?page=<?= $page + 1 ?>">Suivant</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</main>
</body>
</html>
