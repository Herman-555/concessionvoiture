<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Service\AuthService;
use flight\Engine;

final class AuthMiddleware
{
    public function __construct(
        private Engine $app,
        private AuthService $authService
    ) {
    }

    public function extraireJeton(): string
    {
        $cookie = (string) ($_COOKIE['concession_voiture_auth'] ?? '');
        if ($cookie !== '') {
            return $cookie;
        }

        $header = trim((string) ($_SERVER['HTTP_AUTHORIZATION'] ?? ''));
        if (stripos($header, 'Bearer ') === 0) {
            return trim(substr($header, 7));
        }

        return '';
    }

    /** @return array{id:int,nom:string,email:string,role:string}|null */
    public function utilisateurConnecte(): ?array
    {
        return $this->authService->utilisateurConnecte($this->extraireJeton());
    }

    /** @return array{id:int,nom:string,email:string,role:string}|null */
    public function exigerConnexion(bool $rediriger = false): ?array
    {
        $user = $this->utilisateurConnecte();
        if ($user !== null) {
            return $user;
        }

        if ($rediriger) {
            $this->app->redirect('/login');
            return null;
        }

        $this->app->json(['ok' => false, 'message' => 'Session absente ou expirée.'], 401);
        return null;
    }

    /** @return array{id:int,nom:string,email:string,role:string}|null */
    public function exigerRole(string ...$roles): ?array
    {
        $user = $this->exigerConnexion(false);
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
