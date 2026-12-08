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
        Flash::definir('success', 'Commande créée avec succès.');
        $this->app->redirect('/create-commande');
    }
    public function pageCreation(){
        $currentUser = $this->app->get('authMiddleware')->exigerRole('membre');
        if($currentUser == null){
            return;
        }
        $this->app->render('commande-create', [
            'currentUser' => $currentUser,
            'voitures' => (new Voiture($this->app))->getAllVoitures(),
        ]);
        
    }
}

?>
