<?php
declare(strict_types=1);

use App\Controller\ErrorController;
use App\Controller\AuthController;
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

Flight::route('GET /login', [AuthController::class, 'loginForm']);
Flight::route('POST /login', [AuthController::class, 'login']);
Flight::route('GET /signup', [AuthController::class, 'signupForm']);
Flight::route('POST /signup', [AuthController::class, 'signup']);
Flight::route('GET /forgot-password', [AuthController::class, 'forgotForm']);
Flight::route('POST /forgot-password', [AuthController::class, 'forgotPassword']);
Flight::route('GET /reset-password', [AuthController::class, 'resetForm']);
Flight::route('POST /reset-password', [AuthController::class, 'resetPassword']);
Flight::route('GET /verify-email', [AuthController::class, 'verifyEmail']);
Flight::route('GET /account', [AuthController::class, 'account']);
Flight::route('GET /auth/session', [AuthController::class, 'session']);
Flight::route('POST /logout', [AuthController::class, 'logout']);

Flight::map('notFound', [new ErrorController(Flight::app()), 'notFound']);
