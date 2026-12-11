<?php require __DIR__ . '/_start.php'; ?>
<h2>Mot de passe oublié</h2>
<p>Saisissez votre adresse e-mail et votre numéro de téléphone.</p>
<form action="/forgot-password" method="post" data-ajax-form novalidate>
    <div class="field">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" autocomplete="email" required>
        <small data-error-for="email"></small>
    </div>
    <div class="field">
        <label for="telephone">Téléphone</label>
        <input id="telephone" name="telephone" type="tel" autocomplete="tel" required>
        <small data-error-for="telephone"></small>
    </div>
    <button type="submit">Vérifier</button>
    <p data-form-message aria-live="polite" role="status"></p>
</form>
<p><a href="/login"><?= htmlspecialchars($authText('back_to_login'), ENT_QUOTES, 'UTF-8') ?></a></p>
<?php require __DIR__ . '/_end.php'; ?>
