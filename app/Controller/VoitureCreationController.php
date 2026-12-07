<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Voiture;
use App\Service\Flash;
use flight\Engine;

final class VoitureCreationController
{
    private const ROLES_ECRITURE = ['gestionnaire', 'directeur'];

    public function __construct(private Engine $app) {}

    public function formulaire(array $valeurs = [], array $erreurs = []): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole(...self::ROLES_ECRITURE);
        if ($currentUser === null) {
            return;
        }

        $notification = isset($erreurs['_global'])
            ? ['type' => 'erreur', 'message' => $erreurs['_global']]
            : ($erreurs ? ['type' => 'erreur', 'message' => 'Corrigez les champs indiqués puis réessayez.'] : Flash::prendre());

        $this->app->render('voiture-create', [
            'values' => $valeurs,
            'errors' => $erreurs,
            'modeles' => (new Voiture($this->app))->obtenirModeles(),
            'notification' => $notification,
            'currentUser' => $currentUser,
        ]);
    }

    public function enregistrer(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole(...self::ROLES_ECRITURE);
        if ($currentUser === null) {
            return;
        }

        $donnees = $this->app->request()->data->getData();
        $valeurs = array_map(static fn ($valeur): string => trim((string) $valeur), array_filter($donnees, 'is_scalar'));
        $erreurs = [];
        $voitureModel = new Voiture($this->app);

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

        if ($erreurs) {
            $this->formulaire($valeurs, $erreurs);
            return;
        }

        try {
            $auteur = $currentUser['nom'] . ' (' . $currentUser['role'] . ')';

            $id = $voitureModel->creer([
                'modele_id' => (int) $valeurs['modele_id'],
                'couleur' => $valeurs['couleur'],
                'prix' => (float) $valeurs['prix'],
                'stock' => (int) $valeurs['stock'],
                'kilometrage' => (int) $valeurs['kilometrage'],
                'etat' => $valeurs['etat'],
            ], $currentUser['id'], $auteur);

            Flash::definir('La voiture a été créée.');
            $this->app->redirect('/voitures/' . $id);
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            $this->formulaire($valeurs, ['_global' => 'La voiture n’a pas pu être enregistrée. Vérifiez les informations et réessayez.']);
        }
    }
}
