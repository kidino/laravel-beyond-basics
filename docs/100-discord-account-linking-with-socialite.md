# 100 Discord Account Linking with Laravel Socialite

In this tutorial, you will learn how to implement Discord account linking functionality, allowing users to connect their Discord accounts from their profile page using Laravel Socialite. This creates a seamless integration between your Laravel application and Discord.

---

## What We Are Building

We will implement a complete Discord integration system with:

1. **Database Structure**: Store Discord user information securely
2. **Discord Application Setup**: Configure OAuth2 application on Discord
3. **Laravel Socialite Integration**: Handle OAuth flow with Discord
4. **Profile Page UI**: Link/unlink Discord accounts from user profile
5. **Controller Logic**: Manage Discord authentication flow
6. **User Model Methods**: Convenient methods for Discord operations

---

## Part 1: Database Setup and Migration

### 1.1 Create Migration for Discord Fields

First, let's add Discord-related fields to the users table to store Discord account information:

```bash
php artisan make:migration add_discord_fields_to_users_table --table=users --no-interaction
```

Update the generated migration file in `database/migrations/`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('discord_user_id')->nullable()->unique()->after('email');
            $table->string('discord_username')->nullable()->after('discord_user_id');
            $table->string('discord_avatar')->nullable()->after('discord_username');
            $table->string('discord_private_channel_id')->nullable()->after('discord_avatar');
            $table->timestamp('discord_linked_at')->nullable()->after('discord_private_channel_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'discord_user_id',
                'discord_username', 
                'discord_avatar',
                'discord_private_channel_id',
                'discord_linked_at'
            ]);
        });
    }
};
```

Run the migration:

```bash
php artisan migrate --no-interaction
```

### 1.2 Update User Model

Add the new Discord fields to your User model's fillable array and create helpful methods:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'discord_user_id',
        'discord_username',
        'discord_avatar',
        'discord_private_channel_id',
        'discord_linked_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'discord_linked_at' => 'datetime',
        ];
    }

    /**
     * Check if user has linked Discord account
     */
    public function hasDiscordLinked(): bool
    {
        return !is_null($this->discord_user_id);
    }

    /**
     * Get Discord avatar URL
     */
    public function getDiscordAvatarUrl(): ?string
    {
        if (!$this->discord_user_id || !$this->discord_avatar) {
            return null;
        }

        // Check if discord_avatar is already a full URL
        if (str_starts_with($this->discord_avatar, 'http')) {
            return $this->discord_avatar;
        }

        // If it's just a hash, construct the URL
        return "https://cdn.discordapp.com/avatars/{$this->discord_user_id}/{$this->discord_avatar}.png";
    }

    /**
     * Link Discord account
     */
    public function linkDiscord(string $discordUserId, string $username, ?string $avatar = null, ?string $privateChannelId = null): void
    {
        $this->update([
            'discord_user_id' => $discordUserId,
            'discord_username' => $username,
            'discord_avatar' => $avatar,
            'discord_private_channel_id' => $privateChannelId,
            'discord_linked_at' => now(),
        ]);
    }

    /**
     * Unlink Discord account
     */
    public function unlinkDiscord(): void
    {
        $this->update([
            'discord_user_id' => null,
            'discord_username' => null,
            'discord_avatar' => null,
            'discord_private_channel_id' => null,
            'discord_linked_at' => null,
        ]);
    }

    public function routeNotificationForDiscord()
    {
        if($this->discord_private_channel_id === null) {
            $userId = $this->discord_user_id;
            $this->discord_private_channel_id = app(Discord::class)->getPrivateChannel($userId);
            $this->save();
        }
        return $this->discord_private_channel_id;
    }
}
```

---

## Part 2: Discord Application Setup

### 2.1 Create Discord Application

