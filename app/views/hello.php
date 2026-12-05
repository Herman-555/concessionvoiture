<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bienvenue</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
    <main>
        <h1>Bonjour, <?= htmlspecialchars((string) $name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> !</h1>
        <p>Cette page HTML est rendue par la vue <code>app/views/hello.php</code>.</p>
        <p><a href="/">Retour à l’accueil</a></p>
    </main>
</body>
</html>
