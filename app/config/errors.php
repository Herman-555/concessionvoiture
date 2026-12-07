<?php
declare(strict_types=1);

error_reporting(E_ALL);
$debug = getenv('APP_DEBUG');
$showErrors = filter_var($debug === false ? 'true' : $debug, FILTER_VALIDATE_BOOLEAN);
ini_set('display_errors', $showErrors ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', PROJECT_ROOT . '/var/app.log');
