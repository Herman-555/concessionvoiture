<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accès refusé · Concession Voiture</title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <?php require dirname(__DIR__) . '/_nav.php'; ?>
    <main class="container app-main error-main">
        <section class="error-card" aria-labelledby="error-title">
            <p class="error-code" aria-hidden="true">403</p>
            <h1 id="error-title">Accès refusé</h1>
            <p>Votre compte ne dispose pas des droits nécessaires pour afficher cette page.</p>
            <div class="error-actions">
                <a class="btn primary" href="/voitures" lang="<?= htmlspecialchars($langueNav, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($libelleNav('back_to_vehicles'), ENT_QUOTES, 'UTF-8') ?></a>
                <a href="/account" lang="<?= htmlspecialchars($langueNav, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($libelleNav('my_account'), ENT_QUOTES, 'UTF-8') ?></a>
            </div>
        </section>
    </main>
</body>
</html>
