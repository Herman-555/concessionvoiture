<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Spécifications moteur</title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/_nav.php'; ?>
    
    <main class="container app-main">
<h1>Créer un modèle — étape 2 sur 2</h1>
    <?php require __DIR__ . '/_notification.php'; ?>
    <p>
        <?= htmlspecialchars($valeurs['nom']) ?>,
        année <?= htmlspecialchars($valeurs['annee_sortie']) ?>
    </p>

    <form method="post" action="/modeles/create/enregistrer"
          onsubmit="this.querySelectorAll('button').forEach(bouton => bouton.disabled = true); this.querySelector('[data-chargement]').hidden = false">
        <?php foreach (['nom', 'annee_sortie', 'marque_id', 'categorie_id'] as $champ): ?>
            <input
                type="hidden"
                name="<?= $champ ?>"
                value="<?= htmlspecialchars($valeurs[$champ]) ?>"
            >
        <?php endforeach; ?>

        <div>
            <label for="carburant">Carburant</label>
            <input
                id="carburant"
                name="carburant"
                type="text"
                value="<?= htmlspecialchars($specifications['carburant']) ?>"
                required
            >
            <?php if (isset($erreurs['carburant'])): ?>
                <small><?= htmlspecialchars($erreurs['carburant']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="cylindree">Cylindrée (litres)</label>
            <input
                id="cylindree"
                name="cylindree"
                type="number"
                min="0.1"
                step="0.1"
                value="<?= htmlspecialchars($specifications['cylindree']) ?>"
                required
            >
            <?php if (isset($erreurs['cylindree'])): ?>
                <small><?= htmlspecialchars($erreurs['cylindree']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="puissance_ch">Puissance (ch)</label>
            <input
                id="puissance_ch"
                name="puissance_ch"
                type="number"
                min="1"
                step="1"
                value="<?= htmlspecialchars($specifications['puissance_ch']) ?>"
                required
            >
            <?php if (isset($erreurs['puissance_ch'])): ?>
                <small><?= htmlspecialchars($erreurs['puissance_ch']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="nombre_cylindres">Nombre de cylindres (facultatif)</label>
            <input
                id="nombre_cylindres"
                name="nombre_cylindres"
                type="number"
                min="1"
                step="1"
                value="<?= htmlspecialchars($specifications['nombre_cylindres']) ?>"
            >
            <?php if (isset($erreurs['nombre_cylindres'])): ?>
                <small><?= htmlspecialchars($erreurs['nombre_cylindres']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="transmission">Transmission (facultatif)</label>
            <input
                id="transmission"
                name="transmission"
                type="text"
                value="<?= htmlspecialchars($specifications['transmission']) ?>"
            >
        </div>

        <a href="/voitures/create">Annuler</a>
        <button type="submit" name="retour" value="1" formaction="/modeles/create/enregistrer" formnovalidate>
            Retour
        </button>
        <button type="submit">Enregistrer le modèle</button>
        <p data-chargement role="status" aria-live="polite" hidden>Enregistrement en cours…</p>
    </form>
    </main>
</body>
</html>
