<?php
$utilisateurNav = $currentUser ?? ($user ?? null);
$roleNav = is_array($utilisateurNav) ? (string) ($utilisateurNav['role'] ?? '') : '';
$langueNav = is_array($utilisateurNav)
    ? (($utilisateurNav['language'] ?? 'fr') === 'en' ? 'en' : 'fr')
    : (($_SESSION['app_language'] ?? 'fr') === 'en' ? 'en' : 'fr');
$libellesNav = require dirname(__DIR__) . '/lang/' . $langueNav . '.php';
$libelleNav = static fn (string $cle): string => $libellesNav[$cle] ?? $cle;
$cleRoleNav = match ($roleNav) {
    'directeur' => 'role_director',
    'gestionnaire' => 'role_manager',
    'responsable financier' => 'role_finance',
    'membre' => 'role_member',
    default => '',
};
$cheminNav = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$estActif = static fn (string $prefixe): bool => $cheminNav === $prefixe || str_starts_with($cheminNav, $prefixe . '/');
?>
<?php if (is_array($utilisateurNav)): ?>
<header class="navbar">
    <div class="navbar-inner">
        <a class="brand" href="/voitures" aria-label="Concession Voiture, <?= htmlspecialchars($libelleNav('home'), ENT_QUOTES, 'UTF-8') ?>">
            <img src="/assets/img/logo.svg" alt="Concession Voiture" width="174" height="41">
        </a>
        <button class="burger" type="button" aria-expanded="false" aria-controls="menu-principal"><?= htmlspecialchars($libelleNav('menu'), ENT_QUOTES, 'UTF-8') ?></button>
        <div class="menu" id="menu-principal" lang="<?= htmlspecialchars($langueNav, ENT_QUOTES, 'UTF-8') ?>">
            <nav lang="<?= htmlspecialchars($langueNav, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($libelleNav('main_navigation'), ENT_QUOTES, 'UTF-8') ?>">
                <a href="/voitures" lang="<?= $langueNav ?>" <?= $estActif('/voitures') ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($libelleNav('cars'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php if ($roleNav === 'membre'): ?>
                    <a href="/mes-commandes" lang="<?= $langueNav ?>" <?= $estActif('/mes-commandes') ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($libelleNav('my_orders'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
                <?php if (in_array($roleNav, ['gestionnaire', 'directeur'], true)): ?>
                    <a href="/gestion-commandes" lang="<?= $langueNav ?>" <?= $estActif('/gestion-commandes') ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($libelleNav('orders'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
                <?php if (in_array($roleNav, ['responsable financier', 'directeur'], true)): ?>
                    <a href="/tableau-de-bord" lang="<?= $langueNav ?>" <?= $estActif('/tableau-de-bord') ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($libelleNav('dashboard'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
                <?php if (in_array($roleNav, [ 'directeur'], true)): ?>
                    <a href="/historique" lang="<?= $langueNav ?>" <?= $estActif('/historique') ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($libelleNav('history'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
                <?php if (in_array($roleNav, ['gestionnaire', 'directeur'], true)): ?>
                    <a href="/voitures/create" lang="<?= $langueNav ?>" <?= $cheminNav === '/voitures/create' ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($libelleNav('new_car'), ENT_QUOTES, 'UTF-8') ?></a>
                    <a href="/corbeille" lang="<?= $langueNav ?>" <?= $estActif('/corbeille') ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($libelleNav('trash'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
                <?php if ($roleNav === 'directeur'): ?>
                    <a href="/utilisateurs" lang="<?= $langueNav ?>" <?= $estActif('/utilisateurs') ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($libelleNav('users'), ENT_QUOTES, 'UTF-8') ?></a>
                    <a href="/corbeille/membres" <?= $estActif('/corbeille/membres') ? 'aria-current="page"' : '' ?>>Corbeille des membres</a>
            | <a href="/admin/journal" lang="<?= $langueNav ?>" <?= $estActif('/admin/journal') ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($libelleNav('audit_log'), ENT_QUOTES, 'UTF-8') ?></a>
        <?php endif; ?>
        </nav>
            <div class="user">
                <a class="user-account" href="/account" aria-label="<?= htmlspecialchars($libelleNav('my_account'), ENT_QUOTES, 'UTF-8') ?>" <?= $cheminNav === '/account' ? 'aria-current="page"' : '' ?>>
                    <span><?= htmlspecialchars((string) $utilisateurNav['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><small><?= htmlspecialchars($cleRoleNav === '' ? $roleNav : $libelleNav($cleRoleNav), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small></span>
                </a>
                <a class="user-preferences" href="/account#preferences" lang="<?= $langueNav ?>" <?= $cheminNav === '/account' ? 'aria-current="location"' : '' ?>><?= htmlspecialchars($libelleNav('preferences'), ENT_QUOTES, 'UTF-8') ?></a>
                <form method="post" action="/logout">
                    <button class="link" type="submit" lang="<?= $langueNav ?>"><?= htmlspecialchars($libelleNav('sign_out'), ENT_QUOTES, 'UTF-8') ?></button>
                </form>
            </div>
        </div>
    </div>
</header>
<script src="/assets/js/navigation.js" defer></script>
<?php endif; ?>
