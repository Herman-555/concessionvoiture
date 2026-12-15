<?php
declare(strict_types=1);

define('PROJECT_ROOT', dirname(__DIR__, 2));

require PROJECT_ROOT . '/vendor/autoload.php';
require __DIR__ . '/env.php';

$runtimeDirectory = PROJECT_ROOT . '/var';
if (!is_dir($runtimeDirectory) && !mkdir($runtimeDirectory, 0775, true) && !is_dir($runtimeDirectory)) {
    throw new RuntimeException('Impossible de créer le dossier var/.');
}

require __DIR__ . '/errors.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$config = require __DIR__ . '/app.php';
Flight::set('config', $config);
Flight::set('auth.config', $config['auth']);
Flight::set('mail.config', $config['mail']);
Flight::set('flight.views.path', PROJECT_ROOT . '/app/views');

require __DIR__ . '/services.php';
require __DIR__ . '/routes.php';
require PROJECT_ROOT . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'routes.php';

Flight::set('flight.log_errors', true);

Flight::start();
