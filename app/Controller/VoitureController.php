<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Voiture;
use App\Service\Flash;
use flight\Engine;

final class VoitureController
{
    private const ROLES_LECTURE = ['membre', 'responsable financier', 'gestionnaire', 'directeur'];
    private const ROLES_HISTORIQUE = ['directeur'];
    private const ROLES_ECRITURE = ['gestionnaire', 'directeur'];

    public function __construct(private Engine $app) {}

    public function liste(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole(...self::ROLES_LECTURE);
        if ($currentUser === null) {
            return;
        }

        $modele = $this->modele();
        $requete = $this->app->request()->query;
        $page = max(1, (int) ($requete['page'] ?? 1));
        $limite = max(1, (int) ($requete['limit'] ?? 10));
        $tri = (string) ($requete['tri'] ?? 'id');
        $ordre = strtoupper((string) ($requete['ordre'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $filtres = [
            'recherche' => trim((string) ($requete['recherche'] ?? '')),
            'modele_id' => $requete['modele_id'] ?? '',
            'etat' => $requete['etat'] ?? '',
            'stock_bas' => (string) ($requete['stock_bas'] ?? '') === '1' ? '1' : '',
        ];
        $voitures = $modele->getAllVoituresAvecModeleMarqueCategorie(
            $limite,
            ($page - 1) * $limite,
            $tri,
            $ordre,
            $filtres
        );
        $pages = max(1, (int) ceil(($voitures[0]['total'] ?? 0) / $limite));

        if (($requete['ajax'] ?? '') === '1') {
            $this->app->json(compact('voitures', 'page', 'pages'));
            return;
        }

        $modeles = $modele->obtenirModeles();
        $notification = Flash::prendre();
        $this->app->render('voitures', [
            'voitures' => $voitures,
            'page' => $page,
            'limit' => $limite,
            'tri' => $tri,
            'ordre' => $ordre,
            'nombrespages' => $pages,
            'filtres' => $filtres,
            'modeles' => $modeles,
            'notification' => $notification,
            'currentUser' => $currentUser,
        ]);
    }

    public function detail(string $id): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole(...self::ROLES_LECTURE);
        if ($currentUser === null) {
            return;
        }

        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        $modele = $this->modele();
        $voiture = $modele->obtenirDetailVoiture((int) $id);
        if (!$voiture) {
            $this->app->notFound();
            return;
        }

        $voiture['historique_prix'] = $modele->obtenirHistoriquePrix((int) $id);
        $voiture['historique_stock'] = $modele->obtenirHistoriqueStock((int) $id);
        $peutVoirHistorique = in_array($currentUser['role'], self::ROLES_HISTORIQUE, true);
        $journal = $peutVoirHistorique ? $modele->obtenirJournal((int) $id) : [];
        $notification = Flash::prendre();
        $this->app->render('voiture-detail', compact('voiture', 'journal', 'notification', 'currentUser'));
    }

    public function formulaireModification(string $id, array $valeurs = [], array $erreurs = []): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole(...self::ROLES_ECRITURE);
        if ($currentUser === null) {
            return;
        }

        if (!ctype_digit($id) || (int) $id < 1) {
            Flash::definir('Voiture introuvable.', 'erreur');
            $this->app->redirect('/voitures');
            return;
        }

        $modele = $this->modele();
        $voiture = $modele->obtenirDetailVoiture((int) $id);
        if (!$voiture) {
            Flash::definir('Voiture introuvable ou déjà supprimée.', 'erreur');
            $this->app->redirect('/voitures');
            return;
        }

        if ($valeurs === []) {
            $valeurs = [
                'modele_id' => (string) $voiture['modele_id'],
                'couleur' => (string) $voiture['couleur'],
                'prix' => (string) $voiture['prix'],
                'stock' => (string) $voiture['stock'],
                'kilometrage' => (string) $voiture['kilometrage'],
                'etat' => (string) $voiture['etat'],
            ];
        }

        $notification = isset($erreurs['_global'])
            ? ['type' => 'erreur', 'message' => $erreurs['_global']]
            : ($erreurs !== []
                ? ['type' => 'erreur', 'message' => 'Corrigez les champs indiqués puis réessayez.']
                : Flash::prendre());

        $this->app->render('voiture-edit', [
            'voiture' => $voiture,
            'values' => $valeurs,
            'errors' => $erreurs,
            'modeles' => $modele->obtenirModeles(),
            'notification' => $notification,
            'currentUser' => $currentUser,
        ]);
    }

    public function modifier(string $id): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole(...self::ROLES_ECRITURE);
        if ($currentUser === null) {
            return;
        }

        if (!ctype_digit($id) || (int) $id < 1) {
            Flash::definir('Voiture introuvable.', 'erreur');
            $this->app->redirect('/voitures');
            return;
        }

        $donnees = $this->app->request()->data->getData();
        $valeurs = array_map(static fn ($valeur): string => trim((string) $valeur), array_filter($donnees, 'is_scalar'));
        $erreurs = [];
        $voitureModel = $this->modele();

        foreach (['modele_id', 'couleur', 'prix', 'stock', 'kilometrage', 'etat'] as $champ) {
            if (($valeurs[$champ] ?? '') === '') {
                $erreurs[$champ] = 'Ce champ est obligatoire.';
            }
        }
        if (!in_array($valeurs['etat'] ?? '', ['neuf', 'occasion'], true)) {
            $erreurs['etat'] = 'Choisissez un état valide.';
        }
        if (isset($valeurs['prix']) && $valeurs['prix'] !== '' && (!is_numeric($valeurs['prix']) || (float) $valeurs['prix'] < 0)) {
            $erreurs['prix'] = 'Saisissez une valeur positive.';
        }
        foreach (['stock', 'kilometrage'] as $champ) {
            if (isset($valeurs[$champ]) && $valeurs[$champ] !== '') {
                $entier = filter_var($valeurs[$champ], FILTER_VALIDATE_INT);
                if ($entier === false || $entier < 0) {
                    $erreurs[$champ] = 'Saisissez un entier positif ou nul.';
                }
            }
        }
        if (($valeurs['modele_id'] ?? '') !== '') {
            $modeleId = filter_var($valeurs['modele_id'], FILTER_VALIDATE_INT);
            if ($modeleId === false || !$voitureModel->modeleExiste($modeleId)) {
                $erreurs['modele_id'] = 'Choisissez un modèle existant.';
            }
        }

        if ($erreurs !== []) {
            $this->formulaireModification($id, $valeurs, $erreurs);
            return;
        }

        try {
            $auteur = $currentUser['nom'] . ' (' . $currentUser['role'] . ')';

            $modifiee = $voitureModel->modifier((int) $id, [
                'modele_id' => (int) $valeurs['modele_id'],
                'couleur' => $valeurs['couleur'],
                'prix' => (float) $valeurs['prix'],
                'stock' => (int) $valeurs['stock'],
                'kilometrage' => (int) $valeurs['kilometrage'],
                'etat' => $valeurs['etat'],
            ], $currentUser['id'], $auteur);

            if (!$modifiee) {
                Flash::definir('Voiture introuvable ou déjà supprimée.', 'erreur');
                $this->app->redirect('/voitures');
                return;
            }

            Flash::definir('La voiture a été modifiée.');
            $this->app->redirect('/voitures/' . (int) $id);
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            $this->formulaireModification($id, $valeurs, [
                '_global' => 'La voiture n’a pas pu être modifiée. Vérifiez les informations et réessayez.',
            ]);
        }
    }

    public function historique(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole(...self::ROLES_HISTORIQUE);
        if ($currentUser === null) {
            return;
        }

        $requete = $this->app->request()->query;
        $page = max(1, (int) ($requete['page'] ?? 1));
        $limite = 20;
        $action = trim((string) ($requete['action'] ?? ''));
        $actionsValides = ['creation', 'modification', 'suppression_logique', 'restauration', 'suppression_definitive'];
        if (!in_array($action, $actionsValides, true)) {
            $action = '';
        }

        $actions = $this->modele()->obtenirHistoriqueGlobal($limite, ($page - 1) * $limite, $action);
        $nombrePages = max(1, (int) ceil(($actions[0]['total'] ?? 0) / $limite));
        $notification = Flash::prendre();

        $this->app->render('historique-actions', compact('actions', 'page', 'nombrePages', 'action', 'notification', 'currentUser'));
    }

    private function modele(): Voiture
    {
        return new Voiture($this->app);
    }
}
