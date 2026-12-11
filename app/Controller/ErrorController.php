<?php
declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

final class ErrorController
{
    public function __construct(private Engine $app)
    {
    }

    public function notFound(): void
    {
        $this->app->response()->status(404);
        $authMiddleware = $this->app->get('authMiddleware');

        if ($authMiddleware->estRequeteJson()) {
            $this->app->json(['error' => 'Route introuvable'], 404);
            return;
        }

        $currentUser = $authMiddleware->utilisateurConnecte();
        $this->app->render('errors/404', ['currentUser' => $currentUser]);
    }
}
