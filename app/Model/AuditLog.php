<?php
declare(strict_types=1);

namespace App\Model;

use PDO;
use RuntimeException;

final class AuditLog
{
    public function __construct(private PDO $db)
    {
    }

    public function insertAuditLog(string $action, string $description, ?int $userId = null): void
    {
        $typeId = (new TypeAction($this->db))->getIdByNomAction($action);

        if ($typeId === null) {
            throw new RuntimeException(sprintf('Type d’action d’audit introuvable : %s', $action));
        }

        $insert = $this->db->prepare(
            'INSERT INTO AuditLog (description_log, id_type_action, id_user, created_at)
             VALUES (substr(:description_log, 1, 255), :id_type_action, :id_user, CURRENT_TIMESTAMP)'
        );
        $insert->execute([
            'description_log' => $description,
            'id_type_action' => $typeId,
            'id_user' => $userId,
        ]);
    }

    /** @return array{lignes:array<int,array<string,mixed>>,total:int} */
    public function lister(int $limite, int $decalage, array $filtres): array
    {
        $conditions = [];
        $parametres = [];

        if (($filtres['action_id'] ?? '') !== '') {
            $conditions[] = 'a.id_type_action = :action_id';
            $parametres['action_id'] = (int) $filtres['action_id'];
        }
        if (($filtres['user_id'] ?? '') !== '') {
            $conditions[] = 'a.id_user = :user_id';
            $parametres['user_id'] = (int) $filtres['user_id'];
        }
        if (($filtres['date_debut'] ?? '') !== '') {
            $conditions[] = 'a.created_at >= :date_debut';
            $parametres['date_debut'] = $filtres['date_debut'] . ' 00:00:00';
        }
        if (($filtres['date_fin'] ?? '') !== '') {
            $conditions[] = "a.created_at < datetime(:date_fin, '+1 day')";
            $parametres['date_fin'] = $filtres['date_fin'];
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $count = $this->db->prepare('SELECT COUNT(*) FROM AuditLog a' . $where);
        $count->execute($parametres);

        $query = $this->db->prepare(
            'SELECT a.id, a.description_log, a.created_at, a.id_type_action,
                    ta.nom_action, a.id_user, u.nom AS utilisateur_nom, u.email AS utilisateur_email
             FROM AuditLog a
             JOIN type_action ta ON ta.id = a.id_type_action
             LEFT JOIN users u ON u.id = a.id_user'
             . $where . '
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT :limite OFFSET :decalage'
        );
        foreach ($parametres as $nom => $valeur) {
            $query->bindValue(':' . $nom, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $query->bindValue(':limite', $limite, PDO::PARAM_INT);
        $query->bindValue(':decalage', $decalage, PDO::PARAM_INT);
        $query->execute();

        return ['lignes' => $query->fetchAll(), 'total' => (int) $count->fetchColumn()];
    }

    public function obtenirTypesAction(): array
    {
        return $this->db->query('SELECT id, nom_action FROM type_action ORDER BY nom_action')->fetchAll();
    }

    public function obtenirUtilisateurs(): array
    {
        return $this->db->query('SELECT id, nom, email FROM users ORDER BY nom, id')->fetchAll();
    }
}
