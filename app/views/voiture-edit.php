<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier la voiture #<?= (int) $voiture['id'] ?></title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/_nav.php'; ?>
    
    <main class="container app-main">
<h1>Modifier la voiture #<?= (int) $voiture['id'] ?></h1>
    <?php require __DIR__ . '/_notification.php'; ?>

    <form method="post" action="/voitures/<?= (int) $voiture['id'] ?>/edit"
          onsubmit="this.querySelector('button[type=submit]').disabled=true; this.querySelector('[data-chargement]').hidden=false">
        <div>
            <label for="couleur">Couleur</label>
            <input
                id="couleur"
                name="couleur"
                type="text"
                value="<?= htmlspecialchars((string) ($values['couleur'] ?? '')) ?>"
                required
            >
            <?php if (isset($errors['couleur'])): ?>
                <small><?= htmlspecialchars($errors['couleur']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="prix">Prix</label>
            <input
                id="prix"
                name="prix"
                type="number"
                min="0"
                step="0.01"
                value="<?= htmlspecialchars((string) ($values['prix'] ?? '')) ?>"
                required
            >
            <?php if (isset($errors['prix'])): ?>
                <small><?= htmlspecialchars($errors['prix']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="stock">Stock disponible souhaité</label>
            <input
                id="stock"
                name="stock"
                type="number"
                min="0"
                step="1"
                value="<?= htmlspecialchars((string) ($values['stock'] ?? '0')) ?>"
                required
            >
            <small>L'écart avec le stock actuel sera enregistré comme un mouvement.</small>
            <?php if (isset($errors['stock'])): ?>
                <small><?= htmlspecialchars($errors['stock']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="kilometrage">Kilométrage</label>
            <input
                id="kilometrage"
                name="kilometrage"
                type="number"
                min="0"
                step="1"
                value="<?= htmlspecialchars((string) ($values['kilometrage'] ?? '0')) ?>"
                required
            >
            <?php if (isset($errors['kilometrage'])): ?>
                <small><?= htmlspecialchars($errors['kilometrage']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="modele_id">Modèle</label>
            <select id="modele_id" name="modele_id" required>
                <option value="">Choisir</option>
                <?php foreach ($modeles as $modele): ?>
                    <option value="<?= (int) $modele['id'] ?>"
                        <?= (string) ($values['modele_id'] ?? '') === (string) $modele['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars(($modele['marque_nom'] ?? '') !== '' ? $modele['marque_nom'] . ' ' . $modele['nom'] : $modele['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['modele_id'])): ?>
                <small><?= htmlspecialchars($errors['modele_id']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="etat">État</label>
            <select id="etat" name="etat" required>
                <option value="">Choisir</option>
                <option value="neuf" <?= ($values['etat'] ?? '') === 'neuf' ? 'selected' : '' ?>>Neuf</option>
                <option value="occasion" <?= ($values['etat'] ?? '') === 'occasion' ? 'selected' : '' ?>>Occasion</option>
            </select>
            <?php if (isset($errors['etat'])): ?>
                <small><?= htmlspecialchars($errors['etat']) ?></small>
            <?php endif; ?>
        </div>

        <a href="/voitures/<?= (int) $voiture['id'] ?>">Annuler</a>
        <button type="submit">Enregistrer les modifications</button>
        <p data-chargement role="status" aria-live="polite" hidden>Enregistrement en cours…</p>
    </form>
    </main>
</body>
</html>
