<?php
declare(strict_types=1);

namespace App\Model;

use flight\Engine;

final class Utilisateur
{
    public function __construct(private Engine $app) {}

    public function obtenirRoles(): array
    {
        return $this->app->get('db')
            ->query('SELECT id, nom FROM roles ORDER BY id')
            ->fetchAll();
    }

    public function roleExiste(int $roleId): bool
    {
        $stmt = $this->app->get('db')->prepare('SELECT 1 FROM roles WHERE id = :id');
        $stmt->execute(['id' => $roleId]);

        return $stmt->fetchColumn() !== false;
    }

    public function obtenirRoleNom(int $roleId): ?string
    {
        $stmt = $this->app->get('db')->prepare('SELECT nom FROM roles WHERE id = :id');
        $stmt->execute(['id' => $roleId]);
        $nom = $stmt->fetchColumn();

        return $nom === false ? null : (string) $nom;
    }

    public function lister(
        int $limit = 10,
        int $offset = 0,
        string $tri = 'id',
        string $ordre = 'ASC',
        array $filtres = []
    ): array {
        $pdo = $this->app->get('db');
        $tris = [
            'id' => 'u.id',
            'nom' => 'u.nom',
            'email' => 'u.email',
            'telephone' => 'u.telephone',
            'role' => "COALESCE(r.nom, 'membre')",
        ];
        $triColonne = $tris[$tri] ?? $tris['id'];
        $ordreSql = strtoupper($ordre) === 'DESC' ? 'DESC' : 'ASC';

        $where = [];
        $params = [];

        if (($filtres['recherche'] ?? '') !== '') {
            $where[] = '(u.nom LIKE :recherche OR u.email LIKE :recherche OR u.telephone LIKE :recherche)';
            $params['recherche'] = '%' . $filtres['recherche'] . '%';
        }

        if (($filtres['role_id'] ?? '') !== '') {
            $where[] = 'COALESCE(ur.role_id, 1) = :role_id';
            $params['role_id'] = (int) $filtres['role_id'];
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmt = $pdo->prepare(
            "SELECT u.id, u.nom, u.email, u.telephone,
                    COALESCE(r.id, 1) AS role_id,
                    COALESCE(r.nom, 'membre') AS role,
                    COUNT(*) OVER() AS total
             FROM users u
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r ON r.id = ur.role_id
             $whereSql
             ORDER BY $triColonne $ordreSql, u.id ASC
             LIMIT :limite OFFSET :offset"
        );
        foreach ($params as $nom => $valeur) {
            $stmt->bindValue(':' . $nom, $valeur, is_int($valeur) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->bindValue(':limite', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function obtenirParId(int $id): ?array
    {
        $stmt = $this->app->get('db')->prepare(
            "SELECT u.id, u.nom, u.email, u.telephone,
                    COALESCE(r.id, 1) AS role_id,
                    COALESCE(r.nom, 'membre') AS role
             FROM users u
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r ON r.id = ur.role_id
             WHERE u.id = :id"
        );
        $stmt->execute(['id' => $id]);
        $utilisateur = $stmt->fetch();

        return $utilisateur ?: null;
    }

    public function emailExiste(string $email, ?int $exclureId = null): bool
    {
        if ($exclureId !== null) {
            $stmt = $this->app->get('db')->prepare('SELECT 1 FROM users WHERE email = :email AND id != :id');
            $stmt->execute(['email' => $email, 'id' => $exclureId]);
        } else {
            $stmt = $this->app->get('db')->prepare('SELECT 1 FROM users WHERE email = :email');
            $stmt->execute(['email' => $email]);
        }

        return $stmt->fetchColumn() !== false;
    }

    public function compterDirecteurs(): int
    {
        return (int) $this->app->get('db')->query(
            "SELECT COUNT(*)
             FROM user_roles ur
             JOIN roles r ON r.id = ur.role_id
             WHERE r.nom = 'directeur'"
        )->fetchColumn();
    }

    public function creer(string $nom, string $email, string $telephone, int $roleId, string $password): int
    {
        $db = $this->app->get('db');
        $db->beginTransaction();

        try {
            $db->prepare(
                'INSERT INTO users (nom, email, password, telephone)
                 VALUES (:nom, :email, :password, :telephone)'
            )->execute([
                'nom' => $nom,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'telephone' => $telephone,
            ]);
            $id = (int) $db->lastInsertId();

            $db->prepare(
                'INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)'
            )->execute([
                'user_id' => $id,
                'role_id' => $roleId,
            ]);

            $db->commit();
            return $id;
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public function modifier(
        int $id,
        string $nom,
        string $email,
        string $telephone,
        int $roleId,
        ?int $acteurId = null
    ): bool
    {
        $db = $this->app->get('db');
        $db->beginTransaction();

        try {
            $roleActuel = $db->prepare(
                "SELECT u.nom, COALESCE(r.nom, 'membre') AS role
                 FROM users u
                 LEFT JOIN user_roles ur ON ur.user_id = u.id
                 LEFT JOIN roles r ON r.id = ur.role_id
                 WHERE u.id = :id"
            );
            $roleActuel->execute(['id' => $id]);
            $utilisateurActuel = $roleActuel->fetch();
            if (!$utilisateurActuel) {
                $db->rollBack();
                return false;
            }

            $nouveauRole = $db->prepare('SELECT nom FROM roles WHERE id = :id');
            $nouveauRole->execute(['id' => $roleId]);
            $nouveauRoleNom = $nouveauRole->fetchColumn();
            if ($nouveauRoleNom === false) {
                throw new \RuntimeException('Le rôle sélectionné est introuvable.');
            }

            $stmt = $db->prepare(
                'UPDATE users
                 SET nom = :nom,
                     email = :email,
                     telephone = :telephone
                 WHERE id = :id'
            );
            $stmt->execute([
                'nom' => $nom,
                'email' => $email,
                'telephone' => $telephone,
                'id' => $id,
            ]);

            $db->prepare(
                'INSERT INTO user_roles (user_id, role_id)
                 VALUES (:user_id, :role_id)
                 ON CONFLICT(user_id) DO UPDATE SET role_id = excluded.role_id'
            )->execute([
                'user_id' => $id,
                'role_id' => $roleId,
            ]);

            if ($utilisateurActuel['role'] !== $nouveauRoleNom) {
                $description = sprintf(
                    'Rôle de %s (#%d) changé de « %s » à « %s ».',
                    $nom,
                    $id,
                    $utilisateurActuel['role'],
                    $nouveauRoleNom
                );
                (new AuditLog($db))->insertAuditLog('changement de role', $description, $acteurId);
            }

            $db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public function supprimer(int $id): bool
    {
        $stmt = $this->app->get('db')->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
