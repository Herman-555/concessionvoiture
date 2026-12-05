<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Voiture;
use App\Service\Flash;
use flight\Engine;

final class VoitureController
{
    public function __construct(private Engine $app) {}

    public function liste(): void
    {
        $modele = $this->modele();
        $requete = $this->app->request()->query;
        $page = max(1, (int) ($requete['page'] ?? 1));
        $limite = max(1, (int) ($requete['limit'] ?? 10));
        $filtres = [
            'recherche' => trim($requete['recherche'] ?? ''),
            'modele_id' => $requete['modele_id'] ?? '',
            'etat' => $requete['etat'] ?? '',
        ];
        $voitures = $modele->getAllVoituresAvecModeleMarqueCategorie(
            $limite,
            ($page - 1) * $limite,
            $requete['tri'] ?? 'id',
            $requete['ordre'] ?? 'ASC',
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
            'nombrespages' => $pages,
            'filtres' => $filtres,
            'modeles' => $modeles,
            'notification' => $notification,
        ]);
    }

    public function detail(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->json(['ok' => false, 'message' => 'Identifiant invalide.'], 404);
            return;
        }

        $modele = $this->modele();
        $voiture = $modele->obtenirDetailVoiture((int) $id);
        if (!$voiture) {
            $this->app->json(['ok' => false, 'message' => 'Voiture introuvable.'], 404);
            return;
        }

        $voiture['historique_prix'] = $voiture['historique_prix']
            ? array_map(static function (string $ligne): array {
                [$id, $prix, $createdAt] = explode('|', $ligne, 3);
                return compact('id', 'prix', 'createdAt');
            }, explode(';;', $voiture['historique_prix']))
            : [];
        $journal = $modele->obtenirJournal((int) $id);
        $notification = Flash::prendre();
        $this->app->render('voiture-detail', compact('voiture', 'journal', 'notification'));
    }

    private function modele(): Voiture
    {
        return new Voiture($this->app);
    }
}
