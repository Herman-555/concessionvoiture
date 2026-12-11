<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use flight\Engine;

final class AdminJournalController
{
    private const LIMITE = 25;

    public function __construct(private Engine $app)
    {
    }

    public function afficher(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('directeur');
        if ($currentUser === null) {
            return;
        }

        $requete = $this->app->request()->query;
        $modele = new AuditLog($this->app->get('db'));
        $filtres = [
            'action_id' => $this->entierPositif($requete['action_id'] ?? ''),
            'user_id' => $this->entierPositif($requete['user_id'] ?? ''),
            'date_debut' => $this->dateValide($requete['date_debut'] ?? ''),
            'date_fin' => $this->dateValide($requete['date_fin'] ?? ''),
        ];
        $erreurFiltre = '';
        if (($requete['date_debut'] ?? '') !== '' && $filtres['date_debut'] === '') {
            $erreurFiltre = 'La date de début est invalide.';
        } elseif (($requete['date_fin'] ?? '') !== '' && $filtres['date_fin'] === '') {
            $erreurFiltre = 'La date de fin est invalide.';
        } elseif ($filtres['date_debut'] !== '' && $filtres['date_fin'] !== ''
            && $filtres['date_debut'] > $filtres['date_fin']) {
            $erreurFiltre = 'La date de fin doit être postérieure ou égale à la date de début.';
            $filtres['date_debut'] = '';
            $filtres['date_fin'] = '';
        }

        $page = max(1, (int) ($requete['page'] ?? 1));
        $resultat = $modele->lister(self::LIMITE, ($page - 1) * self::LIMITE, $filtres);
        $nombrePages = max(1, (int) ceil($resultat['total'] / self::LIMITE));
        if ($page > $nombrePages) {
            $page = $nombrePages;
            $resultat = $modele->lister(self::LIMITE, ($page - 1) * self::LIMITE, $filtres);
        }

        $lignes = $resultat['lignes'];
        $actions = $modele->obtenirTypesAction();
        $utilisateurs = $modele->obtenirUtilisateurs();
        $this->app->render('admin-journal', compact(
            'currentUser', 'lignes', 'actions', 'utilisateurs', 'filtres',
            'page', 'nombrePages', 'erreurFiltre'
        ));
    }

    private function entierPositif(mixed $valeur): string
    {
        if (!is_scalar($valeur)) {
            return '';
        }
        $valeur = (string) $valeur;
        return ctype_digit($valeur) && (int) $valeur > 0 ? $valeur : '';
    }

    private function dateValide(mixed $valeur): string
    {
        if (!is_scalar($valeur)) {
            return '';
        }
        $valeur = (string) $valeur;
        if ($valeur === '') {
            return '';
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
        $erreurs = \DateTimeImmutable::getLastErrors();
        if ($date === false || ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0))
            || $date->format('Y-m-d') !== $valeur) {
            return '';
        }

        return $valeur;
    }
}
