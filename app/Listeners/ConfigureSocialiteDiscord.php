<?php

namespace App\Listeners;

use Laravel\Socialite\Contracts\Factory;
use SocialiteProviders\Discord\Provider;
use SocialiteProviders\Manager\SocialiteWasCalled;

class ConfigureSocialiteDiscord
{
    public function handle(SocialiteWasCalled $socialiteWasCalled): void
    {
        $socialiteWasCalled->extendSocialite('discord', Provider::class);
    }
}
