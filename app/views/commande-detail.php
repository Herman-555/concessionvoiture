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
<p><a href="<?= htmlspecialchars($retourListe, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Retour aux commandes</a></p>
<section aria-labelledby="titre-historique-statut">
    <h2 id="titre-historique-statut">Historique des statuts</h2>
    <?php if (empty($commande['historique'])): ?>
        <p>Aucun changement de statut enregistré.</p>
    <?php else: ?>
        <?php $libellesStatuts = ['draft' => 'En attente', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée']; ?>
        <ol>
            <?php foreach ($commande['historique'] as $evenement): ?>
                <li>
                    <time datetime="<?= htmlspecialchars((string) $evenement['created_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <?= htmlspecialchars((string) $evenement['created_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </time>
                    — <?= htmlspecialchars($libellesStatuts[$evenement['statut_precedent']] ?? (string) $evenement['statut_precedent'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    → <?= htmlspecialchars($libellesStatuts[$evenement['statut_nouveau']] ?? (string) $evenement['statut_nouveau'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    (par <?= htmlspecialchars((string) ($evenement['auteur_nom'] ?? 'Utilisateur supprimé'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>
<p><a href="/mes-commandes">Retour à mes commandes</a></p>
    </main>
</body>
</html>
