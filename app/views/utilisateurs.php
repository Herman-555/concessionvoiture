<?php
$queryBase = static function (array $extra = []) use ($limit, $tri, $ordre, $filtres): string {
    $params = array_merge([
        'limit' => $limit,
        'tri' => $tri,
        'ordre' => $ordre,
        'recherche' => $filtres['recherche'] ?? '',
        'role_id' => $filtres['role_id'] ?? '',
    ], $extra);
    return '/utilisateurs?' . http_build_query(array_filter($params, static fn ($v) => $v !== '' && $v !== null));
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des utilisateurs</title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/_nav.php'; ?>
    
    <main class="container app-main">
<h1>Liste des utilisateurs</h1>
    <?php require __DIR__ . '/_notification.php'; ?>
    <p><a href="/corbeille/membres">Corbeille des membres</a></p>

    <form id="filtres-utilisateurs" method="get" action="/utilisateurs">
        <input type="hidden" name="tri" value="<?= htmlspecialchars($tri) ?>">
        <input type="hidden" name="ordre" value="<?= htmlspecialchars($ordre) ?>">
        <input type="hidden" name="limit" value="<?= (int) $limit ?>">
        <input name="recherche" placeholder="Rechercher..." value="<?= htmlspecialchars((string) $filtres['recherche']) ?>">
        <select name="role_id">
            <option value="">Tous les rôles</option>
            <?php foreach ($roles as $roleOption): ?>
                <option value="<?= (int) $roleOption['id'] ?>" <?= (string) $filtres['role_id'] === (string) $roleOption['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars((string) $roleOption['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit">Filtrer</button></noscript>
    </form>
    <p id="chargement-recherche" role="status" aria-live="polite" hidden>Recherche en cours…</p>
    <p id="erreur-recherche" role="alert" hidden>Erreur : la recherche a échoué. Réessayez.</p>

    <div class="table-wrap">
<table>
        <thead>
            <tr>
                <th>ID<a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'id', 'ordre' => 'ASC'])) ?>">↑</a><a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'id', 'ordre' => 'DESC'])) ?>">↓</a></th>
                <th>Nom<a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'nom', 'ordre' => 'ASC'])) ?>">↑</a><a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'nom', 'ordre' => 'DESC'])) ?>">↓</a></th>
                <th>E-mail<a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'email', 'ordre' => 'ASC'])) ?>">↑</a><a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'email', 'ordre' => 'DESC'])) ?>">↓</a></th>
                <th>Téléphone<a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'telephone', 'ordre' => 'ASC'])) ?>">↑</a><a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'telephone', 'ordre' => 'DESC'])) ?>">↓</a></th>
                <th>Rôle<a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'role', 'ordre' => 'ASC'])) ?>">↑</a><a href="<?= htmlspecialchars($queryBase(['page' => $page, 'tri' => 'role', 'ordre' => 'DESC'])) ?>">↓</a></th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$utilisateurs): ?>
                <tr><td colspan="6" role="status">Aucun utilisateur trouvé.</td></tr>
            <?php endif; ?>
            <?php foreach ($utilisateurs as $u): ?>
                <tr>
                    <td><a href="/utilisateurs/<?= (int) $u['id'] ?>"><?= (int) $u['id'] ?></a></td>
                    <td><?= htmlspecialchars((string) $u['nom']) ?></td>
                    <td><?= htmlspecialchars((string) $u['email']) ?></td>
                    <td><?= htmlspecialchars((string) $u['telephone']) ?></td>
                    <td><?= htmlspecialchars((string) $u['role']) ?></td>
                    <td>
                        <a href="/utilisateurs/<?= (int) $u['id'] ?>">Détail</a> |
                        <a href="/utilisateurs/<?= (int) $u['id'] ?>/edit">Modifier</a>
                        <?php if ((int) $u['id'] !== (int) $currentUser['id'] && $u['role'] === 'membre'): ?>
                            | <form method="post"
                                    action="/utilisateurs/<?= (int) $u['id'] ?>/supprimer"
                                    style="display:inline"
                                    onsubmit="return confirm('Placer ce membre et ses commandes dans la corbeille ?')">
                                <button type="submit">Placer dans la corbeille</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

    <div class="pagination">
        <p>Page <?= (int) $page ?> sur <?= (int) $nombrespages ?></p>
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
        document.querySelector('#filtres-utilisateurs').addEventListener('submit', event => event.preventDefault());
        document.querySelector('#filtres-utilisateurs').addEventListener('input', function () {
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
                fetch('/utilisateurs?' + params, { signal: limite.signal })
                    .then(r => r.json())
                    .then(data => {
                        if (data.ok === false) {
                            throw new Error('Échec de la recherche');
                        }
                        const url = '/utilisateurs?' + new URLSearchParams(new FormData(document.querySelector('#filtres-utilisateurs')));
                        history.replaceState({}, '', url);
                        location.reload();
                    })
                    .catch(() => {
                        erreur.hidden = false;
                    })
                    .finally(() => {
                        clearTimeout(delaiMax);
                        chargement.hidden = true;
                    });
            }, 600);
        });
    </script>
    </main>
</body>
</html>
