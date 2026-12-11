<?php require __DIR__ . '/_start.php'; ?>
<h2>Vérifier mon adresse e-mail</h2>
<p>Indiquez l’adresse utilisée à l’inscription. Si elle attend une vérification, un nouveau lien sera envoyé.</p>
<form action="/resend-verification" method="post" data-ajax-form>
    <div class="field">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" autocomplete="email" required>
        <span data-error-for="email" aria-live="polite"></span>
    </div>
    <button type="submit">Renvoyer le lien</button>
    <p data-form-message aria-live="polite" role="status"></p>
</form>
<p><a href="/login"><?= htmlspecialchars($authText('back_to_login'), ENT_QUOTES, 'UTF-8') ?></a></p>
<?php require __DIR__ . '/_end.php'; ?>
