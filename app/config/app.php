<?php
declare(strict_types=1);

$env = static function (string $name, string $default): string {
    $value = getenv($name);
    return $value === false ? $default : $value;
};

return [
    'environment' => $env('APP_ENV', 'development'),
    'debug' => filter_var($env('APP_DEBUG', 'true'), FILTER_VALIDATE_BOOLEAN),
    'database' => [
        'driver' => $env('DB_DRIVER', 'sqlite'),
        'path' => $env('DB_PATH', 'var/concession_voiture.db'),
        'host' => $env('DB_HOST', '127.0.0.1'),
        'port' => $env('DB_PORT', '3306'),
        'name' => $env('DB_NAME', 'concession_voiture'),
        'user' => $env('DB_USER', 'root'),
        'password' => $env('DB_PASSWORD', ''),
    ],
    'auth' => [
        'jwt_secret' => $env('JWT_SECRET', ''),
        'jwt_ttl' => (int) $env('JWT_TTL_SECONDS', '1800'),
        'issuer' => $env('JWT_ISSUER', 'concession-voiture'),
        'app_url' => rtrim($env('APP_URL', 'http://localhost:8080'), '/'),
        'environment' => $env('APP_ENV', 'development'),
    ],
    'mail' => [
        'transport' => $env('MAIL_TRANSPORT', $env('APP_ENV', 'development') === 'development' ? 'log' : 'smtp'),
        'host' => $env('MAIL_HOST', ''),
        'port' => (int) $env('MAIL_PORT', '587'),
        'username' => $env('MAIL_USERNAME', ''),
        'password' => $env('MAIL_PASSWORD', ''),
        'encryption' => $env('MAIL_ENCRYPTION', 'tls'),
        'from_address' => $env('MAIL_FROM_ADDRESS', 'no-reply@localhost'),
        'from_name' => $env('MAIL_FROM_NAME', 'Concession Voiture'),
    ],
];
