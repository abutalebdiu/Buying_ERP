<?php

namespace App\Http\Middleware;

use Closure;

use App\Constants\Status;
use Illuminate\Http\Request;
use App\Models\Setting\Language;
use Symfony\Component\HttpFoundation\Response;

class LanguageMiddleware
{

    public function handle($request, Closure $next)
    {
        // Admin screens follow the signed-in user's own choice (English unless they picked
        // বাংলা in the top bar), so the website's language switch never changes them.
        if ($request->is('admin', 'admin/*') && $request->hasSession() && auth('admin')->check()) {
            $own = auth('admin')->user()->locale;
            app()->setLocale(in_array($own, ['en', 'bn'], true) ? $own : 'en');
            return $next($request);
        }
        session()->put('lang', $this->getCode());
        app()->setLocale(session('lang', $this->getCode()));
        return $next($request);
    }

    public function getCode()
    {
        if (session()->has('lang')) {
            return session('lang');
        }
        $language = Language::where('is_default', Status::ENABLE)->first();
        return $language ? $language->code : 'en';
    }
}
