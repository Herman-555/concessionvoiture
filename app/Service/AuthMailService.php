<?php
declare(strict_types=1);

namespace App\Service;

final class AuthMailService
{
    public function __construct(
        private string $environment,
        private string $fromAddress,
        private string $logPath
    ) {
    }

    public function sendLink(string $recipient, string $subject, string $url, string $instruction): bool
    {
        $message = $instruction . "\n\n" . $url . "\n";

        if ($this->environment === 'development') {
            $entry = sprintf("[%s] %s\nÀ: %s\n%s\n", date(DATE_ATOM), $subject, $recipient, $message);
            return file_put_contents($this->logPath, $entry, FILE_APPEND | LOCK_EX) !== false;
        }

        $headers = [
            'From: ' . $this->fromAddress,
            'Content-Type: text/plain; charset=UTF-8',
        ];
        return mail($recipient, $subject, $message, implode("\r\n", $headers));
    }
}
