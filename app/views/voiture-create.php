<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouvelle voiture</title>
</head>
<body>
    <h1>Créer une voiture</h1>
    <?php require __DIR__ . '/_notification.php'; ?>
    <p>
        <a href="/marques/create">Créer une marque</a>
        <a href="/modeles/create">Créer un modèle</a>
    </p>

    <form method="post" action="/voitures/create"
          onsubmit="this.querySelector('button[type=submit]').disabled=true; this.querySelector('[data-chargement]').hidden=false">
        <?php
        $champs = [
            'couleur' => ['label' => 'Couleur', 'type' => 'text'],
            'prix' => ['label' => 'Prix', 'type' => 'number'],
            'kilometrage' => ['label' => 'Kilométrage', 'type' => 'number'],
        ];
        ?>

        <?php foreach ($champs as $nom => $champ): ?>
            <div>
                <label for="<?= $nom ?>"><?= $champ['label'] ?></label>
                <input
                    id="<?= $nom ?>"
                    name="<?= $nom ?>"
                    type="<?= $champ['type'] ?>"
                    value="<?= htmlspecialchars($values[$nom] ?? '') ?>"
                    required
                >
                <?php if (isset($errors[$nom])): ?>
                    <small><?= htmlspecialchars($errors[$nom]) ?></small>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div>
            <label for="modele_id">Modèle</label>
            <select id="modele_id" name="modele_id" required>
                <option value="">Choisir</option>
                <?php foreach ($modeles as $modele): ?>
                    <option value="<?= $modele['id'] ?>"
                        <?= ($values['modele_id'] ?? '') == $modele['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($modele['nom']) ?>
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

        <a href="/voitures">Annuler</a>
        <button type="submit">Enregistrer</button>
        <p data-chargement role="status" aria-live="polite" hidden>Enregistrement en cours…</p>
    </form>
</body>
</html>
