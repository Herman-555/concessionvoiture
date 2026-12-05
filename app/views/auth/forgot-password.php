<?php require __DIR__ . '/_start.php'; ?>
<h2>Mot de passe oublié</h2>
<p>Saisissez l’adresse e-mail associée à votre compte.</p>
<form action="/forgot-password" method="post" data-ajax-form novalidate>
    <div class="field">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" autocomplete="email" required>
        <small data-error-for="email"></small>
    </div>
    <button type="submit">Recevoir un lien</button>
    <p data-form-message aria-live="polite" role="status"></p>
</form>
<p><a href="/login">Retour à la connexion</a></p>
<?php require __DIR__ . '/_end.php'; ?>
