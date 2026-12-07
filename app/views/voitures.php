<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des voitures</title>
</head>
<body>
    <h1>Liste des voitures</h1>
    <?php require __DIR__ . '/_notification.php'; ?>
    <p>
        <a href="/voitures/create">Créer une voiture</a> |
        <a href="/corbeille">Ouvrir la corbeille</a> |
        <a href="/historique">Historique des actions</a>
    </p>
    <form id="filtres" method="get">
        <input name="recherche" placeholder="Rechercher..." value="<?= htmlspecialchars($filtres['recherche']) ?>">
        <select name="modele_id"><option value="">Tous les modèles</option><?php foreach ($modeles as $modele): ?><option value="<?= (int) $modele['id'] ?>" <?= (string) $filtres['modele_id'] === (string) $modele['id'] ? 'selected' : '' ?>><?= htmlspecialchars($modele['nom']) ?></option><?php endforeach; ?></select>
        <select name="etat"><option value="">Tous les états</option><option value="neuf" <?= $filtres['etat'] === 'neuf' ? 'selected' : '' ?>>Neuf</option><option value="occasion" <?= $filtres['etat'] === 'occasion' ? 'selected' : '' ?>>Occasion</option></select>
    </form>
    <p id="chargement-recherche" role="status" aria-live="polite" hidden>Recherche en cours…</p>
    <p id="erreur-recherche" role="alert" hidden>Erreur : la recherche a échoué. Réessayez.</p>
    <table>
        <thead>
            <tr>
                <th>ID<a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=id&ordre=ASC&table=voiture">↑</a><a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=id&ordre=DESC&table=voiture">↓</a></th>
                <th>Modèle<a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=modele_nom&ordre=ASC&table=modele">↑</a><a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=modele_nom&ordre=DESC&table=modele">↓</a></th>
                <th>Marque<a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=marque_nom&ordre=ASC&table=marque">↑</a><a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=marque_nom&ordre=DESC&table=marque">↓</a></th>
                <th>Catégorie<a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=categorie_nom&ordre=ASC&table=categorie">↑</a><a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=categorie_nom&ordre=DESC&table=categorie">↓</a></th>
                <th>Couleur<a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=couleur&ordre=ASC&table=voiture">↑</a><a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=couleur&ordre=DESC&table=voiture">↓</a></th>
                <th>Prix<a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=prix&ordre=ASC&table=voiture">↑</a><a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=prix&ordre=DESC&table=voiture">↓</a></th>
                <th>Stock<a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=stock&ordre=ASC&table=voiture">↑</a><a href="/voitures?page=<?= $page ?>&limit=<?= $limit ?>&tri=stock&ordre=DESC&table=voiture">↓</a></th>
                <th>État</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$voitures): ?><tr><td colspan="9" role="status">Aucune voiture trouvée.</td></tr><?php endif; ?>
            <?php foreach ($voitures as $voiture): ?>
                <tr>
                    <td><a href="/voitures/<?= (int) $voiture['voiture_id'] ?>"><?= htmlspecialchars((string) $voiture['voiture_id']) ?></a></td>
                    <td><?= htmlspecialchars($voiture['modele_nom']) ?></td>
                    <td><?= htmlspecialchars($voiture['marque_nom']) ?></td>
                    <td><?= htmlspecialchars($voiture['categorie_nom']) ?></td>
                    <td><?= htmlspecialchars($voiture['couleur']) ?></td>
                    <td><?= htmlspecialchars((string) $voiture['prix']) ?></td>
                    <td><?= (int) $voiture['stock'] ?></td>
                    <td><?= htmlspecialchars($voiture['etat']) ?></td>
                    <td>
                        <a href="/voitures/<?= (int) $voiture['voiture_id'] ?>">Détail</a> |
                        <a href="/voitures/<?= (int) $voiture['voiture_id'] ?>/edit">Modifier</a> |
                        <form method="post"
                              action="/voitures/<?= (int) $voiture['voiture_id'] ?>/supprimer"
                              style="display:inline"
                              onsubmit="return confirm('Déplacer cette voiture dans la corbeille ?')">
                            <button type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p>Page <?= $page ?> sur <?= $nombrespages ?></p>
    <?php if ($page > 1): ?>
        <a href="/voitures?page=<?= $page - 1 ?>&limit=<?= $limit ?>">Précédent</a>
    <?php endif; ?>
    <?php if ($page < $nombrespages): ?>
        <a href="/voitures?page=<?= $page + 1 ?>&limit=<?= $limit ?>">Suivant</a>
    <?php endif; ?>
    <?php for ($i = 1; $i <= $nombrespages; $i++): ?>
        <?php if ($i == 1 || $i == $nombrespages || ($i >= $page - 2 && $i <= $page + 2)): ?>
            <a href="/voitures?page=<?= $i ?>&limit=<?= $limit ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    <script>
        let delai;
        document.querySelector('#filtres').addEventListener('submit', event => event.preventDefault());
        document.querySelector('#filtres').addEventListener('input', function () {
            clearTimeout(delai);
            delai = setTimeout(() => {
                const params = new URLSearchParams(new FormData(this));
                params.set('ajax', '1');
                const chargement = document.querySelector('#chargement-recherche');
                const erreur = document.querySelector('#erreur-recherche');
                const limite = new AbortController();
                const delaiMax = setTimeout(() => limite.abort(), 10000);
                chargement.hidden = false;
                erreur.hidden = true;
                fetch('/voitures?' + params, { signal: limite.signal })
                    .then(r => r.json())
                    .then(data => {
                    if (data.ok === false) {
                        throw new Error('Échec de la recherche');
                    }
                    const url = '/voitures?' + new URLSearchParams(new FormData(document.querySelector('#filtres')));
                    history.replaceState({}, '', url);
                    location.reload();
                }).catch(() => {
                    erreur.hidden = false;
                }).finally(() => {
                    clearTimeout(delaiMax);
                    chargement.hidden = true;
                });
            }, 600);
        });
    </script>
</body>
</html>
