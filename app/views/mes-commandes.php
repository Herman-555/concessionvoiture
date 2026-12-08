<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mes commandes</title></head>
<body>
<?php require __DIR__ . '/_nav.php'; ?>
<?php require __DIR__ . '/_notification.php'; ?>
<h1>Mes commandes</h1>
<p><a href="/create-commande">Créer une commande</a></p>

<?php if (empty($commandes)): ?>
    <p>Vous n'avez encore aucune commande.</p>
<?php else: ?>
    <table border="1" cellpadding="6">
        <thead>
            <tr>
                <?php $ordreSuivant = $ordre === 'ASC' ? 'DESC' : 'ASC'; ?>
                <th><a href="/mes-commandes?tri=id&amp;ordre=<?= $tri === 'id' ? $ordreSuivant : 'ASC' ?>">Commande</a></th>
                <th><a href="/mes-commandes?tri=date_commande&amp;ordre=<?= $tri === 'date_commande' ? $ordreSuivant : 'ASC' ?>">Date</a></th>
                <th><a href="/mes-commandes?tri=statut&amp;ordre=<?= $tri === 'statut' ? $ordreSuivant : 'ASC' ?>">Statut</a></th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($commandes as $commande): ?>
            <tr>
                <td>#<?= (int) $commande['id'] ?></td>
                <td><?= htmlspecialchars((string) $commande['date_commande'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) $commande['statut'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td><a href="/mes-commandes/<?= (int) $commande['id'] ?>">Détails</a> |
                    <a href="/mes-commandes/<?= (int) $commande['id'] ?>/modifier">Modifier</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</body>
</html>
