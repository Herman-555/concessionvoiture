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
        'path' => $env('DB_PATH', 'var/library.db'),
        'host' => $env('DB_HOST', '127.0.0.1'),
        'port' => $env('DB_PORT', '3306'),
        'name' => $env('DB_NAME', 'library'),
        'user' => $env('DB_USER', 'root'),
        'password' => $env('DB_PASSWORD', ''),
    ],
    'auth' => [
        'jwt_secret' => $env('JWT_SECRET', ''),
        'jwt_ttl' => (int) $env('JWT_TTL_SECONDS', '1800'),
        'issuer' => $env('JWT_ISSUER', 'library'),
        'app_url' => rtrim($env('APP_URL', 'http://localhost:8000'), '/'),
        'mail_from' => $env('MAIL_FROM', 'no-reply@localhost'),
        'environment' => $env('APP_ENV', 'development'),
    ],
];
