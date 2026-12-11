<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Voiture;
use App\Service\Flash;
use flight\Engine;

final class CorbeilleController
{
    private const ROLES_ECRITURE = ['gestionnaire', 'directeur'];

    public function __construct(private Engine $app) {}

    public function afficher(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole(...self::ROLES_ECRITURE);
        if ($currentUser === null) {
            return;
        }

        $page = max(1, (int) ($this->app->request()->query['page'] ?? 1));
        $voiture = $this->modele();
        $voitures = $voiture->obtenirCorbeille(20, ($page - 1) * 20);
        $nombrePages = max(1, (int) ceil(($voitures[0]['total'] ?? 0) / 20));
        $notification = Flash::prendre();
        $this->app->render('corbeille-voitures', compact('voitures', 'page', 'nombrePages', 'notification', 'currentUser'));
    }

    public function supprimer(string $id): void
    {
        $this->agir(
            $id,
            'supprimerLogiquement',
            'La voiture a été déplacée dans la corbeille.',
            'La voiture n’a pas pu être supprimée. Réessayez.'
        );
    }

    public function restaurer(string $id): void
    {
        $this->agir(
            $id,
            'restaurer',
            'La voiture a été restaurée.',
            'La voiture n’a pas pu être restaurée. Réessayez.'
        );
    }

    public function supprimerDefinitivement(string $id): void
    {
        $this->agir(
            $id,
            'supprimerDefinitivement',
            'La voiture et son historique de prix ont été supprimés définitivement.',
            'La suppression définitive a échoué. Réessayez.',
            ['directeur']
        );
    }

    private function agir(
        string $id,
        string $methode,
        string $succes,
        string $echec,
        array $roles = self::ROLES_ECRITURE
    ): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole(...$roles);
        if ($currentUser === null) {
            return;
        }

        $estJson = $this->app->get('authMiddleware')->estRequeteJson();

        if (!ctype_digit($id) || (int) $id < 1) {
            if ($estJson) {
                $this->app->json(['message' => 'Voiture introuvable.'], 404);
                return;
            }
            Flash::definir('Voiture introuvable.', 'erreur');
            $this->app->redirect('/corbeille');
            return;
        }

        try {
            $userId = $currentUser['id'];
            $auteur = $currentUser['nom'] . ' (' . $currentUser['role'] . ')';

            if (!$this->modele()->$methode((int) $id, $userId, $auteur)) {
                if ($estJson) {
                    $this->app->json(['message' => 'Voiture introuvable.'], 404);
                    return;
                }
                Flash::definir('Voiture introuvable.', 'erreur');
                $this->app->redirect('/corbeille');
                return;
            }
            Flash::definir($succes);
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            Flash::definir($echec, 'erreur');
        }
        $this->app->redirect('/corbeille');
    }

    private function modele(): Voiture
    {
        return new Voiture($this->app);
    }
}
