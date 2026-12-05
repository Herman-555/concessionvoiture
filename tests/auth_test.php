<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Service\JwtService;

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

function assertSame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL: {$message}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

/**
 * @param array<string,string> $headers
 * @param array<string,string> $fields
 * @return array{status:int,headers:array<string,string[]>,body:string}
 */
function httpRequest(string $method, string $url, array $fields = [], array $headers = [], bool $followRedirects = false): array
{
    $headerLines = [];
    foreach ($headers as $name => $value) {
        $headerLines[] = $name . ': ' . $value;
    }

    $content = '';
    if ($fields !== []) {
        $content = http_build_query($fields);
        $headerLines[] = 'Content-Type: application/x-www-form-urlencoded';
    }

    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headerLines),
            'content' => $content,
            'ignore_errors' => true,
            'follow_location' => $followRedirects ? 1 : 0,
            'max_redirects' => $followRedirects ? 5 : 0,
            'timeout' => 10,
        ],
    ]);

    $body = file_get_contents($url, false, $context);
    if ($body === false) {
        throw new RuntimeException("HTTP request failed: {$method} {$url}");
    }

    $status = 0;
    $parsedHeaders = [];
    foreach ($http_response_header ?? [] as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d+)#', $line, $m) === 1) {
            $status = (int) $m[1];
            continue;
        }
        $pos = strpos($line, ':');
        if ($pos !== false) {
            $key = strtolower(trim(substr($line, 0, $pos)));
            $val = trim(substr($line, $pos + 1));
            $parsedHeaders[$key][] = $val;
        }
    }

    return ['status' => $status, 'headers' => $parsedHeaders, 'body' => $body];
}

function extractCookie(array $responseHeaders, string $cookieName): ?string
{
    foreach ($responseHeaders['set-cookie'] ?? [] as $header) {
        if (preg_match('/^' . preg_quote($cookieName, '/') . '=([^;]+)/', $header, $m) === 1) {
            return urldecode($m[1]);
        }
    }
    return null;
}

// 1. Unit tests for JwtService
$secret = bin2hex(random_bytes(32));
$jwt = new JwtService($secret, 1800, 'library');
$issued = $jwt->issue(42);
assertTrue($issued['expires_at'] >= time() + 1795, 'JWT TTL should be ~1800 seconds');
$claims = $jwt->verify($issued['token']);
assertTrue($claims !== null, 'Issued JWT should verify');
assertSame('42', $claims['sub'], 'JWT sub should match user ID');

$parts = explode('.', $issued['token']);
$tampered = $parts[0] . '.' . $parts[1] . '.tampered_signature';
assertSame(null, $jwt->verify($tampered), 'Tampered JWT must be rejected');

