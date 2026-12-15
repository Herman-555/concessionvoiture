<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Modele;
use App\Service\Flash;
use App\Model\Commande;
use App\Model\LigneCommande;
use App\Model\Voiture;
use App\Model\Marque;
use flight\Engine;
use App\Model\Categorie;

class CommandeController
{
    public function __construct(private Engine $app)
    {
    }

    private function lireChamps(): array
    {
        $donnees = $this->app->request()->data->getData();
        $valeurs = [];

        foreach ($donnees as $nom => $valeur) {
            if (is_array($valeur)) {
                $valeurs[$nom] = $valeur;
                continue;
            }
            if (!is_scalar($valeur)) {
                continue;
            }

            $valeurs[$nom] = trim((string) $valeur);
        }

        return $valeurs;
    }
    public function createCommande(){
        $valeurs = $this->lireChamps();
        $currentUser = $this->app->get('authMiddleware')->exigerRole('membre');

        if($currentUser == null){
            return;
        }
        $erreurs = $this->validerDonneesCommande($valeurs);
        if ($erreurs !== []) {
            $this->app->render('commande-create', [
                'currentUser' => $currentUser, 'voitures' => (new Voiture($this->app))->getAllVoitures(),
                'erreurs' => $erreurs, 'valeurs' => $valeurs, 'notification' => ['type' => 'erreur', 'message' => 'Corrigez les champs indiqués.'],
            ]);
            return;
        }
        $lignesCommandes = LigneCommande::construireLignesCommande($valeurs['lignes_commandes']);
        $commande = new Commande($valeurs['date_commande'], (int) $currentUser['id'], 'draft', $lignesCommandes, $this->app);
        $commande->insertCommandes();
        Flash::definir('Commande créée avec succès.');
        $this->app->redirect('/mes-commandes');
    }
    public function pageCreation(){
        $currentUser = $this->app->get('authMiddleware')->exigerRole('membre');
        if($currentUser == null){
            return;
        }
        $this->app->render('commande-create', [
            'currentUser' => $currentUser,
            'voitures' => (new Voiture($this->app))->getAllVoitures(),
            'notification' => Flash::prendre(),
        ]);
        
    }

    public function mesCommandes(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('membre');
        if ($currentUser === null) {
            return;
        }

        [$tri, $ordre] = $this->lireTri(['id', 'date_commande', 'statut'], 'date_commande');
        $filtres = $this->lireFiltres();
        $commande = new Commande(null, (int) $currentUser['id'], '', [], $this->app);
        $this->app->render('mes-commandes', [
            'currentUser' => $currentUser,
            'commandes' => $commande->obtenirPourUtilisateur((int) $currentUser['id'], $tri, $ordre, $filtres),
            'categories' => $commande->obtenirCategories(), 'filtres' => $filtres,
            'tri' => $tri,
            'ordre' => $ordre,
            'notification' => Flash::prendre(),
        ]);
    }

    public function detailCommande(string $id): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('membre');
        if ($currentUser === null) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        $commande = new Commande(null, (int) $currentUser['id'], '', [], $this->app);
        $details = $commande->obtenirDetailsPourUtilisateur((int) $id, (int) $currentUser['id']);
        if ($details === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('commande-detail', [
            'currentUser' => $currentUser,
            'commande' => $details,
            'retourListe' => '/mes-commandes',
        ]);
    }

    public function detailGestionCommande(string $id): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('gestionnaire', 'directeur');
        if ($currentUser === null) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        $modele = new Commande(null, 0, '', [], $this->app);
        $details = $modele->obtenirDetailsGlobaux((int) $id);
        if ($details === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('commande-detail', [
            'currentUser' => $currentUser,
            'commande' => $details,
            'retourListe' => '/gestion-commandes',
        ]);
    }

