<?php
declare(strict_types=1);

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
    public function setId($id) {
        $this->id = $id;
    }

    public function getId() {
        return $this->id;
    }

    public function getDateCommande() {
        return $this->date_commande;
    }
    public function setDateCommande($date_commande) {
        $this->date_commande = $date_commande;
    }

    public function getUserId() {
        return $this->user_id;
    }
    public function setUserId($user_id) {
        $this->user_id = $user_id;
    }

    public function getStatut() {
        return $this->statut;
    }
    public function setStatut($statut) {
        $this->statut = $statut;
    }

    public function obtenirPourUtilisateur(int $userId, string $tri = 'date_commande', string $ordre = 'DESC', array $filtres = []): array
    {
        $colonnesTri = [
            'id' => 'c.id',
            'date_commande' => 'c.date_commande',
            'statut' => 'c.statut',
        ];
        $colonneTri = $colonnesTri[$tri] ?? $colonnesTri['date_commande'];
        $ordreSql = strtoupper($ordre) === 'ASC' ? 'ASC' : 'DESC';
        [$where, $parametres] = $this->construireFiltres($filtres, false);
        $parametres['user_id'] = $userId;
        $requete = $this->app->get('db')->prepare(
            'SELECT c.id, c.date_commande, c.statut
             FROM commande c
             WHERE c.user_id = :user_id AND c.supprime_le IS NULL ' . $where . '
             ORDER BY ' . $colonneTri . ' ' . $ordreSql . ', c.id DESC'
        );
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    public function obtenirDetailsPourUtilisateur(int $commandeId, int $userId): ?array
    {
        return $this->obtenirDetails($commandeId, $userId);
    }

    public function obtenirDetailsGlobaux(int $commandeId): ?array
    {
        return $this->obtenirDetails($commandeId, null);
    }

    public function obtenirDetails(int $commandeId, ?int $userId): ?array
    {
        $filtreUtilisateur = $userId === null ? '' : ' AND c.user_id = :user_id';
        $parametres = ['commande_id' => $commandeId];
        if ($userId !== null) {
            $parametres['user_id'] = $userId;
        }
        $requete = $this->app->get('db')->prepare(
            'SELECT c.id, c.date_commande, c.statut,
                    lc.id AS ligne_id, lc.quantite, lc.prix_unitaire,
                    v.id AS voiture_id, v.couleur
             FROM commande c
             LEFT JOIN ligne_commande lc ON lc.commande_id = c.id
             LEFT JOIN voiture v ON v.id = lc.voiture_id
             WHERE c.id = :commande_id AND c.supprime_le IS NULL' . $filtreUtilisateur . '
             ORDER BY lc.id ASC'
        );
        $requete->execute($parametres);
        $resultats = $requete->fetchAll();
        if ($resultats === []) {
            return null;
        }

        $commande = [
            'id' => (int) $resultats[0]['id'],
            'date_commande' => $resultats[0]['date_commande'],
            'statut' => $resultats[0]['statut'],
            'lignes' => [],
        ];
        foreach ($resultats as $ligne) {
            if ($ligne['ligne_id'] !== null) {
                $commande['lignes'][] = [
                    'voiture_id' => (int) $ligne['voiture_id'],
                    'couleur' => $ligne['couleur'],
                    'quantite' => (int) $ligne['quantite'],
                    'prix_unitaire' => (float) $ligne['prix_unitaire'],
                ];
            }
        }

        $historique = $this->app->get('db')->prepare(
            'SELECT h.statut_precedent, h.statut_nouveau, h.created_at,
                    u.nom AS auteur_nom
             FROM HistoriqueCommande h
             LEFT JOIN users u ON u.id = h.user_id
             WHERE h.commande_id = :commande_id
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $historique->execute(['commande_id' => $commandeId]);
        $commande['historique'] = $historique->fetchAll();

        return $commande;
    }

    public function modifierPourUtilisateur(int $commandeId, int $userId, string $date, array $lignes): bool
    {
        $db = $this->app->get('db');
        $db->beginTransaction();
        try {
            $exists = $db->prepare('SELECT 1 FROM commande WHERE id = :id AND user_id = :user_id');
            $exists->execute(['id' => $commandeId, 'user_id' => $userId]);
            if ($exists->fetchColumn() === false) {
                $db->rollBack();
                return false;
            }
            $update = $db->prepare('UPDATE commande SET date_commande = :date_commande WHERE id = :id AND user_id = :user_id');
            $update->execute(['date_commande' => $date, 'id' => $commandeId, 'user_id' => $userId]);
            $delete = $db->prepare('DELETE FROM ligne_commande WHERE commande_id = :commande_id');
            $delete->execute(['commande_id' => $commandeId]);
            $insert = $db->prepare(
                'INSERT INTO ligne_commande (commande_id, voiture_id, quantite, prix_unitaire)
                 VALUES (:commande_id, :voiture_id, :quantite, :prix_unitaire)'
            );
            foreach ($lignes as $ligne) {
                $insert->execute([
                    'commande_id' => $commandeId,
                    'voiture_id' => $ligne->getVoitureId(),
                    'quantite' => $ligne->getQuantite(),
                    'prix_unitaire' => $ligne->getPrixUnitaire(),
                ]);
            }
            $db->commit();
            return true;
        } catch (\Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }
    }

    public function obtenirToutes(string $tri = 'date_commande', string $ordre = 'DESC', array $filtres = [], ?int $limite = null, int $decalage = 0): array
    {
        $colonnesTri = [
            'id' => 'c.id',
            'client' => 'u.nom',
            'date_commande' => 'c.date_commande',
            'statut' => 'c.statut',
        ];
        $colonneTri = $colonnesTri[$tri] ?? $colonnesTri['date_commande'];
        $ordreSql = strtoupper($ordre) === 'ASC' ? 'ASC' : 'DESC';

        [$where, $parametres] = $this->construireFiltres($filtres, true);

        $limitSql = "" ;
        if ($limite != null) {
            $limitSql = 'LIMIT '. $limite .' OFFSET '. $decalage ;
        }

        $requete = $this->app->get('db')->prepare(
            'SELECT c.id, c.date_commande, c.statut, SUM(lc.quantite * lc.prix_unitaire) AS montant, c.date_limite, c.user_id,
                    u.nom AS client_nom, u.email AS client_email
             FROM commande c
             JOIN users u ON u.id = c.user_id
             LEFT JOIN ligne_commande lc ON lc.commande_id = c.id
             WHERE c.supprime_le IS NULL ' . $where . '
             GROUP BY c.id ORDER BY ' . $colonneTri . ' ' . $ordreSql . ', c.id DESC '
            . $limitSql
        );
        $requete->execute($parametres);
        $val = $requete->fetchAll();

        $requeteTotal = $this->app->get('db')->prepare(
            'SELECT count(*) AS total
             FROM commande c
             JOIN users u ON u.id = c.user_id
             WHERE c.supprime_le IS NULL ' . $where . '
             ORDER BY ' . $colonneTri . ' ' . $ordreSql . ', c.id DESC'
        );
        $requeteTotal->execute($parametres);
        $total = $requeteTotal->fetchColumn();
        return ['lignes' => $val, 'total' => $total];
    }

    public function obtenirCategories(): array
    {
        return $this->app->get('db')->query('SELECT id, nom FROM categorie ORDER BY nom')->fetchAll();
    }

    /** @return array{0:string,1:array<string,mixed>} */
    private function construireFiltres(array $filtres, bool $avecClient): array
    {
        $conditions = [];
        $parametres = [];
        $recherche = trim((string) ($filtres['recherche'] ?? ''));
        if ($recherche !== '') {
            $champs = $avecClient ? 'u.nom LIKE :recherche OR u.email LIKE :recherche' : '1 = 0';
            $conditions[] = '(' . $champs . ' OR c.statut LIKE :recherche_statut OR c.date_commande LIKE :recherche_date)';
            $parametres['recherche'] = '%' . $recherche . '%';
            $parametres['recherche_statut'] = '%' . $recherche . '%';
            $parametres['recherche_date'] = '%' . $recherche . '%';
        }
        if (($filtres['statut'] ?? '') !== '') {
            $conditions[] = 'c.statut = :statut';
            $parametres['statut'] = (string) $filtres['statut'];
        }
        foreach (['date_min' => '>=', 'date_max' => '<='] as $nom => $operateur) {
            if (($filtres[$nom] ?? '') !== '') {
                $conditions[] = 'c.date_commande ' . $operateur . ' :' . $nom;
                $parametres[$nom] = (string) $filtres[$nom];
            }
        }
        if (($filtres['categorie_id'] ?? '') !== '') {
            $conditions[] = 'EXISTS (SELECT 1 FROM ligne_commande lc JOIN voiture v ON v.id = lc.voiture_id JOIN modele mo ON mo.id = v.modele_id WHERE lc.commande_id = c.id AND mo.categorie_id = :categorie_id)';
            $parametres['categorie_id'] = (int) $filtres['categorie_id'];
        }
        if (($filtres['retard'] ?? '') === '1') {
            $conditions[] = "c.statut IN ('draft', 'validated') AND c.date_limite IS NOT NULL AND c.date_limite < CURRENT_TIMESTAMP";
        }
        return [$conditions === [] ? '' : ' AND ' . implode(' AND ', $conditions), $parametres];
    }

    public function changerStatut(int $commandeId, string $statut, int $userId): bool
    {
        $transitions = [
            'draft' => ['validated', 'cancelled'],
            'validated' => ['delivered'],
        ];
        if (!in_array($statut, ['validated', 'cancelled', 'delivered'], true)) {
            return false;
        }

        $db = $this->app->get('db');
        $db->beginTransaction();
        try {
            $lecture = $db->prepare('SELECT statut FROM commande WHERE id = :id');
            $lecture->execute(['id' => $commandeId]);
            $statutPrecedent = $lecture->fetchColumn();
            if ($statutPrecedent === false
                || !in_array($statut, $transitions[$statutPrecedent] ?? [], true)) {
                $db->rollBack();
                return false;
            }

            $lignesADecompter = [];
            if ($statut === 'validated') {
                $lignes = $db->prepare(
                    'SELECT voiture_id, SUM(quantite) AS quantite
                     FROM ligne_commande
                     WHERE commande_id = :commande_id
                     GROUP BY voiture_id'
                );
                $lignes->execute(['commande_id' => $commandeId]);
                $lignesADecompter = $lignes->fetchAll();

                $stockDisponible = $db->prepare(
                    'SELECT COALESCE(SUM(variation), 0)
                     FROM stock WHERE voiture_id = :voiture_id'
                );
                foreach ($lignesADecompter as $ligne) {
                    $stockDisponible->execute(['voiture_id' => (int) $ligne['voiture_id']]);
                    if ((int) $stockDisponible->fetchColumn() < (int) $ligne['quantite']) {
                        $db->rollBack();
                        return false;
                    }
                }
            }

            $expressionDateLimite = match ($statut) {
                'draft' => "datetime('now', '+48 hours')",
                'validated' => "datetime('now', '+7 days')",
                default => 'NULL',
            };
            $miseAJour = $db->prepare(
                'UPDATE commande
                 SET statut = :statut, date_limite = ' . $expressionDateLimite . '
                 WHERE id = :id AND statut = :statut_precedent'
            );
            $miseAJour->execute([
                'statut' => $statut,
                'id' => $commandeId,
                'statut_precedent' => $statutPrecedent,
            ]);
            if ($miseAJour->rowCount() !== 1) {
                $db->rollBack();
                return false;
            }

            if ($statut === 'validated') {
                $mouvementStock = $db->prepare(
                    'INSERT INTO stock (voiture_id, variation, motif, user_id)
                     VALUES (:voiture_id, :variation, :motif, :user_id)'
                );
                foreach ($lignesADecompter as $ligne) {
                    $mouvementStock->execute([
                        'voiture_id' => (int) $ligne['voiture_id'],
                        'variation' => -(int) $ligne['quantite'],
                        'motif' => 'Commande #' . $commandeId . ' validée',
                        'user_id' => $userId,
                    ]);
                }
            }

            $historique = $db->prepare(
                'INSERT INTO HistoriqueCommande
                    (commande_id, statut_precedent, statut_nouveau, user_id, created_at, date_limite)
                 SELECT id, :statut_precedent, statut, :user_id, CURRENT_TIMESTAMP, date_limite
                 FROM commande WHERE id = :commande_id'
            );
            $historique->execute([
                'commande_id' => $commandeId,
                'statut_precedent' => $statutPrecedent,
                'user_id' => $userId,
            ]);

            $db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public function insertCommandes(){
        $pdo = $this->app->get('db');
        $stmt = $pdo->prepare(
            "INSERT INTO commande (date_commande, user_id, statut, date_limite)
             VALUES (:date_commande, :user_id, :statut,
                     CASE WHEN :est_brouillon = 1 THEN datetime('now', '+48 hours') ELSE NULL END)"
        );
        $stmt->execute([
            'date_commande' => $this->date_commande,
            'user_id' => $this->user_id,
            'statut' => $this->statut,
            'est_brouillon' => $this->statut === 'draft' ? 1 : 0,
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
        return $this->id;
    }
    public function modifier(){
        $pdo = $this->app->get('db');
        $stmt = $pdo->prepare(
            "UPDATE commande
             SET date_commande = :date_commande,
                 user_id = :user_id,
                 statut = :statut,
                 date_limite = CASE WHEN :est_brouillon = 1 THEN datetime('now', '+48 hours') ELSE NULL END
             WHERE id = :id"
        );
        $stmt->execute([
            'date_commande' => $this->date_commande,
            'user_id' => $this->user_id,
            'statut' => $this->statut,
            'est_brouillon' => $this->statut === 'draft' ? 1 : 0,
            'id' => $this->id
        ]);
    }
    public function supprimer(){
        $pdo = $this->app->get('db');
        $stmt = $pdo->prepare(
            "DELETE FROM commande WHERE id = :id"
        );
        $stmt->execute([
            'id' => $this->id
        ]);
    }
    public function valider($data): array{
        $erreurs = [];
        if (empty($data['date_commande'])) {
            $erreurs['date_commande'] = 'La date de commande est obligatoire.';
        }
        if(!isset($data['user_id'])) {
            $erreurs['user_id'] = 'L\'ID de l\'utilisateur est obligatoire.';
        }
        if (empty($data['statut'])) {
            $erreurs['statut'] = 'Le statut est obligatoire.';
        } elseif (!in_array($data['statut'], ['draft', 'validated', 'cancelled', 'delivered'], true)) {
            $erreurs['statut'] = 'Le statut doit être l\'un des suivants : draft, validated, cancelled, delivered.';
        }
        return $erreurs;
    }
}
