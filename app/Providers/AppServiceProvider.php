<?php

namespace App\Providers;

use App\Support\ClamAvMalwareScanner;
use App\Support\MalwareScanner;
use App\Support\NullMalwareScanner;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MalwareScanner::class, function (): MalwareScanner {
            return match (config('malware.scanner')) {
                'clamav' => new ClamAvMalwareScanner(
                    (string) config('malware.clamav.binary'),
                    (int) config('malware.clamav.timeout'),
                ),
                default => new NullMalwareScanner,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $key = Str::transliterate(
                Str::lower($request->string('email')->toString()).'|'.$request->ip()
            );

            return Limit::perMinute(5)->by($key);
        });
    }
}
