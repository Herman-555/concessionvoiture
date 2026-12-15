<?php

use App\api\v1\CommandeControllerV1;

Flight::route('GET /health/db', [CommandeControllerV1::class, 'database']);
Flight::route('POST /api/v1/commandes', [CommandeControllerV1::class, 'create']);
Flight::route('PUT /api/v1/commandes/@id', [CommandeControllerV1::class, 'update']);
Flight::route('DELETE /api/v1/commandes/@id', [CommandeControllerV1::class, 'delete']);