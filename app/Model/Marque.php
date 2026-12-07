<?php
namespace App\Model;
use flight\Engine;

class Marque {
    public $id;
    public $nom;
    public $pays_origine;
    public $date_creation;

    public function __construct($id, $nom, $pays_origine, $date_creation) {
        $this->id = $id;
        $this->nom = $nom;
        $this->pays_origine = $pays_origine;
        $this->date_creation = $date_creation;
    }

    public function getId() {
        return $this->id;
    }

    public function getNom() {
        return $this->nom;
    }

    public function getPaysOrigine() {
        return $this->pays_origine;
    }

    public function getDateCreation() {
        return $this->date_creation;
    }

    public static function obtenirToutes(Engine $app): array
    {
        return $app->get('db')
            ->query('SELECT id, nom FROM marque ORDER BY nom')
            ->fetchAll();
    }

    public static function creer(Engine $app, array $valeurs): int
    {
        $requete = $app->get('db')->prepare(
            'INSERT INTO marque (nom, pays_origine, date_creation)
             VALUES (:nom, :pays_origine, :date_creation)'
        );
        $requete->execute($valeurs);

        return (int) $app->get('db')->lastInsertId();
    }
}
