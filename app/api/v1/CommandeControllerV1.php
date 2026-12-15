<?php

declare(strict_types=1);

namespace App\api\v1;

use App\Model\Commande;
use App\Model\LigneCommande;
use App\Model\Voiture;
use App\Model\Modele;
use App\Model\Categorie;
use App\Model\Marque;
use flight\Engine;


class CommandeControllerV1
{
    public function __construct(private Engine $app)
    {
    }

    public function database(): void
    {
        $pdo = $this->app->get('db');
        $this->app->json([
            'status' => 'ok',
            'database' => $pdo->query('SELECT 1')->fetchColumn() === 1 ? 'connected' : 'error',
        ]);
    }
}
