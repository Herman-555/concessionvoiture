<?php
$authLanguage = ($authLanguage ?? ($_SESSION['app_language'] ?? 'fr')) === 'en' ? 'en' : 'fr';
$authLabels = require dirname(__DIR__, 2) . '/lang/' . $authLanguage . '.php';
$authText = static fn (string $key): string => $authLabels[$key] ?? $key;
?>
<!doctype html>
<html lang="<?= $authLanguage ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Concession Voiture</title>
    <link rel="icon" href="/assets/img/icone.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="/assets/auth.js" defer></script>
</head>
<body class="auth-page">
<main class="auth-shell">
    <section class="auth-brand" aria-label="Concession Voiture">
        <a href="/login" aria-label="Concession Voiture, accueil">
            <img src="/assets/img/logo-blanc.svg" alt="Concession Voiture" width="300" height="71">
        </a>
        <div class="auth-brand-copy">
            <p class="auth-kicker">Gestion de concession</p>
            <h1>Tout votre parc, au même endroit.</h1>
        </div>
        <p class="auth-brand-foot"></p>
    </section>
    <section class="auth-main">
        <div class="auth-panel">
