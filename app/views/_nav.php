<?php
$utilisateurNav = $currentUser ?? ($user ?? null);
$roleNav = is_array($utilisateurNav) ? (string) ($utilisateurNav['role'] ?? '') : '';
?>
<?php if (is_array($utilisateurNav)): ?>
    <nav aria-label="Menu principal" style="margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #ddd;">
        <a href="/voitures">Voitures</a>
        <?php if ($roleNav === 'membre'): ?>
            | <a href="/mes-commandes">Mes commandes</a>
        <?php endif; ?>
        <?php if (in_array($roleNav, ['gestionnaire', 'directeur'], true)): ?>
            | <a href="/gestion-commandes">Gestion des commandes</a>
        <?php endif; ?>
        <?php if (in_array($roleNav, ['responsable financier', 'directeur'], true)): ?>
            | <a href="/tableau-de-bord">Tableau de bord</a>
        <?php endif; ?>
        <?php if (in_array($roleNav, ['responsable financier', 'gestionnaire', 'directeur'], true)): ?>
            | <a href="/historique">Historique des actions</a>
        <?php endif; ?>
        <?php if (in_array($roleNav, ['gestionnaire', 'directeur'], true)): ?>
            | <a href="/voitures/create">Créer une voiture</a>
            | <a href="/corbeille">Corbeille</a>
        <?php endif; ?>
        <?php if ($roleNav === 'directeur'): ?>
            | <a href="/utilisateurs">Utilisateurs</a>
            | <a href="/admin/journal">Journal d’audit</a>
        <?php endif; ?>
        | <a href="/account">Mon compte (<?= htmlspecialchars((string) $utilisateurNav['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — <?= htmlspecialchars($roleNav, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)</a>
        | <form method="post" action="/logout" style="display:inline;">
            <button type="submit">Se déconnecter</button>
        </form>
    </nav>
<?php endif; ?>
