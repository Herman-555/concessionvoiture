<?php require __DIR__ . '/_start.php'; ?>
<p><?= htmlspecialchars((string) $message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<p><a href="/login">Se connecter</a></p>
<?php require __DIR__ . '/_end.php'; ?>
