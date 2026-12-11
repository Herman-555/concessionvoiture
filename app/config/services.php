<?php
declare(strict_types=1);

$config = Flight::get('config')['database'];

try {
    if ($config['driver'] === 'sqlite') {
        $path = $config['path'];
        $isAbsolute = str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
        if ($path !== ':memory:' && !$isAbsolute) {
            $path = PROJECT_ROOT . DIRECTORY_SEPARATOR . $path;
        }

        if ($path !== ':memory:') {
            $directory = dirname($path);
            if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                throw new RuntimeException('Impossible de créer le dossier de la base SQLite.');
            }
        }

        $pdo = new PDO('sqlite:' . $path);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } elseif ($config['driver'] === 'mysql') {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config['host'],
            $config['port'],
            $config['name']
        );
        $pdo = new PDO($dsn, $config['user'], $config['password']);
    } else {
        throw new InvalidArgumentException('DB_DRIVER doit être sqlite ou mysql.');
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->query('SELECT 1')->fetchColumn();

    Flight::set('db', $pdo);

    $auth = Flight::get('config')['auth'];
    $jwt = new App\Service\JwtService($auth['jwt_secret'], $auth['jwt_ttl'], $auth['issuer']);
    $mailer = new App\Service\Mailer(Flight::get('mail.config'));
    $authService = new App\Service\AuthService($pdo, $jwt, $auth, $mailer);
    $authMiddleware = new App\Middleware\AuthMiddleware(Flight::app(), $authService);

    Flight::set('jwt', $jwt);
    Flight::set('authService', $authService);
    Flight::set('authMiddleware', $authMiddleware);

    return $pdo;
} catch (Throwable $exception) {
    error_log('Échec de connexion à la base de données : ' . $exception->getMessage());
    throw new RuntimeException('Connexion à la base de données impossible. Vérifiez sa configuration.', 0, $exception);
}
