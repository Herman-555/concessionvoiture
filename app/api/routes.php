<?php

use App\api\Reponse;
use App\api\v1\CommandeControllerV1;
use App\api\DeprecationMiddleware;

Flight::route('GET /health/db', [CommandeControllerV1::class, 'database']);

Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id',  [CommandeControllerV1::class, 'lire']);

    Flight::route('POST /commandes', [CommandeControllerV1::class, 'create']);
    Flight::route('PUT /commandes/@id', [CommandeControllerV1::class, 'update']);
    Flight::route('DELETE /commandes/@id', [CommandeControllerV1::class, 'delete']);
    Flight::map('notFound', function () {
        if (str_starts_with(Flight::request()->url, '/api')) {
            Reponse::erreur(['Route introuvable'], 404);
        }
    });
}, [new DeprecationMiddleware()]);