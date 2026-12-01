<?php

namespace App\Providers;

use App\Services\Lookups;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Fresh name cache per request.
        $this->app->scoped(Lookups::class);
    }

    public function boot(): void
    {
        //
    }
}
