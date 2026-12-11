<?php
$authLanguage = ($user['language'] ?? 'fr') === 'en' ? 'en' : 'fr';
$accountLabels = require dirname(__DIR__, 2) . '/lang/' . $authLanguage . '.php';
$accountText = static fn (string $key): string => $accountLabels[$key] ?? $key;
$accountRoleKey = match ((string) ($user['role'] ?? '')) {
    'directeur' => 'role_director',
    'gestionnaire' => 'role_manager',
    'responsable financier' => 'role_finance',
    'membre' => 'role_member',
    default => '',
};
require __DIR__ . '/_start.php';
?>
<h2><?= htmlspecialchars($accountText('my_account'), ENT_QUOTES, 'UTF-8') ?></h2>
<p><?= htmlspecialchars($accountText('greeting'), ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars((string) $user['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.</p>
<p><?= htmlspecialchars((string) $user['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<p><?= htmlspecialchars($accountText(!empty($user['email_verified_at']) ? 'verified_email' : 'unverified_email'), ENT_QUOTES, 'UTF-8') ?></p>
<?php if (!empty($user['pending_email'])): ?>
    <p><?= htmlspecialchars($accountText('pending_email'), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars((string) $user['pending_email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>
<p><?= htmlspecialchars($accountText('role'), ENT_QUOTES, 'UTF-8') ?> : <?= htmlspecialchars($accountRoleKey === '' ? (string) $user['role'] : $accountText($accountRoleKey), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<section id="preferences" aria-labelledby="preferences-titre">
    <h3 id="preferences-titre"><?= htmlspecialchars($accountText('preferences'), ENT_QUOTES, 'UTF-8') ?></h3>
    <form action="/account/preferences" method="post" data-ajax-form>
        <div class="field">
            <label for="language"><?= htmlspecialchars($accountText('language'), ENT_QUOTES, 'UTF-8') ?></label>
            <select id="language" name="language" required>
                <option value="fr" <?= $authLanguage === 'fr' ? 'selected' : '' ?>><?= htmlspecialchars($accountText('french'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="en" <?= $authLanguage === 'en' ? 'selected' : '' ?>><?= htmlspecialchars($accountText('english'), ENT_QUOTES, 'UTF-8') ?></option>
            </select>
            <span data-error-for="language" aria-live="polite"></span>
        </div>
        <div class="field preference-toggle">
            <label for="notifications_enabled"><?= htmlspecialchars($accountText('notifications'), ENT_QUOTES, 'UTF-8') ?></label>
            <input id="notifications_enabled" name="notifications_enabled" type="checkbox" value="1" <?= (int) ($user['notifications_enabled'] ?? 1) === 1 ? 'checked' : '' ?> aria-describedby="notifications-help">
            <p id="notifications-help"><?= htmlspecialchars($accountText('notifications_help'), ENT_QUOTES, 'UTF-8') ?></p>
            <span data-error-for="notifications_enabled" aria-live="polite"></span>
        </div>
        <button type="submit"><?= htmlspecialchars($accountText('save_preferences'), ENT_QUOTES, 'UTF-8') ?></button>
        <p data-form-message aria-live="polite" role="status"></p>
    </form>
</section>
<section aria-labelledby="profil-titre">
    <h3 id="profil-titre"><?= htmlspecialchars($accountText('profile'), ENT_QUOTES, 'UTF-8') ?></h3>
    <form action="/account/profile" method="post" data-ajax-form>
        <div class="field">
            <label for="nom"><?= htmlspecialchars($accountText('name'), ENT_QUOTES, 'UTF-8') ?></label>
            <input id="nom" name="nom" type="text" maxlength="120" required value="<?= htmlspecialchars((string) $user['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <span data-error-for="nom" aria-live="polite"></span>
        </div>
        <button type="submit"><?= htmlspecialchars($accountText('save_profile'), ENT_QUOTES, 'UTF-8') ?></button>
        <p data-form-message aria-live="polite" role="status"></p>
    </form>
</section>
<section aria-labelledby="email-titre">
    <h3 id="email-titre"><?= htmlspecialchars($accountText('email_settings'), ENT_QUOTES, 'UTF-8') ?></h3>
    <p><?= htmlspecialchars($accountText('email_change_note'), ENT_QUOTES, 'UTF-8') ?></p>
    <form action="/account/email-change" method="post" data-ajax-form>
        <div class="field">
            <label for="new-email"><?= htmlspecialchars($accountText('new_email'), ENT_QUOTES, 'UTF-8') ?></label>
            <input id="new-email" name="email" type="email" maxlength="254" autocomplete="email" required>
            <span data-error-for="email" aria-live="polite"></span>
        </div>
        <button type="submit"><?= htmlspecialchars($accountText('send_confirmation'), ENT_QUOTES, 'UTF-8') ?></button>
        <p data-form-message aria-live="polite" role="status"></p>
    </form>
</section>
<section aria-labelledby="mot-de-passe-titre">
    <h3 id="mot-de-passe-titre"><?= htmlspecialchars($accountText('password_settings'), ENT_QUOTES, 'UTF-8') ?></h3>
    <form action="/account/password" method="post" data-ajax-form>
        <div class="field">
            <label for="ancien_password"><?= htmlspecialchars($accountText('current_password'), ENT_QUOTES, 'UTF-8') ?></label>
            <input id="ancien_password" name="ancien_password" type="password" autocomplete="current-password" required>
            <span data-error-for="ancien_password" aria-live="polite"></span>
        </div>
        <div class="field">
            <label for="password"><?= htmlspecialchars($accountText('new_password'), ENT_QUOTES, 'UTF-8') ?></label>
            <input id="password" name="password" type="password" minlength="6" maxlength="128" autocomplete="new-password" required>
            <span data-error-for="password" aria-live="polite"></span>
        </div>
        <div class="field">
            <label for="confirm_password"><?= htmlspecialchars($accountText('confirm_password'), ENT_QUOTES, 'UTF-8') ?></label>
            <input id="confirm_password" name="confirm_password" type="password" minlength="6" maxlength="128" autocomplete="new-password" required>
            <span data-error-for="confirm_password" aria-live="polite"></span>
        </div>
        <button type="submit"><?= htmlspecialchars($accountText('change_password'), ENT_QUOTES, 'UTF-8') ?></button>
        <p data-form-message aria-live="polite" role="status"></p>
    </form>
</section>
<nav lang="<?= htmlspecialchars($authLanguage, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($accountText('account_navigation'), ENT_QUOTES, 'UTF-8') ?>">
    <ul>
        <li><a href="/voitures"><?= htmlspecialchars($accountText('car_list'), ENT_QUOTES, 'UTF-8') ?></a></li>
        <?php if (in_array($user['role'], ['responsable financier', 'gestionnaire', 'directeur'], true)): ?>
            <li><a href="/historique"><?= htmlspecialchars($accountText('vehicle_history'), ENT_QUOTES, 'UTF-8') ?></a></li>
        <?php endif; ?>
        <?php if (in_array($user['role'], ['gestionnaire', 'directeur'], true)): ?>
            <li><a href="/voitures/create"><?= htmlspecialchars($accountText('create_car'), ENT_QUOTES, 'UTF-8') ?></a></li>
            <li><a href="/corbeille"><?= htmlspecialchars($accountText('trash'), ENT_QUOTES, 'UTF-8') ?></a></li>
        <?php endif; ?>
        <?php if ($user['role'] === 'directeur'): ?>
            <li><a href="/utilisateurs"><?= htmlspecialchars($accountText('user_management'), ENT_QUOTES, 'UTF-8') ?></a></li>
        <?php endif; ?>
    </ul>
</nav>
<form action="/logout" method="post" data-ajax-form>
    <button type="submit"><?= htmlspecialchars($accountText('sign_out'), ENT_QUOTES, 'UTF-8') ?></button>
    <p data-form-message aria-live="polite" role="status"></p>
</form>
<?php require __DIR__ . '/_end.php'; ?>
