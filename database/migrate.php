<?php
declare(strict_types=1);

define('PROJECT_ROOT', dirname(__DIR__));
require PROJECT_ROOT . '/vendor/autoload.php';
require PROJECT_ROOT . '/app/config/env.php';

Flight::set('config', require PROJECT_ROOT . '/app/config/app.php');
$pdo = require PROJECT_ROOT . '/app/config/services.php';

fwrite(STDOUT, "Connexion à la base de données fonctionnelle. Aucune migration appliquée.\n");
