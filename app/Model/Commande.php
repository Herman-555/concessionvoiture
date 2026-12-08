<?php
namespace App\Model;
use flight\Engine;
class Commande {
    private $id;
    private $date_commande;
    private $user_id;
    private $statut;
    private $lignes = [];

    public function __construct($date_commande, $user_id, $statut, $lignes,private Engine $app) {
        $this->id = null;
        $this->date_commande = $date_commande;
        $this->user_id = $user_id;
        $this->statut = $statut;
        $this->lignes = $lignes;
    }

    public function getId() {
        return $this->id;
    }

    public function getDateCommande() {
        return $this->date_commande;
    }

    public function getUserId() {
        return $this->user_id;
    }

    public function getStatut() {
        return $this->statut;
    }
    public function setStatut($statut) {
        $this->statut = $statut;
    }
    public function insertCommandes(){
        $pdo = $this->app->get('db');
        $stmt = $pdo->prepare('INSERT INTO commande (date_commande, user_id, statut) VALUES (:date_commande, :user_id, :statut)');
        $stmt->execute([
            'date_commande' => $this->date_commande,
            'user_id' => $this->user_id,
            'statut' => $this->statut
        ]);
        $this->id = (int) $pdo->lastInsertId();

        foreach($this->lignes as $ligne) {
            $stmt = $pdo->prepare('INSERT INTO ligne_commande (commande_id, voiture_id, quantite, prix_unitaire) VALUES (:commande_id, :voiture_id, :quantite, :prix_unitaire)');
            $stmt->execute([
                'commande_id' => $this->id,
                'voiture_id' => $ligne->getVoitureId(),
                'quantite' => $ligne->getQuantite(),
                'prix_unitaire' => $ligne->getPrixUnitaire()
            ]);
        }
    }
}
