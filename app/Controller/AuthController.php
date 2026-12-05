<?php
declare(strict_types=1);

namespace App\Controller;

use App\Middleware\AuthMiddleware;
use App\Service\AuthMailService;
use App\Service\JwtService;
use flight\Engine;
use PDO;
use PDOException;
use Throwable;

final class AuthController
{
    private PDO $db;
    private JwtService $jwt;
    private AuthMailService $mail;
    private AuthMiddleware $authMiddleware;
    private string $jwtSecret;
    private string $environment;
    private string $appUrl;

    public function __construct(private Engine $app)
    {
        $this->db = $app->get('db');
        $auth = $app->get('config')['auth'];
        $this->jwtSecret = $auth['jwt_secret'];
        $this->jwt = new JwtService($auth['jwt_secret'], $auth['jwt_ttl'], $auth['issuer']);
        $this->environment = $auth['environment'];
        $this->appUrl = $auth['app_url'];
        $this->mail = new AuthMailService($auth['environment'], $auth['mail_from'], PROJECT_ROOT . '/var/mail.log');
        $this->authMiddleware = new AuthMiddleware($app);
    }

    public function loginForm(): void
    {
        $this->app->render('auth/login');
    }

    public function signupForm(): void
    {
        $this->app->render('auth/signup');
    }

    public function forgotForm(): void
    {
        $this->app->render('auth/forgot-password');
    }

    public function resetForm(): void
    {
        $token = (string) ($this->app->request()->query->token ?? '');
        if ($this->findResetUserId($token) === null) {
            $this->app->render('auth/message', [
                'message' => 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.',
            ]);
            return;
        }
        $this->app->render('auth/reset-password', ['token' => $token]);
    }

