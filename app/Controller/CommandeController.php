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
        $lignesCommandes = LigneCommande::construireLignesCommande($valeurs['lignes_commandes'] ?? []);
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
        $commande = new Commande(null, (int) $currentUser['id'], '', [], $this->app);
        $this->app->render('mes-commandes', [
            'currentUser' => $currentUser,
            'commandes' => $commande->obtenirPourUtilisateur((int) $currentUser['id'], $tri, $ordre),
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
        $lignes = LigneCommande::construireLignesCommande($valeurs['lignes_commandes'] ?? []);
        $modele = new Commande(null, (int) $currentUser['id'], '', [], $this->app);
        if (!$modele->modifierPourUtilisateur((int) $id, (int) $currentUser['id'], (string) $valeurs['date_commande'], $lignes)) {
            $this->app->notFound(); return;
        }
        Flash::definir('Commande modifiée avec succès.');
        $this->app->redirect('/mes-commandes');
    }

    public function gestionCommandes(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('gestionnaire', 'directeur');
        if ($currentUser === null) { return; }
        [$tri, $ordre] = $this->lireTri(['id', 'client', 'date_commande', 'statut'], 'date_commande');
        $modele = new Commande(null, 0, '', [], $this->app);
        $this->app->render('gestion-commandes', [
            'currentUser' => $currentUser,
            'commandes' => $modele->obtenirToutes($tri, $ordre),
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
        $ok = $modele->changerStatut((int) $id, $statut);
        Flash::definir($ok
            ? ($statut === 'validated' ? 'Commande validée.' : 'Commande annulée.')
            : 'Commande introuvable ou déjà traitée.', $ok ? 'succes' : 'erreur');
        $this->app->redirect('/gestion-commandes');
    }

    public function validerCommande(string $id): void { $this->changerStatut($id, 'validated'); }
    public function annulerCommande(string $id): void { $this->changerStatut($id, 'cancelled'); }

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
}

?>
