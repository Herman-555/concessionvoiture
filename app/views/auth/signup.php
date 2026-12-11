<?php require __DIR__ . '/_start.php'; ?>
<h2>Créer un compte</h2>
<form action="/signup" method="post" data-ajax-form novalidate>
    <div class="field">
        <label for="nom">Nom</label>
        <input id="nom" name="nom" autocomplete="name" maxlength="120" required>
        <small data-error-for="nom"></small>
    </div>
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
    <div class="field">
        <label for="password">Mot de passe (6 caractères minimum)</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="6" maxlength="128" required>
        <small data-error-for="password"></small>
    </div>
    <div class="field">
        <label for="confirm_password">Confirmer le mot de passe</label>
        <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required>
        <small data-error-for="confirm_password"></small>
    </div>
    <button type="submit">S’inscrire</button>
    <p data-form-message aria-live="polite" role="status"></p>
</form>
<p><?= htmlspecialchars($authText('already_registered'), ENT_QUOTES, 'UTF-8') ?> <a href="/login"><?= htmlspecialchars($authText('sign_in'), ENT_QUOTES, 'UTF-8') ?></a></p>
<p><?= htmlspecialchars($authText('unverified_account'), ENT_QUOTES, 'UTF-8') ?> <a href="/resend-verification"><?= htmlspecialchars($authText('resend_verification_link'), ENT_QUOTES, 'UTF-8') ?></a></p>
<?php require __DIR__ . '/_end.php'; ?>
