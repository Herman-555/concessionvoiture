<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tableau de bord</title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/_nav.php'; ?>
    <main class="container app-main">
        <h1>Tableau de bord</h1>

        <?php if ($erreurs !== []): ?>
            <ul role="alert">
                <?php foreach ($erreurs as $erreur): ?><li><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="get" action="/tableau-de-bord">
            <label for="date_debut">Date de début</label>
            <input id="date_debut" name="date_debut" type="date" value="<?= htmlspecialchars($dateDebut, ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="date_fin">Date de fin</label>
            <input id="date_fin" name="date_fin" type="date" value="<?= htmlspecialchars($dateFin, ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="groupement">Grouper par</label>
            <select id="groupement" name="groupement">
                <?php foreach (['jour' => 'Jour', 'semaine' => 'Semaine', 'mois' => 'Mois', 'annee' => 'Année'] as $valeur => $libelle): ?>
                    <option value="<?= $valeur ?>" <?= $groupement === $valeur ? 'selected' : '' ?>><?= $libelle ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Afficher</button>
        </form>

        <section aria-label="Indicateurs de la période">
            <h2>Indicateurs arrêtés au <?= htmlspecialchars($aujourdhui, ENT_QUOTES, 'UTF-8') ?></h2>
            <ul>
                <li>Commandes du jour : <strong><?= (int) $totaux['commandes_du_jour'] ?></strong></li>
                <li>Commandes en attente : <strong><?= (int) $totaux['commandes_en_attente'] ?></strong></li>
                <li>Chiffre d'affaires : <strong><?= number_format((float) $totaux['chiffre_affaires'], 2, ',', ' ') ?></strong></li>
            </ul>
        </section>

        <h2>Commandes par <?= htmlspecialchars($groupement, ENT_QUOTES, 'UTF-8') ?></h2>
        <?php if ($periodes === []): ?>
            <p>Aucune commande sur cette période.</p>
        <?php else: ?>
            <?php require __DIR__ . '/_tableau-de-bord-graphiques.php'; ?>
            <div class="table-wrap">
<table>
                <thead><tr><th>Période</th><th>Commandes</th><th>En attente</th><th>Chiffre d'affaires</th></tr></thead>
                <tbody>
                    <?php foreach ($periodes as $periode): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $periode['periode'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= (int) $periode['commandes_periode'] ?></td>
                            <td><?= (int) $periode['commandes_en_attente'] ?></td>
                            <td><?= number_format((float) $periode['chiffre_affaires'], 2, ',', ' ') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
</div>
        <?php endif; ?>
    </main>
</body>
</html>
