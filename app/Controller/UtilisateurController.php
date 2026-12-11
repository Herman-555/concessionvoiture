<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use App\Service\Flash;
use flight\Engine;

final class UtilisateurController
{
    public function __construct(private Engine $app) {}

    public function liste(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('directeur');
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
            'role_id' => $requete['role_id'] ?? '',
        ];

        $utilisateurs = $modele->lister(
            $limite,
            ($page - 1) * $limite,
            $tri,
            $ordre,
            $filtres
        );
        $pages = max(1, (int) ceil(($utilisateurs[0]['total'] ?? 0) / $limite));

        if (($requete['ajax'] ?? '') === '1') {
            $this->app->json(compact('utilisateurs', 'page', 'pages'));
            return;
        }

        $roles = $modele->obtenirRoles();
        $notification = Flash::prendre();
        $this->app->render('utilisateurs', [
            'utilisateurs' => $utilisateurs,
            'page' => $page,
            'limit' => $limite,
            'tri' => $tri,
            'ordre' => $ordre,
            'nombrespages' => $pages,
            'filtres' => $filtres,
            'roles' => $roles,
            'notification' => $notification,
            'currentUser' => $currentUser,
        ]);
    }

    public function detail(string $id): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('directeur');
        if ($currentUser === null) {
            return;
        }

        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        $utilisateur = $this->modele()->obtenirParId((int) $id);
        if (!$utilisateur) {
            $this->app->notFound();
            return;
        }

        $notification = Flash::prendre();
        $this->app->render('utilisateur-detail', compact('utilisateur', 'notification', 'currentUser'));
    }

    public function formulaireCreation(array $valeurs = [], array $erreurs = []): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('directeur');
        if ($currentUser === null) {
            return;
        }

        $notification = isset($erreurs['_global'])
            ? ['type' => 'erreur', 'message' => $erreurs['_global']]
            : ($erreurs !== []
                ? ['type' => 'erreur', 'message' => 'Corrigez les champs indiqués puis réessayez.']
                : Flash::prendre());

        $this->app->render('utilisateur-create', [
            'values' => $valeurs,
            'errors' => $erreurs,
            'roles' => $this->modele()->obtenirRoles(),
            'notification' => $notification,
            'currentUser' => $currentUser,
        ]);
    }

    public function creer(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('directeur');
        if ($currentUser === null) {
            return;
        }

        $donnees = $this->app->request()->data->getData();
        $valeurs = array_map(static fn ($valeur): string => trim((string) $valeur), array_filter($donnees, 'is_scalar'));
        $password = (string) ($donnees['password'] ?? '');
        $confirmation = (string) ($donnees['confirm_password'] ?? '');

        $modele = $this->modele();
        $erreurs = $this->validerChampsCommuns($valeurs, $modele, null);

        if (strlen($password) < 6 || strlen($password) > 128) {
            $erreurs['password'] = 'Le mot de passe doit contenir entre 6 et 128 caractères.';
        }
        if ($password !== $confirmation) {
            $erreurs['confirm_password'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($erreurs !== []) {
            unset($valeurs['password'], $valeurs['confirm_password']);
            $this->formulaireCreation($valeurs, $erreurs);
            return;
        }

        try {
            $email = strtolower($valeurs['email']);
            $id = $modele->creer(
                $valeurs['nom'],
                $email,
                $valeurs['telephone'],
                (int) $valeurs['role_id'],
                $password
            );
            Flash::definir('L’utilisateur a été créé.');
            $this->app->redirect('/utilisateurs/' . $id);
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            unset($valeurs['password'], $valeurs['confirm_password']);
            $this->formulaireCreation($valeurs, [
                '_global' => 'L’utilisateur n’a pas pu être créé. Vérifiez les informations et réessayez.',
            ]);
        }
    }

    public function formulaireModification(string $id, array $valeurs = [], array $erreurs = []): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('directeur');
        if ($currentUser === null) {
            return;
        }

        if (!ctype_digit($id) || (int) $id < 1) {
            Flash::definir('Utilisateur introuvable.', 'erreur');
            $this->app->redirect('/utilisateurs');
            return;
        }

        $modele = $this->modele();
        $utilisateur = $modele->obtenirParId((int) $id);
        if (!$utilisateur) {
            Flash::definir('Utilisateur introuvable.', 'erreur');
            $this->app->redirect('/utilisateurs');
            return;
        }

        if ($valeurs === []) {
            $valeurs = [
                'nom' => (string) $utilisateur['nom'],
                'email' => (string) $utilisateur['email'],
                'telephone' => (string) $utilisateur['telephone'],
                'role_id' => (string) $utilisateur['role_id'],
            ];
        }

        $notification = isset($erreurs['_global'])
            ? ['type' => 'erreur', 'message' => $erreurs['_global']]
            : ($erreurs !== []
                ? ['type' => 'erreur', 'message' => 'Corrigez les champs indiqués puis réessayez.']
                : Flash::prendre());

        $this->app->render('utilisateur-edit', [
            'utilisateur' => $utilisateur,
            'values' => $valeurs,
            'errors' => $erreurs,
            'roles' => $modele->obtenirRoles(),
            'notification' => $notification,
            'currentUser' => $currentUser,
        ]);
    }

    public function modifier(string $id): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('directeur');
        if ($currentUser === null) {
            return;
        }

        if (!ctype_digit($id) || (int) $id < 1) {
            Flash::definir('Utilisateur introuvable.', 'erreur');
            $this->app->redirect('/utilisateurs');
            return;
        }

        $targetId = (int) $id;
        $modele = $this->modele();
        $actuel = $modele->obtenirParId($targetId);
        if (!$actuel) {
            Flash::definir('Utilisateur introuvable.', 'erreur');
            $this->app->redirect('/utilisateurs');
            return;
        }

        $donnees = $this->app->request()->data->getData();
        $valeurs = array_map(static fn ($valeur): string => trim((string) $valeur), array_filter($donnees, 'is_scalar'));
        $erreurs = $this->validerChampsCommuns($valeurs, $modele, $targetId);

        if (!isset($erreurs['role_id']) && $actuel['role'] === 'directeur') {
            $nouveauRoleNom = $modele->obtenirRoleNom((int) $valeurs['role_id']);
            if ($nouveauRoleNom !== 'directeur' && $modele->compterDirecteurs() <= 1) {
                $erreurs['role_id'] = 'Impossible de retirer le rôle directeur au dernier directeur.';
            }
        }

        if ($erreurs !== []) {
            $this->formulaireModification($id, $valeurs, $erreurs);
            return;
        }

        try {
            $email = strtolower($valeurs['email']);
            $modele->modifier(
                $targetId,
                $valeurs['nom'],
                $email,
                $valeurs['telephone'],
                (int) $valeurs['role_id'],
                (int) $currentUser['id']
            );
            Flash::definir('L’utilisateur a été modifié.');
            $this->app->redirect('/utilisateurs/' . $targetId);
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            $this->formulaireModification($id, $valeurs, [
                '_global' => 'L’utilisateur n’a pas pu être modifié. Vérifiez les informations et réessayez.',
            ]);
        }
    }

    public function supprimer(string $id): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('directeur');
        if ($currentUser === null) return;
        if (!ctype_digit($id) || (int) $id < 1) {
            Flash::definir('Utilisateur introuvable.', 'erreur');
            $this->app->redirect('/utilisateurs');
            return;
        }
        $targetId = (int) $id;
        if ($targetId === (int) $currentUser['id']) {
            Flash::definir('Vous ne pouvez pas supprimer votre propre compte.', 'erreur');
            $this->app->redirect('/utilisateurs');
            return;
        }
        $modele = $this->modele();
        $utilisateur = $modele->obtenirParId($targetId);
        if (!$utilisateur || $utilisateur['role'] !== 'membre') {
            Flash::definir('Seuls les comptes membres peuvent etre places dans cette corbeille.', 'erreur');
            $this->app->redirect('/utilisateurs');
            return;
        }
        try {
            $modele->mettreEnCorbeille($targetId, (int) $currentUser['id']);
            Flash::definir('Le membre et ses commandes ont ete places dans la corbeille.');
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            Flash::definir('Le membre n a pas pu etre place dans la corbeille. Reessayez.', 'erreur');
        }
        $this->app->redirect('/utilisateurs');
    }

    public function corbeille(): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('directeur');
        if ($currentUser === null) return;
        $page = max(1, (int) ($this->app->request()->query['page'] ?? 1));
        $limite = 20;
        $membres = $this->modele()->listerCorbeille($limite, ($page - 1) * $limite);
        $nombrePages = max(1, (int) ceil(($membres[0]['total'] ?? 0) / $limite));
        $notification = Flash::prendre();
        $this->app->render('corbeille-membres', compact('membres', 'page', 'nombrePages', 'notification', 'currentUser'));
    }

    public function restaurer(string $id): void
    {
        $this->agirCorbeille($id, 'restaurerDepuisCorbeille', 'Le membre et ses commandes ont ete restaures.', 'Restauration impossible.');
    }

    public function supprimerDefinitivement(string $id): void
    {
        $this->agirCorbeille($id, 'supprimerDefinitivementDepuisCorbeille', 'Le membre et ses commandes ont ete supprimes definitivement.', 'Suppression definitive impossible.');
    }

    private function agirCorbeille(string $id, string $methode, string $succes, string $echec): void
    {
        $currentUser = $this->app->get('authMiddleware')->exigerRole('directeur');
        if ($currentUser === null) return;
        if (!ctype_digit($id) || (int) $id < 1) {
            Flash::definir('Membre introuvable.', 'erreur');
            $this->app->redirect('/corbeille/membres');
            return;
        }
        try {
            if (!$this->modele()->$methode((int) $id, (int) $currentUser['id'])) {
                Flash::definir('Membre introuvable.', 'erreur');
            } else {
                Flash::definir($succes);
            }
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            Flash::definir($echec, 'erreur');
        }
        $this->app->redirect('/corbeille/membres');
    }

    /** @return array<string,string> */
    private function validerChampsCommuns(array $valeurs, Utilisateur $modele, ?int $exclureId): array
    {
        $erreurs = [];

        $nom = $valeurs['nom'] ?? '';
        if ($nom === '' || mb_strlen($nom) > 120) {
            $erreurs['nom'] = 'Saisissez un nom (120 caractères maximum).';
        }

        $email = strtolower($valeurs['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $erreurs['email'] = 'Saisissez une adresse e-mail valide.';
        } elseif ($modele->emailExiste($email, $exclureId)) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        $telephone = $valeurs['telephone'] ?? '';
        $chiffres = str_replace([' ', '+', '-', '.', '(', ')'], '', $telephone);
        if (strlen($chiffres) < 6 || strlen($chiffres) > 20 || !ctype_digit($chiffres)) {
            $erreurs['telephone'] = 'Saisissez un numéro de téléphone valide.';
        }

        $roleIdRaw = $valeurs['role_id'] ?? '';
        $roleId = filter_var($roleIdRaw, FILTER_VALIDATE_INT);
        if ($roleId === false || !$modele->roleExiste($roleId)) {
            $erreurs['role_id'] = 'Choisissez un rôle valide.';
        }

        return $erreurs;
    }

    private function modele(): Utilisateur
    {
        return new Utilisateur($this->app);
    }
}
