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
        $user = $this->authService->utilisateurConnecte($this->extraireJeton());
        if ($user !== null) {
            $this->app->view()->set('currentUser', $user);
        }

        return $user;
    }

    /** @return array{id:int,nom:string,email:string,role:string}|null */
    public function exigerConnexion(bool $rediriger = false): ?array
    {
        $user = $this->utilisateurConnecte();
        if ($user !== null) {
            return $user;
        }

        if ($rediriger && !$this->estRequeteJson()) {
            $this->app->redirect('/login');
            return null;
        }

        $this->app->json(['ok' => false, 'message' => 'Session absente ou expirée.'], 401);
        return null;
    }

    /** @return array{id:int,nom:string,email:string,role:string}|null */
    public function exigerRole(string ...$roles): ?array
    {
        $estJson = $this->estRequeteJson();
        $user = $this->exigerConnexion(!$estJson);
        if ($user === null) {
            return null;
        }

        if (!in_array($user['role'], $roles, true)) {
            if ($estJson) {
                $this->app->json(['ok' => false, 'message' => 'Accès refusé.'], 403);
                return null;
            }

            $this->app->response()->status(403);
            $this->app->render('errors/403', ['currentUser' => $user]);
            return null;
        }

        return $user;
    }

    public function estRequeteJson(): bool
    {
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        $ajaxQuery = (string) ($this->app->request()->query['ajax'] ?? '');

        return str_contains($accept, 'application/json')
            || $requestedWith === 'xmlhttprequest'
            || $ajaxQuery === '1';
    }
}