1. Go to [Discord Developer Portal](https://discord.com/developers/applications)
2. Click "New Application"
3. Name your application (e.g., "Chinook Music App")
4. Navigate to "OAuth2" → "General" in the left sidebar
5. Add redirect URLs:
   - Development: `https://chinook-00.test/auth/discord/callback`
   - Production: `https://yourdomain.com/auth/discord/callback`

### 2.2 Configure OAuth2 Scopes

In the OAuth2 section, you'll need these scopes for user information:
- `identify` - Access to user ID, username, discriminator, and avatar

### 2.3 Get Application Credentials

From the OAuth2 → General section, copy:
- **Client ID**
- **Client Secret**

Add these to your `.env` file:

```env
DISCORD_CLIENT_ID=your_discord_client_id_here
DISCORD_CLIENT_SECRET=your_discord_client_secret_here
DISCORD_REDIRECT_URI="${APP_URL}/auth/discord/callback"
```

**Important:** Make sure your `APP_URL` in `.env` exactly matches the domain you configured in Discord Developer Portal. For example:
- If Discord expects: `https://chinook-00.test/auth/discord/callback`
- Your `.env` should have: `APP_URL=https://chinook-00.test`

---

## Part 3: Install and Configure Laravel Socialite

### 3.1 Install Required Packages

Install Laravel Socialite and the Discord provider:

```bash
composer require laravel/socialite socialiteproviders/discord
```

### 3.2 Configure Services

Update your `config/services.php` to include Discord configuration:

```php
return [
    // ...existing services...

    'discord' => [
        'client_id' => env('DISCORD_CLIENT_ID'),
        'client_secret' => env('DISCORD_CLIENT_SECRET'),
        'redirect' => env('DISCORD_REDIRECT_URI'),
    ],
];
```

### 3.3 Configure Socialite Provider

Add the Discord provider configuration to `bootstrap/app.php`. Update the file to include event discovery:

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->withEvents(discover: [
        __DIR__.'/../app/Listeners',
    ])
    ->create();
```

Create an event listener for Socialite configuration:

```bash
php artisan make:listener ConfigureSocialiteDiscord --no-interaction
```

Update the listener at `app/Listeners/ConfigureSocialiteDiscord.php`:

```php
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
```

Register the event listener in `app/Providers/AppServiceProvider.php`:

```php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use SocialiteProviders\Manager\SocialiteWasCalled;
use App\Listeners\ConfigureSocialiteDiscord;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Register Socialite Discord provider
        $this->app['events']->listen(
            SocialiteWasCalled::class,
            ConfigureSocialiteDiscord::class
        );
    }
}
```

---

## Part 4: Create Discord Authentication Controller

### 4.1 Create Controller

Create a dedicated controller for Discord authentication:

```bash
php artisan make:controller Auth/DiscordController --no-interaction
```

Implement the controller at `app/Http/Controllers/Auth/DiscordController.php`:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Exception;

class DiscordController extends Controller
{
    /**
     * Redirect to Discord OAuth
     */
    public function redirect(): RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'You must be logged in to link your Discord account.');
        }

        return Socialite::driver('discord')->redirect();
    }

    /**
     * Handle Discord OAuth callback
     */
    public function callback(Request $request): RedirectResponse
    {
        try {
            if (!Auth::check()) {
                return redirect()->route('login')
                    ->with('error', 'Authentication session expired. Please log in again.');
            }

            $discordUser = Socialite::driver('discord')->user();
            
            // Check if Discord account is already linked to another user
            $existingUser = \App\Models\User::where('discord_user_id', $discordUser->getId())->first();
            
            if ($existingUser && $existingUser->id !== Auth::id()) {
                return redirect()->route('profile.edit')
                    ->with('error', 'This Discord account is already linked to another user.');
            }

            // Link Discord account to current user
            $user = Auth::user();
            $user->linkDiscord(
                $discordUser->getId(),
                $discordUser->getNickname() ?? $discordUser->getName(),
                $discordUser->getAvatar()
            );

            return redirect()->route('profile.edit')
                ->with('status', 'Discord account linked successfully!');

        } catch (Exception $e) {
            return redirect()->route('profile.edit')
                ->with('error', 'Failed to link Discord account: ' . $e->getMessage());
        }
    }

    /**
     * Unlink Discord account
     */
    public function unlink(): RedirectResponse
    {
        $user = Auth::user();
        
        if (!$user->hasDiscordLinked()) {
            return redirect()->route('profile.edit')
                ->with('error', 'No Discord account is currently linked.');
        }

        $user->unlinkDiscord();

        return redirect()->route('profile.edit')
            ->with('status', 'Discord account unlinked successfully.');
    }
}
```

### 4.2 Add Routes

