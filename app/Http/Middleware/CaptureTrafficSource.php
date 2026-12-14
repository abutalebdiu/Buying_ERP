<?php

namespace App\Http\Middleware;

use App\Lib\TrafficSource;
use Closure;
use Illuminate\Http\Request;

class CaptureTrafficSource
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') && !$request->ajax() && $request->hasSession()) {
            TrafficSource::capture($request);
        }

        return $next($request);
    }
}
