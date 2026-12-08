<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Gestion des commandes</title></head><body>
<?php require __DIR__ . '/_nav.php'; ?>
<?php require __DIR__ . '/_notification.php'; ?>
<h1>Toutes les commandes</h1>
<?php if (empty($commandes)): ?><p>Aucune commande.</p><?php else: ?>
<table border="1" cellpadding="6"><thead><tr><th>#</th><th>Client</th><th>Date</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($commandes as $commande): ?><tr>
<td><?= (int) $commande['id'] ?></td>
<td><?= htmlspecialchars((string) $commande['client_nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> (<?= htmlspecialchars((string) $commande['client_email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)</td>
<td><?= htmlspecialchars((string) $commande['date_commande'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
<td><?= htmlspecialchars((string) $commande['statut'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
<td><?php if ($commande['statut'] === 'draft'): ?><form method="post" action="/gestion-commandes/<?= (int) $commande['id'] ?>/valider" style="display:inline"><button>Valider</button></form> <form method="post" action="/gestion-commandes/<?= (int) $commande['id'] ?>/annuler" style="display:inline"><button>Annuler</button></form><?php else: ?>-<?php endif; ?></td>
</tr><?php endforeach; ?></tbody></table>
<?php endif; ?></body></html>
