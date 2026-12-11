<?php
$role = (string) ($currentUser['role'] ?? '');
$peutModifierVoiture = in_array($role, ['gestionnaire', 'directeur'], true);
$peutVoirHistorique = in_array($role, ['responsable financier', 'gestionnaire', 'directeur'], true);

$queryBase = static function (array $extra = []) use ($limit, $tri, $ordre, $filtres): string {
    $params = array_merge([
        'limit' => $limit,
        'tri' => $tri,
        'ordre' => $ordre,
        'recherche' => $filtres['recherche'] ?? '',
        'modele_id' => $filtres['modele_id'] ?? '',
        'etat' => $filtres['etat'] ?? '',
        'stock_bas' => $filtres['stock_bas'] ?? '',
    ], $extra);
    return '/voitures?' . http_build_query(array_filter($params, static fn ($v) => $v !== '' && $v !== null));
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des voitures</title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/_nav.php'; ?>
    
    <main class="container app-main">
<h1>Liste des voitures</h1>
    <?php require __DIR__ . '/_notification.php'; ?>
    <?php if ($peutModifierVoiture || $peutVoirHistorique): ?>
        <p>
            <?php if ($peutModifierVoiture): ?>
                <a href="/voitures/create">Créer une voiture</a>
                | <a href="/corbeille">Ouvrir la corbeille</a>
            <?php endif; ?>
            <?php if ($peutVoirHistorique): ?>
                <?= $peutModifierVoiture ? ' | ' : '' ?><a href="/historique">Historique des actions</a>
            <?php endif; ?>
        </p>
    <?php endif; ?>
    <form id="filtres" method="get" action="/voitures">
        <input type="hidden" name="tri" value="<?= htmlspecialchars($tri) ?>">
        <input type="hidden" name="ordre" value="<?= htmlspecialchars($ordre) ?>">
        <input type="hidden" name="limit" value="<?= (int) $limit ?>">
        <?php if (($filtres['stock_bas'] ?? '') === '1'): ?><input type="hidden" name="stock_bas" value="1"><?php endif; ?>
        <input name="recherche" placeholder="Rechercher..." value="<?= htmlspecialchars($filtres['recherche']) ?>">
        <select name="modele_id"><option value="">Tous les modèles</option><?php foreach ($modeles as $modele): ?><option value="<?= (int) $modele['id'] ?>" <?= (string) $filtres['modele_id'] === (string) $modele['id'] ? 'selected' : '' ?>><?= htmlspecialchars($modele['nom']) ?></option><?php endforeach; ?></select>
        <select name="etat"><option value="">Tous les états</option><option value="neuf" <?= $filtres['etat'] === 'neuf' ? 'selected' : '' ?>>Neuf</option><option value="occasion" <?= $filtres['etat'] === 'occasion' ? 'selected' : '' ?>>Occasion</option></select>
        <noscript><button type="submit">Filtrer</button></noscript>
    </form>
    <?php if (($filtres['stock_bas'] ?? '') === '1'): ?><p class="filter-context">Filtre actif : stock bas (<?= \App\Model\Voiture::SEUIL_STOCK_BAS ?> voitures ou moins). <a href="/voitures">Effacer le filtre</a></p><?php endif; ?>
    <p id="chargement-recherche" role="status" aria-live="polite" hidden>Recherche en cours…</p>
    <p id="erreur-recherche" role="alert" hidden>Erreur : la recherche a échoué. Réessayez.</p>
    <div class="table-wrap">
<table>
        <thead>
            <tr>
                <th>ID<a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'id', 'ordre' => 'ASC'])) ?>">↑</a><a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'id', 'ordre' => 'DESC'])) ?>">↓</a></th>
                <th>Modèle<a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'modele_nom', 'ordre' => 'ASC'])) ?>">↑</a><a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'modele_nom', 'ordre' => 'DESC'])) ?>">↓</a></th>
                <th>Marque<a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'marque_nom', 'ordre' => 'ASC'])) ?>">↑</a><a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'marque_nom', 'ordre' => 'DESC'])) ?>">↓</a></th>
                <th>Catégorie<a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'categorie_nom', 'ordre' => 'ASC'])) ?>">↑</a><a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'categorie_nom', 'ordre' => 'DESC'])) ?>">↓</a></th>
                <th>Couleur<a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'couleur', 'ordre' => 'ASC'])) ?>">↑</a><a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'couleur', 'ordre' => 'DESC'])) ?>">↓</a></th>
                <th>Prix<a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'prix', 'ordre' => 'ASC'])) ?>">↑</a><a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'prix', 'ordre' => 'DESC'])) ?>">↓</a></th>
                <th>Stock<a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'stock', 'ordre' => 'ASC'])) ?>">↑</a><a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'stock', 'ordre' => 'DESC'])) ?>">↓</a></th>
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
                        <a href="/voitures/<?= (int) $voiture['voiture_id'] ?>">Détail</a>
                        <?php if ($peutModifierVoiture): ?>
                            | <a href="/voitures/<?= (int) $voiture['voiture_id'] ?>/edit">Modifier</a>
                            | <form method="post"
                                    action="/voitures/<?= (int) $voiture['voiture_id'] ?>/supprimer"
                                    style="display:inline"
                                    onsubmit="return confirm('Déplacer cette voiture dans la corbeille ?')">
                                <button type="submit">Supprimer</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
    <div class="pagination">
        <p>Page <?= $page ?> sur <?= $nombrespages ?></p>
        <nav aria-label="Pagination">
    <?php if ($page > 1): ?>
        <a href="<?= htmlspecialchars($queryBase(['page' => $page - 1])) ?>">Précédent</a>
    <?php endif; ?>
    <?php if ($page < $nombrespages): ?>
        <a href="<?= htmlspecialchars($queryBase(['page' => $page + 1])) ?>">Suivant</a>
    <?php endif; ?>
    <?php for ($i = 1; $i <= $nombrespages; $i++): ?>
        <?php if ($i == 1 || $i == $nombrespages || ($i >= $page - 2 && $i <= $page + 2)): ?>
            <?php if ($i === $page): ?>
                <span aria-current="page"><?= $i ?></span>
            <?php else: ?>
                <a href="<?= htmlspecialchars($queryBase(['page' => $i])) ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endif; ?>
    <?php endfor; ?>
        </nav>
    </div>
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
    </main>
</body>
</html>
