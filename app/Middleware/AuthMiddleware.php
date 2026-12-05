<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Service\JwtService;
use flight\Engine;
use PDO;

final class AuthMiddleware
{
    private PDO $db;
    private JwtService $jwt;

    public function __construct(private Engine $app)
    {
        $this->db = $app->get('db');
        $auth = $app->get('config')['auth'];
        $this->jwt = new JwtService($auth['jwt_secret'], $auth['jwt_ttl'], $auth['issuer']);
    }

    public function extractToken(): string
    {
        $cookieToken = (string) ($_COOKIE['library_auth'] ?? '');
        if ($cookieToken !== '') {
            return $cookieToken;
        }

        $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if (preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $header, $matches) === 1) {
            return $matches[1];
        }

        return '';
    }

    /** @return array{id:int,nom:string,email:string,role:string}|null */
    public function authenticatedUser(): ?array
    {
        $token = $this->extractToken();
        if ($token === '') {
            return null;
        }

        $claims = $this->jwt->verify($token);
        if ($claims === null) {
            return null;
        }

        $query = $this->db->prepare(
            'SELECT u.id, u.nom, u.email, u.role FROM auth_sessions s '
            . 'JOIN users u ON u.id = s.user_id '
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

    /** @return array{id:int,nom:string,email:string,role:string}|null */
    public function requireAuthenticated(bool $redirectToLogin = false): ?array
    {
        $user = $this->authenticatedUser();
        if ($user !== null) {
            return $user;
        }

        if ($redirectToLogin) {
            $this->app->redirect('/login');
            return null;
        }

        $this->app->json(['ok' => false, 'message' => 'Session absente ou expirée.'], 401);
        return null;
    }

    /** @return array{id:int,nom:string,email:string,role:string}|null */
    public function requireRole(string ...$roles): ?array
    {
        $user = $this->requireAuthenticated(false);
        if ($user === null) {
            return null;
        }

        if (!in_array($user['role'], $roles, true)) {
            $this->app->json(['ok' => false, 'message' => 'Accès refusé.'], 403);
            return null;
        }

        return $user;
    }
}
