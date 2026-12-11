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
        private array $config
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
            $this->db->prepare(
                'INSERT INTO users (nom, email, password, telephone) VALUES (:nom, :email, :password, :telephone)'
            )->execute([
                'nom' => $nom,
                'email' => $email,
                'password' => $this->hasherMotDePasse($password),
                'telephone' => $telephone,
            ]);

            $userId = (int) $this->db->lastInsertId();
            $roleStmt = $this->db->prepare(
                "INSERT INTO user_roles (user_id, role_id) SELECT :user_id, id FROM roles WHERE nom = 'membre'"
            );
            $roleStmt->execute(['user_id' => $userId]);
            if ($roleStmt->rowCount() !== 1) {
                throw new \RuntimeException("Le rôle par défaut 'membre' est introuvable.");
            }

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

        return [
            'status' => 201,
            'body' => ['ok' => true, 'message' => 'Compte créé. Vous pouvez vous connecter.', 'redirect' => '/login'],
        ];
    }

    /** @return array{status:int,body:array<string,mixed>,session?:array{token:string,expires_at:int}} */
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
            "SELECT u.id, u.nom, u.email, u.password, COALESCE(r.nom, 'membre') AS role "
            . 'FROM users u '
            . 'LEFT JOIN user_roles ur ON ur.user_id = u.id '
            . 'LEFT JOIN roles r ON r.id = ur.role_id '
            . 'WHERE u.email = :email'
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

        if (password_needs_rehash($user['password'], $this->algorithmeHachage())) {
            $this->db->prepare('UPDATE users SET password = :password WHERE id = :id')
                ->execute(['password' => $this->hasherMotDePasse($password), 'id' => $user['id']]);
        }

        $this->effacerEchecs($cleEmail);
        $this->effacerEchecs($cleIp);

        $session = $this->creerSession((int) $user['id']);
        return [
            'status' => 200,
            'body' => ['ok' => true, 'message' => 'Connexion réussie.', 'redirect' => '/voitures'],
            'session' => $session,
        ];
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

    /** @return array{id:int,nom:string,email:string,role:string}|null */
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
            "SELECT u.id, u.nom, u.email, COALESCE(r.nom, 'membre') AS role "
            . 'FROM sessions_utilisateur s '
            . 'JOIN users u ON u.id = s.user_id '
            . 'LEFT JOIN user_roles ur ON ur.user_id = u.id '
            . 'LEFT JOIN roles r ON r.id = ur.role_id '
            . 'WHERE s.token_hash = :token_hash AND s.user_id = :user_id '
            . 'AND s.revoked_at IS NULL AND s.expires_at > :now'
        );
        $query->execute([
            'token_hash' => hash('sha256', $token),
            'user_id' => (int) $claims['sub'],
            'now' => time(),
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
    public function modifierProfil(int $userId, string $nom, string $email): array
    {
        $nom = trim($nom);
        $email = $this->normaliserEmail($email);
        $errors = [];
        if ($nom === '' || mb_strlen($nom) > 120) {
            $errors['nom'] = 'Saisissez un nom (120 caractères maximum).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        } else {
            $stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = :email AND id != :id');
            $stmt->execute(['email' => $email, 'id' => $userId]);
            if ($stmt->fetchColumn() !== false) {
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
        }
        if ($errors !== []) {
            return ['status' => 422, 'body' => ['ok' => false, 'message' => 'Vérifiez les champs indiqués.', 'errors' => $errors]];
        }

        $stmt = $this->db->prepare('UPDATE users SET nom = :nom, email = :email WHERE id = :id');
        $stmt->execute(['nom' => $nom, 'email' => $email, 'id' => $userId]);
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
