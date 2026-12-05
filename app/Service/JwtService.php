<?php
declare(strict_types=1);

namespace App\Service;

final class JwtService
{
    public function __construct(
        private string $secret,
        private int $ttlSeconds,
        private string $issuer
    ) {
        if (strlen($this->secret) < 32) {
            throw new \RuntimeException('JWT_SECRET doit contenir au moins 32 octets aléatoires.');
        }
        if ($this->ttlSeconds < 60 || $this->ttlSeconds > 86400) {
            throw new \RuntimeException('JWT_TTL_SECONDS doit être compris entre 60 et 86400.');
        }
    }

    /** @return array{token:string,expires_at:int} */
    public function issue(int $userId): array
    {
        $now = time();
        $expiresAt = $now + $this->ttlSeconds;
        $header = ['typ' => 'JWT', 'alg' => 'HS256'];
        $payload = [
            'iss' => $this->issuer,
            'sub' => (string) $userId,
            'iat' => $now,
            'exp' => $expiresAt,
            'jti' => bin2hex(random_bytes(16)),
        ];

        $unsigned = $this->base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR)) . '.' .
            $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));
        $signature = hash_hmac('sha256', $unsigned, $this->secret, true);

        return ['token' => $unsigned . '.' . $this->base64UrlEncode($signature), 'expires_at' => $expiresAt];
    }

    /** @return array<string,mixed>|null */
    public function verify(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
        $headerJson = $this->base64UrlDecode($encodedHeader);
        $payloadJson = $this->base64UrlDecode($encodedPayload);
        $signature = $this->base64UrlDecode($encodedSignature);
        if ($headerJson === null || $payloadJson === null || $signature === null) {
            return null;
        }

        try {
            $header = json_decode($headerJson, true, 16, JSON_THROW_ON_ERROR);
            $claims = json_decode($payloadJson, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        if (!is_array($header) || ($header['alg'] ?? null) !== 'HS256' || ($header['typ'] ?? null) !== 'JWT') {
            return null;
        }

        $expected = hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, $this->secret, true);
        if (!hash_equals($expected, $signature)) {
            return null;
        }

        $now = time();
        if (
            !is_array($claims)
            || ($claims['iss'] ?? null) !== $this->issuer
            || !isset($claims['sub'], $claims['iat'], $claims['exp'], $claims['jti'])
            || !ctype_digit((string) $claims['sub'])
            || (int) $claims['sub'] < 1
            || !is_int($claims['iat'])
            || !is_int($claims['exp'])
            || $claims['iat'] > $now + 30
            || $claims['exp'] <= $now
            || !is_string($claims['jti'])
            || preg_match('/^[a-f0-9]{32}$/', $claims['jti']) !== 1
        ) {
            return null;
        }

        return $claims;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): ?string
    {
        if ($value === '' || preg_match('/^[A-Za-z0-9_-]+$/', $value) !== 1) {
            return null;
        }

        $decoded = base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);
        return $decoded === false ? null : $decoded;
    }
}
