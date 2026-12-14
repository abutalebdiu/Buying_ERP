<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

    public function __construct()
    {
        // SEC-09: nobody is trusted unless the server says so. TRUSTED_PROXIES is a
        // comma list of addresses, or * behind a load balancer/CDN that strips the header.
        $list = trim((string) env('TRUSTED_PROXIES', ''));
        $this->proxies = $list === '' ? null : ($list === '*' ? '*' : array_map('trim', explode(',', $list)));
    }

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;
}
