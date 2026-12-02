<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;


class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        
        if (config('aynihub.force_https')) {
            URL::forceScheme('https');
        }

        
        RateLimiter::for('auth', function (Request $request) {
            $respuesta = fn () => response()->json(
                ['message' => __('Demasiados intentos. Espera un minuto e inténtalo de nuevo.')], 429
            );

            return [
                Limit::perMinute(5)->by(strtolower((string) $request->input('contact')).'|'.$request->ip())->response($respuesta),
                Limit::perMinute(20)->by($request->ip())->response($respuesta),
            ];
        });

        
        RateLimiter::for('chatbot', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));
    }
}
