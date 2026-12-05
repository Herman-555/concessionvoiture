<?php
declare(strict_types=1);

use App\Controller\ErrorController;
use App\Controller\ExampleController;
use App\Controller\HealthController;
use App\Controller\HelloController;
use App\Controller\HomeController;

// Une route délègue le traitement HTTP à une méthode de contrôleur.
Flight::route('GET /', [HomeController::class, 'index']);
Flight::route('GET /health/db', [HealthController::class, 'database']);
Flight::route('GET /hello/@name', [HelloController::class, 'show']);
Flight::route('GET /example/search', [ExampleController::class, 'search']);
Flight::route('POST /example/submit', [ExampleController::class, 'submit']);

Flight::map('notFound', [new ErrorController(Flight::app()), 'notFound']);
