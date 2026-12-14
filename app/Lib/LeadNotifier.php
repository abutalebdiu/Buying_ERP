<?php

namespace App\Lib;

use App\Models\Website\WebsiteLead;
use Illuminate\Support\Facades\Log;

/** Emails a new website lead to the addresses saved on the Website Leads screen. */
class LeadNotifier
{
    /** @return list<string> */
    public static function recipients(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) gs('lead_email')))));
    }

    /** Never throws: the lead is already saved, and mail trouble is not the visitor's. */
    public static function send(WebsiteLead $lead): void
    {
        foreach (self::recipients() as $to) {
            try {
                StatementMail::send(
                    $to,
                    (string) gs('site_name'),
                    'New website lead: ' . $lead->name . ' - ' . $lead->subject,
                    view('mail_website.lead', compact('lead'))->render(),
                );
            } catch (\Throwable $e) {
                Log::warning('Website lead ' . $lead->id . ' was not emailed: ' . $e->getMessage());
            }
        }
    }
}
