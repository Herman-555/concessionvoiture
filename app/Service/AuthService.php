<?php
declare(strict_types=1);

namespace App\Service;

use PDO;
use PDOException;
use Throwable;
use App\Model\AuditLog;

final class AuthService
{
    private const MAX_TENTATIVES = 5;
    private const DUREE_FENETRE = 900; // 15 minutes

    /** @param array{jwt_secret:string,jwt_ttl:int,issuer:string,app_url:string,environment:string} $config */
    public function __construct(
        private PDO $db,
        private JwtService $jwt,
        private array $config,
        private Mailer $mailer
    ) {
    }

    /** @return array{status:int,body:array<string,mixed>} */
    public function inscrire(string $nom, string $email, string $telephone, string $password, string $confirmation): array
    {
        $nom = trim($nom);
        $email = $this->normaliserEmail($email);
        $telephone = trim($telephone);

        $errors = $this->validerInscription($nom, $email, $telephone, $password, $confirmation);
        if ($errors !== []) {
            return ['status' => 422, 'body' => ['ok' => false, 'message' => 'Vérifiez les champs indiqués.', 'errors' => $errors]];
        }

        $this->db->beginTransaction();
        try {
            $pendingEmail = $this->db->prepare('SELECT purpose FROM email_verifications WHERE email = :email');
            $pendingEmail->execute(['email' => $email]);
            $pendingPurpose = $pendingEmail->fetchColumn();
            if ($pendingPurpose !== false) {
                $this->db->rollBack();
                if ($pendingPurpose === 'signup') {
                    return [
                        'status' => 409,
                        'body' => [
                            'ok' => false,
                            'message' => 'Un compte attend déjà la vérification de cette adresse. Vous pouvez renvoyer le lien.',
                            'redirect' => '/resend-verification',
                        ],
                    ];
                }
                return ['status' => 409, 'body' => ['ok' => false, 'message' => 'Impossible de créer ce compte. Vérifiez les informations saisies.']];
            }

            $this->db->prepare(
                'INSERT INTO users (nom, email, email_verified_at, password, telephone) '
                . 'VALUES (:nom, :email, NULL, :password, :telephone)'
            )->execute([
                'nom' => $nom,
                'email' => $email,
                'password' => $this->hasherMotDePasse($password),
                'telephone' => $telephone,
            ]);

            $userId = (int) $this->db->lastInsertId();
            $this->db->prepare(
                "INSERT INTO user_preferences (user_id, language, notifications_enabled) VALUES (:user_id, 'fr', 1)"
            )->execute(['user_id' => $userId]);

            $roleStmt = $this->db->prepare(
                "INSERT INTO user_roles (user_id, role_id) SELECT :user_id, id FROM roles WHERE nom = 'membre'"
            );
            $roleStmt->execute(['user_id' => $userId]);
            if ($roleStmt->rowCount() !== 1) {
                throw new \RuntimeException("Le rôle par défaut 'membre' est introuvable.");
            }

            $verificationToken = $this->creerJetonEmail($userId, $email, 'signup');
            $this->db->commit();
        } catch (PDOException $exception) {
            $this->annulerTransaction();
            if ($exception->getCode() === '23000' || str_contains(strtolower($exception->getMessage()), 'unique')) {
                return ['status' => 409, 'body' => ['ok' => false, 'message' => 'Impossible de créer ce compte. Vérifiez les informations saisies.']];
            }
            throw $exception;
        } catch (Throwable $exception) {
            $this->annulerTransaction();
            throw $exception;
        }

        try {
            $this->envoyerLienVerification($email, $nom, $verificationToken, false);
        } catch (Throwable $exception) {
            error_log('Envoi du lien de vérification impossible : ' . $exception->getMessage());
            return [
                'status' => 503,
                'body' => [
                    'ok' => false,
                    'message' => 'Le compte est créé, mais le courriel n’a pas pu être envoyé. Vous pourrez demander un nouvel envoi.',
                    'redirect' => '/resend-verification',
                ],
            ];
        }

        return [
            'status' => 201,
            'body' => [
                'ok' => true,
                'message' => 'Compte créé. Consultez votre courriel pour vérifier votre adresse avant de vous connecter.',
                'redirect' => '/login',
            ],
        ];
    }
    /** @return array{status:int,body:array<string,mixed>,session?:array{token:string,expires_at:int,language:string}} */
    public function connecter(string $email, string $password, string $ip): array
    {
        $email = $this->normaliserEmail($email);

        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if ($password === '') {
            $errors['password'] = 'Saisissez votre mot de passe.';
        }
        if ($errors !== []) {
            return ['status' => 422, 'body' => ['ok' => false, 'message' => 'Vérifiez les champs indiqués.', 'errors' => $errors]];
        }

        $cleEmail = $this->cleTentative('login_email', $email);
        $cleIp = $this->cleTentative('login_ip', $ip);
        if ($this->estBloque($cleEmail) || $this->estBloque($cleIp)) {
            return ['status' => 429, 'body' => ['ok' => false, 'message' => 'Trop de tentatives. Réessayez dans 15 minutes.']];
        }

        $query = $this->db->prepare(
            "SELECT u.id, u.nom, u.email, u.email_verified_at, u.password, COALESCE(r.nom, 'membre') AS role, "
            . "COALESCE(pref.language, 'fr') AS language "
            . 'FROM users u '
            . 'LEFT JOIN user_roles ur ON ur.user_id = u.id '
            . 'LEFT JOIN roles r ON r.id = ur.role_id '
            . 'LEFT JOIN user_preferences pref ON pref.user_id = u.id '
            . 'WHERE u.email = :email AND u.supprime_le IS NULL'
        );
        $query->execute(['email' => $email]);
        $user = $query->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $this->enregistrerEchec($cleEmail);
            $this->enregistrerEchec($cleIp);
            (new AuditLog($this->db))->insertAuditLog(
                'Connexion echoue',
                sprintf('Échec de connexion pour %s depuis %s.', $email, $ip)
            );
            return ['status' => 401, 'body' => ['ok' => false, 'message' => 'Adresse e-mail ou mot de passe incorrect.']];
        }

