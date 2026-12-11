<?php
$role = (string) ($currentUser['role'] ?? '');
$peutModifierVoiture = in_array($role, ['gestionnaire', 'directeur'], true);
$peutVoirHistorique = in_array($role, ['responsable financier', 'gestionnaire', 'directeur'], true);
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Détail voiture</title>    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/_nav.php'; ?>
    
    <main class="container app-main">
<h1>Voiture #<?= (int) $voiture['id'] ?></h1>
    <?php require __DIR__ . '/_notification.php'; ?>
    <p>
        <a href="/voitures">← Retour vers la liste</a>
        <?php if ($peutModifierVoiture): ?>
            | <a href="/voitures/<?= (int) $voiture['id'] ?>/edit">Modifier</a>
        <?php endif; ?>
        <?php if ($peutVoirHistorique): ?>
            | <a href="/historique">Historique global des actions</a>
        <?php endif; ?>
    </p>
    <?php if ($peutModifierVoiture): ?>
        <form method="post" action="/voitures/<?= (int) $voiture['id'] ?>/supprimer"
              onsubmit="return confirm('Déplacer cette voiture dans la corbeille ?')">
            <button type="submit">Supprimer</button>
        </form>
    <?php endif; ?>

    <h2>Informations principales</h2>
    <dl>
        <dt>État</dt><dd><?= htmlspecialchars($voiture['etat']) ?></dd>
        <dt>Couleur</dt><dd><?= htmlspecialchars($voiture['couleur']) ?></dd>
        <dt>Prix</dt><dd><?= htmlspecialchars((string) $voiture['prix']) ?></dd>
        <dt>Stock</dt><dd><?= (int) $voiture['stock'] ?></dd>
        <dt>Kilométrage</dt><dd><?= (int) $voiture['kilometrage'] ?></dd>
    </dl>

    <section aria-labelledby="historique-stock-titre">
        <h2 id="historique-stock-titre">Évolution du stock</h2>
        <?php if ($voiture['historique_stock'] === []): ?>
            <p>Aucun mouvement de stock enregistré.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Mouvement</th><th>Motif</th><th>Stock après mouvement</th></tr></thead>
                    <tbody>
                        <?php foreach ($voiture['historique_stock'] as $mouvement): ?>
                            <tr>
                                <td><?= htmlspecialchars((string) $mouvement['created_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= ((int) $mouvement['variation'] > 0 ? '+' : '') . (int) $mouvement['variation'] ?></td>
                                <td><?= htmlspecialchars((string) $mouvement['motif'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td><?= (int) $mouvement['stock_apres'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <h2>Données liées</h2>
    <dl>
        <dt>Modèle</dt><dd><?= htmlspecialchars($voiture['modele_nom']) ?></dd>
        <dt>Année de sortie</dt><dd><?= (int) $voiture['annee_sortie'] ?></dd>
        <dt>Marque</dt><dd><?= htmlspecialchars($voiture['marque_nom']) ?></dd>
        <dt>Catégorie</dt><dd><?= htmlspecialchars($voiture['categorie_nom']) ?></dd>
    </dl>

    <h2>Spécifications moteur</h2>
    <dl>
        <dt>Carburant</dt><dd><?= htmlspecialchars((string) ($voiture['carburant'] ?? 'Non renseigné')) ?></dd>
        <dt>Cylindrée</dt><dd><?= htmlspecialchars((string) ($voiture['cylindree'] ?? 'Non renseignée')) ?></dd>
        <dt>Puissance</dt><dd><?= htmlspecialchars((string) ($voiture['puissance_ch'] ?? 'Non renseignée')) ?> ch</dd>
        <dt>Cylindres</dt><dd><?= htmlspecialchars((string) ($voiture['nombre_cylindres'] ?? 'Non renseigné')) ?></dd>
        <dt>Transmission</dt><dd><?= htmlspecialchars((string) ($voiture['transmission'] ?? 'Non renseignée')) ?></dd>
    </dl>

    <h2>Historique des prix</h2>
    <?php if (!$voiture['historique_prix']): ?>
        <p>Aucun historique de prix disponible.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($voiture['historique_prix'] as $evenement): ?>
                <li><?= htmlspecialchars((string) $evenement['prix']) ?> (enregistré le <?= htmlspecialchars((string) $evenement['createdAt']) ?>)</li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($peutVoirHistorique): ?>
        <h2>Journal des actions</h2>
        <?php
        $libellesActions = [
            'creation' => 'Création',
            'modification' => 'Modification',
            'suppression_logique' => 'Mise à la corbeille',
            'restauration' => 'Restauration',
            'suppression_definitive' => 'Suppression définitive',
        ];
        ?>
        <?php if (!$journal): ?>
            <p>Aucune action enregistrée.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($journal as $action): ?>
                    <li>
                        <strong><?= htmlspecialchars($libellesActions[$action['action']] ?? $action['action']) ?></strong> :
                        <?= htmlspecialchars($action['details']) ?>
                        <?php if (!empty($action['auteur'])): ?>
                            — par <?= htmlspecialchars((string) $action['auteur']) ?>
                        <?php endif; ?>
                        (<?= htmlspecialchars($action['cree_le']) ?>)
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
    </main>
</body>
</html>
