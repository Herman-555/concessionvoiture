<?php

use App\Controller\HealthController;

Flight::route('GET /health/db', [HealthController::class, 'database']);