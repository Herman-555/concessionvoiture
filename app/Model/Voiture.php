<?php
declare(strict_types=1);

namespace App\Model;

use flight\Engine;

class Voiture
{
    public const SEUIL_STOCK_BAS = 2;

    public function __construct(private Engine $app) {}

    public function obtenirModeles(): array
    {
        return $this->app->get('db')
            ->query(
                'SELECT mo.id, mo.nom, ma.nom AS marque_nom
                 FROM modele mo
                 JOIN marque ma ON ma.id = mo.marque_id
                 ORDER BY ma.nom, mo.nom'
            )
            ->fetchAll();
    }

    public function modeleExiste(int $id): bool
    {
        $requete = $this->app->get('db')->prepare('SELECT 1 FROM modele WHERE id = :id');
        $requete->execute(['id' => $id]);

        return $requete->fetchColumn() !== false;
    }

    public function creer(array $values, ?int $userId = null, ?string $auteur = null): int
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
            $insert->execute([
                'modele_id' => (int) $values['modele_id'],
                'couleur' => $values['couleur'],
                'prix' => (float) $values['prix'],
                'kilometrage' => (int) $values['kilometrage'],
                'etat' => $values['etat'],
            ]);
            $id = (int) $db->lastInsertId();

            $stockInitial = (int) ($values['stock'] ?? 1);
            $this->insererMouvementStock($db, $id, $stockInitial, 'Stock initial', $userId);

            $price = $db->prepare(
                'INSERT INTO voiture_prix_historique
                    (voiture_id, prix)
                 VALUES (:voiture_id, :prix)'
            );
            $price->execute([
                'voiture_id' => $id,
                'prix' => (float) $values['prix'],
            ]);

            $libelle = $this->obtenirLibelleVoiture($db, $id) ?? ('Voiture #' . $id);
            $details = sprintf(
                '%s créée (prix : %s, stock : %d, kilométrage : %d, état : %s).',
                $libelle,
                $this->formaterNombre((float) $values['prix']),
                (int) ($values['stock'] ?? 1),
                (int) $values['kilometrage'],
                $values['etat']
            );
            $this->journaliser($db, $id, 'creation', $details, $userId, $auteur);

