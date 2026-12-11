<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mes commandes</title>    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<?php require __DIR__ . '/_nav.php'; ?>

    <main class="container app-main">
<?php require __DIR__ . '/_notification.php'; ?>
<h1>Mes commandes</h1>
<form id="filtres" method="get"><input name="recherche" placeholder="Rechercher..." value="<?= htmlspecialchars($filtres['recherche']) ?>"><select name="statut"><option value="">Tous les statuts</option><?php foreach (['draft','validated','cancelled'] as $s): ?><option value="<?= $s ?>" <?= $filtres['statut'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select><input type="date" name="date_min" value="<?= htmlspecialchars($filtres['date_min']) ?>"><input type="date" name="date_max" value="<?= htmlspecialchars($filtres['date_max']) ?>"><select name="categorie_id"><option value="">Toutes les catégories</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $filtres['categorie_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option><?php endforeach; ?></select><input type="hidden" name="tri" value="<?= htmlspecialchars($tri) ?>"><input type="hidden" name="ordre" value="<?= htmlspecialchars($ordre) ?>"><noscript><button>Filtrer</button></noscript></form>
<p><a href="/create-commande">Créer une commande</a></p>

<?php if (empty($commandes)): ?>
    <p><?= array_filter($filtres) ? 'Aucune commande ne correspond à vos critères.' : "Vous n'avez encore aucune commande." ?></p>
<?php else: ?>
    <div class="table-wrap">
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
</div>
<?php endif; ?>
    </main>
</body>
</html><script>let timer;document.querySelector('#filtres').addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(()=>{const p=new URLSearchParams(new FormData(this));history.replaceState({},'',location.pathname+'?'+p);location.reload()},600)});</script>
