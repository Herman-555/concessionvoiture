<?php
$utilisateurNav = $currentUser ?? ($user ?? null);
$roleNav = is_array($utilisateurNav) ? (string) ($utilisateurNav['role'] ?? '') : '';
$cheminNav = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$estActif = static fn (string $prefixe): bool => $cheminNav === $prefixe || str_starts_with($cheminNav, $prefixe . '/');
?>
<?php if (is_array($utilisateurNav)): ?>
<header class="navbar">
    <div class="navbar-inner">
        <a class="brand" href="/voitures" aria-label="Concession Voiture, accueil">
            <img src="/assets/img/logo.svg" alt="Concession Voiture" width="174" height="41">
        </a>
        <button class="burger" type="button" aria-expanded="false" aria-controls="menu-principal">Menu</button>
        <div class="menu" id="menu-principal">
            <nav aria-label="Menu principal">
                <a href="/voitures" <?= $estActif('/voitures') ? 'aria-current="page"' : '' ?>>Voitures</a>
                <?php if ($roleNav === 'membre'): ?>
                    <a href="/mes-commandes" <?= $estActif('/mes-commandes') ? 'aria-current="page"' : '' ?>>Mes commandes</a>
                <?php endif; ?>
                <?php if (in_array($roleNav, ['gestionnaire', 'directeur'], true)): ?>
                    <a href="/gestion-commandes" <?= $estActif('/gestion-commandes') ? 'aria-current="page"' : '' ?>>Commandes</a>
                <?php endif; ?>
                <?php if (in_array($roleNav, ['responsable financier', 'directeur'], true)): ?>
                    <a href="/tableau-de-bord" <?= $estActif('/tableau-de-bord') ? 'aria-current="page"' : '' ?>>Tableau de bord</a>
                <?php endif; ?>
                <?php if (in_array($roleNav, [ 'directeur'], true)): ?>
                    <a href="/historique" <?= $estActif('/historique') ? 'aria-current="page"' : '' ?>>Historique</a>
                <?php endif; ?>
                <?php if (in_array($roleNav, ['gestionnaire', 'directeur'], true)): ?>
                    <a href="/voitures/create" <?= $cheminNav === '/voitures/create' ? 'aria-current="page"' : '' ?>>Nouvelle voiture</a>
                    <a href="/corbeille" <?= $estActif('/corbeille') ? 'aria-current="page"' : '' ?>>Corbeille</a>
                <?php endif; ?>
                <?php if ($roleNav === 'directeur'): ?>
                    <a href="/utilisateurs" <?= $estActif('/utilisateurs') ? 'aria-current="page"' : '' ?>>Utilisateurs</a>
                    <a href="/corbeille/membres" <?= $estActif('/corbeille/membres') ? 'aria-current="page"' : '' ?>>Corbeille des membres</a>
            | <a href="/admin/journal">Journal d’audit</a>
        <?php endif; ?>
        </nav>
            <div class="user">
                <a class="user-account" href="/account" <?= $cheminNav === '/account' ? 'aria-current="page"' : '' ?>>
                    <span><?= htmlspecialchars((string) $utilisateurNav['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><small><?= htmlspecialchars($roleNav, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small></span>
                </a>
                <form method="post" action="/logout">
                    <button class="link" type="submit">Se déconnecter</button>
                </form>
            </div>
        </div>
    </div>
</header>
<script src="/assets/js/navigation.js" defer></script>
<?php endif; ?>