            $db->commit();
            return $id;
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public function modifier(int $id, array $values, ?int $userId = null, ?string $auteur = null): bool
    {
        $db = $this->app->get('db');
        $db->beginTransaction();

        try {
            $requeteActuelle = $db->prepare(
                'SELECT v.id, v.modele_id, v.couleur, v.prix, COALESCE(sc.quantite, 0) AS stock, v.kilometrage, v.etat,
                        mo.nom AS modele_nom, ma.nom AS marque_nom
                 FROM voiture v
                 JOIN modele mo ON mo.id = v.modele_id
                 JOIN marque ma ON ma.id = mo.marque_id
                 LEFT JOIN stock_courant sc ON sc.voiture_id = v.id
                 WHERE v.id = :id AND v.supprime_le IS NULL'
            );
            $requeteActuelle->execute(['id' => $id]);
            $actuelle = $requeteActuelle->fetch();

            if (!$actuelle) {
                $db->rollBack();
                return false;
            }

            $nouveauModeleId = (int) $values['modele_id'];
            $nouvelleCouleur = (string) $values['couleur'];
            $nouveauPrix = (float) $values['prix'];
            $nouveauStock = (int) $values['stock'];
            $nouveauKilometrage = (int) $values['kilometrage'];
            $nouvelEtat = (string) $values['etat'];

            $update = $db->prepare(
                'UPDATE voiture
                 SET modele_id = :modele_id,
                     couleur = :couleur,
                     prix = :prix,
                     kilometrage = :kilometrage,
                     etat = :etat
                 WHERE id = :id AND supprime_le IS NULL'
            );
            $update->execute([
                'modele_id' => $nouveauModeleId,
                'couleur' => $nouvelleCouleur,
                'prix' => $nouveauPrix,
                'kilometrage' => $nouveauKilometrage,
                'etat' => $nouvelEtat,
                'id' => $id,
            ]);

            $stockActuel = (int) $actuelle['stock'];
            if ($stockActuel !== $nouveauStock) {
                $this->insererMouvementStock(
                    $db,
                    $id,
                    $nouveauStock - $stockActuel,
                    'Ajustement manuel du stock',
                    $userId
                );
            }

            if ((float) $actuelle['prix'] !== $nouveauPrix) {
                $db->prepare(
                    'INSERT INTO voiture_prix_historique (voiture_id, prix) VALUES (:voiture_id, :prix)'
                )->execute([
                    'voiture_id' => $id,
                    'prix' => $nouveauPrix,
                ]);
            }

            $changements = [];
            if ((int) $actuelle['modele_id'] !== $nouveauModeleId) {
                $stmtModele = $db->prepare(
                    'SELECT ma.nom || \' \' || mo.nom FROM modele mo JOIN marque ma ON ma.id = mo.marque_id WHERE mo.id = :id'
                );
                $stmtModele->execute(['id' => $nouveauModeleId]);
                $nouveauModeleNom = (string) ($stmtModele->fetchColumn() ?: ('#' . $nouveauModeleId));
                $changements[] = sprintf('modèle (%s %s → %s)', $actuelle['marque_nom'], $actuelle['modele_nom'], $nouveauModeleNom);
            }
            if ((string) $actuelle['couleur'] !== $nouvelleCouleur) {
                $changements[] = sprintf('couleur (%s → %s)', $actuelle['couleur'], $nouvelleCouleur);
            }
            if ((float) $actuelle['prix'] !== $nouveauPrix) {
                $changements[] = sprintf('prix (%s → %s)', $this->formaterNombre((float) $actuelle['prix']), $this->formaterNombre($nouveauPrix));
            }
            if ($stockActuel !== $nouveauStock) {
                $changements[] = sprintf('stock (%d → %d)', $stockActuel, $nouveauStock);
            }
            if ((int) $actuelle['kilometrage'] !== $nouveauKilometrage) {
                $changements[] = sprintf('kilométrage (%d → %d)', (int) $actuelle['kilometrage'], $nouveauKilometrage);
            }
            if ((string) $actuelle['etat'] !== $nouvelEtat) {
                $changements[] = sprintf('état (%s → %s)', $actuelle['etat'], $nouvelEtat);
            }

            $details = $changements !== []
                ? 'Modification : ' . implode(', ', $changements) . '.'
                : 'Modification enregistrée sans changement de valeur.';

            $this->journaliser($db, $id, 'modification', $details, $userId, $auteur);
            $db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public function getAllVoituresAvecModeleMarqueCategorie($limit = 10, $offset = 0, $tri = 'id', $ordre = 'ASC', array $filtres = []): array
    {
        $pdo = $this->app->get('db');
        $tris = [
            'id' => 'voiture.id',
            'modele_nom' => 'modele.nom',
            'marque_nom' => 'marque.nom',
            'categorie_nom' => 'categorie.nom',
            'couleur' => 'voiture.couleur',
            'prix' => 'voiture.prix',
            'stock' => 'COALESCE(sc.quantite, 0)',
        ];
        $tri = $tris[$tri] ?? $tris['id'];
        $ordre = strtoupper($ordre) === 'DESC' ? 'DESC' : 'ASC';
        $where = ['voiture.supprime_le IS NULL'];
        $params = [];

        if (($filtres['recherche'] ?? '') !== '') {
            $where[] = '(modele.nom LIKE :recherche OR marque.nom LIKE :recherche OR categorie.nom LIKE :recherche OR voiture.couleur LIKE :recherche)';
            $params['recherche'] = '%' . $filtres['recherche'] . '%';
        }

        if (($filtres['modele_id'] ?? '') !== '') {
            $where[] = 'modele.id = :modele_id';
            $params['modele_id'] = (int) $filtres['modele_id'];
        }
        if (($filtres['etat'] ?? '') !== '') {
            $where[] = 'voiture.etat = :etat';
            $params['etat'] = $filtres['etat'];
        }
        if (($filtres['stock_bas'] ?? '') === '1') {
            $where[] = 'COALESCE(sc.quantite, 0) <= :seuil_stock_bas';
            $params['seuil_stock_bas'] = self::SEUIL_STOCK_BAS;
        }

        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $stmt = $pdo->prepare(
            "SELECT voiture.id as voiture_id, voiture.couleur, voiture.prix, COALESCE(sc.quantite, 0) AS stock, voiture.kilometrage, voiture.etat,
                    modele.id as modele_id, modele.nom as modele_nom,
                    marque.id as marque_id, marque.nom as marque_nom,
                    categorie.id as categorie_id, categorie.nom as categorie_nom,
                    COUNT(*) OVER() AS total,
                    voiture.etat as check_etat
             FROM voiture
             JOIN modele ON voiture.modele_id = modele.id
             JOIN marque ON modele.marque_id = marque.id
             JOIN categorie ON modele.categorie_id = categorie.id
             LEFT JOIN stock_courant sc ON sc.voiture_id = voiture.id
             $whereSql
             ORDER BY $tri $ordre
             LIMIT :limite OFFSET :offset"
        );
        foreach ($params as $nom => $valeur) {
            $stmt->bindValue(':' . $nom, $valeur);
        }
        $stmt->bindParam(':limite', $limit, \PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function obtenirDetailVoiture(int $id): ?array
    {
        $stmt = $this->app->get('db')->prepare(<<<'SQL'
            SELECT v.id, v.modele_id, v.couleur, v.prix, COALESCE(sc.quantite, 0) AS stock, v.kilometrage, v.etat,
                    mo.nom AS modele_nom, mo.annee_sortie,
                    ma.nom AS marque_nom, ma.pays_origine,
                    c.nom AS categorie_nom,
                    s.carburant, s.cylindree, s.puissance_ch, s.nombre_cylindres, s.transmission
             FROM voiture v
             JOIN modele mo ON mo.id = v.modele_id
             JOIN marque ma ON ma.id = mo.marque_id
             JOIN categorie c ON c.id = mo.categorie_id
             LEFT JOIN modele_specs_moteur s ON s.modele_id = mo.id
             LEFT JOIN stock_courant sc ON sc.voiture_id = v.id
             WHERE v.id = :id
               AND v.supprime_le IS NULL
        SQL);
        $stmt->execute(['id' => $id]);
        $voiture = $stmt->fetch();

        return $voiture ?: null;
    }

    public function obtenirHistoriquePrix(int $id): array
    {
        $stmt = $this->app->get('db')->prepare(
            'SELECT id, prix, created_at AS createdAt
             FROM voiture_prix_historique
             WHERE voiture_id = :id
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll();
    }

    public function obtenirHistoriqueStock(int $id): array
    {
        $stmt = $this->app->get('db')->prepare(
            'SELECT variation, motif, created_at,
                    SUM(variation) OVER (ORDER BY created_at ASC, id ASC) AS stock_apres
             FROM stock
             WHERE voiture_id = :id
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll();
    }

    public function supprimerLogiquement(int $id, ?int $userId = null, ?string $auteur = null): bool
    {
        $base = $this->app->get('db');
        $base->beginTransaction();

        try {
            $libelle = $this->obtenirLibelleVoiture($base, $id);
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

            $details = ($libelle ?? ('Voiture #' . $id)) . ' déplacée dans la corbeille.';
            $this->journaliser($base, $id, 'suppression_logique', $details, $userId, $auteur);
            (new AuditLog($base))->insertAuditLog('Suppression logique', $details, $userId);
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
            'SELECT v.id, v.couleur, v.prix, COALESCE(sc.quantite, 0) AS stock, v.kilometrage, v.etat, v.supprime_le,
                    mo.nom AS modele_nom, ma.nom AS marque_nom,
                    COUNT(*) OVER() AS total
             FROM voiture v
             JOIN modele mo ON mo.id = v.modele_id
             JOIN marque ma ON ma.id = mo.marque_id
             LEFT JOIN stock_courant sc ON sc.voiture_id = v.id
             WHERE v.supprime_le IS NOT NULL
             ORDER BY v.supprime_le DESC, v.id DESC
             LIMIT :limite OFFSET :decalage'
        );
        $requete->bindValue(':limite', $limite, \PDO::PARAM_INT);
        $requete->bindValue(':decalage', $decalage, \PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    public function restaurer(int $id, ?int $userId = null, ?string $auteur = null): bool
    {
        $base = $this->app->get('db');
        $base->beginTransaction();

        try {
            $libelle = $this->obtenirLibelleVoiture($base, $id);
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

            $details = ($libelle ?? ('Voiture #' . $id)) . ' restaurée depuis la corbeille.';
            $this->journaliser($base, $id, 'restauration', $details, $userId, $auteur);
            (new AuditLog($base))->insertAuditLog('Restauration', $details, $userId);
            $base->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($base->inTransaction()) {
                $base->rollBack();
            }
            throw $exception;
        }
    }

    public function supprimerDefinitivement(int $id, ?int $userId = null, ?string $auteur = null): bool
    {
        $base = $this->app->get('db');
        $base->beginTransaction();

        try {
            $requete = $base->prepare(
                'SELECT v.id, v.couleur, v.prix, mo.nom AS modele_nom, ma.nom AS marque_nom
                 FROM voiture v
                 JOIN modele mo ON mo.id = v.modele_id
                 JOIN marque ma ON ma.id = mo.marque_id
                 WHERE v.id = :id
                   AND v.supprime_le IS NOT NULL'
            );
            $requete->execute(['id' => $id]);
            $voiture = $requete->fetch();

            if (!$voiture) {
                $base->rollBack();
                return false;
            }

            $details = sprintf(
                'Voiture #%d (%s %s, %s, prix : %s) supprimée définitivement.',
                $id,
                $voiture['marque_nom'],
                $voiture['modele_nom'],
                $voiture['couleur'],
                $this->formaterNombre((float) $voiture['prix'])
            );
            $this->journaliser($base, $id, 'suppression_definitive', $details, $userId, $auteur);
            (new AuditLog($base))->insertAuditLog('Suppression definitive', $details, $userId);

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
            'SELECT id, voiture_id, action, details, user_id, auteur, cree_le
             FROM journal_actions_voiture
             WHERE voiture_id = :id
             ORDER BY cree_le DESC, id DESC'
        );
        $requete->execute(['id' => $id]);

        return $requete->fetchAll();
    }

    public function obtenirHistoriqueGlobal(int $limite, int $decalage, string $action = ''): array
    {
        $where = [];
        $params = [];
        if ($action !== '') {
            $where[] = 'j.action = :action';
            $params['action'] = $action;
        }
        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $requete = $this->app->get('db')->prepare(
            "SELECT j.id, j.voiture_id, j.action, j.details, j.user_id, j.auteur, j.cree_le,
                    v.id AS voiture_existe, v.supprime_le, v.couleur,
                    mo.nom AS modele_nom, ma.nom AS marque_nom,
                    COUNT(*) OVER() AS total
             FROM journal_actions_voiture j
             LEFT JOIN voiture v ON v.id = j.voiture_id
             LEFT JOIN modele mo ON mo.id = v.modele_id
             LEFT JOIN marque ma ON ma.id = mo.marque_id
             $whereSql
             ORDER BY j.cree_le DESC, j.id DESC
             LIMIT :limite OFFSET :decalage"
        );
        foreach ($params as $nom => $valeur) {
            $requete->bindValue(':' . $nom, $valeur);
        }
        $requete->bindValue(':limite', $limite, \PDO::PARAM_INT);
        $requete->bindValue(':decalage', $decalage, \PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    private function obtenirLibelleVoiture(\PDO $base, int $id): ?string
    {
        $stmt = $base->prepare(
            'SELECT ma.nom AS marque_nom, mo.nom AS modele_nom, v.couleur
             FROM voiture v
             JOIN modele mo ON mo.id = v.modele_id
             JOIN marque ma ON ma.id = mo.marque_id
             WHERE v.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $info = $stmt->fetch();
        if (!$info) {
            return null;
        }

        return sprintf('Voiture #%d (%s %s, %s)', $id, $info['marque_nom'], $info['modele_nom'], $info['couleur']);
    }

    private function journaliser(\PDO $base, int $id, string $action, string $details, ?int $userId = null, ?string $auteur = null): void
    {
        $requete = $base->prepare(
            'INSERT INTO journal_actions_voiture (voiture_id, action, details, user_id, auteur)
             VALUES (:voiture_id, :action, :details, :user_id, :auteur)'
        );
        $requete->execute([
            'voiture_id' => $id,
            'action' => $action,
            'details' => $details,
            'user_id' => $userId,
            'auteur' => $auteur,
        ]);
    }

    private function insererMouvementStock(\PDO $pdo, int $voitureId, int $variation, string $motif, ?int $userId): void
    {
        if ($variation === 0) {
            return;
        }

        $requete = $pdo->prepare(
            'INSERT INTO stock (voiture_id, variation, motif, user_id)
             VALUES (:voiture_id, :variation, :motif, :user_id)'
        );
        $requete->execute([
            'voiture_id' => $voitureId,
            'variation' => $variation,
            'motif' => $motif,
            'user_id' => $userId,
        ]);
    }

    private function formaterNombre(float $valeur): string
    {
        return fmod($valeur, 1.0) === 0.0
            ? (string) (int) $valeur
            : rtrim(rtrim(number_format($valeur, 2, '.', ''), '0'), '.');
    }
    public function getAllVoitures(): array
    {
        $stmt = $this->app->get('db')->query(
            'SELECT v.id, v.couleur, v.prix, COALESCE(sc.quantite, 0) AS stock, v.kilometrage, v.etat
             FROM voiture v
             LEFT JOIN stock_courant sc ON sc.voiture_id = v.id
             WHERE v.supprime_le IS NULL'
        );

        return $stmt->fetchAll();
    }
}