// Expired JWT check
$expiredPayload = rtrim(strtr(base64_encode(json_encode([
    'iss' => 'library',
    'sub' => '42',
    'iat' => time() - 3600,
    'exp' => time() - 10,
    'jti' => bin2hex(random_bytes(16)),
], JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
$expiredHeader = $parts[0];
$expiredSig = rtrim(strtr(base64_encode(hash_hmac('sha256', $expiredHeader . '.' . $expiredPayload, $secret, true)), '+/', '-_'), '=');
assertSame(null, $jwt->verify($expiredHeader . '.' . $expiredPayload . '.' . $expiredSig), 'Expired JWT must be rejected');

// 2. Integration tests against temporary DB and PHP built-in server
$root = dirname(__DIR__);
$tempDb = tempnam(sys_get_temp_dir(), 'lib_test_db_');
if ($tempDb === false) {
    throw new RuntimeException('Cannot create temp DB file');
}
$mailLog = $root . '/var/mail.log';
$hadMailLog = is_file($mailLog);
$previousMailLog = $hadMailLog ? file_get_contents($mailLog) : null;

$port = 18089;
$baseUrl = "http://127.0.0.1:{$port}";

$baseEnv = getenv();
$env = array_merge(is_array($baseEnv) ? $baseEnv : [], [
    'APP_ENV' => 'development',
    'APP_DEBUG' => 'true',
    'APP_URL' => $baseUrl,
    'JWT_SECRET' => $secret,
    'JWT_TTL_SECONDS' => '1800',
    'JWT_ISSUER' => 'library',
    'DB_DRIVER' => 'sqlite',
    'DB_PATH' => $tempDb,
]);

// Run migration against temp DB
$migrateProc = proc_open([PHP_BINARY, $root . '/database/migrate.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $env);
$migrateOut = stream_get_contents($pipes[1]);
$migrateErr = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
$migrateCode = proc_close($migrateProc);
assertSame(0, $migrateCode, "Migration failed: {$migrateOut} {$migrateErr}");

// Start PHP server
$serverProc = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:{$port}", '-t', $root . '/public', $root . '/public/router.php'],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $sPipes,
    $root,
    $env
);
if (!is_resource($serverProc)) {
    throw new RuntimeException('Failed to start PHP test server');
}

try {
    // Wait for server readiness
    $ready = false;
    for ($i = 0; $i < 50; $i++) {
        usleep(100_000);
        $conn = @fsockopen('127.0.0.1', $port);
        if ($conn !== false) {
            fclose($conn);
            $ready = true;
            break;
        }
    }
    if (!$ready) {
        stream_set_blocking($sPipes[1], false);
        stream_set_blocking($sPipes[2], false);
        $out = stream_get_contents($sPipes[1]);
        $err = stream_get_contents($sPipes[2]);
        assertTrue(false, "Test server did not start in time. Out: {$out} Err: {$err}");
    }

    // Test GET views
    foreach (['/login', '/signup', '/forgot-password'] as $path) {
        $res = httpRequest('GET', $baseUrl . $path);
        assertSame(200, $res['status'], "GET {$path} should return 200");
        assertTrue(str_contains($res['body'], '<h1>Library</h1>'), "GET {$path} should contain Library title");
        assertTrue(str_contains($res['body'], 'Arial'), "GET {$path} should use Arial font");
    }

    // Test GET /reset-password without valid token is rejected
    $res = httpRequest('GET', $baseUrl . '/reset-password');
    assertSame(200, $res['status'], 'GET /reset-password without token renders message');
    assertTrue(str_contains($res['body'], 'invalide ou a expir'), 'GET /reset-password without token must not show form');

    // Test signup validation errors (AJAX JSON)
    $res = httpRequest('POST', $baseUrl . '/signup', [
        'nom' => '',
        'email' => 'bad',
        'telephone' => '12',
        'password' => 'short',
        'confirm_password' => 'mismatch',
    ], ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']);
    assertSame(422, $res['status'], 'Invalid signup should return 422');
    $json = json_decode($res['body'], true, 16, JSON_THROW_ON_ERROR);
    assertSame(false, $json['ok'], 'Invalid signup ok=false');
    assertTrue(isset($json['errors']['nom'], $json['errors']['email'], $json['errors']['telephone'], $json['errors']['password'], $json['errors']['confirm_password']), 'All invalid signup fields should have errors');

    // Test valid signup
    $email = 'alice@example.test';
    $password = 'MotDePasseTresRobuste2026!';
    $mailOffset = is_file($mailLog) ? filesize($mailLog) : 0;
    $res = httpRequest('POST', $baseUrl . '/signup', [
        'nom' => 'Alice Test',
        'email' => $email,
        'telephone' => '0612345678',
        'password' => $password,
        'confirm_password' => $password,
    ], ['Accept' => 'application/json']);
    assertSame(201, $res['status'], 'Valid signup should return 201');

    // Verify password is hashed with Argon2id or bcrypt (not plaintext)
    $pdo = new PDO('sqlite:' . $tempDb);
    $storedHash = (string) $pdo->query("SELECT password FROM users WHERE email = 'alice@example.test'")->fetchColumn();
    assertTrue($storedHash !== $password && str_starts_with($storedHash, '$'), 'Password in DB must be hashed');

    // Duplicate email rejected with 409
    $res = httpRequest('POST', $baseUrl . '/signup', [
        'nom' => 'Alice Clone',
        'email' => $email,
        'telephone' => '0612345678',
        'password' => $password,
        'confirm_password' => $password,
    ]);
    assertSame(409, $res['status'], 'Duplicate email should return 409');

    // Login before verification -> 403
    $res = httpRequest('POST', $baseUrl . '/login', ['email' => $email, 'password' => $password]);
    assertSame(403, $res['status'], 'Unverified user login should return 403');

    // Extract verification link from var/mail.log
    $mailContent = substr((string) file_get_contents($mailLog), $mailOffset);
    assertTrue(preg_match('#/verify-email\?token=([a-f0-9]{64})#', $mailContent, $m) === 1, 'Verification link should be logged');
    $verifyToken = $m[1];

    $res = httpRequest('GET', $baseUrl . '/verify-email?token=' . $verifyToken);
    assertSame(200, $res['status'], 'Verify email link should return 200');
    assertTrue(str_contains($res['body'], 'Adresse e-mail vérifiée'), 'Verify email confirmation message');

    // Login empty password reports password field error
    $res = httpRequest('POST', $baseUrl . '/login', ['email' => $email, 'password' => '']);
    assertSame(422, $res['status'], 'Empty password returns 422');
    $json = json_decode($res['body'], true, 16, JSON_THROW_ON_ERROR);
    assertTrue(isset($json['errors']['password']), 'Empty password should report under errors.password');

    // Rate limiting after 5 wrong passwords
    for ($i = 0; $i < 5; $i++) {
        $res = httpRequest('POST', $baseUrl . '/login', ['email' => $email, 'password' => 'WrongPassword123!']);
        assertSame(401, $res['status'], 'Wrong password returns 401');
    }
    $res = httpRequest('POST', $baseUrl . '/login', ['email' => $email, 'password' => $password]);
    assertSame(429, $res['status'], '6th attempt should be rate limited with 429');

    // Clear rate limit in temp DB to test valid login
    $pdo->exec('DELETE FROM auth_login_attempts');

    $res = httpRequest('POST', $baseUrl . '/login', ['email' => $email, 'password' => $password]);
    assertSame(200, $res['status'], 'Valid login returns 200');
    $jwtCookie = extractCookie($res['headers'], 'library_auth');
    assertTrue($jwtCookie !== null && $jwtCookie !== '', 'Login must set library_auth cookie');

    // Check /auth/session with cookie & Bearer token
    $res = httpRequest('GET', $baseUrl . '/auth/session', [], ['Cookie' => 'library_auth=' . $jwtCookie]);
    assertSame(200, $res['status'], 'GET /auth/session with cookie returns 200');
    $sessionJson = json_decode($res['body'], true, 16, JSON_THROW_ON_ERROR);
    assertSame($email, $sessionJson['user']['email'], 'Session user email matches');

    $res = httpRequest('GET', $baseUrl . '/auth/session', [], ['Authorization' => 'Bearer ' . $jwtCookie]);
    assertSame(200, $res['status'], 'GET /auth/session with Bearer token returns 200');

    // Check /account authenticated vs unauthenticated
    $res = httpRequest('GET', $baseUrl . '/account', [], ['Cookie' => 'library_auth=' . $jwtCookie]);
    assertSame(200, $res['status'], 'GET /account with cookie returns 200');
    assertTrue(str_contains($res['body'], 'Alice Test'), 'Account page greets user');

    $res = httpRequest('GET', $baseUrl . '/account');
    assertSame(303, $res['status'], 'GET /account without cookie redirects to /login');

    // Forgot password & reset password
    $mailOffset = (int) filesize($mailLog);
    $res = httpRequest('POST', $baseUrl . '/forgot-password', ['email' => $email]);
    assertSame(202, $res['status'], 'Forgot password returns 202');

    $mailContent = substr((string) file_get_contents($mailLog), $mailOffset);
    assertTrue(preg_match('#/reset-password\?token=([a-f0-9]{64})#', $mailContent, $m) === 1, 'Reset link should be logged');
    $resetToken = $m[1];

    $res = httpRequest('GET', $baseUrl . '/reset-password?token=' . $resetToken);
    assertSame(200, $res['status'], 'Valid reset token renders form');
    assertTrue(str_contains($res['body'], 'Nouveau mot de passe'), 'Reset form shown for valid token');

    $newPassword = 'NouveauMotDePasseTresRobuste2026!';
    $res = httpRequest('POST', $baseUrl . '/reset-password', [
        'token' => $resetToken,
        'password' => $newPassword,
        'confirm_password' => $newPassword,
    ]);
    assertSame(200, $res['status'], 'Reset password succeeds');

    // Old JWT session must be revoked after password reset
    $res = httpRequest('GET', $baseUrl . '/auth/session', [], ['Cookie' => 'library_auth=' . $jwtCookie]);
    assertSame(401, $res['status'], 'Old session must be revoked after password reset');

    // Login with new password & logout
    $res = httpRequest('POST', $baseUrl . '/login', ['email' => $email, 'password' => $newPassword]);
    assertSame(200, $res['status'], 'Login with new password succeeds');
    $newCookie = extractCookie($res['headers'], 'library_auth');
    assertTrue($newCookie !== null, 'New JWT cookie issued');

    $res = httpRequest('POST', $baseUrl . '/logout', [], ['Cookie' => 'library_auth=' . $newCookie]);
    assertSame(200, $res['status'], 'Logout returns 200');

    $res = httpRequest('GET', $baseUrl . '/auth/session', [], ['Cookie' => 'library_auth=' . $newCookie]);
    assertSame(401, $res['status'], 'Session must be invalid after logout');

    fwrite(STDOUT, "OK: all authentication unit and integration tests passed.\n");
} finally {
    proc_terminate($serverProc);
    foreach ($sPipes as $pipe) {
        if (is_resource($pipe)) {
            fclose($pipe);
        }
    }
    proc_close($serverProc);
    @unlink($tempDb);
    if ($hadMailLog && $previousMailLog !== null) {
        file_put_contents($mailLog, $previousMailLog);
    } elseif (!$hadMailLog && is_file($mailLog)) {
        @unlink($mailLog);
    }
}
