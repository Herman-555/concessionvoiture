<?php
declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

final class ExampleController
{
    public function __construct(private Engine $app)
    {
    }

    public function search(): void
    {
        $query = $this->app->request()->query->q ?? '';
        $this->app->json(['method' => 'GET', 'q' => $query]);
    }

    public function submit(): void
    {
        $data = $this->app->request()->data;
        $this->app->json(['method' => 'POST', 'received' => ['name' => $data->name ?? null]], 201);
    }
}
