<?php
declare(strict_types=1);

namespace App\Controller;

use App\Middleware\AuthMiddleware;
use App\Model\Voiture;
use App\Service\Flash;
use flight\Engine;

final class VoitureCreationController
{
    public function __construct(private Engine $app) {}

    public function formulaire(array $valeurs = [], array $erreurs = []): void
    {
        $notification = isset($erreurs['_global'])
            ? ['type' => 'erreur', 'message' => $erreurs['_global']]
            : ($erreurs ? ['type' => 'erreur', 'message' => 'Corrigez les champs indiqués puis réessayez.'] : Flash::prendre());

        $this->app->render('voiture-create', [
            'values' => $valeurs,
            'errors' => $erreurs,
            'modeles' => (new Voiture($this->app))->obtenirModeles(),
            'notification' => $notification,
        ]);
    }

    public function enregistrer(): void
    {
        $donnees = $this->app->request()->data->getData();
        $valeurs = array_map(static fn ($valeur): string => trim((string) $valeur), array_filter($donnees, 'is_scalar'));
        $erreurs = [];

        foreach (['modele_id', 'couleur', 'prix', 'kilometrage', 'etat'] as $champ) {
            if (($valeurs[$champ] ?? '') === '') $erreurs[$champ] = 'Ce champ est obligatoire.';
        }
        if (!in_array($valeurs['etat'] ?? '', ['neuf', 'occasion'], true)) $erreurs['etat'] = 'Choisissez un état valide.';
        foreach (['prix', 'kilometrage'] as $champ) {
            if (isset($valeurs[$champ]) && (!is_numeric($valeurs[$champ]) || $valeurs[$champ] < 0)) {
                $erreurs[$champ] = 'Saisissez une valeur positive.';
            }
        }
        if ($erreurs) {
            $this->formulaire($valeurs, $erreurs);
            return;
        }

        try {
            $utilisateur = (new AuthMiddleware($this->app))->authenticatedUser();
            $id = (new Voiture($this->app))->creer([
                'modele_id' => (int) $valeurs['modele_id'],
                'couleur' => $valeurs['couleur'],
                'prix' => $valeurs['prix'],
                'kilometrage' => (int) $valeurs['kilometrage'],
                'etat' => $valeurs['etat'],
            ], $utilisateur['id'] ?? null);
            Flash::definir('La voiture a été créée.');
            $this->app->redirect('/voitures/' . $id);
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            $this->formulaire($valeurs, ['_global' => 'La voiture n’a pas pu être enregistrée. Vérifiez les informations et réessayez.']);
        }
    }
}
