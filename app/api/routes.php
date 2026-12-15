<?php

use App\api\v1\CommandeControllerV1;

Flight::route('GET /health/db', [CommandeControllerV1::class, 'database']);