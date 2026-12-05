<?php
declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

final class HelloController
{
    public function __construct(private Engine $app)
    {
    }

    public function show(string $name): void
    {
        $this->app->render('hello', ['name' => $name]);
    }
}
