<?php

declare(strict_types=1);

namespace App\api;

use flight\Engine;

final class DeprecationMiddleware
{
    public function __construct(private Engine $app)
    {
    }

    public function before(array $params = []): void
    {
        $response = $this->app->response();
        $response->header('Deprecation', 'true');
        $response->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
        $response->header('Link', '</api/v2>; rel="successor-version"');
    }
}
