<?php
declare(strict_types=1);

namespace App\Model;

use PDO;

final class PreferenceUtilisateur
{
    public function __construct(private PDO $db)
    {
    }

    public function enregistrer(int $userId, string $langue, bool $notificationsActives): void
    {
        $requete = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'INSERT INTO user_preferences (user_id, language, notifications_enabled, updated_at) '
                . 'VALUES (:user_id, :language, :notifications_enabled, CURRENT_TIMESTAMP) '
                . 'ON DUPLICATE KEY UPDATE language = VALUES(language), '
                . 'notifications_enabled = VALUES(notifications_enabled), updated_at = CURRENT_TIMESTAMP'
            : 'INSERT INTO user_preferences (user_id, language, notifications_enabled, updated_at) '
                . 'VALUES (:user_id, :language, :notifications_enabled, CURRENT_TIMESTAMP) '
                . 'ON CONFLICT(user_id) DO UPDATE SET language = excluded.language, '
                . 'notifications_enabled = excluded.notifications_enabled, updated_at = CURRENT_TIMESTAMP';

        $this->db->prepare($requete)->execute([
            'user_id' => $userId,
            'language' => $langue,
            'notifications_enabled' => $notificationsActives ? 1 : 0,
        ]);
    }
}
