<?php
declare(strict_types=1);

function check(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

function request(string $method, string $url, array $fields = [], ?string $cookie = null, bool $multipart = false, string $accept = 'application/json', ?string $phpSessionId = null): array
{
    $headers = ['Accept: ' . $accept];
    if ($accept === 'application/json') {
        $headers[] = 'X-Requested-With: XMLHttpRequest';
    }
    $cookieParts = [];
    if ($cookie !== null) {
        $cookieParts[] = 'concession_voiture_auth=' . $cookie;
        $phpSessionId ??= $GLOBALS['phpSessionByAuth'][$cookie] ?? null;
    }
    if ($phpSessionId !== null) {
        $cookieParts[] = 'PHPSESSID=' . $phpSessionId;
    }
    if ($cookieParts !== []) {
        $headers[] = 'Cookie: ' . implode('; ', $cookieParts);
    }
    $content = '';
    if ($method !== 'GET') {
        if ($multipart) {
            $boundary = '----preferences-test-' . bin2hex(random_bytes(8));
            $headers[] = 'Content-Type: multipart/form-data; boundary=' . $boundary;
            foreach ($fields as $name => $value) {
                $content .= '--' . $boundary . "\r\n";
                $content .= 'Content-Disposition: form-data; name="' . $name . '"' . "\r\n\r\n";
                $content .= (string) $value . "\r\n";
            }
            $content .= '--' . $boundary . "--\r\n";
        } else {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            $content = http_build_query($fields);
        }
    }
    $context = stream_context_create(['http' => [
        'method' => $method,
        'header' => implode("\r\n", $headers),
        'content' => $method === 'GET' ? '' : $content,
        'ignore_errors' => true,
        'timeout' => 10,
    ]]);
    $body = @file_get_contents($url, false, $context);
    if ($body === false) {
        throw new RuntimeException('Requête HTTP impossible : ' . $url);
    }
    preg_match('#^HTTP/\S+\s+(\d+)#', $http_response_header[0] ?? '', $match);
    return ['status' => (int) ($match[1] ?? 0), 'body' => $body, 'headers' => $http_response_header ?? []];
}

function login(string $base, string $email = 'directeur@concession.com'): string
{
    $response = request('POST', $base . '/login', [
        'email' => $email,
        'password' => 'password123',
    ]);
    check($response['status'] === 200, 'connexion du directeur');
    foreach ($response['headers'] as $header) {
        if (preg_match('/^Set-Cookie:\s*concession_voiture_auth=([^;]+)/i', $header, $match)) {
            $authCookie = $match[1];
            continue;
        }
        if (preg_match('/^Set-Cookie:\s*PHPSESSID=([^;]+)/i', $header, $match)) {
            $phpSessionId = $match[1];
        }
    }
    if (!isset($authCookie)) throw new RuntimeException('Cookie de session absent.');
    $GLOBALS['phpSessionByAuth'][$authCookie] = $phpSessionId ?? null;
    return $authCookie;
}

function loginMembre(string $base): string
{
    return login($base, 'membre@concession.com');
}

$root = dirname(__DIR__);
$GLOBALS['phpSessionByAuth'] = [];
$dbFile = tempnam(sys_get_temp_dir(), 'preferences_');
$port = random_int(18000, 28000);
$secret = bin2hex(random_bytes(32));
$db = new PDO('sqlite:' . $dbFile);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec(file_get_contents($root . '/sql/schema.sql'));
$db->exec(file_get_contents($root . '/sql/seed.sql'));
$db->exec("INSERT INTO commande (date_commande, user_id, statut) VALUES (date('now'), 4, 'draft')");
$db = null;

$env = array_merge(getenv(), [
    'DB_DRIVER' => 'sqlite', 'DB_PATH' => $dbFile, 'JWT_SECRET' => $secret,
    'JWT_ISSUER' => 'preferences-test', 'APP_ENV' => 'development', 'APP_DEBUG' => 'false',
]);
$pipes = [];
$process = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:{$port}", '-t', $root . '/public', $root . '/public/router.php'],
    [0 => ['pipe', 'r'], 1 => ['file', 'NUL', 'a'], 2 => ['file', 'NUL', 'a']],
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

    $cookieA = login($base);
    $vehicleList = request('GET', $base . '/voitures', [], $cookieA);
    check(str_contains($vehicleList['body'], 'href="/account#preferences"'), 'lien vers les préférences visible depuis le menu');
    $save = request('POST', $base . '/account/preferences', ['language' => 'en'], $cookieA, true);
    check($save['status'] === 200, 'enregistrement des préférences');

    $db = new PDO('sqlite:' . $dbFile);
    $preference = $db->query('SELECT language, notifications_enabled FROM user_preferences WHERE user_id = 1')->fetch(PDO::FETCH_ASSOC);
    check($preference['language'] === 'en' && (int) $preference['notifications_enabled'] === 0, 'langue et désactivation enregistrées en base');
    $db = null;

    $sessionA = $GLOBALS['phpSessionByAuth'][$cookieA] ?? null;
    request('POST', $base . '/logout', [], $cookieA);
    $loginPage = request('GET', $base . '/login', [], null, false, 'text/html', $sessionA);
    check(str_contains($loginPage['body'], 'Forgot password?') && str_contains($loginPage['body'], '<html lang="en">'), 'liens publics en anglais après déconnexion');
    foreach ([
        '/signup' => 'Sign in',
        '/forgot-password' => 'Back to sign in',
        '/resend-verification' => 'Back to sign in',
        '/reset-password' => 'Sign in',
    ] as $path => $texteAttendu) {
        $page = request('GET', $base . $path, [], null, false, 'text/html', $sessionA);
        check($page['status'] === 200 && str_contains($page['body'], $texteAttendu), 'lien de navigation traduit : ' . $path);
    }
    $cookieB = login($base);
    $account = request('GET', $base . '/account', [], $cookieB);
    check($account['status'] === 200, 'page du compte après nouvelle connexion');
    check(str_contains($account['body'], '<html lang="en">') && str_contains($account['body'], 'My account'), 'libellés anglais après reconnexion');
    check(str_contains($account['body'], 'id="preferences"'), 'section de préférences accessible par son ancre');
    check(str_contains($account['body'], 'Dashboard alerts') && !preg_match('/name="notifications_enabled"[^>]*checked/', $account['body']), 'option désactivée conservée après reconnexion');

    $pagesGestion = [
        '/voitures', '/voitures/create', '/voitures/1', '/voitures/1/edit', '/corbeille',
        '/historique', '/marques/create', '/modeles/create', '/utilisateurs',
        '/utilisateurs/create', '/utilisateurs/1', '/utilisateurs/1/edit', '/admin/journal',
        '/gestion-commandes', '/gestion-commandes/1', '/tableau-de-bord',
    ];
    foreach ($pagesGestion as $path) {
        $page = request('GET', $base . $path, [], $cookieB);
        check($page['status'] === 200 && str_contains($page['body'], 'Dashboard') && str_contains($page['body'], 'Preferences'), 'navigation traduite : ' . $path);
    }
    $vehicleList = request('GET', $base . '/voitures', [], $cookieB);
    check(str_contains($vehicleList['body'], 'Liste des voitures'), 'contenu métier laissé dans la langue de la vue');

    $dashboard = request('GET', $base . '/tableau-de-bord', [], $cookieB);
    check($dashboard['status'] === 200 && str_contains($dashboard['body'], 'Alerts are disabled.'), 'alertes masquées selon la préférence');

    $saveFrench = request('POST', $base . '/account/preferences', [
        'language' => 'fr', 'notifications_enabled' => '1',
    ], $cookieB, true);
    check($saveFrench['status'] === 200, 'réactivation et retour au français');
    $dashboardFrench = request('GET', $base . '/tableau-de-bord', [], $cookieB);
    check(str_contains($dashboardFrench['body'], 'Alertes') && !str_contains($dashboardFrench['body'], 'Les alertes sont désactivées'), 'alertes visibles après réactivation');

    $cookieMembre = loginMembre($base);
    $saveEnglish = request('POST', $base . '/account/preferences', [
        'language' => 'en', 'notifications_enabled' => '1',
    ], $cookieMembre, true);
    check($saveEnglish['status'] === 200, 'choix de langue du compte membre');
    foreach (['/mes-commandes', '/create-commande', '/mes-commandes/1', '/mes-commandes/1/modifier'] as $path) {
        $page = request('GET', $base . $path, [], $cookieMembre);
        check($page['status'] === 200 && str_contains($page['body'], 'My orders'), 'navigation membre traduite : ' . $path);
    }
    $forbidden = request('GET', $base . '/admin/journal', [], $cookieMembre, false, 'text/html');
    check($forbidden['status'] === 403 && str_contains($forbidden['body'], 'Cars'), 'menu traduit sur la page 403');
    $notFound = request('GET', $base . '/route-absente', [], $cookieMembre, false, 'text/html');
    check($notFound['status'] === 404 && str_contains($notFound['body'], 'Cars'), 'menu traduit sur la page 404');

    fwrite(STDOUT, "OK : préférences enregistrées, conservées après reconnexion, et appliquées au menu, au compte et aux alertes.\n");
} finally {
    proc_terminate($process);
    foreach ($pipes as $pipe) { if (is_resource($pipe)) { fclose($pipe); } }
    @unlink($dbFile);
}
