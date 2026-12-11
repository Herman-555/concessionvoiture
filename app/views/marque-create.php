<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Créer une marque</title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/_nav.php'; ?>
    
    <main class="container app-main">
<h1>Créer une marque</h1>
    <?php require __DIR__ . '/_notification.php'; ?>

    <form method="post" action="/marques/create"
          onsubmit="this.querySelector('button[type=submit]').disabled = true; this.querySelector('[data-chargement]').hidden = false">
        <div>
            <label for="nom">Nom</label>
            <input
                id="nom"
                name="nom"
                type="text"
                value="<?= htmlspecialchars($valeurs['nom'] ?? '') ?>"
                required
            >
            <?php if (isset($erreurs['nom'])): ?>
                <small><?= htmlspecialchars($erreurs['nom']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="pays_origine">Pays d’origine</label>
            <input
                id="pays_origine"
                name="pays_origine"
                type="text"
                value="<?= htmlspecialchars($valeurs['pays_origine'] ?? '') ?>"
                required
            >
            <?php if (isset($erreurs['pays_origine'])): ?>
                <small><?= htmlspecialchars($erreurs['pays_origine']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="date_creation">Date de création</label>
            <input
                id="date_creation"
                name="date_creation"
                type="date"
                value="<?= htmlspecialchars($valeurs['date_creation'] ?? '') ?>"
                required
            >
            <?php if (isset($erreurs['date_creation'])): ?>
                <small><?= htmlspecialchars($erreurs['date_creation']) ?></small>
            <?php endif; ?>
        </div>

        <a href="/voitures/create">Annuler</a>
        <button type="submit">Enregistrer</button>
        <p data-chargement role="status" aria-live="polite" hidden>Enregistrement en cours…</p>
    </form>
    </main>
</body>
</html>
