<?php
declare(strict_types=1);

namespace App\Model;

use flight\Engine;

final class TableauDeBord
{
    public function __construct(private Engine $app)
    {
    }

    /** @return array{totaux: array<string, int|float>, periodes: array<int, array<string, mixed>>} */
    public function obtenirStatistiques(string $dateDebut, string $dateFin, string $groupement, string $aujourdhui): array
    {
        $pdo = $this->app->get('db');
        $driver = $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);

        $expressions = $driver === 'mysql'
            ? [
                'jour' => "DATE_FORMAT(c.date_commande, '%Y-%m-%d')",
                'semaine' => "DATE_FORMAT(c.date_commande, '%x-S%v')",
                'mois' => "DATE_FORMAT(c.date_commande, '%Y-%m')",
                'annee' => "DATE_FORMAT(c.date_commande, '%Y')",
            ]
            : [
                'jour' => "strftime('%Y-%m-%d', c.date_commande)",
                'semaine' => "strftime('%Y-S%W', c.date_commande)",
                'mois' => "strftime('%Y-%m', c.date_commande)",
                'annee' => "strftime('%Y', c.date_commande)",
            ];
        $expressionPeriode = $expressions[$groupement] ?? $expressions['jour'];

        $requete = $pdo->prepare(
            'SELECT
                COUNT(DISTINCT CASE WHEN c.date_commande <= :date_limite_total THEN c.id END) AS nombre_commandes,
                COUNT(DISTINCT CASE WHEN c.date_commande = :date_du_jour THEN c.id END) AS commandes_du_jour,
                COUNT(DISTINCT CASE WHEN c.statut = \'draft\' AND c.date_commande <= :date_limite_attente THEN c.id END) AS commandes_en_attente,
                COALESCE(SUM(CASE WHEN c.statut IN (\'validated\', \'delivered\')
                                  AND c.date_commande <= :date_limite_ca
                                  THEN l.quantite * l.prix_unitaire END), 0) AS chiffre_affaires
            FROM commande c
            LEFT JOIN ligne_commande l ON l.commande_id = c.id'
        );
        $requete->execute([
            'date_limite_total' => $aujourdhui,
            'date_du_jour' => $aujourdhui,
            'date_limite_attente' => $aujourdhui,
            'date_limite_ca' => $aujourdhui,
        ]);
        $totaux = $requete->fetch() ?: [];

        $requetePeriodes = $pdo->prepare(
            'SELECT ' . $expressionPeriode . ' AS periode,
                    COUNT(DISTINCT c.id) AS commandes_periode,
                    COUNT(DISTINCT CASE WHEN c.statut = \'draft\' THEN c.id END) AS commandes_en_attente,
                    COALESCE(SUM(CASE WHEN c.statut IN (\'validated\', \'delivered\')
                                      THEN l.quantite * l.prix_unitaire END), 0) AS chiffre_affaires
             FROM commande c
             LEFT JOIN ligne_commande l ON l.commande_id = c.id
             WHERE c.date_commande BETWEEN :date_debut AND :date_fin
               AND c.date_commande <= :date_limite
             GROUP BY periode
             ORDER BY periode DESC'
        );
        $requetePeriodes->execute([
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'date_limite' => $aujourdhui,
        ]);
        $periodes = $requetePeriodes->fetchAll();

        return [
            'totaux' => [
                'commandes_du_jour' => (int) ($totaux['commandes_du_jour'] ?? 0),
                'nombre_commandes' => (int) ($totaux['nombre_commandes'] ?? 0),
                'commandes_en_attente' => (int) ($totaux['commandes_en_attente'] ?? 0),
                'chiffre_affaires' => (float) ($totaux['chiffre_affaires'] ?? 0),
            ],
            'periodes' => $periodes,
        ];
    }

    /** @return array{stock_bas: int, commandes_retard: int} */
    public function obtenirAlertes(): array
    {
        $pdo = $this->app->get('db');

        $stockBas = $pdo->prepare(
            'SELECT COUNT(*)
             FROM voiture v
             LEFT JOIN stock_courant sc ON sc.voiture_id = v.id
             WHERE v.supprime_le IS NULL AND COALESCE(sc.quantite, 0) <= :seuil'
        );
        $stockBas->execute(['seuil' => Voiture::SEUIL_STOCK_BAS]);

        $commandesRetard = $pdo->query(
            "SELECT COUNT(*)
             FROM commande c
             WHERE c.statut IN ('draft', 'validated')
               AND c.date_limite IS NOT NULL
               AND c.date_limite < CURRENT_TIMESTAMP"
        );

        return [
            'stock_bas' => (int) $stockBas->fetchColumn(),
            'commandes_retard' => (int) $commandesRetard->fetchColumn(),
        ];
    }
}
