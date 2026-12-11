<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier l’utilisateur #<?= (int) $utilisateur['id'] ?></title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/_nav.php'; ?>
    
    <main class="container app-main">
<h1>Modifier l’utilisateur #<?= (int) $utilisateur['id'] ?></h1>
    <?php require __DIR__ . '/_notification.php'; ?>

    <form method="post" action="/utilisateurs/<?= (int) $utilisateur['id'] ?>/edit"
          onsubmit="this.querySelector('button[type=submit]').disabled=true; this.querySelector('[data-chargement]').hidden=false">
        <div>
            <label for="nom">Nom</label>
            <input id="nom" name="nom" type="text" maxlength="120" value="<?= htmlspecialchars((string) ($values['nom'] ?? '')) ?>" required>
            <?php if (isset($errors['nom'])): ?>
                <small><?= htmlspecialchars($errors['nom']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" maxlength="254" value="<?= htmlspecialchars((string) ($values['email'] ?? '')) ?>" required>
            <?php if (isset($errors['email'])): ?>
                <small><?= htmlspecialchars($errors['email']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="telephone">Téléphone</label>
            <input id="telephone" name="telephone" type="tel" value="<?= htmlspecialchars((string) ($values['telephone'] ?? '')) ?>" required>
            <?php if (isset($errors['telephone'])): ?>
                <small><?= htmlspecialchars($errors['telephone']) ?></small>
            <?php endif; ?>
        </div>

        <div>
            <label for="role_id">Rôle</label>
            <select id="role_id" name="role_id" required>
                <option value="">Choisir un rôle</option>
                <?php foreach ($roles as $roleOption): ?>
                    <option value="<?= (int) $roleOption['id'] ?>"
                        <?= (string) ($values['role_id'] ?? '') === (string) $roleOption['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string) $roleOption['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['role_id'])): ?>
                <small><?= htmlspecialchars($errors['role_id']) ?></small>
            <?php endif; ?>
        </div>

        <a href="/utilisateurs/<?= (int) $utilisateur['id'] ?>">Annuler</a>
        <button type="submit">Enregistrer les modifications</button>
        <p data-chargement role="status" aria-live="polite" hidden>Enregistrement en cours…</p>
    </form>
    </main>
</body>
</html>
