<?php require __DIR__ . '/_start.php'; ?>
<p><?= htmlspecialchars((string) $message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<p><a href="/login"><?= htmlspecialchars($authText('sign_in'), ENT_QUOTES, 'UTF-8') ?></a></p>
<?php require __DIR__ . '/_end.php'; ?>