    public function signup(): void
    {
        $data = $this->app->request()->data;
        $nom = trim((string) ($data->nom ?? ''));
        $email = $this->normalizeEmail((string) ($data->email ?? ''));
        $telephone = trim((string) ($data->telephone ?? ''));
        $password = (string) ($data->password ?? '');
        $confirmation = (string) ($data->confirm_password ?? '');
        $errors = [];

        if ($nom === '' || mb_strlen($nom) > 120) {
            $errors['nom'] = 'Saisissez un nom (120 caractères maximum).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if (!preg_match('/^[0-9+().\-\s]{6,30}$/', $telephone)) {
            $errors['telephone'] = 'Saisissez un numéro de téléphone valide.';
        }
        if (strlen($password) < 12 || strlen($password) > 128) {
            $errors['password'] = 'Le mot de passe doit contenir entre 12 et 128 caractères.';
        }
        if ($password !== $confirmation) {
            $errors['confirm_password'] = 'Les mots de passe ne correspondent pas.';
        }
        if ($errors !== []) {
            $this->json(['ok' => false, 'message' => 'Vérifiez les champs indiqués.', 'errors' => $errors], 422);
            return;
        }

        try {
            $this->db->beginTransaction();
            $insert = $this->db->prepare(
                'INSERT INTO users (nom, email, password, telephone) VALUES (:nom, :email, :password, :telephone)'
            );
            $insert->execute([
                'nom' => $nom,
                'email' => $email,
                'password' => $this->hashPassword($password),
                'telephone' => $telephone,
            ]);
            $userId = (int) $this->db->lastInsertId();
            $token = bin2hex(random_bytes(32));
            $verification = $this->db->prepare(
                'INSERT INTO auth_email_verification_tokens (user_id, token_hash, expires_at) '
                . 'VALUES (:user_id, :token_hash, :expires_at)'
            );
            $verification->execute([
                'user_id' => $userId,
                'token_hash' => hash('sha256', $token),
                'expires_at' => time() + 86400,
            ]);
            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($exception->getCode() === '23000' || str_contains(strtolower($exception->getMessage()), 'unique')) {
                $this->json([
                    'ok' => false,
                    'message' => 'Impossible de créer ce compte. Vérifiez les informations saisies.',
                ], 409);
                return;
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $url = $this->appUrl . '/verify-email?token=' . rawurlencode($token);
        $this->mail->sendLink($email, 'Vérifiez votre adresse e-mail — Library', $url, 'Ouvrez ce lien pour activer votre compte. Il expire dans 24 heures.');
        $this->json([
            'ok' => true,
            'message' => 'Compte créé. Vérifiez votre adresse e-mail pour l’activer.',
        ], 201);
    }

    public function login(): void
    {
        $data = $this->app->request()->data;
        $email = $this->normalizeEmail((string) ($data->email ?? ''));
        $password = (string) ($data->password ?? '');
        $ip = $this->clientIp();

        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if ($password === '') {
            $errors['password'] = 'Saisissez votre mot de passe.';
        }
        if ($errors !== []) {
            $this->json([
                'ok' => false,
                'message' => 'Vérifiez les champs indiqués.',
                'errors' => $errors,
            ], 422);
            return;
        }
        if ($this->isLimited('login_email', $email) || $this->isLimited('login_ip', $ip)) {
            $this->json(['ok' => false, 'message' => 'Trop de tentatives. Réessayez dans 15 minutes.'], 429);
            return;
        }

        $query = $this->db->prepare('SELECT id, nom, email, password, role FROM users WHERE email = :email');
        $query->execute(['email' => $email]);
        $user = $query->fetch();

        if (!$user) {
            password_verify($password, $this->dummyPasswordHash());
            $this->recordFailure('login_email', $email);
            $this->recordFailure('login_ip', $ip);
            $this->json(['ok' => false, 'message' => 'Adresse e-mail ou mot de passe incorrect.'], 401);
            return;
        }

        if (!password_verify($password, $user['password'])) {
            $this->recordFailure('login_email', $email);
            $this->recordFailure('login_ip', $ip);
            $this->json(['ok' => false, 'message' => 'Adresse e-mail ou mot de passe incorrect.'], 401);
            return;
        }

        $verification = $this->db->prepare(
            'SELECT verified_at FROM auth_email_verification_tokens WHERE user_id = :user_id'
        );
        $verification->execute(['user_id' => $user['id']]);
        $verifiedAt = $verification->fetchColumn();
        if ($verifiedAt === false || $verifiedAt === null) {
            // Do not issue a session until the account's email address is verified.
            $this->json(['ok' => false, 'message' => 'Vérifiez votre adresse e-mail avant de vous connecter.'], 403);
            return;
        }

        if (password_needs_rehash($user['password'], $this->passwordAlgorithm(), $this->passwordOptions())) {
            $update = $this->db->prepare('UPDATE users SET password = :password WHERE id = :id');
            $update->execute(['password' => $this->hashPassword($password), 'id' => $user['id']]);
        }

        $this->clearFailures('login_email', $email);
        $this->clearFailures('login_ip', $ip);
        $this->startSession((int) $user['id']);
        $this->json(['ok' => true, 'message' => 'Connexion réussie.', 'redirect' => '/account']);
    }

    public function forgotPassword(): void
    {
        $data = $this->app->request()->data;
        $email = $this->normalizeEmail((string) ($data->email ?? ''));
        $ip = $this->clientIp();
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['ok' => false, 'message' => 'Saisissez une adresse e-mail valide.', 'errors' => ['email' => 'Adresse e-mail invalide.']], 422);
            return;
        }
        if ($this->isLimited('forgot_email', $email) || $this->isLimited('forgot_ip', $ip)) {
            $this->json(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans 15 minutes.'], 429);
            return;
        }
        $this->recordFailure('forgot_email', $email);
        $this->recordFailure('forgot_ip', $ip);

        $query = $this->db->prepare('SELECT id, email FROM users WHERE email = :email');
        $query->execute(['email' => $email]);
        $user = $query->fetch();
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $this->db->prepare('DELETE FROM auth_password_reset_tokens WHERE user_id = :user_id AND used_at IS NULL')
                ->execute(['user_id' => $user['id']]);
            $insert = $this->db->prepare(
                'INSERT INTO auth_password_reset_tokens (token_hash, user_id, expires_at, created_at) '
                . 'VALUES (:token_hash, :user_id, :expires_at, :created_at)'
            );
            $insert->execute([
                'token_hash' => hash('sha256', $token),
                'user_id' => $user['id'],
                'expires_at' => time() + 1200,
                'created_at' => time(),
            ]);
            $url = $this->appUrl . '/reset-password?token=' . rawurlencode($token);
            $this->mail->sendLink($user['email'], 'Réinitialisation du mot de passe — Library', $url, 'Ouvrez ce lien pour choisir un nouveau mot de passe. Il expire dans 20 minutes.');
        }

        // Same response whether or not this address belongs to an account.
        $this->json([
            'ok' => true,
            'message' => 'Si un compte correspond à cette adresse, un lien de réinitialisation va être envoyé.',
        ], 202);
    }

