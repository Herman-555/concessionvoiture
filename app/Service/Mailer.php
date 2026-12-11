<?php
declare(strict_types=1);

namespace App\Service;

use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class Mailer
{
    /** @param array{transport:string,host:string,port:int,username:string,password:string,encryption:string,from_address:string,from_name:string} $config */
    public function __construct(private array $config)
    {
    }

    public function envoyer(string $destinataire, string $nom, string $sujet, string $texte, string $html): void
    {
        if ($this->config['transport'] === 'log') {
            $this->enregistrerLocalement($destinataire, $sujet, $texte);
            return;
        }

        if ($this->config['transport'] !== 'smtp' || $this->config['host'] === '') {
            throw new RuntimeException('La configuration SMTP du courrier est incomplète.');
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $this->config['host'];
        $mail->Port = $this->config['port'];
        $mail->SMTPAuth = $this->config['username'] !== '';
        if ($mail->SMTPAuth) {
            $mail->Username = $this->config['username'];
            $mail->Password = $this->config['password'];
        }
        if ($this->config['encryption'] === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($this->config['encryption'] === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($this->config['encryption'] !== 'none') {
            throw new RuntimeException('MAIL_ENCRYPTION doit être tls, ssl ou none.');
        }

        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->setFrom($this->config['from_address'], $this->config['from_name']);
        $mail->addAddress($destinataire, $nom);
        $mail->Subject = $sujet;
        $mail->isHTML(true);
        $mail->Body = $html;
        $mail->AltBody = $texte;
        $mail->send();
    }

    private function enregistrerLocalement(string $destinataire, string $sujet, string $texte): void
    {
        $chemin = dirname(__DIR__, 2) . '/var/mail.log';
        $message = sprintf(
            "To: %s\nSubject: %s\n%s\n\n",
            $destinataire,
            str_replace(["\r", "\n"], '', $sujet),
            $texte
        );

        if (file_put_contents($chemin, $message, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Impossible d’écrire le journal local des e-mails.');
        }
    }
}
