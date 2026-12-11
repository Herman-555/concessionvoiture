<?php
$urlPage = static function (int $numero) use ($filtres): string {
    $parametres = array_filter([
        'page' => $numero,
        'action_id' => $filtres['action_id'],
        'user_id' => $filtres['user_id'],
        'date_debut' => $filtres['date_debut'],
        'date_fin' => $filtres['date_fin'],
    ], static fn ($valeur): bool => $valeur !== '' && $valeur !== null);
    return '/admin/journal?' . http_build_query($parametres);
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal d’audit</title>
</head>
<body>
    <?php require __DIR__ . '/_nav.php'; ?>
    <main>
        <h1>Journal d’audit</h1>
        <p>Consultez les événements enregistrés dans l’application.</p>

        <?php if ($erreurFiltre !== ''): ?>
            <p role="alert"><?= htmlspecialchars($erreurFiltre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="get" action="/admin/journal">
            <label for="action_id">Action</label>
            <select id="action_id" name="action_id">
                <option value="">Toutes les actions</option>
                <?php foreach ($actions as $action): ?>
                    <option value="<?= (int) $action['id'] ?>" <?= (string) $filtres['action_id'] === (string) $action['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string) $action['nom_action'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="user_id">Utilisateur</label>
            <select id="user_id" name="user_id">
                <option value="">Tous les utilisateurs</option>
                <?php foreach ($utilisateurs as $utilisateur): ?>
                    <option value="<?= (int) $utilisateur['id'] ?>" <?= (string) $filtres['user_id'] === (string) $utilisateur['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string) $utilisateur['nom'] . ' — ' . (string) $utilisateur['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="date_debut">Du</label>
            <input type="date" id="date_debut" name="date_debut" value="<?= htmlspecialchars($filtres['date_debut'], ENT_QUOTES) ?>">
            <label for="date_fin">Au</label>
            <input type="date" id="date_fin" name="date_fin" value="<?= htmlspecialchars($filtres['date_fin'], ENT_QUOTES) ?>">
            <button type="submit">Filtrer</button>
            <a href="/admin/journal">Effacer les filtres</a>
        </form>

        <?php if ($lignes === []): ?>
            <p role="status">Aucune entrée ne correspond à ces filtres.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Date et heure</th>
                        <th>Action</th>
                        <th>Utilisateur</th>
                        <th>Détails</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lignes as $ligne): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $ligne['created_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $ligne['nom_action'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td>
                                <?php if ($ligne['id_user'] === null): ?>
                                    Non associé ou compte supprimé
                                <?php else: ?>
                                    <?= htmlspecialchars((string) ($ligne['utilisateur_nom'] ?? 'Utilisateur'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    (<?= htmlspecialchars((string) ($ligne['utilisateur_email'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars((string) $ligne['description_log'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <nav aria-label="Pagination du journal">
                <p>Page <?= (int) $page ?> sur <?= (int) $nombrePages ?></p>
                <?php if ($page > 1): ?>
                    <a href="<?= htmlspecialchars($urlPage($page - 1), ENT_QUOTES) ?>">Précédent</a>
                <?php endif; ?>
                <?php if ($page < $nombrePages): ?>
                    <a href="<?= htmlspecialchars($urlPage($page + 1), ENT_QUOTES) ?>">Suivant</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </main>
</body>
</html>
