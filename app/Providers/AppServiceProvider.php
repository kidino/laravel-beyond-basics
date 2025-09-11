<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;
use App\Listeners\ConfigureSocialiteDiscord;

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
        // Register Socialite Discord provider
        $this->app['events']->listen(
            SocialiteWasCalled::class,
            ConfigureSocialiteDiscord::class
        );
    }
}
