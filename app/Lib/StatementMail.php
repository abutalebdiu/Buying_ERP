<?php

namespace App\Lib;

use RuntimeException;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * An email with attachments, sent through the SMTP account saved under
 * Settings → Email — the same one the system's notifications use.
 *
 * A test replaces the connection by binding `statement.transport`.
 */
class StatementMail
{
    /** @param array<int,array{name:string,data:string,type:string}> $files */
    public static function send(string $to, string $toName, string $subject, string $html, array $files = []): void
    {
        $from = new Address((string) gs('email_from'), (string) gs('site_name'));

        $mail = (new Email())
            ->from($from)
            ->replyTo($from)
            ->to(new Address($to, $toName))
            ->subject($subject)
            ->html($html);

        foreach ($files as $file) {
            $mail->attach($file['data'], $file['name'], $file['type']);
        }

        (new Mailer(self::transport()))->send($mail);
    }

    private static function transport(): TransportInterface
    {
        if (app()->bound('statement.transport')) {
            return app('statement.transport');
        }

        if (!gs('en')) {
            throw new RuntimeException('Email sending is switched off in the settings.');
        }

        $config = gs('mail_config');

        if (($config->name ?? null) !== 'smtp' || empty($config->host)) {
            throw new RuntimeException('Set up SMTP under Settings → Email first.');
        }

        $ssl       = ($config->enc ?? '') === 'ssl';
        $transport = new EsmtpTransport($config->host, (int) $config->port, $ssl);

        if (!$ssl) {
            $transport->setRequireTls(true);      // never send the password unencrypted
        }

        $transport->setUsername($config->username);
        $transport->setPassword($config->password);
        $transport->getStream()->setTimeout(20);

        return $transport;
    }
}
