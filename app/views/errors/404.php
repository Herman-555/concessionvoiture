<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page introuvable · Concession Voiture</title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require __DIR__ . '/../_nav.php'; ?>
    <?php $retour = is_array($currentUser ?? null) ? '/voitures' : '/login'; ?>
    <main class="container app-main error-main">
        <section class="error-card" aria-labelledby="error-title">
            <p class="error-code" aria-hidden="true">404</p>
            <h1 id="error-title">Cette page est introuvable</h1>
            <p>L’adresse demandée n’existe pas ou n’est plus disponible. Vérifiez le lien ou revenez à votre espace.</p>
            <div class="error-actions">
                <a class="btn primary" href="<?= $retour ?>" lang="<?= htmlspecialchars($langueNav, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(is_array($currentUser ?? null) ? $libelleNav('back_to_vehicles') : $libelleNav('sign_in'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php if (is_array($currentUser ?? null) && in_array($currentUser['role'] ?? '', ['responsable financier', 'gestionnaire', 'directeur'], true)): ?>
                    <a href="/tableau-de-bord" lang="<?= htmlspecialchars($langueNav, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($libelleNav('open_dashboard'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
            </div>
        </section>
    </main>
</body>
</html>