Add the Discord routes to `routes/web.php`:

```php
use App\Http\Controllers\Auth\DiscordController;

Route::middleware('auth')->group(function () {
    // ...existing authenticated routes...
    
    // Discord Integration Routes
    Route::prefix('auth/discord')->name('discord.')->group(function () {
        Route::get('/', [DiscordController::class, 'redirect'])->name('redirect');
        Route::get('/callback', [DiscordController::class, 'callback'])->name('callback');
        Route::delete('/unlink', [DiscordController::class, 'unlink'])->name('unlink');
    });
});
```

---

## Part 5: Update Profile Page UI

### 5.1 Create Discord Integration Component

Create a Blade component for Discord integration:

```bash
php artisan make:component DiscordIntegration --no-interaction
```

Update `app/View/Components/DiscordIntegration.php`:

```php
<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class DiscordIntegration extends Component
{
    public function render(): View
    {
        return view('components.discord-integration');
    }
}
```

Create the component view at `resources/views/components/discord-integration.blade.php`:

```blade
<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            {{ __('Discord Integration') }}
        </h2>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __('Link your Discord account to enable Discord notifications and integration features.') }}
        </p>
    </header>

    @if (auth()->user()->hasDiscordLinked())
        <!-- Discord Account Linked -->
        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg p-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    @if (auth()->user()->getDiscordAvatarUrl())
                        <img src="{{ auth()->user()->getDiscordAvatarUrl() }}" 
                             alt="Discord Avatar" 
                             class="h-10 w-10 rounded-full">
                    @else
                        <div class="h-10 w-10 rounded-full bg-indigo-500 flex items-center justify-center">
                            <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M20.317 4.37a19.791 19.791 0 0 0-4.885-1.515a.074.074 0 0 0-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 0 0-5.487 0a12.64 12.64 0 0 0-.617-1.25a.077.077 0 0 0-.079-.037A19.736 19.736 0 0 0 3.677 4.37a.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 0 0 .031.057a19.9 19.9 0 0 0 5.993 3.03a.078.078 0 0 0 .084-.028a14.09 14.09 0 0 0 1.226-1.994a.076.076 0 0 0-.041-.106a13.107 13.107 0 0 1-1.872-.892a.077.077 0 0 1-.008-.128a10.2 10.2 0 0 0 .372-.292a.074.074 0 0 1 .077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127a12.299 12.299 0 0 1-1.873.892a.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028a19.839 19.839 0 0 0 6.002-3.03a.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.03z"/>
                            </svg>
                        </div>
                    @endif
                    
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                            {{ auth()->user()->discord_username }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Linked {{ auth()->user()->discord_linked_at?->diffForHumans() }}
                        </p>
                    </div>
                </div>
                
                <form method="POST" action="{{ route('discord.unlink') }}" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" 
                            class="inline-flex items-center px-3 py-2 border border-red-300 dark:border-red-600 text-sm leading-4 font-medium rounded-md text-red-700 dark:text-red-400 bg-white dark:bg-gray-800 hover:bg-red-50 dark:hover:bg-red-900/20 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 dark:focus:ring-offset-gray-800"
                            onclick="return confirm('Are you sure you want to unlink your Discord account?')">
                        {{ __('Unlink Discord') }}
                    </button>
                </form>
            </div>
        </div>
    @else
        <!-- Discord Account Not Linked -->
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="h-10 w-10 rounded-full bg-blue-500 flex items-center justify-center">
                        <svg class="h-6 w-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M20.317 4.37a19.791 19.791 0 0 0-4.885-1.515a.074.074 0 0 0-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 0 0-5.487 0a12.64 12.64 0 0 0-.617-1.25a.077.077 0 0 0-.079-.037A19.736 19.736 0 0 0 3.677 4.37a.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 0 0 .031.057a19.9 19.9 0 0 0 5.993 3.03a.078.078 0 0 0 .084-.028a14.09 14.09 0 0 0 1.226-1.994a.076.076 0 0 0-.041-.106a13.107 13.107 0 0 1-1.872-.892a.077.077 0 0 1-.008-.128a10.2 10.2 0 0 0 .372-.292a.074.074 0 0 1 .077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127a12.299 12.299 0 0 1-1.873.892a.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028a19.839 19.839 0 0 0 6.002-3.03a.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.03z"/>
                        </svg>
                    </div>
                    
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                            {{ __('Discord Not Connected') }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Connect your Discord account to enable notifications') }}
                        </p>
                    </div>
                </div>
                
                <a href="{{ route('discord.redirect') }}" 
                   class="inline-flex items-center px-4 py-2 bg-indigo-600 dark:bg-indigo-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 dark:hover:bg-indigo-600 focus:bg-indigo-700 dark:focus:bg-indigo-600 active:bg-indigo-900 dark:active:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150">
                    {{ __('Link Discord Account') }}
                </a>
            </div>
        </div>
    @endif
</section>
```

