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
    public function create(): void{
        $data = json_decode(Flight::request()->getBody(), true);

        $commande = new Commande(null, 0, '', [], $this->app);
        $commande->setDateCommande($data['date_commande']);
        $commande->setUserId($data['user_id']);
        $commande->setStatut($data['statut']);
        $id = $commande->insertCommandes();
        $erreurs = Commande::valider($data);
        if (!empty($erreurs)) {
            Reponse::erreur($erreurs, 400);
            return;
        }
        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok(['message' => 'Commande créée avec succès', 'commande' => $commande], 201);
    }
    public function update($id): void{
        $data = json_decode(Flight::request()->getBody(), true);

        $commande = new Commande(null, 0, '', [], $this->app);
        $commande->setId($id);
        $commande->setDateCommande($data['date_commande']);
        $commande->setUserId($data['user_id']);
        $commande->setStatut($data['statut']);
        $commande->modifier();
        $erreurs = Commande::valider($data);

        if(!empty($erreurs)) {
            Reponse::erreur($erreurs, 400);
            return;
        }
        Reponse::ok(CommandePresenterV1::presenter(['message' => 'Commande modifiée avec succès', 'commande' => $commande]), 200);
    }
    public function delete($id): void{
        $commande = new Commande(null, 0, '', [], $this->app);
        $commande->setId($id);
        $commande->supprimer();
        Reponse::ok(CommandePresenterV1::presenter(['message' => 'Commande supprimée avec succès']), 204);
    }

    public function lister(): void
    {
        $commandeModel = new Commande(null, 0, '', [], $this->app);
        $liste = $commandeModel->obtenirToutes();
        Reponse::ok(CommandePresenterV1::presenter($liste), 200);
    }

    public function lire($id): void
    {
        $isValidId = filter_var($id, FILTER_VALIDATE_INT);
        $commandeModel = new Commande(null, 0, '', [], $this->app);
        $commande = $commandeModel->obtenirDetails (intval($id),null);

        if ($commande === null || !$isValidId ) {
            Reponse::erreur(CommandePresenterV1::presenter((array)'Commande introuvable'),404);
            return;
        }
        Reponse::ok(CommandePresenterV1::presenter($commande), 200);

    }

}
