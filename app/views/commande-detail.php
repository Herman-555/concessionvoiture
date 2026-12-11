<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Détail de la commande</title>    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<?php require __DIR__ . '/_nav.php'; ?>

    <main class="container app-main">
<h1>Commande #<?= (int) $commande['id'] ?></h1>
<p>Date : <?= htmlspecialchars((string) $commande['date_commande'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — Statut : <strong><?= htmlspecialchars((string) $commande['statut'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
<?php if (!empty($commande['lignes'])): ?>
<div class="table-wrap">
<table border="1" cellpadding="6">
    <thead><tr><th>Voiture</th><th>Couleur</th><th>Quantité</th><th>Prix unitaire</th></tr></thead>
    <tbody>
    <?php foreach ($commande['lignes'] as $ligne): ?>
        <tr>
            <td>#<?= (int) $ligne['voiture_id'] ?></td>
            <td><?= htmlspecialchars((string) $ligne['couleur'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><?= (int) $ligne['quantite'] ?></td>
            <td><?= number_format((float) $ligne['prix_unitaire'], 2, ',', ' ') ?> €</td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php else: ?><p>Cette commande ne contient aucune ligne.</p><?php endif; ?>
<p><a href="/mes-commandes">Retour à mes commandes</a></p>
    </main>
</body>
</html>
