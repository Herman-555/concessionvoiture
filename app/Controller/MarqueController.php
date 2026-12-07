<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Marque;
use App\Service\Flash;
use flight\Engine;

final class MarqueController
{
    public function __construct(private Engine $app)
    {
    }

    public function formulaireCreation(array $valeurs = [], array $erreurs = []): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('gestionnaire', 'directeur');
        if ($currentUser === null) {
            return;
        }

        $valeurs += [
            'nom' => '',
            'pays_origine' => '',
            'date_creation' => '',
        ];
        $notification = isset($erreurs['_global'])
            ? ['type' => 'erreur', 'message' => $erreurs['_global']]
            : ($erreurs === []
                ? Flash::prendre()
                : ['type' => 'erreur', 'message' => 'Corrigez les champs indiqués puis réessayez.']);
        $this->app->render('marque-create', compact('valeurs', 'erreurs', 'notification', 'currentUser'));
    }

    public function enregistrer(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('gestionnaire', 'directeur');
        if ($currentUser === null) {
            return;
        }

        $valeurs = $this->lireChamps();
        $erreurs = [];

        foreach (['nom', 'pays_origine', 'date_creation'] as $champ) {
            if ($valeurs[$champ] === '') {
                $erreurs[$champ] = 'Ce champ est obligatoire.';
            }
        }

        $date = \DateTime::createFromFormat('!Y-m-d', $valeurs['date_creation']);
        if (!$date || $date->format('Y-m-d') !== $valeurs['date_creation']) {
            $erreurs['date_creation'] = 'Saisissez une date valide.';
        }

        if ($erreurs !== []) {
            $this->formulaireCreation($valeurs, $erreurs);
            return;
        }

        try {
            Marque::creer($this->app, $valeurs);
            Flash::definir('La marque a été créée.');
            $this->app->redirect('/modeles/create');
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            $erreurs['_global'] = 'La marque n’a pas pu être enregistrée. Réessayez.';
            $this->formulaireCreation($valeurs, $erreurs);
        }
    }

    private function lireChamps(): array
    {
        $donnees = $this->app->request()->data->getData();
        $valeurs = [];

        foreach ($donnees as $nom => $valeur) {
            if (is_scalar($valeur)) {
                $valeurs[$nom] = trim((string) $valeur);
            }
        }

        return $valeurs;
    }
}
