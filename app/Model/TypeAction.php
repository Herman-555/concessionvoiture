<?php
declare(strict_types=1);

namespace App\Model;

use PDO;

final class TypeAction
{
    public function __construct(private PDO $db)
    {
    }

    public function getIdByNomAction(string $nomAction): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM type_action WHERE nom_action = :nom_action LIMIT 1'
        );
        $stmt->execute(['nom_action' => $nomAction]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }
}
