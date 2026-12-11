<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détail utilisateur #<?= (int) $utilisateur['id'] ?></title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/_nav.php'; ?>
    
    <main class="container app-main">
<h1>Utilisateur #<?= (int) $utilisateur['id'] ?></h1>
    <?php require __DIR__ . '/_notification.php'; ?>
    <p>
        <a href="/utilisateurs">← Retour vers la liste</a> |
        <a href="/utilisateurs/<?= (int) $utilisateur['id'] ?>/edit">Modifier</a>
    </p>
    <?php if ((int) $utilisateur['id'] !== (int) $currentUser['id']): ?>
        <form method="post" action="/utilisateurs/<?= (int) $utilisateur['id'] ?>/supprimer"
              onsubmit="return confirm('Supprimer définitivement cet utilisateur ?')">
            <button type="submit">Supprimer</button>
        </form>
    <?php endif; ?>

    <h2>Informations</h2>
    <dl>
        <dt>ID</dt><dd><?= (int) $utilisateur['id'] ?></dd>
        <dt>Nom</dt><dd><?= htmlspecialchars((string) $utilisateur['nom']) ?></dd>
        <dt>Adresse e-mail</dt><dd><?= htmlspecialchars((string) $utilisateur['email']) ?></dd>
        <dt>Téléphone</dt><dd><?= htmlspecialchars((string) $utilisateur['telephone']) ?></dd>
        <dt>Rôle</dt><dd><?= htmlspecialchars((string) $utilisateur['role']) ?></dd>
    </dl>
    </main>
</body>
</html>
