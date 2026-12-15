<?php

declare(strict_types=1);

namespace App\api\v1;

use App\Model\Commande;
use App\Model\LigneCommande;
use flight\Engine;
use App\api\Reponse;
use Flight;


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
        if(!is_array($data)){
            Reponse::erreur(['Données invalides', 'donnees' => $data], 400);
            return;
        }

        $commande = new Commande(null, 0, '', [], $this->app);
        $erreurs = Commande::valider($data);$erreurs = Commande::valider($data);
        if(!empty($erreurs)) {
            Reponse::erreur($erreurs, 400);
            return;
        }        $commande->setDateCommande($data['date_commande']);
        $commande->setUserId($data['user_id']);
        $commande->setStatut($data['statut']);
        $id = $commande->insertCommandes();

        error_log("Commande créée avec succès : " . $commande->getId() . " pour l'utilisateur : " . $commande->getUserId());
        Flight::response()->header('Location', "/api/v1/commandes/$id");
        $bodyCommande = [
            'id' => $commande->getId(),
            'date_commande' => $commande->getDateCommande(),
            'user_id' => $commande->getUserId(),
            'statut' => $commande->getStatut()
        ];
        Reponse::ok(['message' => 'Commande créée avec succès', 'commande' => $bodyCommande], 201);
    }
    public function update($id): void{
        $data = json_decode(Flight::request()->getBody(), true);

        $commande = new Commande(null, 0, '', [], $this->app);
        $erreurs = Commande::valider($data);
        if(!empty($erreurs)) {
            Reponse::erreur($erreurs, 400);
            return;
        }
        $commande->setId($id);
        $commande->setDateCommande($data['date_commande']);
        $commande->setUserId($data['user_id']);
        $commande->setStatut($data['statut']);
        $commande->modifier();
        
        $bodyCommande = [
            'id' => $commande->getId(),
            'date_commande' => $commande->getDateCommande(),
            'user_id' => $commande->getUserId(),
            'statut' => $commande->getStatut()
        ];
        Reponse::ok(['message' => 'Commande modifiée avec succès', 'commande' => $bodyCommande], 200);
    }
    public function delete($id): void{
        $commande = new Commande(null, 0, '', [], $this->app);
        $commande->setId($id);
        $commande->supprimer();
        Reponse::ok(['message' => 'Commande supprimée avec succès'], 204);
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
