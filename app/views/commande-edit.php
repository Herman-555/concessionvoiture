<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><title>Modifier la commande</title>    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head><body>
<?php require __DIR__ . '/_nav.php'; ?>

    <main class="container app-main">
<h1>Modifier la commande #<?= (int) $commande['id'] ?></h1>
<form method="post" action="/mes-commandes/<?= (int) $commande['id'] ?>/modifier" onsubmit="this.querySelector('button[type=submit]').disabled=true">
<?php if (!empty($erreurs)): ?><p role="alert">Corrigez les champs indiqués.</p><?php endif; ?>
<label>Date de commande <input type="date" name="date_commande" value="<?= htmlspecialchars((string) $commande['date_commande'], ENT_QUOTES, 'UTF-8') ?>" required></label>
<div id="lignes-commande">
<?php foreach ($commande['lignes'] as $index => $ligne): ?>
<fieldset class="ligne-commande"><legend>Article <?= $index + 1 ?></legend>
<label>Voiture <select name="lignes_commandes[<?= $index ?>][voiture_id]" required>
<?php foreach ($voitures as $voiture): ?><option value="<?= (int) $voiture['id'] ?>" <?= (int) $voiture['id'] === (int) $ligne['voiture_id'] ? 'selected' : '' ?>>Voiture #<?= (int) $voiture['id'] ?> — <?= htmlspecialchars((string) $voiture['couleur'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><?php endforeach; ?>
</select></label>
<label>Quantité <input name="lignes_commandes[<?= $index ?>][quantite]" type="number" min="1" value="<?= (int) $ligne['quantite'] ?>" required></label>
<label>Prix unitaire <input name="lignes_commandes[<?= $index ?>][prix_unitaire]" type="number" min="0" step="0.01" value="<?= htmlspecialchars((string) $ligne['prix_unitaire'], ENT_QUOTES, 'UTF-8') ?>" required></label>
<?php if ($index > 0): ?><button type="button" onclick="this.parentElement.remove()">Supprimer cette ligne</button><?php endif; ?>
</fieldset>
<?php endforeach; ?>
</div>
<button type="button" id="ajouter-ligne">Ajouter une ligne</button>
<button type="submit">Enregistrer</button>
</form><p><a href="/mes-commandes">Annuler</a></p>
<script>
document.querySelector('#ajouter-ligne').addEventListener('click', () => {
 const c=document.querySelector('#lignes-commande'), i=c.querySelectorAll('.ligne-commande').length, l=c.querySelector('.ligne-commande').cloneNode(true);
 l.querySelector('legend').textContent=`Article ${i+1}`;
 l.querySelectorAll('[name]').forEach(e=>e.name=e.name.replace(/lignes_commandes\[\d+\]/,`lignes_commandes[${i}]`));
 l.querySelector('input[name$="[quantite]"]').value='1';
 const b=document.createElement('button'); b.type='button'; b.textContent='Supprimer cette ligne'; b.onclick=()=>l.remove(); l.appendChild(b); c.appendChild(l);
});
</script>
    </main>
</body></html>
