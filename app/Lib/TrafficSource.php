<?php

namespace App\Lib;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Where a website visitor came from. The first outside source seen in a session
 * is kept; "Direct" is replaced if a better one turns up later.
 */
class TrafficSource
{
    private const SESSION = 'traffic_source';

    /** Host pattern => name. Order matters: gemini.google.com before google. */
    private const HOSTS = [
        'chatgpt\.com'           => 'ChatGPT',
        'chat\.openai\.com'      => 'ChatGPT',
        'perplexity\.ai'         => 'Perplexity',
        'gemini\.google\.com'    => 'Gemini',
        'copilot\.microsoft\.com' => 'Copilot',
        'claude\.ai'             => 'Claude',
        'chat\.deepseek\.com'    => 'DeepSeek',
        'meta\.ai'               => 'Meta AI',
        'grok\.com'              => 'Grok',
        'google(\.com?)?\.[a-z]{2,3}' => 'Google',
        'bing\.com'              => 'Bing',
        'duckduckgo\.com'        => 'DuckDuckGo',
        'yahoo\.com'             => 'Yahoo',
        'facebook\.com'          => 'Facebook',
        'fb\.com'                => 'Facebook',
        'instagram\.com'         => 'Instagram',
        'linkedin\.com'          => 'LinkedIn',
        'youtube\.com'           => 'YouTube',
    ];

    public static function capture(Request $request): void
    {
        $found = self::detect($request);
        $known = $request->session()->get(self::SESSION);

        if ($known && ($known['source'] !== 'Direct' || $found['source'] === 'Direct')) {
            return;
        }

        $found['landing_page'] = Str::limit($request->fullUrl(), 490, '');
        $request->session()->put(self::SESSION, $found);
    }

    /** @return array{source:string,referrer:?string,landing_page:?string} */
    public static function current(Request $request): array
    {
        return $request->session()->get(self::SESSION)
            ?? ['source' => 'Direct', 'referrer' => null, 'landing_page' => null];
    }

    /** @return array{source:string,referrer:?string} */
    public static function detect(Request $request): array
    {
        $referrer = (string) $request->headers->get('referer');
        $host = strtolower((string) parse_url($referrer, PHP_URL_HOST));

        // Moving between our own pages is not an arrival.
        if ($host === strtolower($request->getHost())) {
            $referrer = $host = '';
        }

        // A tagged link says where it was posted, which beats the referrer.
        $utm = $request->query('utm_source');
        $tag = is_string($utm) ? trim(strip_tags($utm)) : '';

        $source = match (true) {
            $tag !== ''             => self::named(strtolower($tag)) ?? Str::limit($tag, 70, ''),
            $request->has('gclid')  => 'Google Ads',
            $request->has('fbclid') => 'Facebook',
            $host !== ''            => self::named($host) ?? Str::limit($host, 70, ''),
            default                 => 'Direct',
        };

        return ['source' => $source, 'referrer' => $referrer !== '' ? Str::limit($referrer, 490, '') : null];
    }

    /** A host such as "www.google.com.bd", or a utm tag such as "facebook". */
    private static function named(string $value): ?string
    {
        foreach (self::HOSTS as $pattern => $name) {
            if ($value === strtolower($name) || preg_match('/(^|\.)' . $pattern . '$/', $value)) {
                return $name;
            }
        }

        return null;
    }
}
