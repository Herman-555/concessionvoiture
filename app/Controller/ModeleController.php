<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Modele;
use App\Service\Flash;
use flight\Engine;

final class ModeleController
{
    public function __construct(private Engine $app)
    {
    }

    public function formulaireInformations(array $valeurs = [], array $erreurs = []): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('gestionnaire', 'directeur');
        if ($currentUser === null) {
            return;
        }

        $valeurs += [
            'nom' => '',
            'annee_sortie' => (string) date('Y'),
            'marque_id' => '',
            'categorie_id' => '',
        ];
        $marques = Modele::obtenirMarques($this->app);
        $categories = Modele::obtenirCategories($this->app);
        $notification = isset($erreurs['_global'])
            ? ['type' => 'erreur', 'message' => $erreurs['_global']]
            : ($erreurs === []
                ? Flash::prendre()
                : ['type' => 'erreur', 'message' => 'Corrigez les champs indiqués puis réessayez.']);

        $this->app->render(
            'modele-create',
            compact('valeurs', 'erreurs', 'marques', 'categories', 'notification', 'currentUser')
        );
    }

    public function validerInformations(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('gestionnaire', 'directeur');
        if ($currentUser === null) {
            return;
        }

        $valeurs = $this->lireChamps();
        $erreurs = $this->validerChampsPrincipaux($valeurs);

        if ($erreurs !== []) {
            $this->formulaireInformations($valeurs, $erreurs);
            return;
        }

        $specifications = [
            'carburant' => '',
            'cylindree' => '',
            'puissance_ch' => '',
            'nombre_cylindres' => '',
            'transmission' => '',
        ];

        $this->afficherFormulaireSpecifications($valeurs, $specifications, []);
    }

    public function enregistrerAvecSpecifications(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('gestionnaire', 'directeur');
        if ($currentUser === null) {
            return;
        }

        $valeurs = $this->lireChamps();
        if (isset($valeurs['retour'])) {
            $this->formulaireInformations($valeurs);
            return;
        }

        $erreursPrincipales = $this->validerChampsPrincipaux($valeurs);
        if ($erreursPrincipales !== []) {
            $this->formulaireInformations($valeurs, $erreursPrincipales);
            return;
        }

        $erreurs = [];
        $specifications = [
            'carburant' => $valeurs['carburant'] ?? '',
            'cylindree' => $valeurs['cylindree'] ?? '',
            'puissance_ch' => $valeurs['puissance_ch'] ?? '',
            'nombre_cylindres' => $valeurs['nombre_cylindres'] ?? '',
            'transmission' => $valeurs['transmission'] ?? '',
        ];

        foreach (['carburant', 'cylindree', 'puissance_ch'] as $champ) {
            if ($specifications[$champ] === '') {
                $erreurs[$champ] = 'Ce champ est obligatoire.';
            }
        }

        foreach (['cylindree', 'puissance_ch', 'nombre_cylindres'] as $champ) {
            if ($specifications[$champ] !== ''
                && (!is_numeric($specifications[$champ]) || (float) $specifications[$champ] <= 0)
            ) {
                $erreurs[$champ] = 'Saisissez un nombre supérieur à zéro.';
            }
        }

        if ($erreurs !== []) {
            $this->afficherFormulaireSpecifications($valeurs, $specifications, $erreurs);
            return;
        }

        try {
            Modele::creerAvecSpecifications(
                $this->app,
                [
                    'nom' => $valeurs['nom'],
                    'annee_sortie' => (int) $valeurs['annee_sortie'],
                    'marque_id' => (int) $valeurs['marque_id'],
                    'categorie_id' => (int) $valeurs['categorie_id'],
                ],
                [
                    'carburant' => $specifications['carburant'],
                    'cylindree' => $specifications['cylindree'],
                    'puissance_ch' => (int) $specifications['puissance_ch'],
                    'nombre_cylindres' => $specifications['nombre_cylindres'] === ''
                        ? null
                        : (int) $specifications['nombre_cylindres'],
                    'transmission' => $specifications['transmission'] ?: null,
                ]
            );

            Flash::definir('Le modèle et ses spécifications moteur ont été enregistrés.');
            $this->app->redirect('/voitures/create');
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            $this->afficherFormulaireSpecifications(
                $valeurs,
                $specifications,
                ['_global' => 'Le modèle n’a pas pu être enregistré. Vérifiez les informations et réessayez.']
            );
        }
    }

    private function validerChampsPrincipaux(array $valeurs): array
    {
        $erreurs = [];

        foreach (['nom', 'annee_sortie', 'marque_id', 'categorie_id'] as $champ) {
            if (($valeurs[$champ] ?? '') === '') {
                $erreurs[$champ] = 'Ce champ est obligatoire.';
            }
        }

        $annee = filter_var($valeurs['annee_sortie'] ?? '', FILTER_VALIDATE_INT);
        if ($annee === false || $annee < 1886 || $annee > (int) date('Y') + 1) {
            $erreurs['annee_sortie'] = 'Saisissez une année valide.';
        }

        $marqueId = filter_var($valeurs['marque_id'] ?? '', FILTER_VALIDATE_INT);
        if ($marqueId === false || !Modele::marqueExiste($this->app, $marqueId)) {
            $erreurs['marque_id'] = 'Choisissez une marque existante.';
        }

        $categorieId = filter_var($valeurs['categorie_id'] ?? '', FILTER_VALIDATE_INT);
        if ($categorieId === false || !Modele::categorieExiste($this->app, $categorieId)) {
            $erreurs['categorie_id'] = 'Choisissez une catégorie existante.';
        }

        return $erreurs;
    }

    private function afficherFormulaireSpecifications(
        array $valeurs,
        array $specifications,
        array $erreurs
    ): void {
        $this->app->render(
            'modele-specifications',
            [
                'valeurs' => $valeurs,
                'specifications' => $specifications,
                'erreurs' => $erreurs,
                'notification' => isset($erreurs['_global'])
                    ? ['type' => 'erreur', 'message' => $erreurs['_global']]
                    : null,
            ]
        );
    }

    private function lireChamps(): array
    {
        $donnees = $this->app->request()->data->getData();
        $valeurs = [];

        foreach ($donnees as $nom => $valeur) {
            if (!is_scalar($valeur)) {
                continue;
            }

            $valeurs[$nom] = trim((string) $valeur);
        }

        return $valeurs;
    }
}
