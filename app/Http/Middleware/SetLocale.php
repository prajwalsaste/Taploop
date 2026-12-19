<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED = ['en', 'hi', 'mr'];

    public function handle(Request $request, Closure $next): Response
    {
        $requested = strtolower((string) $request->query('lang', ''));

        if (in_array($requested, self::SUPPORTED, true)) {
            $request->session()->put('taploop_locale', $requested);
            App::setLocale($requested);
        } elseif ($request->hasSession() && in_array((string) $request->session()->get('taploop_locale'), self::SUPPORTED, true)) {
            App::setLocale((string) $request->session()->get('taploop_locale'));
        }

        return $next($request);
    }
}

