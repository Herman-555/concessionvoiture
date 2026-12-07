<?php require __DIR__ . '/_start.php'; ?>
<h2>Mon compte</h2>
<p>Bonjour <?= htmlspecialchars((string) $user['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.</p>
<p><?= htmlspecialchars((string) $user['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<p>Rôle : <?= htmlspecialchars((string) $user['role'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<nav aria-label="Menu compte">
    <ul>
        <li><a href="/voitures">Liste des voitures</a></li>
        <?php if (in_array($user['role'], ['responsable financier', 'gestionnaire', 'directeur'], true)): ?>
            <li><a href="/historique">Historique des actions</a></li>
        <?php endif; ?>
        <?php if (in_array($user['role'], ['gestionnaire', 'directeur'], true)): ?>
            <li><a href="/voitures/create">Créer une voiture</a></li>
            <li><a href="/corbeille">Corbeille des voitures</a></li>
        <?php endif; ?>
        <?php if ($user['role'] === 'directeur'): ?>
            <li><a href="/utilisateurs">Gestion des utilisateurs</a></li>
        <?php endif; ?>
    </ul>
</nav>
<form action="/logout" method="post" data-ajax-form>
    <button type="submit">Se déconnecter</button>
    <p data-form-message aria-live="polite" role="status"></p>
</form>
<?php require __DIR__ . '/_end.php'; ?>
