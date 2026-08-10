<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $isLocal = app()->environment('local') || 
                   (request()->getHost() === 'localhost') || 
                   (request()->getHost() === '127.0.0.1');

        if (!$isLocal) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Cache busting for shifts
        \App\Models\Shift::saved(function () {
            \Illuminate\Support\Facades\Cache::forget('all_shifts');
        });
        \App\Models\Shift::deleted(function () {
            \Illuminate\Support\Facades\Cache::forget('all_shifts');
        });

        // Resolve Livewire pagination route bug (405 Method Not Allowed)
        if (str_contains(request()->path(), 'livewire')) {
            $referer = request()->headers->get('referer');
            if ($referer) {
                $path = parse_url($referer, PHP_URL_PATH);
                \Illuminate\Pagination\Paginator::currentPathResolver(function() use ($path) {
                    return url($path);
                });
            }
        }
    }
}
