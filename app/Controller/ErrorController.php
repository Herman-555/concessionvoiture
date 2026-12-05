<?php
declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

final class ErrorController
{
    public function __construct(private Engine $app)
    {
    }

    public function notFound(): void
    {
        $this->app->json(['error' => 'Route introuvable'], 404);
    }
}