### 5.2 Add Component to Profile Edit Page

Update your profile edit page (likely at `resources/views/profile/edit.blade.php`) to include the Discord integration component:

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Profile Information -->
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <!-- Discord Integration -->
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    <x-discord-integration />
                </div>
            </div>

            <!-- Update Password -->
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <!-- Delete Account -->
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
```

---

## Part 6: Testing the Implementation

### 6.1 Test the Migration

Verify the database structure:

```bash
php artisan tinker
```

```php
// In tinker
Schema::hasColumn('users', 'discord_user_id');
Schema::hasColumn('users', 'discord_username');
Schema::hasColumn('users', 'discord_avatar');
Schema::hasColumn('users', 'discord_private_channel_id');
Schema::hasColumn('users', 'discord_linked_at');
exit;
```

### 6.2 Test Discord OAuth Flow

1. Start your development server: `composer run dev`
2. Visit your profile page: `https://chinook-00.test/profile`
3. Click "Link Discord Account"
4. Complete the Discord authorization
5. Verify the account is linked successfully

### 6.3 Test Model Methods

```bash
php artisan tinker
```

```php
// In tinker
$user = App\Models\User::first();
$user->hasDiscordLinked(); // Should return true/false
$user->getDiscordAvatarUrl(); // Should return avatar URL or null
exit;
```

### 6.4 Verify Database Data

Check what Discord data was stored:

```sql
SELECT discord_user_id, discord_username, discord_avatar 
FROM users 
WHERE discord_user_id IS NOT NULL 
LIMIT 1;
```

The `discord_avatar` field should contain either:
- A full URL: `https://cdn.discordapp.com/avatars/123456789/hash.jpg`
- Just a hash: `hash_value_here` (less common with Socialite)

---

## Security Considerations

1. **Unique Discord User IDs**: The migration ensures Discord user IDs are unique to prevent account linking conflicts
2. **Authentication Check**: All Discord routes require authentication
3. **Account Ownership**: Prevent linking Discord accounts already linked to other users
4. **Error Handling**: Graceful handling of OAuth errors and edge cases
5. **Data Validation**: Socialite handles OAuth token validation automatically

---

## Next Steps

In the next tutorial, we will cover:
- Sending Discord notifications using the linked accounts
- Creating Discord webhooks for application events
- Implementing Discord bot integration
- Advanced Discord API usage for server management

---

## Troubleshooting

### Common Issues

**"Invalid OAuth redirect URI"**
- Verify your Discord application redirect URI matches exactly
- Check your `.env` file has the correct `APP_URL`

**"Class 'Discord' not found"**
- Make sure you've installed `socialiteproviders/discord`
- Verify your `ConfigureSocialiteDiscord` listener is registered

**"Discord account already linked"**
- This is expected behavior to prevent account conflicts
- Users must unlink from the original account first

**Avatar not displaying correctly**
- Laravel Socialite's `getAvatar()` returns the full URL, not just the hash
- The `getDiscordAvatarUrl()` method handles both full URLs and hash-only values
- Discord avatars can be in different formats (PNG, JPG, GIF, WebP)

**Authentication errors**
- Clear your application cache: `php artisan config:clear`
- Verify your Discord application credentials in `.env`
- Ensure your `APP_URL` matches the redirect URI in Discord Developer Portal

### Debug Mode

For troubleshooting, add debug logging to your Discord controller:

```php
use Illuminate\Support\Facades\Log;

// In your callback method
Log::info('Discord OAuth callback', [
    'user_id' => Auth::id(),
    'discord_user' => $discordUser->getRaw()
]);
```
