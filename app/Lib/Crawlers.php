<?php

namespace App\Lib;

/**
 * Tells a program from a person by its user agent. A program can claim to be
 * anything, so these are counts of what visitors say they are.
 */
class Crawlers
{
    public const KINDS = [
        'ai'     => 'AI',
        'search' => 'Search engine',
        'social' => 'Link preview',
        'other'  => 'Other program',
    ];

    /** kind => user agent fragments. */
    private const KNOWN = [
        'search' => ['Googlebot', 'Google-InspectionTool', 'GoogleOther', 'bingbot', 'DuckDuckBot', 'YandexBot', 'Baiduspider', 'Applebot'],
        'social' => ['facebookexternalhit', 'facebookcatalog', 'Twitterbot', 'LinkedInBot', 'WhatsApp/', 'TelegramBot', 'Slackbot', 'Discordbot'],
        'ai'     => ['Amazonbot', 'Bytespider', 'meta-externalfetcher', 'DuckAssistBot', 'MistralAI-User'],
    ];

    /** @return array{name:string,kind:string}|null null means a person's browser */
    public static function identify(?string $agent): ?array
    {
        $agent = trim((string) $agent);

        if ($agent === '') {
            return ['name' => 'No user agent', 'kind' => 'other'];
        }

        // AI first: the robots.txt tokens are the same names these crawlers send.
        foreach (AiCrawlers::GROUPS as $group) {
            foreach ($group['agents'] as $name) {
                if (stripos($agent, $name) !== false) {
                    return ['name' => $name, 'kind' => 'ai'];
                }
            }
        }

        foreach (self::KNOWN as $kind => $names) {
            foreach ($names as $name) {
                if (stripos($agent, $name) !== false) {
                    return ['name' => rtrim($name, '/'), 'kind' => $kind];
                }
            }
        }

        // "Cubot" is a phone maker, not a robot.
        if (preg_match('~(?<!cu)bot\b|bot/|crawl|spider|slurp|curl/|wget|python|httpclient|headless|lighthouse|monitor|scrapy|go-http|axios|okhttp|^java/|libwww|preview~i', $agent)) {
            return ['name' => 'Other program', 'kind' => 'other'];
        }

        // Every browser says Mozilla; the rest are libraries.
        return str_starts_with($agent, 'Mozilla/') || str_starts_with($agent, 'Opera/')
            ? null
            : ['name' => 'Other program', 'kind' => 'other'];
    }
}
