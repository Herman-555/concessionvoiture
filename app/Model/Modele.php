<?php
namespace App\Model;
use flight\Engine;

    class Modele {
        public $id;
        public $nom;
        public $marque_id;
        public $categorie_id;

        public function __construct($id, $nom, $marque_id, $categorie_id) {
            $this->id = $id;
            $this->nom = $nom;
            $this->marque_id = $marque_id;
            $this->categorie_id = $categorie_id;
        }

        public function getId() {
            return $this->id;
        }

        public function getNom() {
            return $this->nom;
        }

        public function getMarqueId() {
            return $this->marque_id;
        }

        public function getCategorieId() {
            return $this->categorie_id;
        }

        public static function obtenirMarques(Engine $app): array
        {
            return $app->get('db')
                ->query('SELECT id, nom FROM marque ORDER BY nom')
                ->fetchAll();
        }

        public static function obtenirCategories(Engine $app): array
        {
            return $app->get('db')
                ->query('SELECT id, nom FROM categorie ORDER BY nom')
                ->fetchAll();
        }

        public static function marqueExiste(Engine $app, int $id): bool
        {
            $requete = $app->get('db')->prepare('SELECT 1 FROM marque WHERE id = :id');
            $requete->execute(['id' => $id]);

            return $requete->fetchColumn() !== false;
        }

        public static function categorieExiste(Engine $app, int $id): bool
        {
            $requete = $app->get('db')->prepare('SELECT 1 FROM categorie WHERE id = :id');
            $requete->execute(['id' => $id]);

            return $requete->fetchColumn() !== false;
        }

        public static function creerAvecSpecifications(
            Engine $app,
            array $valeurs,
            array $specifications
        ): int
        {
            $base = $app->get('db');
            $base->beginTransaction();

            try {
                $requete = $base->prepare(
                    'INSERT INTO modele (nom, annee_sortie, marque_id, categorie_id)
                     VALUES (:nom, :annee_sortie, :marque_id, :categorie_id)'
                );
                $requete->execute($valeurs);
                $modeleId = (int) $base->lastInsertId();

                $requeteSpecs = $base->prepare(
                    'INSERT INTO modele_specs_moteur
                        (modele_id, carburant, cylindree, puissance_ch, nombre_cylindres, transmission)
                     VALUES
                        (:modele_id, :carburant, :cylindree, :puissance_ch, :nombre_cylindres, :transmission)'
                );
                $requeteSpecs->execute([
                    'modele_id' => $modeleId,
                    ...$specifications,
                ]);

                $base->commit();
                return $modeleId;
            } catch (\Throwable $exception) {
                if ($base->inTransaction()) {
                    $base->rollBack();
                }
                throw $exception;
            }
        }
    }
?>
