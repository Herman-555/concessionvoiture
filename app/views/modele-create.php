<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Créer un modèle</title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/_nav.php'; ?>
    
    <main class="container app-main">
<h1>Créer un modèle</h1>
    <?php require __DIR__ . '/_notification.php'; ?>

    <form method="post" action="/modeles/create/specifications"
          onsubmit="this.querySelector('button[type=submit]').disabled = true; this.querySelector('[data-chargement]').hidden = false">
        <div>
            <label for="nom">Nom du modèle</label>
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
            <label for="annee_sortie">Année de sortie</label>
            <input
                id="annee_sortie"
                name="annee_sortie"
                type="number"
                min="1886"
                max="<?= (int) date('Y') + 1 ?>"
                value="<?= htmlspecialchars($valeurs['annee_sortie'] ?? (string) date('Y')) ?>"
                required
            >
            <?php if (isset($erreurs['annee_sortie'])): ?>
                <small><?= htmlspecialchars($erreurs['annee_sortie']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="marque_id">Marque</label>
            <select id="marque_id" name="marque_id" required>
                <option value="">Choisir une marque</option>
                <?php foreach ($marques as $marque): ?>
                    <option
                        value="<?= (int) $marque['id'] ?>"
                        <?= (string) ($valeurs['marque_id'] ?? '') === (string) $marque['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($marque['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($erreurs['marque_id'])): ?>
                <small><?= htmlspecialchars($erreurs['marque_id']) ?></small>
            <?php endif; ?>
            <a href="/marques/create">Créer une marque</a>
        </div>

        <div>
            <label for="categorie_id">Catégorie</label>
            <select id="categorie_id" name="categorie_id" required>
                <option value="">Choisir une catégorie</option>
                <?php foreach ($categories as $categorie): ?>
                    <option
                        value="<?= (int) $categorie['id'] ?>"
                        <?= (string) ($valeurs['categorie_id'] ?? '') === (string) $categorie['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($categorie['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($erreurs['categorie_id'])): ?>
                <small><?= htmlspecialchars($erreurs['categorie_id']) ?></small>
            <?php endif; ?>
        </div>

        <a href="/voitures/create">Annuler</a>
        <button type="submit">Continuer</button>
        <p data-chargement role="status" aria-live="polite" hidden>Validation en cours…</p>
    </form>
    </main>
</body>
</html>