    public function resetPassword(): void
    {
        $data = $this->app->request()->data;
        $token = (string) ($data->token ?? '');
        $password = (string) ($data->password ?? '');
        $confirmation = (string) ($data->confirm_password ?? '');
        $errors = [];

        if (strlen($password) < 12 || strlen($password) > 128) {
            $errors['password'] = 'Le mot de passe doit contenir entre 12 et 128 caractères.';
        }
        if ($password !== $confirmation) {
            $errors['confirm_password'] = 'Les mots de passe ne correspondent pas.';
        }
        if ($errors !== []) {
            $this->json(['ok' => false, 'message' => 'Vérifiez les champs indiqués.', 'errors' => $errors], 422);
            return;
        }

        $ip = $this->clientIp();
        if ($this->isLimited('reset_ip', $ip)) {
            $this->json(['ok' => false, 'message' => 'Trop de tentatives. Réessayez dans 15 minutes.'], 429);
            return;
        }

        $userId = $this->findResetUserId($token);
        if ($userId === null) {
            $this->recordFailure('reset_ip', $ip);
            $this->json(['ok' => false, 'message' => 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.'], 400);
            return;
        }

        $this->db->beginTransaction();
        try {
            $tokenHash = hash('sha256', $token);
            $consume = $this->db->prepare(
                'UPDATE auth_password_reset_tokens SET used_at = :now '
                . 'WHERE token_hash = :token_hash AND expires_at > :now AND used_at IS NULL'
            );
            $consume->execute(['now' => time(), 'token_hash' => $tokenHash]);
            if ($consume->rowCount() !== 1) {
                $this->db->rollBack();
                $this->json(['ok' => false, 'message' => 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.'], 400);
                return;
            }
            $update = $this->db->prepare('UPDATE users SET password = :password WHERE id = :id');
            $update->execute(['password' => $this->hashPassword($password), 'id' => $userId]);
            $revoke = $this->db->prepare('UPDATE auth_sessions SET revoked_at = :now WHERE user_id = :user_id AND revoked_at IS NULL');
            $revoke->execute(['now' => time(), 'user_id' => $userId]);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->json(['ok' => true, 'message' => 'Mot de passe modifié. Vous pouvez vous connecter.', 'redirect' => '/login']);
    }

    public function verifyEmail(): void
    {
        $token = (string) ($this->app->request()->query->token ?? '');
        $message = 'Ce lien de vérification est invalide ou a expiré.';
        if (preg_match('/^[a-f0-9]{64}$/', $token) === 1) {
            $update = $this->db->prepare(
                'UPDATE auth_email_verification_tokens SET verified_at = :now '
                . 'WHERE token_hash = :token_hash AND expires_at > :now AND verified_at IS NULL'
            );
            $update->execute(['now' => time(), 'token_hash' => hash('sha256', $token)]);
            if ($update->rowCount() === 1) {
                $message = 'Adresse e-mail vérifiée. Vous pouvez maintenant vous connecter.';
            }
        }
        $this->app->render('auth/message', ['message' => $message]);
    }

    public function account(): void
    {
        $user = $this->authMiddleware->requireAuthenticated(true);
        if ($user === null) {
            return;
        }
        $this->app->render('auth/account', ['user' => $user]);
    }

    public function session(): void
    {
        $user = $this->authMiddleware->requireAuthenticated(false);
        if ($user === null) {
            return;
        }
        $this->json(['ok' => true, 'user' => $user]);
    }

    public function logout(): void
    {
        $token = $this->authMiddleware->extractToken();
        if ($token !== '') {
            $statement = $this->db->prepare(
                'UPDATE auth_sessions SET revoked_at = :now WHERE token_hash = :token_hash AND revoked_at IS NULL'
            );
            $statement->execute(['now' => time(), 'token_hash' => hash('sha256', $token)]);
        }
        $this->expireCookie();
        $this->json(['ok' => true, 'message' => 'Déconnexion réussie.', 'redirect' => '/login']);
    }

    private function findResetUserId(string $token): ?int
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return null;
        }
        $query = $this->db->prepare(
            'SELECT user_id FROM auth_password_reset_tokens '
            . 'WHERE token_hash = :token_hash AND expires_at > :now AND used_at IS NULL'
        );
        $query->execute(['token_hash' => hash('sha256', $token), 'now' => time()]);
        $userId = $query->fetchColumn();
        return $userId === false ? null : (int) $userId;
    }

    private function startSession(int $userId): void
    {
        $issued = $this->jwt->issue($userId);
        $insert = $this->db->prepare(
            'INSERT INTO auth_sessions (token_hash, user_id, expires_at, created_at) '
            . 'VALUES (:token_hash, :user_id, :expires_at, :created_at)'
        );
        $insert->execute([
            'token_hash' => hash('sha256', $issued['token']),
            'user_id' => $userId,
            'expires_at' => $issued['expires_at'],
            'created_at' => time(),
        ]);
        setcookie('library_auth', $issued['token'], [
            'expires' => $issued['expires_at'],
            'path' => '/',
            'secure' => $this->environment !== 'development',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }

    private function expireCookie(): void
    {
        setcookie('library_auth', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => $this->environment !== 'development',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }

    private function hashPassword(string $password): string
    {
        $hash = password_hash($password, $this->passwordAlgorithm(), $this->passwordOptions());
        if ($hash === false) {
            throw new \RuntimeException('Le hachage du mot de passe a échoué.');
        }
        return $hash;
    }

    private function passwordAlgorithm(): string|int
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    /** @return array<string,int> */
    private function passwordOptions(): array
    {
        if (defined('PASSWORD_ARGON2ID') && $this->passwordAlgorithm() === PASSWORD_ARGON2ID) {
            return ['memory_cost' => 65536, 'time_cost' => 3, 'threads' => 1];
        }
        return [];
    }

    private function dummyPasswordHash(): string
    {
        static $hash = null;
        if ($hash === null) {
            $hash = $this->hashPassword('mot-de-passe-factice-non-utilisable');
        }
        return $hash;
    }

    private function isLimited(string $scope, string $value): bool
    {
        $key = $this->rateKey($scope, $value);
        $query = $this->db->prepare(
            'SELECT locked_until FROM auth_login_attempts WHERE scope = :scope AND key_hash = :key_hash'
        );
        $query->execute(['scope' => $scope, 'key_hash' => $key]);
        $lockedUntil = $query->fetchColumn();
        return $lockedUntil !== false && $lockedUntil !== null && (int) $lockedUntil > time();
    }

    private function recordFailure(string $scope, string $value): void
    {
        $now = time();
        $key = $this->rateKey($scope, $value);
        $query = $this->db->prepare(
            'SELECT failed_attempts, window_started_at FROM auth_login_attempts '
            . 'WHERE scope = :scope AND key_hash = :key_hash'
        );
        $query->execute(['scope' => $scope, 'key_hash' => $key]);
        $current = $query->fetch();
        $withinWindow = $current && ((int) $current['window_started_at'] + 900 > $now);
        $attempts = $withinWindow ? (int) $current['failed_attempts'] + 1 : 1;
        $windowStart = $withinWindow ? (int) $current['window_started_at'] : $now;
        $lockedUntil = $attempts >= 5 ? $now + 900 : null;

        $upsert = $this->db->prepare(
            'INSERT INTO auth_login_attempts (scope, key_hash, failed_attempts, window_started_at, locked_until) '
            . 'VALUES (:scope, :key_hash, :failed_attempts, :window_started_at, :locked_until) '
            . 'ON CONFLICT(scope, key_hash) DO UPDATE SET '
            . 'failed_attempts = excluded.failed_attempts, '
            . 'window_started_at = excluded.window_started_at, locked_until = excluded.locked_until'
        );
        $upsert->execute([
            'scope' => $scope,
            'key_hash' => $key,
            'failed_attempts' => $attempts,
            'window_started_at' => $windowStart,
            'locked_until' => $lockedUntil,
        ]);
    }

    private function clearFailures(string $scope, string $value): void
    {
        $delete = $this->db->prepare('DELETE FROM auth_login_attempts WHERE scope = :scope AND key_hash = :key_hash');
        $delete->execute(['scope' => $scope, 'key_hash' => $this->rateKey($scope, $value)]);
    }

    private function rateKey(string $scope, string $value): string
    {
        return hash_hmac('sha256', strtolower(trim($value)), $this->jwtSecret);
    }

    private function clientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    }

    private function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    /** @param array<string,mixed> $body */
    private function json(array $body, int $status = 200): void
    {
        $this->app->json($body, $status);
    }
}
