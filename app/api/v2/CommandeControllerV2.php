<?php

declare(strict_types=1);

namespace App\api\v2;

use App\Model\Commande;
use flight\Engine;
use App\api\Reponse;


class CommandeControllerV2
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

    public static function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): void
    {
        $commandeModel = new Commande(null, 0, '', [], \Flight::app());

        $filtres = ($statut === null || $statut === '') ? [] : ['statut' => $statut];

        // null (ou < 1) = toutes les lignes ; sinon plafonné à 1000
        $limite   = ($limite === null || $limite < 1) ? null : min($limite, 1000);
        $decalage = max(0, $decalage);

        $resultat = $commandeModel->obtenirToutes('id', 'DESC', $filtres, $limite, $decalage);
        $lignes   = $resultat['lignes'] ?? [];
        $total    = (int) ($resultat['total'] ?? count($lignes));

        // La page n'est qu'une information pour le client (meta)
        $page = $limite === null ? 1 : intdiv($decalage, $limite) + 1;

        Reponse::ok([
            'data' => array_map([CommandePresenterV2::class, 'presenter'], $lignes),
            'meta' => [
                'page'     => $page,
                'limite'   => $limite,
                'decalage' => $limite === null ? 0 : $decalage,
                'total'    => $total,
            ],
        ], 200);
    }
    private function erreurValidation(array $champs): void
    {
        $this->app->json([
            'erreur' => [
                'code' => 'VALIDATION',
                'message' => 'Les paramètres fournis sont invalides.',
                'champs' => $champs,
            ],
        ], 400);
    }

}