        if ($user['email_verified_at'] === null) {
            return [
                'status' => 403,
                'body' => [
                    'ok' => false,
                    'message' => 'Vérifiez votre adresse e-mail avant de vous connecter.',
                    'redirect' => '/resend-verification',
                ],
            ];
        }

        if (password_needs_rehash($user['password'], $this->algorithmeHachage())) {
            $this->db->prepare('UPDATE users SET password = :password WHERE id = :id')
                ->execute(['password' => $this->hasherMotDePasse($password), 'id' => $user['id']]);
        }

        $this->effacerEchecs($cleEmail);
        $this->effacerEchecs($cleIp);

        $session = $this->creerSession((int) $user['id']);
        $session['language'] = (string) $user['language'];
        return [
            'status' => 200,
            'body' => ['ok' => true, 'message' => 'Connexion réussie.', 'redirect' => '/voitures'],
            'session' => $session,
        ];
    }

    /** @return array{status:int,body:array<string,mixed>} */
    public function renvoyerLienVerification(string $email): array
    {
        $email = $this->normaliserEmail($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 202, 'body' => ['ok' => true, 'message' => 'Si cette adresse attend une vérification, un lien sera envoyé.']];
        }

        $query = $this->db->prepare(
            'SELECT id, nom FROM users WHERE email = :email AND email_verified_at IS NULL'
        );
        $query->execute(['email' => $email]);
        $user = $query->fetch();
        if (!$user) {
            return ['status' => 202, 'body' => ['ok' => true, 'message' => 'Si cette adresse attend une vérification, un lien sera envoyé.']];
        }

        $recent = $this->db->prepare(
            "SELECT created_at FROM email_verifications
             WHERE user_id = :user_id AND purpose = 'signup'"
        );
        $recent->execute(['user_id' => $user['id']]);
        if ((int) $recent->fetchColumn() > time() - 60) {
            return ['status' => 202, 'body' => ['ok' => true, 'message' => 'Si cette adresse attend une vérification, un lien sera envoyé.']];
        }

        $this->db->beginTransaction();
        try {
            $token = $this->creerJetonEmail((int) $user['id'], $email, 'signup');
            $this->db->commit();
        } catch (Throwable $exception) {
            $this->annulerTransaction();
            throw $exception;
        }

        try {
            $this->envoyerLienVerification($email, (string) $user['nom'], $token, false);
        } catch (Throwable $exception) {
            error_log('Envoi du lien de vérification impossible : ' . $exception->getMessage());
        }

        return ['status' => 202, 'body' => ['ok' => true, 'message' => 'Si cette adresse attend une vérification, un lien sera envoyé.']];
    }

    public function verifierAdresseEmail(string $token): bool
    {
        if (strlen($token) !== 64 || !ctype_xdigit($token)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $query = $this->db->prepare(
                'SELECT user_id, email, purpose FROM email_verifications '
                . 'WHERE token_hash = :token_hash AND expires_at > :now'
            );
            $query->execute(['token_hash' => hash('sha256', $token), 'now' => time()]);
            $verification = $query->fetch();
            if (!$verification) {
                $this->db->rollBack();
                return false;
            }

            if ($verification['purpose'] === 'signup') {
                $update = $this->db->prepare(
                    'UPDATE users SET email_verified_at = CURRENT_TIMESTAMP '
                    . 'WHERE id = :id AND email = :email AND email_verified_at IS NULL'
                );
                $update->execute(['id' => $verification['user_id'], 'email' => $verification['email']]);
            } else {
                $update = $this->db->prepare(
                    'UPDATE users SET email = :email, email_verified_at = CURRENT_TIMESTAMP WHERE id = :id'
                );
                $update->execute(['email' => $verification['email'], 'id' => $verification['user_id']]);
            }

            if ($update->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->prepare('DELETE FROM email_verifications WHERE user_id = :user_id')
                ->execute(['user_id' => $verification['user_id']]);
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            $this->annulerTransaction();
            if ($exception instanceof PDOException && str_contains(strtolower($exception->getMessage()), 'unique')) {
                return false;
            }
            throw $exception;
        }
    }

    /** @return array{status:int,body:array<string,mixed>} */
    public function demanderChangementEmail(int $userId, string $nouvelEmail): array
    {
        $nouvelEmail = $this->normaliserEmail($nouvelEmail);
        if (!filter_var($nouvelEmail, FILTER_VALIDATE_EMAIL) || strlen($nouvelEmail) > 254) {
            return ['status' => 422, 'body' => ['ok' => false, 'message' => 'Saisissez une adresse e-mail valide.', 'errors' => ['email' => 'Adresse e-mail invalide.']]];
        }

        $current = $this->db->prepare('SELECT nom, email FROM users WHERE id = :id');
        $current->execute(['id' => $userId]);
        $user = $current->fetch();
        if (!$user) {
            return ['status' => 404, 'body' => ['ok' => false, 'message' => 'Compte introuvable.']];
        }
        if ($nouvelEmail === $user['email']) {
            return ['status' => 422, 'body' => ['ok' => false, 'message' => 'Cette adresse est déjà celle du compte.', 'errors' => ['email' => 'Saisissez une autre adresse.']]];
        }

        $this->db->prepare('DELETE FROM email_verifications WHERE expires_at <= :now')->execute(['now' => time()]);
        $occupee = $this->db->prepare('SELECT 1 FROM users WHERE email = :email');
        $occupee->execute(['email' => $nouvelEmail]);
        $enAttente = $this->db->prepare('SELECT 1 FROM email_verifications WHERE email = :email AND user_id != :user_id');
        $enAttente->execute(['email' => $nouvelEmail, 'user_id' => $userId]);
        if ($occupee->fetchColumn() !== false || $enAttente->fetchColumn() !== false) {
            return ['status' => 409, 'body' => ['ok' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.', 'errors' => ['email' => 'Adresse e-mail déjà utilisée.']]];
        }

        $this->db->beginTransaction();
        try {
            $token = $this->creerJetonEmail($userId, $nouvelEmail, 'email_change');
            $this->db->commit();
        } catch (PDOException $exception) {
            $this->annulerTransaction();
            if (str_contains(strtolower($exception->getMessage()), 'unique')) {
                return ['status' => 409, 'body' => ['ok' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.', 'errors' => ['email' => 'Adresse e-mail déjà utilisée.']]];
            }
            throw $exception;
        } catch (Throwable $exception) {
            $this->annulerTransaction();
            throw $exception;
        }

        try {
            $this->envoyerLienVerification($nouvelEmail, (string) $user['nom'], $token, true);
        } catch (Throwable $exception) {
            error_log('Envoi du lien de changement d’adresse impossible : ' . $exception->getMessage());
            return ['status' => 503, 'body' => ['ok' => false, 'message' => 'Le lien n’a pas pu être envoyé. Votre adresse actuelle est conservée. Réessayez.']];
        }

        return ['status' => 202, 'body' => ['ok' => true, 'message' => 'Un lien de confirmation a été envoyé à la nouvelle adresse. L’adresse actuelle reste active jusque-là.']];
    }

    /** @return array{status:int,body:array<string,mixed>} */
    public function autoriserReinitialisation(string $email, string $telephone, string $ip): array
    {
        $email = $this->normaliserEmail($email);
        $telephone = trim($telephone);

        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if (!$this->telephoneValide($telephone)) {
            $errors['telephone'] = 'Saisissez un numéro de téléphone valide.';
        }
        if ($errors !== []) {
            return ['status' => 422, 'body' => ['ok' => false, 'message' => 'Vérifiez les champs indiqués.', 'errors' => $errors]];
        }

        $cleEmail = $this->cleTentative('forgot_email', $email);
        $cleIp = $this->cleTentative('forgot_ip', $ip);
        if ($this->estBloque($cleEmail) || $this->estBloque($cleIp)) {
            return ['status' => 429, 'body' => ['ok' => false, 'message' => 'Trop de tentatives. Réessayez dans 15 minutes.']];
        }

        $query = $this->db->prepare('SELECT id, telephone FROM users WHERE email = :email');
        $query->execute(['email' => $email]);
        $user = $query->fetch();

        if (!$user || $this->normaliserTelephone((string) $user['telephone']) !== $this->normaliserTelephone($telephone)) {
            $this->enregistrerEchec($cleEmail);
            $this->enregistrerEchec($cleIp);
            return ['status' => 401, 'body' => ['ok' => false, 'message' => 'Adresse e-mail ou téléphone incorrect.']];
        }

        $this->effacerEchecs($cleEmail);
        $this->effacerEchecs($cleIp);

        $token = bin2hex(random_bytes(32));
        $this->db->prepare('DELETE FROM reinitialisations_mdp WHERE user_id = :user_id AND used_at IS NULL')
            ->execute(['user_id' => $user['id']]);
        $this->db->prepare(
            'INSERT INTO reinitialisations_mdp (token_hash, user_id, expires_at, created_at) '
            . 'VALUES (:token_hash, :user_id, :expires_at, :created_at)'
        )->execute([
            'token_hash' => hash('sha256', $token),
            'user_id' => $user['id'],
            'expires_at' => time() + 900,
            'created_at' => time(),
        ]);

        return [
            'status' => 200,
            'body' => [
                'ok' => true,
                'message' => 'Vérification réussie.',
                'redirect' => '/reset-password?token=' . rawurlencode($token),
            ],
        ];
    }

    public function jetonReinitialisationValide(string $token): bool
    {
        return $this->trouverUtilisateurParJetonReinit($token) !== null;
    }

    /** @return array{status:int,body:array<string,mixed>} */
    public function reinitialiserMotDePasse(string $token, string $password, string $confirmation, string $ip): array
    {
        $errors = $this->validerMotDePasse($password, $confirmation);
        if ($errors !== []) {
            return ['status' => 422, 'body' => ['ok' => false, 'message' => 'Vérifiez les champs indiqués.', 'errors' => $errors]];
        }

        $cleIp = $this->cleTentative('reset_ip', $ip);
        if ($this->estBloque($cleIp)) {
            return ['status' => 429, 'body' => ['ok' => false, 'message' => 'Trop de tentatives. Réessayez dans 15 minutes.']];
        }

        $userId = $this->trouverUtilisateurParJetonReinit($token);
        if ($userId === null) {
            $this->enregistrerEchec($cleIp);
            return ['status' => 400, 'body' => ['ok' => false, 'message' => 'Autorisation invalide ou expirée. Recommencez.']];
        }

        $this->db->beginTransaction();
        try {
            $consume = $this->db->prepare(
                'UPDATE reinitialisations_mdp SET used_at = :now '
                . 'WHERE token_hash = :token_hash AND expires_at > :now AND used_at IS NULL'
            );
            $consume->execute(['now' => time(), 'token_hash' => hash('sha256', $token)]);
            if ($consume->rowCount() !== 1) {
                $this->db->rollBack();
                return ['status' => 400, 'body' => ['ok' => false, 'message' => 'Autorisation invalide ou expirée. Recommencez.']];
            }

            $this->db->prepare('UPDATE users SET password = :password WHERE id = :id')
                ->execute(['password' => $this->hasherMotDePasse($password), 'id' => $userId]);
            $this->db->prepare('UPDATE sessions_utilisateur SET revoked_at = :now WHERE user_id = :user_id AND revoked_at IS NULL')
                ->execute(['now' => time(), 'user_id' => $userId]);

            $this->db->commit();
        } catch (Throwable $exception) {
            $this->annulerTransaction();
            throw $exception;
        }

        return ['status' => 200, 'body' => ['ok' => true, 'message' => 'Mot de passe modifié. Vous pouvez vous connecter.', 'redirect' => '/login']];
    }

    /** @return array{id:int,nom:string,email:string,email_verified_at:string,pending_email:?string,role:string,language:string,notifications_enabled:int}|null */
    public function utilisateurConnecte(string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        $claims = $this->jwt->verifier($token);
        if ($claims === null) {
            return null;
        }

        $query = $this->db->prepare(
            "SELECT u.id, u.nom, u.email, u.email_verified_at, "
            . "(SELECT ev.email FROM email_verifications ev WHERE ev.user_id = u.id "
            . "AND ev.purpose = 'email_change' AND ev.expires_at > :pending_now LIMIT 1) AS pending_email, "
            . "COALESCE(r.nom, 'membre') AS role, "
            . "COALESCE(pref.language, 'fr') AS language, "
            . "COALESCE(pref.notifications_enabled, 1) AS notifications_enabled "
            . 'FROM sessions_utilisateur s '
            . 'JOIN users u ON u.id = s.user_id '
            . 'LEFT JOIN user_roles ur ON ur.user_id = u.id '
            . 'LEFT JOIN roles r ON r.id = ur.role_id '
            . 'LEFT JOIN user_preferences pref ON pref.user_id = u.id '
            . 'WHERE s.token_hash = :token_hash AND s.user_id = :user_id '
            . 'AND s.revoked_at IS NULL AND s.expires_at > :now AND u.email_verified_at IS NOT NULL AND u.supprime_le IS NULL'
        );
        $query->execute([
            'token_hash' => hash('sha256', $token),
            'user_id' => (int) $claims['sub'],
            'now' => time(),
            'pending_now' => time(),
        ]);

        $user = $query->fetch();
        if (!$user) {
            return null;
        }

        $user['id'] = (int) $user['id'];
        return $user;
    }

    public function deconnecter(string $token): void
    {
        if ($token === '') {
            return;
        }

        $this->db->prepare(
            'UPDATE sessions_utilisateur SET revoked_at = :now WHERE token_hash = :token_hash AND revoked_at IS NULL'
        )->execute(['now' => time(), 'token_hash' => hash('sha256', $token)]);
    }

    /** @return array{status:int,body:array<string,mixed>} */
    public function modifierProfil(int $userId, string $nom): array
    {
        $nom = trim($nom);
        $errors = [];
        if ($nom === '' || mb_strlen($nom) > 120) {
            $errors['nom'] = 'Saisissez un nom (120 caractères maximum).';
        }
        if ($errors !== []) {
            return ['status' => 422, 'body' => ['ok' => false, 'message' => 'Vérifiez les champs indiqués.', 'errors' => $errors]];
        }

        $stmt = $this->db->prepare('UPDATE users SET nom = :nom WHERE id = :id');
        $stmt->execute(['nom' => $nom, 'id' => $userId]);
        if ($stmt->rowCount() === 0) {
            $exists = $this->db->prepare('SELECT 1 FROM users WHERE id = :id');
            $exists->execute(['id' => $userId]);
            if ($exists->fetchColumn() === false) {
                return ['status' => 404, 'body' => ['ok' => false, 'message' => 'Compte introuvable.']];
            }
        }

        return ['status' => 200, 'body' => ['ok' => true, 'message' => 'Votre profil a été modifié.', 'redirect' => '/account']];
    }

    /** @return array{status:int,body:array<string,mixed>} */
    public function changerMotDePasse(int $userId, string $ancien, string $nouveau, string $confirmation): array
    {
        $errors = $this->validerMotDePasse($nouveau, $confirmation);
        $stmt = $this->db->prepare('SELECT password FROM users WHERE id = :id');
        $stmt->execute(['id' => $userId]);
        $hash = $stmt->fetchColumn();
        if ($hash === false) {
            return ['status' => 404, 'body' => ['ok' => false, 'message' => 'Compte introuvable.']];
        }
        if ($ancien === '' || !password_verify($ancien, (string) $hash)) {
            $errors['ancien_password'] = 'L’ancien mot de passe est incorrect.';
        }
        if ($errors !== []) {
            return ['status' => 422, 'body' => ['ok' => false, 'message' => 'Vérifiez les champs indiqués.', 'errors' => $errors]];
        }

        $this->db->prepare('UPDATE users SET password = :password WHERE id = :id')
            ->execute(['password' => $this->hasherMotDePasse($nouveau), 'id' => $userId]);
        return ['status' => 200, 'body' => ['ok' => true, 'message' => 'Votre mot de passe a été modifié.']];
    }

    /** @return array{token:string,expires_at:int} */
    private function creerSession(int $userId): array
    {
        $issued = $this->jwt->creer($userId);

        $this->db->prepare(
            'INSERT INTO sessions_utilisateur (token_hash, user_id, expires_at, created_at) '
            . 'VALUES (:token_hash, :user_id, :expires_at, :created_at)'
        )->execute([
            'token_hash' => hash('sha256', $issued['token']),
            'user_id' => $userId,
            'expires_at' => $issued['expires_at'],
            'created_at' => time(),
        ]);

        return $issued;
    }

    private function creerJetonEmail(int $userId, string $email, string $purpose): string
    {
        $this->db->prepare('DELETE FROM email_verifications WHERE user_id = :user_id AND purpose = :purpose')
            ->execute(['user_id' => $userId, 'purpose' => $purpose]);

        $token = bin2hex(random_bytes(32));
        $this->db->prepare(
            'INSERT INTO email_verifications (token_hash, user_id, email, purpose, expires_at, created_at) '
            . 'VALUES (:token_hash, :user_id, :email, :purpose, :expires_at, :created_at)'
        )->execute([
            'token_hash' => hash('sha256', $token),
            'user_id' => $userId,
            'email' => $email,
            'purpose' => $purpose,
            'expires_at' => time() + 86400,
            'created_at' => time(),
        ]);

        return $token;
    }

    private function envoyerLienVerification(string $email, string $nom, string $token, bool $changement): void
    {
        $url = $this->config['app_url'] . '/verify-email?token=' . rawurlencode($token);
        $sujet = $changement ? 'Confirmez votre nouvelle adresse e-mail' : 'Vérifiez votre adresse e-mail';
        $action = $changement
            ? 'Confirmez cette nouvelle adresse. Votre adresse actuelle restera utilisée jusque-là.'
            : 'Confirmez votre adresse e-mail pour activer votre compte.';
        $nomHtml = htmlspecialchars($nom, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $urlHtml = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $texte = "Bonjour {$nom},\n\n{$action}\n\n{$url}\n\nCe lien expire dans 24 heures.";
        $html = '<p>Bonjour ' . $nomHtml . ',</p><p>' . htmlspecialchars($action, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</p><p><a href="' . $urlHtml . '">Confirmer mon adresse e-mail</a></p><p>Ce lien expire dans 24 heures.</p>';
        $this->mailer->envoyer($email, $nom, $sujet, $texte, $html);
    }

    private function trouverUtilisateurParJetonReinit(string $token): ?int
    {
        if (strlen($token) !== 64 || !ctype_xdigit($token)) {
            return null;
        }

        $query = $this->db->prepare(
            'SELECT user_id FROM reinitialisations_mdp '
            . 'WHERE token_hash = :token_hash AND expires_at > :now AND used_at IS NULL'
        );
        $query->execute(['token_hash' => hash('sha256', $token), 'now' => time()]);
        $userId = $query->fetchColumn();

        return $userId === false ? null : (int) $userId;
    }

    /** @return array<string,string> */
    private function validerInscription(string $nom, string $email, string $telephone, string $password, string $confirmation): array
    {
        $errors = $this->validerMotDePasse($password, $confirmation);

        if ($nom === '' || mb_strlen($nom) > 120) {
            $errors['nom'] = 'Saisissez un nom (120 caractères maximum).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if (!$this->telephoneValide($telephone)) {
            $errors['telephone'] = 'Saisissez un numéro de téléphone valide.';
        }

        return $errors;
    }

    /** @return array<string,string> */
    private function validerMotDePasse(string $password, string $confirmation): array
    {
        $errors = [];
        if (strlen($password) < 6 || strlen($password) > 128) {
            $errors['password'] = 'Le mot de passe doit contenir entre 6 et 128 caractères.';
        }
        if ($password !== $confirmation) {
            $errors['confirm_password'] = 'Les mots de passe ne correspondent pas.';
        }
        return $errors;
    }

    private function telephoneValide(string $telephone): bool
    {
        $chiffres = $this->normaliserTelephone($telephone);
        return strlen($chiffres) >= 6 && strlen($chiffres) <= 20 && ctype_digit($chiffres);
    }

    private function normaliserTelephone(string $telephone): string
    {
        return str_replace([' ', '+', '-', '.', '(', ')'], '', trim($telephone));
    }

    private function hasherMotDePasse(string $password): string
    {
        return password_hash($password, $this->algorithmeHachage());
    }

    private function algorithmeHachage(): string|int
    {
        return PASSWORD_DEFAULT;
    }

    private function estBloque(string $cle): bool
    {
        $query = $this->db->prepare('SELECT bloque_jusqua FROM tentatives_connexion WHERE cle = :cle');
        $query->execute(['cle' => $cle]);
        $bloqueJusqua = $query->fetchColumn();

        return $bloqueJusqua !== false && $bloqueJusqua !== null && (int) $bloqueJusqua > time();
    }

    private function enregistrerEchec(string $cle): void
    {
        $now = time();
        $query = $this->db->prepare('SELECT nb_echecs, debut_fenetre FROM tentatives_connexion WHERE cle = :cle');
        $query->execute(['cle' => $cle]);
        $ligne = $query->fetch();

        $dansFenetre = $ligne && ((int) $ligne['debut_fenetre'] + self::DUREE_FENETRE > $now);
        $nbEchecs = $dansFenetre ? (int) $ligne['nb_echecs'] + 1 : 1;
        $debutFenetre = $dansFenetre ? (int) $ligne['debut_fenetre'] : $now;
        $bloqueJusqua = $nbEchecs >= self::MAX_TENTATIVES ? $now + self::DUREE_FENETRE : null;

        $this->db->prepare(
            'INSERT INTO tentatives_connexion (cle, nb_echecs, debut_fenetre, bloque_jusqua) '
            . 'VALUES (:cle, :nb_echecs, :debut_fenetre, :bloque_jusqua) '
            . 'ON CONFLICT(cle) DO UPDATE SET '
            . 'nb_echecs = excluded.nb_echecs, debut_fenetre = excluded.debut_fenetre, bloque_jusqua = excluded.bloque_jusqua'
        )->execute([
            'cle' => $cle,
            'nb_echecs' => $nbEchecs,
            'debut_fenetre' => $debutFenetre,
            'bloque_jusqua' => $bloqueJusqua,
        ]);
    }

    private function effacerEchecs(string $cle): void
    {
        $this->db->prepare('DELETE FROM tentatives_connexion WHERE cle = :cle')->execute(['cle' => $cle]);
    }

    private function cleTentative(string $scope, string $valeur): string
    {
        return $scope . ':' . hash_hmac('sha256', $this->normaliserEmail($valeur), $this->config['jwt_secret']);
    }

    private function normaliserEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private function annulerTransaction(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }
}
