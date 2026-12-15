<?php

declare(strict_types=1);

namespace App\api\v1;

use App\Model\Commande;
use App\Model\LigneCommande;
use flight\Engine;
use App\api\Reponse;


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

    public function lister(): void
    {
        $commandeModel = new Commande(null, 0, '', [], $this->app);
        $liste = $commandeModel->obtenirToutes();
        Reponse::ok($liste, 200);
    }

    public function lire($id): void
    {
        $isValidId = filter_var($id, FILTER_VALIDATE_INT);
        $commandeModel = new Commande(null, 0, '', [], $this->app);
        $commande = $commandeModel->obtenirDetails (intval($id),null);

        if ($commande === null || !$isValidId ) {
            Reponse::erreur((array)'Commande introuvable',404);
            return;
        }
        Reponse::ok($commande, 200);

    }

}
