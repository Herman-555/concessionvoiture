<?php
namespace App\Model;
class LigneCommande {
    private $id;
    private $commande_id;
    private $voiture_id;
    private $quantite;
    private $prix_unitaire;

    public function __construct($commande_id, $voiture_id, $quantite, $prix_unitaire) {
        // $this->id = $id;
        $this->commande_id = $commande_id;
        $this->voiture_id = $voiture_id;
        $this->quantite = $quantite;
        $this->prix_unitaire = $prix_unitaire;
    }

    public function getId() {
        return $this->id;
    }

    public function getCommandeId() {
        return $this->commande_id;
    }

    public function getVoitureId() {
        return $this->voiture_id;
    }

    public function getQuantite() {
        return $this->quantite;
    }

    public function getPrixUnitaire() {
        return $this->prix_unitaire;
    }

    public static function construireLignesCommande(array $lignesData): array {
        $lignesCommande = [];
        $index = 0;
        foreach ($lignesData as $ligneData) {
            $ligneCommande = new LigneCommande(
                null,
                (int) $ligneData['voiture_id'],
                (int) $ligneData['quantite'],
                (float) $ligneData['prix_unitaire']
            );
            $index ++;
            $lignesCommande[] = $ligneCommande;
        }
        return $lignesCommande;
    }
}
