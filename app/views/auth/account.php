<?php require __DIR__ . '/_start.php'; ?>
<h2>Mon compte</h2>
<p>Bonjour <?= htmlspecialchars((string) $user['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>.</p>
<p><?= htmlspecialchars((string) $user['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<p>Adresse e-mail : <?= !empty($user['email_verified_at']) ? 'vérifiée' : 'en attente de vérification' ?></p>
<?php if (!empty($user['pending_email'])): ?>
    <p>Nouvelle adresse en attente de confirmation : <?= htmlspecialchars((string) $user['pending_email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>
<p>Rôle : <?= htmlspecialchars((string) $user['role'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<section aria-labelledby="profil-titre">
    <h3 id="profil-titre">Modifier mon profil</h3>
    <form action="/account/profile" method="post" data-ajax-form>
        <div class="field">
            <label for="nom">Nom</label>
            <input id="nom" name="nom" type="text" maxlength="120" required value="<?= htmlspecialchars((string) $user['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <span data-error-for="nom" aria-live="polite"></span>
        </div>
        <button type="submit">Enregistrer le profil</button>
        <p data-form-message aria-live="polite" role="status"></p>
    </form>
</section>
<section aria-labelledby="email-titre">
    <h3 id="email-titre">Changer mon adresse e-mail</h3>
    <p>La nouvelle adresse remplacera l’actuelle après confirmation du lien reçu. L’adresse actuelle reste active jusque-là.</p>
    <form action="/account/email-change" method="post" data-ajax-form>
        <div class="field">
            <label for="new-email">Nouvelle adresse e-mail</label>
            <input id="new-email" name="email" type="email" maxlength="254" autocomplete="email" required>
            <span data-error-for="email" aria-live="polite"></span>
        </div>
        <button type="submit">Envoyer le lien de confirmation</button>
        <p data-form-message aria-live="polite" role="status"></p>
    </form>
</section>
<section aria-labelledby="mot-de-passe-titre">
    <h3 id="mot-de-passe-titre">Changer mon mot de passe</h3>
    <form action="/account/password" method="post" data-ajax-form>
        <div class="field">
            <label for="ancien_password">Ancien mot de passe</label>
            <input id="ancien_password" name="ancien_password" type="password" autocomplete="current-password" required>
            <span data-error-for="ancien_password" aria-live="polite"></span>
        </div>
        <div class="field">
            <label for="password">Nouveau mot de passe (6 à 128 caractères)</label>
            <input id="password" name="password" type="password" minlength="6" maxlength="128" autocomplete="new-password" required>
            <span data-error-for="password" aria-live="polite"></span>
        </div>
        <div class="field">
            <label for="confirm_password">Confirmer le nouveau mot de passe</label>
            <input id="confirm_password" name="confirm_password" type="password" minlength="6" maxlength="128" autocomplete="new-password" required>
            <span data-error-for="confirm_password" aria-live="polite"></span>
        </div>
        <button type="submit">Changer le mot de passe</button>
        <p data-form-message aria-live="polite" role="status"></p>
    </form>
</section>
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
