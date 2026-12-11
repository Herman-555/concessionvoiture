<?php
declare(strict_types=1);

function check(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

function request(string $method, string $url, array $fields = [], array $headers = []): array
{
    $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    $headers[] = 'Accept: application/json';
    $context = stream_context_create(['http' => [
        'method' => $method,
        'header' => implode("\r\n", $headers),
        'content' => http_build_query($fields),
        'ignore_errors' => true,
        'timeout' => 10,
    ]]);
    $body = file_get_contents($url, false, $context);
    if ($body === false) {
        throw new RuntimeException('Requête HTTP impossible : ' . $url);
    }
    preg_match('#^HTTP/\S+\s+(\d+)#', $http_response_header[0] ?? '', $match);
    return ['status' => (int) ($match[1] ?? 0), 'body' => $body, 'headers' => $http_response_header ?? []];
}

$root = dirname(__DIR__);
$dbFile = tempnam(sys_get_temp_dir(), 'profil_');
$port = random_int(18000, 28000);
$secret = bin2hex(random_bytes(32));
$db = new PDO('sqlite:' . $dbFile);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(file_get_contents($root . '/sql/schema.sql'));
$db->exec(file_get_contents($root . '/sql/seed.sql'));
$db = null;

$env = array_merge(getenv(), [
    'DB_DRIVER' => 'sqlite', 'DB_PATH' => $dbFile, 'JWT_SECRET' => $secret,
    'JWT_ISSUER' => 'profile-test', 'APP_ENV' => 'development', 'APP_DEBUG' => 'false',
]);
$pipes = [];
$process = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:{$port}", '-t', $root . '/public', $root . '/public/router.php'],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $pipes,
    $root,
    $env
);
if (!is_resource($process)) {
    throw new RuntimeException('Impossible de démarrer le serveur PHP.');
}

try {
    $base = "http://127.0.0.1:{$port}";
    $ready = false;
    for ($i = 0; $i < 30; $i++) {
        $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
        if ($socket !== false) { fclose($socket); $ready = true; break; }
        usleep(100_000);
    }
    check($ready, 'serveur de test démarré');

    $login = request('POST', $base . '/login', ['email' => 'membre@concession.com', 'password' => 'password123']);
    check($login['status'] === 200, 'connexion de test réussie');
    $cookie = null;
    foreach ($login['headers'] as $header) {
        if (preg_match('/^Set-Cookie:\s*concession_voiture_auth=([^;]+)/i', $header, $match)) { $cookie = $match[1]; }
    }
    check($cookie !== null, 'cookie de session émis');
    $auth = ['Cookie: concession_voiture_auth=' . $cookie];

    $attempt = request('POST', $base . '/account/profile', [
        'nom' => 'Nom Attaquant', 'email' => 'attaque@example.com', 'role' => 'directeur', 'role_id' => '2',
    ], $auth);
    check($attempt['status'] === 422, 'champs rôle refusés par la route profil');
    $db = new PDO('sqlite:' . $dbFile);
    $row = $db->query("SELECT u.nom, u.email, r.nom AS role FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE u.id=4")->fetch(PDO::FETCH_ASSOC);
    check($row['nom'] === 'Membre Test' && $row['email'] === 'membre@concession.com' && $row['role'] === 'membre', 'ni le profil ni le rôle ne changent après injection');

    $profile = request('POST', $base . '/account/profile', ['nom' => 'Membre Modifié'], $auth);
    check($profile['status'] === 200, 'nom modifiable dans le profil');
    $db = new PDO('sqlite:' . $dbFile);
    $profileRow = $db->query('SELECT nom, email FROM users WHERE id = 4')->fetch(PDO::FETCH_ASSOC);
    check($profileRow['nom'] === 'Membre Modifié' && $profileRow['email'] === 'membre@concession.com', 'le profil conserve l’e-mail actif');
    $wrongPassword = request('POST', $base . '/account/password', [
        'ancien_password' => 'mauvais', 'password' => 'Nouveau123', 'confirm_password' => 'Nouveau123',
    ], $auth);
    check($wrongPassword['status'] === 422, 'ancien mot de passe vérifié');
    $password = request('POST', $base . '/account/password', [
        'ancien_password' => 'password123', 'password' => 'Nouveau123', 'confirm_password' => 'Nouveau123',
    ], $auth);
    check($password['status'] === 200, 'changement de mot de passe autorisé avec ancien mot de passe valide');
    $newLogin = request('POST', $base . '/login', ['email' => 'membre@concession.com', 'password' => 'Nouveau123']);
    check($newLogin['status'] === 200, 'connexion possible avec le nouveau mot de passe');

    fwrite(STDOUT, "OK : profil, ancien mot de passe et refus de modification du rôle vérifiés.\n");
} finally {
    proc_terminate($process);
    foreach ($pipes as $pipe) { if (is_resource($pipe)) { fclose($pipe); } }
    proc_close($process);
    @unlink($dbFile);
}
