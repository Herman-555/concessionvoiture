<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Créer une commande</title>    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<?php require __DIR__ . '/_nav.php'; ?>

    <main class="container app-main">
<?php require __DIR__ . '/_notification.php'; ?>
<h1>Créer une commande</h1>
<p>Client : <strong><?= htmlspecialchars((string) ($currentUser['nom'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
<form method="post" action="/create-commande" onsubmit="this.querySelector('button[type=submit]').disabled=true">
    <?php if (!empty($erreurs)): ?><p role="alert">Corrigez les champs indiqués.</p><?php endif; ?>
    <div><label for="date_commande">Date de commande</label>
        <input id="date_commande" name="date_commande" type="date" value="<?= htmlspecialchars((string) ($valeurs['date_commande'] ?? date('Y-m-d')), ENT_QUOTES, 'UTF-8') ?>" required>
        <?php if (isset($erreurs['date_commande'])): ?><small role="alert"><?= htmlspecialchars($erreurs['date_commande']) ?></small><?php endif; ?>
    </div>
    <h2>Articles</h2>
    <?php if (!empty($voitures)): $voiture = $voitures[0]; ?>
        <div id="lignes-commande">
            <fieldset class="ligne-commande">
                <legend>Article 1</legend>
                <label>Voiture
                    <select name="lignes_commandes[0][voiture_id]" required>
                        <?php foreach ($voitures as $candidate): ?>
                            <option value="<?= (int) $candidate['id'] ?>">Voiture #<?= (int) $candidate['id'] ?> — <?= htmlspecialchars((string) $candidate['couleur'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — <?= number_format((float) $candidate['prix'], 2, ',', ' ') ?> €</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Quantité
                    <input name="lignes_commandes[0][quantite]" type="number" min="1" value="1" required>
                </label>
                <label>Prix unitaire
                    <input name="lignes_commandes[0][prix_unitaire]" type="number" min="0" step="0.01" value="<?= htmlspecialchars((string) $voiture['prix'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
            </fieldset>
        </div>
        <button type="button" id="ajouter-ligne">Ajouter une ligne</button>
        <button type="submit">Créer la commande</button>
    <?php else: ?>
        <p>Aucune voiture disponible pour le moment.</p>
    <?php endif; ?>
    <a href="/voitures">Annuler</a>
</form>
<?php if (!empty($voitures)): ?>
<script>
(() => {
    const container = document.querySelector('#lignes-commande');
    document.querySelector('#ajouter-ligne').addEventListener('click', () => {
        const index = container.querySelectorAll('.ligne-commande').length;
        const ligne = container.querySelector('.ligne-commande').cloneNode(true);
        ligne.querySelector('legend').textContent = `Article ${index + 1}`;
        ligne.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replace(/lignes_commandes\[\d+\]/, `lignes_commandes[${index}]`);
        });
        ligne.querySelector('input[name$="[quantite]"]').value = '1';
        const supprimer = document.createElement('button');
        supprimer.type = 'button';
        supprimer.textContent = 'Supprimer cette ligne';
        supprimer.addEventListener('click', () => ligne.remove());
        ligne.appendChild(supprimer);
        container.appendChild(ligne);
    });
})();
</script>
<?php endif; ?>
    </main>
</body>
</html>
