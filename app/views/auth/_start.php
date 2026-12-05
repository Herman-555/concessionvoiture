<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Concession Voiture</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #fff; color: #000; font-family: Arial, sans-serif; }
        main { box-sizing: border-box; width: min(100% - 32px, 400px); padding: 28px; border: 1px solid #ddd; }
        h1 { margin-top: 0; text-align: center; }
        .field { margin: 18px 0; }
        .field label { display: block; margin-bottom: 6px; }
        .field input { box-sizing: border-box; width: 100%; padding: 10px; font: inherit; }
        button { padding: 10px 16px; font: inherit; }
        [data-form-message], [data-error-for] { display: block; margin-top: 6px; }
        [data-error-for] { color: #8b0000; }
        a { color: #000; }
    </style>
    <script src="/assets/auth.js" defer></script>
</head>
<body>
<main>
    <h1>Concession Voiture</h1>
