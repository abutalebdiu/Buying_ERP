<?php

namespace App\Support;

use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Mailer as SymfonyMailer;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Sends one HTML email for the report schedules (design 7.16).
 *
 * It uses the mail settings saved under Settings > Notification (the same SMTP the system's other emails use),
 * and falls back to the server's own mail settings when those are not filled in.
 */
class Mailer
{
    public static function html(string $to, string $subject, string $html): void
    {
        $g = gs();
        $config = $g->mail_config ?? null;
        $name = (string) ($g->site_name ?: config('app.name'));

        if (($config->name ?? null) === 'smtp' && ! empty($config->host) && $g->email_from) {
            $ssl = ($config->enc ?? '') === 'ssl';
            $transport = new EsmtpTransport($config->host, (int) $config->port, $ssl);
            if (! $ssl) {
                $transport->setRequireTls(true);   // the password never goes unencrypted
            }
            $transport->setUsername((string) $config->username);
            $transport->setPassword((string) $config->password);
            $transport->getStream()->setTimeout(20);
            $from = new Address($g->email_from, $name);
            (new SymfonyMailer($transport))->send((new Email())->from($from)->replyTo($from)->to($to)->subject($subject)->html($html));

            return;
        }

        if (($config->name ?? null) === 'php' && $g->email_from) {
            $headers = "From: {$name} <{$g->email_from}>\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=utf-8\r\n";
            if (! @mail($to, $subject, $html, $headers)) {
                throw new \RuntimeException(__('The server did not accept the email.'));
            }

            return;
        }

        Mail::html($html, function ($m) use ($to, $subject) {
            $m->to($to)->subject($subject);
        });
    }
}
