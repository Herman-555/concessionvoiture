<?php
declare(strict_types=1);

namespace App\Service;

final class Flash
{
    public static function definir(string $message, string $type = 'succes'): void
    {
        $_SESSION['notification'] = [
            'message' => $message,
            'type' => $type,
        ];
    }

    public static function prendre(): ?array
    {
        $notification = $_SESSION['notification'] ?? null;
        unset($_SESSION['notification']);

        return is_array($notification) ? $notification : null;
    }
}
