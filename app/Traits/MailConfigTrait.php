<?php

namespace App\Traits;

use App\Models\Mail\DomainConfig;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

trait MailConfigTrait
{
    /** The saved settings of one sender domain, or [] when it is missing or unreadable. */
    public function mailConfig($domain)
    {
        try {
            $con = DomainConfig::where('id', $domain)->first();
            $email_data = json_decode($con->config, true);

            return [
                'driver'     => $email_data['mail'],
                'host'       => $email_data['host'],
                'port'       => $email_data['port'],
                'encryption' => $email_data['encryption'],
                'username'   => $email_data['user_name'],
                'password'   => $email_data['password'],
                'from'       => [
                    'address' => $email_data['address'],
                    'name'    => $email_data['name'],
                ],
            ];
        } catch (\Throwable $e) {
            Log::error($e->getMessage());
            return [];
        }
    }

    /**
     * Registers that domain as a Laravel mailer and returns its name, or null when it cannot be
     * built. The old code assigned the array to `mail` wholesale, which threw away
     * `mail.mailers` and every send then failed with "Mailer [smtp] is not defined".
     */
    public function registerMailer($domain): ?string
    {
        $c = $this->mailConfig($domain);

        if (!$c || blank($c['host'] ?? null) || blank($c['from']['address'] ?? null)) {
            return null;
        }

        $port   = (int) ($c['port'] ?: 587);
        $secure = $port === 465 || strtolower((string) ($c['encryption'] ?? '')) === 'ssl';
        $name   = 'domain_' . $domain;

        Config::set('mail.mailers.' . $name, [
            'transport' => 'smtp',
            'host'      => $c['host'],
            'port'      => $port,
            'scheme'    => $secure ? 'smtps' : 'smtp',
            'username'  => $c['username'] ?: null,
            'password'  => $c['password'] ?: null,
            'timeout'   => 30,
        ]);
        app('mail.manager')->purge($name);   // a changed setting must not be served from the mailer built earlier

        return $name;
    }
}
