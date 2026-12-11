<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Corbeille des voitures</title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/_nav.php'; ?>
    
    <main class="container app-main">
<h1>Corbeille des voitures</h1>
    <?php require __DIR__ . '/_notification.php'; ?>
    <p>
        <a href="/voitures">Retour à la liste</a> |
        <a href="/historique">Historique des actions</a>
    </p>

    <?php if (!$voitures): ?>
        <p role="status">La corbeille est vide.</p>
    <?php else: ?>
        <div class="table-wrap">
<table>
            <thead>
                <tr>
                    <th>Voiture</th>
                    <th>Prix</th>
                    <th>Stock</th>
                    <th>État</th>
                    <th>Supprimée le</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($voitures as $voiture): ?>
                    <tr>
                        <td>
                            #<?= (int) $voiture['id'] ?> —
                            <?= htmlspecialchars($voiture['marque_nom']) ?>
                            <?= htmlspecialchars($voiture['modele_nom']) ?>,
                            <?= htmlspecialchars($voiture['couleur']) ?>
                        </td>
                        <td><?= htmlspecialchars((string) $voiture['prix']) ?></td>
                        <td><?= (int) $voiture['stock'] ?></td>
                        <td><?= htmlspecialchars($voiture['etat']) ?></td>
                        <td><?= htmlspecialchars($voiture['supprime_le']) ?></td>
                        <td>
                            <form method="post"
                                  action="/corbeille/<?= (int) $voiture['id'] ?>/restaurer"
                                  style="display:inline">
                                <button type="submit">Restaurer</button>
                            </form>
                            <?php if (($currentUser['role'] ?? '') === 'directeur'): ?>
                                <form method="post"
                                      action="/corbeille/<?= (int) $voiture['id'] ?>/supprimer-definitivement"
                                      style="display:inline"
                                      onsubmit="return confirm('Supprimer définitivement cette voiture et son historique de prix ?')">
                                    <button type="submit">Supprimer définitivement</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
</div>

        <div class="pagination">
        <p>Page <?= (int) $page ?> sur <?= (int) $nombrePages ?></p>
        <nav aria-label="Pagination">
        <?php if ($page > 1): ?>
            <a href="/corbeille?page=<?= (int) $page - 1 ?>">Précédent</a>
        <?php endif; ?>
        <?php if ($page < $nombrePages): ?>
            <a href="/corbeille?page=<?= (int) $page + 1 ?>">Suivant</a>
                </nav>
    </div>
    <?php endif; ?>
    <?php endif; ?>
    </main>
</body>
</html>
