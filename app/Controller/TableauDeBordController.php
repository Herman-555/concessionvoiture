<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\TableauDeBord;
use DateTimeImmutable;
use flight\Engine;

final class TableauDeBordController
{
    private const ROLES = ['responsable financier', 'directeur'];
    private const GROUPEMENTS = ['jour', 'semaine', 'mois', 'annee'];

    public function __construct(private Engine $app)
    {
    }

    public function afficher(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole(...self::ROLES);
        if ($currentUser === null) {
            return;
        }

        $aujourdhui = date('Y-m-d');
        $premierJourMois = date('Y-m-01');
        $requete = $this->app->request()->query;
        $dateDebut = trim((string) ($requete['date_debut'] ?? $premierJourMois));
        $dateFin = trim((string) ($requete['date_fin'] ?? $aujourdhui));
        $groupement = (string) ($requete['groupement'] ?? 'jour');
        $erreurs = [];

        if (!$this->dateValide($dateDebut)) {
            $erreurs[] = 'La date de début est invalide.';
            $dateDebut = $premierJourMois;
        }
        if (!$this->dateValide($dateFin)) {
            $erreurs[] = 'La date de fin est invalide.';
            $dateFin = $aujourdhui;
        }
        if ($dateDebut > $dateFin) {
            $erreurs[] = 'La date de début doit être antérieure ou égale à la date de fin.';
            $dateDebut = $dateFin;
        }
        if (!in_array($groupement, self::GROUPEMENTS, true)) {
            $erreurs[] = 'Le regroupement sélectionné est invalide.';
            $groupement = 'jour';
        }

        $tableauDeBord = new TableauDeBord($this->app);
        $statistiques = $tableauDeBord->obtenirStatistiques($dateDebut, $dateFin, $groupement, $aujourdhui);
        $notificationsActives = (int) ($currentUser['notifications_enabled'] ?? 1) === 1;
        $this->app->render('tableau-de-bord', [
            'currentUser' => $currentUser,
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
            'groupement' => $groupement,
            'aujourdhui' => $aujourdhui,
            'erreurs' => $erreurs,
            'totaux' => $statistiques['totaux'],
            'periodes' => $statistiques['periodes'],
            'notificationsActives' => $notificationsActives,
            'alertes' => $notificationsActives ? $tableauDeBord->obtenirAlertes() : [],
        ]);
    }

    private function dateValide(string $date): bool
    {
        $dateFormatee = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $dateFormatee !== false && $dateFormatee->format('Y-m-d') === $date;
    }
}
