<?php require __DIR__ . '/_start.php'; ?>
<h2>Mon compte</h2>
<p>Bonjour <?= htmlspecialchars((string) $user['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.</p>
<p><?= htmlspecialchars((string) $user['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<p>Rôle : <?= htmlspecialchars((string) $user['role'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<form action="/logout" method="post" data-ajax-form>
    <button type="submit">Se déconnecter</button>
    <p data-form-message aria-live="polite" role="status"></p>
</form>
<?php require __DIR__ . '/_end.php'; ?>
