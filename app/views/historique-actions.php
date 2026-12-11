<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Historique des actions</title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/_nav.php'; ?>
    
    <main class="container app-main">
<h1>Historique des actions sur les voitures</h1>
    <?php require __DIR__ . '/_notification.php'; ?>
    <p>
        <a href="/voitures">Liste des voitures</a>
        <?php if (in_array((string) ($currentUser['role'] ?? ''), ['gestionnaire', 'directeur'], true)): ?>
            | <a href="/corbeille">Ouvrir la corbeille</a>
        <?php endif; ?>
    </p>

    <?php
    $libellesActions = [
        'creation' => 'Création',
        'modification' => 'Modification',
        'suppression_logique' => 'Mise à la corbeille',
        'restauration' => 'Restauration',
        'suppression_definitive' => 'Suppression définitive',
    ];
    ?>

    <form method="get" action="/historique">
        <label for="action">Filtrer par action :</label>
        <select id="action" name="action" onchange="this.form.submit()">
            <option value="">Toutes les actions</option>
            <?php foreach ($libellesActions as $cle => $libelle): ?>
                <option value="<?= htmlspecialchars($cle) ?>" <?= $action === $cle ? 'selected' : '' ?>>
                    <?= htmlspecialchars($libelle) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit">Filtrer</button></noscript>
    </form>

    <?php if (!$actions): ?>
        <p role="status">Aucune action enregistrée.</p>
    <?php else: ?>
        <div class="table-wrap">
<table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Voiture</th>
                    <th>Action</th>
                    <th>Détails</th>
                    <th>Auteur</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($actions as $ligne): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $ligne['cree_le']) ?></td>
                        <td>
                            <?php if ($ligne['voiture_existe'] !== null && $ligne['supprime_le'] === null): ?>
                                <a href="/voitures/<?= (int) $ligne['voiture_id'] ?>">
                                    #<?= (int) $ligne['voiture_id'] ?> —
                                    <?= htmlspecialchars((string) $ligne['marque_nom']) ?>
                                    <?= htmlspecialchars((string) $ligne['modele_nom']) ?>
                                    (<?= htmlspecialchars((string) $ligne['couleur']) ?>)
                                </a>
                            <?php elseif ($ligne['voiture_existe'] !== null): ?>
                                #<?= (int) $ligne['voiture_id'] ?> —
                                <?= htmlspecialchars((string) $ligne['marque_nom']) ?>
                                <?= htmlspecialchars((string) $ligne['modele_nom']) ?>
                                (dans la corbeille)
                            <?php else: ?>
                                #<?= (int) $ligne['voiture_id'] ?> (supprimée définitivement)
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($libellesActions[$ligne['action']] ?? $ligne['action']) ?></td>
                        <td><?= htmlspecialchars((string) $ligne['details']) ?></td>
                        <td><?= htmlspecialchars((string) ($ligne['auteur'] ?? 'Non connecté')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
</div>

        <div class="pagination">
        <p>Page <?= (int) $page ?> sur <?= (int) $nombrePages ?></p>
        <nav aria-label="Pagination">
        <?php $filtreQuery = $action !== '' ? '&action=' . rawurlencode($action) : ''; ?>
        <?php if ($page > 1): ?>
            <a href="/historique?page=<?= (int) $page - 1 ?><?= $filtreQuery ?>">Précédent</a>
        <?php endif; ?>
        <?php if ($page < $nombrePages): ?>
            <a href="/historique?page=<?= (int) $page + 1 ?><?= $filtreQuery ?>">Suivant</a>
                </nav>
    </div>
    <?php endif; ?>
    <?php endif; ?>
    </main>
</body>
</html>