    public function pageModification(string $id): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('membre');
        if ($currentUser === null || !ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }
        $modele = new Commande(null, (int) $currentUser['id'], '', [], $this->app);
        $commande = $modele->obtenirDetailsPourUtilisateur((int) $id, (int) $currentUser['id']);
        if ($commande === null) { $this->app->notFound(); return; }
        $this->app->render('commande-edit', [
            'currentUser' => $currentUser,
            'commande' => $commande,
            'voitures' => (new Voiture($this->app))->getAllVoitures(),
        ]);
    }

    public function modifierCommande(string $id): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('membre');
        if ($currentUser === null || !ctype_digit($id) || (int) $id < 1) { $this->app->notFound(); return; }
        $valeurs = $this->lireChamps();
        $erreurs = $this->validerDonneesCommande($valeurs);
        if ($erreurs !== []) {
            $this->app->render('commande-edit', ['currentUser' => $currentUser, 'commande' => ['id' => (int) $id, 'date_commande' => $valeurs['date_commande'] ?? '', 'lignes' => $valeurs['lignes_commandes'] ?? []], 'voitures' => (new Voiture($this->app))->getAllVoitures(), 'erreurs' => $erreurs]);
            return;
        }
        $lignes = LigneCommande::construireLignesCommande($valeurs['lignes_commandes']);
        $modele = new Commande(null, (int) $currentUser['id'], '', [], $this->app);
        if (!$modele->modifierPourUtilisateur((int) $id, (int) $currentUser['id'], (string) $valeurs['date_commande'], $lignes)) {
            $this->app->notFound(); return;
        }
        Flash::definir('Commande modifiée avec succès.');
        $this->app->redirect('/mes-commandes');
    }

    public function gestionCommandes(): void
    {
        $retardSeul = (string) ($this->app->request()->query['retard'] ?? '') === '1';
        $roles = $retardSeul
            ? ['gestionnaire', 'directeur', 'responsable financier']
            : ['gestionnaire', 'directeur'];
        $currentUser = $this->app->get('authMiddleware')->exigerRole(...$roles);
        if ($currentUser === null) { return; }
        [$tri, $ordre] = $this->lireTri(['id', 'client', 'date_commande', 'statut'], 'date_commande');
        $filtres = $this->lireFiltres();
        $modele = new Commande(null, 0, '', [], $this->app);
        $resultatCommandes = $modele->obtenirToutes($tri, $ordre, $filtres);
        $this->app->render('gestion-commandes', [
            'currentUser' => $currentUser,
            'commandes' => $resultatCommandes['lignes'] ?? [],
            'totalCommandes' => (int) ($resultatCommandes['total'] ?? 0),
            'categories' => $modele->obtenirCategories(), 'filtres' => $filtres,
            'tri' => $tri,
            'ordre' => $ordre,
            'notification' => Flash::prendre(),
        ]);
    }

    public function changerStatut(string $id, string $statut): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('gestionnaire', 'directeur');
        if ($currentUser === null || !ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound(); return;
        }
        $modele = new Commande(null, 0, '', [], $this->app);
        $ok = $modele->changerStatut((int) $id, $statut, (int) $currentUser['id']);
        if ($statut === 'delivered') {
            Flash::definir($ok ? 'Commande marquee comme livree.' : 'Commande introuvable ou deja traitee.', $ok ? 'succes' : 'erreur');
            $this->app->redirect('/gestion-commandes');
            return;
        }
        $messageErreur = $statut === 'validated'
            ? 'Stock insuffisant, commande introuvable ou déjà traitée.'
            : 'Commande introuvable ou déjà traitée.';
        Flash::definir($ok
            ? ($statut === 'validated' ? 'Commande validée.' : 'Commande annulée.')
            : $messageErreur, $ok ? 'succes' : 'erreur');
        $this->app->redirect('/gestion-commandes');
    }

    public function validerCommande(string $id): void { $this->changerStatut($id, 'validated'); }
    public function annulerCommande(string $id): void { $this->changerStatut($id, 'cancelled'); }
    public function livrerCommande(string $id): void { $this->changerStatut($id, 'delivered'); }

    /** @param list<string> $colonnes */
    private function lireTri(array $colonnes, string $defaut): array
    {
        $requete = $this->app->request()->query;
        $tri = (string) ($requete['tri'] ?? $defaut);
        if (!in_array($tri, $colonnes, true)) {
            $tri = $defaut;
        }
        $ordre = strtoupper((string) ($requete['ordre'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        return [$tri, $ordre];
    }

    private function lireFiltres(): array
    {
        $requete = $this->app->request()->query;
        $statuts = ['draft', 'validated', 'delivered', 'cancelled'];
        return [
            'recherche' => trim((string) ($requete['recherche'] ?? '')),
            'statut' => in_array(($requete['statut'] ?? ''), $statuts, true) ? (string) $requete['statut'] : '',
            'date_min' => (string) ($requete['date_min'] ?? ''), 'date_max' => (string) ($requete['date_max'] ?? ''),
            'categorie_id' => ctype_digit((string) ($requete['categorie_id'] ?? '')) ? (string) $requete['categorie_id'] : '',
            'retard' => (string) ($requete['retard'] ?? '') === '1' ? '1' : '',
        ];
    }

    private function validerDonneesCommande(array $valeurs): array
    {
        $erreurs = [];
        $date = (string) ($valeurs['date_commande'] ?? '');
        $dateValide = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($dateValide === false || $dateValide->format('Y-m-d') !== $date) $erreurs['date_commande'] = 'Saisissez une date valide.';
        $lignes = $valeurs['lignes_commandes'] ?? [];
        if (!is_array($lignes) || $lignes === []) { $erreurs['lignes_commandes'] = 'Ajoutez au moins un article.'; return $erreurs; }
        foreach ($lignes as $index => $ligne) {
            if (!is_array($ligne)) { $erreurs['lignes_commandes'] = 'Les articles sont invalides.'; break; }
            if (!filter_var($ligne['voiture_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) $erreurs["ligne_{$index}_voiture"] = 'Choisissez une voiture valide.';
            if (!filter_var($ligne['quantite'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) $erreurs["ligne_{$index}_quantite"] = 'La quantité doit être un entier supérieur à zéro.';
            if (!is_numeric($ligne['prix_unitaire'] ?? null) || (float) $ligne['prix_unitaire'] < 0) $erreurs["ligne_{$index}_prix"] = 'Le prix doit être positif ou nul.';
        }
        return $erreurs;
    }
}

?>
