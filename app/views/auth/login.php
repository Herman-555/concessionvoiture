<?php require __DIR__ . '/_start.php'; ?>
<h2>Connexion</h2>
<form action="/login" method="post" data-ajax-form novalidate>
    <div class="field">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" autocomplete="email" required>
        <small data-error-for="email"></small>
    </div>
    <div class="field">
        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <small data-error-for="password"></small>
    </div>
    <button type="submit">Se connecter</button>
    <p data-form-message aria-live="polite" role="status"></p>
</form>
<p><a href="/forgot-password"><?= htmlspecialchars($authText('forgot_password_link'), ENT_QUOTES, 'UTF-8') ?></a></p>
<p><a href="/resend-verification"><?= htmlspecialchars($authText('resend_verification_link'), ENT_QUOTES, 'UTF-8') ?></a></p>
<p><?= htmlspecialchars($authText('no_account'), ENT_QUOTES, 'UTF-8') ?> <a href="/signup"><?= htmlspecialchars($authText('create_account_link'), ENT_QUOTES, 'UTF-8') ?></a></p>
<?php require __DIR__ . '/_end.php'; ?>
