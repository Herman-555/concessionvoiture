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
    }

    /** @return array{token:string,expires_at:int} */
    public function creer(int $userId): array
    {
        $this->verifierConfig();

        $now = time();
        $expiresAt = $now + $this->ttlSeconds;

        $header = $this->base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'HS256'], JSON_THROW_ON_ERROR));
        $payload = $this->base64UrlEncode(json_encode([
            'iss' => $this->issuer,
            'sub' => $userId,
            'iat' => $now,
            'exp' => $expiresAt,
            'jti' => bin2hex(random_bytes(16)),
        ], JSON_THROW_ON_ERROR));

        $signature = $this->signer("$header.$payload");

        return [
            'token' => "$header.$payload.$signature",
            'expires_at' => $expiresAt,
        ];
    }

    /** @return array<string,mixed>|null */
    public function verifier(string $token): ?array
    {
        $this->verifierConfig();

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        if (!hash_equals($this->signer("$headerB64.$payloadB64"), $sigB64)) {
            return null;
        }

        $header = json_decode($this->base64UrlDecode($headerB64), true);
        $claims = json_decode($this->base64UrlDecode($payloadB64), true);

        if (!is_array($header) || ($header['alg'] ?? '') !== 'HS256') {
            return null;
        }

        if (!is_array($claims) || ($claims['iss'] ?? '') !== $this->issuer) {
            return null;
        }

        if (($claims['exp'] ?? 0) <= time() || (int) ($claims['sub'] ?? 0) < 1) {
            return null;
        }

        return $claims;
    }

    private function signer(string $contenu): string
    {
        return $this->base64UrlEncode(hash_hmac('sha256', $contenu, $this->secret, true));
    }

    private function verifierConfig(): void
    {
        if (strlen($this->secret) < 32) {
            throw new \RuntimeException('JWT_SECRET doit contenir au moins 32 caractères.');
        }
        if ($this->ttlSeconds < 60 || $this->ttlSeconds > 86400) {
            throw new \RuntimeException('JWT_TTL_SECONDS doit être compris entre 60 et 86400.');
        }
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        $padded = str_pad(strtr($value, '-_', '+/'), strlen($value) + (4 - strlen($value) % 4) % 4, '=');
        return base64_decode($padded, true) ?: '';
    }
}
