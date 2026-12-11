<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Gestion des commandes</title>    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head><body>
<?php require __DIR__ . '/_nav.php'; ?>
<?php $lectureSeuleFinance = ($currentUser['role'] ?? '') === 'responsable financier'; $queryRetard = ($filtres['retard'] ?? '') === '1' ? '&amp;retard=1' : ''; ?>

    <main class="container app-main">
<?php require __DIR__ . '/_notification.php'; ?>
<h1><?= $lectureSeuleFinance ? 'Commandes en retard' : 'Toutes les commandes' ?></h1>
<form id="filtres" method="get"><input name="recherche" placeholder="Rechercher..." value="<?= htmlspecialchars($filtres['recherche']) ?>"><select name="statut"><option value="">Tous les statuts</option><?php foreach (['draft','validated','delivered','cancelled'] as $s): ?><option value="<?= $s ?>" <?= $filtres['statut'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select><input type="date" name="date_min" value="<?= htmlspecialchars($filtres['date_min']) ?>"><input type="date" name="date_max" value="<?= htmlspecialchars($filtres['date_max']) ?>"><select name="categorie_id"><option value="">Toutes les catégories</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $filtres['categorie_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option><?php endforeach; ?></select><input type="hidden" name="tri" value="<?= htmlspecialchars($tri) ?>"><input type="hidden" name="ordre" value="<?= htmlspecialchars($ordre) ?>"><?php if (($filtres['retard'] ?? '') === '1'): ?><input type="hidden" name="retard" value="1"><?php endif; ?><noscript><button>Filtrer</button></noscript></form>
<?php if (($filtres['retard'] ?? '') === '1'): ?><p class="filter-context">Filtre actif : commandes non annulées et non livrées dont la date limite est dépassée. <?php if ($lectureSeuleFinance): ?><a href="/tableau-de-bord">Retour au tableau de bord</a><?php else: ?><a href="/gestion-commandes">Effacer le filtre</a><?php endif; ?></p><?php endif; ?>
<?php if (empty($commandes)): ?><p><?= array_filter($filtres) ? 'Aucune commande ne correspond à vos critères.' : 'Aucune commande.' ?></p><?php else: ?>
<?php $ordreSuivant = $ordre === 'ASC' ? 'DESC' : 'ASC'; ?>
<div class="table-wrap">
<table border="1" cellpadding="6"><thead><tr>
<th><a href="/gestion-commandes?tri=id&amp;ordre=<?= $tri === 'id' ? $ordreSuivant : 'ASC' ?><?= $queryRetard ?>">#</a></th>
<th><a href="/gestion-commandes?tri=client&amp;ordre=<?= $tri === 'client' ? $ordreSuivant : 'ASC' ?><?= $queryRetard ?>">Client</a></th>
<th><a href="/gestion-commandes?tri=date_commande&amp;ordre=<?= $tri === 'date_commande' ? $ordreSuivant : 'ASC' ?><?= $queryRetard ?>">Date</a></th>
<th><a href="/gestion-commandes?tri=statut&amp;ordre=<?= $tri === 'statut' ? $ordreSuivant : 'ASC' ?><?= $queryRetard ?>">Statut</a></th><th>Échéance</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($commandes as $commande): ?><tr>
<td><?php if (!$lectureSeuleFinance): ?><a href="/gestion-commandes/<?= (int) $commande['id'] ?>"><?= (int) $commande['id'] ?></a><?php else: ?><?= (int) $commande['id'] ?><?php endif; ?></td>
<td><?= htmlspecialchars((string) $commande['client_nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> (<?= htmlspecialchars((string) $commande['client_email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)</td>
<td><?= htmlspecialchars((string) $commande['date_commande'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
<td><?= htmlspecialchars((string) $commande['statut'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
<td><?= htmlspecialchars((string) ($commande['date_limite'] ?? '—'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
<td><?php if ($lectureSeuleFinance): ?>Consultation seule<?php else: ?><a href="/gestion-commandes/<?= (int) $commande['id'] ?>">Voir les d&eacute;tails</a> | <?php if ($commande['statut'] === 'draft'): ?><form method="post" action="/gestion-commandes/<?= (int) $commande['id'] ?>/valider" style="display:inline"><button>Valider</button></form> <form method="post" action="/gestion-commandes/<?= (int) $commande['id'] ?>/annuler" style="display:inline"><button>Annuler</button></form><?php elseif ($commande['statut'] === 'validated'): ?><form method="post" action="/gestion-commandes/<?= (int) $commande['id'] ?>/livrer" style="display:inline"><button>Livrer</button></form><?php else: ?>-<?php endif; ?><?php endif; ?></td>
</tr><?php endforeach; ?></tbody></table>
</div>
<?php endif; ?>
    </main>
<script>let timer;document.querySelector('#filtres').addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(()=>{const p=new URLSearchParams(new FormData(this));history.replaceState({},'',location.pathname+'?'+p);location.reload()},600)});</script>
</body></html>
