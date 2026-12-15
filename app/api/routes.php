<?php

use App\api\Reponse;
use App\api\DeprecationMiddleware;
use App\api\v1\CommandeControllerV1;
use App\api\v2\CommandeControllerV2;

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
}, [DeprecationMiddleware::class]);

Flight::group('/api/v2', function () {

    Flight::route('GET /health/db', [CommandeControllerV2::class, 'database']);
    Flight::route('GET /commandes', function () {
        $q = Flight::request()->query;

        CommandeControllerV2::lister(
            isset($q->statut) && $q->statut !== '' ? (string) $q->statut : null,
            isset($q->limite) && $q->limite !== '' ? (int) $q->limite : null,
            (int) ($q->decalage ?? 0)
        );
    });
    Flight::map('notFound', function () {
        if (str_starts_with(Flight::request()->url, '/api')) {
            Reponse::erreur(['Route introuvable'], 404);
        }
    });
});
