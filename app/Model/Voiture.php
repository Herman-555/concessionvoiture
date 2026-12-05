<?php
namespace App\Model;
use flight\Engine;
class Voiture {
    public function __construct(private Engine $app) {}

    public function obtenirModeles(): array
    {
        return $this->app->get('db')
            ->query('SELECT id, nom FROM modele ORDER BY nom')
            ->fetchAll();
    }

    public function creer(array $values, ?int $userId = null): int
    {
        $db = $this->app->get('db');
        $db->beginTransaction();

        try {
            $insert = $db->prepare(
                'INSERT INTO voiture
                    (modele_id, couleur, prix, kilometrage, etat)
                 VALUES
                    (:modele_id, :couleur, :prix, :kilometrage, :etat)'
            );
            $insert->execute($values);
            $id = (int) $db->lastInsertId();

            $price = $db->prepare(
                'INSERT INTO voiture_prix_historique
                    (voiture_id, prix)
                 VALUES (:voiture_id, :prix)'
            );
            $price->execute([
                'voiture_id' => $id,
                'prix' => $values['prix']
            ]);

            $db->commit();
            return $id;
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public function getAllVoituresAvecModeleMarqueCategorie($limit = 10, $offset = 0, $tri = 'id', $ordre = 'ASC', array $filtres = []) {
        $pdo = $this->app->get('db');
        $tris = ['id' => 'voiture.id', 'modele_nom' => 'modele.nom', 'marque_nom' => 'marque.nom', 'categorie_nom' => 'categorie.nom', 'couleur' => 'voiture.couleur', 'prix' => 'voiture.prix'];
        $tri = $tris[$tri] ?? $tris['id'];
        $ordre = strtoupper($ordre) === 'DESC' ? 'DESC' : 'ASC';
        $where = ['voiture.supprime_le IS NULL'];
        $params = [];

        if (($filtres['recherche'] ?? '') !== '') { 
            $where[] = '(modele.nom LIKE 
            :recherche OR marque.nom LIKE :recherche OR 
            categorie.nom LIKE :recherche OR voiture.couleur LIKE :recherche)'; 
            $params['recherche'] = '%' . $filtres['recherche'] . '%';
        }

        if (($filtres['modele_id'] ?? '') !== '') { 
            $where[] = 'modele.id = :modele_id'; $params['modele_id'] = (int) $filtres['modele_id']; 
        }
        if (($filtres['etat'] ?? '') !== '') { 
            $where[] = 'voiture.etat = :etat'; $params['etat'] = $filtres['etat']; 
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $stmt = $pdo->prepare("SELECT voiture.id as voiture_id, voiture.couleur, voiture.prix, voiture.kilometrage, voiture.etat,
         modele.id as modele_id, modele.nom as modele_nom, marque.id as marque_id, marque.nom as marque_nom, categorie.id as categorie_id,
         categorie.nom as categorie_nom,
         COUNT(*) OVER() AS total,
         voiture.etat as check_etat
                               FROM voiture
                               JOIN modele ON voiture.modele_id = modele.id
                               JOIN marque ON modele.marque_id = marque.id
                               JOIN categorie ON modele.categorie_id = categorie.id
                               $whereSql ORDER BY $tri $ordre
                               LIMIT :limite OFFSET :offset");
        foreach ($params as $nom => $valeur) { $stmt->bindValue(':' . $nom, $valeur); }
        $stmt->bindParam(':limite', $limit, \PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function obtenirDetailVoiture(int $id): ?array
    {
        $stmt = $this->app->get('db')->prepare(<<<'SQL'
            SELECT v.id, v.couleur, v.prix, v.kilometrage, v.etat,
                    mo.nom AS modele_nom, mo.annee_sortie,
                    ma.nom AS marque_nom, ma.pays_origine,
                    c.nom AS categorie_nom,
                    s.carburant, s.cylindree, s.puissance_ch, s.nombre_cylindres, s.transmission,
                    GROUP_CONCAT(ph.id || '|' || ph.prix || '|' || ph.created_at, ';;') AS historique_prix
             FROM voiture v
             JOIN modele mo ON mo.id = v.modele_id
             JOIN marque ma ON ma.id = mo.marque_id
             JOIN categorie c ON c.id = mo.categorie_id
             LEFT JOIN modele_specs_moteur s ON s.modele_id = mo.id
             LEFT JOIN voiture_prix_historique ph ON ph.voiture_id = v.id
             WHERE v.id = :id
               AND v.supprime_le IS NULL
             GROUP BY v.id, mo.id, ma.id, c.id, s.id
        SQL);
        $stmt->execute(['id' => $id]);
        $voiture = $stmt->fetch();
        return $voiture ?: null;
    }

    public function supprimerLogiquement(int $id): bool
    {
        $base = $this->app->get('db');
        $base->beginTransaction();

        try {
            $requete = $base->prepare(
                'UPDATE voiture
                 SET supprime_le = CURRENT_TIMESTAMP
                 WHERE id = :id
                   AND supprime_le IS NULL'
            );
            $requete->execute(['id' => $id]);

            if ($requete->rowCount() === 0) {
                $base->rollBack();
                return false;
            }

            $this->journaliser($base, $id, 'suppression_logique', 'Voiture déplacée dans la corbeille.');
            $base->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($base->inTransaction()) {
                $base->rollBack();
            }
            throw $exception;
        }
    }

    public function obtenirCorbeille(int $limite, int $decalage): array
    {
        $requete = $this->app->get('db')->prepare(
            'SELECT v.id, v.couleur, v.prix, v.supprime_le,
                    mo.nom AS modele_nom, ma.nom AS marque_nom,
                    COUNT(*) OVER() AS total
             FROM voiture v
             JOIN modele mo ON mo.id = v.modele_id
             JOIN marque ma ON ma.id = mo.marque_id
             WHERE v.supprime_le IS NOT NULL
             ORDER BY v.supprime_le DESC
             LIMIT :limite OFFSET :decalage'
        );
        $requete->bindValue(':limite', $limite, \PDO::PARAM_INT);
        $requete->bindValue(':decalage', $decalage, \PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    public function restaurer(int $id): bool
    {
        $base = $this->app->get('db');
        $base->beginTransaction();

        try {
            $requete = $base->prepare(
                'UPDATE voiture
                 SET supprime_le = NULL
                 WHERE id = :id
                   AND supprime_le IS NOT NULL'
            );
            $requete->execute(['id' => $id]);

            if ($requete->rowCount() === 0) {
                $base->rollBack();
                return false;
            }

            $this->journaliser($base, $id, 'restauration', 'Voiture restaurée depuis la corbeille.');
            $base->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($base->inTransaction()) {
                $base->rollBack();
            }
            throw $exception;
        }
    }

    public function supprimerDefinitivement(int $id): bool
    {
        $base = $this->app->get('db');
        $base->beginTransaction();

        try {
            $requete = $base->prepare(
                'SELECT id FROM voiture
                 WHERE id = :id
                   AND supprime_le IS NOT NULL'
            );
            $requete->execute(['id' => $id]);

            if (!$requete->fetchColumn()) {
                $base->rollBack();
                return false;
            }

            $this->journaliser($base, $id, 'suppression_definitive', 'Voiture supprimée définitivement.');
            $suppression = $base->prepare('DELETE FROM voiture WHERE id = :id');
            $suppression->execute(['id' => $id]);

            $base->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($base->inTransaction()) {
                $base->rollBack();
            }
            throw $exception;
        }
    }

    public function obtenirJournal(int $id): array
    {
        $requete = $this->app->get('db')->prepare(
            'SELECT action, details, cree_le
             FROM journal_actions_voiture
             WHERE voiture_id = :id
             ORDER BY cree_le DESC, id DESC'
        );
        $requete->execute(['id' => $id]);


        return $requete->fetchAll();
    }

    private function journaliser(\PDO $base, int $id, string $action, string $details): void
    {
        $requete = $base->prepare(
            'INSERT INTO journal_actions_voiture (voiture_id, action, details)
             VALUES (:voiture_id, :action, :details)'
        );
        $requete->execute([
            'voiture_id' => $id,
            'action' => $action,
            'details' => $details,
        ]);
    }
}
?>
