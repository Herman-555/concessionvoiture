<?php require __DIR__ . '/_start.php'; ?>
<h2>Nouveau mot de passe</h2>
<form action="/reset-password" method="post" data-ajax-form novalidate>
    <input type="hidden" name="token" value="<?= htmlspecialchars((string) $token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <div class="field">
        <label for="password">Nouveau mot de passe (12 caractères minimum)</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="128" required>
        <small data-error-for="password"></small>
    </div>
    <div class="field">
        <label for="confirm_password">Confirmer le mot de passe</label>
        <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required>
        <small data-error-for="confirm_password"></small>
    </div>
    <button type="submit">Changer le mot de passe</button>
    <p data-form-message aria-live="polite" role="status"></p>
</form>
<?php require __DIR__ . '/_end.php'; ?>
