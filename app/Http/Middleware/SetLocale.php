<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Native\Desktop\Facades\Settings;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = config('app.locale', 'en');

        try {
            $locale = Settings::get('language', $locale);
        } catch (\Throwable) {
            // Keep the default locale when native settings are unavailable.
        }

        app()->setLocale(in_array($locale, ['en', 'id']) ? $locale : config('app.locale', 'en'));

        return $next($request);
    }
}
