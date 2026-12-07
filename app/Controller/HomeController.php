<?php
declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

final class HomeController
{
    public function __construct(private Engine $app)
    {
    }

    public function index(): void
    {
        $this->app->json([
            'application' => 'Concession Voiture API',
            'status' => 'ok',
            'routes' => [
                'GET /health/db' => 'Vérifier la connexion à la base',
                'GET /hello/@name' => 'Afficher la page de bienvenue',
            ],
        ]);
    }
}
