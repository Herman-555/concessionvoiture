<?php if (!empty($notification['message'])): ?>
    <?php
    $type = $notification['type'] === 'erreur' ? 'erreur' : 'succes';
    $icone = $type === 'erreur' ? '⚠' : '✓';
    ?>
    <p
        class="notification notification-<?= $type ?>"
        role="status"
        aria-live="polite"
        style="border-left: 4px solid <?= $type === 'erreur' ? '#a12622' : '#247a3c' ?>; padding: 8px;"
    >
        <span aria-hidden="true"><?= $icone ?></span>
        <strong><?= $type === 'erreur' ? 'Erreur :' : 'Succès :' ?></strong>
        <?= htmlspecialchars($notification['message']) ?>
    </p>
<?php endif; ?>
