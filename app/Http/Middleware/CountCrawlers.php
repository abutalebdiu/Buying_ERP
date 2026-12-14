<?php

namespace App\Http\Middleware;

use App\Lib\WebRecorder;
use Closure;
use Illuminate\Http\Request;

/** Notes which search engines and AI crawlers read the public pages, after the answer is sent. */
class CountCrawlers
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        if ($request->isMethod('GET')) {
            WebRecorder::crawler($request, $response->getStatusCode());
        }
    }
}
